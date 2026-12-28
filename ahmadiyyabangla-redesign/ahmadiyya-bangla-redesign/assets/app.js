(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const root = document.documentElement, en = root.lang === 'en', calm = matchMedia('(prefers-reduced-motion:reduce)');
  const store = { get: k => { try { return localStorage.getItem(k) } catch { return null } }, set: (k, v) => { try { localStorage.setItem(k, v) } catch {} } };
  const num = n => n.toLocaleString(en ? 'en' : 'bn-BD', { useGrouping: false });
  const T = en
    ? { undo: 'Undo', removed: 'Removed', filter: 'Filter this list', items: 'items', of: 'of', newest: 'Newest', oldest: 'Oldest', az: 'A to Z', za: 'Z to A', none: 'Nothing matches these words. Try a shorter word or a different spelling.', fail: 'Suggestions could not load. Check your connection, or press Enter to search instead.', again: 'Try again', nocopy: 'The link could not be copied. Copy it from the address bar instead.', move: 'Reorder', del: 'Remove', pdf: 'The document could not be shown here. Use the download button instead.' }
    : { undo: 'ফিরিয়ে আনুন', removed: 'সরানো হয়েছে', filter: 'এই তালিকায় খুঁজুন', items: 'টি', of: '/', newest: 'নতুন আগে', oldest: 'পুরোনো আগে', az: 'ক - খ', za: 'খ - ক', none: 'এই শব্দে কিছু পাওয়া যায়নি। ছোট শব্দ বা অন্য বানানে চেষ্টা করুন।', fail: 'পরামর্শ আনা যায়নি। ইন্টারনেট সংযোগ দেখুন, অথবা এন্টার চেপে অনুসন্ধান করুন।', again: 'আবার চেষ্টা করুন', nocopy: 'লিংক কপি করা যায়নি। ঠিকানা-বার থেকে কপি করুন।', move: 'ক্রম বদলান', del: 'সরান' };
  const icon = (n, from) => { const s = $(from); return s ? s.outerHTML : '' };

  /* theme: the knob squashes as it lands */
  const sw = $('.switch');
  const theme = t => { root.dataset.theme = t; sw.setAttribute('aria-checked', t === 'dark') };
  theme(root.dataset.theme || 'light');
  sw.onclick = () => {
    const t = root.dataset.theme === 'dark' ? 'light' : 'dark';
    theme(t); store.set('abr-theme', t);
    sw.classList.remove('squash'); void sw.offsetWidth; sw.classList.add('squash');
  };
  matchMedia('(prefers-color-scheme:dark)').addEventListener('change', e => store.get('abr-theme') || theme(e.matches ? 'dark' : 'light'));

  /* pill guide: one highlight that slides between choices */
  const pill = box => {
    const p = document.createElement(box.tagName === 'UL' ? 'li' : 'span'); p.className = 'pill'; p.setAttribute('aria-hidden', 'true'); box.append(p);
    const items = () => $$('a,button', box).filter(e => !e.closest('.pop'));
    const cur = () => items().find(e => e.matches('[aria-current],[aria-pressed=true],.active'));
    const go = (el, jump) => {
      if (!el) { p.style.opacity = 0; items().forEach(i => i.classList.remove('on')); return }
      const a = box.getBoundingClientRect(), b = el.getBoundingClientRect();
      if (jump || p.style.opacity !== '1') { p.style.transition = 'opacity .2s'; void p.offsetWidth }
      p.style.width = b.width + 'px'; p.style.height = b.height + 'px'; p.style.opacity = 1;
      p.style.transform = `translate(${b.left - a.left - box.clientLeft}px,${b.top - a.top - box.clientTop}px)`;
      items().forEach(i => i.classList.toggle('on', i === el));
      void p.offsetWidth; p.style.transition = '';
    };
    box.addEventListener('pointerover', e => { const t = e.target.closest('a,button'); if (e.pointerType === 'mouse' && items().includes(t)) go(t) });
    box.addEventListener('pointerleave', () => go(cur()));
    box.addEventListener('focusin', e => items().includes(e.target) && e.target.matches(':focus-visible') && go(e.target));
    box.addEventListener('focusout', () => go(cur()));
    box.addEventListener('click', () => setTimeout(() => go(cur())));
    new ResizeObserver(() => go(cur(), true)).observe(box);
    return () => go(cur());
  };
  $$('[data-pill],.nav').forEach(b => { b.dataset.pill = ''; pill(b) });

  /* menus open from the control that was pressed, and can be reversed mid-way */
  let open = null;
  const shut = focus => { if (!open) return; const { b, m } = open; m.classList.remove('open'); b.setAttribute('aria-expanded', 'false'); open = null; focus && b.focus() };
  const show = (b, m) => {
    shut(); const r = b.getBoundingClientRect();
    if (m.parentElement !== document.body && m.id === 'lib-menu') { m.style.top = b.offsetHeight + 8 + 'px'; m.style.right = '0'; m.parentElement.style.position = 'relative' }
    else {
      document.body.append(m);
      const w = m.offsetWidth, left = Math.max(12, Math.min(r.left, innerWidth - w - 12)), sticky = b.closest('.top');
      m.style.position = sticky ? 'fixed' : 'absolute'; m.style.left = left + 'px'; m.style.top = r.bottom + 10 + (sticky ? 0 : scrollY) + 'px';
    }
    const q = m.getBoundingClientRect(), l = m.offsetWidth === q.width ? q.left : q.left - (m.offsetWidth - q.width) / 2;
    m.style.setProperty('--ox', r.left + r.width / 2 - l + 'px'); m.style.setProperty('--oy', '-10px');
    m.classList.add('open'); b.setAttribute('aria-expanded', 'true'); open = { b, m };
  };
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-menu]');
    if (b) { const m = document.getElementById(b.dataset.menu); open && open.b === b ? shut() : show(b, m); return }
    if (open && !open.m.contains(e.target) && !e.target.closest('.toast') && e.target.isConnected) shut();
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') { shut(true); burger.getAttribute('aria-expanded') === 'true' && (burger.click(), burger.focus()) }
    if (open && (e.key === 'ArrowDown' || e.key === 'ArrowUp') && !e.target.closest('.saved')) {
      const l = $$('a,button', open.m), i = l.indexOf(document.activeElement); if (!l.length) return;
      e.preventDefault(); l[(i + (e.key === 'ArrowDown' ? 1 : -1) + l.length) % l.length].focus();
    }
  });
  const burger = $('.burger'), nav = $('#nav');
  burger.onclick = e => {
    const on = nav.classList.toggle('open'); burger.setAttribute('aria-expanded', on);
    if (on && !e.detail) $('a', nav).focus(); // opened from the keyboard: the menu comes before this button in the page
  };
  document.addEventListener('click', e => nav.classList.contains('open') && !e.target.closest('.top') && burger.click());

  /* working state: a button that leaves the page or fetches a file answers at once and ignores a second press */
  const busy = (b, ms) => { b.setAttribute('aria-busy', 'true'); setTimeout(() => b.removeAttribute('aria-busy'), ms) };
  document.addEventListener('click', e => {
    const a = e.target.closest('a.btn[href]');
    if (!a || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || a.dataset.bsToggle || !/^http/.test(a.href) || (a.hash && a.pathname === location.pathname)) return;
    busy(a, a.target === '_blank' || a.href.includes('download') ? 1200 : 8000);
  });
  addEventListener('pageshow', () => $$('[aria-busy]').forEach(b => b.removeAttribute('aria-busy')));

  const toast = (text, act, label) => {
    const t = $('.toast'); t.textContent = text; clearTimeout(toast.t);
    if (act) { const b = document.createElement('button'); b.type = 'button'; b.textContent = label; b.onclick = () => { act(); t.classList.remove('open') }; t.append(b) }
    t.classList.add('open'); toast.t = setTimeout(() => t.classList.remove('open'), 6000);
  };

  /* items glide to a new place instead of jumping (sorting, reordering, undo) */
  const glide = (els, change) => {
    const was = new Map(els().map(e => [e, e.getBoundingClientRect()])); change();
    if (calm.matches) return;
    const seen = r => r && r.bottom > -200 && r.top < innerHeight + 200; // only what can be seen moves
    els().map(e => [e, was.get(e), e.getBoundingClientRect()]).filter(([, a, b]) => seen(a) || seen(b)).forEach(([e, a, b]) => {
      if (!a) return e.animate([{ opacity: 0, transform: 'scale(.92)' }, {}], { duration: 260, easing: 'ease-out' });
      const x = a.left - b.left, y = Math.max(-900, Math.min(900, a.top - b.top));
      if (x || y) e.animate([{ transform: `translate(${x}px,${y}px)` }, {}], { duration: 420, easing: 'cubic-bezier(.2,.8,.2,1)' });
    });
  };
  const count = (el, to, fmt) => {
    const from = +el.dataset.n || 0; el.dataset.n = to; cancelAnimationFrame(el.raf);
    if (calm.matches || from === to) { el.textContent = fmt(to); return }
    const t0 = performance.now(), f = t => { const k = Math.min(1, (t - t0) / 420), v = Math.round(from + (to - from) * (1 - (1 - k) ** 3)); el.textContent = fmt(v); if (k < 1) el.raf = requestAnimationFrame(f) };
    el.raf = requestAnimationFrame(f);
  };

  /* saved pages: kept in this browser only */
  const KEY = 'abr-saved', panel = $('#saved'), list = $('ol', panel), badge = $('.count');
  let saved = []; try { saved = JSON.parse(store.get(KEY)) || [] } catch {}
  const here = location.pathname.replace(/^\/en(?=\/)/, '') + (location.protocol === 'file:' ? '' : location.search);
  const saveBtn = $('[data-save]');
  const bm = $('[data-menu=saved] svg').outerHTML, svg = d => `<svg class="ic s" viewBox="0 0 24 24" aria-hidden="true">${d}</svg>`;
  const GRIP = svg('<path d="M9 5h.01M9 12h.01M9 19h.01M15 5h.01M15 12h.01M15 19h.01" stroke-width="3"/>'), X = svg('<path d="M18 6 6 18M6 6l12 12"/>');
  const draw = () => {
    store.set(KEY, JSON.stringify(saved));
    const old = new Map($$('li', list).map(l => [l.dataset.u, l]));
    list.replaceChildren(...saved.map(s => {
      if (old.has(s.u)) return old.get(s.u);
      const li = document.createElement('li'); li.dataset.u = s.u;
      li.innerHTML = `<button type="button" class="grab" aria-label="${T.move}">${GRIP}</button><a></a><button type="button" class="del" aria-label="${T.del}">${X}</button>`;
      const a = $('a', li); a.textContent = s.t; a.href = location.protocol === 'file:' ? s.u : (en ? '/en' : '') + s.u; return li;
    }));
    let e = $('.empty', panel); if (!saved.length && !e) { e = document.createElement('p'); e.className = 'empty'; e.textContent = panel.dataset.empty; panel.append(e) } else if (saved.length && e) e.remove();
    if (badge.dataset.n && +badge.dataset.n !== saved.length && !calm.matches) badge.animate([{ scale: 1 }, { scale: 1.3 }, { scale: 1 }], 220);
    badge.hidden = !saved.length; count(badge, saved.length, num);
    if (saveBtn) saveBtn.setAttribute('aria-pressed', saved.some(s => s.u === here));
  };
  const drop = u => {
    const i = saved.findIndex(s => s.u === u), it = saved[i], li = $$('li', list)[i]; if (i < 0) return;
    const done = () => glide(() => $$('li', list), () => { saved = saved.filter(s => s.u !== u); draw() });
    li && !calm.matches && li.offsetWidth ? li.animate([{}, { opacity: 0, transform: 'translateX(40px)' }], { duration: 180, easing: 'ease-in' }).onfinish = done : done();
    toast(T.removed, () => glide(() => $$('li', list), () => { saved.splice(Math.min(i, saved.length), 0, it); draw() }), T.undo);
  };
  draw();
  if (saveBtn) saveBtn.onclick = () => saved.some(s => s.u === here) ? drop(here) : (saved.unshift({ u: here, t: $('.page-head h1').textContent.trim() }), draw());
  list.addEventListener('click', e => { const d = e.target.closest('.del'); d && drop(d.closest('li').dataset.u) });
  const commit = () => { const o = $$('li', list).map(l => l.dataset.u); saved.sort((a, b) => o.indexOf(a.u) - o.indexOf(b.u)); draw() };
  list.addEventListener('keydown', e => {
    const g = e.target.closest('.grab'); if (!g || !/^Arrow(Up|Down)$/.test(e.key)) return; e.preventDefault();
    const li = g.closest('li'), to = e.key === 'ArrowUp' ? li.previousElementSibling : li.nextElementSibling; if (!to) return;
    glide(() => $$('li', list), () => e.key === 'ArrowUp' ? to.before(li) : to.after(li)); commit(); g.focus();
  });
  list.addEventListener('pointerdown', e => {
    const g = e.target.closest('.grab'); if (!g || e.button) return; e.preventDefault();
    const li = g.closest('li'); let y0 = e.clientY; g.setPointerCapture(e.pointerId); li.classList.add('drag');
    const move = ev => {
      const dy = ev.clientY - y0, up = li.previousElementSibling, dn = li.nextElementSibling;
      // The neighbour moves, never the held item: re-inserting it would drop the pointer.
      const swap = (o, put, s) => { const h = o.offsetHeight; put(); y0 += s * h; if (!calm.matches) o.animate([{ transform: `translateY(${s * li.offsetHeight}px)` }, {}], { duration: 220, easing: 'ease-out' }) };
      if (up && dy < -up.offsetHeight / 2) swap(up, () => li.after(up), -1); else if (dn && dy > dn.offsetHeight / 2) swap(dn, () => li.before(dn), 1);
      li.style.transform = `translateY(${ev.clientY - y0}px)`;
    };
    const end = () => { g.removeEventListener('pointermove', move); g.removeEventListener('pointerup', end); g.removeEventListener('pointercancel', end); const t = li.style.transform; li.style.transform = ''; li.classList.remove('drag'); if (!calm.matches && t) li.animate([{ transform: t }, {}], { duration: 200, easing: 'ease-out' }); commit() };
    g.addEventListener('pointermove', move); g.addEventListener('pointerup', end); g.addEventListener('pointercancel', end);
  });

  /* copy link */
  const copy = async text => {
    try { await navigator.clipboard.writeText(text); return true } catch { const i = document.createElement('textarea'); i.value = text; document.body.append(i); i.select(); const ok = document.execCommand('copy'); i.remove(); return ok }
  };
  $$('[data-copy]').forEach(b => b.onclick = async () => {
    if (!await copy(location.href)) return toast(T.nocopy);
    const l = $('.lb', b), was = l.dataset.was || (l.dataset.was = l.textContent);
    b.classList.add('done'); l.textContent = l.dataset.done; clearTimeout(b.t); b.t = setTimeout(() => { b.classList.remove('done'); l.textContent = was }, 2200);
  });
  // Press pages define their own urlCopy with a browser alert when the page is ready; ours has to come after it.
  document.addEventListener('DOMContentLoaded', () => { window.urlCopy = () => { const i = $('#myCurrentUrl'); i && copy(i.value).then(ok => toast(ok ? (en ? 'Copied' : 'কপি হয়েছে') : T.nocopy)) } });

  /* search grows from its icon; results replace the skeleton in place */
  const form = $('.find'), q = $('input', form), hits = $('.hits', form);
  $('button', form).onclick = e => { if (!q.value.trim()) { e.preventDefault(); form.classList.add('open'); q.focus() } };
  form.addEventListener('submit', () => busy($('.round', form), 8000));
  let timer, turn = 0, index;
  const results = l => {
    hits.replaceChildren(...(l.length ? l.map(h => { const a = document.createElement('a'); a.href = h.url; a.textContent = h.title; return a }) : [Object.assign(document.createElement('p'), { textContent: T.none })]));
    if (!calm.matches) hits.firstChild && [...hits.children].forEach(c => c.animate([{ opacity: 0, filter: 'blur(5px)' }, {}], 260));
  };
  const plain = s => new DOMParser().parseFromString(s, 'text/html').body.textContent;
  const base = $('script[src*="app.js"]').src.replace(/app\.js.*/, '');
  // shortcut: English titles come from a file made with the plugin, rebuild it (tests/search.php) after adding many pages.
  const find = async term => {
    index = index || await fetch(base + 'search-en.json').then(r => r.ok ? r.json() : Promise.reject());
    const fold = s => s.normalize('NFD').replace(/[\u0300-\u036f‘’'`-]/g, '').toLowerCase(), w = fold(term).split(/\s+/).filter(Boolean);
    return index.filter(i => w.every(x => fold(i[0]).includes(x))).map(i => ({ title: i[0], url: form.action.replace(/search\/$/, '') + i[1] }));
  };
  const look = async term => {
    const me = ++turn;
    hits.innerHTML = '<span class="sk-line" style="width:82%"></span><span class="sk-line" style="width:64%"></span><span class="sk-line" style="width:73%"></span>'; hits.classList.add('open');
    try {
      let l;
      if (en) l = (await find(term)).slice(0, 7);
      else {
        const api = form.action.replace(/search\/$/, 'wp-json/wp/v2/search');
        l = (await fetch(`${api}?per_page=7&_fields=title,url&search=${encodeURIComponent(term)}`).then(r => r.ok ? r.json() : Promise.reject())).map(i => ({ title: plain(i.title), url: i.url }));
      }
      if (me === turn) results(l);
    } catch {
      if (me !== turn) return;
      hits.innerHTML = `<p>${T.fail}<br><button type="button" class="btn">${T.again}</button></p>`;
      $('button', hits).onclick = () => { q.focus(); look(term) };
    }
  };
  q.addEventListener('input', () => { clearTimeout(timer); const v = q.value.trim(); if (v.length < 2) { turn++; hits.classList.remove('open'); return } timer = setTimeout(look, 260, v) });
  form.addEventListener('focusout', e => { if (!form.contains(e.relatedTarget)) { hits.classList.remove('open'); if (!q.value) form.classList.remove('open') } });
  form.addEventListener('keydown', e => {
    if (e.key === 'Escape') { q.value = ''; hits.classList.remove('open'); form.classList.remove('open'); $('button', form).focus() }
    const l = [q, ...$$('a', hits)], i = l.indexOf(document.activeElement);
    if (hits.classList.contains('open') && /^Arrow(Up|Down)$/.test(e.key) && i > -1) { e.preventDefault(); (l[i + (e.key === 'ArrowDown' ? 1 : -1)] || q).focus() }
  });
  // The full search page is Google over the Bangla text, so English gets its own matches above it.
  const gcse = en && $('.gcse-search'), asked = new URLSearchParams(location.search).get('q');
  if (gcse && asked) find(asked).then(l => {
    const box = document.createElement('ol'); box.className = 'found';
    if (l.length) box.append(...l.slice(0, 60).map(h => { const li = document.createElement('li'), a = document.createElement('a'); a.href = h.url; a.textContent = h.title; li.append(a); return li }));
    else box.append(Object.assign(document.createElement('li'), { textContent: T.none }));
    gcse.before(box);
  }).catch(() => {});
  q.addEventListener('focus', () => hits.childElementCount && q.value.trim().length > 1 && hits.classList.add('open'));

  /* video, documents, pictures: skeleton hands off to content */
  document.addEventListener('click', e => {
    const b = e.target.closest('.yt'); if (!b) return;
    const f = document.createElement('iframe'), opt = (b.dataset.q || '').replace(/^\?/, '');
    f.src = `https://www.youtube.com/embed/${b.dataset.yt}?autoplay=1${opt ? '&' + opt : ''}`; f.title = b.dataset.title; f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen'; f.allowFullscreen = true; f.referrerPolicy = 'strict-origin-when-cross-origin';
    const w = document.createElement('div'); w.className = 'frame'; w.append(Object.assign(document.createElement('span'), { className: 'sk' }), f);
    f.onload = () => w.classList.add('ready'); b.replaceWith(w); f.focus();
  });
  $$('.frame iframe').forEach(f => { const ok = () => f.parentNode.classList.add('ready'); f.addEventListener('load', ok); });
  $$('main img[loading=lazy]').forEach(i => {
    const bad = () => { i.classList.remove('wait'); if (/hqdefault|\/0\.jpg/.test(i.src)) i.style.visibility = 'hidden' };
    if (i.complete) { if (!i.naturalWidth && i.loading !== 'lazy') bad(); if (i.naturalWidth || i.loading !== 'lazy') return }
    i.classList.add('wait'); i.addEventListener('load', () => i.classList.remove('wait'), { once: true }); i.addEventListener('error', bad, { once: true });
  });

  /* announcements */
  const rail = $('.rail');
  if (rail) {
    const mark = () => { rail.classList.toggle('at-start', rail.scrollLeft < 8); rail.classList.toggle('at-end', rail.scrollLeft > rail.scrollWidth - rail.clientWidth - 8) };
    rail.addEventListener('scroll', mark, { passive: true }); new ResizeObserver(mark).observe(rail);
    $$('[data-go]').forEach(b => b.onclick = () => {
      const step = $('.slide', rail).offsetWidth + 18, d = +b.dataset.go, end = rail.scrollWidth - rail.clientWidth;
      const to = d > 0 && rail.scrollLeft > end - 8 ? 0 : d < 0 && rail.scrollLeft < 8 ? end : rail.scrollLeft + d * step;
      rail.scrollTo({ left: to, behavior: calm.matches ? 'auto' : 'smooth' });
    });
  }

  /* pointer-only touches: the main button leans in, the library panel lights up */
  if (matchMedia('(hover:hover)').matches && !calm.matches) {
    $$('.magnetic').forEach(b => document.addEventListener('pointermove', e => {
      const r = b.getBoundingClientRect(), x = e.clientX - r.left - r.width / 2, y = e.clientY - r.top - r.height / 2, near = Math.abs(x) < r.width / 2 + 46 && Math.abs(y) < r.height / 2 + 46;
      b.style.translate = near ? `${x * .16}px ${y * .22}px` : '';
    }, { passive: true }));
    $$('.spot').forEach(s => s.addEventListener('pointermove', e => { const r = s.getBoundingClientRect(); s.style.setProperty('--mx', e.clientX - r.left + 'px'); s.style.setProperty('--my', e.clientY - r.top + 'px') }, { passive: true }));
  }

  /* long lists: filter, count and sort */
  const box = $('.covers,.list,.tiles,.t-alltopics .tab-pane.active');
  const kids = box ? [...box.children].filter(c => c.matches('.card,p,[class*=col-]') && c.textContent.trim()) : [];
  if (kids.length >= 12) {
    const books = box.matches('.covers'), dated = box.matches('.list') || !!$('.badge', box), slot = $('.kit:empty'), kit = slot || document.createElement('div'); kit.className = 'kit';
    const opts = books ? [T.az, T.za] : dated ? [T.newest, T.oldest] : null;
    kit.innerHTML = `<input type="search" placeholder="${T.filter}" aria-label="${T.filter}"><span class="num" role="status"></span>` + (opts ? `<div class="seg" data-pill role="group">${opts.map((o, i) => `<button type="button" data-d="${i}">${o}</button>`).join('')}</div>` : '');
    const out = $('.num', kit), fmt = n => en ? `${num(n)} ${T.items}` : num(n) + T.items, all = () => $$(':scope > *', box);
    const key = e => e.textContent.trim().toLowerCase(); let word = '';
    if (!slot) (box.closest('.tab-content') ? box.closest('.card') : box).before(kit);
    const srt = $('.clearfix', box.parentElement); if (books && srt && srt.offsetParent && $('a[href*="view="]', srt)) srt.remove();
    let dir = books ? -1 : 0; const btns = $$('[data-d]', kit), name = new Intl.Collator(en ? 'en' : 'bn', { numeric: true });
    const set = i => { dir = i; btns.forEach(b => b.setAttribute('aria-pressed', +b.dataset.d === i)) };
    if (opts) { if (!books) set(0); pill($('.seg', kit)) }
    count(out, kids.length, fmt);
    btns.forEach(b => b.onclick = () => {
      const i = +b.dataset.d; if (i === dir) return; set(i);
      const l = books ? kids.map(k => [key(k), k]).sort((a, c) => name.compare(a[0], c[0]) * (i ? -1 : 1)).map(k => k[1]) : i ? [...kids].reverse() : kids;
      glide(all, () => box.append(...l));
    });
    $('input', kit).addEventListener('input', e => {
      word = e.target.value.trim().toLowerCase().normalize('NFC');
      let n = 0; glide(() => kids.filter(k => !k.hidden), () => { kids.forEach(k => { k.hidden = !!word && !key(k).normalize('NFC').includes(word); k.hidden || n++ }) });
      count(out, n, fmt); let m = $('.nohit', kit.parentElement); if (!n && !m) { m = Object.assign(document.createElement('p'), { className: 'nohit', textContent: T.none }); kit.after(m) } else if (n && m) m.remove();
    });
  } else $$('.kit:empty').forEach(k => k.hidden = true);

  /* tapped picture carries over to the page it opens */
  const lead = $('.is-single .yt img,.is-single .wp-post-image'); if (lead) lead.style.viewTransitionName = 'shot';
  document.addEventListener('click', e => {
    const a = e.target.closest('main a[href]'); if (!a || e.metaKey || e.ctrlKey) return;
    const i = $('img', a) || $('img', a.closest('.card,article,.row') || a);
    if (i) { $$('[style*=view-transition-name]').forEach(x => x.style.viewTransitionName = ''); i.style.viewTransitionName = 'shot' }
  });
  const top = $('.to-top'); addEventListener('scroll', () => top.classList.toggle('on', scrollY > 900), { passive: true });
  top.onclick = e => { e.preventDefault(); scrollTo({ top: 0, behavior: calm.matches ? 'auto' : 'smooth' }) };
  /* a link to a section inside a closed tab or accordion opens it */
  addEventListener('load', () => { const t = location.hash.length > 1 && document.getElementById(decodeURIComponent(location.hash.slice(1))); t && t.scrollIntoView() });
})();
