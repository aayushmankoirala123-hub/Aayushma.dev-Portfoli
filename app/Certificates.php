<?php

namespace App;

use Illuminate\Support\Facades\File;

class Certificates
{
    /**
     * The gallery, counter and Pages export all use the same list of photos.
     *
     * @return list<array{filename: string, path: string, title: string, width: int, height: int}>
     */
    public static function photos(): array
    {
        $directory = config('portfolio.certificate_path');
        if (! is_dir($directory)) {
            return [];
        }

        $formats = [
            'jpg' => IMAGETYPE_JPEG,
            'jpeg' => IMAGETYPE_JPEG,
            'png' => IMAGETYPE_PNG,
            'webp' => IMAGETYPE_WEBP,
        ];
        $photos = [];

        foreach (File::files($directory) as $file) {
            $format = $formats[strtolower($file->getExtension())] ?? null;
            if (! $format || $file->isLink()) {
                continue;
            }

            $size = @getimagesize($file->getPathname());
            if (! $size || $size[2] !== $format) {
                continue;
            }

            $title = preg_replace('/[-_\s]+/u', ' ', $file->getFilenameWithoutExtension());
            $photos[] = [
                'filename' => $file->getFilename(),
                'path' => $file->getPathname(),
                'title' => trim($title) ?: 'Certificate',
                'width' => $size[0],
                'height' => $size[1],
            ];
        }

        return $photos;
    }
}
