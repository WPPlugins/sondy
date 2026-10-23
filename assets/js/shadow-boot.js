/**
 * Mount each [data-powr-shadow] host into an open Shadow DOM and inject CSS links + theme vars.
 */
(function () {
  'use strict';

  var HEX_RE = /^#(?:[0-9a-fA-F]{3}){1,2}$/;

  function parseCssList(host) {
    return String(host.getAttribute('data-css') || '')
      .split(',')
      .map(function (s) {
        return s.trim();
      })
      .filter(Boolean);
  }

  function parseTheme(host) {
    var raw = host.getAttribute('data-theme');
    if (!raw) {
      return null;
    }
    try {
      var parsed = JSON.parse(raw);
      return parsed && typeof parsed === 'object' ? parsed : null;
    } catch (e) {
      return null;
    }
  }

  function isHex(value) {
    return typeof value === 'string' && HEX_RE.test(value.trim());
  }

  function expandHex(hex) {
    var h = hex.trim();
    if (h.length === 4) {
      return (
        '#' +
        h.charAt(1) +
        h.charAt(1) +
        h.charAt(2) +
        h.charAt(2) +
        h.charAt(3) +
        h.charAt(3)
      );
    }
    return h;
  }

  function hexToRgb(hex) {
    var h = expandHex(hex).slice(1);
    return {
      r: parseInt(h.slice(0, 2), 16),
      g: parseInt(h.slice(2, 4), 16),
      b: parseInt(h.slice(4, 6), 16),
    };
  }

  function rgbToHex(r, g, b) {
    return (
      '#' +
      [r, g, b]
        .map(function (n) {
          var v = Math.max(0, Math.min(255, Math.round(n))).toString(16);
          return v.length === 1 ? '0' + v : v;
        })
        .join('')
    );
  }

  /** Mix hex toward another hex by t (0–1). */
  function mixHex(hex, toward, t) {
    var a = hexToRgb(hex);
    var b = hexToRgb(toward);
    return rgbToHex(
      a.r + (b.r - a.r) * t,
      a.g + (b.g - a.g) * t,
      a.b + (b.b - a.b) * t
    );
  }

  function withAlpha(hex, alphaByte) {
    return expandHex(hex) + alphaByte;
  }

  /**
   * Company Profile colors → plugin tokens:
   * primary (Buttons · CTAs)  → --pd-color-orange*
   * secondary (Badges · Links) → --pd-color-teal*
   * Navy/ink stays at default unless accent is used as optional override (unused).
   * Must target both :host and .powr-dir-root.
   */
  function injectTheme(shadow, theme) {
    if (!theme || !theme.colors) {
      return;
    }
    var colors = theme.colors;
    var lines = [];

    if (isHex(colors.primary)) {
      var orange = expandHex(colors.primary.trim());
      lines.push('--pd-color-orange: ' + orange + ';');
      lines.push('--pd-color-orange-dark: ' + mixHex(orange, '#000000', 0.12) + ';');
      lines.push('--pd-color-orange-10: ' + withAlpha(orange, '1a') + ';');
      lines.push('--pd-color-orange-tint: ' + mixHex(orange, '#ffffff', 0.88) + ';');
      lines.push('--pd-color-orange-tint-2: ' + mixHex(orange, '#ffffff', 0.92) + ';');
    }
    if (isHex(colors.secondary)) {
      var teal = expandHex(colors.secondary.trim());
      lines.push('--pd-color-teal: ' + teal + ';');
      lines.push('--pd-color-teal-10: ' + withAlpha(teal, '1a') + ';');
      lines.push('--pd-color-teal-dark: ' + mixHex(teal, '#000000', 0.15) + ';');
      lines.push('--pd-color-teal-tint: ' + mixHex(teal, '#ffffff', 0.88) + ';');
    }

    if (lines.length === 0) {
      return;
    }

    var style = document.createElement('style');
    style.textContent =
      ':host, .powr-dir-root {\n  ' + lines.join('\n  ') + '\n}';
    shadow.appendChild(style);
  }

  function mount(host) {
    if (!host || !host.getAttribute) {
      return null;
    }

    if (host.shadowRoot) {
      host.setAttribute('data-powr-ready', '1');
      return host.shadowRoot;
    }

    var shadow = host.attachShadow({ mode: 'open' });

    parseCssList(host).forEach(function (href) {
      var link = document.createElement('link');
      link.rel = 'stylesheet';
      link.href = href;
      shadow.appendChild(link);
    });

    injectTheme(shadow, parseTheme(host));

    // Copy (not move) the server-rendered markup into the shadow root. The
    // originals stay in the document but are not rendered (the shadow root has
    // no <slot>), so SEO/audit tools reading document headings and text still
    // see the content, while the visible copy keeps the isolated CSS.
    Array.prototype.forEach.call(host.childNodes, function (node) {
      shadow.appendChild(node.cloneNode(true));
    });

    // Unrendered iframes (maps) would otherwise load a second time.
    Array.prototype.forEach.call(host.querySelectorAll('iframe'), function (frame) {
      frame.removeAttribute('src');
    });

    host.setAttribute('data-powr-ready', '1');
    return shadow;
  }

  function boot() {
    document.querySelectorAll('[data-powr-shadow]').forEach(mount);
  }

  function getLoader() {
    return document.getElementById('pdPageLoader');
  }

  function showLoader() {
    var loader = getLoader();
    if (!loader) {
      return;
    }
    loader.classList.add('is-visible');
    loader.setAttribute('aria-hidden', 'false');
  }

  function hideLoader() {
    var loader = getLoader();
    if (!loader) {
      return;
    }
    loader.classList.remove('is-visible');
    loader.setAttribute('aria-hidden', 'true');
  }

  function whenHostReady(host, done) {
    if (host.getAttribute('data-powr-ready') === '1') {
      done();
      return;
    }

    var observer = new MutationObserver(function () {
      if (host.getAttribute('data-powr-ready') === '1') {
        observer.disconnect();
        done();
      }
    });
    observer.observe(host, { attributes: true, attributeFilter: ['data-powr-ready'] });
  }

  function whenSheetsReady(shadow, done) {
    if (!shadow) {
      done();
      return;
    }

    var links = Array.prototype.slice.call(shadow.querySelectorAll('link[rel="stylesheet"]'));
    var pending = links.length;
    var finished = false;

    function finish() {
      if (finished) {
        return;
      }
      finished = true;
      done();
    }

    if (pending === 0) {
      finish();
      return;
    }

    links.forEach(function (link) {
      function settle() {
        link.removeEventListener('load', settle);
        link.removeEventListener('error', settle);
        pending -= 1;
        if (pending <= 0) {
          finish();
        }
      }

      try {
        if (link.sheet) {
          settle();
          return;
        }
      } catch (e) {
        // Cross-origin or not yet available — wait for load/error.
      }

      link.addEventListener('load', settle);
      link.addEventListener('error', settle);
    });
  }

  function whenStyled(callback) {
    var host = document.querySelector('.powr-dir-host[data-powr-shadow]');
    if (!host) {
      callback();
      return;
    }

    whenHostReady(host, function () {
      whenSheetsReady(host.shadowRoot, callback);
    });
  }

  window.powrDirShadow = {
    mount: mount,
    getRoot: function (host) {
      if (!host) {
        host = document.querySelector('.powr-dir-host[data-powr-shadow]');
      }
      if (!host) {
        return document;
      }
      return mount(host) || host;
    },
  };

  window.powrDirLoader = {
    show: showLoader,
    hide: hideLoader,
    whenStyled: whenStyled,
  };

  window.addEventListener('pageshow', function (event) {
    if (event.persisted) {
      hideLoader();
    }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
