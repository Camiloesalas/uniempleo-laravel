<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Restablecer contraseña – Uniempleo</title>
  <link rel="icon" href="/favicon.ico" type="image/x-icon">
  <link rel="stylesheet" href="/CSS/css-login.css">
</head>
<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;">
  <div class="login-card" style="max-width:420px;width:100%;padding:32px;">
    <h2>Nueva contraseña</h2>
    <p style="color:var(--muted);margin-bottom:20px;">Ingresa tu nueva contraseña (mínimo 8 caracteres, incluyendo mayúscula, minúscula y número).</p>
    <div class="input-group">
      <label>Nueva contraseña</label>
      <div class="input-wrap">
        <input type="password" id="new-pass" placeholder="Mínimo 8 caracteres" style="padding-left:14px;">
      </div>
    </div>
    <div class="error-msg" id="reset-msg" style="margin-bottom:12px;"></div>
    <button class="btn-login" type="button" onclick="guardarPass()">Guardar contraseña</button>
  </div>
  <script src="/JS/csrf-init.js"></script>
  <script>
    const resetToken = @js($token);
    function guardarPass() {
      const password = document.getElementById('new-pass').value;
      const msgEl = document.getElementById('reset-msg');
      msgEl.classList.remove('show');
      if (password.length < 8) {
        msgEl.textContent = 'La contraseña debe tener al menos 8 caracteres.';
        msgEl.classList.add('show');
        return;
      }
      fetch('/cambiar', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: new URLSearchParams({ token: resetToken, password })
      })
      .then(r => r.json())
      .then(d => {
        if (d.ok) {
          alert('Contraseña actualizada correctamente.');
          window.location.href = '/uniempleo-login.html';
        } else {
          msgEl.textContent = d.msg || 'Error al cambiar contraseña.';
          msgEl.classList.add('show');
        }
      })
      .catch(() => {
        msgEl.textContent = 'Error de conexión. Intenta de nuevo.';
        msgEl.classList.add('show');
      });
    }
  </script>
</body>
</html>

