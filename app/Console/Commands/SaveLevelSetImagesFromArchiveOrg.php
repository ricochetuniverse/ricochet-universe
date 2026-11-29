<?php

namespace App\Console\Commands;

use App\Http\Controllers\API\LevelSetImageController;
use App\LevelSet;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Save old level set images from archive.org for use at LevelSetImageController
 *
 * @see https://gitlab.com/ngyikp/ricochet-levels/-/issues/14
 */
#[Signature('ricochet:save-level-set-images-archive-org')]
#[Description('Save old level set images (version 1) from archive.org')]
class SaveLevelSetImagesFromArchiveOrg extends Command
{
    private const string FALLBACK_URL = 'https://web.archive.org/web/20171205000449im_/http://www.ricochetInfinity.com/levels/';
    // private const string FALLBACK_URL = 'https://web.archive.org/web/20171205000449im_/http://www.ricochetlostworlds.com/levels/';
    // private const string FALLBACK_URL = 'https://web.archive.org/web/20041217151139if_/http://ricochet-lost-worlds.com:80/levels/';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $disk = Storage::disk('legacy-levelset-images');

        $levels = LevelSet::where('image_url', 'LIKE', 'images/%')->get();

        $this->info('Found '.$levels->count().' level sets to download images');

        /** @var \Illuminate\Support\Collection<int, LevelSet> $levels */
        foreach ($levels as $i => $level) {
            $this->output->write('#'.($i + 1).' Downloading '.$level->image_url);
            try {
                $response = Http::get(self::FALLBACK_URL.$level->image_url);

                if ($response->successful()) {
                    $fileName = Str::after(rawurldecode($level->image_url), 'images/');
                    $disk->put($fileName, $response->getBody());

                    $this->output->write(' (done)');
                } else {
                    $this->output->write(' (failed with HTTP '.$response->status().')');
                }
            } catch (ConnectionException $exception) {
                $this->output->write(' (failed to connect: '.$exception->getMessage().')');
            }

            $this->newLine();
            sleep(2); // avoid archive.org rate-limit
        }
    }
}
