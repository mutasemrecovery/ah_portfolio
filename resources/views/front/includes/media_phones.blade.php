@php
$locale = $locale ?? app()->getLocale();
$isAr   = $locale === 'ar';

$sectorEnMap = isset($allSectors)
    ? $allSectors->pluck('name_en', 'name')->toArray()
    : [];

// Convert AgencyMedia collection → slide objects
$toSlides = function($items) use ($locale, $sectorEnMap) {
    return $items->map(function($m) use ($locale, $sectorEnMap) {
        $isYt  = $m->url && preg_match('/youtube\.com|youtu\.be/i', $m->url);
        $isVid = $isYt || ($m->file_path && preg_match('/\.(mp4|webm|mov|ogg|avi)$/i', $m->file_path ?? ''));

        $thumb = $m->thumbnail
            ? (str_starts_with($m->thumbnail, 'http') ? $m->thumbnail : asset($m->thumbnail))
            : null;

        if ($isYt && !$thumb) {
            preg_match('/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $m->url, $ym);
            $thumb = isset($ym[1]) ? "https://img.youtube.com/vi/{$ym[1]}/hqdefault.jpg" : null;
        }

        if (!$thumb && !$isVid && $m->file_path && preg_match('/\.(jpe?g|png|gif|webp)$/i', $m->file_path)) {
            $thumb = asset($m->file_path);
        }

        $lSrc = $isYt ? $m->url : ($m->file_path ? asset($m->file_path) : ($m->url ?? ''));
        if (!$lSrc) return null;

        return [
            'thumbnail'      => $thumb ?? '',
            'lightboxType'   => $isYt ? 'youtube' : ($isVid ? 'video' : ($m->type === 'website' ? 'website' : 'image')),
            'lightboxSrc'    => $lSrc,
            'lightboxPoster' => $thumb ?? '',
            'lightboxTitle'  => $m->{'title_' . $locale} ?? '',
            'mediaKind'      => $isVid ? 'video' : ($m->type === 'website' ? 'website' : 'image'),
            'sector'         => $m->sector ?? '',
            'sector_en'      => $sectorEnMap[$m->sector ?? ''] ?? '',
            'url_secondary'  => $m->url_secondary ?? '',
        ];
    })->filter()->values();
};

// Build "project slides" — each entry is one project (or one item for vi/w)
// with a projSlides array containing all its media items.
$buildPanelSlides = function($panelItems, $key) use ($toSlides, $locale, $isAr) {
    $defaultGroup = $isAr ? 'عام' : 'General';

    if (in_array($key, ['vi', 'w'])) {
        // vi/w: no grouping — each item is its own card
        return $toSlides($panelItems)->map(fn($s) => array_merge($s, [
            'projName'   => $s['lightboxTitle'] ?: ($isAr ? 'عرض' : 'View'),
            'projSlides' => [$s],
        ]))->values();
    }

    // Other tabs: group by project name
    $grouped = $panelItems->groupBy(function($m) use ($locale, $defaultGroup) {
        $name = ($locale === 'ar' ? ($m->project_ar ?? '') : '') ?: ($m->project_en ?? '') ?: ($m->project_ar ?? '');
        return $name !== '' ? $name : $defaultGroup;
    });

    return $grouped->map(function($projItems, $projName) use ($toSlides) {
        $projSlides = $toSlides($projItems);
        if ($projSlides->isEmpty()) return null;
        $thumb = $projSlides->first(fn($s) => $s['thumbnail'])['thumbnail'] ?? '';
        return [
            'thumbnail'   => $thumb,
            'lightboxSrc' => '',
            'lightboxTitle' => $projName,
            'mediaKind'   => 'project',
            'sector'      => $projSlides->first()['sector'] ?? '',
            'sector_en'   => $projSlides->first()['sector_en'] ?? '',
            'projName'    => $projName,
            'projSlides'  => $projSlides->values()->toArray(),
        ];
    })->filter()->values();
};

$allPanels = [
    'v'  => $videos           ?? collect(),
    'i'  => $images           ?? collect(),
    'vi' => $visualIdentities  ?? collect(),
    'w'  => $websites         ?? collect(),
    'ma' => $mobileApps       ?? collect(),
    'ev' => $eventsMedia      ?? collect(),
    'ex' => $exhibitionMedia  ?? collect(),
    'pr' => $productionMedia  ?? collect(),
];

$tabLabels = [
    'v'  => __('front.tab_videos'),
    'i'  => __('front.tab_images'),
    'vi' => __('front.tab_visual_identity'),
    'w'  => __('front.tab_websites'),
    'ma' => $isAr ? 'تطبيقات' : 'Apps',
    'ev' => $isAr ? 'فعاليات'  : 'Events',
    'ex' => $isAr ? 'معارض'    : 'Exhibitions',
    'pr' => $isAr ? 'إنتاج'    : 'Production',
];

$alwaysTabs  = ['v', 'i', 'vi'];
$visibleTabs = array_keys(array_filter(
    $allPanels,
    fn($c, $k) => in_array($k, $alwaysTabs) || $c->isNotEmpty(),
    ARRAY_FILTER_USE_BOTH
));

@endphp

{{-- ══ Tabs bar ══ --}}
<div class="tabs" data-tabs>
  @foreach($visibleTabs as $i => $key)
  <button class="tabs__btn {{ $i === 0 ? 'is-active' : '' }}" data-tab="{{ $key }}">
    {{ $tabLabels[$key] }}
  </button>
  @endforeach
</div>

{{-- ══ Phone cluster panels ══ --}}
@foreach($visibleTabs as $i => $key)
@php
  $panelItems   = $allPanels[$key];
  $isFirst      = $i === 0;
  $panelSlides  = $buildPanelSlides($panelItems, $key)->values();
@endphp

<div class="phones" data-panel="{{ $key }}"@if(!$isFirst) style="display:none"@endif>

  @if($panelItems->isEmpty())
  <div class="phones-empty">
    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" opacity=".3">
      <rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/>
      <polyline points="21 15 16 10 5 21"/>
    </svg>
    <p>{{ $isAr ? 'لا يوجد محتوى بعد' : 'No content yet' }}</p>
  </div>

  @else
  @foreach($panelSlides as $pSlide)
  @php $pCount = count($pSlide['projSlides'] ?? []); @endphp

  @if($key === 'vi')
  {{-- ── Visual Identity: document / PDF card ── --}}
  <div class="phone vi-card"
       data-sector="{{ $pSlide['sector'] }}"
       data-proj-slides='@json($pSlide['projSlides'])'
       data-proj-name="{{ $pSlide['projName'] }}">
    @if($pSlide['thumbnail'])
      <img src="{{ $pSlide['thumbnail'] }}" alt="{{ $pSlide['projName'] }}" class="phone-media" loading="lazy">
    @else
      <div class="vi-placeholder">
        <svg width="52" height="64" viewBox="0 0 52 64" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M2 2h34l14 14v46H2z" fill="#fff" stroke="#c0cafe" stroke-width="1.5" stroke-linejoin="round"/>
          <path d="M36 2l14 14H36z" fill="#dde3ff" stroke="#c0cafe" stroke-width="1.5" stroke-linejoin="round"/>
          <line x1="10" y1="24" x2="32" y2="24" stroke="#c8d0ee" stroke-width="1.5" stroke-linecap="round"/>
          <line x1="10" y1="29" x2="28" y2="29" stroke="#c8d0ee" stroke-width="1.5" stroke-linecap="round"/>
          <rect x="8" y="36" width="26" height="16" rx="3" fill="#e53e3e"/>
          <text x="21" y="48" text-anchor="middle" fill="#fff" font-size="9" font-weight="700" font-family="Arial,sans-serif">PDF</text>
        </svg>
        <span class="vi-placeholder__label">{{ $pSlide['projName'] }}</span>
      </div>
    @endif
    @if($pSlide['thumbnail'])
    <div class="phone__caption">
      <span class="phone__proj-name">{{ $pSlide['projName'] }}</span>
    </div>
    @endif
  </div>

  @elseif($key === 'w')
  {{-- ── Websites: browser window card ── --}}
  @php
    $wSrc    = $pSlide['projSlides'][0]['lightboxSrc'] ?? '';
    $wParsed = $wSrc ? parse_url($wSrc) : [];
    $wDomain = preg_replace('/^www\./i', '', $wParsed['host'] ?? '') ?: $pSlide['projName'];
  @endphp
  <div class="phone web-card"
       data-sector="{{ $pSlide['sector'] }}"
       data-proj-slides='@json($pSlide['projSlides'])'
       data-proj-name="{{ $pSlide['projName'] }}">
    <div class="web-chrome">
      <span class="web-chrome__dots"></span>
      <span class="web-chrome__url">{{ $wDomain }}</span>
    </div>
    @if($pSlide['thumbnail'])
      <img src="{{ $pSlide['thumbnail'] }}" alt="{{ $pSlide['projName'] }}" class="phone-media" loading="lazy">
    @else
      <div class="web-placeholder">
        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#b8c4e8" stroke-width="1.4" xmlns="http://www.w3.org/2000/svg">
          <circle cx="12" cy="12" r="9"/>
          <path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/>
        </svg>
        <span class="web-placeholder__label">{{ $wDomain }}</span>
      </div>
    @endif
  </div>

  @elseif($key === 'ma')
  {{-- ── Mobile App: url = Google Play, url_secondary = App Store ── --}}
  @php
    $maSlide     = $pSlide['projSlides'][0] ?? [];
    $androidUrl  = $maSlide['lightboxSrc']   ?? null;
    $iosUrl      = $maSlide['url_secondary'] ?? null;
  @endphp
  <div class="phone app-card"
       data-sector="{{ $pSlide['sector'] }}"
       data-proj-slides='@json($pSlide['projSlides'])'
       data-proj-name="{{ $pSlide['projName'] }}">
    <div class="app-chrome">
      @if($pSlide['thumbnail'])
        <img src="{{ $pSlide['thumbnail'] }}" alt="{{ $pSlide['projName'] }}" class="app-chrome__icon" loading="lazy">
      @else
        <div class="app-chrome__icon-ph">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#8898cc" stroke-width="1.6" xmlns="http://www.w3.org/2000/svg">
            <rect x="5" y="2" width="14" height="20" rx="3"/><line x1="9" y1="21" x2="15" y2="21"/>
          </svg>
        </div>
      @endif
      <span class="app-chrome__name">{{ $pSlide['projName'] }}</span>
    </div>
    <div class="app-badges">
      @if($androidUrl)
      <a href="{{ $androidUrl }}" target="_blank" rel="noopener" class="app-badge app-badge--android" onclick="event.stopPropagation()">
        <svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><path d="M6 18c0 .55.45 1 1 1h1v3.5c0 .83.67 1.5 1.5 1.5s1.5-.67 1.5-1.5V19h2v3.5c0 .83.67 1.5 1.5 1.5s1.5-.67 1.5-1.5V19h1c.55 0 1-.45 1-1V8H6v10zM3.5 8C2.67 8 2 8.67 2 9.5v7c0 .83.67 1.5 1.5 1.5S5 17.33 5 16.5v-7C5 8.67 4.33 8 3.5 8zm17 0c-.83 0-1.5.67-1.5 1.5v7c0 .83.67 1.5 1.5 1.5s1.5-.67 1.5-1.5v-7c0-.83-.67-1.5-1.5-1.5zm-4.97-5.84l1.3-1.3c.2-.2.2-.51 0-.71-.2-.2-.51-.2-.71 0l-1.48 1.48A5.84 5.84 0 0 0 12 1.5c-.96 0-1.86.23-2.66.63L7.88.63c-.2-.2-.51-.2-.71 0-.2.2-.2.51 0 .71l1.3 1.3A5.9 5.9 0 0 0 6 7h12a5.9 5.9 0 0 0-2.47-4.84zM10 5H9V4h1v1zm5 0h-1V4h1v1z"/></svg>
        Android
      </a>
      @endif
      @if($iosUrl)
      <a href="{{ $iosUrl }}" target="_blank" rel="noopener" class="app-badge app-badge--ios" onclick="event.stopPropagation()">
        <svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.8-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83zM13 3.5c.73-.83 1.94-1.46 2.94-1.5.13 1.17-.34 2.35-1.04 3.19-.69.85-1.83 1.51-2.95 1.42-.15-1.15.41-2.35 1.05-3.11z"/></svg>
        iOS
      </a>
      @endif
    </div>
  </div>

  @else
  {{-- ── Default: phone frame card ── --}}
  <div class="phone"
       data-sector="{{ $pSlide['sector'] }}"
       data-proj-slides='@json($pSlide['projSlides'])'
       data-proj-name="{{ $pSlide['projName'] }}">
    @if($pSlide['thumbnail'])
      <img src="{{ $pSlide['thumbnail'] }}" alt="{{ $pSlide['projName'] }}" class="phone-media" loading="lazy">
    @else
      <span class="ph ph--phone"></span>
    @endif
    <div class="phone__caption">
      <span class="phone__proj-name">{{ $pSlide['projName'] }}</span>
      @if($pCount > 1)
      <span class="phone__proj-count">{{ $pCount }} {{ $isAr ? 'عنصر' : 'items' }}</span>
      @endif
    </div>
  </div>
  @endif

  @endforeach
  @endif

</div>
@endforeach
