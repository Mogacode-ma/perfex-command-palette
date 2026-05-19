(function () {
  'use strict';

  var backdrop, palette, input, list, currentIndex = 0, items = [];
  var fetchTimer = null, lastQuery = '', abortCtrl = null;
  var LS_RECENT = 'cmdpal_recent';

  function ready(fn) {
    if (document.readyState !== 'loading') fn();
    else document.addEventListener('DOMContentLoaded', fn);
  }

  function open() {
    backdrop.style.display = 'flex';
    document.body.classList.add('cmdpal-open');
    input.value = '';
    lastQuery = '';
    setTimeout(function () { input.focus(); }, 10);
    renderResults(buildRecent().concat(buildEmptyHint()));
  }

  function close() {
    backdrop.style.display = 'none';
    document.body.classList.remove('cmdpal-open');
  }

  function buildRecent() {
    var recent = [];
    try { recent = JSON.parse(localStorage.getItem(LS_RECENT) || '[]'); } catch (e) {}
    if (!recent.length) return [];
    return [{ _section: 'Recent' }].concat(recent.slice(0, 5));
  }

  function buildEmptyHint() {
    return [
      { _section: 'Quick actions' },
      { type: 'action', icon: 'fa-solid fa-magnifying-glass', label: 'Type to search clients, invoices, projects, tasks…', sub: '', url: '' }
    ];
  }

  function escape(s) {
    return String(s || '').replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function highlight(text, q) {
    if (!q) return escape(text);
    var t = escape(text);
    var qs = q.split(/\s+/).filter(Boolean).map(function (w) {
      return w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    });
    if (!qs.length) return t;
    var re = new RegExp('(' + qs.join('|') + ')', 'ig');
    return t.replace(re, '<mark>$1</mark>');
  }

  function renderResults(results) {
    list.innerHTML = '';
    items = [];
    currentIndex = 0;
    if (!results.length) {
      list.innerHTML = '<div class="cmdpal-empty">' + escape('No results') + '</div>';
      return;
    }
    results.forEach(function (r, i) {
      if (r._section) {
        var sec = document.createElement('div');
        sec.className = 'cmdpal-section';
        sec.textContent = r._section;
        list.appendChild(sec);
        return;
      }
      var row = document.createElement('div');
      row.className = 'cmdpal-item';
      row.setAttribute('role', 'option');
      row.dataset.url = r.url || '';
      row.dataset.idx = items.length;
      row.innerHTML =
        '<i class="' + (r.icon || 'fa-solid fa-circle') + '"></i>' +
        '<div class="cmdpal-text">' +
          '<div class="cmdpal-label">' + highlight(r.label || '', lastQuery) + '</div>' +
          (r.sub ? '<div class="cmdpal-sub">' + highlight(r.sub, lastQuery) + '</div>' : '') +
        '</div>' +
        '<span class="cmdpal-type">' + escape(r.type || '') + '</span>';
      row.addEventListener('click', function () { activate(items.length - 0, r); });
      row.addEventListener('mouseenter', function () { setActive(parseInt(row.dataset.idx, 10)); });
      list.appendChild(row);
      items.push({ row: row, data: r });
    });
    setActive(0);
  }

  function setActive(i) {
    if (!items.length) return;
    if (i < 0) i = items.length - 1;
    if (i >= items.length) i = 0;
    currentIndex = i;
    items.forEach(function (it, j) { it.row.classList.toggle('active', j === i); });
    var active = items[i].row;
    var box = active.getBoundingClientRect();
    var listBox = list.getBoundingClientRect();
    if (box.top < listBox.top) active.scrollIntoView({ block: 'start' });
    else if (box.bottom > listBox.bottom) active.scrollIntoView({ block: 'end' });
  }

  function activate(_, data) {
    var sel = data || (items[currentIndex] && items[currentIndex].data);
    if (!sel || !sel.url) return;
    // Remember in recent
    try {
      var recent = JSON.parse(localStorage.getItem(LS_RECENT) || '[]');
      recent = recent.filter(function (r) { return r.url !== sel.url; });
      recent.unshift(sel);
      localStorage.setItem(LS_RECENT, JSON.stringify(recent.slice(0, 10)));
    } catch (e) {}
    close();
    window.location.href = sel.url;
  }

  function doSearch(q) {
    lastQuery = q;
    if (abortCtrl) abortCtrl.abort();
    abortCtrl = new AbortController();
    fetch(window.CMDPAL_SEARCH_URL + '?q=' + encodeURIComponent(q), {
      credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      signal: abortCtrl.signal
    }).then(function (r) { return r.json(); })
      .then(function (data) { renderResults(data || []); })
      .catch(function (e) { if (e.name !== 'AbortError') console.error(e); });
  }

  function onInput() {
    var q = input.value.trim();
    if (q === lastQuery) return;
    if (fetchTimer) clearTimeout(fetchTimer);
    if (q.length === 0) {
      lastQuery = '';
      renderResults(buildRecent().concat(buildEmptyHint()));
      return;
    }
    if (q.length < 2) {
      renderResults([{ _section: 'Keep typing…' }]);
      return;
    }
    fetchTimer = setTimeout(function () { doSearch(q); }, 130);
  }

  function onKey(e) {
    var isOpen = backdrop.style.display !== 'none';
    var key = e.key || '';
    var meta = e.metaKey || e.ctrlKey;
    // Toggle
    if (meta && (key === 'k' || key === 'K')) {
      e.preventDefault();
      isOpen ? close() : open();
      return;
    }
    if (!isOpen) return;
    if (key === 'Escape') { e.preventDefault(); close(); return; }
    if (key === 'ArrowDown') { e.preventDefault(); setActive(currentIndex + 1); return; }
    if (key === 'ArrowUp')   { e.preventDefault(); setActive(currentIndex - 1); return; }
    if (key === 'Enter')     { e.preventDefault(); activate(); return; }
  }

  ready(function () {
    backdrop = document.getElementById('cmdpal-backdrop');
    palette  = document.getElementById('cmdpal');
    input    = document.getElementById('cmdpal-input');
    list     = document.getElementById('cmdpal-list');
    if (!backdrop || !input || !list) return;
    backdrop.addEventListener('click', function (e) { if (e.target === backdrop) close(); });
    input.addEventListener('input', onInput);
    document.addEventListener('keydown', onKey);
  });
})();
