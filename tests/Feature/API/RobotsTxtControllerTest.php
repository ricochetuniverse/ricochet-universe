<?php

declare(strict_types=1);

namespace Tests\Feature\API;

use Tests\TestCase;

class RobotsTxtControllerTest extends TestCase
{
    public function test_index(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertSeeText('User-agent: *');
    }
}
