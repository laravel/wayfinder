<?php

namespace Laravel\Wayfinder\Langs\TypeScript;

use Stringable;

class TypeObjectBuilder implements Stringable
{
    protected bool $inline = false;

    protected bool $open = false;

    /**
     * @var list<ObjectKeyValueBuilder>
     */
    protected $keyValuePairs = [];

    public function inline(): static
    {
        $this->inline = true;

        return $this;
    }

    /**
     * Whether the object holds more keys than the ones listed.
     */
    public function open(bool $open = true): static
    {
        $this->open = $open;

        return $this;
    }

    public function key(string $key): ObjectKeyValueBuilder
    {
        $keyValue = new ObjectKeyValueBuilder($key);
        $keyValue->shorthand(false);

        $this->keyValuePairs[] = $keyValue;

        return $keyValue;
    }

    public function __toString(): string
    {
        return '{ '.implode(', ', [...$this->keyValuePairs, ...($this->open ? ['[key: string]: unknown'] : [])]).' }';
    }
}
