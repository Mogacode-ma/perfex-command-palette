(function () {
  'use strict';

  var backdrop, input, list, currentIndex = 0, items = [];
  var fetchTimer = null, lastQuery = '', abortCtrl = null;
  var recentCache = null;

  // Shortcut configuration: parses CMDPAL_SHORTCUT into a matcher fn.
  var SHORTCUT = (window.CMDPAL_SHORTCUT || 'cmd_k');
  function matchesShortcut(e) {
    var k = (e.key || '').toLowerCase();
    switch (SHORTCUT) {
      case 'cmd_k':      return (e.metaKey || e.ctrlKey) && k === 'k';
      case 'cmd_p':      return (e.metaKey || e.ctrlKey) && k === 'p';
      case 'alt_k':      return e.altKey && k === 'k';
      case 'alt_space':  return e.altKey && (k === ' ' || e.code === 'Space');
      case 'ctrl_space': return e.ctrlKey && (k === ' ' || e.code === 'Space');
      default:           return (e.metaKey || e.ctrlKey) && k === 'k';
    }
  }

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
    loadRecent().then(function (recent) { renderResults(buildRecent(recent)); });
  }

  function close() {
    backdrop.style.display = 'none';
    document.body.classList.remove('cmdpal-open');
  }

  function loadRecent() {
    if (recentCache) return Promise.resolve(recentCache);
    return fetch(window.CMDPAL_RECENT_URL, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) { recentCache = Array.isArray(data) ? data : []; return recentCache; })
      .catch(function () { return []; });
  }

  function buildRecent(recent) {
    if (!recent || !recent.length) {
      return [{ _section: 'Tip' }, {
        type: 'action', icon: 'fa-solid fa-magnifying-glass',
        label: 'Start typing to search across the CRM',
        sub:   'Clients · invoices · estimates · projects · tasks · tickets · leads',
        url: ''
      }];
    }
    return [{ _section: 'Recent' }].concat(recent.slice(0, 8));
  }

  function escape(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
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
      list.innerHTML = '<div class="cmdpal-empty">No results</div>';
      return;
    }
    results.forEach(function (r) {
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
      row.setAttribute('data-type', r.type || '');
      row.dataset.url = r.url || '';
      row.dataset.idx = items.length;
      row.innerHTML =
        '<div class="cmdpal-icon"><i class="' + escape(r.icon || 'fa-solid fa-circle') + '"></i></div>' +
        '<div class="cmdpal-text">' +
          '<div class="cmdpal-label">' + highlight(r.label || '', lastQuery) + '</div>' +
          (r.sub ? '<div class="cmdpal-sub">' + highlight(r.sub, lastQuery) + '</div>' : '') +
        '</div>' +
        '<div class="cmdpal-shortcut"><kbd>↵</kbd></div>';
      row.addEventListener('click', function () { activate(r); });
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

  function activate(data) {
    var sel = data || (items[currentIndex] && items[currentIndex].data);
    if (!sel || !sel.url) return;
    // Track server-side (fire-and-forget) so it shows in Recent for all sessions
    try {
      fetch(window.CMDPAL_TRACK_URL, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ url: sel.url, label: sel.label, sub: sel.sub, type: sel.type, icon: sel.icon })
      });
    } catch (e) {}
    recentCache = null; // invalidate so next open reloads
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
      .then(function (data) {
        if (!Array.isArray(data) || !data.length) {
          renderResults([]);
          return;
        }
        var groups = {};
        var order = ['client','invoice','estimate','proposal','credit_note','project','task','ticket','lead','contract','expense','action','nav'];
        var labels = {
          client:'Clients', invoice:'Invoices', estimate:'Estimates',
          proposal:'Proposals', credit_note:'Credit notes',
          project:'Projects', task:'Tasks', ticket:'Tickets',
          lead:'Leads', contract:'Contracts', expense:'Expenses',
          action:'Actions', nav:'Navigation'
        };
        data.forEach(function (r) {
          var k = r.type || 'other';
          if (!groups[k]) groups[k] = [];
          groups[k].push(r);
        });
        var flat = [];
        order.forEach(function (k) {
          if (groups[k] && groups[k].length) {
            flat.push({ _section: labels[k] || k });
            flat = flat.concat(groups[k]);
          }
        });
        // Catch unknown types (from cmdpal_extra_results hook)
        Object.keys(groups).forEach(function (k) {
          if (order.indexOf(k) === -1) {
            flat.push({ _section: labels[k] || (k.charAt(0).toUpperCase() + k.slice(1)) });
            flat = flat.concat(groups[k]);
          }
        });
        renderResults(flat);
      })
      .catch(function (e) { if (e.name !== 'AbortError') console.error(e); });
  }

  function onInput() {
    var q = input.value.trim();
    if (q === lastQuery) return;
    if (fetchTimer) clearTimeout(fetchTimer);
    if (q.length === 0) {
      lastQuery = '';
      loadRecent().then(function (recent) { renderResults(buildRecent(recent)); });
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
    if (matchesShortcut(e)) {
      e.preventDefault();
      isOpen ? close() : open();
      return;
    }
    if (!isOpen) return;
    if (key === 'Escape')    { e.preventDefault(); close(); return; }
    if (key === 'ArrowDown') { e.preventDefault(); setActive(currentIndex + 1); return; }
    if (key === 'ArrowUp')   { e.preventDefault(); setActive(currentIndex - 1); return; }
    if (key === 'Enter')     { e.preventDefault(); activate(); return; }
  }

  ready(function () {
    backdrop = document.getElementById('cmdpal-backdrop');
    input    = document.getElementById('cmdpal-input');
    list     = document.getElementById('cmdpal-list');
    if (!backdrop || !input || !list) return;
    backdrop.addEventListener('click', function (e) { if (e.target === backdrop) close(); });
    input.addEventListener('input', onInput);
    document.addEventListener('keydown', onKey);
  });
})();
