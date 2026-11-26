<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="{{ csrf_token() }}"/>
  <title>Panel Empresa – Uniempleo</title>
  <link rel="icon" href="/favicon.ico" type="image/x-icon"/>
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="/CSS/css-empresa.css">
  <link rel="stylesheet" href="/CSS/css-modals-pro.css">
</head>
<body>

<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- ══ SIDEBAR ══ -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg></div>
    <div>
      <div class="brand-name">Uni<span>empleo</span></div>
      <div class="brand-sub">Panel Empresarial</div>
    </div>
  </div>

  <div class="sidebar-company">
    <div class="company-logo" id="sidebar-company-logo"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg></div>
    <div>
      <div class="company-name" id="sidebar-company-name">Empresa</div>
      <div class="company-sector" id="sidebar-company-sector">Sector</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Principal</div>
    <div class="nav-item active" onclick="showPage('dashboard',this)">
      <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
      Dashboard
    </div>
    <div class="nav-item" onclick="showPage('publicar',this)">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
      Publicar vacante
    </div>
    <div class="nav-item" onclick="showPage('vacantes',this)">
      <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      Mis vacantes
      <span class="nav-badge" id="nav-badge-vacantes"></span>
    </div>
    <div class="nav-item" onclick="showPage('candidatos',this)">
      <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Candidatos
      <span class="nav-badge green"></span>
    </div>

    <div class="nav-section-label">Gestión</div>
    <div class="nav-item" onclick="showPage('mensajes',this)">
      <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      Mensajes
      <span class="nav-badge red" id="nav-badge-mensajes"></span>
    </div>
    <div class="nav-item" onclick="showPage('estadisticas',this)">
      <svg viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
      Estadísticas
    </div>
    <div class="nav-item" onclick="showPage('perfil',this)">
      <svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
      Perfil empresa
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
      <div class="menu-toggle" onclick="toggleSidebar()">
        <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </div>
      <div class="topbar-left">
        <h1 id="page-title">Dashboard</h1>
        <p id="page-sub">Resumen de tu actividad empresarial</p>
      </div>
    </div>
    <div class="topbar-right">
      <div class="search-bar">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" id="empresa-search-input" placeholder="Buscar candidatos..." autocomplete="off" />
      </div>
      <div class="icon-btn" style="cursor:pointer" title="Ver candidatos postulados" onclick="showPage('candidatos',null)">
        <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        <div class="notif-dot"></div>
      </div>
      <div class="company-avatar" id="topbar-company-avatar" style="cursor:pointer" onclick="showPage('perfil',null)">EM</div>
    </div>
  </div>

  <div class="content">

    <!-- ══ DASHBOARD ══ -->
    <div class="page active" id="page-dashboard">
      <div class="stats-row">
        <div class="stat-card"><div class="stat-icon gold"><svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 3v4M8 3v4M2 11h20"/></svg></div><div><div class="stat-num" id="stat-vacantes">0</div><div class="stat-label">Vacantes activas</div></div></div>
          <div class="stat-card"><div class="stat-icon green"><svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div><div><div class="stat-num" id="stat-candidatos">0</div><div class="stat-label">Candidatos</div></div></div>
          <div class="stat-card"><div class="stat-icon blue"><svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></div><div><div class="stat-num" id="stat-vistas">0</div><div class="stat-label">Vistas a vacantes</div></div></div>

          <div class="stat-card"><div class="stat-icon orange"><svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div><div><div class="stat-num" id="stat-entrevistas">0</div><div class="stat-label">Entrevistas prog.</div></div></div>
      </div>

      <div class="two-col">
        <div class="card">
          <div class="card-header"><h3>Vacantes publicadas</h3><span class="link" onclick="showPage('vacantes',null)">Ver todas →</span></div>
          <div class="card-body">
            <div class="ue-table-scroll">
            <table class="vac-table">
              <thead><tr><th>Cargo</th><th>Modalidad</th><th>Estado</th><th>Candidatos</th><th>Vistas</th><th>Publicada</th><th>Acciones</th></tr></thead>
              <tbody id="dashboard-vacantes-tbody">
                <!-- Vacantes cargadas dinámicamente -->
              </tbody>
            </table>
            </div>
          </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:16px">
          <div class="card">
            <div class="card-header"><h3>Top candidatos</h3><span class="link" onclick="showPage('candidatos',null)">Ver todos →</span></div>
            <div class="card-body" id="dashboard-top-candidatos">
              <!-- Candidatos cargados dinámicamente -->
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h3>Actividad reciente</h3></div>
            <div class="card-body" id="dashboard-actividad-reciente" style="display:flex;flex-direction:column;gap:12px;font-size:12px">
              <!-- Actividad cargada dinámicamente -->
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ══ PUBLICAR VACANTE ══ -->
    <div class="page" id="page-publicar">
      <div class="card">
        <div class="card-header"><h3>Nueva vacante</h3></div>
        <div class="card-body">
          <div class="form-section">
            <div class="form-section-title">Información del cargo</div>
              <div class="form-grid two">
              <div class="input-group"><label>Nombre del cargo</label><input id="vac-titulo" type="text" placeholder="Ej: Desarrollador Full Stack Jr."/></div>
              <div class="input-group"><label>Área</label><div class="select-wrap"><select id="vac-area"><option value="">Selecciona el área</option><option value="Tecnología">Tecnología</option><option value="Diseño">Diseño</option><option value="Administración">Administración</option><option value="Marketing">Marketing</option></select></div></div>
            </div>
              <div class="form-grid one" style="margin-top:16px">
              <div class="input-group"><label>Descripción del cargo</label><textarea id="vac-descripcion" placeholder="Describe las responsabilidades y objetivos del rol..."></textarea></div>
            </div>
          </div>

          <div class="form-section">
            <div class="form-section-title">Requisitos</div>
            <div class="form-grid two">
              <div class="input-group"><label>Nivel de experiencia</label><div class="select-wrap"><select id="vac-experiencia"><option value="">Selecciona</option><option>Sin experiencia</option><option>Junior (0-2 años)</option><option>Semi-senior (2-4 años)</option><option>Senior (4+ años)</option></select></div></div>
              <div class="input-group"><label>Nivel educativo</label><div class="select-wrap"><select id="vac-educacion"><option value="">Selecciona</option><option>Técnico</option><option>Tecnólogo</option><option>Profesional</option><option>Especialización</option></select></div></div>
            </div>
            <div class="form-grid one" style="margin-top:16px">
              <div class="input-group">
                <label>Habilidades (presiona Enter para agregar)</label>
                <div class="tag-wrap" id="skill-wrap" onclick="document.getElementById('skill-inp').focus()">
                  <span class="skill-tag">React <span class="rm" onclick="this.parentElement.remove()">×</span></span>
                  <span class="skill-tag">Node.js <span class="rm" onclick="this.parentElement.remove()">×</span></span>
                  <input id="skill-inp" type="text" placeholder="Agregar habilidad..." onkeydown="addSkill(event)"/>
                </div>
              </div>
            </div>
          </div>

          <div class="form-section">
            <div class="form-section-title">Condiciones laborales</div>
            <div class="form-grid three">
              <div class="input-group"><label>Modalidad</label><div class="select-wrap"><select id="vac-modalidad"><option value="">Selecciona</option><option value="Presencial">Presencial</option><option value="Remoto">Remoto</option><option value="Híbrido">Híbrido</option></select></div></div>
              <div class="input-group"><label>Tipo de contrato</label><div class="select-wrap"><select id="vac-tipo"><option value="">Selecciona</option><option value="Término indefinido">Término indefinido</option><option value="Término fijo">Término fijo</option><option value="Prestación de servicios">Prestación de servicios</option><option value="Práctica">Práctica</option><option value="Pasantía">Pasantía</option></select></div></div>
              <div class="input-group"><label>Jornada</label><div class="select-wrap"><select id="vac-jornada"><option value="">Selecciona</option><option value="Tiempo completo">Tiempo completo</option><option value="Medio tiempo">Medio tiempo</option></select></div></div>
              <div class="input-group"><label>Salario mínimo (COP)</label><input id="vac-salario-min" type="text" placeholder="Ej: 2.500.000"/></div>
              <div class="input-group"><label>Salario máximo (COP)</label><input id="vac-salario-max" type="text" placeholder="Ej: 3.500.000"/></div>
              <div class="input-group"><label>Ciudad</label><input id="vac-ciudad" type="text" value="Cartagena"/></div>
            </div>
          </div>

            <div class="btn-row">
            <button class="btn-secondary" id="vac-save-draft">Guardar borrador</button>
            <button class="btn-primary" id="vac-publish-btn">Publicar vacante</button>
          </div>
        </div>
      </div>
    </div>

    <!-- ══ MIS VACANTES ══ -->
    <div class="page" id="page-vacantes">
      <div class="card">
        <div class="card-header"><h3>Todas mis vacantes</h3><button class="btn-primary" style="font-size:12px;padding:7px 16px" onclick="showPage('publicar',null)">+ Nueva vacante</button></div>
        <div class="card-body">
          <div class="ue-table-scroll">
          <table class="vac-table">
            <thead><tr><th>Cargo</th><th>Modalidad</th><th>Estado</th><th>Candidatos</th><th>Vistas</th><th>Publicada</th><th>Acciones</th></tr></thead>
            <tbody id="vacantes-tbody">
              <!-- Vacantes serán cargadas dinámicamente -->
            </tbody>
          </table>
          </div>
        </div>
      </div>
    </div>

    <!-- ══ CANDIDATOS ══ -->
    <div class="page" id="page-candidatos">
      <div class="card">
        <div class="card-header"><h3>Candidatos postulados</h3></div>
        <div class="ue-filter-bar" id="cand-status-filters">
          <button type="button" class="ue-filter-chip active" onclick="setCandidatoStatusFilter('todos', this)">Todos</button>
          <button type="button" class="ue-filter-chip" onclick="setCandidatoStatusFilter('enviada', this)">Enviada</button>
          <button type="button" class="ue-filter-chip" onclick="setCandidatoStatusFilter('revision', this)">En Revisión</button>
          <button type="button" class="ue-filter-chip" onclick="setCandidatoStatusFilter('entrevista', this)">Entrevista</button>
          <button type="button" class="ue-filter-chip" onclick="setCandidatoStatusFilter('aceptada', this)">Aceptada</button>
          <button type="button" class="ue-filter-chip" onclick="setCandidatoStatusFilter('rechazada', this)">Rechazada</button>
        </div>
        <div class="card-body" id="candidatos-list">
          <!-- Los candidatos se cargarán dinámicamente aquí -->
        </div>
      </div>
    </div>

    <!-- ══ MENSAJES ══ -->
    <div class="page" id="page-mensajes">
      <div class="card">
        <div class="card-header"><h3>Mensajes con candidatos</h3></div>
        <div class="chat-layout">
          <div class="msg-list" id="empresa-chat-list">
            <div class="msg-placeholder" style="padding:20px;text-align:center;color:var(--muted);font-size:13px">Cargando candidatos... espera un momento.</div>
          </div>
          <div style="display:flex;flex-direction:column;border-left:1px solid var(--border)">
            <div class="chat-head">
              <div class="msg-avatar" style="width:32px;height:32px;font-size:11px;background:linear-gradient(135deg,#2563EB,#06B6D4)" id="chat-av">--</div>
              <div style="flex:1"><div style="font-size:13px;font-weight:700" id="chat-name">Selecciona un candidato</div><div style="font-size:10px;color:var(--success)">● En línea</div></div>
              <button class="btn-icon" onclick="reloadChatMessages()" title="Recargar mensajes" style="width:24px;height:24px;font-size:12px;padding:0;margin:0;background:var(--light);border:1px solid var(--border);border-radius:4px;color:var(--muted);cursor:pointer;">↻</button>
            </div>
            <div id="chat-vacante-info"></div>
            <div class="chat-messages" id="chat-messages">
              <div style="padding:20px;text-align:center;color:var(--muted);font-size:12px">Selecciona un candidato para ver el chat en tiempo real.</div>
            </div>
            <div class="chat-input">
              <input type="text" id="chat-inp" placeholder="Escribe un mensaje..." onkeydown="sendMsg(event)"/>
              <button class="btn-send" onclick="sendMsgBtn()">Enviar</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ══ ESTADÍSTICAS ══ -->
    <!-- ══ ESTADÍSTICAS ══ -->
    <div class="page" id="page-estadisticas">
      <div class="stats-row">
        <div class="stat-card"><div class="stat-icon gold"><svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 3v4M8 3v4M2 11h20"/></svg></div><div><div class="stat-num" id="estadisticas-vacantes"></div><div class="stat-label">Vacantes activas</div></div></div>
        <div class="stat-card"><div class="stat-icon green"><svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div><div><div class="stat-num" id="estadisticas-candidatos"></div><div class="stat-label">Total candidatos</div></div></div>
        <div class="stat-card"><div class="stat-icon blue"><svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></div><div><div class="stat-num" id="estadisticas-vistas"></div><div class="stat-label">Vistas totales</div></div></div>
        <div class="stat-card"><div class="stat-icon orange"><svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></div><div><div class="stat-num" id="estadisticas-entrevistas"></div><div class="stat-label">Entrevistas</div></div></div>
      </div>
      <div class="two-col">
        <div class="card">
          <div class="card-header"><h3>Postulaciones por mes</h3></div>
          <div class="card-body">
            <div class="chart-area" id="postulaciones-chart"></div>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><h3>Vacantes por vistas</h3></div>
          <div class="card-body" id="vacantes-vistas-container"></div>
        </div>
      </div>
    </div>

    <!-- ══ PERFIL EMPRESA ══ -->
    <div class="page" id="page-perfil">
      <div class="profile-hero">
        <div class="company-logo-big" id="perfil-company-logo"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" width="28" height="28"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg></div>
        <div class="profile-info">
          <h2 id="perfil-company-name">Empresa</h2>
          <p id="perfil-company-sub">Sector · Ciudad · Registrada</p>
          <div class="profile-tags" id="perfil-company-tags"></div>
        </div>
        <button class="btn-edit" id="btn-edit-profile">Editar perfil</button>
      </div>
      <div class="profile-grid">
        <div class="card">
          <div class="card-header"><h3>Información empresarial</h3></div>
          <div class="card-body">
            <div class="info-row"><span class="info-key">Razón social</span><span class="info-val" id="perfil-razon">—</span></div>
            <div class="info-row"><span class="info-key">NIT</span><span class="info-val" id="perfil-nit">—</span></div>
            <div class="info-row"><span class="info-key">Sector</span><span class="info-val" id="perfil-sector">—</span></div>
            <div class="info-row"><span class="info-key">Ciudad</span><span class="info-val" id="perfil-ciudad">—</span></div>
            <div class="info-row"><span class="info-key">Tamaño</span><span class="info-val" id="perfil-tamano">—</span></div>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><h3>Contacto</h3></div>
          <div class="card-body">
            <div class="info-row"><span class="info-key">Responsable</span><span class="info-val" id="perfil-contacto-responsable">—</span></div>
            <div class="info-row"><span class="info-key">Cargo</span><span class="info-val" id="perfil-contacto-cargo">—</span></div>
            <div class="info-row"><span class="info-key">Correo</span><span class="info-val" id="perfil-contacto-email">—</span></div>
            <div class="info-row"><span class="info-key">Teléfono</span><span class="info-val" id="perfil-contacto-telefono">—</span></div>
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

<!-- ══ MODAL CANDIDATO (EJECUTIVO) ══ -->
<div class="modal-overlay" id="modal-candidato" style="display:none;" onclick="if(event.target.id==='modal-candidato') closeCandidateModal()">
  <div class="modal-content cand-modal-pro">
    <div class="cand-modal-cover">
      <button type="button" class="emp-cover-close" onclick="closeCandidateModal()" aria-label="Cerrar">✕</button>
    </div>

    <div class="cand-modal-body">
      <div class="cand-hero-row">
        <div class="cand-hero-avatar" id="candidato-avatar">US</div>
        <div class="cand-hero-meta">
          <div class="cand-hero-top">
            <h4 id="candidato-nombre">Nombre del Candidato</h4>
            <span class="cand-role-badge" id="candidato-tipo">Estudiante</span>
          </div>
          <p class="cand-hero-email" id="candidato-email">email@ejemplo.com</p>
          <div class="cand-vacante-pill" id="candidato-vacante-badge" style="display:none;"></div>
        </div>
      </div>

      <div class="cand-afinidad-card">
        <div class="cand-afinidad-head">
          <span class="cand-afinidad-title">Compatibilidad con la vacante</span>
          <span class="cand-afinidad-score" id="afinidad-text">0%</span>
        </div>
        <div class="cand-afinidad-track">
          <div class="cand-afinidad-fill" id="afinidad-fill" style="width: 0%"></div>
        </div>
        <p class="cand-afinidad-desc" id="afinidad-desc">Calculando afinidad...</p>
        <div class="cand-factores-wrap" id="afinidad-factores"></div>
      </div>

      <div class="vac-section-block">
        <div class="vac-section-title">Información Personal</div>
        <div class="cand-info-grid" id="candidato-info-personal">
          <!-- Información personal se carga dinámicamente -->
        </div>
      </div>

      <div class="vac-section-block">
        <div class="vac-section-title">Información Académica</div>
        <div class="cand-info-grid" id="candidato-info-academica">
          <!-- Información académica se carga dinámicamente -->
        </div>
      </div>

      <div class="vac-section-block" id="experiencia-section" style="display:none;">
        <div class="vac-section-title">Experiencia Profesional</div>
        <div class="cand-exp-box" id="candidato-experiencia">
          <!-- Experiencia se carga dinámicamente -->
        </div>
      </div>

      <div class="cand-modal-footer">
        <div class="cand-footer-actions" id="candidato-footer-actions">
          <span class="btn-cv-disabled" id="candidato-cv-wrap">Sin CV adjunto</span>
          <button type="button" class="btn-msg-pro" id="candidato-msg-btn">Enviar mensaje</button>
        </div>
        <button type="button" class="btn-secondary" onclick="closeCandidateModal()">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script src="/JS/csrf-init.js"></script>
<script src="/JS/ui-feedback.js"></script>
<script src="/JS/js-empresa.js"></script>
</body>
</html>