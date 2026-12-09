/* ============================================================
   AH.GROUP — interactions & animations
   ============================================================ */
document.addEventListener('DOMContentLoaded', () => {

  const isAr = document.documentElement.lang === 'ar' || document.documentElement.dir === 'rtl';

  /* ---- Copy-link buttons (sales send clients a direct link to one project or sector) ---- */
  const shareIcon = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.07 0l3-3a5 5 0 0 0-7.07-7.07l-1 1"/><path d="M14 11a5 5 0 0 0-7.07 0l-3 3a5 5 0 0 0 7.07 7.07l1-1"/></svg>';
  const shareLabel = () => shareIcon + `<span>${isAr ? 'نسخ الرابط' : 'Copy link'}</span>`;
  // Link to this page (same language) with only the given query, e.g. {item: 920} or {sector: 'مطابخ'}
  const shareUrl = params => {
    const url = new URL(window.location.pathname, window.location.origin);
    Object.entries(params).forEach(([k, v]) => url.searchParams.set(k, v));
    return url.toString();
  };
  const copyLink = async (text, btn) => {
    let ok = false;
    try { await navigator.clipboard.writeText(text); ok = true; }
    catch (e) {
      // plain-HTTP pages and older browsers: copy through a hidden text field
      const ta = document.createElement('textarea');
      ta.value = text; ta.setAttribute('readonly', '');
      ta.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
      document.body.appendChild(ta); ta.select();
      try { ok = document.execCommand('copy'); } catch (e2) { ok = false; }
      ta.remove();
    }
    if (!ok) { try { window.prompt(isAr ? 'انسخ الرابط:' : 'Copy the link:', text); } catch (e3) {} return; }
    btn.classList.add('is-copied');
    btn.innerHTML = shareIcon + `<span>${isAr ? 'تم النسخ ✓' : 'Copied ✓'}</span>`;
    clearTimeout(btn._copyT);
    btn._copyT = setTimeout(() => { btn.classList.remove('is-copied'); btn.innerHTML = shareLabel(); }, 1800);
  };

  /* ---- Nav: shadow on scroll ---- */
  const nav = document.getElementById('nav');
  const onScroll = () => nav.classList.toggle('scrolled', window.scrollY > 8);
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  /* ---- Expose the nav height so the sticky sector filter sits below it ---- */
  const setNavHeight = () => {
    if (nav.classList.contains('open')) return; // the open mobile menu is taller; keep the closed height
    document.documentElement.style.setProperty('--nav-h', nav.offsetHeight + 'px');
  };
  setNavHeight();
  window.addEventListener('resize', setNavHeight, { passive: true });

  /* ---- Mobile menu ---- */
  const burger = document.getElementById('burger');
  burger?.addEventListener('click', () => nav.classList.toggle('open'));
  document.querySelectorAll('.nav__links a, .nav__cta').forEach(a =>
    a.addEventListener('click', () => nav.classList.remove('open'))
  );

  /* ---- Active nav link on scroll ---- */
  const links = [...document.querySelectorAll('.nav__links a')];
  const sections = links
    .map(a => document.querySelector(a.getAttribute('href')))
    .filter(Boolean);
  const spy = new IntersectionObserver((entries) => {
    entries.forEach(e => {
      if (e.isIntersecting) {
        const id = '#' + e.target.id;
        links.forEach(l => l.classList.toggle('is-active', l.getAttribute('href') === id));
      }
    });
  }, { rootMargin: '-45% 0px -50% 0px' });
  sections.forEach(s => spy.observe(s));

  /* ---- Reveal on scroll ---- */
  const revealer = new IntersectionObserver((entries) => {
    entries.forEach(e => {
      if (e.isIntersecting) { e.target.classList.add('in'); revealer.unobserve(e.target); }
    });
  }, { threshold: 0.15 });
  document.querySelectorAll('.reveal').forEach(el => revealer.observe(el));

  /* ---- Seamless marquee: even copies so translateX(-50%) loops cleanly ---- */
  document.querySelectorAll('.marquee__track').forEach(track => {
    const original = track.innerHTML;
    track.innerHTML += original;                    // 2× (minimum even)
    while (track.scrollWidth < window.innerWidth * 2) {
      track.innerHTML += original + original;       // +2 at a time → always even
    }
  });

  /* ---- Tabs (Videos / Images / Websites) ---- */
  document.querySelectorAll('[data-tabs]').forEach(group => {
    const btns = [...group.querySelectorAll('.tabs__btn')];
    const panels = [...group.parentElement.querySelectorAll('[data-panel]')];

    btns.forEach(btn => btn.addEventListener('click', () => {
      btns.forEach(b => b.classList.toggle('is-active', b === btn));

      panels.forEach(panel => {
        const isActive = panel.dataset.panel === btn.dataset.tab;
        panel.style.display = isActive ? '' : 'none';
        panel.dispatchEvent(new CustomEvent(isActive ? 'phones:show' : 'phones:hide'));

        if (isActive) {
          panel.animate(
            [{ opacity: .35, transform: 'translateY(10px)' }, { opacity: 1, transform: 'translateY(0)' }],
            { duration: 420, easing: 'ease-out' }
          );
        }
      });
    }));
  });

  /* ---- Gentle parallax on the hero octopus ---- */
  const octo = document.querySelector('.octo--hero');
  if (octo && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    window.addEventListener('scroll', () => {
      const y = window.scrollY;
      if (y < 800) octo.style.setProperty('translate', `0 ${y * -0.06}px`);
    }, { passive: true });
  }

  /* ---- Ads tab: show the first three rows of result cards, "Show more" reveals the rest ---- */
  document.querySelectorAll('.phones--ads').forEach(panel => {
    const cards = [...panel.querySelectorAll('.ad-card')];
    if (!cards.length) return;
    let expanded = false;

    const moreWrap = document.createElement('div');
    moreWrap.className = 'phones-more';
    const moreBtn = document.createElement('button');
    moreBtn.type = 'button';
    moreBtn.className = 'phones-more__btn';
    moreWrap.appendChild(moreBtn);
    panel.appendChild(moreWrap);

    const apply = () => {
      const cols  = getComputedStyle(panel).gridTemplateColumns.split(' ').filter(Boolean).length || 1;
      const limit = Math.max(cols, 1) * 3;
      cards.forEach((c, i) => { c.style.display = (expanded || i < limit) ? '' : 'none'; });
      const hidden = cards.length - limit;
      moreWrap.style.display = hidden > 0 ? '' : 'none';
      moreBtn.textContent = expanded
        ? (isAr ? 'عرض أقل' : 'Show less')
        : (isAr ? `عرض المزيد (${hidden})` : `Show more (${hidden})`);
    };

    moreBtn.addEventListener('click', () => {
      expanded = !expanded;
      apply();
      if (!expanded) panel.closest('.showcase__right')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
    panel.addEventListener('phones:show', () => requestAnimationFrame(apply));
    let resizeT;
    window.addEventListener('resize', () => { clearTimeout(resizeT); resizeT = setTimeout(apply, 150); }, { passive: true });
    apply();
  });

  /* ---- Phone projects: show all, filter by sector / search, slider nav ---- */
  let lbOpen = null; // assigned by lightbox IIFE below

  document.querySelectorAll('[data-panel]').forEach(panel => {
    const phones = [...panel.querySelectorAll('.phone')];
    if (!phones.length) return;

    /* sector / search filter */
    let panelSector = 'all';
    let panelSearch = '';

    /* grid layout: show the first two rows, then a "Show more" button reveals the rest */
    panel.classList.add('phones--grid');
    let expanded = false;

    const moreWrap = document.createElement('div');
    moreWrap.className = 'phones-more';
    const moreBtn = document.createElement('button');
    moreBtn.type = 'button';
    moreBtn.className = 'phones-more__btn';
    moreWrap.appendChild(moreBtn);
    panel.appendChild(moreWrap);

    const columns = () =>
      getComputedStyle(panel).gridTemplateColumns.split(' ').filter(Boolean).length || 2;

    const applyPanelFilter = () => {
      const q = panelSearch.toLowerCase().trim();
      const limit = columns() * 2;
      let shown = 0;
      let matched = 0;
      phones.forEach(phone => {
        const pSector = phone.dataset.sector || '';
        const pName   = (phone.dataset.projName || '').toLowerCase();
        const sMatch  = panelSector === 'all' || !pSector || pSector === panelSector;
        const qMatch  = !q || pName.includes(q);
        const match   = sMatch && qMatch;
        if (match) matched++;
        const visible = match && (expanded || shown < limit);
        if (visible) shown++;
        phone.style.display = visible ? '' : 'none';
      });
      const hidden = matched - shown;
      moreWrap.style.display = (hidden > 0 || (expanded && matched > limit)) ? '' : 'none';
      moreBtn.textContent = expanded
        ? (isAr ? 'عرض أقل' : 'Show less')
        : (isAr ? `عرض المزيد (${hidden})` : `Show more (${hidden})`);
    };

    moreBtn.addEventListener('click', () => {
      expanded = !expanded;
      applyPanelFilter();
      if (!expanded) panel.closest('.showcase__right')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    panel.addEventListener('sector:filter', e => { panelSector = e.detail.sector; expanded = false; applyPanelFilter(); });
    panel.addEventListener('search:filter', e => { panelSearch = e.detail.query || ''; expanded = false; applyPanelFilter(); });

    /* column count depends on width (and is 0 while the tab is hidden), so re-apply on show/resize */
    panel.addEventListener('phones:show', () => requestAnimationFrame(applyPanelFilter));
    let resizeT;
    window.addEventListener('resize', () => { clearTimeout(resizeT); resizeT = setTimeout(applyPanelFilter, 150); }, { passive: true });

    /* cards are role="button": open them with Enter / Space too */
    phones.forEach(phone => phone.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); phone.click(); }
    }));

    requestAnimationFrame(applyPanelFilter);
  });

  /* ---- Video cards: moving previews ----
     • on screen: cross-fade through a few still frames of the video (cheap: small JPGs, no players)
     • desktop hover: play the YouTube video silently inside the card
     • uploaded mp4: plays muted inline while on screen
     data-preview = { frames: [...], yt: {id, short} | null, file: url | null } (set in media_phones.blade.php) */
  (() => {
    const cards = [...document.querySelectorAll('.phone[data-preview]')];
    if (!cards.length) return;
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const canHover = matchMedia('(hover: hover) and (pointer: fine)').matches;
    const FRAME_MS = 2600;

    const state = new Map(); // card -> { cfg, thumb, layers, idx, timer, delay, live, hoverT, fileVid }

    const loadFrames = s => {
      if (s.layers) return;
      s.layers = [];
      s.cfg.frames.forEach(src => {
        const img = new Image();
        img.className = 'phone-media phone-media--yt phone-frame';
        img.alt = '';
        img.decoding = 'async';
        img.onload = () => {
          // a missing YouTube frame comes back as a 120×90 grey placeholder: skip it
          if (img.naturalWidth > 120) { s.thumb.insertBefore(img, s.thumb.querySelector('.phone__play')); s.layers.push(img); }
        };
        img.src = src;
      });
    };

    const step = s => {
      if (s.live || !s.layers.length) return;
      s.idx = (s.idx + 1) % (s.layers.length + 1); // +1: also return to the original cover
      s.layers.forEach((l, i) => l.classList.toggle('is-on', i === s.idx - 1));
    };

    const start = s => {
      if (s.cfg.frames.length) {
        loadFrames(s);
        if (!s.timer) s.delay = setTimeout(() => { s.timer = setInterval(() => step(s), FRAME_MS); step(s); }, 600 + Math.random() * 1800);
      }
      if (s.cfg.file && !s.cfg.yt && !s.fileVid) {
        const v = document.createElement('video');
        Object.assign(v, { muted: true, loop: true, playsInline: true, autoplay: true, preload: 'metadata', src: s.cfg.file });
        v.className = 'phone-media phone-live is-ready';
        v.setAttribute('aria-hidden', 'true');
        s.thumb.appendChild(v);
        s.fileVid = v;
        v.play().catch(() => {});
      }
    };

    const stop = s => {
      clearTimeout(s.delay); clearInterval(s.timer); s.timer = null;
      if (s.fileVid) { s.fileVid.remove(); s.fileVid = null; }
    };

    const io = new IntersectionObserver(entries => entries.forEach(e => {
      const s = state.get(e.target);
      e.isIntersecting ? start(s) : stop(s);
    }), { rootMargin: '100px 0px' });

    const stopLive = (card, s) => {
      clearTimeout(s.hoverT);
      if (s.live) { s.live.remove(); s.live = null; }
      card.classList.remove('is-live');
    };

    // Play the card's YouTube video silently inside the card
    const goLive = (card, s) => {
      if (s.live || !s.cfg.yt) return;
      const { id, short } = s.cfg.yt;
      const f = document.createElement('iframe');
      f.className = 'phone-live ' + (short ? 'phone-live--short' : 'phone-live--wide');
      f.src = `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&mute=1&controls=0&loop=1&playlist=${id}` +
              '&playsinline=1&rel=0&modestbranding=1&iv_load_policy=3&disablekb=1&fs=0';
      f.allow = 'autoplay; encrypted-media';
      f.tabIndex = -1;
      f.setAttribute('aria-hidden', 'true');
      // fade in a moment after load so YouTube's spinner/title flash isn't seen
      f.onload = () => setTimeout(() => f.classList.add('is-ready'), 700);
      s.thumb.appendChild(f);
      s.live = f;
      card.classList.add('is-live');
    };

    cards.forEach(card => {
      let cfg;
      try { cfg = JSON.parse(card.dataset.preview); } catch { return; }
      const thumb = card.querySelector('.phone__thumb');
      if (!thumb) return;
      const s = { cfg, thumb, layers: null, idx: 0, timer: null, live: null };
      state.set(card, s);
      io.observe(card);

      if (canHover && cfg.yt) {
        card.addEventListener('mouseenter', () => { s.hoverT = setTimeout(() => goLive(card, s), 350); });
        card.addEventListener('mouseleave', () => stopLive(card, s));
      }
      card.addEventListener('click', () => stopLive(card, s)); // the lightbox takes over
    });

    /* Touch screens have no hover: the one video card nearest the middle of the screen
       plays silently, and stops when it scrolls away. Only one player runs at a time. */
    if (!canHover) {
      const seen = new Map(); // card -> visible ratio
      let current = null, pickT = null;

      const pick = () => {
        let best = null, bestDist = Infinity;
        const mid = innerHeight / 2;
        seen.forEach((ratio, card) => {
          if (ratio < 0.6 || !card.offsetParent) return;
          const r = card.getBoundingClientRect();
          const d = Math.abs(r.top + r.height / 2 - mid);
          if (d < bestDist) { bestDist = d; best = card; }
        });
        // same card: restart it if a tap (lightbox) stopped it
        if (best === current) { if (best) goLive(best, state.get(best)); return; }
        if (current) stopLive(current, state.get(current));
        current = best;
        if (current) goLive(current, state.get(current));
      };
      const schedule = () => { clearTimeout(pickT); pickT = setTimeout(pick, 450); };

      const liveIo = new IntersectionObserver(entries => {
        entries.forEach(e => e.isIntersecting ? seen.set(e.target, e.intersectionRatio) : seen.delete(e.target));
        schedule();
      }, { threshold: [0, 0.6, 1] });

      state.forEach((s, card) => { if (s.cfg.yt) liveIo.observe(card); });
      addEventListener('scroll', schedule, { passive: true });
      // the lightbox opened or the page was hidden: stop the inline player
      document.addEventListener('visibilitychange', () => {
        if (document.hidden && current) { stopLive(current, state.get(current)); current = null; }
        else schedule();
      });
    }
  })();

  /* ---- PDF Cards navigation (Visual Identity) ---- */
  document.querySelectorAll('.pdf-shelf').forEach(shelf => {
    const allCards = [...shelf.querySelectorAll('.pdf-card')];
    const counter  = shelf.querySelector('.pdf-shelf__counter');
    const nav      = shelf.querySelector('.pdf-shelf__nav');

    let visibleCards = allCards;
    let idx = 0;

    const show = i => {
      if (visibleCards.length === 0) return;
      idx = ((i % visibleCards.length) + visibleCards.length) % visibleCards.length;
      allCards.forEach(c => c.classList.add('pdf-card--hidden'));
      visibleCards[idx].classList.remove('pdf-card--hidden');
      if (counter) counter.textContent = `${idx + 1} / ${visibleCards.length}`;
      if (nav) nav.style.display = visibleCards.length > 1 ? '' : 'none';
    };

    shelf.querySelector('.pdf-shelf__btn--prev')?.addEventListener('click', () => show(idx - 1));
    shelf.querySelector('.pdf-shelf__btn--next')?.addEventListener('click', () => show(idx + 1));

    let shelfSector = 'all';
    let shelfSearch = '';

    const applyShelfFilter = () => {
      const q = shelfSearch.toLowerCase().trim();
      visibleCards = allCards.filter(c => {
        const sectorMatch = shelfSector === 'all' || !c.dataset.sector || c.dataset.sector === shelfSector;
        const titleMatch  = !q || c.textContent.toLowerCase().includes(q);
        return sectorMatch && titleMatch;
      });
      if (visibleCards.length === 0) {
        allCards.forEach(c => c.classList.add('pdf-card--hidden'));
        if (counter) counter.textContent = '';
        if (nav) nav.style.display = 'none';
      } else {
        show(0);
      }
    };

    shelf.addEventListener('sector:filter', e => { shelfSector = e.detail.sector; applyShelfFilter(); });
    shelf.addEventListener('search:filter', e => { shelfSearch = e.detail.query || ''; applyShelfFilter(); });

    show(0);
  });

  /* ---- Video grid: slideToFakePhone converts raw slides to lightbox-compatible items ---- */
  const slideToFakePhone = slide => ({
    dataset: {
      lightboxType:   slide.lightboxType   || '',
      lightboxSrc:    slide.lightboxSrc    || '',
      lightboxPoster: slide.lightboxPoster || slide.thumbnail || '',
      lightboxTitle:  slide.lightboxTitle  || '',
      href:           slide.href           || '',
      mediaId:        slide.id             || '',
    }
  });

  const openVideoGrid = (panel, initialSearch = '') => {
    const vidSlides = (panel._slides || []).filter(
      s => s.lightboxSrc && (s.lightboxType === 'youtube' || s.lightboxType === 'video')
    );
    if (vidSlides.length === 0 || !lbOpen) return;

    const overlay = document.createElement('div');
    overlay.className = 'vgrid';

    const vgridSectorMap = {};
    vidSlides.forEach(s => { if (s.sector) vgridSectorMap[s.sector] = s.sector_en || s.sector; });
    const vgridSectors = [...new Set(vidSlides.map(s => s.sector).filter(Boolean))].sort();
    const sectorsBar = vgridSectors.length
      ? '<div class="vgrid__sectors">' +
          `<button class="vgrid__spill is-active" data-vsector="all">${isAr ? 'الكل' : 'All'}</button>` +
          vgridSectors.map(sec => `<button class="vgrid__spill" data-vsector="${sec}">${isAr ? sec : (vgridSectorMap[sec] || sec)}</button>`).join('') +
        '</div>'
      : '';

    overlay.innerHTML =
      '<div class="vgrid__header">' +
        `<h3 class="vgrid__title">${isAr ? 'فيديوهات' : 'Videos'}</h3>` +
        '<div class="vgrid__search-wrap">' +
          '<svg class="vgrid__search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">' +
            '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>' +
          '</svg>' +
          `<input type="search" class="vgrid__search" placeholder="${isAr ? 'ابحث عن فيديو...' : 'Search videos...'}">` +
        '</div>' +
        '<button class="vgrid__close" aria-label="Close">&#x2715;</button>' +
      '</div>' +
      sectorsBar +
      '<div class="vgrid__body">' +
        '<div class="vgrid__grid">' +
          vidSlides.map((s, i) =>
            `<button class="vgrid__card" data-idx="${i}" data-title="${(s.lightboxTitle || '').toLowerCase()}" data-sector="${s.sector || ''}" type="button">` +
              `<div class="vgrid__thumb-wrap">` +
                (s.thumbnail
                  ? `<img src="${s.thumbnail}" alt="" class="vgrid__thumb" loading="lazy">`
                  : `<div class="vgrid__thumb"></div>`) +
                `<div class="vgrid__play">` +
                  `<div class="vgrid__play-icon">` +
                    `<svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>` +
                  `</div>` +
                `</div>` +
              `</div>` +
              (s.lightboxTitle ? `<p class="vgrid__label">${s.lightboxTitle}</p>` : '') +
            `</button>`
          ).join('') +
        '</div>' +
        '<p class="vgrid__empty" hidden>لا توجد نتائج</p>' +
      '</div>';

    document.body.appendChild(overlay);
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => overlay.classList.add('is-open'));

    const searchInput  = overlay.querySelector('.vgrid__search');
    const cards        = [...overlay.querySelectorAll('.vgrid__card')];
    const emptyMsg     = overlay.querySelector('.vgrid__empty');
    const spills       = [...overlay.querySelectorAll('.vgrid__spill')];
    let searchTimer    = null;
    let activeSector   = 'all';

    const filterCards = (query, sector) => {
      const q = (query || '').toLowerCase().trim();
      if (sector !== undefined) activeSector = sector;
      let visible = 0;
      cards.forEach(card => {
        const titleMatch  = !q || card.dataset.title.includes(q);
        const sectorMatch = activeSector === 'all' || card.dataset.sector === activeSector;
        const match = titleMatch && sectorMatch;
        card.style.display = match ? '' : 'none';
        if (match) visible++;
      });
      emptyMsg.hidden = visible > 0;
    };

    spills.forEach(pill => {
      pill.addEventListener('click', () => {
        spills.forEach(p => p.classList.remove('is-active'));
        pill.classList.add('is-active');
        filterCards(searchInput.value, pill.dataset.vsector);
      });
    });

    searchInput.addEventListener('input', () => {
      const q = searchInput.value;
      filterCards(q);
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => {
        const url = new URL(window.location);
        if (q.trim()) url.searchParams.set('search', q);
        else url.searchParams.delete('search');
        history.replaceState(history.state, '', url);
      }, 350);
    });

    if (initialSearch) { searchInput.value = initialSearch; filterCards(initialSearch); }

    const closeGrid = (keepOverflow = false) => {
      // Clean search param from URL on close
      const url = new URL(window.location);
      url.searchParams.delete('search');
      history.replaceState(history.state, '', url);

      overlay.classList.remove('is-open');
      setTimeout(() => {
        overlay.remove();
        if (!keepOverflow) document.body.style.overflow = '';
      }, 260);
    };

    overlay.querySelector('.vgrid__close').addEventListener('click', () => closeGrid());

    document.addEventListener('keydown', function escGrid(e) {
      if (e.key === 'Escape') { closeGrid(); document.removeEventListener('keydown', escGrid); }
    });

    overlay.querySelectorAll('.vgrid__card').forEach(card => {
      card.addEventListener('click', () => {
        const startIdx = parseInt(card.dataset.idx);
        closeGrid(true); // keep overflow hidden — lightbox takes over
        setTimeout(() => lbOpen(vidSlides.map(slideToFakePhone), startIdx), 270);
      });
    });
  };

  /* ---- Image grid overlay ---- */
  const openImageGrid = (panel, initialSearch = '') => {
    const imgSlides = (panel._slides || []).filter(
      s => s.lightboxSrc && s.lightboxType === 'image'
    );
    if (imgSlides.length === 0 || !lbOpen) return;

    const overlay = document.createElement('div');
    overlay.className = 'vgrid';

    const igSectorMap = {};
    imgSlides.forEach(s => { if (s.sector) igSectorMap[s.sector] = s.sector_en || s.sector; });
    const igSectors = [...new Set(imgSlides.map(s => s.sector).filter(Boolean))].sort();
    const sectorsBar = igSectors.length
      ? '<div class="vgrid__sectors">' +
          `<button class="vgrid__spill is-active" data-vsector="all">${isAr ? 'الكل' : 'All'}</button>` +
          igSectors.map(sec => `<button class="vgrid__spill" data-vsector="${sec}">${isAr ? sec : (igSectorMap[sec] || sec)}</button>`).join('') +
        '</div>'
      : '';

    overlay.innerHTML =
      '<div class="vgrid__header">' +
        `<h3 class="vgrid__title">${isAr ? 'تصاميمنا' : 'Our Designs'}</h3>` +
        '<div class="vgrid__search-wrap">' +
          '<svg class="vgrid__search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">' +
            '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>' +
          '</svg>' +
          `<input type="search" class="vgrid__search" placeholder="${isAr ? 'ابحث عن تصميم...' : 'Search designs...'}">` +
        '</div>' +
        '<button class="vgrid__close" aria-label="Close">&#x2715;</button>' +
      '</div>' +
      sectorsBar +
      '<div class="vgrid__body">' +
        '<div class="vgrid__grid">' +
          imgSlides.map((s, i) =>
            `<button class="vgrid__card" data-idx="${i}" data-title="${(s.lightboxTitle || '').toLowerCase()}" data-sector="${s.sector || ''}" type="button">` +
              `<div class="vgrid__thumb-wrap">` +
                `<img src="${s.lightboxSrc}" alt="${s.lightboxTitle || ''}" class="vgrid__thumb" loading="lazy">` +
                `<div class="vgrid__play">` +
                  `<div class="vgrid__play-icon">` +
                    `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>` +
                  `</div>` +
                `</div>` +
              `</div>` +
              (s.lightboxTitle ? `<p class="vgrid__label">${s.lightboxTitle}</p>` : '') +
            `</button>`
          ).join('') +
        '</div>' +
        '<p class="vgrid__empty" hidden>لا توجد نتائج</p>' +
      '</div>';

    document.body.appendChild(overlay);
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => overlay.classList.add('is-open'));

    const searchInput = overlay.querySelector('.vgrid__search');
    const cards       = [...overlay.querySelectorAll('.vgrid__card')];
    const emptyMsg    = overlay.querySelector('.vgrid__empty');
    const spills      = [...overlay.querySelectorAll('.vgrid__spill')];
    let activeSector  = 'all';

    const filterCards = (query, sector) => {
      const q = (query || '').toLowerCase().trim();
      if (sector !== undefined) activeSector = sector;
      let visible = 0;
      cards.forEach(card => {
        const match = (!q || card.dataset.title.includes(q)) &&
                      (activeSector === 'all' || card.dataset.sector === activeSector);
        card.style.display = match ? '' : 'none';
        if (match) visible++;
      });
      emptyMsg.hidden = visible > 0;
    };

    spills.forEach(pill => {
      pill.addEventListener('click', () => {
        spills.forEach(p => p.classList.remove('is-active'));
        pill.classList.add('is-active');
        filterCards(searchInput.value, pill.dataset.vsector);
      });
    });

    searchInput.addEventListener('input', () => filterCards(searchInput.value));
    if (initialSearch) { searchInput.value = initialSearch; filterCards(initialSearch); }

    const closeGrid = () => {
      overlay.classList.remove('is-open');
      setTimeout(() => { overlay.remove(); document.body.style.overflow = ''; }, 260);
    };

    overlay.querySelector('.vgrid__close').addEventListener('click', closeGrid);
    document.addEventListener('keydown', function escGrid(e) {
      if (e.key === 'Escape') { closeGrid(); document.removeEventListener('keydown', escGrid); }
    });

    overlay.querySelectorAll('.vgrid__card').forEach(card => {
      card.addEventListener('click', () => {
        const startIdx = parseInt(card.dataset.idx);
        closeGrid();
        setTimeout(() => lbOpen(imgSlides.map(slideToFakePhone), startIdx), 270);
      });
    });
  };

  /* ---- Website grid overlay ---- */
  const openWebsiteGrid = (panel) => {
    const webSlides = (panel._slides || []).filter(s => s.lightboxSrc && s.lightboxType === 'website');
    if (webSlides.length === 0) return;

    const overlay = document.createElement('div');
    overlay.className = 'vgrid';

    const wgSectorMap = {};
    webSlides.forEach(s => { if (s.sector) wgSectorMap[s.sector] = s.sector_en || s.sector; });
    const wgSectors = [...new Set(webSlides.map(s => s.sector).filter(Boolean))].sort();
    const sectorsBar = wgSectors.length
      ? '<div class="vgrid__sectors">' +
          `<button class="vgrid__spill is-active" data-vsector="all">${isAr ? 'الكل' : 'All'}</button>` +
          wgSectors.map(sec => `<button class="vgrid__spill" data-vsector="${sec}">${isAr ? sec : (wgSectorMap[sec] || sec)}</button>`).join('') +
        '</div>'
      : '';

    overlay.innerHTML =
      '<div class="vgrid__header">' +
        `<h3 class="vgrid__title">${isAr ? 'مواقع' : 'Websites'}</h3>` +
        '<div class="vgrid__search-wrap">' +
          '<svg class="vgrid__search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">' +
            '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>' +
          '</svg>' +
          `<input type="search" class="vgrid__search" placeholder="${isAr ? 'ابحث عن موقع...' : 'Search websites...'}">` +
        '</div>' +
        '<button class="vgrid__close" aria-label="Close">&#x2715;</button>' +
      '</div>' +
      sectorsBar +
      '<div class="vgrid__body">' +
        '<div class="vgrid__grid">' +
          webSlides.map((s, i) => {
            const domain = s.domain || s.lightboxSrc.replace(/^https?:\/\//, '').split('/')[0];
            const thumb  = s.thumbnail
              ? `<img src="${s.thumbnail}" alt="${s.lightboxTitle || ''}" class="vgrid__thumb" loading="lazy">`
              : `<div class="vgrid__thumb vgrid__thumb--site">` +
                  `<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" opacity=".5"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/></svg>` +
                  `<span class="vgrid__site-domain">${domain}</span>` +
                `</div>`;
            return `<a class="vgrid__card" data-idx="${i}" data-title="${(s.lightboxTitle || domain).toLowerCase()}" data-sector="${s.sector || ''}" href="${s.lightboxSrc}" target="_blank" rel="noopener">` +
              `<div class="vgrid__thumb-wrap">${thumb}` +
                `<div class="vgrid__play">` +
                  `<div class="vgrid__play-icon">` +
                    `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>` +
                  `</div>` +
                `</div>` +
              `</div>` +
              (s.lightboxTitle ? `<p class="vgrid__label">${s.lightboxTitle}</p>` : `<p class="vgrid__label">${domain}</p>`) +
            `</a>`;
          }).join('') +
        '</div>' +
        '<p class="vgrid__empty" hidden>لا توجد نتائج</p>' +
      '</div>';

    document.body.appendChild(overlay);
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => overlay.classList.add('is-open'));

    const searchInput = overlay.querySelector('.vgrid__search');
    const cards       = [...overlay.querySelectorAll('.vgrid__card')];
    const emptyMsg    = overlay.querySelector('.vgrid__empty');
    const spills      = [...overlay.querySelectorAll('.vgrid__spill')];
    let activeSector  = 'all';

    const filterCards = (query, sector) => {
      const q = (query || '').toLowerCase().trim();
      if (sector !== undefined) activeSector = sector;
      let visible = 0;
      cards.forEach(card => {
        const match = (!q || card.dataset.title.includes(q)) &&
                      (activeSector === 'all' || card.dataset.sector === activeSector);
        card.style.display = match ? '' : 'none';
        if (match) visible++;
      });
      emptyMsg.hidden = visible > 0;
    };

    spills.forEach(pill => {
      pill.addEventListener('click', () => {
        spills.forEach(p => p.classList.remove('is-active'));
        pill.classList.add('is-active');
        filterCards(searchInput.value, pill.dataset.vsector);
      });
    });

    searchInput.addEventListener('input', () => filterCards(searchInput.value));

    const closeGrid = () => {
      overlay.classList.remove('is-open');
      setTimeout(() => { overlay.remove(); document.body.style.overflow = ''; }, 260);
    };

    overlay.querySelector('.vgrid__close').addEventListener('click', closeGrid);
    document.addEventListener('keydown', function escGrid(e) {
      if (e.key === 'Escape') { closeGrid(); document.removeEventListener('keydown', escGrid); }
    });

    // links open in new tab natively — just close grid on click
    cards.forEach(card => card.addEventListener('click', () => setTimeout(closeGrid, 80)));
  };

  /* ---- Mixed media grid overlay (Events / Exhibitions / Production) ---- */
  const openMixedGrid = (mgridEl) => {
    const allSlides = JSON.parse(mgridEl.dataset.allMixedSlides || '[]');
    if (allSlides.length === 0) return;

    const overlay = document.createElement('div');
    overlay.className = 'vgrid';

    const mgSectorMap = {};
    allSlides.forEach(s => { if (s.sector) mgSectorMap[s.sector] = s.sector_en || s.sector; });
    const mgSectors = [...new Set(allSlides.map(s => s.sector).filter(Boolean))].sort();
    const sectorsBar = mgSectors.length
      ? '<div class="vgrid__sectors">' +
          `<button class="vgrid__spill is-active" data-vsector="all">${isAr ? 'الكل' : 'All'}</button>` +
          mgSectors.map(sec => `<button class="vgrid__spill" data-vsector="${sec}">${isAr ? sec : (mgSectorMap[sec] || sec)}</button>`).join('') +
        '</div>'
      : '';

    overlay.innerHTML =
      '<div class="vgrid__header">' +
        `<h3 class="vgrid__title">${isAr ? 'كل المحتوى' : 'All Media'}</h3>` +
        '<div class="vgrid__search-wrap">' +
          '<svg class="vgrid__search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">' +
            '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>' +
          '</svg>' +
          `<input type="search" class="vgrid__search" placeholder="${isAr ? 'ابحث...' : 'Search...'}">` +
        '</div>' +
        '<button class="vgrid__close" aria-label="Close">&#x2715;</button>' +
      '</div>' +
      sectorsBar +
      '<div class="vgrid__body">' +
        '<div class="vgrid__grid">' +
          allSlides.map((s, i) => {
            const isVid = s.mediaKind === 'video' || s.lightboxType === 'youtube';
            const thumb = s.thumbnail || s.lightboxPoster || '';
            return `<button class="vgrid__card" data-idx="${i}" data-title="${(s.lightboxTitle || '').toLowerCase()}" data-sector="${s.sector || ''}" type="button">` +
              `<div class="vgrid__thumb-wrap">` +
                (thumb ? `<img src="${thumb}" alt="${s.lightboxTitle || ''}" class="vgrid__thumb" loading="lazy">` : '') +
                `<div class="vgrid__play">` +
                  `<div class="vgrid__play-icon">` +
                    (isVid
                      ? `<svg viewBox="0 0 24 24" fill="currentColor" width="22" height="22"><polygon points="5 3 19 12 5 21 5 3"/></svg>`
                      : `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="20" height="20"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>`
                    ) +
                  `</div>` +
                `</div>` +
              `</div>` +
              (s.lightboxTitle ? `<p class="vgrid__label">${s.lightboxTitle}</p>` : '') +
            `</button>`;
          }).join('') +
        '</div>' +
        `<p class="vgrid__empty" hidden>${isAr ? 'لا توجد نتائج' : 'No results'}</p>` +
      '</div>';

    document.body.appendChild(overlay);
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => overlay.classList.add('is-open'));

    const searchInput = overlay.querySelector('.vgrid__search');
    const cards       = [...overlay.querySelectorAll('.vgrid__card')];
    const emptyMsg    = overlay.querySelector('.vgrid__empty');
    const spills      = [...overlay.querySelectorAll('.vgrid__spill')];
    let activeSector  = 'all';

    const filterCards = (query, sector) => {
      const q = (query || '').toLowerCase().trim();
      if (sector !== undefined) activeSector = sector;
      let visible = 0;
      cards.forEach(card => {
        const match = (!q || card.dataset.title.includes(q)) &&
                      (activeSector === 'all' || card.dataset.sector === activeSector);
        card.style.display = match ? '' : 'none';
        if (match) visible++;
      });
      emptyMsg.hidden = visible > 0;
    };

    spills.forEach(pill => {
      pill.addEventListener('click', () => {
        spills.forEach(p => p.classList.remove('is-active'));
        pill.classList.add('is-active');
        filterCards(searchInput.value, pill.dataset.vsector);
      });
    });

    searchInput.addEventListener('input', () => filterCards(searchInput.value));

    const closeGrid = () => {
      overlay.classList.remove('is-open');
      setTimeout(() => { overlay.remove(); document.body.style.overflow = ''; }, 260);
    };

    overlay.querySelector('.vgrid__close').addEventListener('click', closeGrid);
    document.addEventListener('keydown', function escGrid(e) {
      if (e.key === 'Escape') { closeGrid(); document.removeEventListener('keydown', escGrid); }
    });

    cards.forEach(card => {
      card.addEventListener('click', () => {
        const startIdx = parseInt(card.dataset.idx);
        closeGrid();
        setTimeout(() => lbOpen(allSlides.map(slideToFakePhone), startIdx), 270);
      });
    });
  };

  /* ---- Lightbox with prev/next navigation ---- */
  (() => {
    const overlay = document.createElement('div');
    overlay.className = 'lightbox';
    overlay.innerHTML =
      '<button class="lightbox__close"  aria-label="Close">&#x2715;</button>' +
      `<button class="share-btn lightbox__share" type="button">${shareLabel()}</button>` +
      '<button class="lightbox__prev"   aria-label="Previous">&#x2039;</button>' +
      '<div class="lightbox__body"></div>' +
      '<button class="lightbox__next"   aria-label="Next">&#x203A;</button>' +
      '<span  class="lightbox__counter"></span>';

    const lbBody    = overlay.querySelector('.lightbox__body');
    const lbClose   = overlay.querySelector('.lightbox__close');
    const lbPrev    = overlay.querySelector('.lightbox__prev');
    const lbNext    = overlay.querySelector('.lightbox__next');
    const lbCounter = overlay.querySelector('.lightbox__counter');
    const lbShare   = overlay.querySelector('.lightbox__share');

    let items = [];
    let idx   = 0;

    const ytId = url => {
      const m = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([^&\s?#]+)/);
      return m ? m[1] : null;
    };

    const buildEl = phone => {
      let el;
      if (phone.dataset.lightboxType === 'youtube') {
        const id = ytId(phone.dataset.lightboxSrc);
        el = document.createElement('iframe');
        el.src = `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&rel=0&modestbranding=1&showinfo=0&iv_load_policy=3&color=white`;
        el.allow = 'autoplay; fullscreen; encrypted-media; picture-in-picture';
        el.allowFullscreen = true;
        el.className = 'lightbox__media lightbox__frame';
      } else if (phone.dataset.lightboxType === 'video') {
        el = document.createElement('video');
        el.src = phone.dataset.lightboxSrc;
        if (phone.dataset.lightboxPoster) el.poster = phone.dataset.lightboxPoster;
        el.controls = true; el.autoplay = true; el.playsInline = true;
        el.className = 'lightbox__media';
      } else if (phone.dataset.lightboxType === 'website') {
        el = document.createElement('iframe');
        el.src = phone.dataset.lightboxSrc;
        el.className = 'lightbox__media lightbox__frame';
      } else {
        el = document.createElement('img');
        el.src = phone.dataset.lightboxSrc;
        el.alt = phone.dataset.lightboxTitle || '';
        el.className = 'lightbox__media';
      }
      return el;
    };

    const show = i => {
      idx = (i + items.length) % items.length;
      lbBody.innerHTML = '';
      lbBody.appendChild(buildEl(items[idx]));
      const multi = items.length > 1;
      lbPrev.style.display    = multi ? '' : 'none';
      lbNext.style.display    = multi ? '' : 'none';
      lbCounter.textContent   = multi ? (idx + 1) + ' / ' + items.length : '';
      lbShare.style.display   = items[idx].dataset.mediaId ? '' : 'none';
    };

    const open = (allItems, startIdx) => {
      items = allItems;
      document.body.appendChild(overlay);
      document.body.style.overflow = 'hidden';
      show(startIdx);
      requestAnimationFrame(() => overlay.classList.add('is-open'));
    };

    const close = () => {
      overlay.classList.remove('is-open');
      setTimeout(() => { overlay.remove(); document.body.style.overflow = ''; }, 260);
    };

    overlay.addEventListener('click', e => { if (e.target === overlay) close(); });
    lbClose.addEventListener('click', close);
    lbShare.addEventListener('click', e => {
      e.stopPropagation();
      const id = items[idx]?.dataset.mediaId;
      if (id) copyLink(shareUrl({ item: id }), lbShare);
    });
    lbPrev.addEventListener('click', e => { e.stopPropagation(); show(idx - 1); });
    lbNext.addEventListener('click', e => { e.stopPropagation(); show(idx + 1); });

    document.addEventListener('keydown', e => {
      if (!document.body.contains(overlay)) return;
      if (e.key === 'Escape')     close();
      if (e.key === 'ArrowLeft')  show(idx - 1);
      if (e.key === 'ArrowRight') show(idx + 1);
    });

    document.addEventListener('click', e => {
      // proj-card OR project phone → open vgrid with project slides
      const projCard = e.target.closest('.proj-card, .phone[data-proj-slides]');
      if (projCard) {
        const slides = JSON.parse(projCard.dataset.projSlides || '[]');
        const title  = projCard.dataset.projName || '';
        if (!slides.length) return;

        // Website / app cards → always open URL in new tab
        if (projCard.classList.contains('web-card') || projCard.classList.contains('app-card')) {
          const url = slides[0]?.lightboxSrc || '';
          if (url) window.open(url, '_blank', 'noopener');
          return;
        }

        // Single item — open directly (no vgrid popup)
        if (slides.length === 1) {
          if (/\.pdf$/i.test(slides[0].lightboxSrc || '')) {
            window.open(slides[0].lightboxSrc, '_blank');
          } else {
            lbOpen([slideToFakePhone(slides[0])], 0);
          }
          return;
        }

        const overlay = document.createElement('div');
        overlay.className = 'vgrid';
        overlay.innerHTML =
          '<div class="vgrid__header">' +
            `<h3 class="vgrid__title">${title}</h3>` +
            '<div class="vgrid__search-wrap">' +
              '<svg class="vgrid__search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">' +
                '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>' +
              '</svg>' +
              `<input type="search" class="vgrid__search" placeholder="${isAr ? 'ابحث...' : 'Search...'}">` +
            '</div>' +
            (slides[0]?.id ? `<button class="share-btn vgrid__share" type="button">${shareLabel()}</button>` : '') +
            '<button class="vgrid__close" aria-label="Close">&#x2715;</button>' +
          '</div>' +
          '<div class="vgrid__body">' +
            '<div class="vgrid__grid">' +
              slides.map((s, i) => {
                const isVid = s.mediaKind === 'video' || s.lightboxType === 'youtube';
                const thumb = s.thumbnail || s.lightboxPoster || '';
                return `<button class="vgrid__card" data-idx="${i}" data-title="${(s.lightboxTitle || '').toLowerCase()}" data-sector="" type="button">` +
                  `<div class="vgrid__thumb-wrap">` +
                    (thumb ? `<img src="${thumb}" alt="${s.lightboxTitle || ''}" class="vgrid__thumb" loading="lazy">` : '') +
                    `<div class="vgrid__play"><div class="vgrid__play-icon">` +
                      (isVid
                        ? `<svg viewBox="0 0 24 24" fill="currentColor" width="22" height="22"><polygon points="5 3 19 12 5 21 5 3"/></svg>`
                        : `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="20" height="20"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>`
                      ) +
                    `</div></div>` +
                  `</div>` +
                  (s.lightboxTitle ? `<p class="vgrid__label">${s.lightboxTitle}</p>` : '') +
                `</button>`;
              }).join('') +
            '</div>' +
            `<p class="vgrid__empty" hidden>${isAr ? 'لا توجد نتائج' : 'No results'}</p>` +
          '</div>';

        document.body.appendChild(overlay);
        document.body.style.overflow = 'hidden';
        requestAnimationFrame(() => overlay.classList.add('is-open'));

        const searchInput = overlay.querySelector('.vgrid__search');
        const cards       = [...overlay.querySelectorAll('.vgrid__card')];
        const emptyMsg    = overlay.querySelector('.vgrid__empty');

        // Copy a link that opens this project folder (any of its items opens the whole folder)
        const shareBtn = overlay.querySelector('.vgrid__share');
        shareBtn?.addEventListener('click', () => copyLink(shareUrl({ item: slides[0].id }), shareBtn));

        const filterCards = q => {
          const query = (q || '').toLowerCase().trim();
          let visible = 0;
          cards.forEach(c => {
            const show = !query || c.dataset.title.includes(query);
            c.style.display = show ? '' : 'none';
            if (show) visible++;
          });
          emptyMsg.hidden = visible > 0;
        };

        searchInput.addEventListener('input', () => filterCards(searchInput.value));

        const closeGrid = () => {
          overlay.classList.remove('is-open');
          setTimeout(() => { overlay.remove(); document.body.style.overflow = ''; }, 260);
        };

        overlay.querySelector('.vgrid__close').addEventListener('click', closeGrid);
        document.addEventListener('keydown', function escGrid(e) {
          if (e.key === 'Escape') { closeGrid(); document.removeEventListener('keydown', escGrid); }
        });

        cards.forEach(card => {
          card.addEventListener('click', () => {
            const startIdx = parseInt(card.dataset.idx);
            const slide    = slides[startIdx];
            if (slide && /\.pdf$/i.test(slide.lightboxSrc || '')) {
              window.open(slide.lightboxSrc, '_blank');
              return;
            }
            closeGrid();
            setTimeout(() => lbOpen(slides.map(slideToFakePhone), startIdx), 270);
          });
        });

        return;
      }

      // mgrid "View All" button
      const viewAllBtn = e.target.closest('.mgrid__view-all');
      if (viewAllBtn) {
        const mgrid = viewAllBtn.closest('.mgrid');
        if (mgrid) openMixedGrid(mgrid);
        return;
      }

      // mgrid card → open lightbox at index
      const mgCard = e.target.closest('.mgrid__card');
      if (mgCard) {
        const mgrid = mgCard.closest('.mgrid');
        if (!mgrid) return;
        const allSlides = JSON.parse(mgrid.dataset.allMixedSlides || '[]');
        const startIdx  = parseInt(mgCard.dataset.mixedIdx || 0);
        if (allSlides.length) lbOpen(allSlides.map(slideToFakePhone), startIdx);
        return;
      }

      const target = e.target.closest('.phone[data-lightbox-src], .pdf-card[data-lightbox-src]');
      if (!target) return;

      // Video phones → open video grid
      if (target.classList.contains('phone') &&
          (target.dataset.lightboxType === 'youtube' || target.dataset.lightboxType === 'video')) {
        const vPanel = target.closest('[data-panel="v"]');
        if (vPanel) { openVideoGrid(vPanel); return; }
      }

      // Image phones → open image grid
      if (target.classList.contains('phone') && target.dataset.lightboxType === 'image') {
        const iPanel = target.closest('[data-panel="i"]');
        if (iPanel) { openImageGrid(iPanel); return; }
      }

      // Website phones → open website grid
      if (target.classList.contains('phone') && target.dataset.lightboxType === 'website') {
        const wPanel = target.closest('[data-panel="w"]');
        if (wPanel) { openWebsiteGrid(wPanel); return; }
      }

      const panel    = target.closest('[data-panel]');
      const allItems = panel
        ? [...panel.querySelectorAll('.phone[data-lightbox-src], .pdf-card[data-lightbox-src]')]
        : [target];
      const start = allItems.indexOf(target);

      open(allItems, start >= 0 ? start : 0);
    });

    lbOpen = open; // expose to openVideoGrid
  })();

  /* ---- Share links: ?item=<media id> opens that item's project ----
     The admin media list copies links like /ar?item=920. On load, find the card that holds
     the item, switch its agency to that tab, scroll there, mark the card and open the whole
     project (its folder of videos / images), as a click on the card does. */
  (() => {
    const itemId = parseInt(new URLSearchParams(window.location.search).get('item') || '', 10);
    if (!itemId || !lbOpen) return;

    const parse = json => { try { return JSON.parse(json || '[]'); } catch (e) { return []; } };

    // The item can sit in two tabs (e.g. Videos and Events): the first one on the page wins
    let card = null, slides = [], index = 0;
    for (const el of document.querySelectorAll('[data-proj-slides]')) {
      const s = parse(el.dataset.projSlides);
      const i = s.findIndex(x => x.id === itemId);
      if (i >= 0) { card = el; slides = s; index = i; break; }
    }
    if (!card) {
      const ad = document.querySelector(`.ad-card[data-media-id="${itemId}"]`);
      if (ad) {
        card = ad;
        slides = [{ lightboxType: 'image', lightboxSrc: ad.dataset.img, lightboxTitle: ad.querySelector('img')?.alt || '' }];
      }
    }
    if (!card) {
      for (const el of document.querySelectorAll('[data-all-mixed-slides]')) {
        const s = parse(el.dataset.allMixedSlides);
        const i = s.findIndex(x => x.id === itemId);
        if (i >= 0) { card = el; slides = s; index = i; break; }
      }
    }
    if (!card) return; // hidden or deleted: the page just opens normally

    // Switch the agency to the card's tab
    const panel = card.closest('[data-panel]');
    const section = card.closest('[data-agency-section]');
    if (panel && section) {
      section.querySelector(`.tabs__btn[data-tab="${panel.dataset.panel}"]`)?.click();
    }

    setTimeout(() => {
      // Scroll to the card, or to the agency's media if "Show more" keeps the card folded away
      const visible = card.offsetParent !== null;
      (visible ? card : (card.closest('.showcase__right') || section || card))
        .scrollIntoView({ behavior: 'smooth', block: 'center' });
      if (visible) {
        card.animate(
          [{ boxShadow: '0 0 0 0 rgba(255,122,0,.0)' }, { boxShadow: '0 0 0 6px rgba(255,122,0,.85)' }, { boxShadow: '0 0 0 0 rgba(255,122,0,.0)' }],
          { duration: 1400, iterations: 2, easing: 'ease-in-out' }
        );
      }

      // Websites, apps and PDFs open in a new tab, which browsers block without a click: only mark them
      const slide = slides[index] || {};
      const isOutside = card.classList.contains('web-card') || card.classList.contains('app-card')
        || /\.pdf$/i.test(slide.lightboxSrc || '');
      if (isOutside || !slide.lightboxSrc) return;

      setTimeout(() => {
        if (card.matches('.phone[data-proj-slides]')) {
          // Open the whole project, as a click on its card does: its folder of videos / images
          // (a project with one item opens that item straight away)
          card.click();
        } else {
          lbOpen(slides.map(slideToFakePhone), index);
        }
      }, 700);
    }, 350);
  })();

  /* ---- Sector filter ---- */
  let suppressHistory = false;
  const sectorBtns = [...document.querySelectorAll('.sector-pill')];
  if (sectorBtns.length) {
    // "Copy link" for the chosen sector: opens the site filtered to it (e.g. kitchens only)
    const sectorShare = document.createElement('button');
    sectorShare.type = 'button';
    sectorShare.className = 'share-btn sector-share';
    sectorShare.innerHTML = shareLabel();
    sectorShare.hidden = true;
    document.querySelector('.sector-filter__pills')?.after(sectorShare);
    sectorShare.addEventListener('click', () => {
      const active = document.querySelector('.sector-pill.is-active')?.dataset.sector;
      if (active && active !== 'all') copyLink(shareUrl({ sector: active }), sectorShare);
    });
    sectorBtns.forEach(btn => btn.addEventListener('click', () => {
      sectorBtns.forEach(b => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      const sector = btn.dataset.sector;
      sectorShare.hidden = sector === 'all';

      // Sync URL
      if (!suppressHistory) {
        const url = new URL(window.location);
        if (sector === 'all') url.searchParams.delete('sector');
        else url.searchParams.set('sector', sector);
        history.pushState({ sector }, '', url);
      }

      document.querySelectorAll('[data-panel]').forEach(panel => {
        panel.dispatchEvent(new CustomEvent('sector:filter', { detail: { sector } }));
      });

      document.querySelectorAll('[data-agency-section]').forEach(section => {
        if (sector === 'all') {
          section.classList.remove('showcase--hidden');
        } else {
          const sectors = (section.dataset.agencySectors || '').split(',').filter(Boolean);
          section.classList.toggle('showcase--hidden', !sectors.includes(sector));
        }
      });

      if (sector !== 'all') {
        const first = document.querySelector('[data-agency-section]:not(.showcase--hidden)');
        if (first) setTimeout(() => first.scrollIntoView({ behavior: 'smooth', block: 'start' }), 60);
      }
    }));

    // Apply sector from URL on page load
    const urlSector = new URLSearchParams(window.location.search).get('sector');
    if (urlSector) {
      const btn = document.querySelector(`.sector-pill[data-sector="${CSS.escape(urlSector)}"]`);
      if (btn) { suppressHistory = true; btn.click(); suppressHistory = false; }
    }

    // Handle browser back/forward
    window.addEventListener('popstate', e => {
      const sector = (e.state && e.state.sector)
        || new URLSearchParams(window.location.search).get('sector')
        || 'all';
      const btn = document.querySelector(`.sector-pill[data-sector="${CSS.escape(sector)}"]`);
      if (btn) { suppressHistory = true; btn.click(); suppressHistory = false; }
    });
  }

  // Sector bar text search
  const sectorSearchEl = document.getElementById('sector-search');
  if (sectorSearchEl) {
    const dispatchSearch = q => {
      document.querySelectorAll('[data-panel]').forEach(p =>
        p.dispatchEvent(new CustomEvent('search:filter', { detail: { query: q } }))
      );
      document.querySelectorAll('.pdf-shelf').forEach(s =>
        s.dispatchEvent(new CustomEvent('search:filter', { detail: { query: q } }))
      );
    };
    let sbarTimer = null;
    sectorSearchEl.addEventListener('input', () => {
      const q = sectorSearchEl.value;
      dispatchSearch(q);
      clearTimeout(sbarTimer);
      sbarTimer = setTimeout(() => {
        const url = new URL(window.location);
        if (q.trim()) url.searchParams.set('q', q);
        else url.searchParams.delete('q');
        history.replaceState(history.state, '', url);
      }, 350);
    });
    const urlQ = new URLSearchParams(window.location.search).get('q');
    if (urlQ) { sectorSearchEl.value = urlQ; setTimeout(() => dispatchSearch(urlQ), 100); }
  }

  // Auto-open video grid if ?search= is present in URL
  const urlSearch = new URLSearchParams(window.location.search).get('search');
  if (urlSearch) {
    const vPanel = document.querySelector('[data-panel="v"]');
    if (vPanel) setTimeout(() => openVideoGrid(vPanel, urlSearch), 150);
  }

});
