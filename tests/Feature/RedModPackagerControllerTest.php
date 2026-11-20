<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class RedModPackagerControllerTest extends TestCase
{
    public function test_index(): void
    {
        $response = $this->get('/red-mod-packager');

        $response->assertOk();
        $response->assertSeeText('RED Mod Packager');
    }
}
