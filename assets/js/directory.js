(function () {
  'use strict';

  var data = window.powrDirData || {};
  var PROVIDERS = Array.isArray(data.providers) ? data.providers : [];
  var FILTERS = data.filters || {};
  var SIMPLIFIED = !!data.simplified;

  var state = {
    view: 'grid',
    search: '',
    location: null,
    specialty: null,
    gender: null,
    accepting: null,
    sort: 'last-asc',
    page: 1,
  };

  var FILTER_LABELS = {
    location: 'Locations',
    specialty: 'Choose Specialty',
    gender: 'Provider Gender',
    accepting: 'Accepting New Patients',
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
    return 'Find a Provider';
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
    globe: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 0 20 15.3 15.3 0 0 1 0-20z"/></svg>',
    phone: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.362 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.338 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
    check: '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>',
    video: '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="14" height="12" rx="2"/><polygon points="23 7 16 12 23 17 23 7"/></svg>',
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

  function subtitleSpecialties(p) {
    if (!p) {
      return [];
    }
    if (Object.prototype.hasOwnProperty.call(p, 'primarySpecialty') || Object.prototype.hasOwnProperty.call(p, 'secondarySpecialty')) {
      return [p.primarySpecialty, p.secondarySpecialty]
        .map(function (item) {
          return String(item == null ? '' : item).trim();
        })
        .filter(Boolean);
    }
    return specialtiesOf(p).slice(0, 2);
  }

  function specialtiesOf(p) {
    if (!Array.isArray(p.specialties)) {
      return [];
    }
    return p.specialties
      .map(function (item) {
        return String(item == null ? '' : item).trim();
      })
      .filter(Boolean);
  }

  function languagesOf(p) {
    return Array.isArray(p.languages) ? p.languages : [];
  }

  function lastNameOf(p) {
    var parts = String(p.name || '').trim().split(/\s+/);
    return parts.length ? parts[parts.length - 1] : '';
  }

  function firstNameOf(p) {
    var parts = String(p.name || '').trim().split(/\s+/);
    return parts.length ? parts[0] : '';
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

  function isCdnHeadshot(url) {
    try {
      var parsed = new URL(url, window.location.href);
      var host = parsed.hostname.toLowerCase();
      return parsed.protocol === 'https:' && (host === 'cdn.sondy.io' || host.slice(-13) === '.cdn.sondy.io');
    } catch (error) {
      return false;
    }
  }

  function providerPhoto(p) {
    var photo = String(p.photo || '').trim();
    if (data.cdnHeadshotsOnly && !isCdnHeadshot(photo)) {
      photo = '';
    }
    if (photo !== '' && photo.indexOf('/images/providers/placeholder-') === -1) {
      return photo;
    }
    var placeholders = data.placeholders || {};
    var gender = String(p.gender || '').toLowerCase();
    if (gender === 'female' && placeholders.female) {
      return placeholders.female;
    }
    return placeholders.male || '';
  }

  // Keep in sync with Powr_Dir_Directory_Html::provider_card() (server-side first render).
  function cardTemplate(p, index) {
    var condition = String(p.acceptingCondition || '').trim();
    var badges =
      (p.accepting ? '<span class="pd-badge pd-badge--success">' + ICONS.check + ' Accepting New Patients</span>' : '') +
      (p.accepting && condition ? '<span class="pd-badge pd-badge--neutral">' + escapeHtml(condition) + '</span>' : '') +
      (p.video ? '<span class="pd-badge pd-badge--neutral">' + ICONS.video + ' Telehealth</span>' : '') +
      (Array.isArray(p.customTabs) ? p.customTabs : [])
        .map(function (title) {
          return '<span class="pd-badge pd-badge--pill-outline">' + escapeHtml(title) + '</span>';
        })
        .join('');

    var locationLabel = Array.isArray(p.locations) && p.locations.length
      ? p.locations.map(escapeHtml).join(' &bull; ')
      : escapeHtml(p.location || '');

    var meta =
      '<li>' + ICONS.pin + ' ' + locationLabel + '</li>' +
      '<li>' + ICONS.globe + ' ' + escapeHtml(languagesOf(p).join(', ')) + '</li>' +
      phoneMetaHtml(p.phone);

    var profileUrl = escapeHtml(p.profileUrl || '#');
    var bookingUrl = String(p.bookingUrl || '').trim();
    var actions =
      '<a class="pd-btn pd-btn--outline" href="' + profileUrl + '">View Profile</a>' +
      (bookingUrl
        ? '<a class="pd-btn pd-btn--primary" href="' + escapeHtml(bookingUrl) + '" target="_blank" rel="noopener">Book Appointment</a>'
        : '');

    var photoSrc = providerPhoto(p);
    var altText = String(p.name || '') + (p.credentials ? ', ' + p.credentials : '');
    // First row loads eagerly (LCP); the rest lazily.
    var loading = typeof index === 'number' && index >= 4 ? ' loading="lazy"' : '';
    var photo = photoSrc
      ? '<img class="pd-avatar pd-avatar--sm" src="' + escapeHtml(photoSrc) + '" alt="' + escapeHtml(altText) + '"' + loading + ' decoding="async" width="160" height="200">'
      : '<div class="pd-avatar pd-avatar--sm" aria-hidden="true"></div>';
    if (profileUrl !== '#') {
      // Same markup as Powr_Dir_Directory_Html::photo_link().
      photo = '<a class="provider-card__photo-link" href="' + profileUrl + '" tabindex="-1" aria-hidden="true">' + photo + '</a>';
    }

    var nameInner =
      escapeHtml(p.name || '') +
      ' <span class="provider-card__credentials">' +
      escapeHtml(p.credentials || '') +
      '</span>';
    var specialtyLabels = subtitleSpecialties(p);
    var specialtyHtml = specialtyLabels.length
      ? '<p class="provider-card__specialty">' + escapeHtml(specialtyLabels.join(', ')) + '</p>'
      : '';
    var nameHtml =
      '<h2 class="provider-card__name">' +
      (profileUrl !== '#' ? '<a href="' + profileUrl + '">' + nameInner + '</a>' : nameInner) +
      '</h2>' +
      specialtyHtml;

    if (state.view === 'grid') {
      return (
        '<article class="provider-card pd-panel provider-card--grid">' +
        '<div class="provider-card__top">' +
        photo +
        '<div class="provider-card__info">' +
        nameHtml +
        '<div class="provider-card__badges">' +
        badges +
        '</div>' +
        '</div>' +
        '</div>' +
        '<div class="provider-card__meta"><ul class="pd-meta-list">' +
        meta +
        '</ul></div>' +
        '<div class="provider-card__actions">' +
        actions +
        '</div>' +
        '</article>'
      );
    }

    return (
      '<article class="provider-card pd-panel provider-card--list">' +
      photo +
      '<div class="provider-card__info">' +
      nameHtml +
      '<div class="provider-card__badges">' +
      badges +
      '</div>' +
      '<div class="provider-card__meta"><ul class="pd-meta-list">' +
      meta +
      '</ul></div>' +
      '</div>' +
      '<div class="provider-card__divider" aria-hidden="true"></div>' +
      '<div class="provider-card__actions">' +
      actions +
      '</div></article>'
    );
  }

  function getFiltered() {
    var q = state.search.toLowerCase();
    return PROVIDERS.filter(function (p) {
      if (state.location) {
        var providerLocations = Array.isArray(p.locations) && p.locations.length
          ? p.locations
          : (p.location ? [p.location] : []);
        if (providerLocations.indexOf(state.location) === -1) {
          return false;
        }
      }
      if (state.specialty && specialtiesOf(p).indexOf(state.specialty) === -1) {
        return false;
      }
      if (state.gender && p.gender !== state.gender) {
        return false;
      }
      if (state.accepting === true && !p.accepting) {
        return false;
      }
      if (state.accepting === false && p.accepting) {
        return false;
      }
      if (!q) {
        return true;
      }
      var allLocNames = Array.isArray(p.locations) && p.locations.length
        ? p.locations.join(' ')
        : String(p.location || '');
      var hay = (
        String(p.name || '') +
        ' ' +
        String(p.credentials || '') +
        ' ' +
        specialtiesOf(p).join(' ') +
        ' ' +
        allLocNames +
        ' ' +
        String(p.conditionsTreated || '') +
        ' ' +
        String(p.servicesOffered || '') +
        ' ' +
        String(p.procedures || '')
      ).toLowerCase();
      return hay.indexOf(q) !== -1;
    });
  }

  function getSorted(list) {
    var sorted = list.slice();
    if (state.sort === 'last-asc' || state.sort === 'name-asc') {
      sorted.sort(function (a, b) {
        return lastNameOf(a).localeCompare(lastNameOf(b)) || firstNameOf(a).localeCompare(firstNameOf(b));
      });
    } else if (state.sort === 'last-desc' || state.sort === 'name-desc') {
      sorted.sort(function (a, b) {
        return lastNameOf(b).localeCompare(lastNameOf(a)) || firstNameOf(b).localeCompare(firstNameOf(a));
      });
    } else if (state.sort === 'first-asc') {
      sorted.sort(function (a, b) {
        return firstNameOf(a).localeCompare(firstNameOf(b)) || lastNameOf(a).localeCompare(lastNameOf(b));
      });
    } else if (state.sort === 'first-desc') {
      sorted.sort(function (a, b) {
        return firstNameOf(b).localeCompare(firstNameOf(a)) || lastNameOf(b).localeCompare(lastNameOf(a));
      });
    } else if (state.sort === 'specialty') {
      sorted.sort(function (a, b) {
        var as = specialtiesOf(a)[0] || '';
        var bs = specialtiesOf(b)[0] || '';
        return as.localeCompare(bs);
      });
    }
    return sorted;
  }


  var PAGE_SIZE = 12;
  var DEFAULT_SORT = 'last-asc';
  var URL_KEYS = {
    page: 'pd_page',
    search: 'pd_search',
    location: 'pd_location',
    specialty: 'pd_specialty',
    gender: 'pd_gender',
    accepting: 'pd_accepting',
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
    if (params.has(URL_KEYS.location)) {
      state.location = params.get(URL_KEYS.location) || null;
    }
    if (params.has(URL_KEYS.specialty)) {
      state.specialty = params.get(URL_KEYS.specialty) || null;
    }
    if (params.has(URL_KEYS.gender)) {
      state.gender = params.get(URL_KEYS.gender) || null;
    }
    if (params.has(URL_KEYS.accepting)) {
      var acceptingRaw = params.get(URL_KEYS.accepting);
      if (acceptingRaw === '1' || acceptingRaw === 'Yes') {
        state.accepting = true;
      } else if (acceptingRaw === '0' || acceptingRaw === 'No') {
        state.accepting = false;
      } else {
        state.accepting = null;
      }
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
    if (state.location) {
      params.set(URL_KEYS.location, state.location);
    }
    if (state.specialty) {
      params.set(URL_KEYS.specialty, state.specialty);
    }
    if (state.gender) {
      params.set(URL_KEYS.gender, state.gender);
    }
    if (state.accepting === true) {
      params.set(URL_KEYS.accepting, '1');
    } else if (state.accepting === false) {
      params.set(URL_KEYS.accepting, '0');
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

  function hasActiveFilters() {
    return Boolean(
      state.search ||
      state.location ||
      state.specialty ||
      state.gender ||
      state.accepting !== null
    );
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
      var currentValue = key === 'accepting'
        ? (state.accepting === null ? '' : (state.accepting ? 'Yes' : 'No'))
        : (state[key] || '');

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
    state.location = null;
    state.specialty = null;
    state.gender = null;
    state.accepting = null;

    var searchInput = byId('pdSearchInput');
    if (searchInput) {
      searchInput.value = '';
    }

    syncFilterMenus();
    resetPage();
    render();
  }

  function showPageLoader() {
    if (window.powrDirLoader && typeof window.powrDirLoader.show === 'function') {
      window.powrDirLoader.show();
      return;
    }

    var loader = document.getElementById('pdPageLoader');
    if (loader) {
      loader.classList.add('is-visible');
      loader.setAttribute('aria-hidden', 'false');
    }
  }

  function hidePageLoader() {
    if (window.powrDirLoader && typeof window.powrDirLoader.hide === 'function') {
      window.powrDirLoader.hide();
      return;
    }

    var loader = document.getElementById('pdPageLoader');
    if (loader) {
      loader.classList.remove('is-visible');
      loader.setAttribute('aria-hidden', 'true');
    }
  }

  function waitForImages(container, timeoutMs, done) {
    var finished = false;
    var imgs = container.querySelectorAll('img');
    var pending = imgs.length;
    var timer = null;

    function finish() {
      if (finished) {
        return;
      }
      finished = true;
      if (timer !== null) {
        clearTimeout(timer);
        timer = null;
      }
      done();
    }

    if (pending === 0) {
      finish();
      return;
    }

    timer = setTimeout(finish, timeoutMs);

    imgs.forEach(function (img) {
      function settle() {
        img.removeEventListener('load', settle);
        img.removeEventListener('error', settle);
        pending -= 1;
        if (pending <= 0) {
          finish();
        }
      }

      if (img.complete) {
        settle();
        return;
      }

      img.addEventListener('load', settle);
      img.addEventListener('error', settle);
    });
  }

  function bindProfileNavigation() {
    root.addEventListener('click', function (e) {
      var link = e.target.closest('.provider-card a[href]');
      if (!link || link.getAttribute('href') === '#') {
        return;
      }
      if (e.defaultPrevented) {
        return;
      }
      if (e.button !== 0) {
        return;
      }
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
        return;
      }
      if (link.getAttribute('target') === '_blank') {
        return;
      }
      showPageLoader();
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

    var list = getSorted(getFiltered());
    if (list.length === 0) {
      applyPrintTitle();
      window.print();
      return;
    }

    isPrinting = true;
    showPageLoader();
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
      hidePageLoader();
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
    waitForImages(resultsEl, 3000, function () {
      hidePageLoader();
      window.print();
    });
  }

  function keepServerCards() {
    if (window.powrDirData) {
      return false;
    }
    var resultsEl = byId('pdResults');
    return !!(resultsEl && resultsEl.querySelector('.provider-card'));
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

    if (keepServerCards()) {
      return;
    }

    resultsEl.className = 'pd-results pd-results--' + state.view;
    var list = SIMPLIFIED ? PROVIDERS.slice() : getSorted(getFiltered());
    if (countEl) {
      countEl.textContent = String(list.length);
    }

    if (list.length === 0) {
      resultsEl.innerHTML =
        '<div class="pd-empty">' +
        '<p class="pd-empty__title">No providers match those filters</p>' +
        '<p>Try clearing a filter or searching a different specialty.</p>' +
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

  function optionMarkup(options, labelPrefix) {
    return (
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
        .join('')
    );
  }

  function filterSpecialtyOptions(menu) {
    var input = menu.querySelector('.pd-select__search-input');
    var empty = menu.querySelector('.pd-select__empty');
    if (!input) {
      return;
    }

    var query = input.value.trim().toLowerCase();
    var visible = 0;
    menu.querySelectorAll('.pd-select__option').forEach(function (option) {
      var value = option.getAttribute('data-value') || '';
      var matches =
        query === '' ||
        (value !== '' && option.textContent.toLowerCase().indexOf(query) !== -1);
      option.hidden = !matches;
      if (matches && value !== '') {
        visible += 1;
      }
    });
    if (empty) {
      empty.hidden = query === '' || visible > 0;
    }
  }

  function resetSpecialtySearch(selectEl) {
    var menu = selectEl.querySelector('.pd-select__menu');
    var input = menu && menu.querySelector('.pd-select__search-input');
    if (!input) {
      return;
    }
    input.value = '';
    filterSpecialtyOptions(menu);
  }

  function bindSpecialtySearch(menu, selectOption) {
    var input = menu.querySelector('.pd-select__search-input');
    if (!input) {
      return;
    }

    input.addEventListener('click', function (e) {
      e.stopPropagation();
    });
    input.addEventListener('input', function () {
      filterSpecialtyOptions(menu);
    });
    input.addEventListener('keydown', function (e) {
      e.stopPropagation();
      if (e.key === 'Escape') {
        e.preventDefault();
        closeAllSelects();
        return;
      }
      if (e.key !== 'Enter') {
        return;
      }
      e.preventDefault();
      var match = null;
      menu.querySelectorAll('.pd-select__option').forEach(function (option) {
        if (match || option.hidden || (option.getAttribute('data-value') || '') === '') {
          return;
        }
        match = option;
      });
      if (match) {
        selectOption(match);
      }
    });
  }

  function buildMenu(selectEl, options, filterKey, labelPrefix) {
    var menu = selectEl.querySelector('.pd-select__menu');
    var controlValue = selectEl.querySelector('.pd-select__value');
    if (!menu || !controlValue) {
      return;
    }

    var optionHtml = optionMarkup(options, labelPrefix);
    var searchable = filterKey === 'specialty';
    if (searchable) {
      menu.classList.add('pd-select__menu--searchable');
      menu.innerHTML =
        '<div class="pd-select__search">' +
        '<input class="pd-select__search-input" type="search" placeholder="Search specialties" aria-label="Search specialties" autocomplete="off" />' +
        '</div>' +
        '<div class="pd-select__options">' +
        optionHtml +
        '</div>' +
        '<div class="pd-select__empty" hidden>No specialties found</div>';
    } else {
      menu.innerHTML = optionHtml;
    }

    function selectOption(opt) {
      var val = opt.getAttribute('data-value') || '';
      if (filterKey === 'accepting') {
        state.accepting = val === '' ? null : val === 'Yes';
      } else {
        state[filterKey] = val || null;
      }
      controlValue.textContent = val ? opt.textContent : labelPrefix;
      menu.querySelectorAll('.pd-select__option').forEach(function (o) {
        o.classList.toggle('is-active', o === opt);
      });
      closeAllSelects();
      resetPage();
      render();
      updateClearFiltersBtn();
    }

    menu.addEventListener('click', function (e) {
      var opt = e.target.closest('.pd-select__option');
      if (!opt || opt.hidden) {
        return;
      }
      selectOption(opt);
    });

    if (searchable) {
      bindSpecialtySearch(menu, selectOption);
    }
  }

  function closeAllSelects() {
    qsa('.pd-select.is-open').forEach(function (s) {
      s.classList.remove('is-open');
      resetSpecialtySearch(s);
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
    var specialties = unique(
      (FILTERS.specialties && FILTERS.specialties.length
        ? FILTERS.specialties
        : PROVIDERS.reduce(function (acc, p) {
            return acc.concat(specialtiesOf(p));
          }, [])
      ).slice()
    ).sort();

    var locations = unique(
      (FILTERS.locations && FILTERS.locations.length
        ? FILTERS.locations
        : PROVIDERS.reduce(function (acc, p) {
            if (Array.isArray(p.locations) && p.locations.length) {
              return acc.concat(p.locations);
            }
            if (p.location) {
              acc.push(p.location);
            }
            return acc;
          }, [])
      ).slice()
    ).sort();

    var genders = unique(
      (FILTERS.genders && FILTERS.genders.length
        ? FILTERS.genders
        : PROVIDERS.map(function (p) {
            return p.gender;
          })
      ).slice()
    ).sort();

    qsa('.pd-select').forEach(function (sel) {
      var key = sel.getAttribute('data-filter');
      if (key === 'location') {
        buildMenu(sel, locations, key, 'Locations');
      }
      if (key === 'specialty') {
        buildMenu(sel, specialties, key, 'Choose Specialty');
      }
      if (key === 'gender') {
        buildMenu(sel, genders, key, 'Provider Gender');
      }
      if (key === 'accepting') {
        buildMenu(sel, ['Yes', 'No'], key, 'Accepting New Patients');
      }

      var control = sel.querySelector('.pd-select__control');
      if (control) {
        control.addEventListener('click', function (e) {
          var wasOpen = sel.classList.contains('is-open');
          closeAllSelects();
          if (!wasOpen) {
            sel.classList.add('is-open');
            var searchInput = sel.querySelector('.pd-select__search-input');
            if (searchInput) {
              searchInput.focus();
            }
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

    syncFilterMenus();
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

    var clearFiltersBtn = byId('pdClearFiltersBtn');
    if (clearFiltersBtn) {
      clearFiltersBtn.addEventListener('click', function () {
        clearAllFilters();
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
      });
    }
  }

  function boot() {
    root = getRoot();
    if (!byId('pdResults')) {
      return;
    }
    if (keepServerCards()) {
      bindProfileNavigation();
      bindPrintTitle();
      return;
    }
    if (!SIMPLIFIED) {
      readStateFromUrl();
      initFilters();
      initToolbar();
      initPagination();
      applyStateToControls();
    }
    bindProfileNavigation();
    bindPrintTitle();
    render();
  }

  window.addEventListener('pageshow', function () {
    hidePageLoader();
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
