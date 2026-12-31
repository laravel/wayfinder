<?php

namespace App\Data;

use Illuminate\Contracts\Support\Arrayable;

/**
 * Its type is declared in workbench/types/data.d.ts, the way another generator would.
 */
class Price implements Arrayable
{
    public function __construct(public int $cents)
    {
        //
    }

    public function toArray(): array
    {
        return ['cents' => $this->cents];
    }
}
