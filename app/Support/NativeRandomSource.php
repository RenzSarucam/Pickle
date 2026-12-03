<?php

namespace App\Support;

class NativeRandomSource implements RandomSource
{
    public function shuffle(array $items): array
    {
        shuffle($items);

        return $items;
    }

    public function choose(array $items): mixed
    {
        return $items[random_int(0, count($items) - 1)];
    }
}
