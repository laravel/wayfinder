<?php

namespace Laravel\Wayfinder\Converters;

use Laravel\Ranger\Components\JsonApiResponse;
use Laravel\Ranger\Components\Route;
use Laravel\Surveyor\Types\Contracts\Type;
use Laravel\Wayfinder\Langs\TypeScript;

class JsonApiData extends Converter
{
    public function convert(JsonApiResponse $response, Route $route): ?string
    {
        if (! $route->hasController()) {
            return null;
        }

        $resourceObject = TypeScript::typeObject();
        $resourceObject->key('id')->value('string');
        $resourceObject->key('type')->value('string');

        if (! empty($response->attributes)) {
            $resourceObject->key('attributes')
                ->value((string) TypeScript::objectToTypeObject($response->attributes, false))
                ->optional();
        }

        if (! empty($response->relationships)) {
            $resourceObject->key('relationships')
                ->value((string) TypeScript::objectToTypeObject($response->relationships, false))
                ->optional();
        }

        if (! empty($response->links)) {
            $resourceObject->key('links')
                ->value($response->links instanceof Type ? TypeScript::fromSurveyorType($response->links) : (string) TypeScript::objectToTypeObject($response->links, false))
                ->optional();
        }

        if (! empty($response->meta)) {
            $resourceObject->key('meta')
                ->value((string) TypeScript::objectToTypeObject($response->meta, false))
                ->optional();
        }

        $dataType = (string) $resourceObject;

        $document = TypeScript::typeObject();
        $document->key('data')->value($response->isCollection ? $dataType.'[]' : $dataType);

        if (! empty($response->relationships)) {
            $document->key('included')
                ->value('{ id: string, type: string, attributes?: Record<string, unknown>, relationships?: Record<string, unknown>, links?: Record<string, unknown>, meta?: Record<string, unknown> }[]')
                ->optional();
        }

        foreach ($response->additional as $key => $type) {
            $document->key($key)->value($type instanceof Type ? TypeScript::fromSurveyorType($type) : (string) $type);
        }

        return (string) $document;
    }
}
