<?php

namespace App\Http\Controllers;

use App\Data\Price;
use App\Models\User;
use App\Support\Money;
use Inertia\Inertia;
use Inertia\Response;

class ClassReferenceController
{
    public function show(): Response
    {
        /** @var list<Price> $prices */
        $prices = [];

        return Inertia::render('ClassReference/Show', [
            'price' => new Money(500),
            'globalPrice' => new Price(500),
            'globalPrices' => $prices,
            'owner' => User::firstOrFail(),
            'ownerClass' => User::class,
            'session' => Inertia::once(fn () => ['id' => 1, 'name' => 'Taylor'])->fresh(false),
            'feed' => Inertia::defer(fn () => ['cursor' => 'abc'])->merge(),
        ]);
    }
}
