<?php

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Vite;

test('GitHub Pages contains only public pages with working navigation and assets', function (): void {
    $disk = Storage::fake('pages');
    config(['portfolio.publish_path' => $disk->path(''), 'portfolio.online_prints' => true]);
    Vite::useHotFile($disk->path('hot'));

    $this->artisan('portfolio:publish')->assertSuccessful();

    $site = 'https://'.trim(file_get_contents(base_path('CNAME'))).'/';
    $folders = ['', 'project/', 'skills/', 'certificates/', 'about/', 'contact/', 'lab-prints/'];
    $disk->assertExists(['CNAME', '.nojekyll', 'robots.txt', 'sitemap.xml', 'share.png']);
    foreach ($folders as $folder) {
        $html = $disk->get($folder.'index.html');
        expect($html)->not->toContain('localhost', '127.0.0.1', 'Admin dashboard', '/desk', '_token', 'wa.me/', 'api.whatsapp.com', 'tel:', 'href="../notes/"');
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

            $target = $folder.rawurldecode($url).(str_ends_with($url, '/') ? 'index.html' : '');
            expect($disk->path($target))->toBeFile();
        }
    }

    expect($disk->get('lab-prints/index.html'))->toContain('href="../dashboard/"', '10% off')->not->toContain('mailto:');
    expect($disk->get('welcome/index.html'))->toContain('content="0; url=../"', 'rel="canonical" href="'.$site.'"');
    $home = HTMLDocument::createFromString($disk->get('index.html'));
    expect($home->querySelectorAll('a[href="./lab-prints/"]'))->toHaveCount(1);
    expect($home->querySelector('header a[href="./lab-prints/"]'))->not->toBeNull();
    expect($home->querySelector('main #skills a[href="./skills/"]'))->not->toBeNull();
    expect($home->querySelector('main a[href="./certificates/"] [data-certificate-count]'))->not->toBeNull();
    expect($home->querySelector('main #projects a[href="./project/"]'))->not->toBeNull();
    expect($home->querySelector('main #contact a[href="./contact/"]'))->not->toBeNull();
    $disk->assertMissing(['lab-prints/desk/index.html', '.env', 'index.php', 'schema.sql', 'print-api.js']);
    expect($disk->get('sitemap.xml'))->not->toContain('/admin/', '/dashboard/');
    $admin = $disk->get('admin/index.html');
    expect($disk->get('dashboard/index.html'))->toBe($admin);
    expect($admin)->toContain('noindex,nofollow', 'Username', 'Password', 'href="../lab-prints/"', 'href="../admin/pickups/"',
        "script-src 'self'", "connect-src 'self'", "form-action 'none'")
        ->not->toContain('ADMIN_DIGEST', 'ADMIN_KEY', 'localhost', '_token', 'owner.hash');
    $dashboard = HTMLDocument::createFromString($admin);
    expect($dashboard->querySelector('#desk-content[hidden]'))->not->toBeNull();
    expect($dashboard->querySelector('#desk-content[hidden] #print-lab'))->not->toBeNull();
    $disk->assertExists('print-lab.js');
    expect($disk->get('admin/pickups/index.html'))->not->toContain('print-lab.js');
    expect($dashboard->querySelector('#desk-content[hidden] #check-ticket'))->not->toBeNull();
    expect($dashboard->querySelector('#check-fields #pickup-name[required]'))->not->toBeNull();
    expect($dashboard->querySelector('#orders')?->textContent)->toBe('');
    expect($dashboard->querySelector('#pickup-backups'))->toBeNull();
    expect($dashboard->querySelector('input[type="password"]')?->hasAttribute('value'))->toBeFalse();
});

test('published certificate links encode special characters and keep the original photo filename', function (): void {
    $pages = Storage::fake('pages');
    $photos = Storage::fake('certificates');
    config(['portfolio.publish_path' => $pages->path(''), 'portfolio.certificate_path' => $photos->path('')]);
    Vite::useHotFile($pages->path('hot'));
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
    $photos->put('Git & GitHub.png', $png);
    $photos->put('Wrong.jpg', $png);
    $photos->put('Notes.txt', 'Private notes');

    $this->artisan('portfolio:publish')->assertSuccessful();

    expect($pages->get('certificates/photos/Git & GitHub.png'))->toBe($png);
    $pages->assertMissing(['certificates/photos/Wrong.jpg', 'certificates/photos/Notes.txt']);
    $page = HTMLDocument::createFromString($pages->get('certificates/index.html'));
    $link = $page->querySelector('main a[href$="photos/Git%20%26%20GitHub.png"]');
    expect($link)->not->toBeNull();
    expect($link->querySelector('img')?->getAttribute('src'))->toBe($link->getAttribute('href'));
    $skills = HTMLDocument::createFromString($pages->get('skills/index.html'));
    expect($skills->querySelector('main a[href="../certificates/"] [data-certificate-count]')?->textContent)->toContain('1');
});

test('retired notes routes and files stay out of the site without deleting stored files', function (): void {
    $pages = Storage::fake('pages');
    $notes = Storage::fake('notes');
    config(['portfolio.notes_path' => $notes->path(''), 'portfolio.publish_path' => $pages->path('')]);
    Vite::useHotFile($pages->path('hot'));
    $notes->put('Database-Systems/SQL & Joins.PDF', '%PDF-1.7');
    $notes->put('Class.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
    $notes->put('Bad.pdf', 'not a PDF');
    $notes->put('Private.txt', 'unpublished');

    $this->get('/notes')->assertNotFound();
    $this->get('/Notes')->assertNotFound();
    $this->artisan('portfolio:publish')->assertSuccessful();

    expect($pages->get('index.html'))->not->toContain('href="./notes/"', 'daily-quiz');
    expect($pages->get('sitemap.xml'))->not->toContain('/notes/');
    $notes->assertExists(['Database-Systems/SQL & Joins.PDF', 'Class.png', 'Private.txt']);
    $pages->assertMissing(['notes/index.html', 'notes/files/Database-Systems/SQL & Joins.PDF', 'notes/files/Class.png']);
    $pages->assertMissing(['notes/files/Bad.pdf', 'notes/files/Private.txt']);
});

test('the hosted form waits for a server ticket without exposing a session or asking for email', function (): void {
    $disk = Storage::fake('pages');
    config([
        'portfolio.publish_path' => $disk->path(''),
        'portfolio.online_prints' => true,
        'lab_prints.discount_percent' => 15,
        'lab_prints.valid_days' => 3,
        'lab_prints.max_copies' => 4,
    ]);
    Vite::useHotFile($disk->path('hot'));

    $this->artisan('portfolio:publish')->assertSuccessful();

    $html = $disk->get('lab-prints/index.html');
    expect($html)->toContain('15% off', 'Valid for 3 days', 'Save as image', 'Copy code', 'Print / Save PDF', 'Check status', 'Book &amp; get my code',
        "script-src 'self'", "connect-src 'self'", "form-action 'none'")
        ->not->toContain('mailto:', 'request_id', '_token', '/desk', 'Copy request');
    $page = HTMLDocument::createFromString($html);
    expect($page->querySelector('form[method="dialog"] button[disabled]'))->not->toBeNull();
    expect($page->querySelector('form[action]'))->toBeNull();
    expect($page->querySelectorAll('form select[name="copies"] option'))->toHaveCount(4);
    expect($page->querySelector('form [name="name"][required]')?->getAttribute('maxlength'))->toBe('40');
    expect($page->querySelector('form [name="report"][required]')?->getAttribute('maxlength'))->toBe('100');
    expect($page->querySelector('#online-ticket[hidden]'))->not->toBeNull();
    expect($page->querySelector('#online-ticket #share-options:not([open]) button#choose-chat[type="button"]'))->not->toBeNull();
    $desk = HTMLDocument::createFromString($disk->get('dashboard/index.html'));
    expect($desk->querySelector('#desk-content[hidden] #print-lab-original:not([open]) #lab-password[type="password"]'))->not->toBeNull();
    expect($desk->querySelector('#lab-rows')?->textContent)->toBe('');
    expect($disk->get('dashboard/index.html'))->not->toContain('PL1.', 'print-lab.enc', 'data-source=', 'owner.hash');
    expect($html)->not->toContain('id="print-lab"', 'id="print-lab-original"');
    expect($disk->get('admin/pickups/index.html'))->not->toContain('id="print-lab"', 'id="print-lab-original"');
    expect($desk->querySelector('#desk-content[hidden] #check-ticket #check-name[required]'))->not->toBeNull();
    expect($desk->querySelector('#check-ticket #check-code[required]'))->not->toBeNull();
    expect($desk->querySelector('#review-pickup[hidden]'))->not->toBeNull();
    expect($desk->querySelector('#pickup-name[required]'))->not->toBeNull();
    expect($page->querySelector('[data-payment][hidden]'))->not->toBeNull();
    expect($page->querySelector('[data-pickup-days]'))->toBeNull();
    expect($page->querySelector('#ticket-code')?->textContent)->toBe('');
});

test('in-person publishing isolates the device log and never claims the server received an order', function (): void {
    $disk = Storage::fake('pages');
    config(['portfolio.publish_path' => $disk->path(''), 'portfolio.online_prints' => false]);
    Vite::useHotFile($disk->path('hot'));
    $disk->put('admin/index.html', 'previous build');

    $this->artisan('portfolio:publish')->assertSuccessful();

    $disk->assertExists(['dashboard/index.html', 'admin/index.html', 'admin/pickups/index.html']);
    expect($disk->get('dashboard/index.html'))->toBe($disk->get('admin/index.html'));
    foreach (['dashboard/', 'admin/', 'admin/pickups/'] as $folder) {
        $html = $disk->get($folder.'index.html');
        $page = HTMLDocument::createFromString($html);
        expect($page->querySelector('#owner-login[method="dialog"] input[autocomplete="username"][required]'))->not->toBeNull();
        expect($page->querySelector('#owner-key[autocomplete="current-password"][required]'))->not->toBeNull();
        expect($page->querySelector('#desk-content[hidden]'))->not->toBeNull();
        expect($page->querySelector('#desk-content[hidden] #download-backup'))->not->toBeNull();
        expect($page->querySelector('#desk-content[hidden] #import-backup'))->not->toBeNull();
        expect($page->querySelector('#backup-file[type="file"][accept=".json,application/json"]'))->not->toBeNull();
        expect($html)->not->toContain('new-log', 'Create private log', 'owner.hash', 'dashboard-login.xml');
        expect($disk->get('sitemap.xml'))->not->toContain('/'.$folder);
    }
    expect($disk->get('admin/index.html'))->toContain('data-pickup-log', "connect-src 'none'", 'Cloud sync is off', 'noindex,nofollow')
        ->not->toContain('previous build', 'Owner password');
    expect($disk->get('admin/pickups/index.html'))->toContain('href="../../lab-prints/"');
    expect($disk->get('lab-prints/index.html'))
        ->toContain('data-pickup-days="7"', 'data-offer="10"', 'This ticket stays on your device', 'Create my ticket')
        ->not->toContain('mailto:', 'Owner sign in', 'Check status', 'Book &amp; get my code');
});

test('publishing stops before copying a local Vite development URL', function (): void {
    $disk = Storage::fake('pages');
    config(['portfolio.publish_path' => $disk->path('')]);
    $disk->put('hot', 'http://localhost:5173');
    Vite::useHotFile($disk->path('hot'));

    $this->artisan('portfolio:publish')->assertFailed();

    $disk->assertMissing('index.html');
});

test('the Worker renders online booking and owner pages without touching GitHub Pages or uploading notes', function (): void {
    $pages = Storage::fake('pages');
    $worker = Storage::fake('worker');
    $pages->put('dashboard/index.html', 'existing page');
    config([
        'portfolio.publish_path' => $pages->path(''),
        'portfolio.worker_path' => $worker->path(''),
        'portfolio.online_prints' => false,
    ]);
    Vite::useHotFile($pages->path('hot'));

    $this->artisan('portfolio:publish', ['--worker' => true])->assertSuccessful();

    expect($worker->allFiles())->toEqualCanonicalizing([
        '_headers', 'print-lab.js', 'dashboard/index.html', 'admin/index.html', 'admin/pickups/index.html', 'lab-prints/index.html',
    ]);
    expect($pages->get('dashboard/index.html'))->toBe('existing page');
    expect($worker->get('dashboard/index.html'))->toContain('id="owner-login"', 'noindex,nofollow')
        ->not->toContain('data-pickup-log');
    expect($worker->get('admin/pickups/index.html'))->toContain('data-pickup-log', 'Import backup');
    expect($worker->get('lab-prints/index.html'))->toContain('Book &amp; get my code', 'href="../dashboard/"')
        ->not->toContain('data-pickup-days');
});
