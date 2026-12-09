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

        if ($isYt) {
            preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', $m->url, $ym);
            $ytId = $ym[1] ?? null;
            // Shorts: the vertical cover (oardefault) has no black side bars, unlike the 4:3 hqdefault
            if ($ytId && str_contains($m->url, '/shorts/') && (!$thumb || str_contains($thumb, '/hqdefault.jpg'))) {
                $thumb = "https://i.ytimg.com/vi/{$ytId}/oardefault.jpg";
            } elseif ($ytId && !$thumb) {
                $thumb = "https://img.youtube.com/vi/{$ytId}/hqdefault.jpg";
            }
        }

        if (!$thumb && !$isVid && $m->file_path && preg_match('/\.(jpe?g|png|gif|webp)$/i', $m->file_path)) {
            $thumb = asset($m->file_path);
        }

        $lSrc = $isYt ? $m->url : ($m->file_path ? asset($m->file_path) : ($m->url ?? ''));
        if (!$lSrc) return null;

        return [
            'id'             => $m->id, // share links: ?item=<id> opens this item (app.js)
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
        // The query sorts newest first (Agency::media orders by id before sort_order), so inside a
        // project apply the admin's sort_order here: it picks the cover and the viewer order.
        // sortBy is stable, so items with the same sort_order keep newest-first.
        $projItems = $projItems->sortBy(fn($m) => (int) $m->sort_order);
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
    'ad' => $adsMedia         ?? collect(),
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
    'ad' => $isAr ? 'إعلانات'  : 'Ads',
];

// "11 videos" / "11 فيديو" — Arabic number agreement: 2 = dual, 3–10 = plural, 11+ = singular
$countLabel = function (int $n, string $key) use ($isAr) {
    if (!$isAr) {
        $noun = ['v' => 'video', 'i' => 'design'][$key] ?? 'item';
        return $n . ' ' . $noun . ($n === 1 ? '' : 's');
    }
    [$one, $dual, $plural, $many] = [
        'v' => ['فيديو', 'فيديوهان', 'فيديوهات', 'فيديو'],
        'i' => ['تصميم', 'تصميمان', 'تصاميم', 'تصميمًا'],
    ][$key] ?? ['عنصر', 'عنصران', 'عناصر', 'عنصرًا'];
    if ($n === 1) return $one;
    if ($n === 2) return $dual;
    return $n . ' ' . ($n <= 10 ? $plural : $many);
};

$alwaysTabs  = ['v', 'i', 'vi', 'ad'];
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

<div class="phones{{ $key === 'ad' ? ' phones--ads' : '' }}" data-panel="{{ $key }}"@if(!$isFirst) style="display:none"@endif>

  @if($panelItems->isEmpty())
  <div class="phones-empty">
    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" opacity=".3">
      <rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/>
      <polyline points="21 15 16 10 5 21"/>
    </svg>
    <p>{{ $isAr ? 'لا يوجد محتوى بعد' : 'No content yet' }}</p>
  </div>

  @elseif($key === 'ad')
  {{-- ── Ads: campaign result screenshots in wide cards, not phone frames ── --}}
  @foreach($panelItems as $ad)
  @php
    $adImg   = $ad->file_path ?: $ad->thumbnail;
    $adTitle = $ad->{'title_' . $locale} ?: $ad->title_en;
    $adProj  = $ad->{'project_' . $locale} ?: $ad->project_en;
  @endphp
  @if($adImg)
  <figure class="ad-card" data-sector="{{ $ad->sector }}" data-media-id="{{ $ad->id }}" data-img="{{ asset($adImg) }}">
    <div class="ad-card__shot"><img src="{{ asset($adImg) }}" alt="{{ $adTitle }}" loading="lazy"></div>
    @if($adTitle || $adProj)
    <figcaption class="ad-card__cap">
      <span class="ad-card__dot" aria-hidden="true"></span>
      <span>{{ $adTitle }}</span>
      @if($adProj && $adProj !== $adTitle)<small>{{ $adProj }}</small>@endif
    </figcaption>
    @endif
  </figure>
  @endif
  @endforeach

  @else
  @foreach($panelSlides as $pSlide)
  @php $pCount = count($pSlide['projSlides'] ?? []); @endphp

  @if($key === 'vi')
  {{-- ── Visual Identity: document / PDF card ── --}}
  <div class="phone vi-card"
       data-sector="{{ $pSlide['sector'] }}"
       data-proj-slides='@json($pSlide['projSlides'])'
       data-proj-name="{{ $pSlide['projName'] }}"
       role="button" tabindex="0" aria-label="{{ $pSlide['projName'] }}">
    <div class="phone__thumb">
    @if($pSlide['thumbnail'])
      <img src="{{ $pSlide['thumbnail'] }}" alt="" class="phone-media" loading="lazy">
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
      </div>
    @endif
    @if(str_ends_with(strtolower(parse_url($pSlide['projSlides'][0]['lightboxSrc'] ?? '', PHP_URL_PATH) ?? ''), '.pdf'))
      <span class="vi-badge">PDF</span>
    @endif
    </div>
    <div class="phone__caption">
      <span class="phone__proj-name">{{ $pSlide['projName'] }}</span>
    </div>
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
       data-proj-name="{{ $pSlide['projName'] }}"
       role="button" tabindex="0" aria-label="{{ $pSlide['projName'] }}">
    <div class="phone__thumb">
    <div class="web-chrome">
      <span class="web-chrome__dots"></span>
      <span class="web-chrome__url">{{ $wDomain }}</span>
    </div>
    @if($pSlide['thumbnail'])
      <img src="{{ $pSlide['thumbnail'] }}" alt="" class="phone-media" loading="lazy">
    @else
      <div class="web-placeholder">
        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#b8c4e8" stroke-width="1.4" xmlns="http://www.w3.org/2000/svg">
          <circle cx="12" cy="12" r="9"/>
          <path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/>
        </svg>
      </div>
    @endif
    </div>
    <div class="phone__caption">
      <span class="phone__proj-name">{{ $pSlide['projName'] }}</span>
      @if($wSrc)
        <span class="phone__visit">
          {{ $wDomain }}
          <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>
        </span>
      @endif
    </div>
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
  @php
    $pAll      = collect($pSlide['projSlides'] ?? []);
    $pHasVideo = $pAll->contains(fn($s) => ($s['mediaKind'] ?? '') === 'video');

    // Motion preview for video cards (app.js): cycle a few still frames while the card is on screen,
    // and on desktop hover play the first YouTube video silently inside the card.
    $pPreview = null;
    if ($pHasVideo) {
        $ytVids = $pAll->where('lightboxType', 'youtube')->map(function ($s) {
            preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', $s['lightboxSrc'] ?? '', $ym);
            return isset($ym[1]) ? ['id' => $ym[1], 'short' => str_contains($s['lightboxSrc'], '/shorts/')] : null;
        })->filter()->values();

        $frames = [];
        if ($ytVids->isNotEmpty()) {
            $first = $ytVids[0]['id'];
            // hq1–hq3 are YouTube's auto frames from about 25%, 50% and 75% into the video
            foreach ([1, 2, 3] as $f) $frames[] = "https://img.youtube.com/vi/{$first}/hq{$f}.jpg";
            // projects with several videos also show the other videos' covers
            foreach ($ytVids->slice(1, 3) as $v) $frames[] = "https://img.youtube.com/vi/{$v['id']}/hqdefault.jpg";
        }
        $fileVid = $pAll->firstWhere('lightboxType', 'video')['lightboxSrc'] ?? null;

        if ($frames || $fileVid) {
            $pPreview = ['frames' => $frames, 'yt' => $ytVids[0] ?? null, 'file' => $fileVid];
        }
    }
  @endphp
  <div class="phone"
       data-sector="{{ $pSlide['sector'] }}"
       data-proj-slides='@json($pSlide['projSlides'])'
       data-proj-name="{{ $pSlide['projName'] }}"
       @if($pPreview) data-preview='@json($pPreview)' @endif
       role="button" tabindex="0" aria-label="{{ $pSlide['projName'] }}">
    <div class="phone__thumb">
      @if($pSlide['thumbnail'])
        {{-- YouTube's hqdefault.jpg is 4:3 with black bars baked in; .phone-media--yt crops them --}}
        @php $isOar = str_contains($pSlide['thumbnail'], '/oardefault.jpg'); @endphp
        <img src="{{ $pSlide['thumbnail'] }}" alt=""
             class="phone-media {{ str_contains($pSlide['thumbnail'], 'img.youtube.com') ? 'phone-media--yt' : '' }}" loading="lazy"
             {{-- a missing oardefault comes back as a 120px grey placeholder (or an error): fall back to hqdefault --}}
             @if($isOar) onload="if(this.naturalWidth<=120)this.onerror()" onerror="this.onerror=null;this.onload=null;this.src=this.src.replace('i.ytimg.com','img.youtube.com').replace('oardefault','hqdefault');this.classList.add('phone-media--yt')" @endif>
      @else
        <span class="ph ph--phone"></span>
      @endif
      @if($pHasVideo)
        <span class="phone__play" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5z"/></svg>
        </span>
      @endif
    </div>
    <div class="phone__caption">
      <span class="phone__proj-name">{{ $pSlide['projName'] }}</span>
      @if($pCount > 1)
      <span class="phone__proj-count">{{ $countLabel($pCount, $key) }}</span>
      @endif
    </div>
  </div>
  @endif

  @endforeach
  @endif

</div>
@endforeach
