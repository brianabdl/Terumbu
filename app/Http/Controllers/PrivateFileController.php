<?php

namespace App\Http\Controllers;

use App\Support\PrivateFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\PathTraversalDetected;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a private upload to someone holding a valid signed link from
 * PrivateFiles::url(). The `signed` middleware rejects any other request.
 */
class PrivateFileController extends Controller
{
    public function __invoke(Request $request, string $path): StreamedResponse
    {
        $disk = Storage::disk(PrivateFiles::DISK);

        try {
            abort_unless($disk->exists($path), 404);
        } catch (PathTraversalDetected) {
            abort(404);
        }

        $secondsLeft = max(0, (int) $request->query('expires') - now()->getTimestamp());

        return $disk->response($path, headers: [
            'Cache-Control' => "private, max-age={$secondsLeft}",
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
