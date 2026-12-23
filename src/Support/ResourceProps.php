<?php

namespace Laravel\Wayfinder\Support;

use Laravel\Surveyor\Support\Iterables;
use Laravel\Surveyor\Types\ArrayShapeType;
use Laravel\Surveyor\Types\ArrayType;
use Laravel\Surveyor\Types\CallableType;
use Laravel\Surveyor\Types\Contracts\Type;
use Laravel\Surveyor\Types\Entities\InertiaProp;
use Laravel\Surveyor\Types\Entities\ResourceResponse;
use Laravel\Surveyor\Types\Type as SurveyorType;
use Laravel\Surveyor\Types\UnionType;

class ResourceProps
{
    /**
     * Inertia turns each resource it finds in the props into a response, which
     * puts the payload under the resource's wrap key. A resource inside another
     * resource is encoded by its parent and stays as it is.
     */
    public static function wrap(mixed $type): mixed
    {
        if (! $type instanceof Type) {
            return $type;
        }

        $wrapped = match (true) {
            $type instanceof ResourceResponse => self::response($type),
            $type instanceof InertiaProp => new InertiaProp($type->value, self::wrap($type->data)),
            $type instanceof CallableType => new CallableType($type->parameters, self::wrap($type->returnType)),
            $type instanceof UnionType => SurveyorType::either(...array_map(self::wrap(...), $type->types)),
            $type instanceof ArrayShapeType => SurveyorType::arrayShape($type->keyType, self::wrap($type->valueType)),
            $type instanceof ArrayType && $type->value !== [] => (new ArrayType(array_map(self::wrap(...), $type->value)))->withUnknownKeys($type->hasUnknownKeys()),
            Iterables::isCollection($type) && $type->contents() === null => (clone $type)->setGenericTypes(array_map(self::wrap(...), $type->genericTypes())),
            default => $type,
        };

        return $wrapped
            ->nullable($wrapped->isNullable() || $type->isNullable())
            ->optional($type->isOptional());
    }

    protected static function response(ResourceResponse $response): Type
    {
        $additional = $response->additional instanceof ArrayType ? $response->additional->value : [];

        // Laravel falls back to `data` when there are other keys to put next to the payload.
        $key = $response->wrap ?? ($additional === [] ? null : 'data');

        return $key === null
            ? $response->payload()
            : new ArrayType([$key => $response->payload(), ...$additional]);
    }
}
