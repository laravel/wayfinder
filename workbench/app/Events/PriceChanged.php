<?php

namespace App\Events;

use App\Data\Price;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class PriceChanged implements ShouldBroadcast
{
    public function __construct(public Price $price)
    {
        //
    }

    public function broadcastOn(): Channel
    {
        return new Channel('prices');
    }
}
