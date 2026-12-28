<?php

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Storage;

test('each portfolio page is available directly with same-tab navigation', function (string $path, string $name, array $content): void {
    $response = $this->get($path);

    $response->assertOk()->assertSeeHtml($content);
    $page = HTMLDocument::createFromString($response->getContent());
    expect($page->querySelectorAll('h1'))->toHaveCount(1);
    expect($page->querySelector('footer'))->not->toBeNull();
    expect($page->querySelector('header nav [aria-current="page"]')?->getAttribute('href'))->toBe(route($name));
    expect($page->querySelector('header nav a[href*="#"]'))->toBeNull();
    expect($page->querySelector('a[href^="'.url('/').'"][target="_blank"]'))->toBeNull();

    foreach (['home', 'project', 'skills', 'certificates', 'about', 'contact'] as $destination) {
        $link = $page->querySelector('header nav a[href="'.route($destination).'"]');
        expect($link)->not->toBeNull();
        expect($page->querySelector('footer nav a[href="'.route($destination).'"]'))->not->toBeNull();
    }

    // Skip links, menus and dialogs must still have a target on their own page.
    foreach ($page->querySelectorAll('a[href^="#"], [aria-controls]') as $control) {
        $id = $control->getAttribute('aria-controls') ?? substr($control->getAttribute('href'), 1);
        expect($page->getElementById($id))->not->toBeNull();
    }
})->with([
    'home' => ['/', 'home', ['id="home"', 'id="tech-stack"']],
    'projects' => ['/project', 'project', ['id="projects"', 'id="portfolio"', 'id="github-title"']],
    'skills' => ['/skills', 'skills', ['id="skills"', 'id="learning"']],
    'certificates' => ['/certificates', 'certificates', ['data-certificate-count']],
    'about' => ['/about', 'about', ['id="about-title"', 'id="postcard"']],
    'contact' => ['/contact', 'contact', ['id="contact"', 'href="mailto:aayushmankoirala123@gmail.com"']],
]);

test('the homepage shares its sections with the standalone pages and keeps printing in the header', function (): void {
    $response = $this->get(route('home'));

    $response->assertOk()->assertDontSeeHtml('id="roadmap"');
    $page = HTMLDocument::createFromString($response->getContent());
    expect($page->querySelector('#home')?->textContent)->toContain('Got a project in your mind?');
    expect($page->querySelector('#home img[alt="Aayushman Koirala"]'))->not->toBeNull();
    expect($page->querySelectorAll('#projects article'))->toHaveCount(1);
    expect($page->querySelector('#portfolio h3')?->textContent)->toContain('Aayushman.dev');
    expect($page->querySelector('#skills dl')?->textContent)->toContain('Frontend', 'Backend', 'Databases');
    expect($page->querySelector('#about-title')?->textContent)->toContain('About me');
    expect($page->querySelector('#contact-title')?->textContent)->toContain('Got a project', 'in mind?');
    expect($page->querySelector('#projects a[href="'.route('project').'"]'))->not->toBeNull();
    expect($page->querySelector('#skills a[href="'.route('skills').'"]'))->not->toBeNull();
    expect($page->querySelector('#contact a[href="'.route('contact').'"]'))->not->toBeNull();
    expect($page->querySelector('main')->textContent)->not->toContain('print booking', 'lab report');
    expect($page->querySelectorAll('a[href="'.route('lab-prints.create').'"]'))->toHaveCount(1);
    expect($page->querySelector('header a[href="'.route('lab-prints.create').'"]'))->not->toBeNull();

    $ids = [];
    foreach ($page->querySelectorAll('[id]') as $element) {
        $ids[] = $element->getAttribute('id');
    }
    expect($ids)->toBe(array_values(array_unique($ids)));
});

test('contact offers editable drafts without publishing a WhatsApp number', function (): void {
    $response = $this->get(route('contact'))->assertOk()->assertDontSee('wa.me');
    $page = HTMLDocument::createFromString($response->getContent());

    expect($page->querySelectorAll('a[href^="mailto:"][href*="subject="][href*="body="]'))->toHaveCount(4);
    $response->assertSeeText('Request a WhatsApp chat');
});

test('the projects page links to the public source repositories', function (): void {
    $response = $this->get(route('project'))->assertOk();

    foreach (['Bitm-3rd-sem-WEB-1-LAB-WORK', 'basic-website-demo', 'My-portfoli-by-hand'] as $repo) {
        $response->assertSee(config('portfolio.social.GitHub').'/'.$repo);
    }
});

test('the skills section links to the certificate collection even when empty', function (string $path): void {
    $photos = Storage::fake('certificates');
    config(['portfolio.certificate_path' => $photos->path('')]);

    $response = $this->get($path);

    $response->assertOk();
    $page = HTMLDocument::createFromString($response->getContent());
    $count = $page->querySelector('main a[href="'.route('certificates').'"] [data-certificate-count]');
    expect($count?->textContent)->toContain('0');
})->with(['home' => '/', 'skills' => '/skills']);

test('the certificate gallery shows real photos with readable titles and skips invalid images', function (): void {
    $photos = Storage::fake('certificates');
    config(['portfolio.certificate_path' => $photos->path('')]);
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
    $photos->put('Laravel-Basics.PNG', $png);
    $photos->put('Mismatched.jpg', $png);
    $photos->put('Broken.webp', 'invalid image');
    $photos->put('Unsupported.svg', '<svg></svg>');

    $response = $this->get(route('certificates'));

    $response->assertOk()->assertSeeText('Laravel Basics')->assertDontSee(['Mismatched', 'Broken', 'Unsupported']);
    $page = HTMLDocument::createFromString($response->getContent());
    expect($page->querySelector('[data-certificate-count]')?->textContent)->toContain('1');
    expect($page->querySelector('main a[href$="Laravel-Basics.PNG"] img[src$="Laravel-Basics.PNG"]'))->not->toBeNull();
});

test('the project case study works without JavaScript and has no device switcher', function (): void {
    $response = $this->get(route('project'));

    $response->assertOk()->assertDontSeeHtml(['data-device=', 'data-screen=', 'aria-label="Project preview"']);
    $page = HTMLDocument::createFromString($response->getContent());
    expect($page->querySelector('#portfolio details summary')?->textContent)->not->toBeEmpty();
    foreach (['basic-website-demo', 'Bitm-3rd-sem-WEB-1-LAB-WORK', 'My-portfoli-by-hand'] as $repository) {
        $link = $page->querySelector('main a[href="https://github.com/aayushmankoirala123-hub/'.$repository.'"]');
        expect($link?->getAttribute('aria-label'))->toContain('on GitHub');
    }
});

test('contact starts editable drafts and keeps WhatsApp introductions private', function (): void {
    $response = $this->get(route('contact'))->assertOk()
        ->assertSee('Request a WhatsApp chat by email')
        ->assertDontSeeHtml(['wa.me/', 'api.whatsapp.com', 'tel:']);
    $page = HTMLDocument::createFromString($response->getContent());
    $request = $page->querySelector('#contact a[href*="WhatsApp"]');
    expect($request?->getAttribute('href'))->toStartWith('mailto:'.config('portfolio.email').'?subject=WhatsApp%20introduction&body=');
    expect($page->querySelectorAll('[aria-labelledby="drafts-heading"] a[href^="mailto:"][href*="body="]'))->toHaveCount(3);
});

test('the skills page pairs each group with a working example and links to projects', function (): void {
    $page = HTMLDocument::createFromString($this->get(route('skills'))->assertOk()->getContent());
    expect($page->querySelectorAll('#skills article ul'))->toHaveCount(4);
    expect($page->querySelector('#skills')?->textContent)->toContain('Cloudflare D1', 'Pest', 'owner sign-in');
    expect($page->querySelector('#learning a[href="'.route('project').'"]'))->not->toBeNull();
});

test('search engines and social previews receive distinct page titles and matching canonical URLs', function (): void {
    $titles = [];
    expect(public_path('share.png'))->toBeFile();

    foreach (['/', '/project', '/skills', '/certificates', '/about', '/contact'] as $path) {
        $response = $this->get($path)->assertOk();
        $page = HTMLDocument::createFromString($response->getContent());
        $canonical = $page->querySelector('link[rel="canonical"]')?->getAttribute('href');
        $title = $page->querySelector('title')?->textContent;

        expect($title)->not->toBeEmpty();
        expect($titles)->not->toContain($title);
        $titles[] = $title;
        expect($canonical)->toBeUrl()->toBe(config('portfolio.url').ltrim($path, '/'));
        expect($page->querySelector('meta[property="og:url"]')?->getAttribute('content'))->toBe($canonical);
        expect($page->querySelector('meta[property="og:title"]')?->getAttribute('content'))->toBe($title);
        expect($page->querySelector('meta[property="og:image"]')?->getAttribute('content'))->toBe(config('portfolio.url').'share.png');
        expect($page->querySelector('meta[name="description"]')?->getAttribute('content'))->not->toBeEmpty();
    }
});

test('homepage structured data identifies the author and website', function (): void {
    $response = $this->get(route('home'));

    $response->assertOk();
    $page = HTMLDocument::createFromString($response->getContent());
    $json = $page->querySelector('script[type="application/ld+json"]')?->textContent;
    $schema = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    expect(array_column($schema['@graph'], '@type'))->toContain('Person', 'WebSite');
});

test('old portfolio URLs permanently redirect to the matching standalone page', function (string $path, string $destination): void {
    $response = $this->get($path);

    $response->assertMovedPermanently()->assertLocation($destination);
})->with([
    ['/welcome', '/'],
    ['/About', '/about'],
    ['/Project', '/project'],
    ['/Projects', '/project'],
    ['/projects', '/project'],
    ['/Skills', '/skills'],
    ['/Certificates', '/certificates'],
    ['/Contact', '/contact'],
]);

test('the portrait loads first and below-fold photos wait until needed', function (): void {
    $home = HTMLDocument::createFromString($this->get(route('home'))->assertOk()->getContent());
    $portrait = $home->querySelector('#home img');
    expect($portrait?->getAttribute('fetchpriority'))->toBe('high');
    expect($portrait?->getAttribute('loading'))->not->toBe('lazy');
    foreach (['#portfolio img' => 'project', '#postcard img' => 'about'] as $selector => $route) {
        $photo = $home->querySelector($selector);
        expect($photo?->getAttribute('loading'))->toBe('lazy');
        expect($photo?->getAttribute('decoding'))->toBe('async');
        $page = HTMLDocument::createFromString($this->get(route($route))->assertOk()->getContent());
        expect($page->querySelector($selector)?->getAttribute('loading'))->toBe('eager');
    }
});
