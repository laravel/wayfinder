<?php

namespace Laravel\Wayfinder\Converters;

use Laravel\Ranger\Components\JsonResponse;
use Laravel\Ranger\Components\Route;
use Laravel\Surveyor\Types\Contracts\Type;
use Laravel\Wayfinder\Langs\TypeScript;

class JsonData extends Converter
{
    public function convert(JsonResponse $response, Route $route): ?string
    {
        if ($route->hasController()) {
            return $response->data instanceof Type
                ? TypeScript::fromSurveyorType($response->data)
                : TypeScript::objectToRecord($response->data, false);
        }

        return null;
    }
}
