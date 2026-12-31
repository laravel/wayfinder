<?php

namespace Laravel\Wayfinder\Registry;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Casts\AsStringable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Stringable;
use Laravel\Surveyor\Analyzer\ArrayableResolver;
use Laravel\Surveyor\Analyzer\ModelAnalyzer;
use Laravel\Surveyor\Types;
use Laravel\Surveyor\Types\Contracts\Type;
use Laravel\Wayfinder\Langs\TypeScript;

class TypeScriptConverter extends AbstractConverter
{
    public function convert(Type $result): string
    {
        return match (get_class($result)) {
            Types\ArrayType::class => $this->convertArrayResult($result),
            Types\ArrayShapeType::class => $this->convertArrayShapeResult($result),
            Types\BoolType::class => $this->convertBoolResult($result),
            Types\ClassType::class => $this->convertClassResult($result),
            Types\Entities\ResourceResponse::class => $this->convertResourceResponse($result),
            Types\Entities\InertiaProp::class => $this->decorate($this->convert($result->data), $result),
            Types\IntType::class, Types\FloatType::class, Types\NumberType::class => $this->convertNumberResult($result),
            Types\IntersectionType::class => $this->convertIntersectionResult($result),
            Types\MixedType::class => $this->convertMixedResult($result),
            Types\NullType::class => $this->convertNullResult($result),
            Types\StringType::class => $this->convertStringResult($result),
            Types\UnionType::class => $this->convertUnionResult($result),
            Types\CallableType::class => $this->convertCallableResult($result),
            Types\NeverType::class => 'never',
            // A PHP function that returns nothing sends null.
            Types\VoidType::class => 'null',
            Types\ObjectType::class => $this->decorate('Record<string, unknown>', $result),
            Types\TemplateTagType::class => $result->bound ? $this->convert($result->bound) : 'unknown',
            // A type this converter doesn't know yet must not stop generation.
            default => $result instanceof Types\ClassType ? $this->convertClassResult($result) : 'unknown',
        };
    }

    protected function convertResourceResponse(Types\Entities\ResourceResponse $result): string
    {
        // Inertia/array contexts call ->toArray() directly without the JSON wrap,
        // so emit just the data shape.
        $shape = $result->data instanceof Types\ArrayType
            ? TypeScript::objectToTypeObject($result->data->value, false, open: $result->data->hasUnknownKeys())
            : $this->convert($result->data);

        $shape = (string) $shape;

        return $this->decorate($result->isCollection ? $this->listOf($shape) : $shape, $result);
    }

    protected function convertCallableResult(Types\CallableType $result): string
    {
        return $this->convert($result->returnType);
    }

    protected function convertArrayResult(Types\ArrayType $result): string
    {
        if ($result->value instanceof Collection) {
            $value = $result->value->toArray();
        } else {
            $value = $result->value;
        }

        $nullSuffix = $result->isNullable() ? ' | null' : '';

        if (array_is_list($value)) {
            if (empty($value)) {
                // PHP calls lists and keyed arrays alike an array, but JSON tells them apart.
                return ($result->isUndescribed() ? 'unknown[] | Record<string, unknown>' : 'unknown[]').$nullSuffix;
            }

            return $this->listOf(TypeScript::union(array_map($this->convert(...), $value))).$nullSuffix;
        }

        $object = TypeScript::objectToRecord($value, false, open: $result->hasUnknownKeys());

        // An array with none of its keys reaches JSON as [], which "object &" lets through.
        return ($result->mayBeEmpty() ? "object & {$object}" : $object).$nullSuffix;
    }

    protected function convertArrayShapeResult(Types\ArrayShapeType $result): string
    {
        return $this->decorate($this->keyedBy($result->keyType, $this->convert($result->valueType)), $result);
    }

    protected function keyedBy(Type $key, string $valueType): string
    {
        $keyType = $this->convert($key);

        return match (true) {
            $keyType === 'number' => $this->listOf($valueType),
            // A list to JSON when its keys run from zero, and an object otherwise.
            $key instanceof Types\UnionType && in_array('number', explode(' | ', $keyType), true) => $this->listOf($valueType)." | Record<string, {$valueType}>",
            // PHP can't tell an empty keyed array from an empty list, so JSON gets [].
            in_array($keyType, ['string', 'unknown'], true) => "Record<string, {$valueType}> | []",
            // Naming the keys an array may have doesn't promise that it has them all.
            default => "Partial<Record<{$keyType}, {$valueType}>> | []",
        };
    }

    protected function listOf(string $type): string
    {
        return str_contains($type, '|') || str_contains($type, '&') ? "({$type})[]" : "{$type}[]";
    }

    protected function convertBoolResult(Types\BoolType $result): string
    {
        $value = 'boolean';

        if ($result->value !== null) {
            $value = $result->value ? 'true' : 'false';
        }

        return $this->decorate($value, $result);
    }

    protected function convertClassResult(Types\ClassType $result): string
    {
        $class = ltrim($result->value, '\\');

        if ($result->isClassString()) {
            return $this->decorate('string', $result);
        }

        $matched = match (true) {
            TypeScript::isGlobalType($class) => TypeScript::classReference($class),
            $class === Stringable::class => 'string',
            $class === AsStringable::class => 'string',
            is_a($class, DateTimeInterface::class, true) => 'string',
            is_a($class, Collection::class, true) => $this->convertCollectionType($result),
            // Models get a generated type of their own, so they're referenced rather than inlined.
            is_a($class, Model::class, true) => $this->convertModel($result, $class),
            default => null,
        };

        if ($matched === null) {
            $resolved = app(ArrayableResolver::class)->resolve($result);

            if ($resolved) {
                return $this->convert($resolved);
            }

            $matched = TypeScript::classReference($class);
        }

        return $this->decorate($matched, $result);
    }

    protected function convertCollectionType(Types\ClassType $result): string
    {
        if ($result->contents() !== null) {
            return $this->convert($result->contents());
        }

        $genericTypes = array_values($result->genericTypes());

        return match (count($genericTypes)) {
            0 => 'unknown[] | Record<string, unknown>',
            1 => $this->listOf($this->convert($genericTypes[0])),
            default => $this->keyedBy($genericTypes[0], $this->convert($genericTypes[1])),
        };
    }

    protected function convertNumberResult(Types\IntType|Types\FloatType|Types\NumberType $result): string
    {
        return $this->decorate('number', $result);
    }

    protected function convertModel(Types\ClassType $result, string $class): string
    {
        $reference = TypeScript::classReference($class);

        if ($result->columns() === null && $result->assigned() === []) {
            return $reference;
        }

        ['missing' => $missing, 'extra' => $extra] = app(ModelAnalyzer::class)->differences($result);

        if ($missing !== []) {
            $reference = "Omit<{$reference}, ".implode(' | ', array_map(TypeScript::quote(...), $missing)).'>';
        }

        return $extra === [] ? $reference : $reference.' & '.TypeScript::objectToTypeObject($extra, false);
    }

    protected function decorate(string $type, Type $result): string
    {
        if ($result->isNullable()) {
            $type .= ' | null';
        }

        return $type;
    }

    protected function convertUnionResult(Types\UnionType $result): string
    {
        $union = $this->convertUnionOrIntersection($result->types, '|');

        return $union === 'unknown' || in_array('null', TypeScript::unionMembers($union), true) ? $union : $this->decorate($union, $result);
    }

    protected function convertIntersectionResult(Types\IntersectionType $result): string
    {
        return $this->convertUnionOrIntersection($result->types, '&');
    }

    protected function convertUnionOrIntersection(array $types, string $glue): string
    {
        $result = collect($types)
            ->map(function ($item) {
                if (is_array($item)) {
                    return collect($item)
                        ->filter()
                        ->map($this->convert(...))
                        ->unique()
                        ->implode(' | ');
                }

                if ($item === null) {
                    return null;
                }

                return $this->convert($item);
            })
            ->filter()
            ->unique();

        // A union with unknown is unknown; dropping it would claim the other
        // members are the only possibilities. In an intersection it adds nothing.
        if ($result->contains(fn ($type) => $type === 'unknown')) {
            if ($glue === '|') {
                return 'unknown';
            }

            $result = $result->reject(fn ($type) => $type === 'unknown');

            if ($result->isEmpty()) {
                return 'unknown';
            }
        }

        if ($glue === '&' && $result->count() > 1) {
            $result = $result->map(fn ($type) => count(TypeScript::unionMembers($type)) > 1 ? "({$type})" : $type);
        }

        return $result->implode(' '.$glue.' ');
    }

    protected function convertMixedResult(Types\MixedType $result): string
    {
        return 'unknown';
    }

    protected function convertNullResult(Types\NullType $result): string
    {
        return 'null';
    }

    protected function convertStringResult(Types\StringType $result): string
    {
        return $this->decorate('string', $result);
    }

    protected function getType($type): string
    {
        if ($type instanceof Type) {
            return $this->convert($type);
        }

        return $type;
    }
}
