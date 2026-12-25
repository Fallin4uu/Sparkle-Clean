const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

/* Buttons: the fill starts where the pointer enters */
for (const type of ['pointerover', 'pointerout']) document.addEventListener(type, e => {
  const b = e.target.closest?.('.btn');
  if (!b || b.contains(e.relatedTarget)) return;
  const r = b.getBoundingClientRect();
  b.style.setProperty('--x', `${e.clientX - r.left}px`);
  b.style.setProperty('--y', `${e.clientY - r.top}px`);
});

/* Top bar: a marker slides to the link under the pointer and rests on the current page */
{
  const top = $('.top'), menu = $('.menu'), burger = $('.burger');
  const to = a => {
    $$('a', menu).forEach(x => x.classList.toggle('lit', x === a));
    menu.style.setProperty('--nx', `${a ? a.offsetLeft : 0}px`);
    menu.style.setProperty('--nw', `${a ? a.offsetWidth : 0}px`);
  };
  if (menu) {
    const home = () => to($('[aria-current]', menu));
    $$('a', menu).forEach(a => { a.addEventListener('pointerenter', () => to(a)); a.addEventListener('focus', () => to(a)); });
    menu.addEventListener('pointerleave', home);
    menu.addEventListener('focusout', home);
    addEventListener('resize', home);
    document.fonts.ready.then(home);
  }
  burger?.addEventListener('click', () => burger.setAttribute('aria-expanded', top.classList.toggle('open')));
  document.addEventListener('click', e => $$('.who[open]').forEach(d => d.contains(e.target) || d.removeAttribute('open')));
  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    $$('.who[open]').forEach(d => d.removeAttribute('open'));
    if (top?.classList.contains('open')) { top.classList.remove('open'); burger.setAttribute('aria-expanded', false); burger.focus(); }
  });
}

/* Notices close by hand, and good news also closes by itself */
$$('.toast').forEach(t => {
  $('button', t).addEventListener('click', () => t.remove());
  if (!t.classList.contains('bad') && !t.dataset.stay) setTimeout(() => t.remove(), 7000);
});

/* Pop-ups: data-open="id" opens one, data-confirm on a form asks first */
document.addEventListener('click', e => {
  const open = e.target.closest('[data-open]');
  if (open) document.getElementById(open.dataset.open)?.showModal();
  if (e.target.closest('[data-close]')) e.target.closest('dialog').close();
  if (e.target.matches('dialog')) {
    const r = e.target.getBoundingClientRect();
    if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) e.target.close();
  }
});
document.addEventListener('submit', e => {
  const f = e.target, btn = e.submitter, text = btn?.dataset.confirm || f.dataset.confirm;
  if (!text || f.sure) return;
  e.preventDefault();
  const d = document.createElement('dialog');
  d.innerHTML = '<h2>Are you sure?</h2><p></p><div class="row"><button type="button" class="btn act"></button><button type="button" class="btn line" data-close>Keep it</button></div>';
  $('p', d).textContent = text;
  $('.btn', d).textContent = btn?.textContent.trim() || 'Continue';
  $('.btn', d).onclick = () => { f.sure = true; f.requestSubmit(btn); };
  d.addEventListener('close', () => d.remove());
  document.body.append(d);
  d.showModal();
});

/* Tabs inside a page */
$$('[role=tablist]').forEach(list => {
  const tabs = $$('[role=tab]', list);
  const pick = t => tabs.forEach(x => {
    x.setAttribute('aria-selected', x === t);
    x.tabIndex = x === t ? 0 : -1;
    document.getElementById(x.getAttribute('aria-controls')).hidden = x !== t;
  });
  tabs.forEach((t, i) => {
    t.addEventListener('click', () => pick(t));
    t.addEventListener('keydown', e => {
      const n = { ArrowRight: i + 1, ArrowLeft: i - 1 }[e.key];
      if (n === undefined) return;
      const next = tabs[(n + tabs.length) % tabs.length];
      pick(next); next.focus();
    });
  });
});

/* Tables turn into cards on a phone, so each cell needs its column name */
$$('table').forEach(t => {
  const names = $$('thead th', t).map(th => th.textContent);
  $$('tbody tr', t).forEach(tr => [...tr.cells].forEach((c, i) => { if (names[i]) c.dataset.l = names[i]; }));
});

/* Photos chosen in a form are shown before they are sent */
$$('input[type=file][data-show]').forEach(input => input.addEventListener('change', () => {
  const box = document.getElementById(input.dataset.show);
  box.replaceChildren(...[...input.files].map(f => { const i = new Image(); i.src = URL.createObjectURL(f); i.alt = f.name; return i; }));
}));

/* Conversations open at the newest message; Enter sends, Shift+Enter starts a new line */
{
  const talk = $('.talk');
  if (talk) talk.scrollTop = talk.scrollHeight;
  $('.chat form textarea')?.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); if (e.target.value.trim()) e.target.form.requestSubmit(); }
  });
}

/* ---------- SparkleClean ---------- */

/* The dusty window: a canvas over the view, wiped away under the pointer */
$$('[data-wipe]').forEach(win => {
  const glass = $('.glass', win), canvas = $('canvas', win), c = canvas.getContext('2d'), tool = $('.squeegee', win), pupils = $('.pupils', win);
  const box = win.parentElement, share = $('[data-share]', box), say = $('[data-say]', box), again = $('[data-again]', box), auto = $('[data-auto]', box);
  const COLS = 32, ROWS = 25;
  let w, h, cells, last, done, turn = 0, run = 0;

  const dust = () => {
    ({ width: w, height: h } = glass.getBoundingClientRect());
    const d = Math.min(2, devicePixelRatio);
    canvas.width = w * d; canvas.height = h * d;
    c.setTransform(d, 0, 0, d, 0, 0);
    cells = new Set(); last = null; done = false;
    win.classList.remove('done'); canvas.style.opacity = 1;
    const g = c.createLinearGradient(0, 0, 0, h);
    g.addColorStop(0, 'rgba(196,181,150,.93)'); g.addColorStop(1, 'rgba(161,142,109,.97)');
    c.fillStyle = g; c.fillRect(0, 0, w, h);
    for (let i = 0; i < 1100; i++) {
      c.fillStyle = `rgba(${i % 3 ? '92,74,46' : '236,226,200'},${.05 + Math.random() * .2})`;
      c.beginPath(); c.arc(Math.random() * w, Math.random() ** .7 * h, .6 + Math.random() * w * .006, 0, 7); c.fill();
    }
    for (let i = 0; i < 16; i++) { // old rain
      const x = Math.random() * w, y = Math.random() * h * .4;
      c.strokeStyle = `rgba(228,216,188,${.18 + Math.random() * .2})`; c.lineWidth = 2 + Math.random() * w * .008; c.lineCap = 'round';
      c.beginPath(); c.moveTo(x, y); c.bezierCurveTo(x + 6, y + h * .2, x - 6, y + h * .3, x + 3, y + h * (.25 + Math.random() * .4)); c.stroke();
    }
    c.save(); // somebody wrote in the dust with a finger
    c.globalCompositeOperation = 'destination-out';
    c.translate(w * .52, h * .68); c.rotate(-.09); c.textAlign = 'center';
    c.font = `800 ${w * .165}px "Mona Sans", Arial`; if ('fontStretch' in c) c.fontStretch = 'expanded';
    c.fillText('wipe me', 0, 0);
    c.restore();
    tell();
  };
  const tell = () => {
    const p = Math.round(cells.size / (COLS * ROWS) * 100);
    share.textContent = done ? 'Spotless.' : `${p}% clean.`;
    say.textContent = done ? 'Now your place?' : p < 5 ? 'Move over the glass to wipe it.' : p < 50 ? 'Keep going.' : 'Nearly there.';
    again.hidden = !done; auto.hidden = done;
  };
  const wipe = (x, y) => {
    const r = w * .085, from = last || { x: x - .1, y };
    c.globalCompositeOperation = 'destination-out'; c.lineCap = 'round'; c.lineWidth = r * 2; c.strokeStyle = '#000';
    c.beginPath(); c.moveTo(from.x, from.y); c.lineTo(x, y); c.stroke();
    const steps = Math.ceil(Math.hypot(x - from.x, y - from.y) / (r / 2)) || 1;
    for (let s = 0; s <= steps; s++) {
      const px = from.x + (x - from.x) * s / steps, py = from.y + (y - from.y) * s / steps;
      for (let i = Math.floor((px - r) / w * COLS); i <= (px + r) / w * COLS; i++) for (let j = Math.floor((py - r) / h * ROWS); j <= (py + r) / h * ROWS; j++)
        if (i >= 0 && j >= 0 && i < COLS && j < ROWS && Math.hypot((i + .5) / COLS * w - px, (j + .5) / ROWS * h - py) < r) cells.add(j * COLS + i);
    }
    if (Math.hypot(x - from.x, y - from.y) > 3) turn = Math.max(-38, Math.min(38, (x - from.x) * 1.6));
    last = { x, y };
    if (!done && cells.size > COLS * ROWS * .86) { done = true; canvas.style.opacity = 0; win.classList.add('done'); }
    tell();
  };
  const hold = (x, y) => {
    const pad = glass.offsetLeft;
    tool.style.transform = `translate(${pad + x - tool.clientWidth / 2}px, ${glass.offsetTop + y - tool.clientHeight * .1}px) rotate(${turn}deg)`;
    pupils.style.transform = `translate(${(x / w - .85) * 9}px, ${(y / h - .8) * 7}px)`;
  };
  const at = e => { const r = glass.getBoundingClientRect(); return [e.clientX - r.left, e.clientY - r.top]; };
  /* Wipes by itself along a zigzag, up to the given share of the way */
  const play = (end, time) => {
    const me = ++run, t0 = performance.now(), lines = 7;
    let t = 0;
    last = null; win.classList.add('live');
    const frame = now => {
      if (me !== run) return;
      const to = Math.min(1, calm ? 1 : (now - t0) / time) * end * lines;
      do { // small steps, so a slow computer leaves no gaps
        t = Math.min(to, t + .04);
        const row = Math.min(lines - 1, Math.floor(t)), k = Math.min(1, t - row), e = k * k * (3 - 2 * k);
        const x = w * (row % 2 ? 1 - e : e), y = h * (.04 + (row + k * .5) / lines);
        wipe(x, y); hold(x, y);
      } while (t < to);
      if (t < end * lines) requestAnimationFrame(frame); else { win.classList.remove('live'); last = null; }
    };
    requestAnimationFrame(frame);
  };
  glass.addEventListener('pointermove', e => { if (done) return; run++; win.classList.add('live'); const [x, y] = at(e); wipe(x, y); hold(x, y); });
  glass.addEventListener('pointerdown', e => { if (done) return; run++; last = null; const [x, y] = at(e); wipe(x, y); hold(x, y); });
  for (const t of ['pointerleave', 'pointercancel']) glass.addEventListener(t, () => { last = null; win.classList.remove('live'); });
  glass.addEventListener('pointerup', e => { if (e.pointerType !== 'mouse') { last = null; win.classList.remove('live'); } });
  again.addEventListener('click', () => { run++; dust(); });
  auto.addEventListener('click', () => play(1, 2600));
  document.fonts.load('800 40px "Mona Sans"').catch(() => {}).then(() => { dust(); play(.3, 1500); });
  let width = innerWidth;
  addEventListener('resize', () => { if (innerWidth !== width) { width = innerWidth; run++; dust(); play(.3, 1); } });
});

/* Price, length and free times follow the choices. The server checks all of them again. */
$$('[data-price]').forEach(form => {
  const total = $('[data-total]', form), size = form.elements.size, taka = n => `৳${Math.round(n).toLocaleString('en-US')}`;
  let shown = total ? +total.textContent.replace(/\D/g, '') : 0, tick;
  const count = to => {
    cancelAnimationFrame(tick);
    const from = shown, t0 = performance.now();
    const f = now => { const k = calm ? 1 : Math.min(1, (now - t0) / 350); shown = from + (to - from) * (1 - (1 - k) ** 3); total.textContent = taka(shown); if (k < 1) tick = requestAnimationFrame(f); };
    tick = requestAnimationFrame(f);
  };
  const price = () => {
    if (!total) return;
    const s = $('[name=service_id]:checked', form).dataset, n = Math.max(1, Math.min(+size.max, +size.value || 1)), extra = $$('[name="extras[]"]:checked', form);
    count(+s.base + (n - 1) * s.unit + extra.reduce((a, x) => a + +x.dataset.fee, 0));
    const hours = +s.hours + (n - 1) * s.more + extra.length * .5;
    $('[data-length]', form).textContent = `About ${hours} ${hours === 1 ? 'hour' : 'hours'}, everything included`;
    $('[data-unit-name]', form).textContent = `${s.name}s`;
  };
  $$('[data-step]', form).forEach(b => b.addEventListener('click', () => { size.value = Math.max(1, Math.min(+size.max, (+size.value || 1) + +b.dataset.step)); size.dispatchEvent(new Event('change', { bubbles: true })); }));

  let latest = 0;
  const times = async () => {
    if (!form.dataset.slots) return;
    const mine = ++latest, q = new URLSearchParams(new FormData(form));
    for (const k of ['csrf', 'address', 'notes', 'time']) q.delete(k);
    const free = await fetch(`${form.dataset.slots}?${q}`).then(r => r.json()).catch(() => null);
    if (!free || mine !== latest) return;
    const inputs = $$('[data-times] input', form);
    inputs.forEach(i => { i.disabled = !free[i.value]; if (i.disabled) i.checked = false; });
    if (!inputs.some(i => i.checked)) { const first = inputs.find(i => !i.disabled); if (first) first.checked = true; }
    $('[data-full]', form).hidden = inputs.some(i => !i.disabled);
    when();
  };
  const when = () => {
    const out = $('[data-when]', form), day = form.elements.day?.value, time = form.elements.time?.value;
    if (!out) return;
    const d = new Date(`${day}T${time}`);
    out.textContent = day && time ? `${d.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' })} at ${+time.slice(0, 2) % 12 || 12} ${time < '12' ? 'am' : 'pm'}` : '';
  };
  form.addEventListener('change', e => { price(); e.target.name === 'time' ? when() : ['address', 'notes'].includes(e.target.name) || times(); });
  $('[data-carry]', form)?.addEventListener('click', e => { // keep the choices while logging in
    const q = new URLSearchParams(new FormData(form));
    for (const k of ['csrf', 'address', 'notes', 'day', 'time']) q.delete(k);
    e.currentTarget.href = `login.php?next=schedule&${q}`;
  });
  price(); times();
});

