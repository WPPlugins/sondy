(function () {
  'use strict';

  var data = window.powrLocData || {};
  var LOCATIONS = Array.isArray(data.locations) ? data.locations : [];
  var FILTERS = data.filters || {};
  var SIMPLIFIED = !!data.simplified;

  var state = {
    view: 'grid',
    search: '',
    type: null,
    city: null,
    service: null,
    sort: 'name-asc',
    page: 1,
  };

  var FILTER_LABELS = {
    type: 'Locations Type',
    city: 'City/Area',
    service: 'Service Offered',
  };

  var isPrinting = false;
  var printTitleOriginal = null;

  function getDirectoryPrintTitle() {
    var rootEl = root.querySelector ? root.querySelector('.powr-dir-root') : null;
    if (rootEl) {
      var title = (rootEl.getAttribute('data-print-title') || '').trim();
      if (title !== '') {
        return title;
      }
    }
    return 'Our Locations';
  }

  function applyPrintTitle() {
    var title = getDirectoryPrintTitle();
    if (title === '') {
      return;
    }
    if (printTitleOriginal === null) {
      printTitleOriginal = document.title;
    }
    document.title = title;
  }

  function restorePrintTitle() {
    if (printTitleOriginal !== null) {
      document.title = printTitleOriginal;
      printTitleOriginal = null;
    }
  }

  function bindPrintTitle() {
    window.addEventListener('beforeprint', applyPrintTitle);
    window.addEventListener('afterprint', restorePrintTitle);
  }

  var ICONS = {
    pin: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
    phone: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.362 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.338 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
  };

  /** @type {Document|ShadowRoot|Element} */
  var root = document;

  function getRoot() {
    if (window.powrDirShadow && typeof window.powrDirShadow.getRoot === 'function') {
      return window.powrDirShadow.getRoot();
    }
    var host = document.querySelector('.powr-dir-host[data-powr-shadow]');
    if (host && host.shadowRoot) {
      return host.shadowRoot;
    }
    return document;
  }

  function byId(id) {
    return root.getElementById ? root.getElementById(id) : null;
  }

  function qsa(sel) {
    return root.querySelectorAll(sel);
  }

  function escapeHtml(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function unique(arr) {
    return Array.from(new Set(arr.filter(Boolean)));
  }

  function servicesOf(loc) {
    return Array.isArray(loc.services) ? loc.services : [];
  }

  function topServices(loc) {
    return servicesOf(loc).slice(0, 3);
  }

  function digitsOnly(value) {
    return String(value || '').replace(/\D+/g, '');
  }

  function formatPhoneDisplay(value) {
    var digits = digitsOnly(value);
    var national = digits.length === 10 ? digits : (digits.length === 11 && digits.charAt(0) === '1' ? digits.slice(1) : '');
    if (national.length !== 10) {
      return String(value || '').trim();
    }
    return national.slice(0, 3) + '-' + national.slice(3, 6) + '-' + national.slice(6);
  }

  function formatPhoneTel(value) {
    var digits = digitsOnly(value);
    var national = digits.length === 10 ? digits : (digits.length === 11 && digits.charAt(0) === '1' ? digits.slice(1) : '');
    if (national.length !== 10) {
      return digits;
    }
    return '1' + national;
  }

  function phoneMetaHtml(rawPhone) {
    var display = formatPhoneDisplay(rawPhone);
    var tel = formatPhoneTel(rawPhone);
    if (!display) {
      return '<li>' + ICONS.phone + ' </li>';
    }
    if (!tel) {
      return '<li>' + ICONS.phone + ' ' + escapeHtml(display) + '</li>';
    }
    return '<li>' + ICONS.phone + ' <a href="tel:' + escapeHtml(tel) + '">' + escapeHtml(display) + '</a></li>';
  }

  // Keep in sync with Powr_Dir_Directory_Html::location_card() (server-side first render).
  function cardTemplate(loc) {
    var meta =
      '<li>' + ICONS.pin + ' ' + escapeHtml(loc.fullAddress || loc.building || '') + '</li>' +
      phoneMetaHtml(loc.phone);

    var detailUrl = escapeHtml(loc.detailUrl || '#');
    var directionsUrl = escapeHtml(loc.directionsUrl || '#');
    var actions =
      '<a class="pd-btn pd-btn--outline" href="' + detailUrl + '">View Details</a>' +
      '<a class="pd-btn pd-btn--primary" href="' + directionsUrl + '" target="_blank" rel="noopener">Get Directions</a>';

    var allServices = servicesOf(loc);
    var shown = topServices(loc);
    var moreCount = allServices.length - shown.length;
    var specialtyHtml = shown.length
      ? '<p class="location-card__specialty">' +
        escapeHtml(shown.join(', ')) +
        (moreCount > 0
          ? ' <span class="location-card__specialty-more">+' + moreCount + ' more</span>'
          : '') +
        '</p>'
      : '';

    var nameHtml =
      '<h2 class="location-card__name">' +
      (detailUrl !== '#'
        ? '<a href="' + detailUrl + '">' + escapeHtml(loc.name || '') + '</a>'
        : escapeHtml(loc.name || '')) +
      '</h2>' +
      (loc.type
        ? '<p class="location-card__subtitle">' + escapeHtml(loc.type) + '</p>'
        : '') +
      specialtyHtml;

    if (state.view === 'grid') {
      return (
        '<article class="location-card pd-panel location-card--grid">' +
        '<div class="location-card__top">' +
        '<div class="location-card__info">' +
        nameHtml +
        '</div>' +
        '</div>' +
        '<div class="location-card__meta"><ul class="pd-meta-list">' +
        meta +
        '</ul></div>' +
        '<div class="location-card__actions">' +
        actions +
        '</div>' +
        '</article>'
      );
    }

    return (
      '<article class="location-card pd-panel location-card--list">' +
      '<div class="location-card__info">' +
      nameHtml +
      '<div class="location-card__meta"><ul class="pd-meta-list">' +
      meta +
      '</ul></div>' +
      '</div>' +
      '<div class="location-card__divider" aria-hidden="true"></div>' +
      '<div class="location-card__actions">' +
      actions +
      '</div></article>'
    );
  }

  function getFiltered() {
    var q = state.search.toLowerCase();
    return LOCATIONS.filter(function (loc) {
      if (state.type && loc.type !== state.type) {
        return false;
      }
      if (state.city && loc.city !== state.city) {
        return false;
      }
      if (state.service && servicesOf(loc).indexOf(state.service) === -1) {
        return false;
      }
      if (!q) {
        return true;
      }
      var hay = (
        String(loc.name || '') +
        ' ' +
        String(loc.city || '') +
        ' ' +
        String(loc.building || '') +
        ' ' +
        servicesOf(loc).join(' ')
      ).toLowerCase();
      return hay.indexOf(q) !== -1;
    });
  }

  function getSorted(list) {
    var sorted = list.slice();
    if (state.sort === 'name-asc') {
      sorted.sort(function (a, b) {
        return String(a.name || '').localeCompare(String(b.name || ''));
      });
    }
    if (state.sort === 'name-desc') {
      sorted.sort(function (a, b) {
        return String(b.name || '').localeCompare(String(a.name || ''));
      });
    }
    if (state.sort === 'city') {
      sorted.sort(function (a, b) {
        return String(a.city || '').localeCompare(String(b.city || ''));
      });
    }
    return sorted;
  }


  var PAGE_SIZE = 12;
  var DEFAULT_SORT = 'name-asc';
  var URL_KEYS = {
    page: 'pd_page',
    search: 'pd_search',
    type: 'pd_type',
    city: 'pd_city',
    service: 'pd_service',
    sort: 'pd_sort',
  };

  function resetPage() {
    state.page = 1;
  }

  function readStateFromUrl() {
    if (SIMPLIFIED || typeof URLSearchParams === 'undefined') {
      return;
    }
    var params = new URLSearchParams(window.location.search);

    var pageRaw = params.get(URL_KEYS.page);
    if (pageRaw !== null) {
      var page = parseInt(pageRaw, 10);
      if (page >= 1) {
        state.page = page;
      }
    }

    if (params.has(URL_KEYS.search)) {
      state.search = (params.get(URL_KEYS.search) || '').trim();
    }
    if (params.has(URL_KEYS.type)) {
      state.type = params.get(URL_KEYS.type) || null;
    }
    if (params.has(URL_KEYS.city)) {
      state.city = params.get(URL_KEYS.city) || null;
    }
    if (params.has(URL_KEYS.service)) {
      state.service = params.get(URL_KEYS.service) || null;
    }
    if (params.has(URL_KEYS.sort)) {
      var sort = params.get(URL_KEYS.sort) || '';
      if (sort !== '') {
        state.sort = sort;
      }
    }
  }

  function writeStateToUrl() {
    if (SIMPLIFIED || typeof URLSearchParams === 'undefined') {
      return;
    }
    if (!window.history || typeof window.history.replaceState !== 'function') {
      return;
    }

    var url = new URL(window.location.href);
    var params = url.searchParams;

    Object.keys(URL_KEYS).forEach(function (key) {
      params.delete(URL_KEYS[key]);
    });

    if (state.page > 1) {
      params.set(URL_KEYS.page, String(state.page));
    }
    if (state.search) {
      params.set(URL_KEYS.search, state.search);
    }
    if (state.type) {
      params.set(URL_KEYS.type, state.type);
    }
    if (state.city) {
      params.set(URL_KEYS.city, state.city);
    }
    if (state.service) {
      params.set(URL_KEYS.service, state.service);
    }
    if (state.sort && state.sort !== DEFAULT_SORT) {
      params.set(URL_KEYS.sort, state.sort);
    }

    var next = url.pathname + (params.toString() ? '?' + params.toString() : '') + url.hash;
    var current = window.location.pathname + window.location.search + window.location.hash;
    if (next !== current) {
      window.history.replaceState(null, '', next);
    }
  }

  function applyStateToControls() {
    var searchInput = byId('pdSearchInput');
    if (searchInput) {
      searchInput.value = state.search || '';
    }
    var sortSelect = byId('pdSortSelect');
    if (sortSelect && state.sort) {
      sortSelect.value = state.sort;
    }
    syncFilterMenus();
  }

  function hasActiveFilters() {
    return Boolean(state.search || state.type || state.city || state.service);
  }

  function updateClearFiltersBtn() {
    var btn = byId('pdClearFiltersBtn');
    if (!btn) {
      return;
    }
    btn.disabled = !hasActiveFilters();
  }

  function syncFilterMenus() {
    qsa('.pd-select').forEach(function (sel) {
      var key = sel.getAttribute('data-filter');
      var menu = sel.querySelector('.pd-select__menu');
      var controlValue = sel.querySelector('.pd-select__value');
      if (!menu || !controlValue || !key) {
        return;
      }

      var labelPrefix = FILTER_LABELS[key] || '';
      var currentValue = state[key] || '';

      controlValue.textContent = currentValue || labelPrefix;
      menu.querySelectorAll('.pd-select__option').forEach(function (option) {
        var optionValue = option.getAttribute('data-value') || '';
        option.classList.toggle('is-active', optionValue === currentValue);
      });
    });
    updateClearFiltersBtn();
  }

  function clearAllFilters() {
    state.search = '';
    state.type = null;
    state.city = null;
    state.service = null;

    var searchInput = byId('pdSearchInput');
    if (searchInput) {
      searchInput.value = '';
    }

    syncFilterMenus();
    resetPage();
    render();
  }

  function totalPages(count) {
    return Math.max(1, Math.ceil(count / PAGE_SIZE));
  }

  function pageSlice(list) {
    var pages = totalPages(list.length);
    if (state.page > pages) {
      state.page = pages;
    }
    if (state.page < 1) {
      state.page = 1;
    }
    var start = (state.page - 1) * PAGE_SIZE;
    return list.slice(start, start + PAGE_SIZE);
  }

  function renderPagination(total) {
    var nav = byId('pdPagination');
    if (!nav) {
      return;
    }
    var pages = totalPages(total);
    if (total === 0 || pages <= 1) {
      nav.hidden = true;
      nav.innerHTML = '';
      return;
    }
    nav.hidden = false;
    var html = '';
    html +=
      '<button type="button" class="pd-pagination__btn" data-page="prev"' +
      (state.page <= 1 ? ' disabled' : '') +
      '>Prev</button>';
    for (var i = 1; i <= pages; i++) {
      html +=
        '<button type="button" class="pd-pagination__btn' +
        (i === state.page ? ' is-active' : '') +
        '" data-page="' +
        i +
        '">' +
        i +
        '</button>';
    }
    html +=
      '<button type="button" class="pd-pagination__btn" data-page="next"' +
      (state.page >= pages ? ' disabled' : '') +
      '>Next</button>';
    nav.innerHTML = html;
  }

  function initPagination() {
    var nav = byId('pdPagination');
    if (!nav || nav.getAttribute('data-bound') === '1') {
      return;
    }
    nav.setAttribute('data-bound', '1');
    nav.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-page]');
      if (!btn || btn.disabled) {
        return;
      }
      var raw = btn.getAttribute('data-page');
      if (raw === 'prev') {
        state.page = Math.max(1, state.page - 1);
      } else if (raw === 'next') {
        state.page = state.page + 1;
      } else {
        state.page = parseInt(raw, 10) || 1;
      }
      render();
      var resultsEl = byId('pdResults');
      if (resultsEl && typeof resultsEl.scrollIntoView === 'function') {
        resultsEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  }

  function printDirectory() {
    if (isPrinting) {
      return;
    }

    var resultsEl = byId('pdResults');
    if (!resultsEl) {
      applyPrintTitle();
      window.print();
      return;
    }

    var list = SIMPLIFIED ? LOCATIONS.slice() : getSorted(getFiltered());
    if (list.length === 0) {
      applyPrintTitle();
      window.print();
      return;
    }

    isPrinting = true;
    resultsEl.innerHTML = list.map(cardTemplate).join('');
    var nav = byId('pdPagination');
    if (nav) {
      nav.hidden = true;
    }

    var rootEl = root.querySelector ? root.querySelector('.powr-dir-root') : null;
    var hostEl = document.querySelector('.powr-dir-host[data-powr-shadow]');
    if (rootEl) {
      rootEl.classList.add('pd-print-results-only');
    }
    if (hostEl) {
      hostEl.classList.add('pd-print-active');
      document.documentElement.classList.add('pd-print-directory');
    }

    function restoreAfterPrint() {
      window.removeEventListener('afterprint', restoreAfterPrint);
      restorePrintTitle();
      isPrinting = false;
      if (rootEl) {
        rootEl.classList.remove('pd-print-results-only');
      }
      if (hostEl) {
        hostEl.classList.remove('pd-print-active');
        document.documentElement.classList.remove('pd-print-directory');
      }
      render();
    }

    window.addEventListener('afterprint', restoreAfterPrint);
    applyPrintTitle();
    window.print();
  }

  function render() {
    if (isPrinting) {
      return;
    }

    var resultsEl = byId('pdResults');
    var countEl = byId('pdResultsCount');
    if (!resultsEl) {
      return;
    }

    resultsEl.className = 'pd-results pd-results--' + state.view;
    var list = SIMPLIFIED ? LOCATIONS.slice() : getSorted(getFiltered());
    if (countEl) {
      countEl.textContent = String(list.length);
    }

    if (list.length === 0) {
      resultsEl.innerHTML =
        '<div class="pd-empty">' +
        '<p class="pd-empty__title">No locations match those filters</p>' +
        '<p>Try clearing a filter or searching a different city or service.</p>' +
        '</div>';
      if (!SIMPLIFIED) {
        renderPagination(0);
        writeStateToUrl();
      }
      return;
    }

    resultsEl.innerHTML = (SIMPLIFIED ? list : pageSlice(list)).map(cardTemplate).join('');
    if (!SIMPLIFIED) {
      renderPagination(list.length);
      writeStateToUrl();
    }
  }

  function buildMenu(selectEl, options, filterKey, labelPrefix) {
    var menu = selectEl.querySelector('.pd-select__menu');
    var controlValue = selectEl.querySelector('.pd-select__value');
    if (!menu || !controlValue) {
      return;
    }

    menu.innerHTML =
      '<div class="pd-select__option" data-value="">' +
      escapeHtml(labelPrefix) +
      '</div>' +
      options
        .map(function (opt) {
          return (
            '<div class="pd-select__option" data-value="' +
            escapeHtml(opt) +
            '">' +
            escapeHtml(opt) +
            '</div>'
          );
        })
        .join('');

    menu.addEventListener('click', function (e) {
      var opt = e.target.closest('.pd-select__option');
      if (!opt) {
        return;
      }
      var val = opt.getAttribute('data-value') || '';
      state[filterKey] = val || null;
      controlValue.textContent = val ? opt.textContent : labelPrefix;
      menu.querySelectorAll('.pd-select__option').forEach(function (o) {
        o.classList.toggle('is-active', o === opt);
      });
      closeAllSelects();
      resetPage();
      render();
      updateClearFiltersBtn();
    });
  }

  function closeAllSelects() {
    qsa('.pd-select.is-open').forEach(function (s) {
      s.classList.remove('is-open');
    });
  }

  function clickIsInsideSelect(e) {
    var path = typeof e.composedPath === 'function' ? e.composedPath() : [];
    for (var i = 0; i < path.length; i++) {
      var node = path[i];
      if (node && node.classList && node.classList.contains('pd-select')) {
        return true;
      }
    }
    return false;
  }

  function initFilters() {
    var types = unique(
      (FILTERS.types && FILTERS.types.length
        ? FILTERS.types
        : LOCATIONS.map(function (l) {
            return l.type;
          })
      ).slice()
    ).sort();

    var cities = unique(
      (FILTERS.cities && FILTERS.cities.length
        ? FILTERS.cities
        : LOCATIONS.map(function (l) {
            return l.city;
          })
      ).slice()
    ).sort();

    var services = unique(
      (FILTERS.services && FILTERS.services.length
        ? FILTERS.services
        : LOCATIONS.reduce(function (acc, l) {
            return acc.concat(servicesOf(l));
          }, [])
      ).slice()
    ).sort();

    qsa('.pd-select').forEach(function (sel) {
      var key = sel.getAttribute('data-filter');
      if (key === 'type') {
        buildMenu(sel, types, key, 'Locations Type');
      }
      if (key === 'city') {
        buildMenu(sel, cities, key, 'City/Area');
      }
      if (key === 'service') {
        buildMenu(sel, services, key, 'Service Offered');
      }

      var control = sel.querySelector('.pd-select__control');
      if (control) {
        control.addEventListener('click', function (e) {
          var wasOpen = sel.classList.contains('is-open');
          closeAllSelects();
          if (!wasOpen) {
            sel.classList.add('is-open');
          }
          e.stopPropagation();
        });
      }
    });

    document.addEventListener('click', function (e) {
      if (!clickIsInsideSelect(e)) {
        closeAllSelects();
      }
    });
  }

  function initToolbar() {
    qsa('.pd-view-toggle__btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        state.view = btn.getAttribute('data-view') || 'grid';
        qsa('.pd-view-toggle__btn').forEach(function (b) {
          b.classList.toggle('is-active', b === btn);
        });
        resetPage();
        render();
      });
    });

    var sortSelect = byId('pdSortSelect');
    if (sortSelect) {
      sortSelect.addEventListener('change', function (e) {
        state.sort = e.target.value;
        resetPage();
        render();
      });
    }

    var printBtn = byId('pdPrintBtn');
    if (printBtn) {
      printBtn.addEventListener('click', function () {
        printDirectory();
      });
    }

    var searchInput = byId('pdSearchInput');
    if (searchInput) {
      searchInput.addEventListener('input', function (e) {
        state.search = e.target.value.trim();
        resetPage();
        render();
        updateClearFiltersBtn();
      });
    }

    var clearFiltersBtn = byId('pdClearFiltersBtn');
    if (clearFiltersBtn) {
      clearFiltersBtn.addEventListener('click', function () {
        clearAllFilters();
      });
    }

    var clearBtn = byId('pdSearchClear');
    if (clearBtn && searchInput) {
      clearBtn.addEventListener('click', function () {
        searchInput.value = '';
        state.search = '';
        resetPage();
        render();
        updateClearFiltersBtn();
        searchInput.focus();
      });
    }

    var submitBtn = byId('pdSearchSubmit');
    if (submitBtn && searchInput) {
      submitBtn.addEventListener('click', function () {
        state.search = searchInput.value.trim();
        resetPage();
        render();
        updateClearFiltersBtn();
      });
    }
  }

  function boot() {
    root = getRoot();
    if (!byId('pdResults')) {
      return;
    }
    if (!SIMPLIFIED) {
      readStateFromUrl();
      initFilters();
      initToolbar();
      initPagination();
      applyStateToControls();
      updateClearFiltersBtn();
    }
    bindPrintTitle();
    render();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
