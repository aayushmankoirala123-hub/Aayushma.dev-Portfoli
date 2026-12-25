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
        expect($page->querySelector('form:not([method="dialog"])'))->toBeNull();
        expect($page->querySelectorAll('h1'))->toHaveCount(1);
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
    expect($disk->get('welcome/index.html'))->toContain('content="0; url=../"', 'rel="canonical" href="'.$site.'"');
    $home = HTMLDocument::createFromString($disk->get('index.html'));
    expect($home->querySelectorAll('a[href="./lab-prints/"]'))->toHaveCount(1);
    expect($home->querySelector('header a[href="./lab-prints/"]'))->not->toBeNull();
    expect($home->querySelector('main #skills a[href="./skills/"]'))->not->toBeNull();
    expect($home->querySelector('main #projects a[href="./project/"]'))->not->toBeNull();
    expect($home->querySelector('main #contact a[href="./contact/"]'))->not->toBeNull();
    $disk->assertMissing(['admin/index.html', 'lab-prints/desk/index.html', '.env', 'index.php']);
});

test('the static form creates a local request using the configured offer without exposing a session or owner actions', function (): void {
    $disk = Storage::fake('pages');
    config([
        'portfolio.publish_path' => $disk->path(''),
        'lab_prints.discount_percent' => 15,
        'lab_prints.valid_days' => 3,
        'lab_prints.max_copies' => 4,
    ]);
    Vite::useHotFile($disk->path('hot'));

    $this->artisan('portfolio:publish')->assertSuccessful();

    $html = $disk->get('lab-prints/index.html');
    expect($html)->toContain('15% off', '3 days after confirmation', 'Save as image', 'Print / Save PDF', 'Copy request')
        ->not->toContain('Owner sign in', 'request_id', '_token', '/desk');
    $page = HTMLDocument::createFromString($html);
    expect($page->querySelector('form[method="dialog"][hidden]'))->not->toBeNull();
    expect($page->querySelector('form[action]'))->toBeNull();
    expect($page->querySelectorAll('form select[name="copies"] option'))->toHaveCount(4);
    expect($page->querySelector('form [name="name"][required]')?->getAttribute('maxlength'))->toBe('40');
    expect($page->querySelector('form [name="report"][required]')?->getAttribute('maxlength'))->toBe('100');
    expect($page->querySelector('#request-email')?->getAttribute('data-email'))->toBe(config('portfolio.email'));
    expect($page->querySelector('#ticket-code')?->textContent)->toBe('');
});

test('publishing stops before copying a local Vite development URL', function (): void {
    $disk = Storage::fake('pages');
    config(['portfolio.publish_path' => $disk->path('')]);
    $disk->put('hot', 'http://localhost:5173');
    Vite::useHotFile($disk->path('hot'));

    $this->artisan('portfolio:publish')->assertFailed();

    $disk->assertMissing('index.html');
});
