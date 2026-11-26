let adminUsers = [];
let adminVacantes = [];
let adminRoleFilter = 'todos';
let adminSearchQuery = '';

const adminTitles = {
  resumen:  ['Resumen general', 'Control de cuentas, empresas y vacantes de Uniempleo'],
  usuarios: ['Usuarios y Empresas', 'Activa o desactiva cuentas registradas en la plataforma'],
  vacantes: ['Moderación de vacantes', 'Pausa, reactiva o elimina ofertas publicadas'],
};

function escapeHtml(text) {
  return String(text ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function toggleSidebar(force) {
  const sb = document.getElementById('sidebar');
  const ov = document.getElementById('overlay');
  const open = force !== undefined ? force : !sb.classList.contains('open');
  sb.classList.toggle('open', open);
  ov.classList.toggle('show', open);
}

function showPage(name, el) {
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  const target = document.getElementById('page-' + name);
  if (target) target.classList.add('active');
  if (el) {
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    el.classList.add('active');
  }
  const [t, s] = adminTitles[name] || [name, ''];
  const pt = document.getElementById('page-title'); if (pt) pt.textContent = t;
  const ps = document.getElementById('page-sub'); if (ps) ps.textContent = s;
  if (window.innerWidth <= 900) toggleSidebar(false);
}

function loadAdminOverview() {
  fetch('/api/admin/overview', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) return;
      const st = data.stats || {};
      const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };

      if (data.admin) {
        set('admin-name', data.admin.nombre || 'Administrador');
        set('admin-email', data.admin.email || 'Unicolombo');
      }

      set('adm-stat-usuarios', st.usuarios ?? 0);
      set('adm-stat-empresas', st.empresas ?? 0);
      set('adm-stat-vacantes', st.vacantes_activas ?? 0);
      set('adm-stat-postulaciones', st.postulaciones ?? 0);
      set('nav-badge-usuarios', st.usuarios ?? 0);
      set('nav-badge-vacantes', st.vacantes_totales ?? 0);

      adminUsers = data.usuarios || [];
      adminVacantes = data.vacantes || [];
      renderAdminTables();
    })
    .catch((err) => uniempleoHandleError(err, 'No se pudo cargar el panel de administración.'));
}

function renderAdminTables() {
  const q = adminSearchQuery.trim().toLowerCase();

  // Usuarios filtrados
  const filteredUsers = adminUsers.filter(u => {
    if (adminRoleFilter !== 'todos' && u.tipo !== adminRoleFilter) return false;
    if (!q) return true;
    const hay = `${u.nombre} ${u.email} ${u.tipo} ${u.documento} ${u.detalle}`.toLowerCase();
    return hay.includes(q);
  });

  const usersTbody = document.getElementById('adm-users-tbody');
  if (usersTbody) {
    usersTbody.innerHTML = filteredUsers.length === 0
      ? '<tr><td colspan="6" style="text-align:center;color:var(--muted);padding:20px">No hay cuentas que coincidan.</td></tr>'
      : filteredUsers.map(u => `
        <tr>
          <td><div class="vac-title-cell">${escapeHtml(u.nombre)}</div><div class="vac-sub">${escapeHtml(u.detalle)}</div></td>
          <td style="color:var(--muted)">${escapeHtml(u.email)}</td>
          <td><span class="pill">${escapeHtml(u.tipo)}</span></td>
          <td style="color:var(--muted)">${escapeHtml(u.documento || '—')}</td>
          <td><span class="pill ${u.activo ? 'active' : 'closed'}">${u.activo ? 'Activa' : 'Desactivada'}</span></td>
          <td>
            <button type="button" class="btn-secondary" style="padding:5px 10px;font-size:11px" onclick="toggleAdminUser(${u.id})">
              ${u.activo ? 'Desactivar' : 'Activar'}
            </button>
          </td>
        </tr>`).join('');
  }

  const recentUsers = document.getElementById('adm-recent-users');
  if (recentUsers) {
    recentUsers.innerHTML = adminUsers.slice(0, 5).map(u => `
      <tr>
        <td><div class="vac-title-cell">${escapeHtml(u.nombre)}</div><div class="vac-sub">${escapeHtml(u.email)}</div></td>
        <td><span class="pill">${escapeHtml(u.tipo)}</span></td>
        <td><span class="pill ${u.activo ? 'active' : 'closed'}">${u.activo ? 'Activa' : 'Inactiva'}</span></td>
        <td><button type="button" class="btn-secondary" style="padding:4px 9px;font-size:11px" onclick="toggleAdminUser(${u.id})">${u.activo ? 'Desactivar' : 'Activar'}</button></td>
      </tr>`).join('') || '<tr><td colspan="4" style="text-align:center;color:var(--muted);padding:16px">Sin cuentas aún.</td></tr>';
  }

  // Vacantes filtradas
  const filteredVacantes = adminVacantes.filter(v => {
    if (!q) return true;
    const hay = `${v.titulo} ${v.empresa} ${v.ciudad} ${v.modalidad} ${v.estado}`.toLowerCase();
    return hay.includes(q);
  });

  const vacTbody = document.getElementById('adm-vacantes-tbody');
  if (vacTbody) {
    vacTbody.innerHTML = filteredVacantes.length === 0
      ? '<tr><td colspan="6" style="text-align:center;color:var(--muted);padding:20px">No hay vacantes que coincidan.</td></tr>'
      : filteredVacantes.map(v => `
        <tr>
          <td><div class="vac-title-cell">${escapeHtml(v.titulo)}</div><div class="vac-sub">${escapeHtml(v.ciudad)}</div></td>
          <td>${escapeHtml(v.empresa)}</td>
          <td><span class="pill">${escapeHtml(v.modalidad)}</span></td>
          <td><strong>${v.postulaciones_count}</strong></td>
          <td><span class="pill ${v.activa ? 'active' : 'paused'}">${escapeHtml(v.estado)}</span></td>
          <td>
            <div style="display:flex;gap:6px">
              <button type="button" class="btn-secondary" style="padding:5px 10px;font-size:11px" onclick="toggleAdminVacante(${v.id})">${v.activa ? 'Pausar' : 'Activar'}</button>
              <button type="button" class="btn-secondary" style="padding:5px 10px;font-size:11px;border-color:rgba(224,92,92,0.4);color:#E05C5C" onclick="deleteAdminVacante(${v.id})">Eliminar</button>
            </div>
          </td>
        </tr>`).join('');
  }

  const recentVac = document.getElementById('adm-recent-vacantes');
  if (recentVac) {
    recentVac.innerHTML = adminVacantes.slice(0, 5).map(v => `
      <tr>
        <td><div class="vac-title-cell">${escapeHtml(v.titulo)}</div></td>
        <td style="color:var(--muted)">${escapeHtml(v.empresa)}</td>
        <td><span class="pill ${v.activa ? 'active' : 'paused'}">${escapeHtml(v.estado)}</span></td>
        <td><button type="button" class="btn-secondary" style="padding:4px 9px;font-size:11px" onclick="toggleAdminVacante(${v.id})">${v.activa ? 'Pausar' : 'Activar'}</button></td>
      </tr>`).join('') || '<tr><td colspan="4" style="text-align:center;color:var(--muted);padding:16px">Sin vacantes aún.</td></tr>';
  }
}

function toggleAdminUser(id) {
  fetch('/api/admin/usuarios/toggle', {
    method: 'POST',
    credentials: 'same-origin',
    body: new URLSearchParams({ id })
  })
    .then(r => r.json())
    .then(d => {
      if (d.ok) {
        uniempleoToast('Estado del usuario actualizado', 'success');
        loadAdminOverview();
      } else {
        uniempleoToast(d.msg || 'No se pudo actualizar el usuario', 'error');
      }
    })
    .catch((err) => uniempleoHandleError(err, 'No se pudo actualizar el usuario. Verifica tu conexión.'));
}

function toggleAdminVacante(id) {
  fetch('/api/admin/vacantes/toggle', {
    method: 'POST',
    credentials: 'same-origin',
    body: new URLSearchParams({ id })
  })
    .then(r => r.json())
    .then(d => {
      if (d.ok) {
        uniempleoToast('Estado de la vacante actualizado', 'success');
        loadAdminOverview();
      } else {
        uniempleoToast(d.msg || 'No se pudo actualizar la vacante', 'error');
      }
    })
    .catch((err) => uniempleoHandleError(err, 'No se pudo actualizar la vacante. Verifica tu conexión.'));
}

async function deleteAdminVacante(id) {
  const ok = await uniempleoConfirm({
    title: 'Eliminar vacante',
    message: '¿Eliminar esta vacante permanentemente? Esta acción no se puede deshacer.',
    confirmText: 'Eliminar',
    cancelText: 'Cancelar',
    danger: true
  });
  if (!ok) return;
  fetch('/api/admin/vacantes/eliminar', {
    method: 'POST',
    credentials: 'same-origin',
    body: new URLSearchParams({ id })
  })
    .then(r => r.json())
    .then(d => {
      if (d.ok) {
        uniempleoToast('Vacante eliminada permanentemente', 'success');
        loadAdminOverview();
      } else {
        uniempleoToast(d.msg || 'No se pudo eliminar la vacante', 'error');
      }
    })
    .catch((err) => uniempleoHandleError(err, 'No se pudo eliminar la vacante. Verifica tu conexión.'));
}

document.addEventListener('DOMContentLoaded', () => {
  loadAdminOverview();

  const search = document.getElementById('admin-search');
  if (search) {
    search.addEventListener('input', (e) => {
      adminSearchQuery = e.target.value || '';
      renderAdminTables();
    });
  }

  document.querySelectorAll('.adm-filter').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.adm-filter').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      adminRoleFilter = btn.getAttribute('data-role') || 'todos';
      renderAdminTables();
    });
  });
});

