@php
$sectorEnMap = isset($allSectors)
    ? $allSectors->pluck('name_en', 'name')->toArray()
    : [];

// If a flat $mediaItems collection is passed, split into videos/images
if (isset($mediaItems)) {
    $videos = $mediaItems->filter(fn($m) =>
        ($m->url && preg_match('/youtube\.com|youtu\.be/i', $m->url)) ||
        ($m->file_path && preg_match('/\.(mp4|webm|mov|ogg|avi)$/i', $m->file_path))
    );
    $images = $mediaItems->filter(fn($m) =>
        !($m->url && preg_match('/youtube\.com|youtu\.be/i', $m->url)) &&
        $m->file_path && preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $m->file_path)
    );
}

$mixedSlides = collect();

foreach(($videos ?? collect()) as $v) {
    $isYt  = $v->url && preg_match('/youtube\.com|youtu\.be/i', $v->url);
    $lType = $isYt ? 'youtube'
           : ($v->file_path && preg_match('/\.(mp4|webm|mov|ogg|avi)$/i', $v->file_path) ? 'video' : null);
    $lSrc  = $isYt ? $v->url : ($v->file_path ? asset($v->file_path) : '');
    if (!$lSrc) continue;

    // Auto-derive YouTube thumbnail if none set
    $ytThumb = null;
    if ($isYt && !$v->thumbnail) {
        preg_match('/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $v->url, $m);
        $ytThumb = isset($m[1]) ? "https://img.youtube.com/vi/{$m[1]}/hqdefault.jpg" : null;
    }
    $thumb = $v->thumbnail
        ? (str_starts_with($v->thumbnail, 'http') ? $v->thumbnail : asset($v->thumbnail))
        : $ytThumb;

    $mixedSlides->push([
        'id'             => $v->id,
        'thumbnail'      => $thumb ?? '',
        'lightboxType'   => $lType ?? 'video',
        'lightboxSrc'    => $lSrc,
        'lightboxPoster' => $thumb ?? '',
        'lightboxTitle'  => $v->{'title_' . $locale} ?? '',
        'mediaKind'      => 'video',
        'sector'         => $v->sector ?? '',
        'sector_en'      => $sectorEnMap[$v->sector ?? ''] ?? '',
    ]);
}

foreach(($images ?? collect()) as $img) {
    if (!$img->file_path) continue;
    $mixedSlides->push([
        'id'             => $img->id,
        'thumbnail'      => asset($img->file_path),
        'lightboxType'   => 'image',
        'lightboxSrc'    => asset($img->file_path),
        'lightboxPoster' => '',
        'lightboxTitle'  => $img->{'title_' . $locale} ?? '',
        'mediaKind'      => 'image',
        'sector'         => $img->sector ?? '',
        'sector_en'      => $sectorEnMap[$img->sector ?? ''] ?? '',
    ]);
}

$preview  = $mixedSlides->take(6);
$hasMore  = $mixedSlides->count() > 6;
@endphp

<div class="mgrid" data-all-mixed-slides='@json($mixedSlides->values()->toArray())'>

  @if($mixedSlides->isEmpty())
    <div class="mgrid__empty-ph">
      <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" opacity=".3">
        <rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/>
        <polyline points="21 15 16 10 5 21"/>
      </svg>
      <p>{{ $locale === 'ar' ? 'لا يوجد محتوى بعد' : 'No content yet' }}</p>
    </div>
  @else
    <div class="mgrid__cards">
      @foreach($preview as $i => $slide)
      <button class="mgrid__card {{ $slide['mediaKind'] === 'video' ? 'mgrid__card--video' : '' }}"
              type="button"
              data-mixed-idx="{{ $i }}">
        <div class="mgrid__thumb-wrap">
          @if($slide['thumbnail'])
            <img src="{{ $slide['thumbnail'] }}" alt="{{ $slide['lightboxTitle'] }}" class="mgrid__thumb" loading="{{ $i < 2 ? 'eager' : 'lazy' }}">
          @else
            <div class="mgrid__thumb-ph"></div>
          @endif
          <div class="mgrid__play-badge">
            @if($slide['mediaKind'] === 'video')
              <svg viewBox="0 0 24 24" fill="currentColor" width="28" height="28"><polygon points="5 3 19 12 5 21 5 3"/></svg>
            @else
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="22" height="22"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            @endif
          </div>
        </div>
        @if($slide['lightboxTitle'])
          <p class="mgrid__label">{{ $slide['lightboxTitle'] }}</p>
        @endif
      </button>
      @endforeach
    </div>

    @if($hasMore)
    <button class="mgrid__view-all" type="button">
      {{ $locale === 'ar' ? 'عرض الكل' : 'View All' }}
      <span class="mgrid__view-all-count">({{ $mixedSlides->count() }})</span>
    </button>
    @endif
  @endif

</div>
