<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
@php
  $seoLocale  = app()->getLocale();
  // @section('x', '...') stores escaped text; decode it so {{ }} below escapes it exactly once
  $seoTitle   = html_entity_decode(trim($__env->yieldContent('title', __('front.meta_title'))), ENT_QUOTES, 'UTF-8');
  $seoDesc    = html_entity_decode(trim($__env->yieldContent('meta_description', __('front.meta_description'))), ENT_QUOTES, 'UTF-8');
  // share image: the hero sign (logo board) uploaded in the admin panel, falling back to the logo
  $seoSetting = fn (string $key) => isset($settings) ? optional($settings[$key] ?? null)->value_en : null;
  $seoImage   = $seoSetting('hero_sign_image') ?: $seoSetting('logo_image');
  $seoUrls    = [
      'en' => LaravelLocalization::getLocalizedURL('en', null, [], true),
      'ar' => LaravelLocalization::getLocalizedURL('ar', null, [], true),
  ];
@endphp
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDesc }}">
<link rel="canonical" href="{{ $seoUrls[$seoLocale] ?? url()->current() }}">
<link rel="alternate" hreflang="en" href="{{ $seoUrls['en'] }}">
<link rel="alternate" hreflang="ar" href="{{ $seoUrls['ar'] }}">
<link rel="alternate" hreflang="x-default" href="{{ $seoUrls['en'] }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="AH Group">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDesc }}">
<meta property="og:url" content="{{ $seoUrls[$seoLocale] ?? url()->current() }}">
<meta property="og:locale" content="{{ $seoLocale === 'ar' ? 'ar_JO' : 'en_US' }}">
@if($seoImage)
<meta property="og:image" content="{{ asset($seoImage) }}">
@endif
<meta name="twitter:card" content="{{ $seoImage ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDesc }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Nunito:wght@400;600;700;800;900&family=Nunito+Sans:wght@400;600;700;800&display=swap" rel="stylesheet" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<link href="{{ asset('assets_front/css/style.css') }}?v={{ filemtime(base_path('assets_front/css/style.css')) }}" rel="stylesheet">
@stack('styles')
</head>
<body class="{{ app()->getLocale() === 'en' ? 'lang-en' : 'lang-ar' }}">

<!-- ======= NAV ======= -->
@include('front.includes.navbar')

<!-- ======= CONTENT ======= -->
@yield('content')

<!-- ======= FOOTER ======= -->
@include('front.includes.footer')


<script src="{{ asset('assets_front/js/app.js') }}?v={{ filemtime(base_path('assets_front/js/app.js')) }}"></script>
@stack('scripts')

</body>
</html>
