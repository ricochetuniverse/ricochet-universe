<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class ToolsControllerTest extends TestCase
{
    public function test_index(): void
    {
        $response = $this->get('/tools');

        $response->assertOk();
        $response->assertSeeText('Tools');
        $response->assertSeeText('Decompressor');
        $response->assertSeeText('RED mod packager');
        $response->assertDontSeeText('Data browser');
        $response->assertDontSeeText('Image to canvas');
    }
}
