<?php
namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class SafeImage
{
    public function store(UploadedFile $file, string $folder): string
    {
        $bytes = $file->get();
        $image = is_string($bytes) ? @imagecreatefromstring($bytes) : false;
        if (! $image) throw ValidationException::withMessages(['images' => 'Unable to decode the uploaded image.']);
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, 1600 / max($width, $height));
        if ($scale < 1) $image = imagescale($image, (int) round($width * $scale), (int) round($height * $scale));
        // WebP needs true color, and re-encoding drops the EXIF rotation that phones rely on.
        if ($image) {
            imagepalettetotruecolor($image);
            $exif = function_exists('exif_read_data') ? @exif_read_data($file->getRealPath()) : false;
            $image = match ($exif['Orientation'] ?? 1) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => $image,
            };
        }
        ob_start();
        $ok = $image && imagewebp($image, null, 85);
        $encoded = ob_get_clean();
        $path = $folder.'/'.Str::uuid().'.webp';
        if (! $ok || ! $encoded) {
            throw ValidationException::withMessages(['images' => 'Unable to encode the uploaded image.']);
        }
        if (config('retecho.database_images')) {
            $path = 'db/'.$path;
            DB::table('private_images')->insert(['path' => $path, 'encoded' => base64_encode($encoded)]);
        } elseif (! Storage::disk('local')->put($path, $encoded)) {
            throw ValidationException::withMessages(['images' => 'Unable to store the uploaded image.']);
        }
        return $path;
    }

    public function response(string $path, int $ttl): Response
    {
        $headers = ['Content-Type' => 'image/webp', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age='.$ttl];
        if (str_starts_with($path, 'db/')) {
            $encoded = DB::table('private_images')->where('path', $path)->value('encoded');
            abort_unless(is_string($encoded), 404);
            return response(base64_decode($encoded, true), 200, $headers);
        }
        abort_unless(Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path, headers: $headers);
    }

    public function delete(array|string $paths): void
    {
        foreach ((array) $paths as $path) {
            if (str_starts_with($path, 'db/')) {
                DB::table('private_images')->where('path', $path)->delete();
            } else {
                Storage::disk('local')->delete($path);
            }
        }
    }
}
