<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Images embedded inside the body of templates / individual emails / campaigns. They're served
// from a public URL (not inlined as base64) because Gmail and most webmail clients strip data:
// images - so the <img src> must point to something the recipient's client can download.
// Streamed through a route instead of the public/storage symlink, which the hosting doesn't have.
class EmailImageController extends Controller
{
    private const DIRECTORY = 'email-images';

    public function store(Request $request)
    {
        $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ], [
            'image.mimes' => 'Formato no soportado. Usa JPG, PNG, GIF o WEBP.',
            'image.max' => 'La imagen no puede pesar mas de 5 MB.',
        ]);

        $file = $request->file('image');
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'png');
        $filename = now()->format('Ymd').'-'.Str::random(24).'.'.$extension;

        Storage::putFileAs(self::DIRECTORY, $file, $filename);

        return response()->json([
            'url' => route('mailing.image', $filename),
        ]);
    }

    public function show(string $filename)
    {
        $path = self::DIRECTORY.'/'.basename($filename);

        abort_unless(Storage::exists($path), 404);

        return Storage::response($path, null, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
