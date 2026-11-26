<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="{{ csrf_token() }}"/>
  <title>Uniempleo – Bolsa de Empleo Unicolombo</title>
  <link rel="icon" href="/favicon.ico" type="image/x-icon"/>
  <meta name="description" content="Plataforma oficial de empleabilidad y prácticas profesionales de la Fundación Universitaria Colombo Internacional (Unicolombo)."/>
  <meta property="og:title" content="Uniempleo – Unicolombo"/>
  <meta property="og:description" content="Conectamos el talento de estudiantes y egresados Unicolombo con las mejores empresas aliadas."/>
  <meta property="og:type" content="website"/>
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="/CSS/css-login.css">
</head>
<body>

<!-- ════════ LEFT PANEL (ZONA 1 + ZONA 2) ════════ -->
<div class="left-panel" id="hero-3d-panel">
  <div class="campus-bg-layer" id="campus-bg-layer" aria-hidden="true"></div>
  <div class="campus-overlay" aria-hidden="true"></div>
  <div class="grid-lines"></div>

  <!-- ZONA 2: Estudiante en capa 3D sobre el fondo del campus -->
  <div class="student-3d-stage" id="student-3d-stage" aria-hidden="true">
    <div class="student-3d-glow"></div>
    <div class="student-3d-figure" id="student-3d-figure">
      <img
        src="/IMAGENES/estudiante-3d.png"
        alt="Estudiante Fundación Universitaria Colombo Internacional"
        class="student-3d-img"
        loading="eager"
      />
    </div>
  </div>

  <div class="brand">
    <div class="brand-logo">
      <div class="brand-icon"><svg viewBox="0 0 24 24" fill="none" stroke="var(--dark)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="20" height="20"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg></div>
      <div class="brand-name">Uni<span>empleo</span></div>
    </div>
    <div class="brand-sub">Fundación Universitaria Colombo Internacional · Cartagena</div>
  </div>

  <div class="headline">
    <h1>Tu carrera<br>empieza <span class="accent">aquí.</span></h1>
    <p>Conectamos el talento de la comunidad Unicolombo con las mejores oportunidades laborales del país.</p>
  </div>

  <div class="stats">
     <div class="stat">
      <div class="stat-num" id="stat-vacantes">1.2k+</div>
      <div class="stat-label">Vacantes disponibles</div>

    </div>
    <div class="stat">
      <div class="stat-num" id="stat-estudiantes">0</div>
      <div class="stat-label">Estudiantes registrados</div>
       
    </div>
   
    
    <div class="stat-divider"></div>
    <div class="stat">
      <div class="stat-num" id="stat-empresas">0</div>
      <div class="stat-label">Empresas registradas</div>
    </div>
    <div class="stat-divider"></div>
    <div class="stat">
      <div class="stat-num" id="stat-egresados">0</div>
      <div class="stat-label">Egresados registrados</div>
    </div>
  </div>

  <!-- Módulo de Testimonios Uniempleo -->
  <div class="testimonials-box" id="testimonials-box" aria-label="Experiencias en Uniempleo">
    <div class="testimonials-top">
      <span class="testimonials-badge">
        <svg viewBox="0 0 24 24" fill="currentColor" width="12" height="12"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
        Historias de éxito
      </span>
      <div class="testimonials-controls">
        <button type="button" class="testi-nav-btn" id="testi-prev" aria-label="Testimonio anterior">‹</button>
        <div class="testi-dots" id="testi-dots"></div>
        <button type="button" class="testi-nav-btn" id="testi-next" aria-label="Siguiente testimonio">›</button>
      </div>
    </div>
    <div class="testi-slide" id="testi-slide">
      <p class="testi-quote" id="testi-quote">“Gracias a Uniempleo conseguí mis prácticas profesionales en menos de tres semanas y hoy hago parte del equipo de desarrollo.”</p>
      <div class="testi-author">
        <div class="testi-avatar" id="testi-avatar">LM</div>
        <div class="testi-meta">
          <div class="testi-name" id="testi-name">Laura Mendoza</div>
          <div class="testi-role" id="testi-role">Egresada de Ing. de Sistemas · TechCaribe</div>
        </div>
        <div class="testi-stars" aria-label="5 de 5 estrellas">★★★★★</div>
      </div>
    </div>
  </div>
</div>

<!-- ════════ RIGHT PANEL ════════ -->
<div class="right-panel">
  <div class="login-card">

    <div class="login-header">
      <h2>Iniciar sesión</h2>
      <p>Selecciona cómo quieres ingresar</p>
    </div>

    <!-- Tabs de tipo de usuario -->
    <div class="access-tabs">
      <button class="tab active" onclick="setTab(this,'Estudiante')">Estudiante</button>
      <button class="tab" onclick="setTab(this,'Egresado')">Egresado</button>
      <button class="tab" onclick="setTab(this,'Empresa')">Empresa</button>
    </div>

    <!-- Campo identificador -->
    <div class="input-group">
      <label id="id-label">Código estudiantil</label>
      <div class="input-wrap">
        <input type="text" id="identifier" placeholder="Ej: 2021150023" autocomplete="off"/>
        <!-- Ícono usuario -->
        <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="position:absolute;left:13px;top:50%;transform:translateY(-50%);width:14.5px;height:14.5px;stroke:var(--muted);pointer-events:none;transition:stroke .2s" id="id-icon">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
        </svg>
      </div>
      <div class="error-msg" id="id-error">Por favor ingresa un identificador válido.</div>
    </div>

    <!-- Contraseña -->
    <div class="input-group">
      <label>Contraseña</label>
      <div class="input-wrap">
        <input type="password" id="password" placeholder="••••••••"/>
        <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="position:absolute;left:13px;top:50%;transform:translateY(-50%);width:14.5px;height:14.5px;stroke:var(--muted);pointer-events:none">
          <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
        </svg>
        <button class="password-toggle" onclick="togglePass()" id="pass-toggle" type="button">
          <svg id="eye-icon" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
          </svg>
        </button>
      </div>
      <div class="error-msg" id="pass-error">La contraseña es requerida.</div>
    </div>

    <!-- Recordarme / Olvidé contraseña -->
    <div class="remember-row">
      <div class="remember-label" onclick="toggleRemember()">
        <div class="custom-check" id="check-box">
          <svg viewBox="0 0 12 12" fill="none" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="1.5 6 4.5 9 10.5 3"/>
          </svg>
        </div>
        <span class="remember-text">Recordarme</span>
      </div>
      <a href="#" class="forgot-link" onclick="abrirRecuperar(event)">¿Olvidaste tu contraseña?</a>
    </div>
    
    <!-- Botón ingresar -->
    <button class="btn-login" onclick="handleLogin()" id="btn-login">
      <span id="btn-text" >Ingresar</span>
      <div class="spinner" id="spinner"></div>
      
    </button>

    <div class="register-hint">
      ¿Aún no tienes cuenta? <a href="./VENTANAS/uniempleo-registro.html">Regístrate aquí</a>
    </div>

  </div>
</div>
<!-- Modal recuperar contraseña -->
<div class="modal-overlay" id="modal-recuperar" onclick="cerrarSiAfuera(event)">
  <div class="modal-card">
    <button class="modal-close" onclick="cerrarRecuperar()">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" width="18" height="18">
        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
      </svg>
    </button>

    <div class="modal-icon"><svg viewBox="0 0 24 24" fill="none" stroke="var(--gold)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="32" height="32"><circle cx="8" cy="15" r="4"/><path d="M12 15h8M18 13v4"/></svg></div>
    <h3 class="modal-title">Recuperar contraseña</h3>
    <p class="modal-sub">Ingresa tu correo registrado y te enviaremos un enlace para restablecer tu contraseña.</p>

    <div class="modal-input-wrap">
      <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="modal-input-icon">
        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>
      </svg>
      <input type="email" id="recuperar-email" placeholder="tucorreo@unicolombo.edu.co" autocomplete="off"/>
    </div>

    <div class="modal-error" id="modal-error">Correo no encontrado o inválido.</div>

    <button class="modal-btn" id="modal-btn" onclick="enviarRecuperar()">
      <span id="modal-btn-text">Enviar enlace</span>
      <div class="spinner modal-spinner" id="modal-spinner"></div>
    </button>

    <div class="modal-success" id="modal-success">
      ✅ Enlace enviado. Revisa tu correo.
    </div>
  </div>
</div>
<!-- ════════ ZONA 4: CHATBOT FLOTANTE UNIEMPLEO ════════ -->
<div class="unibot-root" id="unibot-root">
  <div class="unibot-panel" id="unibot-panel" role="dialog" aria-label="Asistente virtual Uniempleo" aria-hidden="true">
    <div class="unibot-header">
      <div class="unibot-header-info">
        <div class="unibot-avatar" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18">
            <rect x="3" y="8" width="18" height="11" rx="3"/><path d="M12 2v6"/><circle cx="9" cy="13.5" r="1.2" fill="currentColor"/><circle cx="15" cy="13.5" r="1.2" fill="currentColor"/>
          </svg>
        </div>
        <div>
          <div class="unibot-title">Asistente Uniempleo</div>
          <div class="unibot-status"><span class="unibot-dot"></span>En línea · Unicolombo</div>
        </div>
      </div>
      <button type="button" class="unibot-close" id="unibot-close" aria-label="Cerrar asistente">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" width="16" height="16">
          <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
        </svg>
      </button>
    </div>

    <div class="unibot-messages" id="unibot-messages"></div>

    <div class="unibot-quick" id="unibot-quick">
      <button type="button" class="unibot-chip" data-q="¿Cómo ingreso a mi cuenta?">¿Cómo ingreso?</button>
      <button type="button" class="unibot-chip" data-q="¿Cómo me registro en Uniempleo?">Registrarme</button>
      <button type="button" class="unibot-chip" data-q="Olvidé mi contraseña">Olvidé mi clave</button>
      <button type="button" class="unibot-chip" data-q="Soy empresa, ¿cómo publico vacantes?">Soy empresa</button>
    </div>

    <form class="unibot-form" id="unibot-form" autocomplete="off">
      <input
        type="text"
        class="unibot-input"
        id="unibot-input"
        placeholder="Escribe tu pregunta..."
        maxlength="240"
        aria-label="Escribe tu pregunta al asistente"
      />
      <button type="submit" class="unibot-send" aria-label="Enviar mensaje">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16">
          <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
        </svg>
      </button>
    </form>
  </div>

  <button type="button" class="unibot-fab" id="unibot-fab" aria-label="Abrir asistente Uniempleo" aria-expanded="false">
    <span class="unibot-fab-pulse" aria-hidden="true"></span>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="24" height="24">
      <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
    </svg>
  </button>
</div>

<script src="/JS/csrf-init.js"></script>
<script src="/JS/js-login.js"></script>
<script src="/JS/js-login-effects.js"></script>

</body>
</html>
