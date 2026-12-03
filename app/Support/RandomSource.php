<?php

namespace App\Support;

interface RandomSource
{
    public function shuffle(array $items): array;

    public function choose(array $items): mixed;
}
