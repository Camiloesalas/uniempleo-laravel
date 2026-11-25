let currentStep = 1;
let selectedRole = "";
let termsAccepted = false;
let savedStep2Email = "";

function getActiveEmailInput() {
  if (selectedRole === 'egresado') return document.getElementById('eg-email');
  if (selectedRole === 'estudiante') return document.getElementById('eg-email-est');
  if (selectedRole === 'empresa') return document.getElementById('em-email');
  return null;
}

function restoreEmailIfCorrupted() {
  const emailEl = getActiveEmailInput();
  if (!emailEl || !savedStep2Email) return;
  const current = emailEl.value.trim();
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(current)) {
    emailEl.value = savedStep2Email;
  }
}

// ── Role selection ──
function selectRole(role) {
  selectedRole = role;
  document.getElementById('role-egresado').classList.toggle('selected', role === 'egresado');
  document.getElementById('role-empresa').classList.toggle('selected', role === 'empresa');
  document.getElementById('role-estudiante').classList.toggle('selected', role === 'estudiante');
  document.getElementById('role-error').classList.remove('show');
}

// ── Navigation ──
function goStep(n) {
  if (!validateStep(currentStep, n)) return;
  showStep(n);
}

function showStep(n) {
  document.getElementById('step' + currentStep).style.display = 'none';
  currentStep = n;
  document.getElementById('step' + n).style.display = 'block';
  updateStepUI();
  if (n === 4) buildSummary();
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function updateStepUI() {
  for (let i = 1; i <= 4; i++) {
    const sc = document.getElementById('sc' + i);
    const sl = document.getElementById('sl' + i);
    const ln = document.getElementById('line' + i);
    if (!sc) continue;
    sc.className = 'step-circle' + (i < currentStep ? ' done' : i === currentStep ? ' active' : '');
    sl.className = 'step-label'  + (i < currentStep ? ' done' : i === currentStep ? ' active' : '');
    if (ln) ln.className = 'step-line' + (i < currentStep ? ' done' : '');
    sc.textContent = i < currentStep ? '✓' : i;
  }

  if (selectedRole) {
    const titles = {
      egresado:   'Datos del egresado',
      estudiante: 'Datos del estudiante',
      empresa:    'Datos de la empresa'
    };
    document.getElementById('step2-title').textContent = titles[selectedRole] || '';

    document.getElementById('fields-egresado').style.display   = selectedRole === 'egresado'   ? 'block' : 'none';
    document.getElementById('fields-estudiante').style.display = selectedRole === 'estudiante' ? 'block' : 'none';
    document.getElementById('fields-empresa').style.display    = selectedRole === 'empresa'    ? 'block' : 'none';
  }
}

// ── Validation ──
function validateStep(step, next) {
  if (next < step) return true;

  if (step === 1) {
    if (!selectedRole) {
      document.getElementById('role-error').classList.add('show');
      return false;
    }
  }

  if (step === 2) {
    let ok = true;
    if (selectedRole === 'egresado') {
      ok = req('eg-nombres',     'err-eg-nombres')     &&
           req('eg-apellidos',   'err-eg-apellidos')   &&
           req('eg-cedula',      'err-eg-cedula')      &&
           req('eg-codigo',      'err-eg-codigo')      &&
           reqEmail('eg-email',  'err-eg-email')       &&
           req('eg-telefono',    'err-eg-telefono')    &&
           reqSelect('eg-programa', 'err-eg-programa');

    } else if (selectedRole === 'estudiante') {
      ok = req('eg-nombres-est',     'err-eg-nombres-est')     &&
           req('eg-apellidos-est',   'err-eg-apellidos-est')   &&
           req('eg-cedula-est',      'err-eg-cedula-est')      &&
           req('eg-codigo-est',      'err-eg-codigo-est')      &&
           reqEmail('eg-email-est',  'err-eg-email-est')       &&
           req('eg-telefono-est',    'err-eg-telefono-est')    &&
           reqSelect('eg-programa-est', 'err-eg-programa-est');

    } else {
      ok = req('em-razon',     'err-em-razon')     &&
           req('em-nit',       'err-em-nit')       &&
           req('em-contacto',  'err-em-contacto')  &&
           req('em-cargo',     'err-em-cargo')     &&
           reqEmail('em-email','err-em-email')     &&
           req('em-telefono',  'err-em-telefono')  &&
           reqSelect('em-sector', 'err-em-sector');
    }
    if (ok) {
      const emailEl = getActiveEmailInput();
      if (emailEl) savedStep2Email = emailEl.value.trim();
    }
    return !!ok;
  }

  if (step === 3) {
    let ok = true;
    const p1 = document.getElementById('pass1').value;
    const p2 = document.getElementById('pass2').value;
    const strongEnough = p1.length >= 8 && /[A-Z]/.test(p1) && /[a-z]/.test(p1) && /[0-9]/.test(p1);
    if (!strongEnough) { show('err-pass1'); ok = false; } else hide('err-pass1');
    if (p1 !== p2 || !p2) { show('err-pass2'); ok = false; } else hide('err-pass2');
    return ok;
  }

  return true;
}

function req(id, errId) {
  const v = document.getElementById(id).value.trim();
  if (!v) { show(errId); return 0; } else { hide(errId); return 1; }
}
function reqEmail(id, errId) {
  const v = document.getElementById(id).value.trim();
  const ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
  if (!ok) { show(errId); return 0; } else { hide(errId); return 1; }
}
function reqSelect(id, errId) {
  const v = document.getElementById(id).value;
  if (!v) { show(errId); return 0; } else { hide(errId); return 1; }
}
function show(id) { document.getElementById(id).classList.add('show'); }
function hide(id) { document.getElementById(id).classList.remove('show'); }

// ── Password strength ──
function checkStrength() {
  const p = document.getElementById('pass1').value;
  const fill  = document.getElementById('strength-fill');
  const label = document.getElementById('strength-label');
  let score = 0;
  if (p.length >= 8)          score++;
  if (/[A-Z]/.test(p))        score++;
  if (/[0-9]/.test(p))        score++;
  if (/[^A-Za-z0-9]/.test(p)) score++;
  const levels = [
    { pct: '0%',   color: 'transparent', text: 'Ingresa una contraseña' },
    { pct: '25%',  color: '#E05C5C',     text: 'Muy débil' },
    { pct: '50%',  color: '#E08A2E',     text: 'Débil' },
    { pct: '75%',  color: '#C9A84C',     text: 'Buena' },
    { pct: '100%', color: '#4CAF7D',     text: 'Muy segura ✓' },
  ];
  const l = p.length === 0 ? levels[0] : levels[score] || levels[1];
  fill.style.width      = l.pct;
  fill.style.background = l.color;
  label.textContent     = l.text;
  label.style.color     = l.color === 'transparent' ? 'var(--muted)' : l.color;
}

function togglePassField(inputId, iconId) {
  const inp  = document.getElementById(inputId);
  const ic   = document.getElementById(iconId);
  const show = inp.type === 'password';
  inp.type   = show ? 'text' : 'password';
  ic.innerHTML = show
    ? `<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/>`
    : `<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>`;
}

// ── File upload ──
function fileDrag(e, over, prefix) {
  e.preventDefault();
  document.getElementById('file-drop-' + prefix).classList.toggle('dragover', over);
}
function fileSelected(prefix) {
  const inp    = document.getElementById(prefix + '-cv');
  const nameEl = document.getElementById(prefix + '-cv-name');
  if (inp && inp.files[0]) {
    nameEl.textContent   = '📎 ' + inp.files[0].name;
    nameEl.style.display = 'block';
    hide('err-' + prefix + '-cv');
  }
}

// ── Terms ──
function toggleTerms() {
  termsAccepted = !termsAccepted;
  const box = document.getElementById('terms-check');
  const svg = document.getElementById('terms-check-svg');
  box.style.background  = termsAccepted ? 'var(--gold)'  : 'var(--dark3)';
  box.style.borderColor = termsAccepted ? 'var(--gold)'  : 'var(--border)';
  svg.style.display     = termsAccepted ? 'block'        : 'none';
  if (termsAccepted) hide('err-terms');
}

// ── Summary ──
function escapeHtml(text) {
  return String(text || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function buildSummary() {
  restoreEmailIfCorrupted();
  let html = '';

  const row = (k, v) =>
    `<div style="display:flex;justify-content:space-between;border-bottom:1px solid var(--border);padding:4px 0">
       <span>${escapeHtml(k)}</span>
       <span style="color:var(--text);font-weight:600">${escapeHtml(v || '—')}</span>
     </div>`;

  if (selectedRole === 'egresado') {
    const fields = [
      ['Tipo de cuenta', 'Egresado'],
      ['Nombres',        document.getElementById('eg-nombres').value],
      ['Apellidos',      document.getElementById('eg-apellidos').value],
      ['Cédula',         document.getElementById('eg-cedula').value],
      ['Código',         document.getElementById('eg-codigo').value],
      ['Correo',         document.getElementById('eg-email').value],
      ['Teléfono',       document.getElementById('eg-telefono').value],
      ['Programa',       document.getElementById('eg-programa').value],
    ];
    fields.forEach(([k, v]) => { html += row(k, v); });
    const cv = document.getElementById('eg-cv').files[0];
    html += row('Hoja de vida', cv ? cv.name : null);

  } else if (selectedRole === 'estudiante') {
    const fields = [
      ['Tipo de cuenta', 'Estudiante'],
      ['Nombres',        document.getElementById('eg-nombres-est').value],
      ['Apellidos',      document.getElementById('eg-apellidos-est').value],
      ['Cédula',         document.getElementById('eg-cedula-est').value],
      ['Código',         document.getElementById('eg-codigo-est').value],
      ['Correo',         document.getElementById('eg-email-est').value],
      ['Teléfono',       document.getElementById('eg-telefono-est').value],
      ['Programa',       document.getElementById('eg-programa-est').value],
    ];
    fields.forEach(([k, v]) => { html += row(k, v); });
    const cv = document.getElementById('eg-est-cv').files[0];
    html += row('Hoja de vida', cv ? cv.name : null);

  } else {
    const fields = [
      ['Tipo de cuenta', 'Empresa'],
      ['Razón social',   document.getElementById('em-razon').value],
      ['NIT',            document.getElementById('em-nit').value],
      ['Contacto',       document.getElementById('em-contacto').value],
      ['Cargo',          document.getElementById('em-cargo').value],
      ['Correo',         document.getElementById('em-email').value],
      ['Teléfono',       document.getElementById('em-telefono').value],
      ['Sector',         document.getElementById('em-sector').value],
    ];
    fields.forEach(([k, v]) => { html += row(k, v); });
  }

  document.getElementById('summary').innerHTML = html;
}

// ── Submit ──
async function submitForm() {
  if (!termsAccepted) { show('err-terms'); return; }
  restoreEmailIfCorrupted();

  const errSubmit = document.getElementById('err-submit');
  if (errSubmit) {
    errSubmit.textContent = '';
    errSubmit.classList.remove('show');
  }

  document.getElementById('hidden-tipo').value = selectedRole;

  // Deshabilitar campos de los roles ocultos para evitar colisiones (ej. doble input name="cv")
  ['egresado', 'estudiante', 'empresa'].forEach((role) => {
    const container = document.getElementById('fields-' + role);
    if (!container) return;
    const isSelected = role === selectedRole;
    container.querySelectorAll('input, select, textarea').forEach((el) => {
      el.disabled = !isSelected;
    });
  });

  const btn = document.getElementById('btn-submit-registro');
  const originalBtnHtml = btn ? btn.innerHTML : '';
  if (btn) {
    btn.disabled = true;
    btn.textContent = 'Creando cuenta...';
  }

  try {
    const form = document.querySelector('form');
    const formData = new FormData(form);

    const res = await fetch(form.getAttribute('action') || '/PHP/registro.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: formData,
    });

    let data = null;
    try {
      data = await res.json();
    } catch {
      data = null;
    }

    if (res.ok && data && data.ok) {
      if (selectedRole === 'empresa') {
        document.getElementById('success-msg').textContent =
          'Tu empresa ha sido registrada exitosamente. Ya puedes iniciar sesión con tu NIT o correo corporativo.';
      }
      document.getElementById('step4').style.display = 'none';
      const stepsIndicator = document.getElementById('steps-indicator');
      if (stepsIndicator) stepsIndicator.style.display = 'none';
      const successScreen = document.getElementById('success-screen');
      if (successScreen) successScreen.style.display = 'block';
      return;
    }

    const msg = (data && (data.msg || data.message)) || 'No se pudo completar el registro. Verifica tus datos e intenta de nuevo.';
    if (errSubmit) {
      errSubmit.textContent = msg;
      errSubmit.classList.add('show');
    } else {
      alert(msg);
    }
  } catch {
    if (errSubmit) {
      errSubmit.textContent = 'Error de conexión con el servidor. Intenta de nuevo.';
      errSubmit.classList.add('show');
    }
  } finally {
    // Re-habilitar campos por si el usuario vuelve atrás a corregir algo
    ['egresado', 'estudiante', 'empresa'].forEach((role) => {
      const container = document.getElementById('fields-' + role);
      if (!container) return;
      container.querySelectorAll('input, select, textarea').forEach((el) => {
        el.disabled = false;
      });
    });
    if (btn) {
      btn.disabled = false;
      btn.innerHTML = originalBtnHtml;
    }
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const params = new URLSearchParams(window.location.search);
  const urlError = params.get('error');
  if (urlError) {
    const roleErr = document.getElementById('role-error');
    if (roleErr) {
      roleErr.textContent = urlError;
      roleErr.classList.add('show');
    }
  }
});