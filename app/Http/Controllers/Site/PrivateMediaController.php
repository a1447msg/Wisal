<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Private files: signed short-lived URL + authenticated + policy check, every request. */
class PrivateMediaController extends Controller
{
    public function __invoke(Request $request, Media $media)
    {
        abort_unless($request->user()->can('download', $media), 403);
        abort_unless(Storage::disk($media->disk)->exists($media->path), 404);
        Audit::log('media.downloaded', $media);

        return Storage::disk($media->disk)->download($media->path, $media->original_name, [
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Content-Security-Policy' => "default-src 'none'",
        ]);
    }
}
