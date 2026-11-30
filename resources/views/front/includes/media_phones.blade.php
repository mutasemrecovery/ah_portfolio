@php
$locale = $locale ?? app()->getLocale();
$isAr   = $locale === 'ar';

$sectorEnMap = isset($allSectors)
    ? $allSectors->pluck('name_en', 'name')->toArray()
    : [];

// Shared helper: convert a collection of AgencyMedia → slide objects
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

        // For images, use the file itself as thumbnail fallback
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

// Define all panels: key → collection
$allPanels = [
    'v'  => $videos          ?? collect(),
    'i'  => $images          ?? collect(),
    'vi' => $visualIdentities ?? collect(),
    'w'  => $websites        ?? collect(),
    'ev' => $eventsMedia     ?? collect(),
    'ex' => $exhibitionMedia ?? collect(),
    'pr' => $productionMedia ?? collect(),
];

$tabLabels = [
    'v'  => __('front.tab_videos'),
    'i'  => __('front.tab_images'),
    'vi' => __('front.tab_visual_identity'),
    'w'  => __('front.tab_websites'),
    'ev' => $isAr ? 'فعاليات'   : 'Events',
    'ex' => $isAr ? 'معارض'     : 'Exhibitions',
    'pr' => $isAr ? 'إنتاج'     : 'Production',
];

// Always show v/i/vi tabs; show w/ev/ex/pr only if they have items
$alwaysTabs  = ['v', 'i', 'vi'];
$visibleTabs = array_keys(array_filter($allPanels, fn($c, $k) => in_array($k, $alwaysTabs) || $c->isNotEmpty(), ARRAY_FILTER_USE_BOTH));
@endphp

{{-- ══ Tabs bar ══ --}}
<div class="tabs" data-tabs>
  @foreach($visibleTabs as $i => $key)
  <button class="tabs__btn {{ $i === 0 ? 'is-active' : '' }}" data-tab="{{ $key }}">
    {{ $tabLabels[$key] }}
  </button>
  @endforeach
</div>

{{-- ══ Panels ══ --}}
@foreach($visibleTabs as $i => $key)
@php
  $panelItems = $allPanels[$key];
  $isFirst    = $i === 0;
  $isVi       = $key === 'vi';
  $defaultGroup = $isAr ? 'عام' : 'General';

  // Group by localised project name; unnamed items → default group
  $projects = $panelItems->groupBy(function($m) use ($locale, $defaultGroup) {
      $name = ($locale === 'ar' ? ($m->project_ar ?? '') : '') ?: ($m->project_en ?? '') ?: ($m->project_ar ?? '');
      return $name !== '' ? $name : $defaultGroup;
  });
@endphp

<div class="proj-panel" data-panel="{{ $key }}" {{ $isFirst ? '' : 'style="display:none"' }}>

  @if($panelItems->isEmpty())
    <div class="proj-panel__empty">
      <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" opacity=".3">
        <rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/>
        <polyline points="21 15 16 10 5 21"/>
      </svg>
      <p>{{ $isAr ? 'لا يوجد محتوى بعد' : 'No content yet' }}</p>
    </div>

  @elseif(in_array($key, ['vi', 'w']))
    {{-- Visual Identity & Websites: direct items, no project grouping --}}
    @foreach($toSlides($panelItems) as $slide)
    @php
      $isPdf = preg_match('/\.pdf$/i', $slide['lightboxSrc'] ?? '');
      $isVid = $slide['mediaKind'] === 'video';
    @endphp
    <button class="proj-card {{ $isPdf ? 'proj-card--pdf' : '' }}" type="button"
            data-proj-name="{{ $slide['lightboxTitle'] ?: ($isAr ? 'عرض' : 'View') }}"
            data-sector="{{ $slide['sector'] ?? '' }}"
            data-proj-slides='@json([$slide])'>
      <div class="proj-card__thumb">
        @if($slide['thumbnail'])
          <img src="{{ $slide['thumbnail'] }}" alt="{{ $slide['lightboxTitle'] }}" class="proj-card__img" loading="lazy">
        @elseif($isPdf)
          <div class="proj-card__pdf-ph">
            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
              <polyline points="14 2 14 8 20 8"/>
            </svg>
            <span>PDF</span>
          </div>
        @else
          <div class="proj-card__img-ph"></div>
        @endif
        @if($isVid)
        <div class="proj-card__play">
          <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20">
            <polygon points="5 3 19 12 5 21 5 3"/>
          </svg>
        </div>
        @endif
      </div>
      <div class="proj-card__info">
        <p class="proj-card__name">{{ $slide['lightboxTitle'] ?: ($isAr ? 'عرض' : 'View') }}</p>
      </div>
    </button>
    @endforeach

  @else
    {{-- Videos / Images / Events / Exhibitions / Production: grouped by project --}}
    @foreach($projects as $projName => $projItems)
    @php
      $projSlides = $toSlides($projItems);
      if ($projSlides->isEmpty()) continue;

      $cardThumb = $projSlides->first(fn($s) => $s['thumbnail'])['thumbnail'] ?? '';
      $hasVideo  = $projSlides->contains(fn($s) => $s['mediaKind'] === 'video');
      $allPdfs   = $projSlides->every(fn($s) => preg_match('/\.pdf$/i', $s['lightboxSrc'] ?? ''));
    @endphp

    @php $cardSector = $projSlides->first()['sector'] ?? ''; @endphp
    <button class="proj-card {{ $allPdfs ? 'proj-card--pdf' : '' }}" type="button"
            data-proj-name="{{ $projName }}"
            data-sector="{{ $cardSector }}"
            data-proj-slides='@json($projSlides->values())'>
      <div class="proj-card__thumb">
        @if($cardThumb)
          <img src="{{ $cardThumb }}" alt="{{ $projName }}" class="proj-card__img" loading="lazy">
        @elseif($allPdfs)
          <div class="proj-card__pdf-ph">
            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
              <polyline points="14 2 14 8 20 8"/>
            </svg>
            <span>PDF</span>
          </div>
        @else
          <div class="proj-card__img-ph"></div>
        @endif

        @if($hasVideo && !$allPdfs)
        <div class="proj-card__play">
          <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20">
            <polygon points="5 3 19 12 5 21 5 3"/>
          </svg>
        </div>
        @endif
      </div>
      <div class="proj-card__info">
        <p class="proj-card__name">{{ $projName }}</p>
        <span class="proj-card__count">
          {{ $projSlides->count() }} {{ $isAr ? 'عنصر' : 'items' }}
        </span>
      </div>
    </button>
    @endforeach
  @endif

</div>
@endforeach
