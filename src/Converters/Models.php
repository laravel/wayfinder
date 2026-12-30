<?php

namespace Laravel\Wayfinder\Converters;

use Illuminate\Support\Str;
use Laravel\Ranger\Components\Model;
use Laravel\Surveyor\Types\Type;
use Laravel\Wayfinder\Langs\TypeScript;

class Models extends Converter
{
    public function convert(Model $model): null
    {
        $properties = $model->visibleProperties();

        if ($model->snakeCaseAttributes()) {
            $snakeCased = [];

            foreach ($properties as $key => $value) {
                $name = Str::snake($key);

                // A loaded relation takes the place of a column with the same name.
                $snakeCased[$name] = isset($snakeCased[$name])
                    ? Type::either($snakeCased[$name]->required(), $value->required())->optional($snakeCased[$name]->isOptional() && $value->isOptional())
                    : $value;
            }

            $properties = $snakeCased;
        }

        TypeScript::addFqnToNamespaced(
            $model->name,
            TypeScript::type(
                str($model->name)->afterLast('\\'),
                TypeScript::objectToTypeObject($properties, false, open: $model->hasUnknownColumns()),
            )
                ->referenceClass($model->name, $model->filePath())
                ->export(),
        );

        return null;
    }
}
