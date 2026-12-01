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
    'ev' => $eventsMedia      ?? collect(),
    'ex' => $exhibitionMedia  ?? collect(),
    'pr' => $productionMedia  ?? collect(),
];

$tabLabels = [
    'v'  => __('front.tab_videos'),
    'i'  => __('front.tab_images'),
    'vi' => __('front.tab_visual_identity'),
    'w'  => __('front.tab_websites'),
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
