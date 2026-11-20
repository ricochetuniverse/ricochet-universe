<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class DiscordRedirectControllerTest extends TestCase
{
    public function test_working_invite(): void
    {
        Config::set('ricochet.discord_invite', 'abc');

        $response = $this->get('/discord');
        $response->assertRedirect('https://discord.gg/abc');
    }

    public function test_invalid_invite(): void
    {
        Config::set('ricochet.discord_invite', '');

        $response = $this->get('/discord');
        $response->assertNotFound();
    }
}
