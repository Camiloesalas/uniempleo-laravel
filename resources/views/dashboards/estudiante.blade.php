<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="{{ csrf_token() }}"/>
  <title>Panel Estudiante – Uniempleo</title>
  <link rel="icon" href="/favicon.ico" type="image/x-icon"/>
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="/CSS/css-estudiantes.css">
  <link rel="stylesheet" href="/CSS/css-modals-pro.css">
</head>
<body>

<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- ══ MODAL POSTULAR ══ -->
<div class="modal-overlay" id="modal-postular">
  <div class="modal modal-pro" style="position:relative">
    <div class="modal-close" style="z-index:5" onclick="closeModal()">✕</div>
    <div class="modal-pro-scroll">
      <div class="vac-modal-hero">
        <div class="vac-modal-top">
          <div class="vac-modal-avatar" id="modal-vac-avatar">EM</div>
          <div class="vac-modal-heading">
            <h2 id="modal-titulo">Detalles de la vacante</h2>
            <div class="sub" id="modal-empresa">Empresa · Tipo de oportunidad</div>
            <div class="vac-modal-chips">
              <span class="vac-chip gold" id="modal-chip-salario">Salario a convenir</span>
              <span class="vac-chip blue" id="modal-chip-modalidad">Modalidad</span>
              <span class="vac-chip" id="modal-chip-tipo">Tipo</span>
            </div>
          </div>
        </div>
      </div>

      <div class="vac-modal-body">
        <div id="modal-detail" class="modal-detail" style="margin-bottom:0">
          <div class="vac-meta-grid">
            <div class="vac-meta-card">
              <span class="vac-meta-label"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>Ubicación</span>
              <p class="vac-meta-val" id="modal-ciudad">—</p>
            </div>
            <div class="vac-meta-card">
              <span class="vac-meta-label"><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>Modalidad</span>
              <p class="vac-meta-val" id="modal-modalidad">—</p>
            </div>
            <div class="vac-meta-card">
              <span class="vac-meta-label"><svg viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>Salario</span>
              <p class="vac-meta-val" id="modal-salario">—</p>
            </div>
            <div class="vac-meta-card">
              <span class="vac-meta-label"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>Tipo</span>
              <p class="vac-meta-val" id="modal-tipo">—</p>
            </div>
            <div class="vac-meta-card">
              <span class="vac-meta-label"><svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>Educación</span>
              <p class="vac-meta-val" id="modal-educacion">—</p>
            </div>
            <div class="vac-meta-card">
              <span class="vac-meta-label"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>Experiencia / Fecha</span>
              <p class="vac-meta-val"><span id="modal-experiencia">—</span> · <span id="modal-fecha">—</span></p>
            </div>
          </div>

          <div class="vac-section-block accent-left">
            <div class="vac-section-title">
              <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
              Descripción del cargo
            </div>
            <p class="vac-desc-text" id="modal-descripcion">—</p>
          </div>

          <div class="vac-section-block">
            <div class="vac-section-title">
              <svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
              Habilidades y competencias
            </div>
            <div class="vac-skills-list" id="modal-habilidades">—</div>
          </div>

          <div class="vac-modal-footer">
            <button class="btn-secondary" id="modal-visit-company-btn" type="button" onclick="if(currentVacanteData && currentVacanteData.empresa_id){ closeModal(); abrirEmpresaPanel(currentVacanteData.empresa_id); }">Ver perfil de la empresa</button>
            <button class="btn-primary" id="modal-open-form-btn" type="button">Postularme a esta vacante →</button>
          </div>
        </div>

        <div id="modal-form" class="modal-form" style="display:none">
          <div class="apply-step-banner">
            <svg viewBox="0 0 24 24" fill="none" stroke="var(--gold)" stroke-width="2" width="18" height="18" style="flex-shrink:0"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <span>Completa tu postulación. Si ya tienes tu hoja de vida cargada en tu perfil, adjuntar un nuevo PDF aquí es opcional.</span>
          </div>

          <div class="input-group">
            <label>Carta de presentación</label>
            <textarea id="carta" placeholder="Cuéntale a la empresa por qué eres el candidato ideal para esta posición..."></textarea>
          </div>

          <div class="apply-form-two">
            <div class="input-group">
              <label>Entrevista sugerida (opcional)</label>
              <input type="date" id="fecha-entrevista" style="color-scheme:dark"/>
            </div>
            <div class="input-group">
              <label>Disponibilidad de inicio</label>
              <select id="disponibilidad">
                <option value="">Selecciona</option>
                <option>Inmediata</option>
                <option>En 15 días</option>
                <option>En 1 mes</option>
                <option>En 2 meses</option>
              </select>
            </div>
          </div>

          <div class="input-group">
            <label>Hoja de vida (PDF opcional)</label>
            <div class="file-drop">
              <input type="file" id="cv-file" accept=".pdf" onchange="cvSelected()"/>
              <div class="file-icon"><svg viewBox="0 0 24 24" fill="none" stroke="var(--gold)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="24" height="24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div>
              <div class="file-text">Arrastra o <span>haz clic para subir</span> tu CV en PDF</div>
              <div class="file-name" id="cv-name"></div>
            </div>
          </div>

          <div class="vac-modal-footer">
            <button class="btn-cancel" type="button" onclick="mostrarDetalleVacante()">← Volver al detalle</button>
            <button class="btn-confirm" type="button" onclick="confirmarPostulacion()">Enviar postulación</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ══ MODAL EMPRESA (PÚBLICO - PRESENTACIÓN CORPORATIVA) ══ -->
<div class="modal-overlay" id="modal-empresa-public" style="display:none;">
  <div class="modal modal-pro" style="position:relative">
    <div class="modal-close" style="z-index:5" onclick="closeEmpresaPanel()">✕</div>
    <div class="modal-pro-scroll">
      <div class="emp-cover-banner"></div>
      <div class="emp-modal-content">
        <div class="emp-profile-header">
          <div class="emp-profile-id">
            <div id="empresa-avatar" class="emp-hero-avatar">EM</div>
            <div>
              <span class="emp-verified-badge">✓ Empresa Aliada · Unicolombo</span>
              <div id="empresa-modal-name" class="emp-hero-name">Nombre de la empresa</div>
              <div id="empresa-modal-sub" class="emp-hero-tagline">Sector empresarial · Cartagena</div>
            </div>
          </div>
        </div>
        <span id="empresa-modal-titulo" style="display:none"></span>

        <div class="emp-kpi-grid">
          <div class="emp-kpi-card">
            <div class="emp-kpi-icon"><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg></div>
            <div>
              <div id="empresa-modal-vacantes" class="emp-kpi-val">0</div>
              <div class="emp-kpi-lbl">Vacantes activas</div>
            </div>
          </div>
          <div class="emp-kpi-card">
            <div class="emp-kpi-icon"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
            <div>
              <div id="empresa-modal-empleados" class="emp-kpi-val">—</div>
              <div class="emp-kpi-lbl">Colaboradores</div>
            </div>
          </div>
          <div class="emp-kpi-card">
            <div class="emp-kpi-icon"><svg viewBox="0 0 24 24"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg></div>
            <div>
              <div id="empresa-modal-tamanio" class="emp-kpi-val">—</div>
              <div class="emp-kpi-lbl">Tamaño</div>
            </div>
          </div>
        </div>

        <div class="vac-section-block accent-left">
          <div class="vac-section-title">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            Acerca de la empresa
          </div>
          <p id="empresa-modal-bio" class="vac-desc-text">Organización aliada a la Fundación Universitaria Colombo Internacional para la vinculación de talento universitario y egresados.</p>
        </div>

        <div class="emp-info-grid">
          <div class="emp-info-item">
            <div class="detail-title"><svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>Ubicación</div>
            <div class="detail-val" id="empresa-modal-city">—</div>
          </div>
          <div class="emp-info-item">
            <div class="detail-title"><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>Sector</div>
            <div class="detail-val" id="empresa-modal-sector">—</div>
          </div>
          <div class="emp-info-item">
            <div class="detail-title"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2A19.79 19.79 0 0 1 11.62 19a19.45 19.45 0 0 1-6-6A19.79 19.79 0 0 1 3.09 4.18 2 2 0 0 1 5.08 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L9.07 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>Contacto público</div>
            <div class="detail-val" id="empresa-modal-contact">—</div>
          </div>
        </div>

        <div class="vac-modal-footer" style="justify-content:flex-end">
          <button class="btn-secondary" type="button" onclick="closeEmpresaPanel()">Cerrar</button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ══ SIDEBAR ══ -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg></div>
    <div class="brand-name">Uni<span>empleo</span></div>
  </div>
  <div class="sidebar-user">
    <div class="user-avatar" id="sidebar-avatar">JS</div>
    <div>
      <div class="user-name" id="sidebar-name">Usuario</div>
      <div class="user-role" id="sidebar-role">Estudiante</div>
    </div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-label">Principal</div>
    <div class="nav-item active" onclick="showPage('dashboard',this)">
      <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
      Dashboard
    </div>
    <div class="nav-item" onclick="showPage('oportunidades',this)">
      <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      Oportunidades
      <span class="nav-badge" id="nav-badge-oportunidades"></span>
    </div>
    <div class="nav-item" onclick="showPage('postulaciones',this)">
      <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="9" y1="13" x2="15" y2="13"/><line x1="9" y1="17" x2="12" y2="17"/></svg>
      Mis postulaciones
      <span class="nav-badge" style="background:var(--warn);color:#fff" id="nav-badge-postulaciones"></span>
    </div>
    <div class="nav-item" onclick="showPage('mensajes',this)">
      <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      Mensajes
      <span class="nav-badge red" id="nav-badge-mensajes"></span>
    </div>
    <div class="nav-label">Explorar</div>
    <div class="nav-item" onclick="showPage('practicas',this)">
      <svg viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
      Prácticas / Pasantías
      <span class="nav-badge green" id="nav-badge-practicas"></span>
    </div>
    <div class="nav-item" onclick="showPage('alertas',this)">
      <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
      Alertas
      <span class="nav-badge red" id="nav-badge-alertas"></span>
    </div>
    <div class="nav-item" onclick="showPage('estadisticas',this)">
      <svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M18.7 8l-5.1 5.2-2.8-2.7L7 14.3"/></svg>
      Estadísticas
    </div>
    <div class="nav-label">Cuenta</div>
    <div class="nav-item" onclick="showPage('perfil',this)">
      <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      Mi perfil / CV
    </div>
  </nav>
  <div class="sidebar-footer">
    <div class="nav-item logout" onclick="uniempleoLogout()">
      <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Cerrar sesión
    </div>
  </div>
</aside>

<!-- ══ MAIN ══ -->
<div class="main">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:14px">
      <div class="menu-toggle" onclick="toggleSidebar()" style="display:none">
        <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </div>
      <div class="topbar-left">
        <h1 id="page-title">Dashboard</h1>
        <p id="page-sub">Bienvenido</p>
      </div>
    </div>
    <div class="topbar-right">
      <div class="search-bar">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" id="search-input" placeholder="Buscar oportunidades..."/>
        <div id="search-results" class="search-results" style="display:none"></div>
      </div>
      <div class="icon-btn" style="cursor:pointer" title="Ver alertas" onclick="showPage('alertas',null)">
        <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        <div class="notif-dot"></div>
      </div>
      <div class="user-avatar" id="topbar-avatar" style="cursor:pointer" onclick="showPage('perfil',null)">ES</div>
    </div>
  </div>

  <div class="content">

    <!-- ══ DASHBOARD ══ -->
    <div class="page active" id="page-dashboard">
      <div class="stats-row">
          <div class="stat-card"><div class="stat-icon gold"><svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/></svg></div><div><div class="stat-num" id="stat-vacantes-new"></div><div class="stat-label">Oportunidades disponibles</div></div></div>
          <div class="stat-card"><div class="stat-icon green"><svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0 1.1.9-2 2-2z"/><polyline points="2,6 12,13 22,6"/></svg></div><div><div class="stat-num" id="stat-postulaciones-active"></div><div class="stat-label">Postulaciones activas</div></div></div>
          <div class="stat-card"><div class="stat-icon blue"><svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><path d="M12 1v22M4.22 4.22l15.56 15.56M1 12h22M4.22 19.78L19.78 4.22"/></svg></div><div><div class="stat-num" id="stat-practicas"></div><div class="stat-label">Prácticas disponibles</div></div></div>
          <div class="stat-card"><div class="stat-icon orange"><svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></div><div><div class="stat-num" id="stat-vistas"></div><div class="stat-label">Vistas a tu perfil</div></div></div>
        </div>

      <div class="two-col">
        <!-- Oportunidades destacadas -->
        <div class="card">
          <div class="card-header"><h3>Oportunidades para ti</h3><span class="link" onclick="showPage('oportunidades',null)">Ver todas →</span></div>
          <div class="card-body" style="padding-top:12px" id="dashboard-vacantes">
            <!-- Vacantes para el dashboard se cargan dinámicamente desde JS -->
          </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:16px">
          <!-- Perfil -->
          <div class="card">
            <div class="card-header"><h3>Mi perfil</h3><span class="link"  onclick="showPage('perfil',null)">Editar →</span></div>
            <div class="card-body">
              <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:5px"><span>Completitud</span><span id="dash-perfil-pct" style="color:var(--gold);font-weight:700">0%</span></div>
              <div style="height:6px;background:var(--dark3);border-radius:3px;overflow:hidden;margin-bottom:10px"><div id="dash-perfil-fill" style="height:100%;width:0%;background:linear-gradient(90deg,var(--gold),var(--gold-light));border-radius:3px;transition:width 0.6s ease"></div></div>
              <p style="font-size:11px;color:var(--muted);line-height:1.6"><span id="dash-perfil-hint">Completa tus datos académicos y hoja de vida.</span> <span style="color:var(--gold);cursor:pointer;font-weight:600" onclick="showPage('perfil',null)">Editar →</span></p>
            </div>
          </div>
          <!-- Alertas -->
          <div class="card">
            <div class="card-header"><h3>Alertas</h3><span class="link" onclick="showPage('alertas',null)">Ver todas →</span></div>
            <div class="card-body">
              <div id="dashboard-alertas"></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Mis postulaciones recientes -->
      <div class="card one-col">
        <div class="card-header"><h3>Mis postulaciones recientes</h3><span class="link" onclick="showPage('postulaciones',null)">Ver todas →</span></div>
        <div class="card-body" style="padding-top:8px">
          <div id="dashboard-postulaciones" style="display:grid;grid-template-columns:1fr;gap:0 32px">
            <!-- postulaciones recientes se cargarán dinámicamente -->
          </div>
        </div>
      </div>
    </div>

    <!-- ══ OPORTUNIDADES ══ -->
    <div class="page" id="page-oportunidades">
      <div class="filter-row">
        <button class="filter-btn active" onclick="setFilter(this)">Todas</button>
        <button class="filter-btn" onclick="setFilter(this)">Prácticas</button>
        <button class="filter-btn" onclick="setFilter(this)">Pasantías</button>
        <button class="filter-btn" onclick="setFilter(this)">Tiempo completo</button>
        <button class="filter-btn" onclick="setFilter(this)">Medio tiempo</button>
        <button class="filter-btn" onclick="setFilter(this)">Remoto</button>
      </div>

      <!-- Wrapper visual (mantiene diseño); el listado real se renderiza dentro -->
      <div id="page-oportunidades-body" style="display:flex;flex-direction:column;gap:12px">
        <!-- Vacantes públicas se inyectan aquí desde JS -->
      </div>
    </div>

    <!-- ══ POSTULACIONES ══ -->
    <div class="page" id="page-postulaciones">
      <div class="card one-col">
        <div class="card-header"><h3>Mis postulaciones</h3></div>
        <div class="card-body" style="padding-top:8px">
          <div id="postulaciones-list" style="display:grid;grid-template-columns:1fr;gap:0 32px">
            <!-- Las postulaciones del usuario se inyectan aquí desde JS -->
          </div>
        </div>
      </div>
    </div>

    <!-- ══ PRÁCTICAS / PASANTÍAS ══ -->
    <div class="page" id="page-practicas">
      <div style="background:var(--gold-dim);border:1px solid rgba(201,168,76,0.25);border-radius:14px;padding:18px 22px;margin-bottom:22px;display:flex;align-items:center;gap:14px">
        <div style="font-size:28px">🎓</div>
        <div>
          <div style="font-size:14px;font-weight:700;margin-bottom:3px">Prácticas y Pasantías Unicolombo</div>
          <div style="font-size:12px;color:var(--muted)">Estas oportunidades están avaladas por tu facultad. Al postularte, el sistema notifica automáticamente a tu director de prácticas.</div>
        </div>
      </div>

      <div id="page-practicas-body">
        <!-- Las prácticas se cargarán dinámicamente aquí -->
      </div>
    </div>

    <!-- ══ MENSAJES ══ -->
    <div class="page" id="page-mensajes">
      <div class="card">
        <div class="card-header"><h3>Mensajes con empresas</h3></div>
        <div class="chat-layout">
          <div id="msg-list" style="border-right:1px solid var(--border)">
            <!-- Las empresas se cargarán dinámicamente aquí -->
          </div>
          <div style="display:flex;flex-direction:column;border-left:1px solid var(--border)">
            <div class="chat-head">
              <div class="msg-avatar" style="width:32px;height:32px;font-size:11px;background:linear-gradient(135deg,#2563EB,#06B6D4)" id="chat-av">--</div>
              <div><div style="font-size:13px;font-weight:700" id="chat-name">Selecciona una empresa</div><div style="font-size:10px;color:var(--success)">● En línea</div></div>
            </div>
            <div class="chat-messages" id="chat-messages">
              <div style="padding:20px;text-align:center;color:var(--muted);font-size:12px">Selecciona una empresa para iniciar el chat</div>
            </div>
            <div class="chat-input-row">
              <input type="text" id="chat-inp" placeholder="Escribe un mensaje..." onkeydown="sendMsg(event)"/>
              <button class="btn-send" onclick="sendMsgBtn()">Enviar</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ══ ALERTAS ══ -->
    <div class="page" id="page-alertas">
      <div class="card">
        <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;gap:12px">
          <h3>Centro de alertas</h3>
          <button class="btn-secondary" id="btn-clear-alertas">Borrar todo</button>
        </div>
        <div class="card-body">
          <div id="alertas-list"></div>
        </div>
      </div>
    </div>

    <!-- ══ ESTADÍSTICAS ══ -->
    <div class="page" id="page-estadisticas">
      <div class="stats-row">
        <div class="stat-card"><div class="stat-icon gold"><svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="2,6 12,13 22,6"/></svg></div><div><div class="stat-num" id="stat-est-postulaciones"></div><div class="stat-label">Postulaciones activas</div></div></div>
        <div class="stat-card"><div class="stat-icon green"><svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></div><div><div class="stat-num" id="stat-est-entrevistas"></div><div class="stat-label">Entrevistas</div></div></div>
        <div class="stat-card"><div class="stat-icon blue"><svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></div><div><div class="stat-num" id="stat-est-vistas"></div><div class="stat-label">Vistas al perfil</div></div></div>
        <div class="stat-card"><div class="stat-icon orange"><svg fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg></div><div><div class="stat-num" id="stat-est-perfil"></div><div class="stat-label">Perfil completo</div></div></div>
      </div>
      <div class="card">
        <div class="card-header"><h3>Postulaciones por mes</h3></div>
        <div class="card-body">
          <div id="postulaciones-chart" class="chart-area">
            <!-- Gráfico se carga dinámicamente -->
          </div>
        </div>
      </div>
    </div>

    <!-- ══ PERFIL ══ -->
    <div class="page" id="page-perfil">
      <div class="profile-hero">
        <div class="profile-avatar-big" id="perfil-avatar">US</div>
        <div style="flex:1">
          <h2 id="perfil-nombre" style="font-size:22px;font-weight:700;margin-bottom:4px">Usuario</h2>
          <p id="perfil-role" style="font-size:13px;color:var(--muted)">Estudiante · — · Unicolombo</p>
          <div id="perfil-tags" style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap"></div>
        </div>
        <button class="btn-edit" id="btn-edit-profile">Editar perfil</button>
      </div>
      <div class="profile-grid">
        <div class="card">
          <div class="card-header"><h3>Información personal</h3></div>
          <div class="card-body">
            <div class="info-row"><span class="info-key">Cédula</span><span class="info-val" id="perfil-cedula">—</span></div>
            <div class="info-row"><span class="info-key">Código estudiantil</span><span class="info-val" id="perfil-codigo">—</span></div>
            <div class="info-row"><span class="info-key">Correo</span><span class="info-val" id="perfil-email">—</span></div>
            <div class="info-row"><span class="info-key">Teléfono</span><span class="info-val" id="perfil-telefono">—</span></div>
            <div class="info-row"><span class="info-key">Ciudad</span><span class="info-val" id="perfil-ciudad">—</span></div>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><h3>Formación académica</h3></div>
          <div class="card-body">
            <div class="info-row"><span class="info-key">Programa</span><span class="info-val" id="perfil-programa">—</span></div>
            <div class="info-row"><span class="info-key">Semestre</span><span class="info-val" id="perfil-semestre">—</span></div>
            <div class="info-row"><span class="info-key">Promedio acumulado</span><span class="info-val" id="perfil-promedio">—</span></div>
            <div class="info-row"><span class="info-key">Hoja de vida</span><span class="info-val" id="perfil-cv">—</span></div>
            <div class="info-row"><span class="info-key">Apto para prácticas</span><span class="info-val" id="perfil-apto">—</span></div>
          </div>
        </div>
      </div>
      <!-- Botones de edición (ocultos por defecto) -->
      <div id="edit-buttons" style="display:none;text-align:center;margin-top:20px;">
        <button class="btn-primary" id="btn-save-profile" style="margin-right:10px;">Guardar cambios</button>
        <button class="btn-secondary" id="btn-cancel-edit">Cancelar</button>
      </div>
    </div>

  </div>
</div>

<script src="/JS/csrf-init.js"></script>
<script src="/JS/ui-feedback.js"></script>
<script src="/JS/candidate-common.js"></script>
<script src="/JS/js-estudiante.js"></script>
</body>
</html>
