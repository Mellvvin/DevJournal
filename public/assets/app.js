/* DevJournal v2 — vanilla JS. Progressive enhancement: every page works without it. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var body = document.body;
  var CSRF = body.dataset.csrf || '';
  var BASE = (body.dataset.base || '').replace(/\/+$/, '');
  var LOGGED_IN = body.dataset.loggedIn === '1';
  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var api = function (p) { return BASE + '/' + p.replace(/^\//, ''); };

  /* ---------- Theme ---------- */
  var themeBtn = $('#theme-toggle');
  if (themeBtn) themeBtn.addEventListener('click', function () {
    var next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    body.classList.add('theme-fade');
    document.documentElement.dataset.theme = next;
    try { localStorage.setItem('theme', next); } catch (e) {}
    setTimeout(function () { body.classList.remove('theme-fade'); }, 600);
  });

  /* ---------- Scroll reveal (staggered via --i) ---------- */
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
    es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
  }, { threshold: .12, rootMargin: '0px 0px -40px 0px' }) : null;
  $$('[data-reveal]').forEach(function (el) { io ? io.observe(el) : el.classList.add('in'); });
  $$('.bar').forEach(function (el) { io && io.observe(el); });

  /* ---------- Count-up numbers ---------- */
  function countUp(el) {
    var to = parseInt(el.dataset.count, 10) || 0;
    if (reduce || to === 0) { el.textContent = to.toLocaleString(); return; }
    var t0 = performance.now(), dur = 1400;
    (function tick(t) {
      var p = Math.min(1, (t - t0) / dur), eased = 1 - Math.pow(1 - p, 4);
      el.textContent = Math.round(to * eased).toLocaleString();
      if (p < 1) requestAnimationFrame(tick);
    })(t0);
  }
  var cio = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
    es.forEach(function (en) { if (en.isIntersecting) { countUp(en.target); cio.unobserve(en.target); } });
  }, { threshold: .4 }) : null;
  $$('[data-count]').forEach(function (el) { cio ? cio.observe(el) : countUp(el); });

  /* ---------- Typed hero words ---------- */
  var typed = $('.typed');
  if (typed && typed.dataset.words && !reduce) {
    var words = [];
    try { words = JSON.parse(typed.dataset.words); } catch (e) {}
    if (words.length) {
      var wi = 0, ci = words[0].length, del = true;
      (function step() {
        var w = words[wi];
        if (del) { ci--; if (ci <= 0) { del = false; wi = (wi + 1) % words.length; } }
        else { ci++; if (ci >= words[wi].length) { del = true; typed.textContent = words[wi]; return setTimeout(step, 1900); } }
        typed.textContent = words[wi].slice(0, Math.max(ci, 0)) || '​';
        setTimeout(step, del ? 35 : 70);
      })();
    }
  }

  /* ---------- Header: shadow + hide on scroll down ---------- */
  var header = $('#site-header'), lastY = 0, progress = $('#read-progress'), toTop = $('#to-top'), postBody = $('#post-body');
  function onScroll() {
    var y = window.scrollY;
    if (header) {
      header.classList.toggle('scrolled', y > 8);
      header.classList.toggle('hide', y > lastY && y > 260);
    }
    lastY = y;
    if (toTop) toTop.classList.toggle('show', y > 600);
    if (progress) {
      var h, top;
      if (postBody) { var r = postBody.getBoundingClientRect(); top = r.top + y; h = r.height - window.innerHeight * .5; progress.style.transform = 'scaleX(' + Math.min(1, Math.max(0, (y - top + 120) / Math.max(h, 1))) + ')'; }
      else { h = document.documentElement.scrollHeight - window.innerHeight; progress.style.transform = 'scaleX(' + (h > 0 ? y / h : 0) + ')'; }
    }
  }
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
  if (toTop) toTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' }); });

  /* ---------- Spotlight + tilt ---------- */
  $$('.card-fx').forEach(function (el) {
    el.addEventListener('pointermove', function (e) {
      var r = el.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top;
      el.style.setProperty('--mx', x + 'px'); el.style.setProperty('--my', y + 'px');
      if (el.classList.contains('tilt') && !reduce) {
        el.style.transform = 'perspective(900px) rotateX(' + ((y / r.height - .5) * -6) + 'deg) rotateY(' + ((x / r.width - .5) * 8) + 'deg) translateY(-4px)';
      }
    });
    el.addEventListener('pointerleave', function () { if (el.classList.contains('tilt')) el.style.transform = ''; });
  });

  /* ---------- Button ripple ---------- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('.btn');
    if (!b || reduce) return;
    var r = b.getBoundingClientRect(), s = Math.max(r.width, r.height), sp = document.createElement('span');
    sp.className = 'ripple'; sp.style.cssText = 'width:' + s + 'px;height:' + s + 'px;left:' + (e.clientX - r.left - s / 2) + 'px;top:' + (e.clientY - r.top - s / 2) + 'px';
    b.appendChild(sp); setTimeout(function () { sp.remove(); }, 650);
  });

  /* ---------- Toasts ---------- */
  function dismiss(t) { t.classList.add('out'); setTimeout(function () { t.remove(); }, 350); }
  function bindToast(t) {
    var c = $('.toast-close', t); if (c) c.addEventListener('click', function () { dismiss(t); });
    setTimeout(function () { dismiss(t); }, 4500);
    if (t.hasAttribute('data-confetti')) setTimeout(confetti, 250);
  }
  $$('.toast').forEach(bindToast);
  function toast(msg, type) {
    var box = $('#toasts'); if (!box) return;
    var t = document.createElement('div'); t.className = 'toast toast-' + (type || 'success');
    var ic = document.createElement('span'); ic.className = 'toast-icon'; ic.textContent = type === 'error' ? '✕' : '✓';
    var tx = document.createElement('span'); tx.textContent = msg;
    t.appendChild(ic); t.appendChild(tx); box.appendChild(t); bindToast(t);
  }

  /* ---------- Confetti ---------- */
  function confetti() {
    var cv = $('#confetti'); if (!cv || reduce) return;
    var ctx = cv.getContext('2d'), W = cv.width = innerWidth, H = cv.height = innerHeight;
    var cols = ['#6366f1', '#8b5cf6', '#ec4899', '#f59e0b', '#14b8a6', '#3b82f6'], ps = [];
    for (var i = 0; i < 160; i++) ps.push({ x: W / 2, y: H * .35, vx: (Math.random() - .5) * 18, vy: Math.random() * -16 - 4, s: Math.random() * 8 + 4, r: Math.random() * 6, vr: (Math.random() - .5) * .4, c: cols[i % cols.length], l: 1 });
    (function frame() {
      ctx.clearRect(0, 0, W, H); var alive = false;
      ps.forEach(function (p) {
        p.vy += .45; p.vx *= .99; p.x += p.vx; p.y += p.vy; p.r += p.vr; p.l -= .006;
        if (p.l > 0 && p.y < H + 20) { alive = true; ctx.save(); ctx.globalAlpha = Math.max(p.l, 0); ctx.translate(p.x, p.y); ctx.rotate(p.r); ctx.fillStyle = p.c; ctx.fillRect(-p.s / 2, -p.s / 4, p.s, p.s / 2); ctx.restore(); }
      });
      alive ? requestAnimationFrame(frame) : ctx.clearRect(0, 0, W, H);
    })();
  }

  /* ---------- Like / bookmark (AJAX) ---------- */
  function post(url, data) {
    var fd = new FormData(); Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(url, { method: 'POST', body: fd, headers: { 'X-CSRF-Token': CSRF, 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { ok: false }; }).then(function (j) { j.status = r.status; return j; }); });
  }
  function burst(btn) {
    if (reduce) return;
    for (var i = 0; i < 10; i++) {
      var d = document.createElement('i'), a = (Math.PI * 2 * i) / 10, dist = 26 + Math.random() * 14;
      d.className = 'burst'; d.style.left = '50%'; d.style.top = '50%';
      d.style.background = ['#ff5fa2', '#f43f5e', '#f59e0b', '#8b5cf6'][i % 4];
      d.style.setProperty('--dx', Math.cos(a) * dist + 'px'); d.style.setProperty('--dy', Math.sin(a) * dist + 'px');
      btn.appendChild(d); setTimeout(function (n) { n.remove(); }.bind(null, d), 750);
    }
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('[data-toggle]');
    if (!btn) return;
    e.preventDefault();
    if (!LOGGED_IN) { location.href = api('login.php'); return; }
    if (btn.dataset.busy) return; btn.dataset.busy = '1';
    post(api('api/toggle.php'), { post_id: btn.dataset.post, kind: btn.dataset.toggle }).then(function (j) {
      delete btn.dataset.busy;
      if (!j.ok) { toast('Could not update. Please try again.', 'error'); return; }
      btn.classList.toggle('is-active', !!j.active); btn.setAttribute('aria-pressed', j.active ? 'true' : 'false');
      var c = $('.toggle-count', btn); if (c) c.textContent = j.count;
      if (j.active) { btn.classList.remove('pop'); void btn.offsetWidth; btn.classList.add('pop'); burst(btn); }
      toast(btn.dataset.toggle === 'like' ? (j.active ? 'Liked' : 'Like removed') : (j.active ? 'Saved to your bookmarks' : 'Removed from bookmarks'));
    }).catch(function () { delete btn.dataset.busy; toast('Network error.', 'error'); });
  });

  /* ---------- Share (copy link) ---------- */
  var share = $('#share-btn');
  if (share) share.addEventListener('click', function () {
    var done = function () { toast('Link copied to clipboard'); };
    navigator.clipboard ? navigator.clipboard.writeText(location.href).then(done) : done();
  });

  /* ---------- Code copy buttons ---------- */
  $$('.prose pre').forEach(function (pre) {
    var b = document.createElement('button'); b.type = 'button'; b.className = 'copy-code'; b.textContent = 'Copy';
    b.addEventListener('click', function () {
      var code = $('code', pre) || pre;
      navigator.clipboard && navigator.clipboard.writeText(code.innerText).then(function () { b.textContent = 'Copied!'; setTimeout(function () { b.textContent = 'Copy'; }, 1500); });
    });
    pre.appendChild(b);
  });

  /* ---------- TOC scroll-spy ---------- */
  var tocLinks = $$('[data-toc]');
  if (tocLinks.length && 'IntersectionObserver' in window) {
    var map = {};
    tocLinks.forEach(function (a) { map[decodeURIComponent(a.getAttribute('href').slice(1))] = a; });
    var spy = new IntersectionObserver(function (es) {
      es.forEach(function (en) { if (en.isIntersecting) { tocLinks.forEach(function (a) { a.classList.remove('active'); }); var a = map[en.target.id]; if (a) a.classList.add('active'); } });
    }, { rootMargin: '-90px 0px -65% 0px' });
    Object.keys(map).forEach(function (id) { var h = document.getElementById(id); if (h) spy.observe(h); });
  }

  /* ---------- Command palette ---------- */
  var pal = $('#palette'), pq = $('#palette-q'), pr = $('#palette-results'), sel = -1, timer = null, seq = 0;
  function openPal() { if (!pal) return; pal.classList.add('open'); pq.value = ''; pr.innerHTML = '<div class="none">Type to search posts…</div>'; sel = -1; setTimeout(function () { pq.focus(); }, 30); }
  function closePal() { pal && pal.classList.remove('open'); }
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  function render(list) {
    if (!list.length) { pr.innerHTML = '<div class="none">No matching posts.</div>'; return; }
    pr.innerHTML = list.map(function (r, i) {
      return '<a href="' + esc(r.url) + '" data-i="' + i + '"><strong>' + esc(r.title) + '</strong><small>' + esc(r.category || 'Uncategorised') + ' · ' + esc(r.author) + ' · ' + esc(r.minutes) + ' min read</small></a>';
    }).join(''); sel = 0; mark();
  }
  function mark() { $$('a', pr).forEach(function (a, i) { a.classList.toggle('sel', i === sel); }); var s = $('a.sel', pr); if (s && s.scrollIntoView) s.scrollIntoView({ block: 'nearest' }); }
  if (pal) {
    $$('#open-palette, [data-open-palette]').forEach(function (b) { b.addEventListener('click', openPal); });
    $$('[data-close]', pal).forEach(function (b) { b.addEventListener('click', closePal); });
    pq.addEventListener('input', function () {
      clearTimeout(timer); var q = pq.value.trim();
      if (q.length < 2) { pr.innerHTML = '<div class="none">Type to search posts…</div>'; return; }
      timer = setTimeout(function () {
        var my = ++seq;
        fetch(api('api/search.php') + '?q=' + encodeURIComponent(q), { credentials: 'same-origin' }).then(function (r) { return r.json(); })
          .then(function (j) { if (my === seq) render(j.results || []); }).catch(function () { pr.innerHTML = '<div class="none">Search failed.</div>'; });
      }, 160);
    });
    pq.addEventListener('keydown', function (e) {
      var n = $$('a', pr).length;
      if (e.key === 'ArrowDown') { e.preventDefault(); if (n) { sel = (sel + 1) % n; mark(); } }
      else if (e.key === 'ArrowUp') { e.preventDefault(); if (n) { sel = (sel - 1 + n) % n; mark(); } }
      else if (e.key === 'Enter') { var s = $('a.sel', pr); if (s) location.href = s.href; }
    });
  }
  document.addEventListener('keydown', function (e) {
    var tag = (document.activeElement && document.activeElement.tagName) || '';
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); pal && pal.classList.contains('open') ? closePal() : openPal(); }
    else if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(tag)) { e.preventDefault(); openPal(); }
    else if (e.key === 'Escape') closePal();
  });

  /* ---------- Confirm dialogs, auto-submit, table filter ---------- */
  document.addEventListener('submit', function (e) {
    var m = e.target.dataset && e.target.dataset.confirm;
    if (m && !confirm(m)) e.preventDefault();
  });
  $$('[data-autosubmit]').forEach(function (el) { el.addEventListener('change', function () { (el.form || el).submit(); }); });
  var tf = $('#table-filter');
  if (tf) tf.addEventListener('input', function () {
    var q = tf.value.toLowerCase();
    $$('#posts-table tbody tr').forEach(function (tr) { tr.style.display = tr.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none'; });
  });

  /* ---------- Character counters ---------- */
  $$('textarea[data-counter], input[data-counter]').forEach(function (el) {
    var out = $('#' + el.id + '-count'), max = el.getAttribute('maxlength') || el.dataset.counter;
    if (!out) return;
    var upd = function () { out.textContent = el.value.length + ' / ' + max; out.style.color = el.value.length > max * .9 ? 'var(--danger)' : ''; };
    el.addEventListener('input', upd); upd();
  });

  /* ---------- Editor: toolbar, live preview, tags ---------- */
  var ta = $('#md-body'), prev = $('#md-preview');
  if (ta && prev) {
    var wc = $('#word-count'), pt = $('#preview-time'), ptimer = null, pseq = 0;
    var words2 = function () { var t = ta.value.trim(); return t ? t.split(/\s+/).length : 0; };
    var refresh = function () {
      if (wc) wc.textContent = words2() + ' words';
      clearTimeout(ptimer);
      ptimer = setTimeout(function () {
        if (!ta.value.trim()) { prev.innerHTML = '<p class="muted">Your preview will appear here…</p>'; if (pt) pt.textContent = ''; return; }
        var my = ++pseq;
        post(api('api/preview.php'), { body: ta.value }).then(function (j) {
          if (my !== pseq || !j.ok) return; prev.innerHTML = j.html; if (pt) pt.textContent = '· ' + j.minutes + ' min read';
        });
      }, 300);
    };
    ta.addEventListener('input', refresh); refresh();
    var wrap = function (before, after, ph) {
      var s = ta.selectionStart, e = ta.selectionEnd, v = ta.value, mid = v.slice(s, e) || ph;
      ta.value = v.slice(0, s) + before + mid + after + v.slice(e);
      ta.focus(); ta.selectionStart = s + before.length; ta.selectionEnd = s + before.length + mid.length; refresh();
    };
    var line = function (prefix) {
      var s = ta.selectionStart, v = ta.value, ls = v.lastIndexOf('\n', s - 1) + 1;
      ta.value = v.slice(0, ls) + prefix + v.slice(ls); ta.focus(); ta.selectionStart = ta.selectionEnd = s + prefix.length; refresh();
    };
    var actions = {
      bold: function () { wrap('**', '**', 'bold text'); }, italic: function () { wrap('*', '*', 'italic'); },
      h2: function () { line('## '); }, code: function () { wrap('`', '`', 'code'); },
      codeblock: function () { wrap('\n```js\n', '\n```\n', 'code here'); }, list: function () { line('- '); },
      quote: function () { line('> '); }, link: function () { wrap('[', '](https://)', 'link text'); }
    };
    $$('[data-md]').forEach(function (b) { b.addEventListener('click', function () { actions[b.dataset.md] && actions[b.dataset.md](); }); });
    ta.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key === 'b') { e.preventDefault(); actions.bold(); }
      if ((e.ctrlKey || e.metaKey) && e.key === 'i') { e.preventDefault(); actions.italic(); }
    });
  }
  var ti = $('#tags-input'), tp = $('#tags-preview');
  if (ti && tp) {
    var drawTags = function () {
      tp.innerHTML = ''; ti.value.split(',').map(function (t) { return t.trim(); }).filter(Boolean).slice(0, 5).forEach(function (t) {
        var s = document.createElement('span'); s.className = 'tag'; s.textContent = '#' + t; tp.appendChild(s);
      });
    };
    ti.addEventListener('input', drawTags); drawTags();
  }
})();
