<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

/** Logo du salon : jamais recadré, transparence conservée, enregistré en WebP (léger sur mobile). */
class Logo
{
    public static function store(UploadedFile $file, ?string $old = null): string
    {
        $image = ImageManager::usingDriver(Driver::class)->decodePath($file->getRealPath());
        $image->orient();
        try {
            $image->trim(12);
        } catch (\Throwable) {
            // image unie : gardée telle quelle
        }
        $image->scaleDown(640, 320);

        $path = 'logos/'.Str::random(24).'.webp';
        Storage::disk('public')->put($path, (string) $image->encode(new WebpEncoder(quality: 85)));
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return $path;
    }
}
