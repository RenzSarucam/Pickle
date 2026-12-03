<?php

namespace App\Support;

use DateTimeZone;
use Illuminate\Http\Request;

/** Presentation only: never use approximate network location for authorization. */
final class VisitorLocation
{
    private function __construct(
        public readonly string $city,
        public readonly string $timezone,
        public readonly bool $detected,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $city = trim(rawurldecode($request->header('x-vercel-ip-city', '')));
        $timezone = $request->header('x-vercel-ip-timezone', '');
        if ($city === '' || ! mb_check_encoding($city, 'UTF-8') || mb_strlen($city) > 100
            || preg_match('/[<>\p{C}]/u', $city)
            || ! in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            return new self('Davao', 'Asia/Manila', false);
        }

        return new self($city, $timezone, true);
    }
}
