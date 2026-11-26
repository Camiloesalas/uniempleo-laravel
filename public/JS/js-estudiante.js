const titles = {
    dashboard:      ['Dashboard',              'Bienvenido de nuevo,👋'],
    oportunidades:  ['Oportunidades',          'Encuentra tu próxima oportunidad'],
    postulaciones:  ['Mis postulaciones',      'Sigue el estado de tus aplicaciones'],
    mensajes:       ['Mensajes',               'Comunicación con empresas'],
    practicas:      ['Prácticas / Pasantías',  'Oportunidades avaladas por Unicolombo'],
    alertas:        ['Alertas',                'Mantente al tanto de las novedades'],
    estadisticas:   ['Estadísticas',           'Tu actividad en Uniempleo'],
    perfil:         ['Mi perfil',              'Gestiona tu información personal'],
  };

// Función para cargar la página de estadísticas detalladas
function loadEstadisticasPage() {

  // Cargar estadísticas básicas y detalladas en paralelo
  Promise.all([
    fetch('../PHP/student_info.php', { credentials: 'same-origin' }).then(r => r.json()),
    fetch('../PHP/student_detailed_stats.php', { credentials: 'same-origin' }).then(r => r.json())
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
      const requiredFields = ['nombres', 'apellidos', 'cedula', 'codigo', 'telefono', 'programa', 'semestre', 'promedio', 'ciudad'];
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

// Función para buscar vacantes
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
        const searchText = `${vacante.titulo || ''} ${vacante.empresa || ''} ${vacante.ciudad || ''} ${vacante.descripcion || ''}`.toLowerCase();
        return searchText.includes(query.toLowerCase());
      }).slice(0, 5); // Limitar a 5 resultados

      showSearchResults(filteredVacantes, query);
    })
    .catch(err => {
      console.error('[searchVacantes] Error:', err);
      hideSearchResults();
    });
}

// Función para mostrar resultados de búsqueda
function showSearchResults(vacantes, query) {
  const resultsContainer = document.getElementById('search-results');
  if (!resultsContainer) return;

  if (vacantes.length === 0) {
    resultsContainer.innerHTML = '<div class="search-no-results">No se encontraron resultados para "' + escapeHtml(query) + '"</div>';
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

// Función para ocultar resultados de búsqueda
function hideSearchResults() {
  const resultsContainer = document.getElementById('search-results');
  if (resultsContainer) {
    resultsContainer.style.display = 'none';
  }
}

// Función para manejar selección de resultado de búsqueda
function selectSearchResult(vacanteId) {
  hideSearchResults();
  const searchInput = document.getElementById('search-input');
  if (searchInput) {
    searchInput.value = '';
  }

  // Obtener datos completos de la vacante, registrar la vista y abrir modal
  fetch(`../PHP/get_vacante.php?id=${vacanteId}&register_view=1`, { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (data.ok && data.vacante) {
        abrirModal(data.vacante, false);
      } else {
        console.error('Error al obtener datos de la vacante:', data.msg);
      }
    })
    .catch(err => {
      console.error('Error al cargar vacante:', err);
    });
}

// Abrir panel público de empresa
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

  function escapeHtml(s){ return String(s||'').replace(/[&<>"']/g, c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"})[c]); }

  function getEmpresaNombre(v) {
    return v.empresa_razon || v.empresa_contacto || (v.usuario_email ? v.usuario_email.split('@')[0] : 'Empresa');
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

  function showPage(name, el) {
    if (window.uniempleoAbortBackground) window.uniempleoAbortBackground();
    if (name !== 'mensajes' && window.studentChatPoller) window.studentChatPoller.stop();
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById('page-' + name).classList.add('active');
    if (el) { document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active')); el.classList.add('active'); }
    const [t, s] = titles[name] || [name, ''];
    document.getElementById('page-title').textContent = t;
    document.getElementById('page-sub').textContent = s;
    if (window.innerWidth <= 900) toggleSidebar(false);
    if (name === 'dashboard' && typeof window.loadDashboardStats === 'function') window.loadDashboardStats();
    if (name === 'oportunidades' && typeof loadPublicVacantes === 'function') loadPublicVacantes();
    if (name === 'practicas' && typeof loadPracticas === 'function') loadPracticas();
    if (name === 'postulaciones' && typeof loadMyPostulaciones === 'function') loadMyPostulaciones();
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
    const sb = document.getElementById('sidebar'), ov = document.getElementById('overlay');
    const open = force !== undefined ? force : !sb.classList.contains('open');
    sb.classList.toggle('open', open); ov.classList.toggle('show', open);
  }

  let allPublicVacantesCache = [];
  let currentVacanteFilter = 'todas';

  function setFilter(btn) {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    currentVacanteFilter = (btn.textContent || 'todas').trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    renderPublicVacantesList(allPublicVacantesCache);
  }

  // Modal postular 
  let currentVacanteId = null;
  let currentVacanteData = null;
  function registerVacanteView(vacanteId) {
    if (!vacanteId) return;
    fetch(`../PHP/get_vacante.php?id=${vacanteId}&register_view=1`, { credentials: 'same-origin' })
      .then(r => r.json())
      .then(data => {
        if (!data.ok) {
          console.warn('[registerVacanteView] No se pudo registrar vista de vacante:', data.msg || 'Respuesta no ok');
        }
      })
      .catch(err => {
        console.warn('[registerVacanteView] Error de red:', err);
      });
  }

  function abrirModal(vacante, registerView = true) {
    currentVacanteId = vacante.id || null;
    currentVacanteData = vacante || null;
    if (registerView) registerVacanteView(currentVacanteId);
    const empNombre = getEmpresaNombre(vacante);
    const initials = (empNombre.split(/\s+/).filter(Boolean).map(w => w[0]).slice(0, 2).join('') || empNombre.slice(0, 2)).toUpperCase() || 'EM';
    const avEl = document.getElementById('modal-vac-avatar'); if (avEl) avEl.textContent = initials;
    document.getElementById('modal-titulo').textContent = vacante.titulo || 'Detalles de la vacante';
    document.getElementById('modal-empresa').textContent = empNombre + (vacante.ciudad ? ' · ' + vacante.ciudad : '');
    const chipSal = document.getElementById('modal-chip-salario'); if (chipSal) chipSal.textContent = vacante.salario || 'Salario a convenir';
    const chipMod = document.getElementById('modal-chip-modalidad'); if (chipMod) chipMod.textContent = vacante.modalidad || 'Presencial';
    const chipTip = document.getElementById('modal-chip-tipo'); if (chipTip) chipTip.textContent = vacante.tipo || 'Oportunidad';
    document.getElementById('modal-modalidad').textContent = vacante.modalidad || '—';
    document.getElementById('modal-ciudad').textContent = vacante.ciudad || '—';
    document.getElementById('modal-salario').textContent = vacante.salario || 'A convenir';
    document.getElementById('modal-tipo').textContent = vacante.tipo || '—';
    document.getElementById('modal-experiencia').textContent = vacante.experiencia || 'Sin especificar';
    document.getElementById('modal-educacion').textContent = vacante.educacion || '—';
    const habEl = document.getElementById('modal-habilidades');
    if (habEl) {
      const skills = String(vacante.habilidades || '').split(',').map(s => s.trim()).filter(Boolean);
      habEl.innerHTML = skills.length
        ? skills.map(s => `<span class="vac-skill-pill">${escapeHtml(s)}</span>`).join('')
        : '<span style="color:var(--muted);font-size:12px">No se especificaron habilidades técnicas particulares.</span>';
    }
    document.getElementById('modal-fecha').textContent = vacante.fecha_publicacion ? new Date(vacante.fecha_publicacion).toLocaleDateString('es-ES') : '—';
    document.getElementById('modal-descripcion').textContent = vacante.descripcion || 'No se proporcionó descripción adicional.';
    const visitBtn = document.getElementById('modal-visit-company-btn');
    if (visitBtn) visitBtn.style.display = vacante.empresa_id ? '' : 'none';
    mostrarDetalleVacante();
    document.getElementById('modal-postular').classList.add('show');
  }
  function closeModal() {
    document.getElementById('modal-postular').classList.remove('show');
    mostrarDetalleVacante();
  }
  function mostrarFormularioPostulacion() {
    document.getElementById('modal-detail').style.display = 'none';
    document.getElementById('modal-form').style.display = 'block';
  }
  function mostrarDetalleVacante() {
    document.getElementById('modal-form').style.display = 'none';
    document.getElementById('modal-detail').style.display = 'block';
    document.getElementById('carta').value = '';
    document.getElementById('cv-file').value = '';
    document.getElementById('cv-name').textContent = '';
    document.getElementById('fecha-entrevista').value = '';
    document.getElementById('disponibilidad').value = '';
  }
  function cvSelected() {
    const f = document.getElementById('cv-file').files[0];
    const n = document.getElementById('cv-name');
    if (f) { n.textContent = '📎 ' + f.name; n.style.display = 'block'; }
  }
  function confirmarPostulacion() {
    // Enviar postulacion real al servidor (incluyendo CV opcional, fecha entrevista y disponibilidad)
    const mensaje = document.getElementById('carta').value.trim();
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
    fetch('../PHP/postular.php', { method: 'POST', body: body, credentials: 'same-origin' })
      .then(r => r.json())
      .then(data => {
        if (data.ok) {
          closeModal();
          // actualizar contador localmente
          const navPost = document.getElementById('nav-badge-postulaciones'); if (navPost) navPost.textContent = (parseInt(navPost.textContent||'0') + 1);
          // recargar lista de postulaciones
          loadMyPostulaciones();
          uniempleoToast('✅ ¡Postulación enviada exitosamente!');
        } else {
          uniempleoToast('Error: ' + (data.msg || 'No se pudo postular'));
        }
      })
      .catch(() => uniempleoToast('Error de red'));
  }
  // Cerrar modal con Escape
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
  document.getElementById('modal-postular').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
  });

  // Chat
let currentChatEmpresaId = null;
let currentChatVacanteId = null;

// Abrir chat con una empresa específica desde una vacante
function abrirEmpresaChat(empresaUserId, empresaNombre, vacanteId, vacanteTitulo, el){
  currentChatEmpresaId = empresaUserId;
  currentChatVacanteId = vacanteId || null;
  
  // Actualizar el panel derecho
  const chatAv = document.getElementById('chat-av');
  const chatName = document.getElementById('chat-name');
  const chatMessages = document.getElementById('chat-messages');
  const msgItems = document.querySelectorAll('#msg-list .msg-item');
  
  if (chatAv) chatAv.textContent = empresaNombre.split(' ').map(p => p[0]).join('').toUpperCase().slice(0,2);
  if (chatName) chatName.textContent = empresaNombre;
  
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
  
  // Polling inteligente: solo activo en Mensajes, encadenado y con backoff progresivo
  if (window.studentChatPoller) window.studentChatPoller.stop();
  if (typeof window.uniempleoCreateSmartPoller === 'function') {
    window.studentChatPoller = window.uniempleoCreateSmartPoller(reloadChatMessages, {
      minMs: 5000,
      maxMs: 25000,
      isActive: () => {
        const page = document.getElementById('page-mensajes');
        return Boolean(currentChatEmpresaId && page && page.classList.contains('active'));
      }
    });
    window.studentChatPoller.start();
  }
}

// Cargar datos del estudiante desde sesión
function loadStudentProfile(){
  fetch('../PHP/student_info.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) return;
      const p = data.profile || {};
      const fullName = ((p.nombres || '') + ' ' + (p.apellidos || '')).trim();
      const initials = (((p.nombres || '').trim()[0] || '') + ((p.apellidos || '').trim()[0] || (p.nombres || '').trim()[1] || '')).toUpperCase() || 'ES';

      // Sidebar
      const sidName = document.getElementById('sidebar-name');
      const sidRole = document.getElementById('sidebar-role');
      const sidAvatar = document.getElementById('sidebar-avatar');
      const topAvatar = document.getElementById('topbar-avatar');
      if (sidName) sidName.textContent = fullName || 'Usuario';
      if (sidRole) sidRole.textContent = (p.programa ? 'Estudiante · ' + p.programa : 'Estudiante');
      if (sidAvatar) sidAvatar.textContent = initials;
      if (topAvatar) topAvatar.textContent = initials;

      // Barra superior / subtítulo de página
      const pageSub = document.getElementById('page-sub');
      if (pageSub) pageSub.textContent = 'Bienvenido de nuevo, ' + (p.nombres || 'Usuario') + ' 👋';

      // Completitud dinámica del perfil en Inicio
      const reqFields = ['nombres', 'apellidos', 'cedula', 'codigo', 'telefono', 'programa', 'semestre', 'promedio', 'ciudad', 'cv_path'];
      const doneFields = reqFields.filter(f => p[f] && String(p[f]).trim() !== '').length;
      const pct = Math.round((doneFields / reqFields.length) * 100);
      const pctEl = document.getElementById('dash-perfil-pct'); if (pctEl) pctEl.textContent = pct + '%';
      const fillEl = document.getElementById('dash-perfil-fill'); if (fillEl) fillEl.style.width = pct + '%';
      const hintEl = document.getElementById('dash-perfil-hint');
      if (hintEl) hintEl.textContent = pct >= 100 ? '¡Tu perfil está 100% completo!' : 'Completa tus datos académicos y hoja de vida.';

      // Sección hero del perfil
      const perfilNombre = document.getElementById('perfil-nombre');
      const perfilRole = document.getElementById('perfil-role');
      const perfilAvatar = document.getElementById('perfil-avatar');
      if (perfilNombre) perfilNombre.textContent = fullName || 'Usuario';
      if (perfilRole) perfilRole.textContent = (p.programa ? ('Estudiante · ' + p.programa) : 'Estudiante');
      if (perfilAvatar) perfilAvatar.textContent = (p.nombres ? p.nombres.split(' ').map(s=>s[0]).slice(0,2).join('') : 'US');

      // Perfil detalles
      const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = (val !== null && val !== undefined && val !== '') ? val : '—'; };
      setText('perfil-cedula', p.cedula);
      setText('perfil-codigo', p.codigo);
      setText('perfil-email', p.email);
      setText('perfil-telefono', p.telefono);
      setText('perfil-ciudad', p.ciudad);
      setText('perfil-programa', p.programa);
      setText('perfil-semestre', p.semestre);
      setText('perfil-promedio', p.promedio);
      const elPerfilCv = document.getElementById('perfil-cv');
      if (elPerfilCv) {
        if (p.cv_path && p.usuario_id) {
          elPerfilCv.innerHTML = `✓ Cargada · <a href="/api/cv/${encodeURIComponent(p.usuario_id)}" target="_blank" rel="noopener noreferrer" style="color:var(--gold);font-weight:700;text-decoration:underline">Ver PDF</a>`;
        } else {
          elPerfilCv.textContent = p.cv_path ? '✓ Cargada' : 'No cargada';
        }
      }
      // Apto para prácticas: usar valor almacenado en el perfil si existe
      const apto = p.apto_practicas ? '✓ Sí' : '—';
      setText('perfil-apto', apto);
      // Actualizar badge de postulaciones y mensajes no leídos
      const navPost = document.getElementById('nav-badge-postulaciones');
      if (navPost) navPost.textContent = (data.postulaciones ?? 0);
      const navMsg = document.getElementById('nav-badge-mensajes');
      if (navMsg && typeof data.mensajes_no_leidos !== 'undefined') {
        const unread = Number(data.mensajes_no_leidos) || 0;
        navMsg.textContent = unread > 0 ? String(unread) : '';
        navMsg.style.display = unread > 0 ? '' : 'none';
      }
    })
    .catch(() => {/* ignore silently */});
}

// Cargar vacantes públicas y renderizar en la página de oportunidades
function renderPublicVacantesList(rawList) {
  const container = document.getElementById('page-oportunidades-body');
  if (!container) return;

  const list = (rawList || []).filter(v => {
    if (!currentVacanteFilter || currentVacanteFilter === 'todas') return true;
    const text = `${v.tipo || ''} ${v.modalidad || ''} ${v.jornada || ''}`.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    if (currentVacanteFilter.includes('pract')) return text.includes('pract');
    if (currentVacanteFilter.includes('pasant')) return text.includes('pasant');
    return text.includes(currentVacanteFilter);
  });

  container.innerHTML = '';
  if (list.length === 0) {
    const resetBtn = currentVacanteFilter !== 'todas'
      ? '<button type="button" class="btn-secondary" style="margin-top:6px" onclick="const first=document.querySelector(\'.filter-btn\'); if(first) setFilter(first);">Ver todas las oportunidades</button>'
      : '';
    container.innerHTML = typeof uniempleoEmptyState === 'function'
      ? uniempleoEmptyState('No hay oportunidades para este filtro', 'Prueba con otra categoría o vuelve pronto para ver nuevas vacantes.', resetBtn)
      : '<div style="text-align:center;color:var(--muted);padding:32px;font-size:14px">No hay oportunidades para este filtro.</div>';
    return;
  }

  list.forEach(v => {
    const card = document.createElement('div'); card.className = 'opp-card';
    card.setAttribute('data-vacante-id', v.id);
    card.addEventListener('click', () => abrirModal(v));

    const inner = document.createElement('div'); inner.style.display = 'flex'; inner.style.alignItems = 'flex-start'; inner.style.gap = '14px';
    const logo = document.createElement('div'); logo.className = 'opp-logo'; logo.textContent = (getEmpresaNombre(v).charAt(0).toUpperCase() || '🏢');
    const mid = document.createElement('div'); mid.style.flex = '1';
    const title = document.createElement('div'); title.className = 'opp-title'; title.textContent = v.titulo || '';
    const comp = document.createElement('div'); comp.className = 'opp-company'; comp.textContent = getEmpresaNombre(v) + (v.ciudad ? ' · ' + v.ciudad : '');
    const tags = document.createElement('div'); tags.className = 'opp-tags';
    if (v.tipo) { const s = document.createElement('span'); s.className = 'tag'; s.textContent = v.tipo; tags.appendChild(s); }
    if (v.habilidades) { const s = document.createElement('span'); s.className = 'tag gold'; s.textContent = v.habilidades; tags.appendChild(s); }
    mid.appendChild(title); mid.appendChild(comp); mid.appendChild(tags);

    const right = document.createElement('div'); right.className = 'opp-right';
    if (v.salario) { const sal = document.createElement('div'); sal.className = 'opp-salary'; sal.textContent = v.salario; right.appendChild(sal); }
    const btn = document.createElement('button'); btn.className = 'btn-postular'; btn.textContent = 'Postular';
    btn.addEventListener('click', (e) => { e.stopPropagation(); abrirModal(v); });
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
  const container = document.getElementById('page-oportunidades-body');
  if (container && typeof uniempleoSkeletonList === 'function') {
    container.innerHTML = uniempleoSkeletonList(3);
  }
  fetch('../PHP/public_vacantes.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) return;
      const list = data.vacantes || [];
      allPublicVacantesCache = list;
      const navOpp = document.getElementById('nav-badge-oportunidades');
      if (navOpp) navOpp.textContent = list.length;
      renderPublicVacantesList(list);
    })
    .catch(() => { /* ignore */ });
}

// Cargar prácticas y pasantías y renderizar en la página de prácticas
function loadPracticas(){
  fetch('../PHP/public_vacantes.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) return;
      const allVacantes = data.vacantes || [];
      // Filtrar solo prácticas y pasantías
      const list = allVacantes.filter(v => {
        const tipo = (v.tipo||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
        const modal = (v.modalidad||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
        return tipo.includes('pract') || tipo.includes('pasant') || modal.includes('pract') || modal.includes('pasant');
      });
      const container = document.getElementById('page-practicas-body');
      if (!container) return;
      // Vaciar contenido actual
      container.innerHTML = '';
      if (list.length === 0) {
        container.innerHTML = '<div style="text-align:center;color:var(--muted);padding:40px;font-size:14px">No hay prácticas disponibles en este momento.</div>';
        return;
      }
      list.forEach(v => {
        const card = document.createElement('div'); card.className = 'opp-card';
        card.setAttribute('data-vacante-id', v.id);
        card.addEventListener('click', () => abrirModal(v));

        const inner = document.createElement('div'); inner.style.display = 'flex'; inner.style.alignItems = 'flex-start'; inner.style.gap = '14px';
        const logo = document.createElement('div'); logo.className = 'opp-logo'; logo.textContent = (getEmpresaNombre(v).charAt(0).toUpperCase() || '🎓');
        const mid = document.createElement('div'); mid.style.flex = '1';
        const title = document.createElement('div'); title.className = 'opp-title'; title.textContent = v.titulo || '';
        const comp = document.createElement('div'); comp.className = 'opp-company'; comp.textContent = getEmpresaNombre(v) + (v.ciudad ? ' · ' + v.ciudad : '') + (v.duracion ? ' · ' + v.duracion : '');
        const tags = document.createElement('div'); tags.className = 'opp-tags';
        if (v.tipo) { const s = document.createElement('span'); s.className = 'tag'; s.textContent = v.tipo; tags.appendChild(s); }
        if (v.habilidades) { const s = document.createElement('span'); s.className = 'tag gold'; s.textContent = v.habilidades; tags.appendChild(s); }
        const avalTag = document.createElement('span'); avalTag.className = 'tag green'; avalTag.textContent = 'Aval Unicolombo ✓'; tags.appendChild(avalTag);
        mid.appendChild(title); mid.appendChild(comp); mid.appendChild(tags);

        const right = document.createElement('div'); right.className = 'opp-right';
        if (v.salario) { const sal = document.createElement('div'); sal.className = 'opp-salary'; sal.textContent = v.salario; right.appendChild(sal); }
        const btn = document.createElement('button'); btn.className = 'btn-postular'; btn.textContent = 'Postular';
        btn.addEventListener('click', (e) => { e.stopPropagation(); abrirModal(v); });
        right.appendChild(btn);
        const btnVisit = document.createElement('button'); btnVisit.className = 'btn-secondary btn-visitar'; btnVisit.textContent = 'Visitar empresa';
        btnVisit.addEventListener('click', (e) => { e.stopPropagation(); if (v.empresa_id) abrirEmpresaPanel(v.empresa_id); });
        right.appendChild(btnVisit);

        inner.appendChild(logo); inner.appendChild(mid); inner.appendChild(right);
        card.appendChild(inner);
        container.appendChild(card);
      });
    })
    .catch(() => { /* ignore */ });
}

// Cargar las postulaciones del usuario y renderizar en dashboard y página completa
function loadMyPostulaciones(){
  fetch('../PHP/get_postulaciones.php', { credentials: 'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (!data.ok) return;
      const list = data.postulaciones || [];
      // dashboard (top 3)
      const dash = document.getElementById('dashboard-postulaciones'); if (dash) {
        dash.innerHTML = '';
        // Render compact cards with progress timeline (top 3)
        list.slice(0,3).forEach(p => {
          const item = document.createElement('div'); item.className = 'post-item'; item.style.padding = '12px'; item.style.display = 'flex'; item.style.flexDirection = 'column';

          const head = document.createElement('div'); head.className = 'post-head';
          const logo = document.createElement('div'); logo.className = 'post-logo'; logo.textContent = (getEmpresaNombre(p).charAt(0).toUpperCase() || '🏢');
          const meta = document.createElement('div'); meta.className = 'post-meta';
          const title = document.createElement('div'); title.className = 'post-title'; title.textContent = p.titulo || '';
          const comp = document.createElement('div'); comp.className = 'post-company'; comp.textContent = getEmpresaNombre(p) || '';
          const date = document.createElement('div'); date.className = 'post-date'; date.textContent = p.created_at? new Date(p.created_at).toLocaleDateString() : '';
          meta.appendChild(title); meta.appendChild(comp); meta.appendChild(date);
          const right = document.createElement('div'); right.className = 'post-right';
          const statusText = normalizePostulacionStatus(p.status);
          const badgeClass = (statusText==='enviada'?'enviada':statusText==='revision'?'revision':statusText==='aceptada'?'aceptada':statusText==='entrevista'?'entrevista':'rechazada');
          const badgeText = (statusText==='enviada'?'Enviada': statusText==='revision'?'En Revisión': statusText==='aceptada'?'Aceptada': statusText==='entrevista'?'Entrevista': 'Rechazada');
          const badge = document.createElement('span'); badge.className = 'status ' + badgeClass; badge.textContent = badgeText;
          right.appendChild(badge);

          head.appendChild(logo); head.appendChild(meta); head.appendChild(right);
          item.appendChild(head);

          // compact timeline (dots + lines) - no labels to save space
          const timeline = document.createElement('div'); timeline.className = 'progress-steps'; timeline.style.marginTop = '10px'; timeline.style.padding = '0 6px';
          const steps = ['enviada','revision','aceptada','entrevista','rechazada'];
          const statusKey = statusText;
          const activeIndex = Math.max(0, steps.indexOf(statusKey));
          steps.forEach((s, idx) => {
            const state = idx < activeIndex ? 'done' : (idx === activeIndex ? 'now' : 'next');
            const dot = document.createElement('div'); dot.className = 'step-dot ' + state; timeline.appendChild(dot);
            if (idx < steps.length - 1) { const line = document.createElement('div'); line.className = 'step-line ' + (state === 'done' ? 'done' : 'next'); timeline.appendChild(line); }
          });
          item.appendChild(timeline);

          dash.appendChild(item);
        });
      }
      // full list (grid layout)
      const listEl = document.getElementById('postulaciones-list'); if (listEl) {
        listEl.innerHTML = '';
        list.forEach(p => {
          const item = document.createElement('div'); item.className = 'post-item'; item.style.padding = '12px'; item.style.display = 'flex'; item.style.flexDirection = 'column';
          const statusTextRaw = normalizePostulacionStatus(p.status);
          // map some terminal statuses to timeline 'resultado'
          const statusKey = statusTextRaw;
          const badgeText = (statusTextRaw==='enviada'?'Enviada': statusTextRaw==='revision'?'En Revisión': statusTextRaw==='aceptada'?'Aceptada': statusTextRaw==='entrevista'?'Entrevista': 'Rechazada');
          const badgeClass = (statusTextRaw==='enviada'?'enviada':statusTextRaw==='revision'?'revision':statusTextRaw==='aceptada'?'aceptada':statusTextRaw==='entrevista'?'entrevista':'rechazada');

          // head
          const head = document.createElement('div'); head.className = 'post-head';
          const logo = document.createElement('div'); logo.className = 'post-logo'; logo.textContent = escapeHtml((getEmpresaNombre(p)||'').charAt(0).toUpperCase()||'🏢');
          const meta = document.createElement('div'); meta.className = 'post-meta';
          const title = document.createElement('div'); title.className = 'post-title'; title.textContent = p.titulo||'';
          const comp = document.createElement('div'); comp.className = 'post-company'; comp.textContent = getEmpresaNombre(p)||'';
          const date = document.createElement('div'); date.className = 'post-date'; date.textContent = p.created_at? new Date(p.created_at).toLocaleDateString() : '';
          meta.appendChild(title); meta.appendChild(comp); meta.appendChild(date);
          const right = document.createElement('div'); right.className = 'post-right';
          const status = document.createElement('span'); status.className = 'status ' + badgeClass; status.textContent = badgeText;
          right.appendChild(status);
          head.appendChild(logo); head.appendChild(meta); head.appendChild(right);
          item.appendChild(head);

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
              const line = document.createElement('div'); line.className = 'step-line ' + (state === 'done' ? 'done' : 'next');
              timeline.appendChild(line);
            }
          });
          timelineWrap.appendChild(timeline);
          const lblRow = document.createElement('div'); lblRow.className = 'step-label-row';
          steps.forEach((s, idx) => {
            const lbl = document.createElement('div'); lbl.className = 'step-lbl' + (idx <= activeIndex ? ' done' : '');
            lbl.textContent = labels[idx];
            lblRow.appendChild(lbl);
          });
          timelineWrap.appendChild(lblRow);
          item.appendChild(timelineWrap);

          listEl.appendChild(item);
        });
      }
      // actualizar badge
      const navPost = document.getElementById('nav-badge-postulaciones'); if (navPost) navPost.textContent = list.length;
    })
    .catch(() => {});
}

// Cargar vacantes cortas para el card 'Vacantes recomendadas' en dashboard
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
        const card = document.createElement('div'); card.className = 'opp-card';
        card.setAttribute('data-vacante-id', v.id);
        card.addEventListener('click', () => abrirModal(v));

        const inner = document.createElement('div'); inner.style.display = 'flex'; inner.style.alignItems = 'flex-start'; inner.style.gap = '14px'; inner.style.width = '100%';
        const logo = document.createElement('div'); logo.className = 'opp-logo'; logo.textContent = (getEmpresaNombre(v).charAt(0).toUpperCase() || '🏢');
        const mid = document.createElement('div'); mid.style.flex = '1';
        const title = document.createElement('div'); title.className = 'opp-title'; title.textContent = v.titulo || '';
        const comp = document.createElement('div'); comp.className = 'opp-company'; comp.textContent = getEmpresaNombre(v) + (v.ciudad? (' · '+v.ciudad): '');
        const tags = document.createElement('div'); tags.className = 'opp-tags';
        if (v.tipo) { const s = document.createElement('span'); s.className = 'tag'; s.textContent = v.tipo; tags.appendChild(s); }
        if (v.habilidades) { const s = document.createElement('span'); s.className = 'tag gold'; s.textContent = v.habilidades; tags.appendChild(s); }
        mid.appendChild(title); mid.appendChild(comp); mid.appendChild(tags);

        const right = document.createElement('div'); right.className = 'opp-right';
        if (v.salario) { const sal = document.createElement('div'); sal.className = 'opp-salary'; sal.textContent = v.salario; right.appendChild(sal); }
        const btn = document.createElement('button'); btn.className = 'btn-postular'; btn.textContent = 'Postular';
        btn.addEventListener('click', (e) => { e.stopPropagation(); abrirModal(v); });
        right.appendChild(btn);
        const btnVisit = document.createElement('button'); btnVisit.className = 'btn-secondary btn-visitar'; btnVisit.textContent = 'Visitar empresa';
        btnVisit.addEventListener('click', (e) => { e.stopPropagation(); if (v.empresa_id) abrirEmpresaPanel(v.empresa_id); });
        right.appendChild(btnVisit);

        inner.appendChild(logo); inner.appendChild(mid); inner.appendChild(right);
        card.appendChild(inner);
        container.appendChild(card);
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
              <div style="font-size:12px">${escapeHtml(alert.mensaje)}</div>
              <div style="font-size:10px;color:var(--muted);margin-top:2px">${escapeHtml(formatAlertTime(alert.created_at))}</div>
            </div>
          </div>
        `);
      });
    })
    .catch(() => {});
}

// Cargar empresas con las que el estudiante se ha postulado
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
    .catch(err => console.error('[loadEmpresas error]', err));
}

// Abrir chat con una empresa específica y vacante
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
  
  // Polling inteligente: solo activo en Mensajes, encadenado y con backoff progresivo
  if (window.studentChatPoller) window.studentChatPoller.stop();
  if (typeof window.uniempleoCreateSmartPoller === 'function') {
    window.studentChatPoller = window.uniempleoCreateSmartPoller(reloadChatMessages, {
      minMs: 5000,
      maxMs: 25000,
      isActive: () => {
        const page = document.getElementById('page-mensajes');
        return Boolean(currentChatEmpresaId && page && page.classList.contains('active'));
      }
    });
    window.studentChatPoller.start();
  }
}

let lastStudentChatSig = '';
function reloadChatMessages() {
  if (!currentChatEmpresaId) return Promise.resolve(false);
  const chatMessages = document.getElementById('chat-messages');
  const empresaNombre = document.getElementById('chat-name') ? document.getElementById('chat-name').textContent : '';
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
    const changed = sig !== lastStudentChatSig;
    lastStudentChatSig = sig;
    chatMessages.innerHTML = '';
    if (msgs.length === 0) {
      chatMessages.innerHTML = '<div style="padding:20px;text-align:center;color:var(--muted);font-size:12px">Inicia una conversación con ' + escapeHtml(empresaNombre) + '</div>';
      return changed;
    }
    msgs.forEach(m => {
      const isMine = m.emisor_id == data.yo;
      const time = new Date(m.fecha).toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' });
      const div = document.createElement('div');
      div.innerHTML = '<div class="bubble ' + (isMine ? 'me' : 'them') + '">' + escapeHtml(m.contenido) + '</div><div class="bubble-time ' + (isMine ? 'me' : 'them') + '">' + time + '</div>';
      chatMessages.appendChild(div);
    });
    chatMessages.scrollTop = chatMessages.scrollHeight;
    return changed;
  })
  .catch(() => false);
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

// Funciones de edición de perfil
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

      if (key === 'Correo') {
        input = document.createElement('input');
        input.type = 'email';
        input.value = currentValue;
        input.placeholder = key;
      } else if (key === 'Hoja de vida') {
        input = document.createElement('input');
        input.type = 'file';
        input.accept = '.pdf';
        input.style.padding = '4px 0';
      } else if (key === 'Apto para prácticas') {
        input = document.createElement('select');
        input.innerHTML = '<option value="0">No</option><option value="1">Sí</option>';
        input.value = currentValue === '✓ Sí' ? '1' : '0';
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
      case 'Semestre': fieldName = 'semestre'; break;
      case 'Promedio acumulado': fieldName = 'promedio'; break;
      case 'Apto para prácticas': fieldName = 'apto_practicas'; value = value === '1' ? '1' : '0'; break;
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

  fetch('../PHP/update_student_profile.php', {
    method: 'POST',
    body: formData,
    credentials: 'same-origin'
  })
  .then(r => r.json())
  .then(data => {
    if (data.ok) {
      uniempleoToast('Perfil actualizado exitosamente');
      loadStudentProfile(); // Recargar perfil
      toggleEditMode(); // Salir de modo edición
    } else {
      uniempleoToast('Error: ' + (data.msg || 'No se pudo actualizar'));
    }
  })
  .catch(() => uniempleoToast('Error de red'));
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

  btnEdit.textContent = '✏️ Editar perfil';
  editButtons.style.display = 'none';
}

// Event listeners (carga inicial mínima solo del dashboard; resto bajo demanda al abrir cada pestaña)
document.addEventListener('DOMContentLoaded', () => {
  loadStudentProfile();
  loadDashboardVacantes();
  loadDashboardAlerts();
  loadMyPostulaciones();
  // Cargar estadísticas del dashboard (vacantes nuevas, prácticas, vistas, postulaciones)
  function loadDashboardStats(){
    // polling started
    Promise.all([
      fetch('../PHP/public_vacantes.php', { credentials: 'same-origin' }).then(r=>r.json()).catch(()=>({ok:false, vacantes:[]})),
      fetch('../PHP/student_info.php', { credentials: 'same-origin' }).then(r=>r.json()).catch(()=>({ok:false}))
    ]).then(([vacData, infoData]) => {
      // fetched dashboard data
      const vacantes = (vacData && vacData.ok && Array.isArray(vacData.vacantes)) ? vacData.vacantes : [];

      // Oportunidades disponibles: total de vacantes activas
      const elVacNew = document.getElementById('stat-vacantes-new'); if (elVacNew) elVacNew.textContent = vacantes.length;

      // Prácticas disponibles: vacantes cuyo tipo sea práctica o pasantía (sin tilde)
      const practicasCount = vacantes.filter(v => {
        const tipo = (v.tipo||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
        const modal = (v.modalidad||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
        return tipo.includes('pract') || tipo.includes('pasant') || modal.includes('pract') || modal.includes('pasant');
      }).length;
      const elPr = document.getElementById('stat-practicas'); if (elPr) elPr.textContent = practicasCount;

      // Vistas al perfil: obtener desde student_info.php
      const vistasCount = (infoData && infoData.ok && typeof infoData.vistas !== 'undefined') ? infoData.vistas : '0';
      const sv = document.getElementById('stat-vistas'); if (sv) sv.textContent = vistasCount;

      // postulaciones activas: desde student_info.php
      if (infoData && infoData.ok) {
        const pc = infoData.postulaciones ?? (infoData.postulaciones === 0 ? 0 : null);
        if (pc !== null){
          const elPostAct = document.getElementById('stat-postulaciones-active'); if (elPostAct) elPostAct.textContent = pc;
          const navPost = document.getElementById('nav-badge-postulaciones'); if (navPost) navPost.textContent = pc;
        }
      }
    }).catch((err)=>{ console.error('[dashboard-stats] error', err); });
  }

  // Expose for manual refresh (sin polling automático en segundo plano)
  window.loadDashboardStats = loadDashboardStats;
  loadDashboardStats();

  // Event listeners para edición
  const btnEditProfile = document.getElementById('btn-edit-profile');
  if (btnEditProfile) btnEditProfile.addEventListener('click', toggleEditMode);

  const btnSaveProfile = document.getElementById('btn-save-profile');
  if (btnSaveProfile) btnSaveProfile.addEventListener('click', saveProfile);

  const btnCancelEdit = document.getElementById('btn-cancel-edit');
  if (btnCancelEdit) btnCancelEdit.addEventListener('click', cancelEdit);

  const btnClearAlerts = document.getElementById('btn-clear-alertas');
  if (btnClearAlerts) btnClearAlerts.addEventListener('click', clearAlerts);

  const btnOpenForm = document.getElementById('modal-open-form-btn');
  if (btnOpenForm) btnOpenForm.addEventListener('click', mostrarFormularioPostulacion);

  // Event listeners para búsqueda
  const searchInput = document.getElementById('search-input');
  if (searchInput) {
    let searchTimeout;
    searchInput.addEventListener('input', function(e) {
      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(() => {
        searchVacantes(e.target.value);
      }, 300); // Debounce de 300ms
    });

    searchInput.addEventListener('blur', function() {
      // Ocultar resultados después de un pequeño delay para permitir clics
      setTimeout(() => {
        hideSearchResults();
      }, 150);
    });

    searchInput.addEventListener('focus', function() {
      if (this.value.trim().length >= 2) {
        searchVacantes(this.value);
      }
    });
  }

  // Ocultar resultados de búsqueda al hacer clic fuera
  document.addEventListener('click', function(e) {
    const searchBar = document.querySelector('.search-bar');
    const searchResults = document.getElementById('search-results');
    if (searchBar && searchResults && !searchBar.contains(e.target)) {
      hideSearchResults();
    }
  });
});