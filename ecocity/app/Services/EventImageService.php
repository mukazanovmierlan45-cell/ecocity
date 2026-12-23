<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Готовит изображения мероприятий средствами GD: две версии 16:9 в WebP.
 * Исходный файл и его имя не сохраняются.
 */
class EventImageService
{
    private const SIZES = ['thumb' => [400, 225], 'full' => [1200, 675]];

    private const QUALITY = 82;

    /** Возвращает базовое имя созданных файлов. */
    public function store(UploadedFile $file): string
    {
        // Снимок 6000×6000 занимает в памяти около 150 МБ.
        ini_set('memory_limit', '512M');

        $source = @imagecreatefromstring($file->getContent())
            ?: throw ValidationException::withMessages(['image' => __('validation.mimes')]);
        $source = $this->rotate($source, $file);
        $name = (string) Str::uuid();

        foreach (self::SIZES as $size => [$width, $height]) {
            Storage::disk('public')->put($this->path($name, $size), $this->webp($this->cover($source, $width, $height)));
        }

        return $name;
    }

    public function delete(?string $name): void
    {
        if ($name) {
            Storage::disk('public')->delete(array_map(fn (string $size) => $this->path($name, $size), array_keys(self::SIZES)));
        }
    }

    private function path(string $name, string $size): string
    {
        return "events/$name-$size.webp";
    }

    /** Масштабирует с обрезкой по центру. */
    private function cover(GdImage $source, int $width, int $height): GdImage
    {
        $scale = min(imagesx($source) / $width, imagesy($source) / $height);
        $cropWidth = (int) round($width * $scale);
        $cropHeight = (int) round($height * $scale);

        $target = imagecreatetruecolor($width, $height);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled(
            $target, $source, 0, 0,
            intdiv(imagesx($source) - $cropWidth, 2), intdiv(imagesy($source) - $cropHeight, 2),
            $width, $height, $cropWidth, $cropHeight,
        );

        return $target;
    }

    private function webp(GdImage $image): string
    {
        ob_start();
        $saved = imagewebp($image, null, self::QUALITY);
        $data = (string) ob_get_clean();

        return $saved && $data !== '' ? $data : throw new RuntimeException('GD не смог сохранить изображение в WebP.');
    }

    /** Телефоны хранят поворот снимка в EXIF, а GD его не учитывает. */
    private function rotate(GdImage $image, UploadedFile $file): GdImage
    {
        if ($file->getMimeType() !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $angle = match (@exif_read_data($file->getPathname())['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }
}
