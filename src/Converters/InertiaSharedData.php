<?php

namespace Laravel\Wayfinder\Converters;

use Laravel\Ranger\Components\InertiaSharedData as SharedDataComponent;
use Laravel\Surveyor\Types\ArrayShapeType;
use Laravel\Surveyor\Types\ArrayType;
use Laravel\Surveyor\Types\Type;
use Laravel\Wayfinder\Langs\TypeScript;
use Laravel\Wayfinder\Langs\TypeScript\Imports;
use Laravel\Wayfinder\Results\Result;
use Laravel\Wayfinder\Support\ResourceProps;

class InertiaSharedData extends Converter
{
    protected bool $withModuleOverride = true;

    /**
     * @var list<string>
     */
    protected static array $keys = [];

    /**
     * The shared props a page replaces when it has props of the same name.
     *
     * @param  array<string, mixed>  $props
     * @return list<string>
     */
    public static function replacedBy(array $props): array
    {
        return array_values(array_intersect(self::$keys, array_map(strval(...), array_keys($props))));
    }

    public function withModuleOverride(bool $withModuleOverride): void
    {
        $this->withModuleOverride = $withModuleOverride;
    }

    /**
     * Any page may sit behind any of the app's Inertia middleware, so the one
     * SharedData type covers them all: what only some of them share is optional.
     *
     * @return array<Result>
     */
    public function convert(SharedDataComponent ...$middleware): array
    {
        self::$keys = [];

        if ($middleware === []) {
            return [];
        }

        $data = Type::collapseArrays(Type::either(...array_map(fn ($shared) => ResourceProps::wrap($shared->data), $middleware)));

        self::$keys = $data instanceof ArrayType ? array_map(strval(...), $data->keys()) : [];

        TypeScript::addFqnToNamespaced(
            'Inertia.SharedData',
            TypeScript::type(
                'SharedData',
                TypeScript::fromSurveyorType($data),
            )->export(),
        );

        $results = [];

        if ($this->withModuleOverride && $data instanceof ArrayType) {
            $results[] = $this->moduleOverrideResult($data, array_unique(array_column($middleware, 'withAllErrors')));
        }

        return $results;
    }

    /**
     * @param  array<bool>  $withAllErrors  Every value the middleware use.
     */
    protected function moduleOverrideResult(ArrayType $data, array $withAllErrors): Result
    {
        $object = ['sharedPageProps' => $data->value];

        if (in_array(true, $withAllErrors, true)) {
            $messages = new ArrayShapeType(Type::int(), Type::string());

            $object['errorValueType'] = TypeScript::fromSurveyorType(
                in_array(false, $withAllErrors, true) ? Type::either(Type::string(), $messages) : $messages,
            );
        }

        $typeObject = TypeScript::objectToTypeObject($object, false);

        preg_match_all('/(?<!\.)([A-Z][a-zA-Z0-9]*)(?=\.[A-Z])/', $typeObject, $matches);

        $importsHelper = Imports::create()->addSideEffect('@inertiajs/core');

        if (count($matches[0]) > 0) {
            $importsHelper->add('./types', $matches[0]);
        }

        $imports = [(string) $importsHelper, '', ''];

        $module = TypeScript::module(
            '@inertiajs/core',
            TypeScript::interface(
                'InertiaConfig',
                trim($typeObject, '{}'),
            )->export(),
        );

        return new Result('inertia-config.d.ts', implode(PHP_EOL, $imports).$module);
    }
}
