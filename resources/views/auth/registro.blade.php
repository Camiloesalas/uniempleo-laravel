<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="{{ csrf_token() }}"/>
  <title>Registro – Uniempleo Unicolombo</title>
  <link rel="icon" href="/favicon.ico" type="image/x-icon"/>
  <meta name="description" content="Crea tu cuenta como estudiante, egresado o empresa aliada en Uniempleo Unicolombo."/>
  <meta property="og:title" content="Registro – Uniempleo Unicolombo"/>
  <meta property="og:type" content="website"/>
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="/CSS/css-registro.css">
</head>
<body>

<div class="top-bar">
  <div class="brand-logo">
    <div class="brand-icon">🎓</div>
    <div class="brand-name">Uni<span>empleo</span></div>
  </div>
  <a href="../uniempleo-login.html" class="back-link">
    <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
    Volver al inicio
  </a>
</div>

<div class="card">

  <div class="steps" id="steps-indicator">
    <div class="step-item">
      <div class="step-circle active" id="sc1">1</div>
      <span class="step-label active" id="sl1">Tipo de cuenta</span>
    </div>
    <div class="step-line" id="line1"></div>
    <div class="step-item">
      <div class="step-circle" id="sc2">2</div>
      <span class="step-label" id="sl2">Datos personales</span>
    </div>
    <div class="step-line" id="line2"></div>
    <div class="step-item">
      <div class="step-circle" id="sc3">3</div>
      <span class="step-label" id="sl3">Seguridad</span>
    </div>
    <div class="step-line" id="line3"></div>
    <div class="step-item">
      <div class="step-circle" id="sc4">4</div>
      <span class="step-label" id="sl4">Confirmación</span>
    </div>
  </div>

  <form action="/PHP/registro.php" method="POST" enctype="multipart/form-data">
    @csrf

    <input type="hidden" name="tipo" id="hidden-tipo" value="">

    <!-- ══ STEP 1 ══ -->
    <div id="step1" class="step-content">
      <div class="section-title">
        <h2>¿Cómo vas a usar Uniempleo?</h2>
        <p>Selecciona el tipo de cuenta que deseas crear.</p>
      </div>
      <div class="role-cards">
        <div class="role-card" id="role-egresado" onclick="selectRole('egresado')">
          <div class="role-icon">🎓</div>
          <div class="role-name">Egresado</div>
          <div class="role-desc">Busca empleo y conecta con empresas aliadas a Unicolombo.</div>
        </div>
        <div class="role-card" id="role-estudiante" onclick="selectRole('estudiante')">
          <div class="role-icon">📚</div>
          <div class="role-name">Estudiante</div>
          <div class="role-desc">Busca empleo y conecta con empresas aliadas a Unicolombo.</div>
        </div>
        <div class="role-card" id="role-empresa" onclick="selectRole('empresa')">
          <div class="role-icon">🏢</div>
          <div class="role-name">Empresa</div>
          <div class="role-desc">Publica vacantes y encuentra el talento que necesitas.</div>
        </div>
      </div>
      <div class="error-msg" id="role-error">Debes seleccionar un tipo de cuenta.</div>
      <div class="btn-row">
        <button type="button" class="btn-next" onclick="goStep(2)">
          Continuar
          <svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
        </button>
      </div>
    </div>

    <!-- ══ STEP 2 ══ -->
    <div id="step2" class="step-content" style="display:none">
      <div class="section-title">
        <h2 id="step2-title">Datos del egresado</h2>
        <p>Completa tu información personal.</p>
      </div>

      <!-- Egresado -->
      <div id="fields-egresado" style="display:none">
        <div class="form-grid two">
          <div class="input-group">
            <label>Nombres</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              <input type="text" name="nombres" id="eg-nombres" placeholder="Ej: Andrés Felipe"/>
            </div>
            <span class="error-msg" id="err-eg-nombres">Campo requerido.</span>
          </div>
          <div class="input-group">
            <label>Apellidos</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              <input type="text" name="apellidos" id="eg-apellidos" placeholder="Ej: Torres Díaz"/>
            </div>
            <span class="error-msg" id="err-eg-apellidos">Campo requerido.</span>
          </div>
          <div class="input-group">
            <label>Cédula de ciudadanía</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
              <input type="text" name="cedula" id="eg-cedula" placeholder="Ej: 1047850234"/>
            </div>
            <span class="error-msg" id="err-eg-cedula">Campo requerido.</span>
          </div>
          <div class="input-group">
            <label>Código estudiantil</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
              <input type="text" name="codigo" id="eg-codigo" placeholder="Ej: 2021150023"/>
            </div>
            <span class="error-msg" id="err-eg-codigo">Campo requerido.</span>
          </div>
          <div class="input-group">
            <label>Correo institucional</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
              <input type="email" name="email" id="eg-email" autocomplete="email" placeholder="usuario@unicolombo.edu.co"/>
            </div>
            <span class="error-msg" id="err-eg-email">Correo inválido.</span>
          </div>
          <div class="input-group">
            <label>Teléfono</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2A19.79 19.79 0 0 1 11.62 19a19.45 19.45 0 0 1-6-6A19.79 19.79 0 0 1 3.09 4.18 2 2 0 0 1 5.08 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L9.07 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
              <input type="tel" name="telefono" id="eg-telefono" placeholder="Ej: 3001234567"/>
            </div>
            <span class="error-msg" id="err-eg-telefono">Campo requerido.</span>
          </div>
        </div>
        <div class="form-grid one" style="margin-top:18px">
          <div class="input-group">
            <label>Programa académico</label>
            <div class="input-wrap select-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
              <select name="programa" id="eg-programa">
                <option value="">Selecciona tu programa</option>
                <option>Ingeniería de Sistemas</option>
                <option>Administración de Empresas</option>
                <option>Contaduría Pública</option>
                <option>Derecho</option>
                <option>Psicología</option>
                <option>Comunicación Social</option>
                <option>Ingeniería Industrial</option>
                <option>Otro</option>
              </select>
            </div>
            <span class="error-msg" id="err-eg-programa">Selecciona un programa.</span>
          </div>
          <div class="input-group">
            <label>Hoja de vida (PDF)</label>
            <div class="file-drop" id="file-drop-eg" ondragover="fileDrag(event,true,'eg')" ondragleave="fileDrag(event,false,'eg')">
              <input type="file" name="cv" id="eg-cv" accept=".pdf" onchange="fileSelected('eg')"/>
              <div class="file-icon">📄</div>
              <div class="file-text">Arrastra tu CV aquí o <span>haz clic para subir</span></div>
              <div class="file-name" id="eg-cv-name"></div>
            </div>
            <span class="error-msg" id="err-eg-cv">Adjunta tu hoja de vida en PDF.</span>
          </div>
        </div>
      </div>

      <!-- Estudiante -->
      <div id="fields-estudiante" style="display:none">
        <div class="form-grid two">
          <div class="input-group">
            <label>Nombres</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              <input type="text" name="nombres_est" id="eg-nombres-est" placeholder="Ej: Andrés Felipe"/>
            </div>
            <span class="error-msg" id="err-eg-nombres-est">Campo requerido.</span>
          </div>
          <div class="input-group">
            <label>Apellidos</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              <input type="text" name="apellidos_est" id="eg-apellidos-est" placeholder="Ej: Torres Díaz"/>
            </div>
            <span class="error-msg" id="err-eg-apellidos-est">Campo requerido.</span>
          </div>
          <div class="input-group">
            <label>Cédula de ciudadanía</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
              <input type="text" name="cedula_est" id="eg-cedula-est" placeholder="Ej: 1047850234"/>
            </div>
            <span class="error-msg" id="err-eg-cedula-est">Campo requerido.</span>
          </div>
          <div class="input-group">
            <label>Código estudiantil</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
              <input type="text" name="codigo_est" id="eg-codigo-est" placeholder="Ej: 2021150023"/>
            </div>
            <span class="error-msg" id="err-eg-codigo-est">Campo requerido.</span>
          </div>
          <div class="input-group">
            <label>Correo institucional</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
              <input type="email" name="email_est" id="eg-email-est" autocomplete="email" placeholder="usuario@unicolombo.edu.co"/>
            </div>
            <span class="error-msg" id="err-eg-email-est">Correo inválido.</span>
          </div>
          <div class="input-group">
            <label>Teléfono</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2A19.79 19.79 0 0 1 11.62 19a19.45 19.45 0 0 1-6-6A19.79 19.79 0 0 1 3.09 4.18 2 2 0 0 1 5.08 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L9.07 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
              <input type="tel" name="telefono_est" id="eg-telefono-est" placeholder="Ej: 3001234567"/>
            </div>
            <span class="error-msg" id="err-eg-telefono-est">Campo requerido.</span>
          </div>
        </div>
        <div class="form-grid one" style="margin-top:18px">
          <div class="input-group">
            <label>Programa académico</label>
            <div class="input-wrap select-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
              <select name="programa_est" id="eg-programa-est">
                <option value="">Selecciona tu programa</option>
                <option>Ingeniería de Sistemas</option>
                <option>Administración de Empresas</option>
                <option>Contaduría Pública</option>
                <option>Derecho</option>
                <option>Psicología</option>
                <option>Comunicación Social</option>
                <option>Ingeniería Industrial</option>
                <option>Otro</option>
              </select>
            </div>
            <span class="error-msg" id="err-eg-programa-est">Selecciona un programa.</span>
          </div>
          <div class="input-group">
            <label>Hoja de vida (PDF)</label>
            <div class="file-drop" id="file-drop-eg-est" ondragover="fileDrag(event,true,'eg-est')" ondragleave="fileDrag(event,false,'eg-est')">
              <input type="file" name="cv" id="eg-est-cv" accept=".pdf" onchange="fileSelected('eg-est')"/>
              <div class="file-icon">📄</div>
              <div class="file-text">Arrastra tu CV aquí o <span>haz clic para subir</span></div>
              <div class="file-name" id="eg-est-cv-name"></div>
            </div>
            <span class="error-msg" id="err-eg-est-cv">Adjunta tu hoja de vida en PDF.</span>
          </div>
        </div>
      </div>

      <!-- Empresa -->
      <div id="fields-empresa" style="display:none">
        <div class="form-grid two">
          <div class="input-group">
            <label>Razón social</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
              <input type="text" name="em_razon" id="em-razon" placeholder="Ej: Inversiones S.A.S"/>
            </div>
            <span class="error-msg" id="err-em-razon">Campo requerido.</span>
          </div>
          <div class="input-group">
            <label>NIT</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
              <input type="text" name="em_nit" id="em-nit" placeholder="Ej: 900123456-1"/>
            </div>
            <span class="error-msg" id="err-em-nit">Campo requerido.</span>
          </div>
          <div class="input-group">
            <label>Nombre del contacto</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              <input type="text" name="em_contacto" id="em-contacto" placeholder="Ej: María Pérez"/>
            </div>
            <span class="error-msg" id="err-em-contacto">Campo requerido.</span>
          </div>
          <div class="input-group">
            <label>Cargo del contacto</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              <input type="text" name="em_cargo" id="em-cargo" placeholder="Ej: Gerente de RRHH"/>
            </div>
            <span class="error-msg" id="err-em-cargo">Campo requerido.</span>
          </div>
          <div class="input-group">
            <label>Correo corporativo</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
              <input type="email" name="em_email" id="em-email" autocomplete="email" placeholder="contacto@empresa.com"/>
            </div>
            <span class="error-msg" id="err-em-email">Correo inválido.</span>
          </div>
          <div class="input-group">
            <label>Teléfono</label>
            <div class="input-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2A19.79 19.79 0 0 1 11.62 19a19.45 19.45 0 0 1-6-6A19.79 19.79 0 0 1 3.09 4.18 2 2 0 0 1 5.08 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L9.07 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
              <input type="tel" name="em_telefono" id="em-telefono" placeholder="Ej: 6054321234"/>
            </div>
            <span class="error-msg" id="err-em-telefono">Campo requerido.</span>
          </div>
        </div>
        <div class="form-grid one" style="margin-top:18px">
          <div class="input-group">
            <label>Sector empresarial</label>
            <div class="input-wrap select-wrap">
              <svg class="field-icon" viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
              <select name="em_sector" id="em-sector">
                <option value="">Selecciona el sector</option>
                <option>Tecnología</option>
                <option>Salud</option>
                <option>Educación</option>
                <option>Comercio</option>
                <option>Manufactura</option>
                <option>Servicios financieros</option>
                <option>Turismo y hotelería</option>
                <option>Otro</option>
              </select>
            </div>
            <span class="error-msg" id="err-em-sector">Selecciona un sector.</span>
          </div>
        </div>
      </div>

      <div class="btn-row">
        <button type="button" class="btn-back" onclick="goStep(1)">Atrás</button>
        <button type="button" class="btn-next" onclick="goStep(3)">
          Continuar
          <svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
        </button>
      </div>
    </div>

    <!-- ══ STEP 3 ══ -->
    <div id="step3" class="step-content" style="display:none">
      <div class="section-title">
        <h2>Crea tu contraseña</h2>
        <p>Elige una contraseña segura para proteger tu cuenta.</p>
      </div>
      <div class="form-grid one">
        <div class="input-group">
          <label>Contraseña</label>
          <div class="input-wrap">
            <svg class="field-icon" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input type="password" name="password" id="pass1" autocomplete="new-password" placeholder="Mínimo 8 caracteres" oninput="checkStrength()"/>
            <button class="password-toggle" type="button" onclick="togglePassField('pass1','eye1')">
              <svg id="eye1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
              </svg>
            </button>
          </div>
          <div class="pass-strength">
            <div class="strength-bar"><div class="strength-fill" id="strength-fill"></div></div>
            <span class="strength-label" id="strength-label">Ingresa una contraseña</span>
          </div>
          <span class="error-msg" id="err-pass1">Debe tener al menos 8 caracteres, una mayúscula, una minúscula y un número.</span>
        </div>
        <div class="input-group">
          <label>Confirmar contraseña</label>
          <div class="input-wrap">
            <svg class="field-icon" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input type="password" id="pass2" autocomplete="new-password" placeholder="Repite tu contraseña"/>
            <button class="password-toggle" type="button" onclick="togglePassField('pass2','eye2')">
              <svg id="eye2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
              </svg>
            </button>
          </div>
          <span class="error-msg" id="err-pass2">Las contraseñas no coinciden.</span>
        </div>
      </div>
      <div class="btn-row">
        <button type="button" class="btn-back" onclick="goStep(2)">Atrás</button>
        <button type="button" class="btn-next" onclick="goStep(4)">
          Continuar
          <svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
        </button>
      </div>
    </div>

    <!-- ══ STEP 4 ══ -->
    <div id="step4" class="step-content" style="display:none">
      <div class="section-title">
        <h2>Revisa tu información</h2>
        <p>Confirma que todo está correcto antes de crear tu cuenta.</p>
      </div>
      <div id="summary" style="background:var(--dark3);border-radius:12px;padding:20px 24px;font-size:13px;line-height:2;color:var(--muted);"></div>
      <div style="margin-top:20px;display:flex;align-items:flex-start;gap:10px;">
        <div class="custom-check" id="terms-check" onclick="toggleTerms()" style="margin-top:3px;cursor:pointer;width:16px;height:16px;background:var(--dark3);border:1.5px solid var(--border);border-radius:4px;display:flex;align-items:center;justify-content:center;transition:all .2s;flex-shrink:0">
          <svg viewBox="0 0 12 12" fill="none" stroke="var(--dark)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width:10px;height:10px;display:none" id="terms-check-svg"><polyline points="1.5 6 4.5 9 10.5 3"/></svg>
        </div>
        <p style="font-size:12px;color:var(--muted)">Acepto los <a href="#terminos" onclick="openLegalModal('terminos', event)" style="color:var(--gold);font-weight:600">Términos y condiciones</a> y la <a href="#privacidad" onclick="openLegalModal('privacidad', event)" style="color:var(--gold);font-weight:600">Política de privacidad</a> de Uniempleo.</p>
      </div>
      <span class="error-msg" id="err-terms">Debes aceptar los términos.</span>
      <div class="error-msg" id="err-submit" style="margin-top:12px;padding:10px 14px;border-radius:8px;background:rgba(224,92,92,0.12);border:1px solid rgba(224,92,92,0.35);"></div>
      <div class="btn-row">
        <button type="button" class="btn-back" onclick="goStep(3)">Atrás</button>
        <button type="button" class="btn-next" id="btn-submit-registro" onclick="submitForm()">
          Crear cuenta
          <svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg>
        </button>
      </div>
    </div>

    <!-- ══ SUCCESS ══ -->
    <div class="success-screen" id="success-screen">
      <div class="success-circle">✅</div>
      <h2>¡Cuenta creada!</h2>
      <p id="success-msg">Tu cuenta ha sido registrada exitosamente. Ya puedes iniciar sesión y comenzar a explorar las oportunidades.</p>
      <button type="button" class="btn-go" onclick="window.location.href='/uniempleo-login.html'">Ir al inicio de sesión</button>
    </div>

  </form>
</div>

<!-- ══ MODAL LEGAL (TÉRMINOS Y PRIVACIDAD) ══ -->
<div class="legal-modal-overlay" id="modal-legal" onclick="if(event.target===this) closeLegalModal()">
  <div class="legal-modal-card" role="dialog" aria-modal="true" aria-labelledby="legal-modal-title">
    <div class="legal-modal-head">
      <h3 id="legal-modal-title">Términos y condiciones</h3>
      <button type="button" class="legal-modal-close" onclick="closeLegalModal()" aria-label="Cerrar">✕</button>
    </div>
    <div class="legal-modal-body" id="legal-modal-body"></div>
    <div class="legal-modal-foot">
      <button type="button" class="btn-next" onclick="closeLegalModal()">Entendido</button>
    </div>
  </div>
</div>

<script src="/JS/csrf-init.js"></script>
<script src="/JS/ui-feedback.js"></script>
<script src="/JS/js_registro.js"></script>
</body>
</html>