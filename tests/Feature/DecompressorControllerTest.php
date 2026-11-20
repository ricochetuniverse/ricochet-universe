<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class DecompressorControllerTest extends TestCase
{
    public function test_index(): void
    {
        $response = $this->get('/decompressor');

        $response->assertOk();
        $response->assertSeeText('Decompressor');
    }
}
