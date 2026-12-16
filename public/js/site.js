(() => {
  const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

  // Searchable multi-select (area)
  $$('[data-multiselect]').forEach((root) => {
    const search = root.querySelector('[data-ms-search]');
    const chips = root.querySelector('[data-ms-chips]');
    const items = $$('.ms-item', root);

    const renderChips = () => {
      chips.replaceChildren(...items
        .map((i) => i.querySelector('input'))
        .filter((c) => c.checked)
        .map((c) => {
          const b = document.createElement('button');
          b.type = 'button';
          b.className = 'ms-chip';
          b.textContent = c.dataset.label + ' ✕';
          b.addEventListener('click', () => { c.checked = false; renderChips(); });
          return b;
        }));
    };

    search.addEventListener('input', () => {
      const q = search.value.trim().toLowerCase();
      items.forEach((i) => { i.hidden = q !== '' && !i.dataset.name.includes(q); });
    });
    root.addEventListener('change', renderChips);
    renderChips();
  });

  // Dialogs (bottom sheets)
  $$('[data-open-dialog]').forEach((b) =>
    b.addEventListener('click', () => document.getElementById(b.dataset.openDialog)?.showModal()));
  $$('[data-close-dialog]').forEach((b) =>
    b.addEventListener('click', () => b.closest('dialog')?.close()));
  $$('dialog').forEach((d) =>
    d.addEventListener('click', (e) => { if (e.target === d) d.close(); }));

  // Gallery tabs
  $$('[data-tab]').forEach((tab) => tab.addEventListener('click', () => {
    $$('[data-tab]').forEach((t) => t.classList.toggle('is-active', t === tab));
    $$('[data-panel]').forEach((p) => { p.hidden = p.dataset.panel !== tab.dataset.tab; });
  }));

  // Lightbox with swipe
  const lb = document.getElementById('lightbox');
  if (lb) {
    const img = lb.querySelector('[data-lb-img]');
    const count = lb.querySelector('[data-lb-count]');
    let urls = [], idx = 0, startX = null;

    const show = (i) => {
      idx = (i + urls.length) % urls.length;
      img.src = urls[idx];
      count.textContent = `${idx + 1} / ${urls.length}`;
    };
    const close = () => { lb.hidden = true; img.removeAttribute('src'); };

    $$('.ph').forEach((btn) => btn.addEventListener('click', () => {
      const panel = btn.closest('[data-panel]');
      urls = $$('.ph', panel).map((b) => b.dataset.full);
      show(urls.indexOf(btn.dataset.full));
      lb.hidden = false;
    }));
    lb.querySelector('[data-lb-close]').addEventListener('click', close);
    lb.querySelector('[data-lb-prev]').addEventListener('click', () => show(idx - 1));
    lb.querySelector('[data-lb-next]').addEventListener('click', () => show(idx + 1));
    lb.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', (e) => {
      if (startX === null) return;
      const dx = e.changedTouches[0].clientX - startX;
      if (Math.abs(dx) > 50) show(idx + (dx < 0 ? 1 : -1));
      startX = null;
    });
    document.addEventListener('keydown', (e) => {
      if (lb.hidden) return;
      if (e.key === 'Escape') close();
      if (e.key === 'ArrowLeft') show(idx - 1);
      if (e.key === 'ArrowRight') show(idx + 1);
    });
  }

  // Video: load the player only after a tap
  $$('[data-video]').forEach((box) => box.querySelector('button')?.addEventListener('click', () => {
    const f = document.createElement('iframe');
    f.src = box.dataset.embed;
    f.allow = 'autoplay; encrypted-media; picture-in-picture';
    f.allowFullscreen = true;
    box.replaceChildren(f);
  }));

  // Share
  $$('[data-share]').forEach((btn) => btn.addEventListener('click', async () => {
    if (navigator.share) {
      try {
        await navigator.share({ title: btn.dataset.shareTitle, text: btn.dataset.shareText, url: btn.dataset.shareUrl });
        return;
      } catch (e) { if (e.name === 'AbortError') return; }
    }
    document.getElementById('share-sheet')?.showModal();
  }));
  $$('[data-copy]').forEach((btn) => btn.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(btn.dataset.copy); btn.textContent = 'Link copied'; }
    catch { window.prompt('Copy this link', btn.dataset.copy); }
  }));

  // Load more
  document.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-load-more]');
    if (!btn) return;
    e.preventDefault();
    btn.setAttribute('aria-busy', 'true');
    try {
      const res = await fetch(btn.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
      document.querySelector('[data-cards]').append(...doc.querySelectorAll('[data-cards] > *'));
      const next = doc.querySelector('[data-load-more]');
      if (next) { btn.href = next.href; btn.removeAttribute('aria-busy'); } else { btn.remove(); }
    } catch { window.location.href = btn.href; }
  });
})();