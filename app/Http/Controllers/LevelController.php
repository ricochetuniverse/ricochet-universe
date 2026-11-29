<?php

namespace App\Http\Controllers;

use App\Helpers\Str;
use App\Jobs\DownloadLevelSet;
use App\Jobs\ParseLevelSet;
use App\LevelSet;
use App\Rules\DiscordAttachmentUrl;
use App\Rules\ValidTimestamp;
use App\Services\LevelSetParser\GameVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class LevelController extends Controller
{
    public function index(Request $request)
    {
        $author = $request->input('author');
        $tag = $request->input('tag');
        $search = $request->input('search');
        $version = (int) $request->input('version');
        $prerelease = (bool) $request->input('prerelease', false);
        $orderBy = $request->input('orderBy');
        $orderDirection = $request->input('orderDir');

        $orderBy = in_array($orderBy, [
            'Name',
            'Author',
            'Rounds',
            'downloads',
            'Date_Posted',
            'overall_rating',
            'Stars',
        ], true) ? $orderBy : null;

        $orderDirection = in_array($orderDirection, ['DESC', 'ASC'], true) ? $orderDirection : 'ASC';

        if (! $orderBy) {
            $orderBy = 'downloads';
            $orderDirection = 'DESC';
        }

        // deprecated, it was old rating system based on RLW forums
        if ($orderBy === 'Stars') {
            $orderBy = 'overall_rating';
        }

        $levelSets = LevelSet::with([
            'visibleTagged',
            'mods',
        ]);

        $this->addOrderBysForLevelSets($levelSets, $orderBy, $orderDirection);

        if (is_string($author) && $author !== '') {
            $levelSets->where('author', $author);
        } else {
            $author = null;
        }

        if (is_string($tag) && $tag !== '') {
            $levelSets->whereHas('visibleTagged', function ($query) use ($tag) {
                $query->where('name', $tag);
            });
        } else {
            $tag = null;
        }

        if (is_string($search) && $search !== '') {
            $levelSets->where('name', 'LIKE', '%'.Str::escapeLike($search).'%');

            if ($author === null) {
                $levelSets->orWhere('author', 'LIKE', '%'.Str::escapeLike($search).'%');
            }
        } else {
            $search = null;
        }

        if ($version === GameVersion::LOST_WORLDS->value || $version === GameVersion::INFINITY->value) {
            $levelSets->where('game_version', $version);
        } else {
            $version = null;
        }

        if (! $prerelease) {
            $levelSets->published();
        }

        $filteredInput = [
            'author' => $author,
            'tag' => $tag,
            'search' => $search,
            'version' => $version,
            'prerelease' => $prerelease ? 1 : null,
            'orderBy' => $orderBy,
            'orderDir' => $orderDirection,
        ];

        $levelSets = $levelSets->paginate(10)->appends($filteredInput);

        return view('levels.index', [
            'filteredInput' => $filteredInput,
            'levelSets' => $levelSets,
            'orderBy' => $orderBy,
            'orderDirection' => $orderDirection,
        ]);
    }

    public function show(Request $request)
    {
        $name = $request->input('levelsetname');

        if (! is_string($name)) {
            throw new NotFoundHttpException;
        }

        $levelSet = LevelSet::where('name', $name)
            ->with([
                'levelRounds',
                'visibleTagged',
                'mods',
            ])
            ->firstOrFail();

        $authorIsSameForAllRounds = false;
        $brokenLevelSetWarning = false;

        if ($levelSet->levelRounds->isEmpty()) {
            dispatch(new DownloadLevelSet($levelSet))->chain([
                new ParseLevelSet($levelSet),
            ]);
        } else {
            $roundsWithSameAuthor = 0;
            $roundsWithNullAuthor = 0;
            foreach ($levelSet->levelRounds as $round) {
                if (! $round->image_file_name) {
                    $brokenLevelSetWarning = true;
                }

                if ($round->author === $levelSet->author) {
                    $roundsWithSameAuthor += 1;
                } elseif ($round->author === '') {
                    $roundsWithNullAuthor += 1;
                }
            }

            if ($roundsWithSameAuthor === $levelSet->levelRounds->count() || $roundsWithNullAuthor === $levelSet->levelRounds->count()) {
                $authorIsSameForAllRounds = true;
            }
        }

        return view('levels.show', [
            'levelSet' => $levelSet,
            'authorIsSameForAllRounds' => $authorIsSameForAllRounds,
            'brokenLevelSetWarning' => $brokenLevelSetWarning,
        ]);
    }

    public function edit(LevelSet $levelSet)
    {
        $checksum = '(unknown)';

        $fileName = $levelSet->downloaded_file_name;
        $disk = Storage::disk('levels');
        if ($disk->exists($fileName)) {
            $checksum = hash('sha256', $disk->get($fileName));
        }

        return view('levels.edit', [
            'levelSet' => $levelSet,
            'checksum' => $checksum,
        ]);
    }

    public function update(Request $request, LevelSet $levelSet)
    {
        $this->validate($request, [
            'created_at' => ['required', 'integer', new ValidTimestamp],
            'download_url' => [
                'required',
                new DiscordAttachmentUrl,
                'url',
                Rule::unique(LevelSet::class, 'alternate_download_url')
                    ->ignore($levelSet->id),
            ],
        ], [
            'download_url.unique' => 'The :attribute is already submitted.',
        ], [
            'download_url' => 'level set URL',
        ]);

        $levelSet->created_at = $request->input('created_at');
        $levelSet->alternate_download_url = $request->input('download_url');
        $levelSet->save();

        flash('Level set edited.')->success();

        return redirect($levelSet->getPermalink());
    }

    public function redirectMain(Request $request)
    {
        return redirect()->action('LevelController@index', $request->input(), Response::HTTP_MOVED_PERMANENTLY);
    }

    private function addOrderBysForLevelSets(Builder $levelSets, string $orderBy, string $orderDirection): void
    {
        $column = $this->convertUrlOrderByToDb($orderBy);

        $levelSets->orderBy($column, $orderDirection);

        // Fallback sorting when multiple level sets have the same value
        if ($column === 'created_at') {
            $levelSets->orderBy('id', $orderDirection);
        } else {
            $levelSets->orderBy('overall_rating', 'desc');
        }
    }

    private function convertUrlOrderByToDb($orderBy): ?string
    {
        $orders = [
            'Name' => 'name',
            'Author' => 'author',
            'Rounds' => 'rounds',
            'downloads' => 'downloads',
            'Date_Posted' => 'created_at',
            'overall_rating' => 'overall_rating',
            // 'Stars' => 'rating',
        ];

        return $orders[$orderBy] ?? null;
    }
}
