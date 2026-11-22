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
    window.fetch = function (input, init) {
      init = init || {};
      var url = typeof input === 'string' ? input : (input && input.url ? input.url : '');

      if (typeof input === 'string') {
        if (input.indexOf('../PHP/') === 0) {
          input = '/PHP/' + input.slice(7);
        } else if (input.indexOf('./PHP/') === 0) {
          input = '/PHP/' + input.slice(6);
        }
      }

      var method = (init.method || 'GET').toUpperCase();
      if (method !== 'GET' && method !== 'HEAD') {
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

      return originalFetch.call(this, input, init);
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

