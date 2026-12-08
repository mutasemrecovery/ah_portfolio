@extends('layouts.front')
@section('title', __('front.meta_title'))

@section('content')

@php
    $locale = app()->getLocale();
    $setting = fn(string $key) => optional($settings[$key] ?? null)->{'value_' . $locale} ?? optional($settings[$key] ?? null)->value_en ?? '';
@endphp

<!-- ================= HERO ================= -->
<section class="hero" id="top">
  {{-- Background watermark: the group's logos repeated in faint, tilted rows --}}
  @php
    $wmLogos = collect([optional($settings['logo_image'] ?? null)->value_en])
      ->merge($agencies->filter(fn($a) => $a->logo)->take(2)->map(function ($a) {
          $dark = 'assets_front/images/brands/' . $a->slug . '-dark.png';
          return file_exists(base_path($dark)) ? $dark : $a->logo;
      }))
      ->filter()->values();
  @endphp
  <div class="hero__pattern {{ $wmLogos->isNotEmpty() ? 'hero__pattern--logos' : '' }}" aria-hidden="true">
    @if($wmLogos->isNotEmpty())
    <div class="wm">
      @for($r = 0; $r < 9; $r++)
      <div class="wm__row">
        @for($c = 0; $c < 7; $c++)
          <img src="{{ asset($wmLogos[($r + $c) % $wmLogos->count()]) }}" alt="" class="wm__logo">
        @endfor
      </div>
      @endfor
    </div>
    @endif
  </div>
  <div class="hero__stage">
    <div class="hero-board" id="sign">
      @if($setting('hero_sign_image'))
        <img src="{{ asset($setting('hero_sign_image')) }}" alt="AH.GROUP mascot with sign board" class="hero-board__img">
      @else
        <span class="ph ph--sign" data-label="IMAGE — AH.GROUP mascot with sign board"></span>
      @endif

      {{-- The board's face, re-laid out: the group logo on top and its companies underneath.
           It covers the printed AH.GROUP on the artwork with a panel in the board's own colour. --}}
      @php
        $heroBrands = $agencies->filter(fn($a) => $a->logo)->take(2)->map(function ($a) {
            $dark = 'assets_front/images/brands/' . $a->slug . '-dark.png';
            $a->boardLogo = file_exists(base_path($dark)) ? $dark : $a->logo;
            return $a;
        })->values();
      @endphp
      @if($setting('hero_sign_image') && $heroBrands->isNotEmpty())
      <div class="board-face">
        {{-- The AH.GROUP mark is cropped from the same artwork, so it matches the original print --}}
        <span class="board-face__group" role="img" aria-label="AH.GROUP"
              style="background-image:url('{{ asset($setting('hero_sign_image')) }}')"></span>
        <span class="board-face__rule"><span>{{ $locale === 'ar' ? 'شركاتنا' : 'Our companies' }}</span></span>
        <div class="board-face__brands">
          @foreach($heroBrands as $hb)
          <a href="#{{ $hb->slug }}" class="board-face__brand">
            <img src="{{ asset($hb->boardLogo) }}" alt="{{ $hb->{'name_' . $locale} ?? $hb->name_en }}">
          </a>
          @endforeach
        </div>
      </div>
      @endif
    </div>
  </div>

  <div class="hero__copy reveal">
    <h1 class="display">{{ $hero?->{'title_' . $locale} ?? $hero?->title_en ?? __('front.hero_title') }}</h1>
    <p class="hero__sub">{{ $hero?->{'subtitle_' . $locale} ?? $hero?->subtitle_en ?? __('front.hero_subtitle') }}</p>
    <a href="#portfolio" class="btn btn--orange btn--lg" onclick="event.preventDefault();document.querySelector('[data-agency-section]')?.scrollIntoView({behavior:'smooth'})">
      {{ $locale === 'ar' ? 'استكشف معرض أعمالنا' : 'Explore Our Portfolio' }}
    </a>
  </div>
</section>

{{-- <!-- ================= INTEGRATED AGENCIES ================= -->
<section class="agencies" id="agencies">
  <h2 class="rule-title reveal">
    <span>{{ $setting('agencies_title') ?: __('front.agencies_title') }}</span>
  </h2>

  <div class="agencies__grid">
    @forelse($agencies as $i => $agency)
    <article class="agcard reveal" @if($i > 0) style="--d:{{ ($i * 0.12) }}s" @endif>
      <div class="agcard__logo">
        @if($agency->logo)
          <img src="{{ asset($agency->logo) }}" alt="{{ $agency->{'name_' . $locale} }}">
        @else
          <span class="ph ph--wide" data-label="IMAGE — {{ $agency->name_en }} logo"></span>
        @endif
      </div>
      <p class="agcard__desc">{{ $agency->{'description_' . $locale} ?? $agency->description_en }}</p>
    </article>
    @empty
    <article class="agcard reveal">
      <div class="agcard__logo">
        <span class="ph ph--wide" data-label="IMAGE — Agency logo"></span>
      </div>
      <p class="agcard__desc">{{ __('front.agency_default_desc') }}</p>
    </article>
    @endforelse
  </div>

  <div class="octo octo--peek float">
    @if($setting('agencies_octo_image'))
      <img src="{{ asset($setting('agencies_octo_image')) }}" alt="" class="octo__img" aria-hidden="true">
    @else
      <span class="ph ph--octo" data-label="IMAGE — Octopus peeking (front)"></span>
    @endif
  </div>
</section>

<!-- ================= ABOUT ================= -->
<section class="about" id="about">
  <div class="about__inner">
    <div class="about__media reveal">
      <span class="about__frame" aria-hidden="true"></span>
      @if($about?->image)
        <img src="{{ asset($about->image) }}" alt="{{ $about->{'title_' . $locale} ?? $about->title_en }}">
      @else
        <span class="ph ph--about" data-label="IMAGE — Team at desk (about photo)"></span>
      @endif
    </div>

    <div class="about__text reveal">
      <h2 class="about__title">{{ $about?->{'title_' . $locale} ?? $about?->title_en ?? __('front.about_title') }}</h2>
      @if($about)
        @foreach(explode("\n", trim($about->{'body_' . $locale} ?? $about->body_en)) as $para)
          @if(trim($para))
            <p>{{ trim($para) }}</p>
          @endif
        @endforeach
      @else
        <p>{{ __('front.about_p1') }}</p>
        <p>{{ __('front.about_p2') }}</p>
        <p>{{ __('front.about_p3') }}</p>
      @endif
    </div>
  </div>

  <div class="octo octo--about float">
    @if($setting('about_octo_image'))
      <img src="{{ asset($setting('about_octo_image')) }}" alt="" class="octo__img" aria-hidden="true">
    @else
      <span class="ph ph--octo" data-label="IMAGE — Octopus sitting"></span>
    @endif
  </div>
</section>

<!-- ================= CLIENTS ================= -->
<section class="clients" id="clients">
  <h2 class="uline-title reveal">
    <span>{{ $setting('clients_title') ?: __('front.clients_title') }}</span>
  </h2>
  <p class="clients__sub reveal">
    {{ $setting('clients_sub') ?: __('front.clients_sub') }}
  </p>

  @php
    $clientChunks = $clients->isNotEmpty() ? $clients->chunk((int) ceil($clients->count() / 2)) : collect();
    $row1 = $clientChunks->get(0) ?? collect();
    $row2 = $clientChunks->get(1) ?? collect();
  @endphp

  @if($clients->isNotEmpty())
  <div class="marquee">
    <div class="marquee__track marquee__track--l">
      @foreach($row1 as $client)
        @if($client->logo)
          <img src="{{ asset($client->logo) }}" alt="{{ $client->{'name_' . $locale} }}" class="client-logo" style="height: 140px">
        @else
          <span class="ph ph--client" data-label="{{ $client->{'name_' . $locale} }}"></span>
        @endif
      @endforeach
    </div>
  </div>
  <div class="marquee">
    <div class="marquee__track marquee__track--r">
      @foreach($row2 as $client)
        @if($client->logo)
          <img src="{{ asset($client->logo) }}" alt="{{ $client->{'name_' . $locale} }}" class="client-logo">
        @else
          <span class="ph ph--client" data-label="{{ $client->{'name_' . $locale} }}"></span>
        @endif
      @endforeach
    </div>
  </div>
  @else
  <div class="marquee">
    <div class="marquee__track marquee__track--l">
      @for($i = 1; $i <= 6; $i++)
        <span class="ph ph--client" data-label="Client {{ $i }}"></span>
      @endfor
    </div>
  </div>
  <div class="marquee">
    <div class="marquee__track marquee__track--r">
      @for($i = 7; $i <= 12; $i++)
        <span class="ph ph--client" data-label="Client {{ $i }}"></span>
      @endfor
    </div>
  </div>
  @endif
</section> --}}

<!-- ================= SECTOR FILTER ================= -->
@if(isset($allSectors) && $allSectors->isNotEmpty())
<section class="sector-filter" id="sector-filter" aria-label="{{ __('front.sector_filter_label') }}">
  <div class="sector-filter__inner">
    <span class="sector-filter__label">{{ __('front.sector_filter_label') }}</span>
    <div class="sector-filter__pills" role="group">
      <button class="sector-pill is-active" data-sector="all">{{ __('front.sector_all') }}</button>
      @foreach($allSectors as $sector)
        @php $sectorLabel = $locale === 'ar' ? $sector->name : ($sector->name_en ?: $sector->name); @endphp
        <button class="sector-pill" data-sector="{{ $sector->name }}">{{ $sectorLabel }}</button>
      @endforeach
    </div>
    <div class="sector-search-wrap">
      <svg class="sector-search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
      </svg>
      <input type="search" id="sector-search" class="sector-search"
             placeholder="{{ app()->getLocale() === 'ar' ? 'ابحث...' : 'Search...' }}">
    </div>
  </div>
</section>
@endif

<!-- ================= AGENCY SHOWCASES ================= -->
@foreach($agencies as $index => $agency)
@php
  $isEven          = $index % 2 === 0;
  $videos          = ($agency->media ?? collect())->where('type', 'video')->values();
  $images          = ($agency->media ?? collect())->where('type', 'image')->values();
  $websites        = ($agency->media ?? collect())->where('type', 'website')->values();
  $visualIdentities = ($agency->media ?? collect())->where('type', 'visual_identity')->sortBy('sort_order')->values();
  $eventsMedia     = ($agency->media ?? collect())->where('type', 'events')->where('is_active', true)->values();
  $exhibitionMedia = ($agency->media ?? collect())->where('type', 'exhibitions')->where('is_active', true)->values();
  // Experts World: Events also gathers its conference work and Exhibitions its exhibition work
  // (the items stay in Videos/Designs too)
  if (($agency->slug ?? '') === 'experts-world') {
      $bySector = fn($sector) => ($agency->media ?? collect())
          ->whereIn('type', ['video', 'image'])
          ->where('sector', $sector)
          ->where('is_active', true);
      $eventsMedia     = $eventsMedia->merge($bySector('مؤتمرات'))->values();
      $exhibitionMedia = $exhibitionMedia->merge($bySector('معارض'))->values();
  }
  $productionMedia = ($agency->media ?? collect())->where('type', 'production')->where('is_active', true)->values();
  $adsMedia        = ($agency->media ?? collect())->where('type', 'ads')->where('is_active', true)->values();
  $mobileApps      = ($agency->media ?? collect())->where('type', 'mobile_app')->where('is_active', true)->values();
  $agencySectors   = ($agency->media ?? collect())
      ->pluck('sector')
      ->filter(fn($s) => (bool) $s)
      ->unique()
      ->implode(',');
@endphp

<section class="showcase showcase--{{ $isEven ? 'even' : 'odd' }} showcase--{{ $agency->slug }}" id="{{ $agency->slug }}"
         data-agency-section data-agency-sectors="{{ $agencySectors }}">
  @php $signOcto = $setting('cta_octo_image'); @endphp
  @if($signOcto && $agency->logo && $isEven)
  {{-- The mascot holding a sign with this company's logo on it --}}
  <div class="octo octo--brand octo--brand-start float" aria-hidden="true">
    <div class="octo-brand__stage">
      <img src="{{ asset($signOcto) }}" alt="" class="octo-brand__img">
      <span class="octo-brand__card"><img src="{{ asset($agency->logo) }}" alt=""></span>
    </div>
  </div>
  @elseif($isEven)
  <div class="octo octo--recovery float">
    @if($setting('showcase_octo_image'))
      <img src="{{ asset($setting('showcase_octo_image')) }}" alt="" class="octo__img" aria-hidden="true">
    @else
      <span class="ph ph--octo" data-label="IMAGE — Octopus sitting"></span>
    @endif
  </div>
  @endif

  @php $isGrid = ($agency->layout ?? 'phones') === 'grid'; @endphp

  <div class="showcase__inner {{ $isGrid ? 'showcase__inner--grid' : '' }}">
    @if($isEven)
    {{-- Even: content left, media right --}}
    <div class="showcase__left reveal">

      @if($agency->logo)
        <img src="{{ asset($agency->logo) }}" class="showcase__logo" alt="{{ $agency->{'name_' . $locale} }}">
      @else
        <span class="ph ph--wide showcase__logo" data-label="IMAGE — {{ $agency->name_en }} logo"></span>
      @endif

      <h3 class="showcase__heading uline-sm">
        {{ $agency->{'heading_' . $locale} ?? $agency->heading_en ?? $agency->{'name_' . $locale} }}
      </h3>

      @if($agency->{'description_' . $locale} ?? $agency->description_en)
        <p class="showcase__desc">{{ $agency->{'description_' . $locale} ?? $agency->description_en }}</p>
      @endif

      @if($agency->services->isNotEmpty())
      <ul class="tick">
        @foreach($agency->services as $service)
          <li>{{ $service->{'title_' . $locale} ?? $service->title_en }}</li>
        @endforeach
      </ul>
      @endif
    </div>

    <div class="showcase__right reveal">
      @if($isGrid)
        @include('front.includes.media_grid', compact('videos','images','locale'))
      @else
        @include('front.includes.media_phones', compact('videos','images','websites','visualIdentities','eventsMedia','exhibitionMedia','productionMedia','adsMedia','mobileApps','locale'))
      @endif
    </div>

    @else
    {{-- Odd: media left, content right --}}
    <div class="showcase__right reveal">
      @if($isGrid)
        @include('front.includes.media_grid', compact('videos','images','locale'))
      @else
        @include('front.includes.media_phones', compact('videos','images','websites','visualIdentities','eventsMedia','exhibitionMedia','productionMedia','adsMedia','mobileApps','locale'))
      @endif
    </div>

    <div class="showcase__left showcase__left--right reveal">

      @if($agency->logo)
        <img src="{{ asset($agency->logo) }}" class="showcase__logo showcase__logo--exp" alt="{{ $agency->{'name_' . $locale} }}">
      @else
        <span class="ph ph--sq showcase__logo showcase__logo--exp" data-label="IMAGE — {{ $agency->name_en }} logo"></span>
      @endif

      <h3 class="showcase__heading uline-sm">
        {{ $agency->{'heading_' . $locale} ?? $agency->heading_en ?? $agency->{'name_' . $locale} }}
      </h3>

      @if($agency->{'description_' . $locale} ?? $agency->description_en)
        <p class="showcase__desc">{{ $agency->{'description_' . $locale} ?? $agency->description_en }}</p>
      @endif

      @if($agency->services->isNotEmpty())
      <ul class="tick tick--light">
        @foreach($agency->services as $service)
          <li>{{ $service->{'title_' . $locale} ?? $service->title_en }}</li>
        @endforeach
      </ul>
      @endif

      @if($signOcto && $agency->logo)
      {{-- The mascot holding a sign with this company's logo, under the services --}}
      <div class="octo octo--brand octo--brand-inline float" aria-hidden="true">
        <div class="octo-brand__stage">
          <img src="{{ asset($signOcto) }}" alt="" class="octo-brand__img">
          <span class="octo-brand__card"><img src="{{ asset($agency->logo) }}" alt=""></span>
        </div>
      </div>
      @endif
    </div>
    @endif
  </div>
</section>

@endforeach

<!-- ================= CTA ================= -->
<section class="cta" id="contact">
  <div class="octo octo--cta float">
    @if($setting('cta_octo_image'))
      <img src="{{ asset($setting('cta_octo_image')) }}" alt="" class="octo__img" aria-hidden="true">
    @else
      <span class="ph ph--octo-sign" data-label="IMAGE — Octopus holding AH.GROUP sign"></span>
    @endif
  </div>
  <div class="cta__copy reveal">
    <p class="cta__lead">{{ $setting('cta_lead') ?: __('front.cta_lead') }}</p>
    @php
        $ctaWaNum = preg_replace('/[^0-9]/', '', $setting('whatsapp_number'));
        $ctaHref  = $ctaWaNum ? 'https://wa.me/' . $ctaWaNum : ($setting('cta_btn_link') ?: '#contact');
    @endphp
    <a href="{{ $ctaHref }}" class="btn btn--navy btn--lg" @if($ctaWaNum) target="_blank" rel="noopener" @endif>
      {{ $setting('cta_btn_text') ?: __('front.cta_btn_text') }}
    </a>
  </div>
</section>

@endsection

