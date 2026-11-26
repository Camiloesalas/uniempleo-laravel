const pageTitles = {
    dashboard: ['Dashboard', 'Bienvenido de nuevo'],
    vacantes: ['Vacantes', 'Encuentra tu próxima oportunidad'],
    postulaciones: ['Mis postulaciones', 'Sigue el estado de tus aplicaciones'],
    alertas: ['Alertas', 'Mantente al tanto de las novedades'],
    empresas: ['Empresas aliadas', 'Conoce las empresas que te esperan'],
    estadisticas: ['Estadísticas', 'Tu actividad en Uniempleo'],
    perfil: ['Mi perfil', 'Gestiona tu información personal'],
  };

// Función para cargar la página de estadísticas detalladas
function loadEstadisticasPage() {

  // Cargar estadísticas básicas y detalladas en paralelo
  Promise.all([
    fetch('../PHP/egresado_info.php', { credentials: 'same-origin' }).then(r => r.json()),
    fetch('../PHP/egresado_detailed_stats.php', { credentials: 'same-origin' }).then(r => r.json())
  ])
  .then(([infoData, detailedData]) => {

    // Actualizar estadísticas básicas
    if (infoData.ok) {
      const elPostulaciones = document.getElementById('stat-est-postulaciones');
      if (elPostulaciones) elPostulaciones.textContent = infoData.postulaciones || 0;

      const elEntrevistas = document.getElementById('stat-est-entrevistas');
      if (elEntrevistas) elEntrevistas.textContent = infoData.entrevistas || 0;

      const elVistas = document.getElementById('stat-est-vistas');
      if (elVistas) elVistas.textContent = infoData.vistas || 0;

      // Calcular porcentaje de perfil completo
      const profile = infoData.profile || {};
      const requiredFields = ['nombres', 'apellidos', 'cedula', 'codigo', 'telefono', 'programa', 'titulo', 'experiencia', 'ciudad'];
      const completedFields = requiredFields.filter(field => profile[field] && String(profile[field]).trim() !== '').length;
      const profilePercent = Math.round((completedFields / requiredFields.length) * 100);

      const elPerfil = document.getElementById('stat-est-perfil');
      if (elPerfil) elPerfil.textContent = profilePercent + '%';
    }

    // Actualizar estadísticas detalladas
    if (detailedData.ok) {
      // Actualizar postulaciones por mes
      const postulacionesData = detailedData.postulaciones_por_mes || [];
      updatePostulacionesChart(postulacionesData);
    }
  })
  .catch(err => {
    console.error('[loadEstadisticasPage] Error loading stats:', err);
  });
}

// Función para actualizar el gráfico de postulaciones por mes
function updatePostulacionesChart(postulacionesData) {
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
}

  function showPage(name, navEl) {
    if (window.uniempleoAbortBackground) window.uniempleoAbortBackground();
    // Ocultar todas las páginas
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById('page-' + name).classList.add('active');

    // Detener polling del chat si la página que contiene el chat no está activa
    const chatPage = document.getElementById('chat-messages') ? document.getElementById('chat-messages').closest('.page') : null;
    if (window.egresadoChatPoller && (!chatPage || !chatPage.classList.contains('active'))) {
      window.egresadoChatPoller.stop();
    }

    // Actualizar navegación
    if (navEl) {
      document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
      navEl.classList.add('active');
    }

    // Actualizar barra superior
    const [title, sub] = pageTitles[name] || [name, ''];
    document.getElementById('page-title').textContent = title;
    document.getElementById('page-subtitle').textContent = sub;

    // Cerrar barra lateral en móvil
    if (window.innerWidth <= 900) toggleSidebar(false);
    if (name === 'dashboard' && typeof loadDashboardStats === 'function') loadDashboardStats();
    if (name === 'vacantes' && typeof loadPublicVacantes === 'function') loadPublicVacantes();
    if (name === 'postulaciones' && typeof loadMyPostulacionesEgresado === 'function') loadMyPostulacionesEgresado();
    if (name === 'empresas') {
      if (typeof loadEmpresas === 'function') loadEmpresas();
      if (typeof loadEmpresasAliadas === 'function') loadEmpresasAliadas();
    }
    if (name === 'mensajes' && typeof loadEmpresas === 'function') loadEmpresas();
    if (name === 'alertas' && typeof loadAlerts === 'function') loadAlerts();
    if (name === 'estadisticas') loadEstadisticasPage();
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
    const list = document.getElementById('alertas-list');
    if (!list) return;
    list.innerHTML = '';
    if (!alerts || alerts.length === 0) {
      list.innerHTML = '<div class="alerta-item alerta-empty"><div class="alerta-empty-text">No tienes alertas nuevas.</div></div>';
      return;
    }
    alerts.forEach(alert => {
      const type = String(alert.tipo || '').toLowerCase();
      let colorClass = 'gold';
      let typeLabel = 'Info';
      if (type === 'success') { colorClass = 'green'; typeLabel = 'Éxito'; }
      else if (type === 'error') { colorClass = 'error'; typeLabel = 'Error'; }
      else if (type === 'info') { colorClass = 'blue'; typeLabel = 'Info'; }
      list.insertAdjacentHTML('beforeend', `
        <div class="alerta-item ${colorClass}">
          <div class="alerta-head">
            <div class="alerta-icon ${colorClass}">${type === 'success' ? '✅' : type === 'error' ? '⚠️' : 'ℹ️'}</div>
            <div class="alerta-content">
              <div class="alerta-text">${escapeHtml(alert.mensaje)}</div>
              <div class="alerta-footer">
                <span class="alerta-type">${typeLabel}</span>
                <span class="alerta-time">${escapeHtml(formatAlertTime(alert.created_at))}</span>
              </div>
            </div>
          </div>
        </div>
      `);
    });
  }

  function loadAlerts() {
    fetch('../PHP/get_alertas.php', { credentials: 'same-origin' })
      .then(r => r.json())
      .then(data => {
        if (!data.ok) return;
        renderAlerts(data.alerts || []);
        const badge = document.getElementById('nav-badge-alertas');
        if (badge) badge.textContent = data.count ? data.count : '';
      })
      .catch(() => {});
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
    fetch('../PHP/clear_alertas.php', { method: 'POST', credentials: 'same-origin' })
      .then(r => r.json())
      .then(data => {
        if (data.ok) {
          uniempleoToast('Alertas borradas', 'success');
          loadAlerts();
        } else {
          uniempleoToast('Error al borrar alertas: ' + (data.msg || 'Intenta de nuevo'), 'error');
        }
      })
      .catch(() => uniempleoToast('Error de red al borrar alertas', 'error'));
  }

  function toggleSidebar(force) {
    const sb = document.getElementById('sidebar');
    const ov = document.getElementById('overlay');
    const isOpen = sb.classList.contains('open');
    const open = force !== undefined ? force : !isOpen;
    sb.classList.toggle('open', open);
    ov.classList.toggle('show', open);
  }

  function escapeHtml(text) {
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

  function searchVacantes(query) {
    if (!query || query.trim().length < 2) {
      hideSearchResults();
      return;
    }

    fetch('../PHP/public_vacantes.php', { credentials: 'same-origin' })
      .then(r => r.json())
      .then(data => {
        if (!data.ok || !Array.isArray(data.vacantes)) {
          hideSearchResults();
          return;
        }

        const filteredVacantes = data.vacantes.filter(vacante => {
          const searchText = `${vacante.titulo || ''} ${vacante.empresa_razon || ''} ${vacante.empresa_contacto || ''} ${vacante.usuario_email || ''} ${vacante.ciudad || ''} ${vacante.descripcion || ''}`.toLowerCase();
          return searchText.includes(query.toLowerCase());
        }).slice(0, 5);

        showSearchResults(filteredVacantes, query);
      })
      .catch(err => {
        console.error('[searchVacantes] Error:', err);
        hideSearchResults();
      });
  }

  function showSearchResults(vacantes, query) {
    const resultsContainer = document.getElementById('search-results');
    if (!resultsContainer) return;

    if (vacantes.length === 0) {
      resultsContainer.innerHTML = `<div class="search-no-results">No se encontraron resultados para "${escapeHtml(query)}"</div>`;
      resultsContainer.style.display = 'block';
      return;
    }

    const resultsHtml = vacantes.map(vacante => `
      <div class="search-result-item" onclick="selectSearchResult(${vacante.id})">
        <div class="search-result-title">${escapeHtml(vacante.titulo || 'Sin título')}</div>
        <div class="search-result-company">${escapeHtml(getEmpresaNombre(vacante))}</div>
        <div class="search-result-location">${escapeHtml(vacante.ciudad || 'Ubicación no especificada')}</div>
      </div>
    `).join('');

    resultsContainer.innerHTML = resultsHtml;
    resultsContainer.style.display = 'block';
  }

  function hideSearchResults() {
    const resultsContainer = document.getElementById('search-results');
    if (resultsContainer) resultsContainer.style.display = 'none';
  }

  function selectSearchResult(vacanteId) {
    hideSearchResults();
    const searchInput = document.getElementById('search-input');
    if (searchInput) searchInput.value = '';

    // Obtener datos completos de la vacante y abrir modal
    fetch(`../PHP/get_vacante.php?id=${vacanteId}`, { credentials: 'same-origin' })
      .then(r => r.json())
      .then(data => {
        if (data.ok && data.vacante) {
          const empresa = getEmpresaNombre(data.vacante) + ' · ' + (data.vacante.tipo || 'Oportunidad');
          abrirModal(data.vacante.titulo, empresa, data.vacante.id);
        } else {
          console.error('Error al obtener datos de la vacante:', data.msg);
        }
      })
      .catch(err => {
        console.error('Error al cargar vacante:', err);
      });
  }

  function normalizePostulacionStatus(status) {
    const key = String(status || '').trim().toLowerCase();
    if (key === 'en revision') return 'revision';
    if (key === 'revision') return 'revision';
    if (key === 'aceptada') return 'aceptada';
    if (key === 'entrevista') return 'entrevista';
    if (key === 'rechazada') return 'rechazada';
    return 'enviada';
  }

// Cargar datos del egresado
function loadEgresadoProfile(){
  fetch('../PHP/egresado_info.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) return;
      const p = data.profile || {};
      const fullName = ((p.nombres || '') + ' ' + (p.apellidos || '')).trim();
      const initials = (((p.nombres || '').trim()[0] || '') + ((p.apellidos || '').trim()[0] || (p.nombres || '').trim()[1] || '')).toUpperCase() || 'EG';

      const sidName = document.getElementById('sidebar-name');
      const sidRole = document.getElementById('sidebar-role');
      const sidAvatar = document.getElementById('sidebar-avatar');
      const topAvatar = document.getElementById('topbar-avatar');
      if (sidName) sidName.textContent = fullName || 'Usuario';
      if (sidRole) sidRole.textContent = (p.programa ? ('Egresado · ' + p.programa) : 'Egresado');
      if (sidAvatar) sidAvatar.textContent = initials;
      if (topAvatar) topAvatar.textContent = initials;

      const pageSub = document.getElementById('page-subtitle'); if (pageSub) pageSub.textContent = 'Bienvenido de nuevo, ' + (p.nombres || 'Usuario');

      // Perfil
      const perfilNombre = document.getElementById('perfil-nombre'); if (perfilNombre) perfilNombre.textContent = fullName || 'Usuario';
      const perfilSub = document.getElementById('perfil-sub'); if (perfilSub) perfilSub.textContent = (p.programa ? (p.programa + ' · Egresado') : 'Egresado');
      const perfilAvatar = document.getElementById('perfil-avatar'); if (perfilAvatar) perfilAvatar.textContent = initials;

      const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = (val !== null && val !== undefined && val !== '') ? val : '—'; };
      setText('perfil-cedula', p.cedula);
      setText('perfil-codigo', p.codigo);
      setText('perfil-email', p.correo || p.email);
      setText('perfil-telefono', p.telefono);
      setText('perfil-ciudad', p.ciudad);
      setText('perfil-programa', p.programa);
      setText('perfil-titulo', p.titulo);
      setText('perfil-experiencia', p.experiencia);
      setText('perfil-anio-graduacion', p.anio_grado);
      const elPerfilCv = document.getElementById('perfil-cv');
      if (elPerfilCv) {
        if (p.cv_path && p.usuario_id) {
          elPerfilCv.innerHTML = `✓ Cargada · <a href="/api/cv/${encodeURIComponent(p.usuario_id)}" target="_blank" rel="noopener noreferrer" style="color:var(--gold);font-weight:700;text-decoration:underline">Ver PDF</a>`;
        } else {
          elPerfilCv.textContent = p.cv_path ? '✓ Cargada' : 'No cargada';
        }
      }

      // Completitud dinámica del perfil en Inicio
      const reqFields = ['nombres', 'apellidos', 'cedula', 'codigo', 'telefono', 'programa', 'titulo', 'experiencia', 'ciudad', 'cv_path'];
      const doneFields = reqFields.filter(f => p[f] && String(p[f]).trim() !== '').length;
      const pct = Math.round((doneFields / reqFields.length) * 100);
      const pctEl = document.getElementById('dash-perfil-pct'); if (pctEl) pctEl.textContent = pct + '%';
      const fillEl = document.getElementById('dash-perfil-fill'); if (fillEl) fillEl.style.width = pct + '%';
      const hintEl = document.getElementById('dash-perfil-hint');
      if (hintEl) hintEl.textContent = pct >= 100 ? '¡Tu perfil está 100% completo!' : 'Completa tu perfil para aparecer en más búsquedas de empresas.';

      // Estadísticas
      const sp = document.getElementById('stat-postulaciones-active'); if (sp) sp.textContent = data.postulaciones ?? 0;
      // Actualizar badge de postulaciones en la navegación
      const navPost = document.getElementById('nav-badge-postulaciones'); if (navPost) navPost.textContent = data.postulaciones ?? 0;
      const sv = document.getElementById('stat-vistas'); if (sv) sv.textContent = data.vistas ?? 0;
      const navMsg = document.getElementById('nav-badge-mensajes');
      if (navMsg && typeof data.mensajes_no_leidos !== 'undefined') {
        const unread = Number(data.mensajes_no_leidos) || 0;
        navMsg.textContent = unread > 0 ? String(unread) : '';
        navMsg.style.display = unread > 0 ? '' : 'none';
      }

    })
    .catch(() => {});
}

// Cargar vacantes cortas para el card del dashboard
function loadDashboardVacantes(){
  fetch('../PHP/public_vacantes.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) return;
      const list = (data.vacantes || []).slice(0,3);
      const container = document.getElementById('dashboard-vacantes');
      if (!container) return;
      container.innerHTML = '';
      list.forEach(v => {
        const item = document.createElement('div'); item.className = 'vacante-item';
        const logo = document.createElement('div'); logo.className = 'vac-logo'; logo.textContent = (getEmpresaNombre(v).charAt(0).toUpperCase() || '🏢');
        const info = document.createElement('div'); info.className = 'vac-info';
        const title = document.createElement('div'); title.className = 'vac-title'; title.textContent = v.titulo || '';
        const comp = document.createElement('div'); comp.className = 'vac-company'; comp.textContent = getEmpresaNombre(v) + (v.ciudad? (' · '+v.ciudad): '');
        const tags = document.createElement('div'); tags.className = 'vac-tags';
        if (v.tipo) { const s = document.createElement('span'); s.className = 'tag green'; s.textContent = v.tipo; tags.appendChild(s); }
        if (v.habilidades) { const s = document.createElement('span'); s.className = 'tag gold'; s.textContent = v.habilidades; tags.appendChild(s); }
        info.appendChild(title); info.appendChild(comp); info.appendChild(tags);

          const right = document.createElement('div'); right.className = 'opp-right';
          if (v.salario) { const sal = document.createElement('div'); sal.className = 'vac-salary'; sal.textContent = v.salario; right.appendChild(sal); }
          const btn = document.createElement('button'); btn.className = 'btn-postular'; btn.textContent = 'Postular';
            btn.addEventListener('click', (e) => { e.stopPropagation(); if (typeof abrirModal === 'function') abrirModal(v.titulo, getEmpresaNombre(v) + ' · ' + (v.tipo||''), v.id); });
          right.appendChild(btn);

          const btnVisit = document.createElement('button'); btnVisit.className = 'btn-secondary btn-visitar'; btnVisit.textContent = 'Visitar empresa';
          btnVisit.addEventListener('click', (e) => { e.stopPropagation(); if (v.empresa_id) abrirEmpresaPanel(v.empresa_id); });
          right.appendChild(btnVisit);

        item.appendChild(logo); item.appendChild(info); item.appendChild(right);
        container.appendChild(item);
      });
    })
    .catch(() => {});
}

// Cargar alertas recientes para el dashboard
function loadDashboardAlerts(){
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
              <div class="alerta-text">${escapeHtml(alert.mensaje)}</div>
              <div class="alerta-time">${escapeHtml(formatAlertTime(alert.created_at))}</div>
            </div>
          </div>
        `);
      });
    })
    .catch(() => {});
}

// Cargar estadísticas del dashboard (vacantes nuevas, empresas aliadas)
function loadDashboardStats(){
  // polling iniciado
  // obtener vacantes y conteo de empresas en paralelo
  Promise.all([
    fetch('../PHP/public_vacantes.php', { credentials: 'same-origin' }).then(r=>r.json()).catch(()=>({ok:false, vacantes:[]})),
    fetch('../PHP/stats.php', { credentials: 'same-origin' }).then(r=>r.json()).catch(()=>({ok:false})),
    fetch('../PHP/get_postulaciones.php', { credentials: 'same-origin' }).then(r=>r.json()).catch(()=>({ok:false, postulaciones:[]}))
  ]).then(([vacData, statsData, postData]) => {
    // datos del dashboard obtenidos
    // vacantes nuevas (últimos 7 días)
    const vacantes = (vacData && vacData.ok && Array.isArray(vacData.vacantes)) ? vacData.vacantes : [];
    const now = Date.now();
    const sevenDays = 7 * 24 * 60 * 60 * 1000;
    const recent = vacantes.filter(v => {
      if (!v.fecha_publicacion) return false;
      const t = Date.parse(v.fecha_publicacion);
      if (isNaN(t)) return false;
      return (now - t) <= sevenDays;
    }).length;
    const elVacNew = document.getElementById('stat-vacantes-new'); if (elVacNew) elVacNew.textContent = vacantes.length;
    const elVacRecientes = document.getElementById('stat-vacantes-nuevas'); if (elVacRecientes) elVacRecientes.textContent = recent;

    // contar prácticas disponibles
    const practicas = vacantes.filter(v => v.tipo && (v.tipo.toLowerCase().includes('práctica') || v.tipo.toLowerCase().includes('pasantía'))).length;
    const elPracticas = document.getElementById('stat-practicas'); if (elPracticas) elPracticas.textContent = practicas;

    // postulaciones activas del usuario
      // postulaciones activas: preferir resultado de get_postulaciones, si falla usar egresado_info.php como respaldo
      if (postData && postData.ok && Array.isArray(postData.postulaciones)){
        const pc = postData.postulaciones.length;
        const elPostAct = document.getElementById('stat-postulaciones-active'); if (elPostAct) elPostAct.textContent = pc;
        const navPost = document.getElementById('nav-badge-postulaciones'); if (navPost) navPost.textContent = pc;
      } else {
        console.warn('[dashboard-stats] get_postulaciones failed, using egresado_info fallback', postData && postData.msg);
        fetch('../PHP/egresado_info.php', { credentials: 'same-origin' }).then(r=>r.json()).then(d=>{
          if (d && d.ok){ const pc = d.postulaciones ?? (d.postulaciones === 0 ? 0 : null); if (pc !== null){ const elPostAct = document.getElementById('stat-postulaciones-active'); if (elPostAct) elPostAct.textContent = pc; const navPost = document.getElementById('nav-badge-postulaciones'); if (navPost) navPost.textContent = pc; }}
        }).catch(e => console.warn('[dashboard-stats] egresado_info fallback failed', e));
      }

    // nuevo cargado de vistas desde stats.php
    const vistas = (statsData && statsData.ok && typeof statsData.vistas !== 'undefined') ? statsData.vistas : null;
    const elVistas = document.getElementById('stat-vistas'); if (elVistas) elVistas.textContent = (vistas !== null ? vistas : '—');

    // actualizar badge de oportunidades con total vacantes
    const navOpp = document.getElementById('nav-badge-oportunidades'); if (navOpp) navOpp.textContent = vacantes.length;
    const navAlert = document.getElementById('nav-badge-alertas'); if (navAlert) navAlert.textContent = (statsData && statsData.ok && statsData.counts && typeof statsData.counts.alertas !== 'undefined' ? statsData.counts.alertas : '');
  }).catch((err)=>{ console.error('[dashboard-stats] error', err); });
}

// Cargar empresas con las que el egresado se ha postulado
let currentChatEmpresaId = null;
let currentChatVacanteId = null;
function loadEmpresas(){
  fetch('../PHP/get_empresas.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) return;
      const list = data.empresas || [];
      const container = document.getElementById('msg-list');
      if (!container) return;
      
      container.innerHTML = '';
      if (list.length === 0) {
        container.innerHTML = '<div style="padding:20px;text-align:center;color:var(--muted);font-size:12px">No tienes postulaciones aún.</div>';
        return;
      }
      
      list.forEach((e, idx) => {
        const iniciales = (e.empresa_nombre || '?').split(' ').map(p => p[0]).join('').toUpperCase().slice(0,2);
        const colors = ['linear-gradient(135deg,#2563EB,#06B6D4)', 'linear-gradient(135deg,#7C3AED,#DB2777)', 'linear-gradient(135deg,#059669,#0EA5E9)', 'linear-gradient(135deg,#D97706,#EF4444)', 'linear-gradient(135deg,#6D28D9,#2563EB)'];
        const color = colors[idx % colors.length];
        
        const div = document.createElement('div');
        div.className = 'msg-item';
        if (idx === 0) div.classList.add('active');
        div.dataset.userId = e.empresa_user_id;
        div.dataset.vacanteId = e.vacante_id || '';
        div.dataset.vacanteTitulo = e.vacante_titulo || '';
        div.onclick = () => abrirEmpresaChat(e.empresa_user_id, e.empresa_nombre, e.vacante_id, e.vacante_titulo, div);
        
        div.innerHTML = `
          <div class="msg-avatar" style="background:${color}">${escapeHtml(iniciales)}</div>
          <div style="flex:1;min-width:0">
            <div class="msg-name">${escapeHtml(e.empresa_nombre)}</div>
            <div class="msg-prev">${escapeHtml(e.vacante_titulo || 'Vacante sin título')} · ${e.total_postulaciones} postulación${e.total_postulaciones !== 1 ? 'es' : ''}</div>
          </div>
          <div style="display:flex;flex-direction:column;align-items:flex-end;gap:5px">
            <div class="msg-time">Reciente</div>
            <div class="msg-dot"></div>
          </div>
        `;
        container.appendChild(div);
      });
      
      // Cargar el primer chat por defecto
      if (list.length > 0) {
        abrirEmpresaChat(list[0].empresa_user_id, list[0].empresa_nombre, list[0].vacante_id, list[0].vacante_titulo);
      }
    })
    .catch(err => console.error('[egresado loadEmpresas error]', err));
}

function loadEmpresasAliadas() {
  fetch('../PHP/get_empresas_aliadas.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) return;
      const list = data.empresas || [];
      const container = document.getElementById('empresas-aliadas-grid');
      if (!container) return;

      if (list.length === 0) {
        container.innerHTML = '<div style="padding:20px;text-align:center;color:var(--muted);font-size:13px">No se encontraron empresas aliadas con vacantes activas.</div>';
        return;
      }

      container.innerHTML = '';
      list.forEach((e, idx) => {
        const iniciales = (e.empresa_nombre || '?').split(' ').map(p => p[0]).join('').toUpperCase().slice(0,2);
        const div = document.createElement('div');
        div.className = 'empresa-card';
        div.innerHTML = `
          <div class="empresa-icon">${escapeHtml(iniciales)}</div>
          <div class="empresa-name">${escapeHtml(e.empresa_nombre)}</div>
          <div class="empresa-sector">${escapeHtml(e.empresa_sector || 'Sector sin definir')}</div>
          <div class="empresa-vacantes">${e.vacantes_activas} vacante${e.vacantes_activas === 1 ? '' : 's'} activas</div>
        `;
        container.appendChild(div);
      });
    })
    .catch(err => {
      console.error('[egresado loadEmpresasAliadas error]', err);
      const container = document.getElementById('empresas-aliadas-grid');
      if (container) container.innerHTML = '<div style="padding:20px;text-align:center;color:var(--muted);font-size:13px">Error cargando empresas aliadas.</div>';
    });
}

// Abrir chat con una empresa específica
function abrirEmpresaChat(empresaUserId, empresaNombre, vacanteId, vacanteTitulo, el){
  currentChatEmpresaId = empresaUserId;
  currentChatVacanteId = vacanteId || null;
  
  // Actualizar el panel derecho
  const chatAv = document.getElementById('chat-av');
  const chatName = document.getElementById('chat-name');
  const chatMessages = document.getElementById('chat-messages');
  const msgItems = document.querySelectorAll('#msg-list .msg-item');
  
  if (chatAv) chatAv.textContent = empresaNombre.split(' ').map(p => p[0]).join('').toUpperCase().slice(0,2);
  if (chatName) chatName.textContent = empresaNombre + (vacanteTitulo ? ' · ' + vacanteTitulo : '');
  
  // Marcar el item como activo
  msgItems.forEach(item => item.classList.remove('active'));
  if (el) {
    el.classList.add('active');
  } else {
    const activeItem = document.querySelector(`#msg-list .msg-item[data-user-id="${empresaUserId}"]`);
    if (activeItem) activeItem.classList.add('active');
  }
  
  // Cargar mensajes existentes
  reloadChatMessages();
  
  // Polling inteligente: solo activo mientras la sección de chat está visible
  if (window.egresadoChatPoller) window.egresadoChatPoller.stop();
  if (typeof window.uniempleoCreateSmartPoller === 'function') {
    window.egresadoChatPoller = window.uniempleoCreateSmartPoller(reloadChatMessages, {
      minMs: 5000,
      maxMs: 25000,
      isActive: () => {
        const chatPage = document.getElementById('chat-messages') ? document.getElementById('chat-messages').closest('.page') : null;
        return Boolean(currentChatEmpresaId && chatPage && chatPage.classList.contains('active'));
      }
    });
    window.egresadoChatPoller.start();
  }
}

// Cargar mensajes del chat actual
let lastEgresadoChatSig = '';
function reloadChatMessages() {
  if (!currentChatEmpresaId) return Promise.resolve(false);
  const chatMessages = document.getElementById('chat-messages');
  const empresaNombre = document.getElementById('chat-name').textContent;
  let url = '../PHP/mensajes.php?action=cargar&receptor_id=' + currentChatEmpresaId;
  if (currentChatVacanteId) url += '&vacante_id=' + currentChatVacanteId;
  return fetch(url, { credentials: 'same-origin', background: true })
  .then(r => r.json())
  .then(data => {
    if (!data.ok || !chatMessages) return false;
    if (typeof data.mensajes_no_leidos !== 'undefined') {
      const navMsg = document.getElementById('nav-badge-mensajes');
      if (navMsg) {
        const unread = Number(data.mensajes_no_leidos) || 0;
        navMsg.textContent = unread > 0 ? String(unread) : '';
        navMsg.style.display = unread > 0 ? '' : 'none';
      }
    }
    const msgs = data.mensajes || [];
    const sig = currentChatEmpresaId + ':' + msgs.length + ':' + (msgs.length ? (msgs[msgs.length - 1].id || msgs[msgs.length - 1].fecha) : '');
    const changed = sig !== lastEgresadoChatSig;
    lastEgresadoChatSig = sig;
    chatMessages.innerHTML = '';
    if (msgs.length === 0) {
      chatMessages.innerHTML = '<div style="padding:20px;text-align:center;color:var(--muted);font-size:12px">Inicia una conversación con ' + escapeHtml(empresaNombre) + '</div>';
      return changed;
    }
    msgs.forEach(m => {
      const isMine = m.emisor_id == data.yo;
      const time = new Date(m.fecha).toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' });
      const div = document.createElement('div');
      div.innerHTML = `<div class="bubble ${isMine ? 'me' : 'them'}">${escapeHtml(m.contenido)}</div><div class="bubble-time ${isMine ? 'me' : 'them'}">${time}</div>`;
      chatMessages.appendChild(div);
    });
    chatMessages.scrollTop = chatMessages.scrollHeight;
    return changed;
  })
  .catch(() => false);
}

// Carga inicial mínima (solo dashboard visible; resto bajo demanda al abrir cada pestaña)
document.addEventListener('DOMContentLoaded', () => {
  loadEgresadoProfile();
  loadMyPostulacionesEgresado();
  loadDashboardVacantes();
  loadDashboardAlerts();

  window.loadDashboardStats = loadDashboardStats;
  loadDashboardStats(); 

  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
  const modal = document.getElementById('modal-postular');
  if (modal) modal.addEventListener('click', function(e){ if (e.target === this) closeModal(); });
  const modalEmp = document.getElementById('modal-empresa-public');
  if (modalEmp) modalEmp.addEventListener('click', function(e){ if (e.target === this) closeEmpresaPanel(); });

  // Event listeners para edición de perfil
  const btnEditProfile = document.getElementById('btn-edit-profile');
  if (btnEditProfile) btnEditProfile.addEventListener('click', toggleEditMode);

  const btnSaveProfile = document.getElementById('btn-save-profile');
  if (btnSaveProfile) btnSaveProfile.addEventListener('click', saveProfile);

  const btnCancelEdit = document.getElementById('btn-cancel-edit');
  if (btnCancelEdit) btnCancelEdit.addEventListener('click', cancelEdit);

  const btnClearAlerts = document.getElementById('btn-clear-alertas');
  if (btnClearAlerts) btnClearAlerts.addEventListener('click', clearAlerts);
});

// Cargar y renderizar vacantes públicas para egresado
let allEgresadoVacantesCache = [];
let currentEgresadoFilter = 'todas';

function setEgresadoFilter(btn) {
  document.querySelectorAll('#egresado-vacante-filters .ue-filter-chip').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');
  currentEgresadoFilter = (btn?.textContent || 'todas').trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  renderEgresadoVacantesList(allEgresadoVacantesCache);
}

function renderEgresadoVacantesList(rawList) {
  const container = document.getElementById('page-vacantes-body') || document.getElementById('page-oportunidades-body') || document.getElementById('page-vacantes-list');
  if (!container) return;

  const list = (rawList || []).filter(v => {
    if (!currentEgresadoFilter || currentEgresadoFilter === 'todas') return true;
    const text = `${v.tipo || ''} ${v.modalidad || ''} ${v.jornada || ''}`.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    return text.includes(currentEgresadoFilter);
  });

  container.innerHTML = '';
  if (list.length === 0) {
    const resetBtn = currentEgresadoFilter !== 'todas'
      ? '<button type="button" class="btn-secondary" style="margin-top:6px" onclick="const first=document.querySelector(\'#egresado-vacante-filters .ue-filter-chip\'); if(first) setEgresadoFilter(first);">Ver todas las vacantes</button>'
      : '';
    container.innerHTML = typeof uniempleoEmptyState === 'function'
      ? uniempleoEmptyState('No hay vacantes para este filtro', 'Prueba seleccionando otra modalidad o vuelve más tarde para ver nuevas ofertas.', resetBtn)
      : '<div style="text-align:center;color:var(--muted);padding:32px;font-size:14px">No hay vacantes disponibles.</div>';
    return;
  }

  list.forEach(v => {
    const card = document.createElement('div'); card.className = 'opp-card';
    card.setAttribute('data-vacante-id', v.id);
    card.addEventListener('click', () => { if (typeof abrirModal === 'function') abrirModal(v.titulo, getEmpresaNombre(v) + ' · ' + (v.tipo||''), v.id); });

    const inner = document.createElement('div'); inner.style.display = 'flex'; inner.style.alignItems = 'flex-start'; inner.style.gap = '14px';
    const logo = document.createElement('div'); logo.className = 'opp-logo'; logo.textContent = (getEmpresaNombre(v).charAt(0).toUpperCase() || 'E');
    const mid = document.createElement('div'); mid.style.flex = '1';
    const title = document.createElement('div'); title.className = 'opp-title'; title.textContent = v.titulo || '';
    const comp = document.createElement('div'); comp.className = 'opp-company'; comp.textContent = getEmpresaNombre(v) + (v.ciudad ? ' · ' + v.ciudad : '');
    const tags = document.createElement('div'); tags.className = 'opp-tags';
    if (v.tipo) { const s = document.createElement('span'); s.className = 'tag'; s.textContent = v.tipo; tags.appendChild(s); }
    if (v.modalidad) { const s = document.createElement('span'); s.className = 'tag blue'; s.textContent = v.modalidad; tags.appendChild(s); }
    if (v.habilidades) { const s = document.createElement('span'); s.className = 'tag gold'; s.textContent = v.habilidades; tags.appendChild(s); }
    mid.appendChild(title); mid.appendChild(comp); mid.appendChild(tags);

    const right = document.createElement('div'); right.className = 'opp-right';
    if (v.salario) { const sal = document.createElement('div'); sal.className = 'opp-salary'; sal.textContent = v.salario; right.appendChild(sal); }
    const btn = document.createElement('button'); btn.className = 'btn-postular'; btn.textContent = 'Postular';
    btn.addEventListener('click', (e) => { e.stopPropagation(); if (typeof abrirModal === 'function') abrirModal(v.titulo, getEmpresaNombre(v) + ' · ' + (v.tipo||''), v.id); });
    right.appendChild(btn);

    const btnVisit = document.createElement('button'); btnVisit.className = 'btn-secondary btn-visitar'; btnVisit.textContent = 'Visitar empresa';
    btnVisit.addEventListener('click', (e) => { e.stopPropagation(); if (v.empresa_id) abrirEmpresaPanel(v.empresa_id); });
    right.appendChild(btnVisit);

    inner.appendChild(logo); inner.appendChild(mid); inner.appendChild(right);
    card.appendChild(inner);
    container.appendChild(card);
  });
}

function loadPublicVacantes(){
  const container = document.getElementById('page-vacantes-body') || document.getElementById('page-oportunidades-body') || document.getElementById('page-vacantes-list');
  if (container && typeof uniempleoSkeletonList === 'function') {
    container.innerHTML = uniempleoSkeletonList(3);
  }
  fetch('../PHP/public_vacantes.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) return;
      allEgresadoVacantesCache = data.vacantes || [];
      const navOpp = document.getElementById('nav-badge-oportunidades'); if (navOpp) navOpp.textContent = allEgresadoVacantesCache.length;
      renderEgresadoVacantesList(allEgresadoVacantesCache);
    })
    .catch((err) => uniempleoHandleError(err, 'No se pudieron cargar las vacantes.'));
}

// Modal and postulacion handling for egresado
let currentVacanteId = null;
let currentVacanteData = null;

function abrirModal(titulo, empresa, id) {
  currentVacanteId = id || null;

  // Obtener datos completos de la vacante y registrar vista de vacante
  fetch('../PHP/get_vacante.php?id=' + id + '&register_view=1', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (data.ok && data.vacante) {
        currentVacanteData = data.vacante;

        // Llenar detalles del modal con presentación profesional
        const empNombre = data.vacante.empresa_razon || data.vacante.empresa || empresa.split(' · ')[0] || 'Empresa';
        const initials = (empNombre.split(/\s+/).filter(Boolean).map(w => w[0]).slice(0, 2).join('') || empNombre.slice(0, 2)).toUpperCase() || 'EM';
        const avEl = document.getElementById('modal-vac-avatar'); if (avEl) avEl.textContent = initials;
        document.getElementById('modal-titulo').textContent = data.vacante.titulo || 'Detalles de la vacante';
        document.getElementById('modal-empresa').textContent = empNombre + (data.vacante.ciudad ? ' · ' + data.vacante.ciudad : '');
        const chipSal = document.getElementById('modal-chip-salario'); if (chipSal) chipSal.textContent = data.vacante.salario || 'Salario a convenir';
        const chipMod = document.getElementById('modal-chip-modalidad'); if (chipMod) chipMod.textContent = data.vacante.modalidad || 'Presencial';
        const chipTip = document.getElementById('modal-chip-tipo'); if (chipTip) chipTip.textContent = data.vacante.tipo || 'Oportunidad';
        document.getElementById('modal-modalidad').textContent = data.vacante.modalidad || '—';
        document.getElementById('modal-ciudad').textContent = data.vacante.ciudad || '—';
        document.getElementById('modal-salario').textContent = data.vacante.salario || 'A convenir';
        document.getElementById('modal-tipo').textContent = data.vacante.tipo || '—';
        document.getElementById('modal-experiencia').textContent = data.vacante.experiencia || 'Sin especificar';
        document.getElementById('modal-educacion').textContent = data.vacante.educacion || '—';
        const habEl = document.getElementById('modal-habilidades');
        if (habEl) {
          const skills = String(data.vacante.habilidades || '').split(',').map(s => s.trim()).filter(Boolean);
          habEl.innerHTML = skills.length
            ? skills.map(s => `<span class="vac-skill-pill">${escapeHtml(s)}</span>`).join('')
            : '<span style="color:var(--muted);font-size:12px">No se especificaron habilidades técnicas particulares.</span>';
        }
        document.getElementById('modal-fecha').textContent = data.vacante.fecha_publicacion ? new Date(data.vacante.fecha_publicacion).toLocaleDateString('es-ES') : '—';
        document.getElementById('modal-descripcion').textContent = data.vacante.descripcion || 'No se proporcionó descripción adicional.';
        const visitBtn = document.getElementById('modal-visit-company-btn');
        if (visitBtn) visitBtn.style.display = data.vacante.empresa_id ? '' : 'none';

        // Configurar botón de postular
        const btnPostular = document.getElementById('modal-open-form-btn');
        if (btnPostular) {
          btnPostular.onclick = mostrarFormularioPostulacion;
        }

        mostrarDetalleVacante();
        document.getElementById('modal-postular').classList.add('show');
      } else {
        uniempleoToast('Error al cargar los detalles de la vacante');
      }
    })
    .catch(() => uniempleoToast('Error de red al cargar vacante'));
}

// Abrir panel público de empresa (egresado)
function abrirEmpresaPanel(empresaId) {
  if (!empresaId) return;
  fetch('../PHP/get_empresa_public.php?id=' + empresaId + '&register_view=1', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok || !data.empresa) {
        uniempleoToast('No se pudo cargar la información de la empresa');
        return;
      }
      const e = data.empresa;
      // Reuse candidate modal layout if available, else create a quick panel
      // Try to find modal elements from estudiante HTML if present
      const empWords = (e.razon || '').trim().split(/\s+/).filter(Boolean);
      const empInit = (empWords.length >= 2 ? (empWords[0][0] + empWords[1][0]) : (e.razon || '').trim().slice(0, 2)).toUpperCase() || 'EM';
      const titleEl = document.getElementById('empresa-modal-titulo'); if (titleEl) titleEl.textContent = e.razon || 'Empresa';
      const subEl = document.getElementById('empresa-modal-sub'); if (subEl) subEl.textContent = [e.sector, e.ciudad].filter(Boolean).join(' · ') || 'Empresa aliada Unicolombo';
      const nameEl = document.getElementById('empresa-modal-name'); if (nameEl) nameEl.textContent = e.razon || '—';
      const cityEl = document.getElementById('empresa-modal-city'); if (cityEl) cityEl.textContent = e.ciudad || '—';
      const sectorEl = document.getElementById('empresa-modal-sector'); if (sectorEl) sectorEl.textContent = e.sector || '—';
      const bioEl = document.getElementById('empresa-modal-bio'); if (bioEl) bioEl.textContent = e.descripcion || `${e.razon || 'Esta empresa'} es una organización aliada a la Fundación Universitaria Colombo Internacional comprometida con el talento joven y el crecimiento profesional en ${e.ciudad || 'la región'}.`;
      const vacEl = document.getElementById('empresa-modal-vacantes'); if (vacEl) vacEl.textContent = (e.vacantes_activas ?? 0);
      const empEl = document.getElementById('empresa-modal-empleados'); if (empEl) empEl.textContent = (e.empleados !== null && typeof e.empleados !== 'undefined') ? e.empleados : (e.tamanio || '—');
      const contactEl = document.getElementById('empresa-modal-contact'); if (contactEl) contactEl.textContent = [e.contacto, e.telefono].filter(Boolean).join(' · ') || '—';
      const tamEl = document.getElementById('empresa-modal-tamanio'); if (tamEl) tamEl.textContent = e.tamanio || '—';
      const avatar = document.getElementById('empresa-avatar'); if (avatar) avatar.textContent = empInit;
      const modal = document.getElementById('modal-empresa-public'); if (modal) modal.style.display = 'flex';
    })
    .catch(err => {
      console.error('[abrirEmpresaPanel] Error:', err);
      uniempleoToast('Error de red al cargar empresa');
    });
}

function closeEmpresaPanel() {
  const modal = document.getElementById('modal-empresa-public'); if (modal) modal.style.display = 'none';
}

function closeModal() {
  const modal = document.getElementById('modal-postular');
  if (modal) modal.classList.remove('show');
  mostrarDetalleVacante();
}

function mostrarFormularioPostulacion() {
  document.getElementById('modal-detail').style.display = 'none';
  document.getElementById('modal-form').style.display = 'block';
}

function mostrarDetalleVacante() {
  document.getElementById('modal-form').style.display = 'none';
  document.getElementById('modal-detail').style.display = 'block';
  // Limpiar formulario
  const carta = document.getElementById('carta');
  if (carta) carta.value = '';
  const cvFile = document.getElementById('cv-file');
  if (cvFile) cvFile.value = '';
  const cvName = document.getElementById('cv-name');
  if (cvName) cvName.textContent = '';
  const fechaEntrevista = document.getElementById('fecha-entrevista');
  if (fechaEntrevista) fechaEntrevista.value = '';
  const disponibilidad = document.getElementById('disponibilidad');
  if (disponibilidad) disponibilidad.value = '';
}
function cvSelected() {
  const f = document.getElementById('cv-file').files[0];
  const n = document.getElementById('cv-name');
  if (f) { n.textContent = 'Adjunto: ' + f.name; n.style.display = 'block'; }
}

function confirmarPostulacionEgresado(){
  const mensaje = document.getElementById('carta') ? document.getElementById('carta').value.trim() : '';
  const fechaEntrevista = document.getElementById('fecha-entrevista') ? document.getElementById('fecha-entrevista').value.trim() : '';
  const disponibilidad = document.getElementById('disponibilidad') ? document.getElementById('disponibilidad').value.trim() : '';
  const cvInput = document.getElementById('cv-file');
  if (!currentVacanteId) { uniempleoToast('Vacante no seleccionada'); return; }
  const body = new FormData();
  body.append('vacante_id', currentVacanteId);
  body.append('mensaje', mensaje);
  if (fechaEntrevista) body.append('fecha_entrevista', fechaEntrevista);
  if (disponibilidad) body.append('disponibilidad', disponibilidad);
  if (cvInput && cvInput.files && cvInput.files[0]) body.append('cv', cvInput.files[0]);
  fetch('../PHP/postular.php', { method:'POST', body: body, credentials: 'same-origin' }).then(r=>r.json()).then(data=>{
    if (data.ok) {
      closeModal();
      loadMyPostulacionesEgresado();
      const navPost = document.getElementById('nav-badge-postulaciones');
      if (navPost) navPost.textContent = (parseInt(navPost.textContent||'0')+1);
      uniempleoToast('Postulación enviada exitosamente', 'success');
    } else {
      uniempleoToast(data.msg||'Error al enviar postulación');
    }
  }).catch((err) => uniempleoHandleError(err, 'No se pudo enviar tu postulación. Verifica tu conexión.'));
}

function loadMyPostulacionesEgresado(){
  fetch('../PHP/get_postulaciones.php', { credentials: 'same-origin' }).then(r=>r.json()).then(data=>{
    if (!data.ok) return; const list = data.postulaciones || [];
    const dash = document.getElementById('dashboard-postulaciones'); if (dash){ dash.innerHTML=''; list.slice(0,3).forEach(p=>{
      const div=document.createElement('div'); div.className='post-item'; div.style.display='flex'; div.style.alignItems='center'; div.style.gap='12px';
      const statusText=normalizePostulacionStatus(p.status);
      const badge=(statusText==='enviada'?'Enviada':statusText==='revision'?'En Revisión':statusText==='aceptada'?'Aceptada':statusText==='entrevista'?'Entrevista':'Rechazada');
      const badgeClass=(statusText==='enviada'?'enviada':statusText==='revision'?'revision':statusText==='aceptada'?'aceptada':statusText==='entrevista'?'entrevista':'rechazada');
      const empresaNombre = getEmpresaNombre(p) || '';
      div.innerHTML = `<div class="post-logo">${escapeHtml(empresaNombre.charAt(0).toUpperCase() || '🏢')}</div><div style="flex:1"><div class="post-title">${escapeHtml(p.titulo || '')}</div><div class="post-company">${escapeHtml(empresaNombre)}</div><div class="post-date">${escapeHtml(p.created_at ? new Date(p.created_at).toLocaleDateString() : '')}</div></div><span class="status ${badgeClass}">${badge}</span>`;
      dash.appendChild(div);
    }); }
    const listEl = document.getElementById('postulaciones-list'); if (listEl){ listEl.innerHTML=''; list.forEach(p=>{
      const item=document.createElement('div'); item.className='post-item'; item.style.marginBottom='18px';
      const statusTextRaw=normalizePostulacionStatus(p.status);
      const statusKey = statusTextRaw;
      const badge=(statusTextRaw==='enviada'?'Enviada':statusTextRaw==='revision'?'En Revisión':statusTextRaw==='aceptada'?'Aceptada':statusTextRaw==='entrevista'?'Entrevista':'Rechazada');
      const badgeClass=(statusTextRaw==='enviada'?'enviada':statusTextRaw==='revision'?'revision':statusTextRaw==='aceptada'?'aceptada':statusTextRaw==='entrevista'?'entrevista':'rechazada');

      // head
      const head = document.createElement('div'); head.className = 'post-head';
      const logo = document.createElement('div'); logo.className = 'post-logo'; logo.textContent = (getEmpresaNombre(p)||'').charAt(0).toUpperCase()||'🏢';
      const meta = document.createElement('div'); meta.className = 'post-meta';
      const title = document.createElement('div'); title.className = 'post-title'; title.textContent = p.titulo||'';
      const comp = document.createElement('div'); comp.className = 'post-company'; comp.textContent = getEmpresaNombre(p)||'';
      const date = document.createElement('div'); date.className = 'post-date'; date.textContent = 'Postulado: ' + (p.created_at? new Date(p.created_at).toLocaleDateString() : '');
      meta.appendChild(title); meta.appendChild(comp); meta.appendChild(date);
      const right = document.createElement('div'); right.className = 'post-right';
      const status = document.createElement('span'); status.className = 'status ' + badgeClass; status.textContent = badge;
      right.appendChild(status);
      head.appendChild(logo); head.appendChild(meta); head.appendChild(right);
      item.appendChild(head);

      // timeline
      const timelineWrap = document.createElement('div'); timelineWrap.style.marginTop = '8px';
      const timeline = document.createElement('div'); timeline.className = 'progress-steps';
      const steps = ['enviada','revision','aceptada','entrevista','rechazada'];
      const labels = ['Enviada','En Revisión','Aceptada','Entrevista','Rechazada'];
      const activeIndex = Math.max(0, steps.indexOf(statusKey));
      steps.forEach((s, idx) => {
        const dot = document.createElement('div');
        const state = idx < activeIndex ? 'done' : (idx === activeIndex ? 'now' : 'next');
        dot.className = 'step-dot ' + state;
        timeline.appendChild(dot);
        if (idx < steps.length - 1) {
          const line = document.createElement('div'); line.className = 'step-line ' + (state === 'done' ? 'done' : 'next'); timeline.appendChild(line);
        }
      });
      timelineWrap.appendChild(timeline);
      const lblRow = document.createElement('div'); lblRow.className = 'step-label-row';
      steps.forEach((s, idx)=>{ const lbl = document.createElement('div'); lbl.className = 'step-lbl' + (idx <= activeIndex ? ' done' : ''); lbl.textContent = labels[idx]; lblRow.appendChild(lbl); });
      timelineWrap.appendChild(lblRow);
      item.appendChild(timelineWrap);
      listEl.appendChild(item);
    }); }
    const navPost = document.getElementById('nav-badge-postulaciones'); if (navPost) navPost.textContent = list.length;
  }).catch(()=>{});
}

function sendMsgBtn() {
  const inp = document.getElementById('chat-inp');
  if (!inp) return;
  const txt = inp.value.trim();
  if (!txt || !currentChatEmpresaId) return;
  fetch('../PHP/mensajes.php', {
    method: 'POST',
    credentials: 'same-origin',
    body: new URLSearchParams({
      action: 'enviar',
      receptor_id: currentChatEmpresaId,
      contenido: txt,
      vacante_id: currentChatVacanteId
    })
  })
  .then(r => r.json())
  .then(data => {
    if (data.ok) {
      inp.value = '';
      reloadChatMessages();
    } else {
      uniempleoToast('Error al enviar: ' + (data.msg || 'Intenta de nuevo'));
    }
  })
  .catch(() => uniempleoToast('Error al enviar mensaje'));
}

function sendMsg(e) {
  if (e.key !== 'Enter') return;
  sendMsgBtn();
}

// Funciones de edición de perfil para egresado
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
      originalData[key] = key === 'Hoja de vida'
        ? { html: valEl.innerHTML }
        : (valEl.textContent === '—' ? '' : valEl.textContent);
    });

    // Cambiar a modo edición
    infoRows.forEach(row => {
      const key = row.querySelector('.info-key').textContent;
      const valEl = row.querySelector('.info-val');
      const currentValue = valEl.textContent === '—' ? '' : valEl.textContent;
      let input;

      if (key === 'Resumen profesional' || key === 'Experiencia') {
        input = document.createElement('textarea');
        input.value = currentValue;
        input.rows = 3;
      } else if (key === 'Correo') {
        input = document.createElement('input');
        input.type = 'email';
        input.value = currentValue;
        input.placeholder = key;
      } else if (key === 'Año de graduación') {
        input = document.createElement('input');
        input.type = 'number';
        input.value = currentValue;
        input.placeholder = key;
      } else if (key === 'Hoja de vida') {
        input = document.createElement('input');
        input.type = 'file';
        input.accept = '.pdf';
        input.style.padding = '4px 0';
      } else {
        input = document.createElement('input');
        input.type = 'text';
        input.value = currentValue;
        input.placeholder = key;
      }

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
      case 'Cédula': fieldName = 'cedula'; break;
      case 'Código estudiantil': fieldName = 'codigo'; break;
      case 'Correo': fieldName = 'correo'; break;
      case 'Teléfono': fieldName = 'telefono'; break;
      case 'Ciudad': fieldName = 'ciudad'; break;
      case 'Programa': fieldName = 'programa'; break;
      case 'Título obtenido': fieldName = 'titulo'; break;
      case 'Experiencia': fieldName = 'experiencia'; break;
      case 'Año de graduación': fieldName = 'anio_grado'; break;
    }

    if (fieldName) {
      if (fieldName === 'nombres') {
        const parts = value.split(' ');
        formData.append('nombres', parts[0] || '');
        formData.append('apellidos', parts.slice(1).join(' ') || '');
      } else {
        formData.append(fieldName, value);
      }
    }

    if (row.querySelector('input[type="file"]')) {
      const fileInput = row.querySelector('input[type="file"]');
      if (fileInput.files.length > 0) {
        formData.append('cv', fileInput.files[0]);
      }
    }
  });

  // Agregar nombres y apellidos desde el hero
  const perfilNombre = document.getElementById('perfil-nombre').textContent.split(' ');
  formData.append('nombres', perfilNombre[0] || '');
  formData.append('apellidos', perfilNombre.slice(1).join(' ') || '');

  fetch('../PHP/update_egresado_profile.php', {
    method: 'POST',
    body: formData,
    credentials: 'same-origin'
  })
  .then(r => r.json())
  .then(data => {
    if (data.ok) {
      uniempleoToast('Perfil actualizado exitosamente');
      loadEgresadoProfile(); // Recargar perfil
      toggleEditMode(); // Salir de modo edición
    } else {
      uniempleoToast('Error: ' + (data.msg || 'No se pudo actualizar'));
    }
  })
  .catch((err) => uniempleoHandleError(err, 'No se pudo actualizar tu perfil. Verifica tu conexión.'));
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
    if (key === 'Hoja de vida' && originalData[key] && typeof originalData[key].html === 'string') {
      valEl.innerHTML = originalData[key].html || '—';
    } else {
      valEl.textContent = originalData[key] || '—';
    }
  });

  btnEdit.textContent = 'Editar perfil';
  editButtons.style.display = 'none';
}

// Buscador superior (sin duplicar listeners de edición de perfil)
document.addEventListener('DOMContentLoaded', function() {
  const searchInput = document.getElementById('search-input');
  if (searchInput) {
    let searchTimeout;
    searchInput.addEventListener('input', function(e) {
      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(() => {
        searchVacantes(e.target.value);
      }, 300);
    });

    searchInput.addEventListener('blur', function() {
      setTimeout(() => {
        hideSearchResults();
      }, 150);
    });
  }
});

