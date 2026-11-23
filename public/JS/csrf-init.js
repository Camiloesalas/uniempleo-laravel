(function () {
  function getCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && meta.getAttribute('content')) {
      return meta.getAttribute('content');
    }
    var match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
  }

  var originalFetch = window.fetch;
  if (typeof originalFetch === 'function') {
    var inFlightGets = new Map();
    var shortGetCache = new Map();
    var activeBgControllers = new Set();
    var SHORT_CACHE_TTL_MS = 3000;

    window.uniempleoAbortBackground = function () {
      activeBgControllers.forEach(function (ctrl) {
        try { ctrl.abort(); } catch (_) {}
      });
      activeBgControllers.clear();
    };

    window.uniempleoCreateSmartPoller = function (taskFn, opts) {
      opts = opts || {};
      var minMs = opts.minMs || 5000;
      var maxMs = opts.maxMs || 25000;
      var timerId = null;
      var running = false;
      var inFlight = false;
      var delay = minMs;

      function scheduleNext() {
        if (!running) return;
        clearTimeout(timerId);
        timerId = setTimeout(tick, delay);
      }

      function tick() {
        if (!running) return;
        if (document.hidden) {
          scheduleNext();
          return;
        }
        if (typeof opts.isActive === 'function' && !opts.isActive()) {
          stop();
          return;
        }
        if (inFlight) {
          scheduleNext();
          return;
        }
        inFlight = true;
        Promise.resolve()
          .then(function () { return taskFn(); })
          .then(function (hasChanges) {
            inFlight = false;
            delay = hasChanges ? minMs : Math.min(maxMs, Math.round(delay * 1.6));
            scheduleNext();
          })
          .catch(function () {
            inFlight = false;
            delay = Math.min(maxMs, Math.round(delay * 1.6));
            scheduleNext();
          });
      }

      function start() {
        stop();
        running = true;
        delay = minMs;
        scheduleNext();
      }

      function stop() {
        running = false;
        clearTimeout(timerId);
        timerId = null;
      }

      function reset() {
        delay = minMs;
        if (running) scheduleNext();
      }

      return { start: start, stop: stop, reset: reset };
    };

    function isCacheableGet(url) {
      if (!url) return false;
      if (url.indexOf('register_view=') !== -1) return false;
      if (url.indexOf('mensajes.php') !== -1 || url.indexOf('/api/mensajes') !== -1) return false;
      return true;
    }

    window.fetch = function (input, init) {
      init = init ? Object.assign({}, init) : {};
      var isBackground = Boolean(init.background);
      delete init.background;

      if (typeof input === 'string') {
        if (input.indexOf('../PHP/') === 0) {
          input = '/PHP/' + input.slice(7);
        } else if (input.indexOf('./PHP/') === 0) {
          input = '/PHP/' + input.slice(6);
        }
      }

      var url = typeof input === 'string' ? input : (input && input.url ? input.url : '');
      var method = (init.method || 'GET').toUpperCase();

      if (method !== 'GET' && method !== 'HEAD') {
        shortGetCache.clear();
        window.uniempleoAbortBackground();
        var headers = new Headers(init.headers || {});
        var token = getCsrfToken();
        if (token && !headers.has('X-CSRF-TOKEN')) {
          headers.set('X-CSRF-TOKEN', token);
        }
        if (!headers.has('X-Requested-With')) {
          headers.set('X-Requested-With', 'XMLHttpRequest');
        }
        init.headers = headers;
      }

      if (!init.credentials) {
        init.credentials = 'same-origin';
      }

      var bgController = null;
      if (isBackground && !init.signal && typeof AbortController === 'function') {
        bgController = new AbortController();
        init.signal = bgController.signal;
        activeBgControllers.add(bgController);
      }

      if (method === 'GET' && isCacheableGet(url)) {
        var now = Date.now();
        var cached = shortGetCache.get(url);
        if (cached && cached.expiresAt > now) {
          if (bgController) activeBgControllers.delete(bgController);
          return Promise.resolve(cached.response.clone());
        }

        if (inFlightGets.has(url)) {
          if (bgController) activeBgControllers.delete(bgController);
          return inFlightGets.get(url).then(function (resp) {
            return resp.clone();
          });
        }

        var reqPromise = originalFetch.call(this, input, init).then(function (resp) {
          inFlightGets.delete(url);
          if (bgController) activeBgControllers.delete(bgController);
          if (resp && resp.ok) {
            shortGetCache.set(url, {
              response: resp.clone(),
              expiresAt: Date.now() + SHORT_CACHE_TTL_MS
            });
          }
          return resp;
        }, function (err) {
          inFlightGets.delete(url);
          if (bgController) activeBgControllers.delete(bgController);
          throw err;
        });

        inFlightGets.set(url, reqPromise);
        return reqPromise.then(function (resp) {
          return resp.clone();
        });
      }

      var directPromise = originalFetch.call(this, input, init);
      if (bgController) {
        directPromise.then(function () {
          activeBgControllers.delete(bgController);
        }, function () {
          activeBgControllers.delete(bgController);
        });
      }
      return directPromise;
    };
  }

  window.uniempleoLogout = function () {
    fetch('/logout', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json' }
    })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        window.location.href = (d && d.redirect) ? d.redirect : '/uniempleo-login.html';
      })
      .catch(function () {
        window.location.href = '/uniempleo-login.html';
      });
  };
})();

