<div class="tabs" data-tabs>
  <button class="tabs__btn is-active" data-tab="v">{{ __('front.tab_videos') }}</button>
  <button class="tabs__btn" data-tab="i">{{ __('front.tab_images') }}</button>
  <button class="tabs__btn" data-tab="vi">{{ __('front.tab_visual_identity') }}</button>
  @if(($websites ?? collect())->isNotEmpty())
  <button class="tabs__btn" data-tab="w">{{ __('front.tab_websites') }}</button>
  @endif
  @if(($eventsMedia ?? collect())->isNotEmpty())
  <button class="tabs__btn" data-tab="ev">{{ app()->getLocale() === 'ar' ? 'فعاليات' : 'Events' }}</button>
  @endif
  @if(($exhibitionMedia ?? collect())->isNotEmpty())
  <button class="tabs__btn" data-tab="ex">{{ app()->getLocale() === 'ar' ? 'معارض' : 'Exhibitions' }}</button>
  @endif
  @if(($productionMedia ?? collect())->isNotEmpty())
  <button class="tabs__btn" data-tab="pr">{{ app()->getLocale() === 'ar' ? 'إنتاج' : 'Production' }}</button>
  @endif
</div>

{{-- Sector English lookup map --}}
@php
$sectorEnMap = isset($allSectors)
    ? $allSectors->pluck('name_en', 'name')->toArray()
    : [];
@endphp

{{-- Videos panel --}}
@php
$allVSlides = $videos->map(function($v) use ($locale, $sectorEnMap) {
    $isYt  = $v->url && preg_match('/youtube\.com|youtu\.be/i', $v->url);
    $thumb = $v->thumbnail
        ? (str_starts_with($v->thumbnail, 'http') ? $v->thumbnail : asset($v->thumbnail))
        : null;
    $lType = $isYt ? 'youtube'
        : ($v->file_path && preg_match('/\.(mp4|webm|mov|ogg|avi)$/i', $v->file_path) ? 'video' : 'image');
    $lSrc  = $isYt ? $v->url : ($v->file_path ? asset($v->file_path) : '');
    return [
        'thumbnail'      => $thumb ?? '',
        'lightboxType'   => $lType,
        'lightboxSrc'    => $lSrc,
        'lightboxPoster' => $thumb ?? '',
        'lightboxTitle'  => $v->{'title_' . $locale} ?? '',
        'href'           => '',
        'sector'         => $v->sector ?? '',
        'sector_en'      => $sectorEnMap[$v->sector ?? ''] ?? '',
    ];
})->filter(fn($s) => $s['lightboxSrc'])->values()->toArray();
@endphp
<div class="phones" data-panel="v" data-all-slides='@json($allVSlides)'>
  @for($p = 0; $p < 5; $p++)
  @php
    $item     = $videos->get($p);
    $isYt     = $item && $item->url && preg_match('/youtube\.com|youtu\.be/i', $item->url);
    $isVideo  = !$isYt && $item && $item->file_path &&
                preg_match('/\.(mp4|webm|mov|ogg|avi)$/i', $item->file_path);
    $thumbSrc = $item && $item->thumbnail
                  ? (str_starts_with($item->thumbnail, 'http') ? $item->thumbnail : asset($item->thumbnail))
                  : null;
  @endphp
  <div class="phone phone--{{ ['a','b','c','d','e'][$p] }} {{ $p === 2 ? 'play' : '' }}"
       @if($isYt)
         data-lightbox-type="youtube"
         data-lightbox-src="{{ $item->url }}"
         data-lightbox-title="{{ $item->{'title_' . $locale} ?? '' }}"
       @elseif($item && $item->file_path)
         data-lightbox-type="{{ $isVideo ? 'video' : 'image' }}"
         data-lightbox-src="{{ asset($item->file_path) }}"
         @if($thumbSrc) data-lightbox-poster="{{ $thumbSrc }}" @endif
         data-lightbox-title="{{ $item->{'title_' . $locale} ?? '' }}"
       @endif>
    @if($thumbSrc)
      <img src="{{ $thumbSrc }}" alt="{{ $item->{'title_' . $locale} ?? '' }}" class="phone-media">
    @elseif($isVideo)
      <video class="phone-media" autoplay muted loop playsinline preload="metadata">
        <source src="{{ asset($item->file_path) }}">
      </video>
    @elseif($item && $item->file_path)
      <img src="{{ asset($item->file_path) }}" alt="{{ $item->{'title_' . $locale} ?? '' }}" class="phone-media">
    @else
      <span class="ph ph--phone" data-label="{{ $p === 2 ? __('front.media_featured') : __('front.media_item') }}"></span>
    @endif
  </div>
  @endfor
</div>

{{-- Images panel --}}
@php
$allISlides = $images->filter(fn($v) => $v->file_path)->map(function($v) use ($locale, $sectorEnMap) {
    return [
        'thumbnail'      => asset($v->file_path),
        'lightboxType'   => 'image',
        'lightboxSrc'    => asset($v->file_path),
        'lightboxPoster' => '',
        'lightboxTitle'  => $v->{'title_' . $locale} ?? '',
        'href'           => '',
        'sector'         => $v->sector ?? '',
        'sector_en'      => $sectorEnMap[$v->sector ?? ''] ?? '',
    ];
})->values()->toArray();
@endphp
<div class="phones" data-panel="i" style="display:none" data-all-slides='@json($allISlides)'>
  @for($p = 0; $p < 5; $p++)
  @php $item = $images->get($p); @endphp
  <div class="phone phone--{{ ['a','b','c','d','e'][$p] }} {{ $p === 2 ? 'play' : '' }}"
       @if($item && $item->file_path)
         data-lightbox-type="image"
         data-lightbox-src="{{ asset($item->file_path) }}"
         data-lightbox-title="{{ $item->{'title_' . $locale} ?? '' }}"
       @endif>
    @if($item && $item->file_path)
      <img src="{{ asset($item->file_path) }}" alt="{{ $item->{'title_' . $locale} }}" class="phone-media">
    @else
      <span class="ph ph--phone" data-label="{{ $p === 2 ? __('front.media_featured') : __('front.media_item') }}"></span>
    @endif
  </div>
  @endfor
</div>

{{-- Visual Identity panel — PDF Cards --}}
@php $viItems = $visualIdentities ?? collect(); @endphp
<div class="pdf-shelf" data-panel="vi" style="display:none">
  @if($viItems->isNotEmpty())
    @foreach($viItems as $i => $item)
    <div class="pdf-card {{ $i > 0 ? 'pdf-card--hidden' : '' }}"
         data-lightbox-type="website"
         data-lightbox-src="{{ asset($item->file_path) }}"
         data-lightbox-title="{{ $item->{'title_' . $locale} ?? $item->title_en ?? '' }}"
         data-sector="{{ $item->sector ?? '' }}">
      <div class="pdf-card__page">
        <div class="pdf-card__fold"></div>
        <div class="pdf-card__lines">
          <span></span><span></span><span></span>
          <span class="pdf-card__line--s"></span>
          <span></span><span></span>
          <span class="pdf-card__line--s"></span>
          <span></span>
        </div>
        <div class="pdf-card__badge">PDF</div>
        <div class="pdf-card__overlay">
          <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          <span>اضغط لفتح الملف</span>
        </div>
      </div>
      @if($item->{'title_' . $locale} ?? $item->title_en)
        <p class="pdf-card__title">{{ $item->{'title_' . $locale} ?? $item->title_en }}</p>
      @endif
    </div>
    @endforeach
    @if($viItems->count() > 1)
    <div class="pdf-shelf__nav">
      <button class="pdf-shelf__btn pdf-shelf__btn--prev" aria-label="السابق">&#x2039;</button>
      <span class="pdf-shelf__counter">1 / {{ $viItems->count() }}</span>
      <button class="pdf-shelf__btn pdf-shelf__btn--next" aria-label="التالي">&#x203A;</button>
    </div>
    @endif
  @else
    <div class="pdf-empty">
      <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" opacity=".35"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
      <p>لا توجد ملفات Visual Identity</p>
    </div>
  @endif
</div>

{{-- Websites panel --}}
@php
$allWSlides = ($websites ?? collect())->filter(fn($v) => $v->url)->map(function($v) use ($locale, $sectorEnMap) {
    $thumb  = $v->thumbnail
        ? (str_starts_with($v->thumbnail, 'http') ? $v->thumbnail : asset($v->thumbnail))
        : null;
    return [
        'thumbnail'      => $thumb ?? '',
        'domain'         => parse_url($v->url, PHP_URL_HOST) ?? $v->url,
        'lightboxType'   => 'website',
        'lightboxSrc'    => $v->url,
        'lightboxPoster' => '',
        'lightboxTitle'  => $v->{'title_' . $locale} ?? '',
        'href'           => $v->url,
        'sector'         => $v->sector ?? '',
        'sector_en'      => $sectorEnMap[$v->sector ?? ''] ?? '',
    ];
})->values()->toArray();
@endphp
@if(($websites ?? collect())->isNotEmpty())
<div class="phones" data-panel="w" style="display:none" data-all-slides='@json($allWSlides)'>
  @for($p = 0; $p < 5; $p++)
  @php $item = ($websites ?? collect())->get($p); @endphp
  <div class="phone phone--{{ ['a','b','c','d','e'][$p] }} {{ $p === 2 ? 'play' : '' }}"
       @if($item && $item->url)
         data-href="{{ $item->url }}"
         data-lightbox-type="website"
         data-lightbox-src="{{ $item->url }}"
         data-lightbox-title="{{ $item->{'title_' . $locale} ?? '' }}"
       @endif>
    @if($item && $item->thumbnail)
      <img src="{{ asset($item->thumbnail) }}" alt="{{ $item->{'title_' . $locale} ?? '' }}" class="phone-media">
    @elseif($item && $item->url)
      <div class="phone-media phone-site">
        <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" opacity=".5">
          <circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/>
        </svg>
        <span class="phone-site__domain">{{ parse_url($item->url, PHP_URL_HOST) ?? $item->url }}</span>
      </div>
    @else
      <span class="ph ph--phone" data-label="{{ $p === 2 ? __('front.media_featured') : __('front.media_item') }}"></span>
    @endif
  </div>
  @endfor
</div>
@endif

{{-- ══ Sub-category panels: Events / Exhibitions / Production ══ --}}
@foreach([
    'ev' => $eventsMedia     ?? collect(),
    'ex' => $exhibitionMedia ?? collect(),
    'pr' => $productionMedia ?? collect(),
] as $panelKey => $panelItems)
@if($panelItems->isNotEmpty())
@php
  $projects = $panelItems->groupBy(fn($m) => $m->project ?: ($locale === 'ar' ? 'عام' : 'General'));
@endphp

<div class="proj-panel" data-panel="{{ $panelKey }}" style="display:none">
  @foreach($projects as $projName => $projItems)
  @php
    $projSlides = $projItems->map(function($m) use ($locale, $sectorEnMap) {
        $isYt  = $m->url && preg_match('/youtube\.com|youtu\.be/i', $m->url);
        $isVid = $isYt || ($m->file_path && preg_match('/\.(mp4|webm|mov|ogg|avi)$/i', $m->file_path ?? ''));
        $thumb = $m->thumbnail
            ? (str_starts_with($m->thumbnail, 'http') ? $m->thumbnail : asset($m->thumbnail))
            : null;
        if ($isYt && !$thumb) {
            preg_match('/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $m->url, $ym);
            $thumb = isset($ym[1]) ? "https://img.youtube.com/vi/{$ym[1]}/hqdefault.jpg" : null;
        }
        $lSrc = $isYt ? $m->url : ($m->file_path ? asset($m->file_path) : '');
        if (!$lSrc) return null;
        return [
            'thumbnail'      => $thumb ?? '',
            'lightboxType'   => $isYt ? 'youtube' : ($isVid ? 'video' : 'image'),
            'lightboxSrc'    => $lSrc,
            'lightboxPoster' => $thumb ?? '',
            'lightboxTitle'  => $m->{'title_' . $locale} ?? '',
            'mediaKind'      => $isVid ? 'video' : 'image',
            'sector'         => $m->sector ?? '',
            'sector_en'      => $sectorEnMap[$m->sector ?? ''] ?? '',
        ];
    })->filter()->values();

    $cardThumb = $projSlides->first(fn($s) => $s['thumbnail'])['thumbnail'] ?? '';
    $hasVideo  = $projSlides->contains(fn($s) => $s['mediaKind'] === 'video');
  @endphp

  <button class="proj-card" type="button"
          data-proj-name="{{ $projName }}"
          data-proj-slides='@json($projSlides->values())'>
    <div class="proj-card__thumb">
      @if($cardThumb)
        <img src="{{ $cardThumb }}" alt="{{ $projName }}" class="proj-card__img" loading="lazy">
      @else
        <div class="proj-card__img-ph"></div>
      @endif
      @if($hasVideo)
      <div class="proj-card__play">
        <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><polygon points="5 3 19 12 5 21 5 3"/></svg>
      </div>
      @endif
    </div>
    <div class="proj-card__info">
      <p class="proj-card__name">{{ $projName }}</p>
      <span class="proj-card__count">{{ $projSlides->count() }} {{ $locale === 'ar' ? 'عنصر' : 'items' }}</span>
    </div>
  </button>
  @endforeach
</div>
@endif
@endforeach
