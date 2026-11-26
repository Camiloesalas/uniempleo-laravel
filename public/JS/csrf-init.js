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

  // ── Sistema global de Notificaciones Toast y Modal de Confirmación ──
  function ensureUiStyles() {
    if (document.getElementById('uniempleo-ui-styles')) return;
    var style = document.createElement('style');
    style.id = 'uniempleo-ui-styles';
    style.textContent = [
      '.ue-toast-stack{position:fixed;top:20px;right:20px;z-index:10050;display:flex;flex-direction:column;gap:10px;max-width:380px;width:calc(100vw - 32px);pointer-events:none}',
      '.ue-toast{pointer-events:auto;display:flex;align-items:flex-start;gap:11px;padding:13px 15px;border-radius:12px;background:#111827;border:1px solid rgba(201,168,76,.32);color:#e8edf8;font-family:"Sora",system-ui,-apple-system,sans-serif;font-size:13px;line-height:1.45;box-shadow:0 16px 40px rgba(0,0,0,.5);opacity:0;transform:translateX(18px);transition:opacity .22s ease,transform .22s ease}',
      '.ue-toast.show{opacity:1;transform:translateX(0)}',
      '.ue-toast.hide{opacity:0;transform:translateX(18px)}',
      '.ue-toast-ico{width:20px;height:20px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:1px}',
      '.ue-toast-ico svg{width:13px;height:13px;fill:none;stroke:currentColor;stroke-width:2.4;stroke-linecap:round;stroke-linejoin:round}',
      '.ue-toast.success{border-color:rgba(34,197,94,.42)}.ue-toast.success .ue-toast-ico{background:rgba(34,197,94,.16);color:#4ade80}',
      '.ue-toast.error{border-color:rgba(239,68,68,.45)}.ue-toast.error .ue-toast-ico{background:rgba(239,68,68,.16);color:#f87171}',
      '.ue-toast.warning{border-color:rgba(245,158,11,.45)}.ue-toast.warning .ue-toast-ico{background:rgba(245,158,11,.16);color:#fbbf24}',
      '.ue-toast.info{border-color:rgba(201,168,76,.4)}.ue-toast.info .ue-toast-ico{background:rgba(201,168,76,.16);color:#e2c26b}',
      '.ue-toast-msg{flex:1;word-break:break-word}',
      '.ue-toast-close{background:none;border:none;color:#8a94a6;cursor:pointer;font-size:15px;line-height:1;padding:0 2px;margin-left:4px}',
      '.ue-toast-close:hover{color:#fff}',
      '.ue-confirm-overlay{position:fixed;inset:0;z-index:10060;background:rgba(5,8,16,.78);backdrop-filter:blur(6px);display:flex;align-items:center;justify-content:center;padding:18px;opacity:0;transition:opacity .18s ease}',
      '.ue-confirm-overlay.show{opacity:1}',
      '.ue-confirm-card{background:#111827;border:1px solid rgba(201,168,76,.32);border-radius:16px;width:100%;max-width:420px;padding:22px 24px;color:#e8edf8;font-family:"Sora",system-ui,-apple-system,sans-serif;box-shadow:0 24px 70px rgba(0,0,0,.65);transform:scale(.96);transition:transform .18s ease}',
      '.ue-confirm-overlay.show .ue-confirm-card{transform:scale(1)}',
      '.ue-confirm-title{font-size:16px;font-weight:700;margin:0 0 8px;color:#fff}',
      '.ue-confirm-msg{font-size:13px;line-height:1.55;color:#9ca3af;margin:0 0 20px}',
      '.ue-confirm-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap}',
      '.ue-confirm-btn{padding:9px 16px;border-radius:9px;font-family:inherit;font-size:12.5px;font-weight:600;cursor:pointer;border:1px solid transparent;transition:opacity .15s ease,transform .15s ease}',
      '.ue-confirm-btn:hover{opacity:.92;transform:translateY(-1px)}',
      '.ue-confirm-cancel{background:rgba(255,255,255,.06);border-color:rgba(255,255,255,.12);color:#e8edf8}',
      '.ue-confirm-ok{background:linear-gradient(135deg,#c9a84c,#e2c26b);color:#0b0f1a;font-weight:700}',
      '.ue-confirm-ok.danger{background:linear-gradient(135deg,#dc2626,#ef4444);color:#fff}',
      '@media(max-width:600px){.ue-toast-stack{top:12px;right:12px;left:12px;width:auto;max-width:none}}'
    ].join('');
    document.head.appendChild(style);
  }

  function inferToastType(msg) {
    var s = String(msg || '').toLowerCase();
    if (s.indexOf('✅') !== -1 || s.indexOf('exitos') !== -1 || s.indexOf('guardad') !== -1 || s.indexOf('actualizad') !== -1 || s.indexOf('publicad') !== -1 || s.indexOf('enviada') !== -1 || s.indexOf('eliminad') !== -1) {
      return 'success';
    }
    if (s.indexOf('error') !== -1 || s.indexOf('no se pudo') !== -1 || s.indexOf('inválid') !== -1 || s.indexOf('obligator') !== -1 || s.indexOf('no seleccionada') !== -1) {
      return 'error';
    }
    return 'info';
  }

  var toastIcons = {
    success: '<svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>',
    error: '<svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
    warning: '<svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
    info: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
  };

  window.uniempleoToast = function (message, type, durationMs) {
    ensureUiStyles();
    var raw = String(message || '').trim();
    if (!raw) return;
    var kind = type || inferToastType(raw);
    var cleanText = raw.replace(/^✅\s*/, '').replace(/^❌\s*/, '').replace(/^⚠️?\s*/, '');

    var stack = document.getElementById('ue-toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.id = 'ue-toast-stack';
      stack.className = 'ue-toast-stack';
      stack.setAttribute('aria-live', 'polite');
      document.body.appendChild(stack);
    }

    var toast = document.createElement('div');
    toast.className = 'ue-toast ' + kind;
    var ico = document.createElement('span');
    ico.className = 'ue-toast-ico';
    ico.innerHTML = toastIcons[kind] || toastIcons.info;
    var msgEl = document.createElement('span');
    msgEl.className = 'ue-toast-msg';
    msgEl.textContent = cleanText;
    var closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'ue-toast-close';
    closeBtn.setAttribute('aria-label', 'Cerrar notificación');
    closeBtn.textContent = '×';

    var dismissed = false;
    function dismiss() {
      if (dismissed) return;
      dismissed = true;
      toast.classList.remove('show');
      toast.classList.add('hide');
      setTimeout(function () {
        if (toast.parentNode) toast.parentNode.removeChild(toast);
      }, 240);
    }

    closeBtn.addEventListener('click', dismiss);
    toast.appendChild(ico);
    toast.appendChild(msgEl);
    toast.appendChild(closeBtn);
    stack.appendChild(toast);

    requestAnimationFrame(function () {
      toast.classList.add('show');
    });
    setTimeout(dismiss, typeof durationMs === 'number' ? durationMs : 4200);
  };

  window.uniempleoConfirm = function (options) {
    ensureUiStyles();
    var cfg = typeof options === 'string' ? { message: options } : (options || {});
    var title = cfg.title || 'Confirmar acción';
    var message = cfg.message || '¿Deseas continuar?';
    var confirmText = cfg.confirmText || 'Confirmar';
    var cancelText = cfg.cancelText || 'Cancelar';
    var danger = Boolean(cfg.danger);

    return new Promise(function (resolve) {
      var overlay = document.createElement('div');
      overlay.className = 'ue-confirm-overlay';
      overlay.setAttribute('role', 'dialog');
      overlay.setAttribute('aria-modal', 'true');

      var card = document.createElement('div');
      card.className = 'ue-confirm-card';

      var h = document.createElement('h4');
      h.className = 'ue-confirm-title';
      h.textContent = title;

      var p = document.createElement('p');
      p.className = 'ue-confirm-msg';
      p.textContent = message;

      var actions = document.createElement('div');
      actions.className = 'ue-confirm-actions';

      var btnCancel = document.createElement('button');
      btnCancel.type = 'button';
      btnCancel.className = 'ue-confirm-btn ue-confirm-cancel';
      btnCancel.textContent = cancelText;

      var btnOk = document.createElement('button');
      btnOk.type = 'button';
      btnOk.className = 'ue-confirm-btn ue-confirm-ok' + (danger ? ' danger' : '');
      btnOk.textContent = confirmText;

      actions.appendChild(btnCancel);
      actions.appendChild(btnOk);
      card.appendChild(h);
      card.appendChild(p);
      card.appendChild(actions);
      overlay.appendChild(card);
      document.body.appendChild(overlay);

      var settled = false;
      function finish(result) {
        if (settled) return;
        settled = true;
        document.removeEventListener('keydown', onKey);
        overlay.classList.remove('show');
        setTimeout(function () {
          if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
        }, 180);
        resolve(result);
      }

      function onKey(e) {
        if (e.key === 'Escape') finish(false);
      }

      btnCancel.addEventListener('click', function () { finish(false); });
      btnOk.addEventListener('click', function () { finish(true); });
      overlay.addEventListener('click', function (e) {
        if (e.target === overlay) finish(false);
      });
      document.addEventListener('keydown', onKey);

      requestAnimationFrame(function () {
        overlay.classList.add('show');
        btnOk.focus();
      });
    });
  };

  window.uniempleoSkeletonList = function (count) {
    var n = Math.max(1, Number(count) || 3);
    var html = '<div class="ue-skeleton-list" aria-busy="true">';
    for (var i = 0; i < n; i++) {
      html += '<div class="ue-skeleton-card"><div class="ue-skeleton-avatar"></div><div class="ue-skeleton-lines"><div class="ue-skeleton-line w-60"></div><div class="ue-skeleton-line w-80"></div><div class="ue-skeleton-line w-40"></div></div></div>';
    }
    html += '</div>';
    return html;
  };

  window.uniempleoEmptyState = function (title, subtitle, actionHtml) {
    var safeTitle = String(title || 'Sin resultados').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    var safeSub = String(subtitle || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    return '<div class="ue-empty-state">' +
      '<div class="ue-empty-icon"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></div>' +
      '<div class="ue-empty-title">' + safeTitle + '</div>' +
      (safeSub ? '<div class="ue-empty-sub">' + safeSub + '</div>' : '') +
      (actionHtml || '') +
      '</div>';
  };
})();

