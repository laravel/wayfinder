<?php

namespace Laravel\Wayfinder\Langs;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Laravel\Surveyor\Types\Contracts\Type;
use Laravel\Wayfinder\Langs\TypeScript\ArrowFunctionBuilder;
use Laravel\Wayfinder\Langs\TypeScript\ObjectBuilder;
use Laravel\Wayfinder\Langs\TypeScript\TupleBuilder;
use Laravel\Wayfinder\Langs\TypeScript\TypeObjectBuilder;
use Laravel\Wayfinder\Langs\TypeScript\VariableBuilder;
use Laravel\Wayfinder\Registry\ResultConverter;
use Laravel\Wayfinder\Registry\TypeScriptConverter;

class TypeScript
{
    use WritesJavaScript;

    protected static array $namespaced = [];

    protected static $safeImports = [];

    /** @var array<string, true> */
    protected static array $rootAliases = [];

    /** @var list<string> */
    protected static array $globalTypes = [];

    public static function reset(): void
    {
        static::$namespaced = [];
        static::$safeImports = [];
        static::$rootAliases = [];
    }

    public const RESERVED_KEYWORDS = [
        'await',
        'break',
        'case',
        'catch',
        'class',
        'const',
        'continue',
        'debugger',
        'default',
        'delete',
        'do',
        'else',
        'enum',
        'export',
        'extends',
        'false',
        'finally',
        'for',
        'function',
        'if',
        'implements',
        'import',
        'in',
        'instanceof',
        'interface',
        'let',
        'new',
        'null',
        'package',
        'private',
        'protected',
        'public',
        'return',
        'static',
        'super',
        'switch',
        'this',
        'throw',
        'true',
        'try',
        'typeof',
        'var',
        'void',
        'while',
        'with',
        'yield',
    ];

    public static function literalUnion(string $type, array|Collection $values): VariableBuilder
    {
        if (is_array($values)) {
            $values = collect($values);
        }

        return self::type($type, $values
            ->filter(fn ($v) => ! is_null($v) && $v !== '')
            ->map(fn ($v) => self::quote($v))
            ->implode(' | ')
        );
    }

    public static function backtick(string $content): string
    {
        return '`'.$content.'`';
    }

    public static function block(string $content): VariableBuilder
    {
        return new VariableBuilder($content);
    }

    public static function templateString(string $content): string
    {
        return '${'.$content.'}';
    }

    public static function module(string $name, string|array $content)
    {
        if (is_array($content)) {
            $content = implode(PHP_EOL, $content);
        }

        return implode(PHP_EOL, [
            "declare module '{$name}' {",
            self::indent($content),
            '}',
        ]);
    }

    public static function union(string|array|Type $type)
    {
        if (is_array($type) && ! array_is_list($type)) {
            $type = self::objectToRecord($type, false);
        }

        if ($type instanceof Type) {
            $type = $type->value;
        }

        if (is_string($type)) {
            $type = explode('|', $type);
        }

        return collect($type)
            ->map(fn ($type) => trim($type))
            ->filter(fn ($type) => $type !== '')
            ->unique()
            ->implode(' | ');
    }

    public static function tuple(...$items): TupleBuilder
    {
        return new TupleBuilder($items);
    }

    public static function constant(string $name, string $value): VariableBuilder
    {
        return self::block("const {$name} = {$value}");
    }

    public static function arrowFunction(?string $name = null): ArrowFunctionBuilder
    {
        return new ArrowFunctionBuilder($name);
    }

    public static function uniqueNamespace(string $name, array $existing): string
    {
        if (! in_array($name, $existing)) {
            return $name;
        }

        $name = $name.'Namespace';
        $suffix = 2;

        while (in_array($name, $existing)) {
            $name = $name.$suffix;
            $suffix++;
        }

        return $name;
    }

    public static function type(string $name, string $value): VariableBuilder
    {
        return self::block("type {$name} = {$value}");
    }

    public static function interface($name, $content): VariableBuilder
    {
        return self::block("interface {$name} {".PHP_EOL.$content.PHP_EOL.'}');
    }

    // public static function exportedObjectToRecord(string $name, array|Collection $values, $quote = true): string
    // {
    //     $record = self::objectToRecord($values, $quote);

    //     return "export type {$name} = {$record};";
    // }

    public static function objectKeyValue(string $key, string $value): VariableBuilder
    {
        $key = self::quoteKey($key);

        if ($key === $value) {
            return self::block($key);
        }

        return self::block($key.': '.$value);
    }

    public static function objectToRecord(array|Collection $values, $quote = true, $inline = false, $open = false): ObjectBuilder|VariableBuilder
    {
        if (count($values) === 0) {
            return self::block($open ? 'Record<string, unknown>' : 'Record<string, never>');
        }

        $object = self::object()->inline($inline)->open($open);

        foreach ($values as $key => $value) {
            $isType = $value instanceof Type;
            $optional = $isType && $value->isOptional();
            $value = $isType ? self::fromSurveyorType($value) : $value;

            if (is_array($value) || $value instanceof Collection) {
                $value = self::objectToRecord($value, $quote);
            }

            $object
                ->key($key)
                ->value($value)
                ->optional($optional)
                // `{ number }` is a value, not a type.
                ->shorthand(! $isType)
                ->quote($quote);
        }

        return $object;
    }

    public static function objectToTypeObject(array|Collection $values, $quote = true, $inline = false, $open = false): TypeObjectBuilder|VariableBuilder
    {
        if (count($values) === 0) {
            return self::block($open ? 'Record<string, unknown>' : 'Record<string, never>');
        }

        $object = self::typeObject()->inline($inline)->open($open);

        foreach ($values as $key => $value) {
            $optional = $value instanceof Type && $value->isOptional();
            $value = $value instanceof Type ? self::fromSurveyorType($value) : $value;

            if (is_array($value) || $value instanceof Collection) {
                $value = self::objectToTypeObject($value, $quote);
            }

            $object
                ->key($key)
                ->value($value)
                ->optional($optional)
                ->quote($quote);
        }

        return $object;
    }

    public static function object(): ObjectBuilder
    {
        return new ObjectBuilder;
    }

    public static function typeObject(): TypeObjectBuilder
    {
        return new TypeObjectBuilder;
    }

    public static function objectToJsRecord(array|Collection $values, $quote = true, $flat = false): VariableBuilder
    {
        $obj = [];

        foreach ($values as $key => $value) {
            $optional = $value instanceof Type && $value->isOptional();

            $value = $value instanceof Type ? self::fromSurveyorType($value) : $value;

            if (is_array($value) || $value instanceof Collection) {
                $value = self::objectToRecord($value, $quote);
            }

            $colon = $optional ? '?:' : ':';

            $formatted = $quote ? self::quote($value) : $value;
            $key = self::quoteKey($key);
            $obj[] = $flat ? "{$key}{$colon} {$formatted}" : self::indent("{$key}{$colon} {$formatted}");
        }

        $type = ['{', implode($flat ? ' ' : ','.PHP_EOL, $obj), '}'];

        return self::block(implode($flat ? ' ' : PHP_EOL, $type));
    }

    public static function objectWithOnlyKeys(array|Collection $keys): string
    {
        $keys = is_array($keys) ? collect($keys) : $keys;

        return '{ '.$keys->implode(', ').' }';
    }

    /**
     * @param  list<string>  $patterns  Classes whose types are declared globally, outside the generated files
     */
    public static function useGlobalTypes(array $patterns): void
    {
        self::$globalTypes = array_map(fn (string $pattern) => ltrim($pattern, '\\'), $patterns);
    }

    public static function isGlobalType(string $class): bool
    {
        return Str::is(self::$globalTypes, ltrim($class, '\\'));
    }

    /**
     * Only the generator knows, once every converter has run, which classes
     * received a type of their own, so references stay marked until then.
     */
    public static function classReference(string $class): string
    {
        $name = str_replace('\\', '.', ltrim($class, '\\'));

        // types.d.ts has namespaces of its own, which would hide a global one with the same name.
        if (self::isGlobalType($class)) {
            return "globalThis.{$name}";
        }

        return "\u{27EA}wayfinder:{$name}\u{27EB}";
    }

    /**
     * The namespaces a type refers to, which a file has to import from types.d.ts.
     *
     * @return list<string>
     */
    public static function referencedRoots(string $types): array
    {
        preg_match_all('/\x{27EA}wayfinder:([A-Za-z_][A-Za-z0-9_]*)\./u', $types, $matches);

        return array_values(array_unique($matches[1]));
    }

    /**
     * The members of a union, leaving alone the unions nested inside them.
     *
     * @return list<string>
     */
    public static function unionMembers(string $type): array
    {
        $members = [''];
        $depth = 0;

        foreach (preg_split('/("(?:\\\\.|[^"\\\\])*"|=>|[{}()\[\]<>]| \| )/', $type, flags: PREG_SPLIT_DELIM_CAPTURE) as $part) {
            if ($part === ' | ' && $depth === 0) {
                $members[] = '';

                continue;
            }

            $depth += match ($part) {
                '{', '(', '[', '<' => 1,
                '}', ')', ']', '>' => -1,
                default => 0,
            };

            $members[array_key_last($members)] .= $part;
        }

        return $members;
    }

    public static function resolveClassReferences(string $content): string
    {
        return preg_replace_callback(
            '/\x{27EA}wayfinder:([^\x{27EB}]+)\x{27EB}/u',
            fn ($match) => empty(self::$namespaced[$match[1]]) ? 'unknown' : $match[1],
            $content,
        );
    }

    public static function fqn(...$parts): string
    {
        return implode('\\', $parts);
    }

    public static function addFqnToNamespaced(string|array $path, string $content): VariableBuilder
    {
        if (is_array($path)) {
            $path = implode('.', $path);
        }

        $path = str($path)->ltrim('/\\')->replace(['\\', '/'], '.')->toString();

        self::$namespaced[$path] ??= [];

        // If this path already has a definition, return the existing block
        // This allows multiple routes to reference the same component
        if (! empty(self::$namespaced[$path])) {
            return self::$namespaced[$path][0];
        }

        $block = self::block($content);
        self::$namespaced[$path][] = $block;

        return $block;
    }

    public static function dockblock(array $meta): string
    {
        $lines = collect($meta)->map(fn ($line) => " * {$line}");

        return '/**'.PHP_EOL.$lines->implode(PHP_EOL).PHP_EOL.' */';
    }

    public static function getNamespaced(): Collection
    {
        return collect(self::$namespaced);
    }

    public static function getNamespacedFormatted(): Collection
    {
        $namespaces = self::nestedNamespaces();
        self::$rootAliases = [];

        $lines = self::formatNamespaced(collect($namespaces), roots: array_map(strval(...), array_keys($namespaces)))->flatten();

        foreach (array_reverse(array_keys(self::$rootAliases)) as $root) {
            $lines->prepend('import '.self::rootAlias($root)." = {$root};".PHP_EOL);
        }

        return $lines->map(function ($line, $index) use ($lines) {
            $previousLine = $lines->get($index - 1, '');

            if (str_contains($previousLine, 'export namespace') || $index === 0) {
                return $line;
            }

            if (str_contains($line, 'export namespace') || str_contains($line, 'export type')) {
                return PHP_EOL.$line;
            }

            return $line;
        });
    }

    /**
     * A page may share its name with a folder of pages, and either may come first.
     *
     * @return array<string, mixed>
     */
    protected static function nestedNamespaces(): array
    {
        $nested = [];

        foreach (self::$namespaced as $path => $blocks) {
            $current = &$nested;

            foreach (explode('.', $path) as $segment) {
                $current[$segment] ??= [];
                $current = &$current[$segment];
            }

            $current = [...$blocks, ...$current];
            unset($current);
        }

        return $nested;
    }

    protected static function rootAlias(string $root): string
    {
        return "Root{$root}";
    }

    /**
     * Inside a namespace that has an App of its own, App.Models means that one.
     *
     * @param  list<string>  $hidden
     */
    protected static function reachHiddenRoots(string $line, array $hidden): string
    {
        if ($hidden === [] || str_starts_with(ltrim($line), '*')) {
            return $line;
        }

        $roots = implode('|', array_map(preg_quote(...), $hidden));

        return preg_replace_callback(
            '/"(?:\\\\.|[^"\\\\])*"|(?<![\w.$])('.$roots.')(?=\.)/',
            function ($match) {
                if (! isset($match[1])) {
                    return $match[0];
                }

                self::$rootAliases[$match[1]] = true;

                return self::rootAlias($match[1]);
            },
            $line,
        );
    }

    /**
     * @param  list<string>  $roots
     * @param  list<string>  $hidden
     */
    protected static function formatNamespaced(Collection $namespaced, $indent = 0, array $roots = [], array $hidden = []): Collection
    {
        return $namespaced->map(function ($content, $key) use ($indent, $roots, $hidden) {
            if (! is_array($content)) {
                return collect(explode(PHP_EOL, (string) $content))
                    ->map(fn ($line) => self::indent($line, $indent))
                    ->implode(PHP_EOL);
            }

            if (array_is_list($content)) {
                return collect($content)->map(
                    fn ($c) => collect(explode(PHP_EOL, $c))->map(fn ($line) => self::indent(self::reachHiddenRoots($line, $hidden), $indent))->implode(PHP_EOL)
                )->implode(PHP_EOL);
            }

            $leaves = array_filter($content, fn ($v) => ! is_array($v));
            $children = array_filter($content, fn ($v) => is_array($v));

            $safeKey = self::safeMethod($key, '_');

            $result = [];

            foreach ($leaves as $leaf) {
                $result[] = collect(explode(PHP_EOL, (string) $leaf))
                    ->map(fn ($line) => self::indent(self::reachHiddenRoots($line, $hidden), $indent))
                    ->implode(PHP_EOL);
            }

            if (! empty($children)) {
                $result[] = self::indent("export namespace {$safeKey} {", $indent);
                $namespaces = array_keys(array_filter($children, fn ($child) => ! array_is_list($child)));
                $result[] = self::formatNamespaced(collect($children), $indent + 1, $roots, array_values(array_unique([...$hidden, ...array_intersect($roots, $namespaces)])));
                $result[] = self::indent('}', $indent);
            }

            return $result;
        });
    }

    public static function safeImport(string $import): string
    {
        self::$safeImports[$import] ??= $import.ucfirst(substr(hash('xxh128', $import), 0, 7));

        return self::$safeImports[$import];
    }

    public static function fromSurveyorType(Type $type): string
    {
        return ResultConverter::to($type, TypeScriptConverter::class);
    }

    public static function fromPhpType(string $type): string
    {
        return match (strtolower($type)) {
            'int', 'integer', 'float', 'double' => 'number',
            'string' => 'string',
            'bool', 'boolean' => 'boolean',
            'array' => 'unknown[]',
            'object' => 'Record<string, unknown>',
            'resource', 'unknown type', 'resource (closed)' => 'unknown',
            'null' => 'null',
            'unknown type' => 'unknown',
            default => throw new \InvalidArgumentException("Unsupported PHP type: {$type}"),
        };
    }

    public static function safeMethod(string $method, string $suffix): string
    {
        $method = str($method)->replaceMatches('/[^\p{L}\p{Nd}_$-]/u', '_');

        if ($method->contains('-')) {
            $method = $method->camel();
        }

        $suffix = strtolower($suffix);

        if (in_array($method, self::RESERVED_KEYWORDS)) {
            return $method->append(ucfirst($suffix));
        }

        if (is_numeric(substr($method, 0, 1))) {
            return $method->prepend($suffix);
        }

        return $method;
    }
}
