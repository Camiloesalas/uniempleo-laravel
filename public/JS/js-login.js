let currentMode = 'codigo';
let isChecked = false;
let showPass = false;
let currentTab = 'Estudiante';

const modes = {
  codigo: { label: 'Código institucional',   placeholder: 'Ej: 2021150023',            error: 'Ingresa tu código institucional.' },
  cedula: { label: 'Cédula de ciudadanía',   placeholder: 'Ej: 1047850234',            error: 'Ingresa tu número de cédula.' },
  nit:    { label: 'NIT de la empresa',      placeholder: 'Ej: 900123456-7',           error: 'Ingresa el NIT de tu empresa.' },
  email:  { label: 'Correo electrónico',     placeholder: 'Ej: usuario@unicolombo.edu.co', error: 'Ingresa tu correo electrónico.' }
};

function defaultModeForTab(type) {
  if (type === 'Egresado') return 'cedula';
  if (type === 'Empresa') return 'nit';
  return 'codigo';
}

function updateAltEmailButton() {
  const lbl = document.getElementById('btn-alt-email-label');
  if (!lbl) return;
  if (currentMode === 'email') {
    const backLabel = currentTab === 'Egresado'
      ? 'Ingresar con cédula'
      : currentTab === 'Empresa'
        ? 'Ingresar con NIT'
        : 'Ingresar con código';
    lbl.textContent = backLabel;
  } else {
    lbl.textContent = 'Ingresar con correo';
  }
}

function setTab(btn, type) {
  document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');
  currentTab = type;

  applyMode(defaultModeForTab(type));
}

function applyMode(mode) {
  currentMode = mode;
  const cfg = modes[mode];
  document.getElementById('id-label').textContent   = cfg.label;
  document.getElementById('identifier').placeholder = cfg.placeholder;
  document.getElementById('id-error').textContent   = cfg.error;
  updateAltEmailButton();
  clearErrors();
}

function switchToEmail() {
  if (currentMode === 'email') {
    applyMode(defaultModeForTab(currentTab));
  } else {
    applyMode('email');
  }
  document.getElementById('identifier').focus();
}

function switchToCedula() {
  currentMode = 'cedula';
  applyMode('cedula');
  document.getElementById('identifier').focus();
}

function toggleRemember() {
  isChecked = !isChecked;
  document.getElementById('check-box').classList.toggle('checked', isChecked);
}

function togglePass() {
  showPass = !showPass;
  const inp  = document.getElementById('password');
  inp.type   = showPass ? 'text' : 'password';
  const icon = document.getElementById('eye-icon');
  icon.innerHTML = showPass
    ? `<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
       <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
       <line x1="1" y1="1" x2="23" y2="23"/>`
    : `<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
       <circle cx="12" cy="12" r="3"/>`;
}

function clearErrors() {
  document.getElementById('id-error').classList.remove('show');
  document.getElementById('pass-error').classList.remove('show');
}

function validate() {
  let ok = true;
  const id = document.getElementById('identifier').value.trim();
  const pw = document.getElementById('password').value;
  if (!id) { document.getElementById('id-error').classList.add('show');   ok = false; }
  if (!pw) { document.getElementById('pass-error').classList.add('show'); ok = false; }
  return ok;
}

function handleLogin() {
  clearErrors();
  if (!validate()) return;

  const btn  = document.getElementById('btn-login');
  const txt  = document.getElementById('btn-text');
  const spin = document.getElementById('spinner');

  btn.disabled       = true;
  txt.style.display  = 'none';
  spin.style.display = 'block';

  const identifier = document.getElementById('identifier').value.trim();
  const password   = document.getElementById('password').value;

  fetch('/login', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
      'X-Requested-With': 'XMLHttpRequest'
    },
    body: new URLSearchParams({
      email:    identifier,
      password: password,
      tipo:     currentTab.toLowerCase(),
      remember: isChecked ? '1' : '0'
    })
  })
  .then(res => res.json())
  .then(data => {
    btn.disabled       = false;
    txt.style.display  = 'block';
    spin.style.display = 'none';

    if (data.ok) {
      window.location.href = data.redirect;
    } else {
      document.getElementById('pass-error').textContent = data.msg;
      document.getElementById('pass-error').classList.add('show');
    }
  })
  .catch(() => {
    btn.disabled       = false;
    txt.style.display  = 'block';
    spin.style.display = 'none';
    document.getElementById('pass-error').textContent = 'Error de conexión. Intenta de nuevo.';
    document.getElementById('pass-error').classList.add('show');
  });
}


document.addEventListener('keydown', e => {
  const modalRec = document.getElementById('modal-recuperar');
  const isModalOpen = modalRec && modalRec.classList.contains('open');
  if (e.key === 'Escape' && isModalOpen) {
    cerrarRecuperar();
    return;
  }
  if (e.key === 'Enter') {
    if (isModalOpen) {
      e.preventDefault();
      enviarRecuperar();
    } else {
      handleLogin();
    }
  }
});

const idInput = document.getElementById('identifier');
const idIcon  = document.getElementById('id-icon');
idInput.addEventListener('focus', () => idIcon.style.stroke = 'var(--gold)');
idInput.addEventListener('blur',  () => idIcon.style.stroke = 'var(--muted)');

// ── Modal recuperar contraseña ──
function abrirRecuperar(e) {
  e.preventDefault();
  document.getElementById('modal-recuperar').classList.add('open');
  document.getElementById('recuperar-email').focus();
}

function cerrarRecuperar() {
  const overlay = document.getElementById('modal-recuperar');
  overlay.classList.remove('open');
  document.getElementById('recuperar-email').value = '';
  document.getElementById('modal-error').classList.remove('show');
  document.getElementById('modal-success').classList.remove('show');
  document.getElementById('modal-btn-text').style.display = 'block';
  document.getElementById('modal-spinner').style.display = 'none';
  document.getElementById('modal-btn').disabled = false;
}

function cerrarSiAfuera(e) {
  if (e.target.id === 'modal-recuperar') cerrarRecuperar();
}

function enviarRecuperar() {
  const email = document.getElementById('recuperar-email').value.trim();
  const errEl = document.getElementById('modal-error');
  errEl.classList.remove('show');
  document.getElementById('modal-success').classList.remove('show');

  if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    errEl.textContent = 'Ingresa un correo válido.';
    errEl.classList.add('show');
    return;
  }

  const btn  = document.getElementById('modal-btn');
  const txt  = document.getElementById('modal-btn-text');
  const spin = document.getElementById('modal-spinner');
  btn.disabled      = true;
  txt.style.display = 'none';
  spin.style.display = 'block';

  fetch('./PHP/recuperar.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({ email })
  })
  .then(res => res.text())
  .then(text => {
    let data;
    try {
      data = JSON.parse(text);
    } catch (err) {
      throw new Error(text || 'Respuesta del servidor inválida');
    }
    btn.disabled       = false;
    txt.style.display  = 'block';
    spin.style.display = 'none';

    if (data.ok) {
      document.getElementById('modal-success').classList.add('show');
      setTimeout(() => cerrarRecuperar(), 3000); // cierra solo a los 3s
    } else {
      errEl.textContent = data.msg || 'Correo no encontrado.';
      errEl.classList.add('show');
    }
  })
  .catch((err) => {
    btn.disabled       = false;
    txt.style.display  = 'block';
    spin.style.display = 'none';
    errEl.textContent = err.message || 'Error de conexión. Intenta de nuevo.';
    errEl.classList.add('show');
  });
}

// ── Estadísticas dinámicas ──
function formatCompact(n){
  if (n >= 1000000) return (n/1000000).toFixed(1).replace(/\.0$/,'') + 'M';
  if (n >= 1000) return (n/1000).toFixed(1).replace(/\.0$/,'') + 'K';
  return String(n);
}

function fetchStats(){
  fetch('./PHP/stats.php')
    .then(r => r.json())
    .then(data => {
      if (!data.ok) return;
      const c = data.counts || {};
      const elVac = document.getElementById('stat-vacantes');
      const elEst = document.getElementById('stat-estudiantes');
      const elEmp = document.getElementById('stat-empresas');
      const elEgr = document.getElementById('stat-egresados');
      if (elVac) elVac.textContent = formatCompact(c.vacantes || 0);
      if (elEst) elEst.textContent = formatCompact(c.estudiantes || 0);
      if (elEmp) elEmp.textContent = formatCompact(c.empresas || 0);
      if (elEgr) elEgr.textContent = formatCompact(c.egresados || 0);
    })
    .catch(() => {/* silently fail, keep placeholders */});
}

document.addEventListener('DOMContentLoaded', () => {
  fetchStats();
});