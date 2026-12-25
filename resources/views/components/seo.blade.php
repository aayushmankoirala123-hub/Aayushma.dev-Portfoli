{{-- Edit config/portfolio.php to update search results and social previews together. --}}
@php
    $profile = config('portfolio');
    $pageName = request()->route()->getName();
    $page = $profile['pages'][$pageName] ?? $profile;
    $site = $profile['url'];
    $url = rtrim($site, '/').route($pageName, absolute: false);
    if (config('portfolio.static')) {
        $url = rtrim($url, '/').'/';
    }
    $image = $site.'share.png';
    $imageAlt = $profile['name'].'’s developer portfolio with a postcard of the Himalayas';
@endphp

<title>{{ $page['title'] }}</title>
<meta name="description" content="{{ $page['description'] }}">
<meta name="author" content="{{ $profile['name'] }}">
<meta name="robots" content="index,follow,max-image-preview:large">
<link rel="canonical" href="{{ $url }}">

<meta property="og:type" content="website">
<meta property="og:site_name" content="Aayushman.dev">
<meta property="og:url" content="{{ $url }}">
<meta property="og:title" content="{{ $page['title'] }}">
<meta property="og:description" content="{{ $page['description'] }}">
<meta property="og:image" content="{{ $image }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ $imageAlt }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $page['title'] }}">
<meta name="twitter:description" content="{{ $page['description'] }}">
<meta name="twitter:image" content="{{ $image }}">
<meta name="twitter:image:alt" content="{{ $imageAlt }}">

{{-- The matching @id connects the website to its author. Output JSON, without a JavaScript wrapper. --}}
@php
    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebSite',
                'name' => 'Aayushman.dev',
                'url' => $site,
                'author' => ['@id' => $site.'#person'],
            ],
            [
                '@type' => 'Person',
                '@id' => $site.'#person',
                'name' => $profile['name'],
                'url' => $site,
                'jobTitle' => 'Full-Stack Developer',
                'description' => $profile['description'],
                'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'NP'],
                'sameAs' => array_values($profile['social']),
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! Js::encode($schema) !!}</script>
