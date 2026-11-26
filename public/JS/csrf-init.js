(() => {
  const SHORT_CACHE_TTL_MS = 3000;
  const DEFAULT_POLLER_MIN_MS = 5000;
  const DEFAULT_POLLER_MAX_MS = 25000;

  function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && meta.getAttribute('content')) {
      return meta.getAttribute('content');
    }
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
  }

  const originalFetch = window.fetch;
  if (typeof originalFetch === 'function') {
    const inFlightGets = new Map();
    const shortGetCache = new Map();
    const activeBgControllers = new Set();

    window.uniempleoAbortBackground = () => {
      activeBgControllers.forEach((ctrl) => {
        try { ctrl.abort(); } catch { /* noop */ }
      });
      activeBgControllers.clear();
    };

    window.uniempleoCreateSmartPoller = (taskFn, opts = {}) => {
      const minMs = opts.minMs || DEFAULT_POLLER_MIN_MS;
      const maxMs = opts.maxMs || DEFAULT_POLLER_MAX_MS;
      let timerId = null;
      let running = false;
      let inFlight = false;
      let delay = minMs;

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
          .then(() => taskFn())
          .then((hasChanges) => {
            inFlight = false;
            delay = hasChanges ? minMs : Math.min(maxMs, Math.round(delay * 1.6));
            scheduleNext();
          })
          .catch(() => {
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

      return { start, stop, reset };
    };

    function isCacheableGet(url) {
      if (!url) return false;
      if (url.includes('register_view=')) return false;
      if (url.includes('mensajes.php') || url.includes('/api/mensajes')) return false;
      return true;
    }

    window.fetch = function (input, init) {
      const opts = init ? { ...init } : {};
      const isBackground = Boolean(opts.background);
      delete opts.background;

      if (typeof input === 'string') {
        if (input.startsWith('../PHP/')) {
          input = '/PHP/' + input.slice(7);
        } else if (input.startsWith('./PHP/')) {
          input = '/PHP/' + input.slice(6);
        }
      }

      const url = typeof input === 'string' ? input : (input && input.url ? input.url : '');
      const method = (opts.method || 'GET').toUpperCase();

      if (method !== 'GET' && method !== 'HEAD') {
        shortGetCache.clear();
        window.uniempleoAbortBackground();
        const headers = new Headers(opts.headers || {});
        const token = getCsrfToken();
        if (token && !headers.has('X-CSRF-TOKEN')) {
          headers.set('X-CSRF-TOKEN', token);
        }
        if (!headers.has('X-Requested-With')) {
          headers.set('X-Requested-With', 'XMLHttpRequest');
        }
        opts.headers = headers;
      }

      if (!opts.credentials) {
        opts.credentials = 'same-origin';
      }

      let bgController = null;
      if (isBackground && !opts.signal && typeof AbortController === 'function') {
        bgController = new AbortController();
        opts.signal = bgController.signal;
        activeBgControllers.add(bgController);
      }

      if (method === 'GET' && isCacheableGet(url)) {
        const now = Date.now();
        const cached = shortGetCache.get(url);
        if (cached && cached.expiresAt > now) {
          if (bgController) activeBgControllers.delete(bgController);
          return Promise.resolve(cached.response.clone());
        }

        if (inFlightGets.has(url)) {
          if (bgController) activeBgControllers.delete(bgController);
          return inFlightGets.get(url).then((resp) => resp.clone());
        }

        const reqPromise = originalFetch.call(this, input, opts).then((resp) => {
          inFlightGets.delete(url);
          if (bgController) activeBgControllers.delete(bgController);
          if (resp && resp.ok) {
            shortGetCache.set(url, {
              response: resp.clone(),
              expiresAt: Date.now() + SHORT_CACHE_TTL_MS
            });
          }
          return resp;
        }, (err) => {
          inFlightGets.delete(url);
          if (bgController) activeBgControllers.delete(bgController);
          throw err;
        });

        inFlightGets.set(url, reqPromise);
        return reqPromise.then((resp) => resp.clone());
      }

      const directPromise = originalFetch.call(this, input, opts);
      if (bgController) {
        directPromise.then(
          () => activeBgControllers.delete(bgController),
          () => activeBgControllers.delete(bgController)
        );
      }
      return directPromise;
    };
  }

  window.uniempleoHandleError = (err, fallbackMsg = 'No se pudo completar la operación. Verifica tu conexión.') => {
    if (err && err.name === 'AbortError') return;
    if (typeof window.uniempleoToast === 'function') {
      window.uniempleoToast(fallbackMsg, 'error');
    }
  };

  window.uniempleoLogout = () => {
    fetch('/logout', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { Accept: 'application/json' }
    })
      .then((r) => r.json())
      .then((d) => {
        window.location.href = (d && d.redirect) ? d.redirect : '/uniempleo-login.html';
      })
      .catch(() => {
        window.location.href = '/uniempleo-login.html';
      });
  };
})();
