(function () {
  'use strict';

  var backdrop, input, list, currentIndex = 0, items = [];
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
    renderResults(buildRecent());
  }

  function close() {
    backdrop.style.display = 'none';
    document.body.classList.remove('cmdpal-open');
  }

  function buildRecent() {
    var recent = [];
    try { recent = JSON.parse(localStorage.getItem(LS_RECENT) || '[]'); } catch (e) {}
    if (!recent.length) {
      return [{ _section: 'Tip' }, {
        type: 'action', icon: 'fa-solid fa-magnifying-glass',
        label: 'Start typing to search across the CRM',
        sub: 'Clients · invoices · estimates · projects · tasks · tickets · leads…',
        url: ''
      }];
    }
    return [{ _section: 'Recent' }].concat(recent.slice(0, 6));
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
        '<div class="cmdpal-icon"><i class="' + (r.icon || 'fa-solid fa-circle') + '"></i></div>' +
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
      .then(function (data) {
        if (!Array.isArray(data) || !data.length) {
          renderResults([]);
          return;
        }
        // Group results by type for visual hierarchy
        var groups = {};
        var order = ['client', 'invoice', 'estimate', 'proposal', 'credit_note', 'project', 'task', 'ticket', 'lead', 'contract', 'expense', 'action', 'nav'];
        var labels = {
          client: 'Clients', invoice: 'Invoices', estimate: 'Estimates',
          proposal: 'Proposals', credit_note: 'Credit notes',
          project: 'Projects', task: 'Tasks', ticket: 'Tickets',
          lead: 'Leads', contract: 'Contracts', expense: 'Expenses',
          action: 'Actions', nav: 'Navigation'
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
      renderResults(buildRecent());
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
    if (meta && (key === 'k' || key === 'K')) {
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
