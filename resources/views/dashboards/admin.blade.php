<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <meta name="csrf-token" content="{{ csrf_token() }}"/>
  <title>Panel Administrador – Uniempleo</title>
  <link rel="icon" href="/favicon.ico" type="image/x-icon"/>
  <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="/CSS/css-empresa.css">
</head>
<body>

<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- ══ SIDEBAR ══ -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">🛡️</div>
    <div>
      <div class="brand-name">Uni<span>empleo</span></div>
      <div class="brand-sub">Panel Administrador</div>
    </div>
  </div>

  <div class="sidebar-company">
    <div class="company-logo" id="admin-avatar">AD</div>
    <div>
      <div class="company-name" id="admin-name">Administrador</div>
      <div class="company-sector" id="admin-email">Unicolombo</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Administración</div>
    <div class="nav-item active" onclick="showPage('resumen', this)">
      <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
      Resumen
    </div>
    <div class="nav-item" onclick="showPage('usuarios', this)">
      <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      Usuarios y Empresas
      <span class="nav-badge" id="nav-badge-usuarios">0</span>
    </div>
    <div class="nav-item" onclick="showPage('vacantes', this)">
      <svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
      Vacantes
      <span class="nav-badge green" id="nav-badge-vacantes">0</span>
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
        <h1 id="page-title">Resumen general</h1>
        <p id="page-sub">Control de cuentas, empresas y vacantes de Uniempleo</p>
      </div>
    </div>
    <div class="topbar-right">
      <div class="search-bar">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" id="admin-search" placeholder="Buscar usuarios o vacantes..." autocomplete="off"/>
      </div>
      <button class="btn-secondary" type="button" onclick="loadAdminOverview()" style="padding:8px 14px;font-size:12px">↻ Actualizar</button>
    </div>
  </div>

  <div class="content">
    <!-- ══ RESUMEN ══ -->
    <div class="page active" id="page-resumen">
      <div class="stats-row">
        <div class="stat-card"><div class="stat-icon gold">👥</div><div><div class="stat-num" id="adm-stat-usuarios">0</div><div class="stat-label">Cuentas registradas</div></div></div>
        <div class="stat-card"><div class="stat-icon green"><svg fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg></div><div><div class="stat-num" id="adm-stat-empresas">0</div><div class="stat-label">Empresas</div></div></div>
        <div class="stat-card"><div class="stat-icon blue">💼</div><div><div class="stat-num" id="adm-stat-vacantes">0</div><div class="stat-label">Vacantes activas</div></div></div>
        <div class="stat-card"><div class="stat-icon orange"><svg fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" width="20" height="20" viewBox="0 0 24 24"><path d="M22 2L11 13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg></div><div><div class="stat-num" id="adm-stat-postulaciones">0</div><div class="stat-label">Postulaciones</div></div></div>
      </div>

      <div class="two-col">
        <div class="card">
          <div class="card-header"><h3>Últimas cuentas registradas</h3><span class="link" onclick="showPage('usuarios', null)">Ver todas →</span></div>
          <div class="card-body">
            <table class="vac-table">
              <thead><tr><th>Usuario</th><th>Rol</th><th>Estado</th><th>Acción</th></tr></thead>
              <tbody id="adm-recent-users"></tbody>
            </table>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><h3>Últimas vacantes</h3><span class="link" onclick="showPage('vacantes', null)">Ver todas →</span></div>
          <div class="card-body">
            <table class="vac-table">
              <thead><tr><th>Vacante</th><th>Empresa</th><th>Estado</th><th>Acción</th></tr></thead>
              <tbody id="adm-recent-vacantes"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- ══ USUARIOS Y EMPRESAS ══ -->
    <div class="page" id="page-usuarios">
      <div class="card">
        <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
          <h3>Gestión de usuarios y empresas</h3>
          <div style="display:flex;gap:6px;flex-wrap:wrap" id="adm-role-filters">
            <button type="button" class="btn-secondary adm-filter active" data-role="todos" style="padding:6px 12px;font-size:11px">Todos</button>
            <button type="button" class="btn-secondary adm-filter" data-role="estudiante" style="padding:6px 12px;font-size:11px">Estudiantes</button>
            <button type="button" class="btn-secondary adm-filter" data-role="egresado" style="padding:6px 12px;font-size:11px">Egresados</button>
            <button type="button" class="btn-secondary adm-filter" data-role="empresa" style="padding:6px 12px;font-size:11px">Empresas</button>
          </div>
        </div>
        <div class="card-body">
          <table class="vac-table">
            <thead><tr><th>Nombre / Razón</th><th>Correo</th><th>Rol</th><th>Código / Cédula / NIT</th><th>Estado</th><th>Acción</th></tr></thead>
            <tbody id="adm-users-tbody"></tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ══ VACANTES ══ -->
    <div class="page" id="page-vacantes">
      <div class="card">
        <div class="card-header"><h3>Moderación de vacantes</h3></div>
        <div class="card-body">
          <table class="vac-table">
            <thead><tr><th>Vacante</th><th>Empresa</th><th>Modalidad</th><th>Postulados</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody id="adm-vacantes-tbody"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="/JS/csrf-init.js"></script>
<script src="/JS/ui-feedback.js"></script>
<script src="/JS/js-admin.js"></script>
</body>
</html>

