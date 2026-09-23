(function () {
  'use strict';

  /** @type {Document|ShadowRoot|Element} */
  var root = document;
  var lastFocus = null;
  var isOpen = false;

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

  function bindBack() {
    var backBtn = byId('pdBackBtn');
    if (!backBtn || backBtn.getAttribute('data-bound') === '1') {
      return;
    }
    backBtn.setAttribute('data-bound', '1');
    backBtn.addEventListener('click', function () {
      var fallback = backBtn.getAttribute('data-fallback') || '/';
      if (document.referrer && document.referrer.indexOf(window.location.origin) === 0) {
        window.history.back();
        return;
      }
      window.location.href = fallback;
    });
  }

  function getProviderPrintTitle() {
    var nameEl = root.querySelector ? root.querySelector('.pd-profile-hero__name > span:first-child') : null;
    if (nameEl) {
      var name = nameEl.textContent.trim();
      if (name !== '') {
        return name;
      }
    }
    return '';
  }

  function bindPrint() {
    var printBtn = byId('pdProfilePrintBtn');
    if (!printBtn || printBtn.getAttribute('data-bound') === '1') {
      return;
    }
    printBtn.setAttribute('data-bound', '1');
    printBtn.addEventListener('click', function () {
      var originalTitle = document.title;
      var printTitle = getProviderPrintTitle();
      if (printTitle !== '') {
        document.title = printTitle;
      }

      var rootEl = root.querySelector ? root.querySelector('.powr-dir-root') : null;
      var hostEl = document.querySelector('.powr-dir-host[data-powr-shadow]');
      if (rootEl) {
        rootEl.classList.add('pd-print-root-only');
      }
      if (hostEl) {
        hostEl.classList.add('pd-print-active');
        document.documentElement.classList.add('pd-print-detail');
      }

      function restoreAfterPrint() {
        window.removeEventListener('afterprint', restoreAfterPrint);
        document.title = originalTitle;
        if (rootEl) {
          rootEl.classList.remove('pd-print-root-only');
        }
        if (hostEl) {
          hostEl.classList.remove('pd-print-active');
          document.documentElement.classList.remove('pd-print-detail');
        }
      }

      window.addEventListener('afterprint', restoreAfterPrint);
      window.print();
    });
  }

  function buildPlayer(embedUrl, isFile) {
    if (isFile) {
      var video = document.createElement('video');
      video.src = embedUrl;
      video.controls = true;
      video.autoplay = true;
      video.setAttribute('playsinline', '');
      video.setAttribute('controls', '');
      return video;
    }

    var iframe = document.createElement('iframe');
    iframe.src = embedUrl;
    iframe.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture');
    iframe.setAttribute('allowfullscreen', '');
    iframe.setAttribute('title', 'Video Introduction');
    iframe.setAttribute('frameborder', '0');
    return iframe;
  }

  function closeModal() {
    var modal = byId('pdVideoModal');
    var frame = byId('pdVideoFrame');
    if (!modal) {
      return;
    }
    isOpen = false;
    modal.classList.remove('is-open');
    modal.setAttribute('hidden', '');
    if (frame) {
      frame.innerHTML = '';
    }
    document.documentElement.style.overflow = '';
    document.body.style.overflow = '';
    if (lastFocus && typeof lastFocus.focus === 'function') {
      lastFocus.focus();
    }
  }

  function openModal(trigger) {
    var modal = byId('pdVideoModal');
    var frame = byId('pdVideoFrame');
    var closeBtn = byId('pdVideoClose');
    if (!modal || !frame) {
      return;
    }

    var embedUrl = trigger.getAttribute('data-embed') || '';
    var isFile = trigger.getAttribute('data-file') === '1';
    if (!embedUrl) {
      return;
    }

    lastFocus = trigger;
    frame.innerHTML = '';
    frame.appendChild(buildPlayer(embedUrl, isFile));
    modal.removeAttribute('hidden');
    modal.classList.add('is-open');
    isOpen = true;
    document.documentElement.style.overflow = 'hidden';
    document.body.style.overflow = 'hidden';
    if (closeBtn && typeof closeBtn.focus === 'function') {
      closeBtn.focus();
    }
  }

  function bindVideo() {
    var videoBtn = byId('pdVideoBtn');
    var modal = byId('pdVideoModal');
    var closeBtn = byId('pdVideoClose');
    if (!videoBtn || !modal || videoBtn.getAttribute('data-bound') === '1') {
      return;
    }
    videoBtn.setAttribute('data-bound', '1');

    videoBtn.addEventListener('click', function () {
      openModal(videoBtn);
    });

    if (closeBtn) {
      closeBtn.addEventListener('click', closeModal);
    }

    modal.addEventListener('click', function (e) {
      if (e.target === modal) {
        closeModal();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && isOpen) {
        closeModal();
      }
    });
  }

  function waitForImages(container, timeoutMs, done) {
    var finished = false;
    var imgs = container && container.querySelectorAll ? container.querySelectorAll('img') : [];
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

    Array.prototype.forEach.call(imgs, function (img) {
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

  function hideLoader() {
    if (window.powrDirLoader && typeof window.powrDirLoader.hide === 'function') {
      window.powrDirLoader.hide();
    }
  }

  function hideWhenReady() {
    var hidden = false;

    function done() {
      if (hidden) {
        return;
      }
      hidden = true;
      hideLoader();
    }

    var hardTimer = setTimeout(done, 8000);

    function afterStyled() {
      waitForImages(root, 8000, function () {
        clearTimeout(hardTimer);
        done();
      });
    }

    if (window.powrDirLoader && typeof window.powrDirLoader.whenStyled === 'function') {
      window.powrDirLoader.whenStyled(afterStyled);
    } else {
      afterStyled();
    }

    window.addEventListener('load', function () {
      if (window.powrDirLoader && typeof window.powrDirLoader.whenStyled === 'function') {
        window.powrDirLoader.whenStyled(function () {
          waitForImages(root, 3000, function () {
            clearTimeout(hardTimer);
            done();
          });
        });
        return;
      }
      clearTimeout(hardTimer);
      done();
    });
  }

  function setPageTitleFromProvider() {
    var printTitle = getProviderPrintTitle();
    if (printTitle !== '') {
      document.title = printTitle;
    }
  }

  function boot() {
    root = getRoot();
    setPageTitleFromProvider();
    bindBack();
    bindPrint();
    bindVideo();
    hideWhenReady();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
