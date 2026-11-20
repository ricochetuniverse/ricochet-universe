<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\LevelSet;
use Database\Seeders\ReflexiveLevelSetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index(): void
    {
        $this->seed(ReflexiveLevelSetSeeder::class);
        $levelSet = LevelSet::factory()->create();

        $response = $this->get('/about');

        $response->assertOk();
        $response->assertSeeText('About Ricochet Universe');
        $response->assertSeeText('Classic Style (1 level)');
        $response->assertSeeText($levelSet->author.' ('.$levelSet->rounds.' levels)');
        $response->assertSeeText('Reflexive (26 levels)');
    }
}
