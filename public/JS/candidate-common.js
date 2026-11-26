// Utilidades y componentes compartidos entre los paneles de Estudiante y Egresado
function escapeHtml(text) {
  if (text === null || text === undefined) return '';
  return String(text)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function getEmpresaNombre(v) {
  return v.empresa_razon || v.empresa_contacto || (v.usuario_email ? v.usuario_email.split('@')[0] : 'Empresa');
}

function normalizePostulacionStatus(status) {
  const key = String(status || '').trim().toLowerCase();
  if (key === 'en revision' || key === 'revision') return 'revision';
  if (key === 'aceptada') return 'aceptada';
  if (key === 'entrevista') return 'entrevista';
  if (key === 'rechazada') return 'rechazada';
  return 'enviada';
}

function formatAlertTime(dateString) {
  const date = new Date(dateString);
  if (Number.isNaN(date.getTime())) return dateString;
  const diff = Date.now() - date.getTime();
  const minutes = Math.floor(diff / 60000);
  if (minutes < 1) return 'Hace unos segundos';
  if (minutes < 60) return 'Hace ' + minutes + ' min';
  const hours = Math.floor(minutes / 60);
  if (hours < 24) return 'Hace ' + hours + ' hora' + (hours === 1 ? '' : 's');
  const days = Math.floor(hours / 24);
  if (days < 7) return 'Hace ' + days + ' día' + (days === 1 ? '' : 's');
  return date.toLocaleDateString('es-ES', { day: '2-digit', month: 'long', year: 'numeric' });
}

function renderAlerts(alerts) {
  const container = document.getElementById('alertas-list');
  if (!container) return;
  container.innerHTML = '';
  if (!alerts || alerts.length === 0) {
    container.innerHTML = uniempleoEmptyState('Sin alertas recientes', 'Aquí aparecerán las notificaciones sobre tus postulaciones y mensajes.');
    return;
  }

  alerts.forEach((alert) => {
    const type = String(alert.tipo || '').toLowerCase();
    let colorClass = 'gold';
    if (type === 'success') colorClass = 'green';
    else if (type === 'error') colorClass = 'error';
    else if (type === 'info') colorClass = 'blue';

    const title = type === 'success' ? 'Actualización' : type === 'error' ? 'Aviso' : 'Notificación';
    const item = document.createElement('div');
    item.className = 'alerta-item';
    item.innerHTML = `
      <div class="alerta-dot ${colorClass}"></div>
      <div style="flex:1">
        <div class="alerta-title">${title}</div>
        <div class="alerta-text">${escapeHtml(alert.mensaje)}</div>
        <div class="alerta-time">${escapeHtml(formatAlertTime(alert.created_at))}</div>
      </div>
    `;
    container.appendChild(item);
  });
}

function loadAlerts() {
  fetch('/api/alertas', { credentials: 'same-origin' })
    .then((r) => r.json())
    .then((data) => {
      if (!data.ok) return;
      renderAlerts(data.alerts || []);
      const badge = document.getElementById('nav-badge-alertas');
      if (badge) badge.textContent = data.count ? data.count : '';
    })
    .catch((err) => uniempleoHandleError(err, 'No se pudieron cargar las alertas.'));
}

async function clearAlerts() {
  const ok = await uniempleoConfirm({
    title: 'Limpiar alertas',
    message: '¿Deseas borrar todas tus alertas recientes?',
    confirmText: 'Borrar todo',
    cancelText: 'Cancelar',
    danger: true
  });
  if (!ok) return;
  fetch('/api/alertas/limpiar', { method: 'POST', credentials: 'same-origin' })
    .then((r) => r.json())
    .then((data) => {
      if (data.ok) {
        uniempleoToast('Alertas borradas', 'success');
        loadAlerts();
      } else {
        uniempleoToast('Error al borrar alertas: ' + (data.msg || 'Intenta de nuevo'), 'error');
      }
    })
    .catch((err) => uniempleoHandleError(err, 'No se pudieron borrar las alertas.'));
}

function toggleSidebar(force) {
  const sb = document.getElementById('sidebar');
  const ov = document.getElementById('overlay');
  if (!sb || !ov) return;
  const open = force !== undefined ? force : !sb.classList.contains('open');
  sb.classList.toggle('open', open);
  ov.classList.toggle('show', open);
}

function hideSearchResults() {
  const resultsContainer = document.getElementById('search-results');
  if (resultsContainer) resultsContainer.style.display = 'none';
}

function showSearchResults(vacantes, query) {
  const resultsContainer = document.getElementById('search-results');
  if (!resultsContainer) return;

  if (vacantes.length === 0) {
    resultsContainer.innerHTML = `<div class="search-no-results">No se encontraron resultados para "${escapeHtml(query)}"</div>`;
    resultsContainer.style.display = 'block';
    return;
  }

  resultsContainer.innerHTML = vacantes.map((vacante) => `
    <div class="search-result-item" onclick="selectSearchResult(${vacante.id})">
      <div class="search-result-title">${escapeHtml(vacante.titulo || 'Sin título')}</div>
      <div class="search-result-company">${escapeHtml(getEmpresaNombre(vacante))}</div>
      <div class="search-result-location">${escapeHtml(vacante.ciudad || 'Ubicación no especificada')}</div>
    </div>
  `).join('');
  resultsContainer.style.display = 'block';
}

function updatePostulacionesChart(postulacionesData) {
  const chartContainer = document.getElementById('postulaciones-chart');
  if (!chartContainer) return;

  const maxCount = Math.max(...postulacionesData.map((d) => d.count), 1);
  chartContainer.innerHTML = postulacionesData.map((data, index) => {
    const height = maxCount > 0 ? (data.count / maxCount) * 100 : 0;
    const isActive = index === postulacionesData.length - 1;
    const activeClass = isActive ? ' active' : '';
    const activeStyle = isActive ? ' style="color:var(--gold)"' : '';
    return `
      <div class="bar-col">
        <div class="bar-val">${data.count}</div>
        <div class="bar${activeClass}" style="height:${height}%"></div>
        <div class="bar-lbl"${activeStyle}>${escapeHtml(data.label)}</div>
      </div>
    `;
  }).join('');
}

function abrirEmpresaPanel(empresaId) {
  if (!empresaId) return;
  fetch(`/api/empresas/${encodeURIComponent(empresaId)}/public`, { credentials: 'same-origin' })
    .then((r) => r.json())
    .then((data) => {
      if (!data.ok || !data.empresa) {
        uniempleoToast('No se pudo cargar la información de la empresa', 'error');
        return;
      }
      const emp = data.empresa;
      const empName = emp.razon || emp.contacto || 'Empresa Aliada';
      const initials = (empName.split(/\s+/).filter(Boolean).map((w) => w[0]).slice(0, 2).join('') || empName.slice(0, 2)).toUpperCase() || 'EM';
      const avEl = document.getElementById('emp-public-avatar');
      if (avEl) avEl.textContent = initials;
      document.getElementById('emp-public-nombre').textContent = empName;
      const sectorTxt = emp.sector || 'Sector empresarial';
      const ciudadTxt = emp.ciudad || 'Colombia';
      document.getElementById('emp-public-sector').textContent = `${sectorTxt} · ${ciudadTxt}`;
      document.getElementById('emp-public-ciudad').textContent = ciudadTxt;
      const kpiSec = document.getElementById('emp-public-kpi-sector');
      if (kpiSec) kpiSec.textContent = emp.sector || 'General';
      document.getElementById('emp-public-descripcion').textContent = emp.descripcion || `${empName} es una organización aliada a la red de empleabilidad de Unicolombo en el sector ${sectorTxt}, comprometida con el desarrollo profesional de estudiantes y egresados.`;
      const contactoStr = [emp.contacto, emp.telefono].filter(Boolean).join(' · ') || 'Contacto verificado';
      document.getElementById('emp-public-contacto').textContent = contactoStr;
      document.getElementById('emp-public-vacantes').textContent = String(emp.vacantes_activas ?? 0);
      const sitEl = document.getElementById('emp-public-sitio');
      if (sitEl) {
        if (emp.sitio_web) {
          const safeUrl = /^https?:\/\//i.test(emp.sitio_web) ? emp.sitio_web : 'https://' + emp.sitio_web;
          sitEl.innerHTML = `<a href="${escapeHtml(safeUrl)}" target="_blank" rel="noopener noreferrer" style="color:var(--gold);text-decoration:underline">${escapeHtml(emp.sitio_web)}</a>`;
        } else {
          sitEl.textContent = 'No registrado';
        }
      }

      const btnChat = document.getElementById('emp-public-chat-btn');
      if (btnChat) {
        btnChat.onclick = () => {
          closeEmpresaPanel();
          showPage('mensajes', null);
          if (typeof abrirEmpresaChat === 'function') {
            abrirEmpresaChat(emp.usuario_id, empName, 0, '');
          }
        };
      }

      const modal = document.getElementById('modal-empresa-public');
      if (modal) modal.classList.add('show');
    })
    .catch((err) => uniempleoHandleError(err, 'No se pudo cargar la información de la empresa.'));
}

function closeEmpresaPanel() {
  const modal = document.getElementById('modal-empresa-public');
  if (modal) modal.classList.remove('show');
}

