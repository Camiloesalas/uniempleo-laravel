<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="{{ csrf_token() }}"/>
  <title>Dashboard Estudiante – Uniempleo</title>
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="/CSS/css-estudiantes.css">
</head>
<body>

<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- ══ MODAL POSTULAR ══ -->
<div class="modal-overlay" id="modal-postular">
  <div class="modal" style="position:relative">
    <div class="modal-close" onclick="closeModal()">✕</div>
    <h2 id="modal-titulo">Detalles de la vacante</h2>
    <div class="sub" id="modal-empresa">Empresa · Tipo de oportunidad</div>

    <div id="modal-detail" class="modal-detail">
      <div class="detail-grid">
        <div><strong>Modalidad</strong><p id="modal-modalidad">—</p></div>
        <div><strong>Ubicación</strong><p id="modal-ciudad">—</p></div>
        <div><strong>Salario</strong><p id="modal-salario">—</p></div>
        <div><strong>Tipo</strong><p id="modal-tipo">—</p></div>
        <div><strong>Experiencia</strong><p id="modal-experiencia">—</p></div>
        <div><strong>Nivel educativo</strong><p id="modal-educacion">—</p></div>
        <div><strong>Habilidades</strong><p id="modal-habilidades">—</p></div>
        <div><strong>Publicado</strong><p id="modal-fecha">—</p></div>
      </div>
      <div class="detail-description">
        <h3>Descripción</h3>
        <p id="modal-descripcion">—</p>
      </div>
      <div class="modal-btn-row">
        <button class="btn-primary" id="modal-open-form-btn" type="button">Postular</button>
      </div>
    </div>

    <div id="modal-form" class="modal-form" style="display:none">
      <div class="input-group">
        <label>Carta de presentación</label>
        <textarea id="carta" placeholder="Cuéntale a la empresa por qué eres el candidato ideal para esta posición..."></textarea>
      </div>

      <div class="input-group">
        <label>Hoja de vida (PDF)</label>
        <div class="file-drop">
          <input type="file" id="cv-file" accept=".pdf" onchange="cvSelected()"/>
          <div class="file-icon">📄</div>
          <div class="file-text">Arrastra o <span>haz clic para subir</span> tu CV</div>
          <div class="file-name" id="cv-name"></div>
        </div>
      </div>

      <div class="input-group">
        <label>¿Quieres agendar entrevista? (opcional)</label>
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

      <div class="modal-btn-row">
        <button class="btn-cancel" type="button" onclick="mostrarDetalleVacante()">Volver</button>
        <button class="btn-confirm" type="button" onclick="confirmarPostulacion()">Enviar postulación ✈️</button>
      </div>
    </div>
  </div>
</div>

<!-- ══ MODAL EMPRESA (PÚBLICO) ══ -->
<div class="modal-overlay" id="modal-empresa-public" style="display:none;">
  <div class="modal" style="max-width:720px;position:relative">
    <div class="modal-close" onclick="closeEmpresaPanel()">✕</div>
    <h2 id="empresa-modal-titulo">Empresa</h2>
    <div class="sub" id="empresa-modal-sub">Información pública</div>

    <div class="modal-body empresa-panel">
      <div class="empresa-panel-header">
        <div id="empresa-avatar" class="empresa-avatar">🏢</div>
        <div class="empresa-panel-head">
          <div id="empresa-modal-name" class="empresa-modal-name">Nombre de la empresa</div>
          <div class="empresa-modal-sub">Información pública</div>
          <div id="empresa-modal-bio" class="empresa-modal-bio">Esta empresa comparte información pública de contacto y vacantes.</div>
        </div>
      </div>

      <div class="empresa-stat-grid">
        <div class="empresa-stat-card">
          <div class="stat-label">Vacantes activas</div>
          <div id="empresa-modal-vacantes" class="stat-value">0</div>
        </div>
        <div class="empresa-stat-card">
          <div class="stat-label">Empleados</div>
          <div id="empresa-modal-empleados" class="stat-value">—</div>
        </div>
        <div class="empresa-stat-card">
          <div class="stat-label">Tamaño</div>
          <div id="empresa-modal-tamanio" class="stat-value">—</div>
        </div>
      </div>

      <div class="empresa-detail-grid">
        <div class="empresa-detail-card">
          <div class="detail-title">Ubicación</div>
          <div id="empresa-modal-city">—</div>
        </div>
        <div class="empresa-detail-card">
          <div class="detail-title">Sector</div>
          <div id="empresa-modal-sector">—</div>
        </div>
        <div class="empresa-detail-card">
          <div class="detail-title">Contacto público</div>
          <div id="empresa-modal-contact">—</div>
        </div>
      </div>

      <div class="empresa-panel-footer">
        <button class="btn-secondary" onclick="closeEmpresaPanel()">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<!-- ══ SIDEBAR ══ -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">🎓</div>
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
        <div class="stat-card"><div class="stat-icon orange">📈</div><div><div class="stat-num" id="stat-est-perfil"></div><div class="stat-label">Perfil completo</div></div></div>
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
        <button class="btn-edit" id="btn-edit-profile">✏️ Editar perfil</button>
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
<script src="/JS/js-estudiante.js"></script>
</body>
</html>
