<?php

namespace App;

use Illuminate\Support\Facades\File;

class Notes
{
    /**
     * A folder like notes/Database-Systems becomes a subject. Files in notes itself are general.
     *
     * @return list<array{file: string, path: string, title: string, subject: string, type: string, size: string, modified: int}>
     */
    public static function all(): array
    {
        $root = config('portfolio.notes_path');
        if (! is_dir($root)) {
            return [];
        }

        $notes = [];
        foreach ([$root, ...File::directories($root)] as $directory) {
            if (is_link($directory)) {
                continue;
            }

            $folder = $directory === $root ? '' : basename($directory);
            foreach (File::files($directory) as $file) {
                if ($file->isLink() || ! self::supported($file->getPathname(), strtolower($file->getExtension()))) {
                    continue;
                }

                $notes[] = [
                    'file' => ($folder === '' ? '' : $folder.'/').$file->getFilename(),
                    'path' => $file->getPathname(),
                    'title' => self::caption($file->getFilenameWithoutExtension()) ?: 'Class note',
                    'subject' => self::caption($folder) ?: 'General',
                    'type' => strtoupper($file->getExtension()),
                    'size' => $file->getSize() >= 1048576 ? round($file->getSize() / 1048576, 1).' MB' : ceil($file->getSize() / 1024).' KB',
                    'modified' => $file->getMTime(),
                ];
            }
        }

        usort($notes, fn (array $a, array $b): int => $b['modified'] <=> $a['modified'] ?: strnatcasecmp($a['file'], $b['file']));

        return $notes;
    }

    private static function caption(string $value): string
    {
        return trim(preg_replace('/[-_\s]+/u', ' ', $value));
    }

    private static function supported(string $path, string $extension): bool
    {
        if ($extension === 'pdf') {
            return file_get_contents($path, false, null, 0, 5) === '%PDF-';
        }

        $type = match ($extension) {
            'jpeg', 'jpg' => IMAGETYPE_JPEG,
            'png' => IMAGETYPE_PNG,
            'webp' => IMAGETYPE_WEBP,
            default => null,
        };

        return $type && (@getimagesize($path)[2] ?? null) === $type;
    }
}
