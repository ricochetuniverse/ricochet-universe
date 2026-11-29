<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\LevelSetUploadProcessor;
use Carbon\Carbon;
use Database\Seeders\ReflexiveLevelSetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LevelSetUploadProcessorTest extends TestCase
{
    use RefreshDatabase;

    private const string FAKE_DOWNLOAD_URL = 'https://cdn.discordapp.com/attachments/123/123/Reflexive_B_Sides.RicochetI?ex=xxxxxxxx&is=xxxxxxxx&hm=xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx&';

    public function test_new_valid_level_set(): void
    {
        Http::fake([
            self::FAKE_DOWNLOAD_URL => file_get_contents(base_path('tests/fixtures/Reflexive B Sides.RicochetLW')),
        ]);
        $disk = Storage::fake('levels');

        $processor = new LevelSetUploadProcessor;
        $processor->url = self::FAKE_DOWNLOAD_URL;
        $processor->name = 'Reflexive B Sides';
        $processor->datePosted = Carbon::now();
        $processor->process();

        $this->assertDatabaseHas('level_sets', [
            'name' => 'Reflexive B Sides',
            'author' => 'Reflexive Entertainment',
        ]);

        $this->assertDatabaseCount('level_rounds', 26);
        $this->assertDatabaseHas('level_rounds', [
            'name' => 'Whirlpool',
            'author' => 'Ion',
            'note1' => '2 rings hidden under obstacles. Obstacles move when all 3 PU bricks over rings are destroyed',
            'source' => 'Ion/Reflexive B Sides/1',
        ]);

        $disk->assertExists('Reflexive B Sides.RicochetI');
    }

    public function test_invalid_download_url_wrong_host(): void
    {
        $this->expectExceptionMessageIsOrContains('The level set URL must be a valid Discord attachment URL.');

        $processor = new LevelSetUploadProcessor;
        $processor->url = 'https://example.com/fake.txt';
        $processor->name = 'fake';
        $processor->datePosted = Carbon::now();
        $processor->process();
    }

    public function test_invalid_download_url_wrong_extension(): void
    {
        $this->expectExceptionMessageIs('The level set URL must end with a .RicochetI or .RicochetLW file extension.');

        $processor = new LevelSetUploadProcessor;
        $processor->url = 'https://cdn.discordapp.com/attachments/123/123/fake.txt';
        $processor->name = 'fake';
        $processor->datePosted = Carbon::now();
        $processor->process();
    }

    public function test_level_set_name_already_exists(): void
    {
        $this->seed(ReflexiveLevelSetSeeder::class);

        $this->expectExceptionMessageIs('The level set name is already submitted.');

        $processor = new LevelSetUploadProcessor;
        $processor->url = self::FAKE_DOWNLOAD_URL;
        $processor->name = 'Reflexive B Sides';
        $processor->datePosted = Carbon::now();
        $processor->process();
    }

    public function test_level_set_with_mac_only_files(): void
    {
        Http::fake([
            self::FAKE_DOWNLOAD_URL => file_get_contents(base_path('tests/fixtures/Mac-only Detection Test.RicochetI')),
        ]);

        $this->expectExceptionMessageIsOrContains('This level set requires files that are only available on the Mac edition');

        $processor = new LevelSetUploadProcessor;
        $processor->url = self::FAKE_DOWNLOAD_URL;
        $processor->name = 'fake';
        $processor->datePosted = Carbon::now();
        $processor->process();
    }
}
