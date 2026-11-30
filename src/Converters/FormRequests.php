<?php

namespace Laravel\Wayfinder\Converters;

use Illuminate\Support\Collection;
use Laravel\Ranger\Components\Route;
use Laravel\Ranger\Components\Validator;
use Laravel\Wayfinder\Langs\TypeScript;
use Laravel\Wayfinder\Validation\Rules;
use ReflectionClass;

class FormRequests extends Converter
{
    protected const DEFAULT = 'Record<string, unknown>';

    protected array $named = [];

    protected array $controllers = [];

    protected array $nullValidators = [];

    public function add(?Validator $validator, Route $route): void
    {
        if ($validator === null) {
            $this->nullValidators[$this->routeControllerRequestKey($route)] ??= [];
            $this->nullValidators[$this->routeControllerRequestKey($route)][] = $route;

            return;
        }

        if ($route->hasController()) {
            $this->controllers[$this->routeControllerRequestKey($route)] ??= [];
            $this->controllers[$this->routeControllerRequestKey($route)][] = [$validator, $route];
        }
    }

    public function convert(): void
    {
        foreach ($this->named as $info) {
            $validator = $info[0][0];

            $block = TypeScript::addFqnToNamespaced(
                $validator->name,
                TypeScript::type(
                    str($validator->name)->afterLast('\\')->toString(),
                    $this->resolveDefinition($validator->rules),
                )->export(),
            );

            foreach ($info as $i) {
                $block->referenceMethod($i[1]->controller(), $i[1]->method(), $i[1]->controllerPath());
            }

            $block->link($validator->name, (new ReflectionClass($validator->name))->getFileName());
        }

        foreach ($this->controllers as $info) {
            $this->addControllerDefinition(
                array_column($info, 1),
                $this->resolveDefinition($info[0][0]->rules),
            );
        }

        foreach ($this->nullValidators as $routes) {
            $this->addControllerDefinition($routes, self::DEFAULT);
        }
    }

    protected function resolveDefinition($rules): string
    {
        $rulesCollection = collect($rules);

        $internalDefinition = $rulesCollection
            ->map(fn ($fieldRules, $key) => $this->toDefinition($fieldRules, $key, 1, $rulesCollection))
            ->values()
            ->implode(PHP_EOL);

        if ($internalDefinition === '') {
            return self::DEFAULT;
        }

        return '{'.$internalDefinition.'}';
    }

    protected function routeControllerRequestKey(Route $route): string
    {
        return TypeScript::fqn(
            $route->controller(),
            ucwords($route->method()),
            'Request',
        );
    }

    protected function addControllerDefinition(array $routes, string $definition): void
    {
        $type = TypeScript::type('Request', $definition)->export();

        foreach ($routes as $route) {
            $type->referenceMethod(
                $route->controller(),
                $route->method(),
                $route->controllerPath(),
            );
        }

        TypeScript::addFqnToNamespaced(
            $this->routeControllerRequestKey($routes[0]),
            $type,
        );
    }

    protected function toDefinition($rules, $key, $indent = 1, ?Collection $allRules = null)
    {
        $rawKey = $key;
        $key = TypeScript::quoteKey($key);
        $def = TypeScript::indent($key, $indent);

        if ($this->isRuleList($rules)) {
            $collection = $rules instanceof Collection ? $rules : collect($rules);
            $elementType = $allRules ? $this->resolveElementType($allRules, (string) $rawKey) : null;
            $rulesHelper = new Rules($collection, $elementType);

            if ($rulesHelper->isRequired()) {
                $def .= ': ';
            } else {
                $def .= '?: ';
            }

            $def .= $rulesHelper->resolveFieldType().';';

            return $def;
        }

        $wildcard = in_array('*', array_keys($rules instanceof Collection ? $rules->all() : $rules));
        $subDef = '';

        foreach ($rules as $subKey => $subRules) {
            if ($subKey === '*') {
                foreach ($subRules as $grandKey => $subRule) {
                    $subDef .= PHP_EOL.$this->toDefinition($subRule, $grandKey, $indent + 1);
                }
            } else {
                $subDef .= PHP_EOL.$this->toDefinition($subRules, $subKey, $indent + 1);
            }
        }

        // Match any colon without a preceding question mark
        if (preg_match('/(?<!\?)\:/', $subDef) || $wildcard) {
            // If anything below is required,
            // we need to ensure the parent is also required
            $def .= ': {';
        } else {
            $def .= '?: {';
        }

        $def .= $subDef;

        if ($wildcard) {
            $def .= PHP_EOL.TypeScript::indent('}[]');
        } else {
            $def .= PHP_EOL.TypeScript::indent('}');
        }

        return $def;
    }

    protected function resolveElementType(Collection $allRules, string $key): ?string
    {
        $wildcardKey = $key.'.*';
        $wildcardRules = $allRules->get($wildcardKey);

        if (! $this->isRuleList($wildcardRules)) {
            return null;
        }

        return (new Rules(
            $wildcardRules instanceof Collection ? $wildcardRules : collect($wildcardRules),
            $this->resolveElementType($allRules, $wildcardKey),
        ))->resolveFieldType();
    }

    protected function isRuleList(mixed $rules): bool
    {
        return ($rules instanceof Collection && array_is_list($rules->all()))
            || (is_array($rules) && array_is_list($rules));
    }
}
