@php
$locale = $locale ?? app()->getLocale();
$isAr   = $locale === 'ar';

$sectorEnMap = isset($allSectors)
    ? $allSectors->pluck('name_en', 'name')->toArray()
    : [];

// Convert a collection of AgencyMedia → slide objects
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

$phonePositions = ['a', 'b', 'c', 'd', 'e'];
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
  $panelItems = $allPanels[$key];
  $isFirst    = $i === 0;
  $allSlides  = $toSlides($panelItems)->values();
@endphp

<div class="phones" data-panel="{{ $key }}"@if(!$isFirst) style="display:none"@endif
     @if($allSlides->isNotEmpty()) data-all-slides='@json($allSlides)' @endif>

  @if($panelItems->isEmpty())
  {{-- Empty state --}}
  <div class="phones-empty">
    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" opacity=".3">
      <rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/>
      <polyline points="21 15 16 10 5 21"/>
    </svg>
    <p>{{ $isAr ? 'لا يوجد محتوى بعد' : 'No content yet' }}</p>
  </div>

  @else
  @foreach($phonePositions as $pi => $pos)
  @php $slide = $allSlides->get($pi); @endphp
  <div class="phone phone--{{ $pos }}"
       @if($slide && $slide['lightboxSrc'])
         data-lightbox-type="{{ $slide['lightboxType'] }}"
         data-lightbox-src="{{ $slide['lightboxSrc'] }}"
         data-lightbox-poster="{{ $slide['lightboxPoster'] }}"
         data-lightbox-title="{{ $slide['lightboxTitle'] }}"
       @endif>
    @if($slide && $slide['thumbnail'])
      <img src="{{ $slide['thumbnail'] }}" alt="{{ $slide['lightboxTitle'] ?? '' }}" class="phone-media" loading="lazy">
    @else
      <span class="ph ph--phone"></span>
    @endif
  </div>
  @endforeach
  @endif

</div>
@endforeach
