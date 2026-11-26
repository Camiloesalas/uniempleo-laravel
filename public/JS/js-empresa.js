const titles = {
    dashboard:    ['Dashboard','Resumen de tu actividad empresarial'],
    publicar:     ['Publicar vacante','Crea una nueva oferta de empleo'],
    vacantes:     ['Mis vacantes','Gestiona tus ofertas publicadas'],
    candidatos:   ['Candidatos','Revisa los perfiles postulados'],
    mensajes:     ['Mensajes','Comunicación con candidatos'],
    estadisticas: ['Estadísticas','Rendimiento de tus publicaciones'],
    perfil:       ['Perfil empresa','Información de tu empresa']
  };

// Función para escapar HTML (incluyendo comillas) y prevenir XSS
function escapeHtml(text) {
  if (text === null || text === undefined) return '';
  return String(text)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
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

// Variables globales para el chat
let currentChatUserId = null;
let currentVacanteId = null;
let currentVacanteTitulo = null;
let companyChatPollingInterval = null;

// Función para mostrar/ocultar páginas (movida fuera del bloque)
function showPage(name, el, keepEditState = false) {
  if (window.uniempleoAbortBackground) window.uniempleoAbortBackground();
  if (name !== 'mensajes' && window.companyChatPoller) window.companyChatPoller.stop();
  if (name === 'publicar' && !keepEditState && typeof resetVacanteForm === 'function') {
    resetVacanteForm(true);
  }
  console.log('[showPage] === NAVEGANDO A:', name, '=== Elemento:', el);
  console.log('[showPage] Tipo de name:', typeof name, 'Valor:', JSON.stringify(name));

  // Verificar que los elementos existen
  const targetPage = document.getElementById('page-' + name);
  console.log('[showPage] Página objetivo:', 'page-' + name, 'existe:', !!targetPage);

  if (!targetPage) {
    console.error('[showPage] ERROR: Página no encontrada:', 'page-' + name);
    return;
  }

  // Ocultar todas las páginas
  document.querySelectorAll('.page').forEach(p => {
    console.log('[showPage] Ocultando página:', p.id);
    p.classList.remove('active');
  });

  // Mostrar la página específica
  targetPage.classList.add('active');
  console.log('[showPage] Mostrando página:', targetPage.id);

  // Actualizar navbar
  if (el) {
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    el.classList.add('active');
    console.log('[showPage] Navbar actualizado para:', el.textContent.trim());
  }

  // Actualizar título
  const [t, s] = titles[name] || [name, ''];
  const pageTitle = document.getElementById('page-title');
  const pageSub = document.getElementById('page-sub');

  if (pageTitle) pageTitle.textContent = t;
  if (pageSub) pageSub.textContent = s;

  console.log('[showPage] Título actualizado a:', t, '-', s);

  // Cargar datos específicos de la página
  if (name === 'estadisticas') {
    console.log('[showPage] Cargando datos de estadísticas...');
    loadEstadisticasPage();
  }

  if (window.innerWidth <= 900) toggleSidebar(false);

  // Cargar datos específicos de la página si es necesario
  console.log('[showPage] Verificando condición para name:', name);
  console.log('[showPage] name === "vacantes":', name === 'vacantes');
  console.log('[showPage] name === "candidatos":', name === 'candidatos');
  console.log('[showPage] name === "dashboard":', name === 'dashboard');

  if (name === 'vacantes') {
    console.log('[showPage] Cargando vacantes...');
    if (typeof loadCompanyVacantes === 'function') {
      console.log('[showPage] Función loadCompanyVacantes existe, ejecutando...');
      loadCompanyVacantes();
    } else {
      console.error('[showPage] Función loadCompanyVacantes NO existe!');
    }
  } else if (name === 'candidatos') {
    console.log('[showPage] Cargando candidatos...');
    if (typeof loadCandidatos === 'function') {
      console.log('[showPage] Función loadCandidatos existe, ejecutando...');
      loadCandidatos();
    } else {
      console.error('[showPage] Función loadCandidatos NO existe!');
    }
  } else if (name === 'mensajes') {
    console.log('[showPage] Cargando chats empresa...');
    if (typeof loadCompanyChats === 'function') {
      loadCompanyChats(currentChatUserId === null);
    }
  } else if (name === 'dashboard') {
    console.log('[showPage] Cargando perfil de empresa...');
    if (typeof loadCompanyProfile === 'function') {
      console.log('[showPage] Función loadCompanyProfile existe, ejecutando...');
      loadCompanyProfile();
    } else {
      console.error('[showPage] Función loadCompanyProfile NO existe!');
    }
  }

  console.log('[showPage] === NAVEGACIÓN COMPLETADA ===');
}

// Función para alternar el sidebar
function toggleSidebar(force) {
  const sb = document.getElementById('sidebar'), ov = document.getElementById('overlay');
  const open = force !== undefined ? force : !sb.classList.contains('open');
  sb.classList.toggle('open', open); ov.classList.toggle('show', open);
}
  function addSkill(e) {
    if (e.key !== 'Enter') return;
    const inp = document.getElementById('skill-inp'), val = inp.value.trim();
    if (!val) return;
    const wrap = document.getElementById('skill-wrap');
    const tag = document.createElement('span'); tag.className = 'skill-tag';
    tag.appendChild(document.createTextNode(val + ' '));
    const rm = document.createElement('span'); rm.className = 'rm'; rm.textContent = '×';
    rm.addEventListener('click', () => tag.remove());
    tag.appendChild(rm);
    wrap.insertBefore(tag, inp); inp.value = ''; e.preventDefault();
  }
  function selectChat(initials, name, el) {
    document.querySelectorAll('.msg-item').forEach(m => m.classList.remove('active'));
    el.classList.add('active');
    document.getElementById('chat-av').textContent = initials;
    document.getElementById('chat-name').textContent = name;
  }
  function sendMsg(e) { if (e.key === 'Enter') sendMsgBtn(); }
  function sendMsgBtn() {
    const inp = document.getElementById('chat-inp'), txt = inp.value.trim();
    if (!txt || !currentChatUserId) return;
    
    // Enviar mensaje al servidor
    fetch('../PHP/mensajes.php', {
      method: 'POST',
      credentials: 'same-origin',
      body: new URLSearchParams({
        action: 'enviar',
        receptor_id: currentChatUserId,
        contenido: txt,
        vacante_id: currentVacanteId || ''
      })
    })
    .then(r => r.json())
    .then(data => {
      if (data.ok) {
        inp.value = '';
        reloadChatMessages();
        console.log('[sendMsgBtn] Mensaje enviado correctamente');
      } else {
        console.error('[sendMsgBtn] Error enviando mensaje:', data);
        alert('Error al enviar mensaje: ' + (data.msg || 'Error desconocido'));
      }
    })
  }

// Cargar perfil de la empresa y estadísticas
function loadCompanyProfile(){
  fetch('../PHP/company_info.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) return;
      const p = data.profile || {};
      const nameEl = document.getElementById('sidebar-company-name'); if (nameEl) nameEl.textContent = p.razon || 'Empresa';
      const sectorEl = document.getElementById('sidebar-company-sector'); if (sectorEl) sectorEl.textContent = p.sector || '';
      const words = (p.razon || '').trim().split(/\s+/).filter(Boolean);
      const initials = (words.length >= 2 ? (words[0][0] + words[1][0]) : (p.razon || '').trim().slice(0, 2)).toUpperCase() || 'EM';
      const topAvatar = document.getElementById('topbar-company-avatar'); if (topAvatar) topAvatar.textContent = initials;
      const subEl = document.getElementById('perfil-company-sub');
      if (subEl) subEl.textContent = [p.sector, p.ciudad, 'Registrada'].filter(Boolean).join(' · ');

      const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val || '—'; };
      setText('perfil-company-name', p.razon);
      setText('perfil-razon', p.razon);
      setText('perfil-nit', p.nit);
      setText('perfil-sector', p.sector);
      setText('perfil-ciudad', p.ciudad);
      setText('perfil-tamano', p.tamanio);

      // Contacto
      setText('perfil-contacto-responsable', p.contacto);
      setText('perfil-contacto-cargo', p.cargo);
      setText('perfil-contacto-email', p.email);
      setText('perfil-contacto-telefono', p.telefono);

      setText('stat-vacantes', data.vacantes ?? 0);
      setText('stat-candidatos', data.candidatos ?? 0);
      setText('stat-vistas', data.vistas ?? 0);
      const navMsg = document.getElementById('nav-badge-mensajes');
      if (navMsg && typeof data.mensajes_no_leidos !== 'undefined') {
        const unread = Number(data.mensajes_no_leidos) || 0;
        navMsg.textContent = unread > 0 ? String(unread) : '';
        navMsg.style.display = unread > 0 ? '' : 'none';
      }
    })
    .catch(() => {});
}

document.addEventListener('DOMContentLoaded', () => {
  loadCompanyProfile();
  // Carga inicial mínima (solo dashboard visible; vacantes completas y candidatos se cargan al abrir sus pestañas)
  loadDashboardCompanyVacantes();
  loadDashboardCompanyStats();
  loadDashboardCompanyData();

  // conectar botones del formulario de publicar
  const publishBtn = document.getElementById('vac-publish-btn');
  if (publishBtn) publishBtn.addEventListener('click', (e) => { e.preventDefault(); submitVacante(); });
  const saveDraft = document.getElementById('vac-save-draft');
  if (saveDraft) saveDraft.addEventListener('click', (e) => { e.preventDefault(); saveVacanteDraft(); });

  // Event listeners para edición de perfil
  const btnEditProfile = document.getElementById('btn-edit-profile');
  if (btnEditProfile) btnEditProfile.addEventListener('click', toggleEditMode);

  const btnSaveProfile = document.getElementById('btn-save-profile');
  if (btnSaveProfile) btnSaveProfile.addEventListener('click', saveProfile);

  const btnCancelEdit = document.getElementById('btn-cancel-edit');
  if (btnCancelEdit) btnCancelEdit.addEventListener('click', cancelEdit);
});

// Cargar vacantes de la empresa para mostrar en el dashboard (primeras 3)
function loadDashboardCompanyVacantes(){
  fetch('../PHP/company_vacantes.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) return;
      const rows = (data.vacantes || []).slice(0,3);
      const tbody = document.getElementById('dashboard-vacantes-tbody');
      if (!tbody) return;
      tbody.innerHTML = rows.map(v => {
        const fecha = new Date(v.fecha_publicacion).toLocaleDateString();
        const estado = v.estado || 'activa';
        const modalidad = v.modalidad || '';
        const candidatos = v.postulaciones_count || 0;
        const vistas = v.vista_count || 0;
        const isActiva = estado === 'activa';
        const toggleTitle = isActiva ? 'Pausar vacante' : 'Reactivar vacante';
        const toggleSvg = isActiva
          ? '<svg viewBox="0 0 24 24"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>'
          : '<svg viewBox="0 0 24 24"><polygon points="5 3 19 12 5 21 5 3"/></svg>';
        return `
          <tr>
            <td><div class="vac-title-cell">${escapeHtml(v.titulo)}</div><div class="vac-sub">${fecha}</div></td>
            <td><span class="pill">${escapeHtml(modalidad)}</span></td>
            <td><span class="pill ${estado==='activa'?'active':estado==='cerrada'?'closed':'paused'}">${escapeHtml(estado)}</span></td>
            <td><strong>${candidatos}</strong></td>
            <td style="color:var(--muted)">${vistas}</td>
            <td style="color:var(--muted)">${fecha}</td>
            <td><div style="display:flex;gap:6px"><div class="btn-icon" onclick="toggleVacanteStatus(${v.id})" title="${toggleTitle}">${toggleSvg}</div><div class="btn-icon" onclick="editVacante(${v.id})" title="Editar"><svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4z"/></svg></div><div class="btn-icon" onclick="deleteVacante(${v.id})" title="Eliminar"><svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg></div></div></td>
          </tr>`;
      }).join('');
    })
    .catch(() => {});
}

// Cargar alertas recientes para el dashboard
function loadDashboardCompanyAlerts(){
  fetch('../PHP/get_alertas.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) return;
      const alerts = (data.alerts || []).slice(0,3);
      const container = document.getElementById('dashboard-alertas');
      if (!container) return;
      container.innerHTML = '';
      if (alerts.length === 0) {
        container.innerHTML = '<div style="padding:10px;text-align:center;color:var(--muted);font-size:12px">No tienes alertas nuevas.</div>';
        return;
      }
      alerts.forEach(alert => {
        const type = String(alert.tipo || '').toLowerCase();
        let colorClass = 'gold';
        if (type === 'success') colorClass = 'green';
        else if (type === 'error') colorClass = 'error';
        else if (type === 'info') colorClass = 'blue';
        container.insertAdjacentHTML('beforeend', `
          <div class="alerta-item">
            <div class="alerta-dot ${colorClass}"></div>
            <div>
              <div style="font-size:12px">${escapeHtml(alert.mensaje)}</div>
              <div style="font-size:10px;color:var(--muted);margin-top:2px">${escapeHtml(formatAlertTime(alert.created_at))}</div>
            </div>
          </div>
        `);
      });
    })
    .catch(() => {});
}

// Cargar estadísticas para el dashboard
function loadDashboardCompanyStats(){
  console.log('[loadDashboardCompanyStats] Loading stats...');
  fetch('../PHP/company_stats.php', { credentials: 'same-origin' })
    .then(r => {
      console.log('[loadDashboardCompanyStats] Response status:', r.status);
      return r.json();
    })
    .then(data => {
      console.log('[loadDashboardCompanyStats] Data received:', data);
      if (!data.ok) {
        console.error('[loadDashboardCompanyStats] Not ok:', data);
        return;
      }
      const stats = data.stats || {};
      console.log('[loadDashboardCompanyStats] Stats:', stats, 'User ID:', data.user_id);
      // Actualizar los elementos del DOM
      const vacantesEl = document.getElementById('stat-vacantes');
      if (vacantesEl) {
        vacantesEl.textContent = stats.vacantes || 0;
        console.log('[loadDashboardCompanyStats] Updated stat-vacantes to:', stats.vacantes);
      } else {
        console.error('[loadDashboardCompanyStats] Element stat-vacantes not found');
      }
      const candidatosEl = document.getElementById('stat-candidatos');
      if (candidatosEl) {
        candidatosEl.textContent = stats.candidatos || 0;
        console.log('[loadDashboardCompanyStats] Updated stat-candidatos to:', stats.candidatos);
      } else {
        console.error('[loadDashboardCompanyStats] Element stat-candidatos not found');
      }
      const vistasEl = document.getElementById('stat-vistas');
      if (vistasEl) {
        vistasEl.textContent = stats.vistas || 0;
        console.log('[loadDashboardCompanyStats] Updated stat-vistas to:', stats.vistas);
      } else {
        console.error('[loadDashboardCompanyStats] Element stat-vistas not found');
      }
      const entrevistasEl = document.getElementById('stat-entrevistas');
      if (entrevistasEl) {
        entrevistasEl.textContent = stats.entrevistas || 0;
        console.log('[loadDashboardCompanyStats] Updated stat-entrevistas to:', stats.entrevistas);
      } else {
        console.error('[loadDashboardCompanyStats] Element stat-entrevistas not found');
      }
      // Actualizar badge de vacantes
      const badgeVacantes = document.getElementById('nav-badge-vacantes');
      if (badgeVacantes) {
        const count = stats.vacantes || 0;
        badgeVacantes.textContent = count > 0 ? count : '';
        badgeVacantes.style.display = count > 0 ? 'inline' : 'none';
      }
    })
    .catch(err => {
      console.error('[loadDashboardCompanyStats] Error:', err);
    });
}

// Cargar datos del dashboard (top candidatos y actividad reciente)
function loadDashboardCompanyData(){
  console.log('[loadDashboardCompanyData] Loading dashboard data...');
  fetch('../PHP/company_dashboard_data.php', { credentials: 'same-origin' })
    .then(r => {
      console.log('[loadDashboardCompanyData] Response status:', r.status);
      return r.json();
    })
    .then(data => {
      console.log('[loadDashboardCompanyData] Data received:', data);
      if (!data.ok) {
        console.error('[loadDashboardCompanyData] Not ok:', data);
        return;
      }

      // Actualizar top candidatos
      updateTopCandidatos(data.top_candidatos || []);

      // Actualizar actividad reciente
      updateActividadReciente(data.actividad_reciente || []);
    })
    .catch(err => {
      console.error('[loadDashboardCompanyData] Error:', err);
    });
}

// Función para actualizar el top candidatos
function updateTopCandidatos(candidatos) {
  console.log('[updateTopCandidatos] Updating with data:', candidatos);
  const container = document.getElementById('dashboard-top-candidatos');
  if (!container) {
    console.error('[updateTopCandidatos] Container not found');
    return;
  }

  if (candidatos.length === 0) {
    container.innerHTML = '<div style="padding:10px;text-align:center;color:var(--muted);font-size:12px">No hay candidatos recientes.</div>';
    return;
  }

  // Generar colores aleatorios para los avatares
  const colors = [
    'linear-gradient(135deg,#2563EB,#06B6D4)',
    'linear-gradient(135deg,#7C3AED,#DB2777)',
    'linear-gradient(135deg,#059669,#0EA5E9)',
    'linear-gradient(135deg,#DC2626,#F59E0B)',
    'linear-gradient(135deg,#7C2D12,#EA580C)'
  ];

  const candidatosHtml = candidatos.map((candidato, index) => `
    <div class="cand-item">
      <div class="cand-avatar" style="background:${colors[index % colors.length]}">${escapeHtml(candidato.iniciales)}</div>
      <div style="flex:1">
        <div class="cand-name">${escapeHtml(candidato.nombre)}</div>
        <div class="cand-role">${escapeHtml(candidato.carrera)}</div>
      </div>
      <div class="cand-match">${candidato.match}</div>
    </div>
  `).join('');

  container.innerHTML = candidatosHtml;
  console.log('[updateTopCandidatos] Top candidatos updated successfully');
}

// Función para actualizar la actividad reciente
function updateActividadReciente(actividades) {
  console.log('[updateActividadReciente] Updating with data:', actividades);
  const container = document.getElementById('dashboard-actividad-reciente');
  if (!container) {
    console.error('[updateActividadReciente] Container not found');
    return;
  }

  if (actividades.length === 0) {
    container.innerHTML = '<div style="padding:10px;text-align:center;color:var(--muted);font-size:12px">No hay actividad reciente.</div>';
    return;
  }

  const actividadesHtml = actividades.map(actividad => `
    <div style="display:flex;gap:10px">
      <div class="act-dot" style="background:${actividad.color}"></div>
      <div>
        <div>${actividad.mensaje}</div>
        <div style="font-size:10px;color:var(--muted);margin-top:2px">${formatActivityTime(actividad.fecha)}</div>
      </div>
    </div>
  `).join('');

  container.innerHTML = actividadesHtml;
  console.log('[updateActividadReciente] Actividad reciente updated successfully');
}

// Función helper para formatear tiempo de actividad
function formatActivityTime(dateString) {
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

// Cargar estadísticas para la página de estadísticas
function loadEstadisticasPage(){
  const page = document.getElementById('page-estadisticas');
  if (!page || !page.classList.contains('active')) return;

  console.log('[loadEstadisticasPage] Loading stats for estadisticas page...');

  // Cargar estadísticas básicas
  fetch('../PHP/company_stats.php', { credentials: 'same-origin' })
    .then(r => {
      console.log('[loadEstadisticasPage] Basic stats response status:', r.status);
      return r.json();
    })
    .then(data => {
      console.log('[loadEstadisticasPage] Basic stats data received:', data);
      if (!data.ok) return;
      const stats = data.stats || {};
      console.log('[loadEstadisticasPage] Basic stats:', stats, 'User ID:', data.user_id);

      // Actualizar los elementos del DOM en la página de estadísticas
      const vacantesEl = document.getElementById('estadisticas-vacantes');
      if (vacantesEl) {
        vacantesEl.textContent = stats.vacantes || 0;
        console.log('[loadEstadisticasPage] Updated estadisticas-vacantes to:', stats.vacantes);
      } else {
        console.error('[loadEstadisticasPage] Element estadisticas-vacantes not found');
      }
      const candidatosEl = document.getElementById('estadisticas-candidatos');
      if (candidatosEl) {
        candidatosEl.textContent = stats.candidatos || 0;
        console.log('[loadEstadisticasPage] Updated estadisticas-candidatos to:', stats.candidatos);
      } else {
        console.error('[loadEstadisticasPage] Element estadisticas-candidatos not found');
      }
      const vistasEl = document.getElementById('estadisticas-vistas');
      if (vistasEl) {
        vistasEl.textContent = stats.vistas || 0;
        console.log('[loadEstadisticasPage] Updated estadisticas-vistas to:', stats.vistas);
      } else {
        console.error('[loadEstadisticasPage] Element estadisticas-vistas not found');
      }
      const entrevistasEl = document.getElementById('estadisticas-entrevistas');
      if (entrevistasEl) {
        entrevistasEl.textContent = stats.entrevistas || 0;
        console.log('[loadEstadisticasPage] Updated estadisticas-entrevistas to:', stats.entrevistas);
      } else {
        console.error('[loadEstadisticasPage] Element estadisticas-entrevistas not found');
      }
    })
    .catch(err => {
      console.error('[loadEstadisticasPage] Basic stats error:', err);
    });

  // Cargar estadísticas detalladas (postulaciones por mes y vacantes por vistas)
  fetch('../PHP/company_detailed_stats.php', { credentials: 'same-origin' })
    .then(r => {
      console.log('[loadEstadisticasPage] Detailed stats response status:', r.status);
      return r.json();
    })
    .then(data => {
      console.log('[loadEstadisticasPage] Detailed stats data received:', data);
      if (!data.ok) return;

      // Actualizar postulaciones por mes
      const postulacionesData = data.postulaciones_por_mes || [];
      updatePostulacionesChart(postulacionesData);

      // Actualizar vacantes por vistas
      const vacantesData = data.vacantes_por_vistas || [];
      updateVacantesPorVistas(vacantesData);
    })
    .catch(err => {
      console.error('[loadEstadisticasPage] Detailed stats error:', err);
    });
}

// Función para actualizar el gráfico de postulaciones por mes
function updatePostulacionesChart(postulacionesData) {
  console.log('[updatePostulacionesChart] Updating chart with data:', postulacionesData);
  const chartContainer = document.getElementById('postulaciones-chart');
  if (!chartContainer) {
    console.error('[updatePostulacionesChart] Chart container not found');
    return;
  }

  // Calcular el máximo para las alturas de las barras
  const maxCount = Math.max(...postulacionesData.map(d => d.count), 1);

  // Generar HTML para las barras
  const barsHtml = postulacionesData.map((data, index) => {
    const height = maxCount > 0 ? (data.count / maxCount) * 100 : 0;
    const isActive = index === postulacionesData.length - 1; // Último mes es activo
    const activeClass = isActive ? ' active' : '';
    const activeStyle = isActive ? ' style="color:var(--gold)"' : '';
    return `
      <div class="bar-col">
        <div class="bar-val">${data.count}</div>
        <div class="bar${activeClass}" style="height:${height}%"></div>
        <div class="bar-lbl"${activeStyle}>${data.label}</div>
      </div>
    `;
  }).join('');

  chartContainer.innerHTML = barsHtml;
  console.log('[updatePostulacionesChart] Chart updated successfully');
}

// Función para actualizar las vacantes por vistas
function updateVacantesPorVistas(vacantesData) {
  console.log('[updateVacantesPorVistas] Updating with data:', vacantesData);
  const container = document.getElementById('vacantes-vistas-container');
  if (!container) {
    console.error('[updateVacantesPorVistas] Container not found');
    return;
  }

  if (vacantesData.length === 0) {
    container.innerHTML = '<div style="padding:10px;text-align:center;color:var(--muted);font-size:12px">No hay vacantes con vistas aún.</div>';
    return;
  }

  // Generar HTML para las barras de progreso
  const progressHtml = vacantesData.map(vacante => `
    <div class="progress-wrap">
      <div class="progress-label">
        <span>${escapeHtml(vacante.titulo || 'Sin título')}</span>
        <span>${vacante.vista_count || 0}</span>
      </div>
      <div class="progress-bar">
        <div class="progress-fill" style="width:${vacante.percentage || 0}%"></div>
      </div>
    </div>
  `).join('');

  container.innerHTML = progressHtml;
  console.log('[updateVacantesPorVistas] Vacantes updated successfully');
}

// Helper: collect skills from tag-wrap
function collectSkills() {
  const wrap = document.getElementById('skill-wrap');
  if (!wrap) return '';
  const tags = Array.from(wrap.querySelectorAll('.skill-tag'))
    .map(t => t.childNodes[0].textContent.trim())
    .filter(Boolean);
  return tags.join(',');
}

function getPostulacionStatusClass(status) {
  status = (status || '').toLowerCase();
  if (status === 'enviada') return 'pill paused';
  if (status === 'revision') return 'pill paused';
  if (status === 'aceptada' || status === 'entrevista') return 'pill active';
  if (status === 'rechazada') return 'pill closed';
  return 'pill paused';
}

function getPostulacionStatusLabel(status) {
  const labels = {
    enviada: 'Enviada',
    revision: 'En Revisión',
    aceptada: 'Aceptada',
    entrevista: 'Entrevista',
    rechazada: 'Rechazada'
  };
  return labels[(status || '').toLowerCase()] || (status || 'Desconocido');
}

function changePostulacionStatus(postulacionId, newStatus, selectEl) {
  if (!postulacionId || !newStatus) return;

  selectEl.disabled = true;
  const url = '../PHP/update_postulacion.php';
  fetch(url, {
    method: 'POST',
    credentials: 'same-origin',
    body: new URLSearchParams({ postulacion_id: postulacionId, estado: newStatus })
  })
  .then(r => r.json())
  .then(data => {
    if (!data.ok) {
      console.error('[changePostulacionStatus] Error', data.msg);
      alert('No se pudo actualizar el estado: ' + (data.msg || 'Error desconocido'));
      return;
    }
    const card = selectEl.closest('.cand-item');
    if (card) {
      const pill = card.querySelector('.cand-status-pill');
      if (pill) {
        pill.textContent = getPostulacionStatusLabel(newStatus);
        pill.className = 'cand-status-pill ' + getPostulacionStatusClass(newStatus);
      }
    }
  })
  .catch(err => {
    console.error('[changePostulacionStatus] Fetch error:', err);
    alert('Error de red al actualizar el estado');
  })
  .finally(() => { selectEl.disabled = false; });
}

// Submit vacante from form
function renderSkillTags(skillsList) {
  const skillWrap = document.getElementById('skill-wrap');
  const skillInp = document.getElementById('skill-inp');
  if (!skillWrap || !skillInp) return;
  skillWrap.querySelectorAll('.skill-tag').forEach(tag => tag.remove());
  (skillsList || []).forEach(skill => {
    const clean = String(skill || '').trim();
    if (!clean) return;
    const tag = document.createElement('span');
    tag.className = 'skill-tag';
    tag.appendChild(document.createTextNode(clean + ' '));
    const rm = document.createElement('span');
    rm.className = 'rm';
    rm.textContent = '×';
    rm.addEventListener('click', () => tag.remove());
    tag.appendChild(rm);
    skillWrap.insertBefore(tag, skillInp);
  });
}

function saveVacanteDraft() {
  const draft = {
    titulo: document.getElementById('vac-titulo')?.value || '',
    area: document.getElementById('vac-area')?.value || '',
    descripcion: document.getElementById('vac-descripcion')?.value || '',
    experiencia: document.getElementById('vac-experiencia')?.value || '',
    educacion: document.getElementById('vac-educacion')?.value || '',
    modalidad: document.getElementById('vac-modalidad')?.value || '',
    tipo: document.getElementById('vac-tipo')?.value || '',
    jornada: document.getElementById('vac-jornada')?.value || '',
    salario_min: document.getElementById('vac-salario-min')?.value || '',
    salario_max: document.getElementById('vac-salario-max')?.value || '',
    ciudad: document.getElementById('vac-ciudad')?.value || 'Cartagena',
    habilidades: collectSkills()
  };
  try {
    localStorage.setItem('uniempleo_vacante_draft', JSON.stringify(draft));
    alert('✅ Borrador guardado. Se cargará automáticamente cuando vuelvas a Nueva vacante.');
  } catch {
    alert('No se pudo guardar el borrador en este navegador.');
  }
}

function resetVacanteForm(restoreDraft = false) {
  window.editingVacanteId = null;
  const publishBtn = document.getElementById('vac-publish-btn');
  if (publishBtn) publishBtn.textContent = 'Publicar vacante';
  const formTitle = document.querySelector('#page-publicar .card-header h3');
  if (formTitle) formTitle.textContent = 'Nueva vacante';

  let draft = null;
  if (restoreDraft) {
    try {
      const raw = localStorage.getItem('uniempleo_vacante_draft');
      if (raw) draft = JSON.parse(raw);
    } catch {
      draft = null;
    }
  }

  document.getElementById('vac-titulo').value = draft?.titulo || '';
  document.getElementById('vac-area').value = draft?.area || '';
  document.getElementById('vac-descripcion').value = draft?.descripcion || '';
  document.getElementById('vac-experiencia').value = draft?.experiencia || '';
  document.getElementById('vac-educacion').value = draft?.educacion || '';
  document.getElementById('vac-modalidad').value = draft?.modalidad || '';
  document.getElementById('vac-tipo').value = draft?.tipo || '';
  document.getElementById('vac-jornada').value = draft?.jornada || '';
  document.getElementById('vac-salario-min').value = draft?.salario_min || '';
  document.getElementById('vac-salario-max').value = draft?.salario_max || '';
  document.getElementById('vac-ciudad').value = draft?.ciudad || 'Cartagena';
  const skills = draft?.habilidades ? String(draft.habilidades).split(',').map(s => s.trim()).filter(Boolean) : [];
  renderSkillTags(skills);
}

function submitVacante() {
  const titulo = document.getElementById('vac-titulo').value.trim();
  const descripcion = document.getElementById('vac-descripcion').value.trim();
  const area = document.getElementById('vac-area').value;
  const modalidad = document.getElementById('vac-modalidad').value;
  const tipo = document.getElementById('vac-tipo').value;
  const jornada = document.getElementById('vac-jornada').value;
  const educacion = document.getElementById('vac-educacion').value;
  const salarioMin = document.getElementById('vac-salario-min').value.trim();
  const salarioMax = document.getElementById('vac-salario-max').value.trim();
  const ciudad = document.getElementById('vac-ciudad').value.trim();
  const habilidades = collectSkills();
  const experiencia = document.getElementById('vac-experiencia').value;

  if (!titulo || !descripcion) { alert('El título y la descripción son obligatorios'); return; }

  const salario = salarioMin && salarioMax ? `${salarioMin} - ${salarioMax}` : (salarioMin || salarioMax || '');

  const body = new URLSearchParams();
  body.append('titulo', titulo);
  body.append('descripcion', descripcion);
  body.append('area', area);
  body.append('ciudad', ciudad);
  body.append('tipo', tipo);
  body.append('jornada', jornada);
  body.append('modalidad', modalidad);
  body.append('salario', salario);
  body.append('salario_min', salarioMin);
  body.append('salario_max', salarioMax);
  body.append('educacion', educacion);
  body.append('habilidades', habilidades);
  body.append('experiencia', experiencia);

  // Detectar si estamos editando
  const isEditing = window.editingVacanteId != null;
  const endpoint = isEditing ? '../PHP/update_vacante.php' : '../PHP/create_vacante.php';
  
  if (isEditing) {
    body.append('id', window.editingVacanteId);
  }

  fetch(endpoint, { method: 'POST', body: body, credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (data.ok) {
        alert(isEditing ? '✅ Vacante actualizada' : '✅ Vacante publicada');
        
        if (!isEditing) {
          try { localStorage.removeItem('uniempleo_vacante_draft'); } catch {}
        }
        resetVacanteForm(false);
        
        showPage('vacantes', null);
        loadCompanyVacantes();
        loadDashboardCompanyVacantes();
      } else {
        alert('Error: ' + (data.msg || 'No se pudo ' + (isEditing ? 'actualizar' : 'publicar')));
      }
    })
    .catch(err => { console.error(err); alert('Error de red'); });
}

// Load company vacantes and render into table
function loadCompanyVacantes(){
  console.log('[loadCompanyVacantes] Iniciando carga de vacantes...');
  fetch('../PHP/company_vacantes.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      console.log('[loadCompanyVacantes] Respuesta del servidor:', data);
      if (!data.ok) {
        console.error('[loadCompanyVacantes] Error en respuesta:', data.msg);
        return;
      }
      const rows = data.vacantes || [];
      console.log('[loadCompanyVacantes] Vacantes encontradas:', rows.length);
      const tbody = document.getElementById('vacantes-tbody');
      if (!tbody) {
        console.error('[loadCompanyVacantes] Elemento vacantes-tbody no encontrado');
        return;
      }
      tbody.innerHTML = rows.map(v => {
        const fecha = new Date(v.fecha_publicacion).toLocaleDateString();
        const estado = v.estado || 'activa';
        const modalidad = v.modalidad || '';
        const candidatos = v.postulaciones_count || 0;
        const vistas = v.vista_count || 0;
        const isActiva = estado === 'activa';
        const toggleTitle = isActiva ? 'Pausar vacante' : 'Reactivar vacante';
        const toggleSvg = isActiva
          ? '<svg viewBox="0 0 24 24"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>'
          : '<svg viewBox="0 0 24 24"><polygon points="5 3 19 12 5 21 5 3"/></svg>';
        return `
          <tr>
            <td><div class="vac-title-cell">${escapeHtml(v.titulo)}</div><div class="vac-sub">${fecha}</div></td>
            <td><span class="pill">${escapeHtml(modalidad)}</span></td>
            <td><span class="pill ${estado==='activa'?'active':estado==='cerrada'?'closed':'paused'}">${escapeHtml(estado)}</span></td>
            <td><strong>${candidatos}</strong></td>
            <td style="color:var(--muted)">${v.vista_count ?? 0}</td>
            <td style="color:var(--muted)">${fecha}</td>
            <td><div style="display:flex;gap:6px"><div class="btn-icon" onclick="toggleVacanteStatus(${v.id})" title="${toggleTitle}">${toggleSvg}</div><div class="btn-icon" onclick="editVacante(${v.id})" title="Editar"><svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/></svg></div><div class="btn-icon" onclick="deleteVacante(${v.id})" title="Eliminar"><svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/></svg></div></div></td>
          </tr>`;
      }).join('');
      console.log('[loadCompanyVacantes] Vacantes renderizadas correctamente');
    })
    .catch(err => {
      console.error('[loadCompanyVacantes] Error de red:', err);
    });
}

function loadCompanyChats(autoSelect = true){
  fetch('../PHP/contactos.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) {
        console.error('[loadCompanyChats] Error al cargar chats:', data.msg);
        return;
      }
      const list = data.contactos || [];
      const container = document.querySelector('#page-mensajes .msg-list');
      if (!container) {
        console.warn('[loadCompanyChats] Contenedor de chats no encontrado');
        return;
      }
      container.innerHTML = '';
      if (list.length === 0) {
        container.innerHTML = '<div style="padding:20px;text-align:center;color:var(--muted);font-size:12px">No hay candidatos en el chat todavía.</div>';
        return;
      }
      list.forEach(c => {
        const nombre = ((c.nombres || '') + (c.apellidos ? ' ' + c.apellidos : '')).trim() || 'Candidato';
        const initials = nombre.split(' ').map(p => p[0] || '').join('').substring(0,2).toUpperCase() || 'US';
        const div = document.createElement('div');
        div.className = 'msg-item';
        div.dataset.userId = c.id;
        div.dataset.vacanteId = c.vacante_id || '';
        if (String(c.id) === String(currentChatUserId) && (!currentVacanteId || String(c.vacante_id || '') === String(currentVacanteId))) div.classList.add('active');
        div.onclick = () => openCandidateChat(c.id, nombre, c.vacante_id, c.vacante_titulo, div);
        div.innerHTML = `<div class="msg-avatar" style="background:linear-gradient(135deg,#2563EB,#06B6D4)">${escapeHtml(initials)}</div><div style="flex:1;min-width:0"><div class="msg-name">${escapeHtml(nombre)}</div><div class="msg-text">Vacante: ${escapeHtml(c.vacante_titulo || 'No especificada')}</div></div>`;
        container.appendChild(div);
      });
      if (autoSelect && !currentChatUserId && list.length > 0) {
        const firstItem = container.querySelector('.msg-item');
        if (firstItem) firstItem.click();
      }
    })
    .catch(err => console.error('[loadCompanyChats] Error de red:', err));
}

// Cargar candidatos que se han postulado a las vacantes de la empresa
// Variables globales para búsqueda de candidatos
let candidatosOriginales = [];

// Función para buscar candidatos
function searchCandidatos(query) {
  console.log('[searchCandidatos] Buscando candidatos con query:', query);
  const container = document.getElementById('candidatos-list');
  if (!container) {
    console.warn('[searchCandidatos] Container not found');
    return;
  }

  if (!query.trim()) {
    // Si no hay query, mostrar todos los candidatos en formato normal
    renderCandidatos(candidatosOriginales, false);
    return;
  }

  // Filtrar candidatos
  const filteredVacantes = candidatosOriginales.map(vacante => {
    const filteredCandidatos = vacante.candidatos.filter(candidato => {
      const searchText = `${candidato.nombre || ''} ${candidato.email || ''} ${vacante.titulo || ''} ${vacante.descripcion || ''}`.toLowerCase();
      return searchText.includes(query.toLowerCase());
    });

    if (filteredCandidatos.length > 0) {
      return {
        ...vacante,
        candidatos: filteredCandidatos
      };
    }
    return null;
  }).filter(vacante => vacante !== null);

  console.log('[searchCandidatos] Candidatos filtrados:', filteredVacantes.length);
  renderCandidatos(filteredVacantes, true); // true indica que es resultado de búsqueda
}

// Función para renderizar candidatos (extraída de loadCandidatos)
function renderCandidatos(vacantes, isSearchResult = false) {
  const container = document.getElementById('candidatos-list');
  if (!container) {
    console.warn('[renderCandidatos] Container not found');
    return;
  }

  container.innerHTML = '';
  if (vacantes.length === 0) {
    container.innerHTML = `<div style="text-align:center;color:var(--muted);padding:40px;font-size:14px">
      <div>No se encontraron candidatos que coincidan con la búsqueda.</div>
      <button onclick="document.getElementById('empresa-search-input').value=''; searchCandidatos('')" style="margin-top:20px;padding:8px 16px;background:var(--gold);color:var(--dark);border:none;border-radius:8px;cursor:pointer;font-size:12px;font-weight:600">Mostrar todos</button>
    </div>`;
    return;
  }

  // Si es resultado de búsqueda, mostrar en formato de tarjetas individuales
  if (isSearchResult) {
    renderCandidatosSearchResults(vacantes);
    return;
  }

  // Formato normal agrupado por vacantes
  vacantes.forEach((vacante, idx) => {
    const descText = (vacante.descripcion || '').trim() || 'Sin descripción registrada para esta vacante.';
    const isLongDesc = descText.length > 210 || descText.split('\n').length > 3;

    // Crear contenedor para la vacante
    const vacanteDiv = document.createElement('div');
    vacanteDiv.className = 'vacante-section';
    vacanteDiv.innerHTML = `
      <div class="vacante-header">
        <div class="vacante-header-left">
          <span class="vacante-header-tag">Vacante publicada</span>
          <h4>${escapeHtml(vacante.titulo)}</h4>
        </div>
        <span class="vacante-count">${vacante.candidatos.length} candidato${vacante.candidatos.length !== 1 ? 's' : ''}</span>
      </div>
      <div class="vacante-desc-box">
        <div class="vacante-desc-label">Descripción de la vacante</div>
        <p class="vacante-description${isLongDesc ? ' is-clamped' : ''}">${escapeHtml(descText)}</p>
        ${isLongDesc ? '<button type="button" class="vacante-desc-toggle">Ver descripción completa ▾</button>' : ''}
      </div>
      <div class="candidatos-por-vacante"></div>
    `;

    const toggleBtn = vacanteDiv.querySelector('.vacante-desc-toggle');
    const descEl = vacanteDiv.querySelector('.vacante-description');
    if (toggleBtn && descEl) {
      toggleBtn.addEventListener('click', () => {
        const clamped = descEl.classList.toggle('is-clamped');
        toggleBtn.textContent = clamped ? 'Ver descripción completa ▾' : 'Ocultar descripción ▴';
      });
    }

    const candidatosWrap = vacanteDiv.querySelector('.candidatos-por-vacante');

    // Agregar candidatos de esta vacante
    vacante.candidatos.forEach((candidato, cIdx) => {
      const iniciales = (candidato.nombre || candidato.email.split('@')[0]).split(' ').map(p => p[0]).join('').toUpperCase().slice(0,2);
      const colors = ['linear-gradient(135deg,#2563EB,#06B6D4)', 'linear-gradient(135deg,#7C3AED,#DB2777)', 'linear-gradient(135deg,#059669,#0EA5E9)', 'linear-gradient(135deg,#D97706,#EF4444)', 'linear-gradient(135deg,#6D28D9,#2563EB)'];
      const color = colors[(idx + cIdx) % colors.length];

      const fecha = new Date(candidato.fecha_postulacion).toLocaleDateString('es-ES', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
      });

      const statusValue = candidato.estado || 'enviada';
      const candidatoDiv = document.createElement('div');
      candidatoDiv.className = 'cand-item cand-item-pro';
      candidatoDiv.style.cursor = 'pointer';
      candidatoDiv.onclick = () => viewCandidateProfile(candidato.user_id, vacante.id);
      candidatoDiv.innerHTML = `
        <div class="cand-avatar" style="background:${color}">${escapeHtml(iniciales)}</div>
        <div style="flex:1;min-width:0">
          <div class="cand-name">${escapeHtml(candidato.nombre || candidato.email.split('@')[0])}</div>
          <div class="cand-role">${escapeHtml(candidato.email)} · Postulado el ${fecha}</div>
          ${candidato.mensaje_postulacion ? `<div class="cand-message">"${escapeHtml(candidato.mensaje_postulacion)}"</div>` : ''}
          <div class="cand-status-row">
            <span class="cand-status-pill ${getPostulacionStatusClass(statusValue)}">${getPostulacionStatusLabel(statusValue)}</span>
            <select class="cand-status-select" onclick="event.stopPropagation()" onchange="changePostulacionStatus(${candidato.postulacion_id}, this.value, this)">
              <option value="enviada" ${statusValue === 'enviada' ? 'selected' : ''}>Enviada</option>
              <option value="revision" ${statusValue === 'revision' ? 'selected' : ''}>En Revisión</option>
              <option value="aceptada" ${statusValue === 'aceptada' ? 'selected' : ''}>Aceptada</option>
              <option value="entrevista" ${statusValue === 'entrevista' ? 'selected' : ''}>Entrevista</option>
              <option value="rechazada" ${statusValue === 'rechazada' ? 'selected' : ''}>Rechazada</option>
            </select>
          </div>
        </div>
        <div class="cand-item-actions">
          <button class="btn-ver btn-ver-perfil" type="button">Ver perfil</button>
          <button class="btn-ver btn-mensajear" type="button">Mensajear</button>
        </div>
      `;
      const btnPerfil = candidatoDiv.querySelector('.btn-ver-perfil');
      if (btnPerfil) {
        btnPerfil.addEventListener('click', (e) => {
          e.stopPropagation();
          viewCandidateProfile(candidato.user_id, vacante.id);
        });
      }
      const btnMsg = candidatoDiv.querySelector('.btn-mensajear');
      if (btnMsg) {
        const displayName = candidato.nombre || (candidato.email ? candidato.email.split('@')[0] : 'Candidato');
        btnMsg.addEventListener('click', (e) => {
          e.stopPropagation();
          openCandidateChat(candidato.user_id, displayName, vacante.id, vacante.titulo || '');
        });
      }
      candidatosWrap.appendChild(candidatoDiv);
    });

    container.appendChild(vacanteDiv);
  });
}

// Función para renderizar resultados de búsqueda como tarjetas individuales
function renderCandidatosSearchResults(vacantes) {
  const container = document.getElementById('candidatos-list');

  // Crear un array plano de todos los candidatos con información de su vacante
  const candidatosConVacante = [];
  vacantes.forEach(vacante => {
    vacante.candidatos.forEach(candidato => {
      candidatosConVacante.push({
        ...candidato,
        vacante: vacante
      });
    });
  });

  // Mostrar cada candidato como una tarjeta individual
  candidatosConVacante.forEach((item, idx) => {
    const candidato = item;
    const vacante = item.vacante;

    const iniciales = (candidato.nombre || candidato.email.split('@')[0]).split(' ').map(p => p[0]).join('').toUpperCase().slice(0,2);
    const colors = ['linear-gradient(135deg,#2563EB,#06B6D4)', 'linear-gradient(135deg,#7C3AED,#DB2777)', 'linear-gradient(135deg,#059669,#0EA5E9)', 'linear-gradient(135deg,#D97706,#EF4444)', 'linear-gradient(135deg,#6D28D9,#2563EB)'];
    const color = colors[idx % colors.length];

    const fecha = new Date(candidato.fecha_postulacion).toLocaleDateString('es-ES', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric'
    });

    const statusValue = candidato.estado || 'enviada';

    const candidatoCard = document.createElement('div');
    candidatoCard.className = 'vacante-card';
    candidatoCard.style.cursor = 'pointer';
    candidatoCard.onclick = () => viewCandidateProfile(candidato.user_id, vacante.id);
    candidatoCard.innerHTML = `
      <div class="vacante-header">
        <div class="vacante-title-section">
          <div class="cand-avatar-large" style="background:${color}">${escapeHtml(iniciales)}</div>
          <div style="flex:1">
            <h4 class="vacante-title">${escapeHtml(candidato.nombre || candidato.email.split('@')[0])}</h4>
            <p class="vacante-company">${escapeHtml(candidato.email)}</p>
            <p class="vacante-location">Postulado a: ${escapeHtml(vacante.titulo)}</p>
          </div>
        </div>
        <div class="vacante-meta">
          <span class="cand-status-pill ${getPostulacionStatusClass(statusValue)}">${getPostulacionStatusLabel(statusValue)}</span>
          <span class="vacante-date">${fecha}</span>
        </div>
      </div>
      <div class="vacante-description">
        ${candidato.mensaje_postulacion ? `<strong>Mensaje:</strong> "${escapeHtml(candidato.mensaje_postulacion)}"` : 'Sin mensaje de postulación'}
      </div>
      <div class="vacante-footer">
        <div class="vacante-tags">
          <span class="tag">${escapeHtml(vacante.titulo)}</span>
        </div>
        <div class="vacante-actions">
          <button class="btn-ver btn-ver-perfil" type="button">Ver perfil completo</button>
          <button class="btn-ver btn-contactar" type="button">Contactar</button>
        </div>
      </div>
    `;

    const btnPerfilCard = candidatoCard.querySelector('.btn-ver-perfil');
    if (btnPerfilCard) {
      btnPerfilCard.addEventListener('click', (e) => {
        e.stopPropagation();
        viewCandidateProfile(candidato.user_id, vacante.id);
      });
    }
    const btnContactarCard = candidatoCard.querySelector('.btn-contactar');
    if (btnContactarCard) {
      const displayName = candidato.nombre || (candidato.email ? candidato.email.split('@')[0] : 'Candidato');
      btnContactarCard.addEventListener('click', (e) => {
        e.stopPropagation();
        openCandidateChat(candidato.user_id, displayName, vacante.id, vacante.titulo || '');
      });
    }

    container.appendChild(candidatoCard);
  });
}

function loadCandidatos(){
  console.log('[loadCandidatos] Iniciando carga de candidatos...');
  fetch('../PHP/get_candidatos.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      console.log('[loadCandidatos] Respuesta del servidor:', data);
      if (!data.ok) {
        console.warn('[loadCandidatos] Error:', data.msg);
        return;
      }
      const vacantes = data.vacantes || [];
      console.log('[loadCandidatos] Vacantes con candidatos encontradas:', vacantes.length);

      // Guardar datos originales para búsqueda
      candidatosOriginales = vacantes;

      renderCandidatos(vacantes, false);
    })
    .catch(err => {
      console.error('[loadCandidatos] Fetch error:', err);
    });
}

// Abrir chat con un candidato específico
function openCandidateChat(userId, userName, vacanteId, vacanteTitulo, el){
  console.log('[openCandidateChat] Iniciando chat con:', {userId, userName, vacanteId, vacanteTitulo});
  currentChatUserId = userId;
  currentVacanteId = vacanteId;
  currentVacanteTitulo = vacanteTitulo;

  // Primero navegar a la página de mensajes
  showPage('mensajes', null);

  requestAnimationFrame(() => {
    const pageMensajes = document.getElementById('page-mensajes');
    if (!pageMensajes) {
      console.error('[openCandidateChat] No se encontró page-mensajes');
      return;
    }

    const chatAv = document.getElementById('chat-av');
    const chatName = document.getElementById('chat-name');
    const chatMessages = document.getElementById('chat-messages');
    const chatVacante = document.getElementById('chat-vacante-info');

    console.log('[openCandidateChat] Elementos encontrados:', {
      chatAv: !!chatAv,
      chatName: !!chatName,
      chatMessages: !!chatMessages,
      chatVacante: !!chatVacante
    });

    if (!chatMessages) {
      console.error('[openCandidateChat] Elemento chat-messages no encontrado');
      return;
    }

    document.querySelectorAll('#page-mensajes .msg-list .msg-item').forEach(item => item.classList.remove('active'));
    if (el) {
      el.classList.add('active');
    } else {
      let selected = null;
      if (typeof vacanteId !== 'undefined' && vacanteId) {
        selected = document.querySelector(`#page-mensajes .msg-list .msg-item[data-user-id="${userId}"][data-vacante-id="${vacanteId}"]`);
      }
      if (!selected) {
        selected = document.querySelector(`#page-mensajes .msg-list .msg-item[data-user-id="${userId}"]`);
      }
      if (selected) selected.classList.add('active');
    }

    // Cambiar el chat para mostrar el candidato seleccionado (si los elementos existen)
    if (chatAv) chatAv.textContent = userName.split(' ').map(p => p[0]).join('').toUpperCase().slice(0,2);
    if (chatName) chatName.textContent = userName;

    // Mostrar información de la vacante en el chat
    if (chatVacante) {
      chatVacante.innerHTML = `<div style="padding:10px;background:var(--light);border-radius:8px;margin-bottom:10px;font-size:12px;color:var(--muted)">
        <strong>Vacante:</strong> ${escapeHtml(vacanteTitulo || 'General')}
      </div>`;
    }

    // Cargar mensajes existentes con este candidato (polling inteligente solo en pestaña Mensajes)
    if (window.companyChatPoller) window.companyChatPoller.stop();
    if (typeof window.uniempleoCreateSmartPoller === 'function') {
      window.companyChatPoller = window.uniempleoCreateSmartPoller(reloadChatMessages, {
        minMs: 5000,
        maxMs: 25000,
        isActive: () => {
          const page = document.getElementById('page-mensajes');
          return Boolean(currentChatUserId && page && page.classList.contains('active'));
        }
      });
      window.companyChatPoller.start();
    }
    fetch('../PHP/mensajes.php?action=cargar&receptor_id=' + userId, {
      credentials: 'same-origin'
    })
    .then(r => r.json())
    .then(data => {
      console.log('[openCandidateChat] Respuesta de carga de mensajes:', data);
      if (data.ok) {
        chatMessages.innerHTML = '';
        const msgs = data.mensajes || [];
        console.log('[openCandidateChat] Mensajes encontrados:', msgs.length);
        if (msgs.length === 0) {
          chatMessages.innerHTML = '<div style="padding:20px;text-align:center;color:var(--muted);font-size:12px">Inicia una conversación con ' + escapeHtml(userName) + '</div>';
          return;
        }
        msgs.forEach(m => {
          const div = document.createElement('div');
          const isMine = m.emisor_id == data.yo;
          const time = m.fecha ? new Date(m.fecha).toLocaleTimeString('es-ES', {hour:'2-digit',minute:'2-digit'}) : '';
          div.innerHTML = `<div class="bubble ${isMine ? 'me' : 'them'}">${escapeHtml(m.contenido)}</div><div class="bubble-time ${isMine ? 'me' : 'them'}">${time}</div>`;
          chatMessages.appendChild(div);
        });
        chatMessages.scrollTop = chatMessages.scrollHeight;
      } else {
        console.error('[openCandidateChat] Error en respuesta:', data);
        chatMessages.innerHTML = '<div style="padding:20px;text-align:center;color:var(--error);font-size:12px">Error cargando mensajes</div>';
      }
    })
    .catch(err => {
      console.error('[openCandidateChat] Error de red:', err);
      chatMessages.innerHTML = '<div style="padding:20px;text-align:center;color:var(--error);font-size:12px">Error de conexión</div>';
    });
  });
}

// Ver perfil detallado de un candidato (registra vista)
function viewCandidateProfile(userId, vacanteId) {
  // Obtener datos del candidato y la vacante en paralelo
  Promise.all([
    fetch('../PHP/get_candidato_profile.php?id=' + userId + '&vacante_id=' + vacanteId, { credentials: 'same-origin' }),
    fetch('../PHP/get_vacante.php?id=' + vacanteId, { credentials: 'same-origin' })
  ])
  .then(([profileRes, vacanteRes]) => Promise.all([profileRes.json(), vacanteRes.json()]))
  .then(([profileData, vacanteData]) => {
    if (!profileData.ok || !vacanteData.ok) {
      alert('Error cargando datos: ' + (profileData.msg || vacanteData.msg || 'Desconocido'));
      return;
    }

    const profile = profileData.profile;
    const vacante = vacanteData.vacante;

    // Llenar información básica
    const displayName = profile.nombre_completo || (profile.email ? profile.email.split('@')[0] : 'Candidato');
    const iniciales = displayName.split(' ').filter(Boolean).map(p => p[0]).join('').toUpperCase().slice(0,2) || 'US';
    document.getElementById('candidato-avatar').textContent = iniciales;
    document.getElementById('candidato-nombre').textContent = displayName;
    document.getElementById('candidato-email').textContent = profile.email || '—';
    document.getElementById('candidato-tipo').textContent = profile.tipo === 'estudiante' ? 'Estudiante' : 'Egresado';

    const vacBadge = document.getElementById('candidato-vacante-badge');
    if (vacBadge) {
      if (vacante && vacante.titulo) {
        vacBadge.textContent = 'Vacante: ' + vacante.titulo;
        vacBadge.style.display = 'inline-flex';
      } else {
        vacBadge.style.display = 'none';
      }
    }

    // Calcular afinidad
    const afinidad = calcularAfinidad(profile, vacante);
    document.getElementById('afinidad-fill').style.width = afinidad.porcentaje + '%';
    document.getElementById('afinidad-text').textContent = afinidad.porcentaje + '%';
    document.getElementById('afinidad-desc').textContent = afinidad.descripcion;
    const factoresEl = document.getElementById('afinidad-factores');
    if (factoresEl) {
      factoresEl.innerHTML = (afinidad.factores || [])
        .map(f => `<span class="cand-factor-pill">${escapeHtml(f)}</span>`)
        .join('');
    }

    // Llenar información personal
    const infoPersonal = document.getElementById('candidato-info-personal');
    infoPersonal.innerHTML = `
      <div class="cand-info-card">
        <div class="detalle-label">Cédula</div>
        <div class="detalle-value">${escapeHtml(profile.cedula || '—')}</div>
      </div>
      <div class="cand-info-card">
        <div class="detalle-label">Teléfono</div>
        <div class="detalle-value">${escapeHtml(profile.telefono || '—')}</div>
      </div>
      <div class="cand-info-card">
        <div class="detalle-label">Ciudad</div>
        <div class="detalle-value">${escapeHtml(profile.ciudad || '—')}</div>
      </div>
    `;

    // Llenar información académica
    const infoAcademica = document.getElementById('candidato-info-academica');
    if (profile.tipo === 'estudiante') {
      infoAcademica.innerHTML = `
        <div class="cand-info-card">
          <div class="detalle-label">Código Estudiantil</div>
          <div class="detalle-value">${escapeHtml(profile.codigo || '—')}</div>
        </div>
        <div class="cand-info-card">
          <div class="detalle-label">Programa</div>
          <div class="detalle-value">${escapeHtml(profile.programa || '—')}</div>
        </div>
        <div class="cand-info-card">
          <div class="detalle-label">Semestre</div>
          <div class="detalle-value">${escapeHtml(profile.semestre || '—')}</div>
        </div>
        <div class="cand-info-card">
          <div class="detalle-label">Promedio</div>
          <div class="detalle-value">${escapeHtml(profile.promedio || '—')}</div>
        </div>
        <div class="cand-info-card">
          <div class="detalle-label">Apto para Prácticas</div>
          <div class="detalle-value">${profile.apto_practicas ? 'Sí' : 'No'}</div>
        </div>
      `;
    } else {
      infoAcademica.innerHTML = `
        <div class="cand-info-card">
          <div class="detalle-label">Código</div>
          <div class="detalle-value">${escapeHtml(profile.codigo || '—')}</div>
        </div>
        <div class="cand-info-card">
          <div class="detalle-label">Programa</div>
          <div class="detalle-value">${escapeHtml(profile.programa || '—')}</div>
        </div>
        <div class="cand-info-card">
          <div class="detalle-label">Título Obtenido</div>
          <div class="detalle-value">${escapeHtml(profile.titulo || '—')}</div>
        </div>
      `;
    }

    // Mostrar experiencia si existe
    const experienciaSection = document.getElementById('experiencia-section');
    const experienciaContent = document.getElementById('candidato-experiencia');
    if (profile.experiencia && profile.experiencia.trim()) {
      experienciaContent.textContent = profile.experiencia;
      experienciaSection.style.display = 'block';
    } else {
      experienciaSection.style.display = 'none';
    }

    // Botones de acción en el pie del modal (CV + Mensajear)
    const footerActions = document.getElementById('candidato-footer-actions');
    if (footerActions) {
      const cvHtml = profile.cv_path
        ? `<a href="/api/cv/${encodeURIComponent(profile.id)}" target="_blank" rel="noopener noreferrer" class="btn-cv-pro">📄 Descargar CV (PDF)</a>`
        : `<span class="btn-cv-disabled">Sin CV adjunto</span>`;
      footerActions.innerHTML = `${cvHtml}<button type="button" class="btn-msg-pro" id="candidato-msg-btn">💬 Enviar mensaje</button>`;
      const msgBtn = document.getElementById('candidato-msg-btn');
      if (msgBtn) {
        msgBtn.addEventListener('click', () => {
          closeCandidateModal();
          openCandidateChat(profile.id, displayName, vacante ? vacante.id : vacanteId, vacante ? (vacante.titulo || '') : '');
        });
      }
    }

    // Mostrar modal
    document.getElementById('modal-candidato').style.display = 'flex';
  })
  .catch(err => {
    console.error('Error cargando perfil:', err);
    alert('Error de conexión: ' + err.message);
  });
}

function calcularAfinidad(profile, vacante) {
  let puntuacion = 0;
  let totalPosible = 0;
  let factores = [];

  // 1. Coincidencia de programa/carrera (30 puntos)
  totalPosible += 30;
  if (profile.programa && vacante.titulo) {
    const programaLower = profile.programa.toLowerCase();
    const tituloLower = vacante.titulo.toLowerCase();
    if (tituloLower.includes(programaLower) || programaLower.includes(tituloLower.split(' ')[0])) {
      puntuacion += 30;
      factores.push('Programa coincide perfectamente');
    } else if (programaLower.includes('sistemas') && tituloLower.includes('sistemas')) {
      puntuacion += 25;
      factores.push('Área de sistemas relacionada');
    } else if (programaLower.includes('ingenier') && tituloLower.includes('ingenier')) {
      puntuacion += 20;
      factores.push('Campo de ingeniería relacionado');
    } else {
      factores.push('Programa no coincide exactamente');
    }
  }

  // 2. Experiencia requerida vs experiencia del candidato (25 puntos)
  totalPosible += 25;
  if (vacante.experiencia && profile.experiencia) {
    const expRequerida = vacante.experiencia.toLowerCase();
    const expCandidato = profile.experiencia.toLowerCase();

    if (expRequerida.includes('junior') && (expCandidato.includes('poca') || expCandidato.includes('ninguna') || profile.tipo === 'estudiante')) {
      puntuacion += 25;
      factores.push('Experiencia adecuada para el nivel requerido');
    } else if (expRequerida.includes('senior') && expCandidato.includes('extensa')) {
      puntuacion += 25;
      factores.push('Experiencia senior coincide');
    } else if (expRequerida.includes('mid') && (expCandidato.includes('media') || expCandidato.includes('2-5'))) {
      puntuacion += 20;
      factores.push('Experiencia media adecuada');
    } else {
      puntuacion += 10;
      factores.push('Experiencia podría no coincidir');
    }
  } else {
    puntuacion += 15;
    factores.push('Experiencia no especificada claramente');
  }

  // 3. Habilidades (25 puntos)
  totalPosible += 25;
  if (vacante.habilidades && profile.experiencia) {
    const habRequeridas = vacante.habilidades.toLowerCase().split(',').map(h => h.trim());
    const expCandidato = profile.experiencia.toLowerCase();
    let habilidadesCoincidentes = 0;

    habRequeridas.forEach(hab => {
      if (expCandidato.includes(hab)) {
        habilidadesCoincidentes++;
      }
    });

    const porcentajeHabilidades = habRequeridas.length > 0 ? (habilidadesCoincidentes / habRequeridas.length) * 25 : 0;
    puntuacion += porcentajeHabilidades;

    if (habilidadesCoincidentes > 0) {
      factores.push(`${habilidadesCoincidentes} de ${habRequeridas.length} habilidades coinciden`);
    } else {
      factores.push('No se encontraron habilidades coincidentes');
    }
  }

  // 4. Ubicación (10 puntos)
  totalPosible += 10;
  if (profile.ciudad && vacante.ciudad) {
    if (profile.ciudad.toLowerCase() === vacante.ciudad.toLowerCase()) {
      puntuacion += 10;
      factores.push('Ubicación coincide perfectamente');
    } else if (profile.ciudad.toLowerCase().includes('carta') && vacante.ciudad.toLowerCase().includes('carta')) {
      puntuacion += 8;
      factores.push('Misma región geográfica');
    } else {
      factores.push('Ubicación diferente');
    }
  }

  // 5. Modalidad de trabajo (10 puntos)
  totalPosible += 10;
  if (vacante.modalidad) {
    // Los estudiantes generalmente prefieren presencial o híbrido
    if (profile.tipo === 'estudiante' && (vacante.modalidad === 'Presencial' || vacante.modalidad === 'Híbrido')) {
      puntuacion += 10;
      factores.push('Modalidad adecuada para estudiantes');
    } else if (profile.tipo === 'egresado') {
      puntuacion += 8;
      factores.push('Modalidad flexible para egresados');
    } else {
      puntuacion += 5;
      factores.push('Modalidad podría no ser ideal');
    }
  }

  const porcentaje = totalPosible > 0 ? Math.round((puntuacion / totalPosible) * 100) : 0;

  let descripcion = '';
  if (porcentaje >= 80) {
    descripcion = '¡Excelente coincidencia! Candidato altamente compatible.';
  } else if (porcentaje >= 60) {
    descripcion = 'Buena coincidencia. Candidato prometedor.';
  } else if (porcentaje >= 40) {
    descripcion = 'Coincidencia moderada. Vale la pena considerar.';
  } else {
    descripcion = 'Baja coincidencia. Puede no ser el candidato ideal.';
  }

  if (factores.length > 0) {
    descripcion += ' Factores: ' + factores.slice(0, 2).join(', ');
  }

  return {
    porcentaje: porcentaje,
    descripcion: descripcion,
    factores: factores
  };
}

function closeCandidateModal() {
  const modal = document.getElementById('modal-candidato');
  if (modal) modal.style.display = 'none';
}

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    const modal = document.getElementById('modal-candidato');
    if (modal && modal.style.display === 'flex') closeCandidateModal();
  }
});
let lastCompanyChatSig = '';
function reloadChatMessages(){
  if (!currentChatUserId) {
    return Promise.resolve(false);
  }

  const chatMessages = document.getElementById('chat-messages');
  if (!chatMessages) {
    return Promise.resolve(false);
  }

  let url = '../PHP/mensajes.php?action=cargar&receptor_id=' + currentChatUserId;
  if (currentVacanteId) url += '&vacante_id=' + currentVacanteId;
  return fetch(url, {
    credentials: 'same-origin',
    background: true
  })
  .then(r => r.json())
  .then(data => {
    if (data.ok) {
      if (typeof data.mensajes_no_leidos !== 'undefined') {
        const navMsg = document.getElementById('nav-badge-mensajes');
        if (navMsg) {
          const unread = Number(data.mensajes_no_leidos) || 0;
          navMsg.textContent = unread > 0 ? String(unread) : '';
          navMsg.style.display = unread > 0 ? '' : 'none';
        }
      }
      const msgs = data.mensajes || [];
      const sig = currentChatUserId + ':' + msgs.length + ':' + (msgs.length ? (msgs[msgs.length - 1].id || msgs[msgs.length - 1].fecha) : '');
      const changed = sig !== lastCompanyChatSig;
      lastCompanyChatSig = sig;
      chatMessages.innerHTML = '';
      if (msgs.length === 0) {
        chatMessages.innerHTML = '<div style="padding:20px;text-align:center;color:var(--muted);font-size:12px">Inicia una conversación con ' + escapeHtml(document.getElementById('chat-name')?.textContent || 'este usuario') + '</div>';
        return changed;
      }
      msgs.forEach(m => {
        const div = document.createElement('div');
        const isMine = m.emisor_id == data.yo;
        const time = m.fecha ? new Date(m.fecha).toLocaleTimeString('es-ES', {hour:'2-digit',minute:'2-digit'}) : '';
        div.innerHTML = `<div class="bubble ${isMine ? 'me' : 'them'}">${escapeHtml(m.contenido)}</div><div class="bubble-time ${isMine ? 'me' : 'them'}">${time}</div>`;
        chatMessages.appendChild(div);
      });
      chatMessages.scrollTop = chatMessages.scrollHeight;
      return changed;
    } else {
      chatMessages.innerHTML = '<div style="padding:20px;text-align:center;color:var(--error);font-size:12px">Error recargando mensajes</div>';
      return false;
    }
  })
  .catch(err => {
    if (err && err.name === 'AbortError') return false;
    console.error('[reloadChatMessages] Error de red:', err);
    return false;
  });
}

function editVacante(id){
  fetch('../PHP/get_vacante.php?id=' + id, { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok || !data.vacante) {
        alert('No se pudo cargar la vacante');
        return;
      }
      const v = data.vacante;
      
      // Guardar el ID para saber que estamos editando
      window.editingVacanteId = v.id;
      
      // Llenar el formulario
      document.getElementById('vac-titulo').value = v.titulo || '';
      document.getElementById('vac-area').value = v.area || '';
      document.getElementById('vac-descripcion').value = v.descripcion || '';
      document.getElementById('vac-experiencia').value = v.experiencia || '';
      document.getElementById('vac-modalidad').value = v.modalidad || '';
      document.getElementById('vac-tipo').value = v.tipo || '';
      document.getElementById('vac-jornada').value = v.jornada || '';
      document.getElementById('vac-educacion').value = v.educacion || '';
      
      // Llenar salario
      if (v.salario) {
        const salarios = v.salario.split(' - ');
        document.getElementById('vac-salario-min').value = salarios[0] || '';
        document.getElementById('vac-salario-max').value = salarios[1] || '';
      } else {
        document.getElementById('vac-salario-min').value = v.salario_min || '';
        document.getElementById('vac-salario-max').value = v.salario_max || '';
      }
      
      document.getElementById('vac-ciudad').value = v.ciudad || '';
      
      // Llenar habilidades
      if (v.habilidades) {
        const skillWrap = document.getElementById('skill-wrap');
        skillWrap.querySelectorAll('.skill-tag').forEach(tag => tag.remove());
        const skills = v.habilidades.split(',').map(s => s.trim());
        skills.forEach(skill => {
          if (skill) {
            const tag = document.createElement('span');
            tag.className = 'skill-tag';
            tag.appendChild(document.createTextNode(skill + ' '));
            const rm = document.createElement('span');
            rm.className = 'rm';
            rm.textContent = '×';
            rm.addEventListener('click', () => tag.remove());
            tag.appendChild(rm);
            skillWrap.insertBefore(tag, document.getElementById('skill-inp'));
          }
        });
      }
      
      // Cambiar el título del botón
      const publishBtn = document.getElementById('vac-publish-btn');
      if (publishBtn) publishBtn.textContent = 'Guardar cambios';
      
      // Cambiar el título del formulario
      document.querySelector('#page-publicar .card-header h3').textContent = 'Editar vacante';
      
      // Ir a la página de edición conservando el estado de edición
      showPage('publicar', null, true);
    })
    .catch(err => {
      console.error('Error:', err);
      alert('Error al cargar la vacante');
    });
}

function toggleVacanteStatus(id){
  fetch('../PHP/toggle_vacante.php', {
    method: 'POST',
    credentials: 'same-origin',
    body: new URLSearchParams({ id: id })
  })
  .then(r => r.json())
  .then(d => {
    if (d.ok) {
      loadCompanyVacantes();
      loadDashboardCompanyVacantes();
      loadDashboardCompanyStats();
    } else {
      alert('Error: ' + (d.msg || 'No se pudo cambiar el estado'));
    }
  })
  .catch(() => alert('Error de red'));
}

function deleteVacante(id){
  if (!confirm('¿Eliminar esta vacante? Esta acción no se puede deshacer.')) return;
  fetch('../PHP/delete_vacante.php', {
    method:'POST',
    credentials:'same-origin',
    body: new URLSearchParams({id:id})
  })
  .then(r=>r.json())
  .then(d=>{
    if(d.ok) {
      alert('✅ Vacante eliminada correctamente');
      loadCompanyVacantes();
      loadDashboardCompanyVacantes();
    } else {
      alert('Error: ' + (d.msg||'No se pudo eliminar'));
    }
  })
  .catch(()=>alert('Error de red'));
}

// Funciones de edición de perfil para empresa
let isEditing = false;
let originalData = {};

function toggleEditMode() {
  isEditing = !isEditing;
  const btnEdit = document.getElementById('btn-edit-profile');
  const editButtons = document.getElementById('edit-buttons');
  const infoRows = document.querySelectorAll('.info-row');

  if (isEditing) {
    // Guardar datos originales
    originalData = {};
    infoRows.forEach(row => {
      const key = row.querySelector('.info-key').textContent;
      const valEl = row.querySelector('.info-val');
      originalData[key] = valEl.textContent === '—' ? '' : valEl.textContent;
    });

    // Cambiar a modo edición
    infoRows.forEach(row => {
      const key = row.querySelector('.info-key').textContent;
      const valEl = row.querySelector('.info-val');
      if (key === 'Correo') return; // No editable

      const currentValue = valEl.textContent === '—' ? '' : valEl.textContent;
      const input = document.createElement('input');
      input.type = 'text';
      input.value = currentValue;
      input.placeholder = key;
      input.className = 'edit-input';
      input.style.width = '100%';
      input.style.padding = '4px';
      input.style.border = '1px solid var(--border)';
      input.style.borderRadius = '4px';
      valEl.innerHTML = '';
      valEl.appendChild(input);
    });

    btnEdit.textContent = 'Cancelar edición';
    editButtons.style.display = 'block';
  } else {
    cancelEdit();
  }
}

function saveProfile() {
  const formData = new FormData();
  const infoRows = document.querySelectorAll('.info-row');

  infoRows.forEach(row => {
    const key = row.querySelector('.info-key').textContent;
    const valEl = row.querySelector('.info-val');
    const input = valEl.querySelector('.edit-input');

    if (!input) return;

    let value = input.value.trim();
    let fieldName = '';

    switch (key) {
      case 'Razón social': fieldName = 'razon'; break;
      case 'NIT': fieldName = 'nit'; break;
      case 'Sector': fieldName = 'sector'; break;
      case 'Ciudad': fieldName = 'ciudad'; break;
      case 'Tamaño': fieldName = 'tamanio'; break;
      case 'Responsable': fieldName = 'contacto'; break;
      case 'Cargo': fieldName = 'cargo'; break;
      case 'Teléfono': fieldName = 'telefono'; break;
    }

    if (fieldName) {
      formData.append(fieldName, value);
    }
  });

  fetch('../PHP/update_company_profile.php', {
    method: 'POST',
    body: formData,
    credentials: 'same-origin'
  })
  .then(r => r.json())
  .then(data => {
    if (data.ok) {
      alert('Perfil actualizado exitosamente');
      loadCompanyProfile(); // Recargar perfil
      toggleEditMode(); // Salir de modo edición
    } else {
      alert('Error: ' + (data.msg || 'No se pudo actualizar'));
    }
  })
  .catch(() => alert('Error de red'));
}

function cancelEdit() {
  isEditing = false;
  const btnEdit = document.getElementById('btn-edit-profile');
  const editButtons = document.getElementById('edit-buttons');
  const infoRows = document.querySelectorAll('.info-row');

  // Restaurar valores originales
  infoRows.forEach(row => {
    const key = row.querySelector('.info-key').textContent;
    const valEl = row.querySelector('.info-val');
    valEl.textContent = originalData[key] || '—';
  });

  btnEdit.textContent = '✏️ Editar perfil';
  editButtons.style.display = 'none';
}

// Event listeners para búsqueda de candidatos
document.addEventListener('DOMContentLoaded', () => {
  const searchInput = document.getElementById('empresa-search-input');
  if (searchInput) {
    searchInput.addEventListener('input', function(e) {
      const query = e.target.value.trim();
      const pageCand = document.getElementById('page-candidatos');
      if (query && pageCand && !pageCand.classList.contains('active')) {
        showPage('candidatos', null);
      }
      if (query && candidatosOriginales.length === 0) {
        fetch('../PHP/get_candidatos.php', { credentials: 'same-origin' })
          .then(r => r.json())
          .then(data => {
            if (data.ok) {
              candidatosOriginales = data.vacantes || [];
              searchCandidatos(query);
            }
          })
          .catch(() => {});
        return;
      }
      searchCandidatos(query);
    });
  }
});
