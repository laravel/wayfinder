<?php

namespace Laravel\Wayfinder\Converters;

use Illuminate\Support\Str;
use Laravel\Ranger\Components\InertiaResponse;
use Laravel\Ranger\Components\Route;
use Laravel\Wayfinder\Langs\TypeScript;
use Laravel\Wayfinder\Support\ResourceProps;
use Laravel\Wayfinder\Support\RouteTypes;

class InertiaData extends Converter
{
    public function convert(InertiaResponse $response, Route $route): ?string
    {
        $segments = str(str_replace('::', '/', $response->component))
            ->split('/[\/.]/')
            // A page can be called errors/404, which is no name for a type.
            ->map(fn (string $part) => TypeScript::safeMethod(Str::studly($part), '_'));
        $fqn = $segments->prepend('Inertia.Pages')->join('.');
        $name = $segments->last();
        $type = $this->getType($response);

        RouteTypes::reference(TypeScript::addFqnToNamespaced($fqn, TypeScript::type($name, $type)->export()), $route);

        return $fqn;
    }

    protected function getType(InertiaResponse $response): string
    {
        $sharedData = 'Inertia.SharedData';

        if (count($response->data) === 0) {
            return $sharedData;
        }

        if ($replaced = InertiaSharedData::replacedBy($response->data)) {
            // Both at once would ask for a value that fits the shared type and the page's own.
            $sharedData = "Omit<{$sharedData}, ".implode(' | ', array_map(TypeScript::quote(...), $replaced)).'>';
        }

        return $sharedData.' & '.TypeScript::objectToTypeObject(array_map(ResourceProps::wrap(...), $response->data), false);
    }
}
