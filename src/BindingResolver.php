<?php

namespace Laravel\Wayfinder;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Database\Eloquent\Model;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\ParserConfig;
use ReflectionClass;
use Throwable;

class BindingResolver
{
    protected static $booted = [];

    protected static $columns = [];

    protected static bool $skipDatabase = false;

    protected static ?PhpDocParser $docParser = null;

    protected static ?Lexer $lexer = null;

    public static function skipDatabase(bool $skip): void
    {
        if (self::$skipDatabase !== $skip) {
            self::$columns = [];
        }

        self::$skipDatabase = $skip;
    }

    public static function resolveTypeAndKey(string $routable, $key): array
    {
        try {
            $booted = self::$booted[$routable] ??= app($routable);
        } catch (BindingResolutionException $e) {
            if (self::isUnboundAbstraction($routable)) {
                return [null, $key];
            }

            throw $e;
        }

        $key ??= $booted->getRouteKeyName();

        if (! ($booted instanceof Model)) {
            return [null, $key];
        }

        self::$columns[$routable] ??= self::getColumns($booted);

        return [
            collect(self::$columns[$routable])->first(
                fn ($column) => $column['name'] === $key,
            )['type_name'] ?? null,
            $key,
        ];
    }

    /**
     * Whether the type-hint is an interface or abstract class (e.g. `Model $model`) that the
     * container has no binding for. Such a parameter is resolved by an explicit Route::bind(),
     * so its concrete model, and therefore its route key, can't be known here.
     */
    protected static function isUnboundAbstraction(string $routable): bool
    {
        $type = new ReflectionClass($routable);

        $isAbstraction = $type->isInterface() || $type->isAbstract();
        $hasBinding = app()->bound($routable);

        return $isAbstraction && ! $hasBinding;
    }

    protected static function getColumns(Model $model): array
    {
        if (! self::$skipDatabase) {
            try {
                return $model->getConnection()->getSchemaBuilder()->getColumns($model->getTable());
            } catch (Throwable) {
                //
            }
        }

        return self::parseDocBlock($model);
    }

    protected static function parseDocBlock(Model $model): array
    {
        $doc = (new ReflectionClass($model))->getDocComment();

        if (! $doc) {
            return [];
        }

        self::$docParser ??= self::initDocParser();
        self::$lexer ??= self::initLexer();

        $tokens = new TokenIterator(self::$lexer->tokenize($doc));
        $phpDocNode = self::$docParser->parse($tokens);

        $tags = array_merge($phpDocNode->getPropertyTagValues(), $phpDocNode->getPropertyReadTagValues(), $phpDocNode->getPropertyWriteTagValues());

        return collect($tags)->map(function ($tag) {
            $type = $tag->type;

            $typeName = match (true) {
                $type instanceof IdentifierTypeNode => $type->name,
                $type instanceof UnionTypeNode => collect($type->types)->filter(fn ($t) => $t instanceof IdentifierTypeNode)->filter(fn ($t) => $t->name !== 'null')->map(fn ($t) => $t->name)->join('|'),
                default => 'mixed',
            };

            return [
                'name' => ltrim($tag->propertyName, '$'),
                'type_name' => $typeName,
            ];
        })->filter()->values()->all();
    }

    protected static function initDocParser(): PhpDocParser
    {
        $config = self::getParserConfig();
        $constExprParser = new ConstExprParser($config);
        $typeParser = new TypeParser($config, $constExprParser);
        $phpDocParser = new PhpDocParser($config, $typeParser, $constExprParser);

        return $phpDocParser;
    }

    protected static function initLexer(): Lexer
    {
        $config = self::getParserConfig();

        return new Lexer($config);
    }

    protected static function getParserConfig(): ParserConfig
    {
        return new ParserConfig(usedAttributes: []);
    }
}
