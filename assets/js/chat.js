/* AJAX chat: send, receive and switch conversations without reloading the page */
(function () {
  'use strict';
  const cfg = window.CHAT; if (!cfg) return;
  const $ = (s) => document.querySelector(s);
  const shell = $('#chatShell'), listEl = $('#chatList'), search = $('#chatSearch'), msgsEl = $('#chatMsgs'), form = $('#chatForm'), input = $('#chatInput'),
        sendBtn = $('#chatSend'), counter = $('#chatCount'), statusEl = $('#chatStatus'), titleEl = $('#chatTitle'), subEl = $('#chatSub'),
        refEl = $('#chatRef'), toggleEl = $('#chatToggle'), headAv = $('#chatHeadAvatar'), backEl = $('#chatBack');
  let convs = cfg.convs || [], after = 0, maxId = 0, lastDay = null, polling = false, tmp = 0, peerName = '', peerAvatar = '';
  const seen = new Set();

  const mk = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className = cls; if (text !== undefined) e.textContent = text; return e; };
  // Fills an avatar: the customer's profile photo when they have one, otherwise the first letter (admin) or an icon (customer)
  function fillAvatar(a, label, img) {
    a.textContent = ''; a.classList.remove('has-img');
    const letter = () => { a.classList.remove('has-img'); a.textContent = (label || '?').trim().charAt(0).toUpperCase(); };
    if (cfg.role !== 'admin') { a.appendChild(mk('i', 'bi ' + cfg.peerIcon)); return a; }
    if (img) {
      const im = mk('img'); im.src = img; im.alt = ''; im.loading = 'lazy'; im.draggable = false;
      im.onerror = letter;                       // broken / deleted file -> fall back to the initial
      a.classList.add('has-img'); a.appendChild(im);
    } else letter();
    return a;
  }
  function avatar(label, img) { return fillAvatar(mk('span', 'chat-avatar'), label, img); }

  // ---------- conversation list ----------
  function renderList() {
    const q = ((search && search.value) || '').toLowerCase();
    listEl.textContent = '';
    const items = convs.filter((c) => !q || (c.title + ' ' + c.sub + ' ' + c.last).toLowerCase().includes(q));
    if (!items.length) { listEl.appendChild(mk('div', 'chat-empty-list', convs.length ? 'No conversations match.' : 'No conversations yet.')); return; }
    items.forEach((c) => {
      const a = mk('a', 'chat-conv' + (c.id === cfg.convId ? ' active' : '') + (c.unread ? ' unread' : ''));
      a.href = AZ.url(cfg.base + '/' + c.id); a.dataset.id = c.id;
      a.appendChild(avatar(c.title, c.avatar));
      const body = mk('div', 'chat-conv-body'), top = mk('div', 'chat-conv-top');
      top.appendChild(mk('strong', '', c.title)); top.appendChild(mk('small', '', c.time));
      const bot = mk('div', 'chat-conv-bot');
      bot.appendChild(mk('span', '', (c.sub ? c.sub + ' · ' : '') + c.last));
      if (c.unread) bot.appendChild(mk('b', 'chat-badge', String(c.unread)));
      body.appendChild(top); body.appendChild(bot); a.appendChild(body); listEl.appendChild(a);
    });
  }
  function bumpConv(text) {            // the conversation I just wrote in jumps to the top
    const i = convs.findIndex((c) => c.id === cfg.convId); if (i < 0) return;
    const c = convs.splice(i, 1)[0]; c.last = text.replace(/\s+/g, ' ').slice(0, 60); c.time = new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }); c.unread = 0;
    convs.unshift(c); renderList();
  }
  function setPill(total) {
    const link = document.querySelector(cfg.role === 'admin' ? '#sideNav a[href$="admin/messages"]' : '.customer-nav a[href$="customer/messages"]');
    if (!link) return;
    let pill = link.querySelector('.count-pill');
    if (!total) { if (pill) pill.remove(); return; }
    if (!pill) { pill = mk('b', 'count-pill'); link.appendChild(pill); }
    pill.textContent = total;
  }

  // ---------- messages ----------
  const nearBottom = () => msgsEl.scrollHeight - msgsEl.scrollTop - msgsEl.clientHeight < 120;
  const toBottom = () => { msgsEl.scrollTop = msgsEl.scrollHeight; };
  function bubble(m, pending) {
    const mine = m.role === cfg.role;
    const row = mk('div', 'chat-row ' + (mine ? 'mine' : 'theirs') + (pending ? ' pending' : ''));
    if (!mine) row.appendChild(avatar(peerName, peerAvatar));
    const b = mk('div', 'chat-msg'); b.appendChild(mk('div', 'chat-text', m.body)); b.appendChild(mk('small', '', pending ? 'Sending...' : m.time));
    row.appendChild(b); return row;
  }
  function addMsg(m, tracked) {         // tracked = message came from the server's poll / open (moves the "after" marker)
    if (seen.has(m.id)) return;
    const stick = nearBottom() || m.role === cfg.role;
    seen.add(m.id); if (tracked && m.id > after) after = m.id;
    const row = bubble(m, false); row.dataset.id = m.id;
    if (m.id < maxId) {                  // arrived late: put it in its correct place, not at the end
      const next = Array.from(msgsEl.querySelectorAll('.chat-row[data-id]')).find((r) => parseInt(r.dataset.id, 10) > m.id);
      if (next) { msgsEl.insertBefore(row, next); if (stick) toBottom(); return; }
    }
    maxId = Math.max(maxId, m.id);
    if (m.dkey !== lastDay) { lastDay = m.dkey; const w = mk('div', 'chat-day'); w.appendChild(mk('span', '', m.day)); msgsEl.appendChild(w); }
    msgsEl.appendChild(row);
    if (stick) toBottom();
  }
  function setStatus(s) {
    if (!s) return;
    statusEl.textContent = s === 'open' ? 'Open' : 'Closed'; statusEl.className = 'chat-status ' + s;
    if (toggleEl) { toggleEl.textContent = s === 'open' ? 'Close' : 'Reopen'; toggleEl.dataset.status = s; }
  }

  // ---------- show a conversation / blank state ----------
  function showConv(info, msgs) {
    cfg.convId = info.id; peerName = info.peer; peerAvatar = info.avatar || '';
    shell.classList.add('has-conv');
    titleEl.textContent = info.title; subEl.textContent = info.sub || ''; subEl.hidden = !info.sub; setStatus(info.status);
    fillAvatar(headAv, info.peer, peerAvatar);
    if (info.ref) { refEl.hidden = false; refEl.href = AZ.url(info.ref_url); refEl.textContent = info.ref; } else refEl.hidden = true;
    msgsEl.textContent = ''; seen.clear(); after = 0; maxId = 0; lastDay = null;
    (msgs || []).forEach((m) => addMsg(m, true)); toBottom();
    input.value = ''; refreshInput(); renderList();
    if (window.matchMedia('(min-width: 992px)').matches) input.focus();
  }
  function showBlank() { cfg.convId = 0; shell.classList.remove('has-conv'); renderList(); }
  async function openConv(id, push) {
    const r = await AZ.api('chat-open', { conversation_id: id }, 'GET');
    if (!r || !r.ok) { window.location = AZ.url(cfg.base + '/' + id); return; }
    convs = r.convs || convs; showConv(r.conv, r.messages); setPill(r.total_unread || 0);
    if (push) history.pushState({ c: id }, '', AZ.url(cfg.base + '/' + id));
  }

  // ---------- polling ----------
  async function poll(full) {
    if (polling) return;
    polling = true;
    const cid = cfg.convId;
    const r = await AZ.api('chat-poll', { conversation_id: cid, after: full ? 0 : after, mark: document.hidden ? 0 : 1 }, 'GET');
    polling = false;
    if (!r || !r.ok) return;
    convs = r.convs || convs; renderList();
    if (cid === cfg.convId) {
      (r.messages || []).forEach((m) => addMsg(m, true)); setStatus(r.status);
      const ac = convs.find((c) => c.id === cid);
      if (!full && ac && ac.count > seen.size) setTimeout(() => poll(true), 0);   // something is missing: fetch the whole conversation again
    }
    setPill(r.total_unread || 0);
  }

  // ---------- sending ----------
  function autosize() { input.style.height = 'auto'; const h = Math.min(input.scrollHeight + 4, 130); input.style.height = h + 'px'; input.style.overflowY = input.scrollHeight + 4 > 130 ? 'auto' : 'hidden'; }
  function refreshInput() { counter.textContent = input.value.length + ' / 3000'; sendBtn.disabled = !input.value.trim(); autosize(); }
  async function send() {
    const text = input.value.trim(); if (!text || !cfg.convId) return;
    const cid = cfg.convId;
    input.value = ''; refreshInput(); input.focus();
    const row = bubble({ role: cfg.role, body: text }, true); msgsEl.appendChild(row); toBottom();
    const r = await AZ.api('chat-send', { conversation_id: cid, body: text });
    if (r && r.ok) {
      row.remove();
      if (cid === cfg.convId) addMsg(r.message, false);       // not "tracked": a message from the other side with a lower id must still be fetched
      bumpConv(text); poll();
    } else {
      row.classList.remove('pending'); row.classList.add('failed');
      row.querySelector('small').textContent = (r && r.error) || 'Not sent. Check your connection.';
    }
  }

  input.addEventListener('input', refreshInput);
  input.addEventListener('keydown', (e) => { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); send(); } });
  form.addEventListener('submit', (e) => { e.preventDefault(); send(); });
  if (search) search.addEventListener('input', renderList);

  listEl.addEventListener('click', (e) => {
    const a = e.target.closest('a.chat-conv'); if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button) return;
    e.preventDefault(); const id = parseInt(a.dataset.id, 10);
    if (id !== cfg.convId) openConv(id, true); else shell.classList.add('has-conv');
  });
  if (backEl) backEl.addEventListener('click', (e) => { e.preventDefault(); showBlank(); history.pushState({ c: 0 }, '', AZ.url(cfg.base)); });
  window.addEventListener('popstate', () => { const m = location.pathname.match(/\/(\d+)\/?$/); if (m && location.pathname.indexOf(cfg.base) !== -1) openConv(parseInt(m[1], 10), false); else showBlank(); });
  if (toggleEl) toggleEl.addEventListener('click', async () => {
    const r = await AZ.api('chat-toggle', { conversation_id: cfg.convId });
    if (r && r.ok) { setStatus(r.status); const c = convs.find((x) => x.id === cfg.convId); if (c) c.status = r.status; }
  });

  // ---------- start ----------
  history.replaceState({ c: cfg.convId }, '', location.href);
  if (cfg.conv) showConv(cfg.conv, cfg.msgs); else renderList();
  setInterval(poll, 2000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
  poll();
})();
