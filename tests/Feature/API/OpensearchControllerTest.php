<?php

declare(strict_types=1);

namespace Tests\Feature\API;

use Tests\TestCase;

class OpensearchControllerTest extends TestCase
{
    public function test_index(): void
    {
        $response = $this->get('/opensearch.xml');

        $response->assertOk();
        $response->assertSeeText('Ricochet Levels Search');
        $response->assertHeader('Content-Type', 'application/opensearchdescription+xml');
    }
}
