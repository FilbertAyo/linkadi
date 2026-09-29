@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'image' => null,
    'type' => 'website',
    'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
    'includeOrganization' => true,
])

@php
    $title = $title ?: config('seo.title');
    $description = $description ?: config('seo.description');
    $canonical = $canonical ?: url()->current();
    $defaultOgImage = asset(config('seo.og_image')).'?v='.config('seo.og_image_version', '1');
    $image = $image ?: $defaultOgImage;
    $siteName = config('seo.name', config('app.name', 'Linkadi'));
    $logoUrl = asset(config('seo.logo'));
    $ogImageIsDefault = $image === $defaultOgImage;

    $organization = [
        '@type' => 'Organization',
        '@id' => url('/#organization'),
        'name' => $siteName,
        'slogan' => config('seo.motto'),
        'url' => url('/'),
        'logo' => [
            '@type' => 'ImageObject',
            'url' => $logoUrl,
            'contentUrl' => $logoUrl,
            'width' => 1024,
            'height' => 1024,
            'caption' => $siteName,
        ],
        'image' => $defaultOgImage,
        'description' => config('seo.description'),
        'email' => config('seo.email'),
        'telephone' => config('seo.phone'),
        'sameAs' => array_values(config('seo.same_as', [])),
        'areaServed' => [
            '@type' => 'Country',
            'name' => 'Tanzania',
        ],
        'parentOrganization' => [
            '@type' => 'Organization',
            'name' => 'Soscom Technologies',
            'url' => 'https://soscom.co.tz',
        ],
    ];

    $graph = [];

    if ($includeOrganization) {
        $graph[] = $organization;
        $graph[] = [
            '@type' => 'WebSite',
            '@id' => url('/#website'),
            'url' => url('/'),
            'name' => $siteName,
            'description' => config('seo.description'),
            'publisher' => ['@id' => url('/#organization')],
            'inLanguage' => 'en',
        ];
    }

    $graph[] = [
        '@type' => 'WebPage',
        '@id' => $canonical.'#webpage',
        'url' => $canonical,
        'name' => $title,
        'description' => $description,
        'isPartOf' => ['@id' => url('/#website')],
        'about' => ['@id' => url('/#organization')],
        'inLanguage' => 'en',
        'primaryImageOfPage' => [
            '@type' => 'ImageObject',
            'url' => $image,
        ],
    ];
@endphp

<title>{{ $title }}</title>
<meta name="description" content="{{ $description }}">
<meta name="robots" content="{{ $robots }}">
<meta name="author" content="{{ $siteName }}">
@if (config('seo.google_site_verification'))
    <meta name="google-site-verification" content="{{ config('seo.google_site_verification') }}">
@endif
<link rel="canonical" href="{{ $canonical }}">

<meta property="og:locale" content="{{ config('seo.locale', 'en_US') }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ $canonical }}">
<meta property="og:image" content="{{ $image }}">
<meta property="og:image:alt" content="{{ $siteName }} logo">
@if ($ogImageIsDefault)
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:type" content="image/png">
@endif

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $title }}">
<meta name="twitter:description" content="{{ $description }}">
<meta name="twitter:image" content="{{ $image }}">

<x-favicons />

<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => $graph,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
