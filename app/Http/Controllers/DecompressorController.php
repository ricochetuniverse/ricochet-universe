<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Facades\URL;

class DecompressorController extends Controller
{
    public function index()
    {
        return view('decompressor', [
            'dotnetLoaderUrl' => $this->getDotnetLoaderUrl(),
        ]);
    }

    private function getDotnetLoaderUrl(): string
    {
        $file = file_get_contents(base_path('package.json'));
        if ($file === false) {
            return '';
        }

        try {
            $json = json_decode($file, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $json = null;
        }

        if ($json === null) {
            return '';
        }

        $version = $json['dependencies']['@ricochetuniverse/nuvelocity-unpacker'];

        return URL::to('/build/nuvelocity-unpacker/'.$version.'/dotnet.js');
    }
}
