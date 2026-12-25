<?php

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;

test('GitHub Pages contains only public pages with working navigation and assets', function (): void {
    $disk = Storage::fake('pages');
    config(['portfolio.publish_path' => $disk->path('')]);
    Vite::useHotFile($disk->path('hot'));

    $this->artisan('portfolio:publish')->assertSuccessful();

    $site = 'https://'.trim(file_get_contents(base_path('CNAME'))).'/';
    $folders = ['', 'project/', 'skills/', 'about/', 'contact/', 'lab-prints/'];
    $disk->assertExists(['CNAME', '.nojekyll', 'robots.txt', 'sitemap.xml', 'share.png']);
    foreach ($folders as $folder) {
        $html = $disk->get($folder.'index.html');
        expect($html)->not->toContain('localhost', '127.0.0.1', 'Admin dashboard', '/desk', '_token');
        $page = HTMLDocument::createFromString($html);
        expect($page->querySelector('form'))->toBeNull();
        expect($page->querySelector('link[rel="canonical"]')->getAttribute('href'))->toBe($site.$folder);
        expect($disk->get('sitemap.xml'))->toContain('<loc>'.$site.$folder.'</loc>');
        foreach ($page->querySelectorAll('a[href], link[href], img[src], script[src]') as $element) {
            $url = $element->getAttribute('href') ?? $element->getAttribute('src');
            if (str_starts_with($url, '#') || str_starts_with($url, 'https:') || str_starts_with($url, 'mailto:')) {
                continue;
            }

            $target = $folder.$url.(str_ends_with($url, '/') ? 'index.html' : '');
            expect($disk->path($target))->toBeFile();
        }
    }

    expect($disk->get('lab-prints/index.html'))->toContain('mailto:'.config('portfolio.email').'?subject=', '10% off');
    $disk->assertMissing(['admin/index.html', 'lab-prints/desk/index.html', '.env', 'index.php']);
});

test('publishing stops before copying a local Vite development URL', function (): void {
    $disk = Storage::fake('pages');
    config(['portfolio.publish_path' => $disk->path('')]);
    $disk->put('hot', 'http://localhost:5173');
    Vite::useHotFile($disk->path('hot'));

    $this->artisan('portfolio:publish')->assertFailed();

    $disk->assertMissing('index.html');
});
