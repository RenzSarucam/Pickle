<?php

namespace Tests\Feature;

use Tests\Support\DomainTestCase;

class VisitorDateTest extends DomainTestCase
{
    public function test_header_defaults_to_davao_without_location_headers(): void
    {
        $this->get('/players')->assertOk()->assertSee('Davao')->assertSee('Default location: Davao');
    }

    public function test_detected_city_uses_its_local_calendar_date(): void
    {
        $this->travelTo(now()->setTimezone('UTC')->setDate(2026, 12, 3)->setTime(20, 0));
        $this->withHeaders(['X-Vercel-IP-City' => 'Los%20Angeles', 'X-Vercel-IP-Timezone' => 'America/Los_Angeles'])
            ->get('/players')->assertOk()->assertSee('Los Angeles')->assertSee('Thu, Dec 3, 2026')
            ->assertSee('Approximate location based on your network');
        $this->withHeaders(['X-Vercel-IP-City' => 'Davao', 'X-Vercel-IP-Timezone' => 'Asia/Manila'])
            ->get('/players')->assertOk()->assertSee('Davao')->assertSee('Fri, Dec 4, 2026');
    }

    public function test_invalid_location_falls_back_and_city_text_is_escaped(): void
    {
        $this->withHeaders(['X-Vercel-IP-City' => 'Tokyo', 'X-Vercel-IP-Timezone' => 'invalid/timezone'])
            ->get('/players')->assertOk()->assertSee('Default location: Davao');
        $this->withHeaders(['X-Vercel-IP-City' => '%3Cscript%3Ealert(1)%3C%2Fscript%3E', 'X-Vercel-IP-Timezone' => 'Asia/Manila'])
            ->get('/players')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }
}
