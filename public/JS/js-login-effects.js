(function () {
  'use strict';

  // ── ZONA 4: Chatbot flotante Uniempleo ──
  const fab = document.getElementById('unibot-fab');
  const panel = document.getElementById('unibot-panel');
  const closeBtn = document.getElementById('unibot-close');
  const messagesEl = document.getElementById('unibot-messages');
  const form = document.getElementById('unibot-form');
  const input = document.getElementById('unibot-input');
  const quickContainer = document.getElementById('unibot-quick');

  if (!fab || !panel || !messagesEl || !form || !input) return;

  let initialized = false;

  function appendMessage(role, text) {
    const bubble = document.createElement('div');
    bubble.className = `unibot-msg ${role}`;
    bubble.textContent = text;
    messagesEl.appendChild(bubble);
    messagesEl.scrollTop = messagesEl.scrollHeight;
  }

  function getBotReply(rawText) {
    const q = rawText.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

    if (q.includes('clave') || q.includes('contrasena') || q.includes('olvide') || q.includes('recuperar')) {
      return 'Para recuperar tu contraseña haz clic en "¿Olvidaste tu contraseña?" en el formulario de ingreso, escribe tu correo registrado y te enviaremos un enlace válido por 30 minutos.';
    }
    if (q.includes('registr') || q.includes('cuenta nueva') || q.includes('crear cuenta')) {
      return 'Puedes crear tu cuenta haciendo clic en "Regístrate aquí" debajo del botón Ingresar. Elige tu perfil (Estudiante, Egresado o Empresa) y usa una contraseña de al menos 8 caracteres con mayúscula, minúscula y número.';
    }
    if (q.includes('empresa') || q.includes('publicar') || q.includes('vacante') || q.includes('nit')) {
      return 'Las empresas ingresan con su NIT o correo corporativo en la pestaña "Empresa". Desde el panel empresarial puedes publicar vacantes, revisar candidatos, descargar hojas de vida y chatear con postulados.';
    }
    if (q.includes('egresado') || q.includes('cedula')) {
      return 'Si eres egresado de Unicolombo, selecciona la pestaña "Egresado" e inicia sesión con tu número de cédula.';
    }
    if (q.includes('estudiante') || q.includes('codigo') || q.includes('ingreso') || q.includes('entrar') || q.includes('iniciar')) {
      return 'Para ingresar selecciona tu rol arriba: Estudiante (código institucional), Egresado (cédula) o Empresa (NIT).';
    }
    if (q.includes('cv') || q.includes('hoja de vida') || q.includes('pdf')) {
      return 'Puedes adjuntar tu hoja de vida en formato PDF (máximo 5 MB) al registrarte o actualizarla en cualquier momento desde tu panel de perfil.';
    }
    if (q.includes('hola') || q.includes('buenas') || q.includes('saludo')) {
      return '¡Hola! Soy el asistente virtual de Uniempleo Unicolombo. Puedo ayudarte con acceso, registro, recuperación de clave, vacantes o registro de empresas.';
    }
    return 'Puedo orientarte sobre cómo ingresar (Estudiante, Egresado o Empresa), cómo registrarte, recuperar tu contraseña o subir tu CV en PDF. ¿Cuál de estos temas necesitas?';
  }

  function handleUserQuestion(text) {
    const clean = text.trim();
    if (!clean) return;
    appendMessage('user', clean);
    setTimeout(() => {
      appendMessage('bot', getBotReply(clean));
    }, 260);
  }

  function togglePanel(forceOpen) {
    const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : !panel.classList.contains('open');
    panel.classList.toggle('open', shouldOpen);
    panel.setAttribute('aria-hidden', String(!shouldOpen));
    fab.setAttribute('aria-expanded', String(shouldOpen));

    if (shouldOpen) {
      if (!initialized) {
        appendMessage('bot', '¡Hola! Bienvenido a Uniempleo de la Fundación Universitaria Colombo Internacional. ¿En qué te puedo ayudar hoy?');
        initialized = true;
      }
      setTimeout(() => input.focus(), 180);
    }
  }

  fab.addEventListener('click', () => togglePanel());
  if (closeBtn) closeBtn.addEventListener('click', () => togglePanel(false));

  // Evitar que presionar Enter dentro del chatbot dispare handleLogin() global
  input.addEventListener('keydown', (e) => {
    e.stopPropagation();
  });

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const text = input.value;
    input.value = '';
    handleUserQuestion(text);
  });

  if (quickContainer) {
    quickContainer.addEventListener('click', (e) => {
      const chip = e.target.closest('.unibot-chip');
      if (!chip) return;
      const question = chip.getAttribute('data-q') || chip.textContent || '';
      handleUserQuestion(question);
    });
  }

  // ── Módulo de Testimonios (carrusel rotativo suave) ──
  const testiBox = document.getElementById('testimonials-box');
  const testiSlide = document.getElementById('testi-slide');
  const testiQuote = document.getElementById('testi-quote');
  const testiAvatar = document.getElementById('testi-avatar');
  const testiName = document.getElementById('testi-name');
  const testiRole = document.getElementById('testi-role');
  const testiDots = document.getElementById('testi-dots');
  const testiPrev = document.getElementById('testi-prev');
  const testiNext = document.getElementById('testi-next');

  if (testiBox && testiSlide && testiQuote && testiAvatar && testiName && testiRole && testiDots) {
    const testimonials = [
      {
        quote: '“Gracias a Uniempleo conseguí mis prácticas profesionales en menos de tres semanas y hoy hago parte del equipo de desarrollo.”',
        avatar: 'LM',
        name: 'Laura Mendoza',
        role: 'Egresada de Ing. de Sistemas · TechCaribe',
      },
      {
        quote: '“Como empresa encontramos practicantes con excelente formación en Cartagena y pudimos gestionar entrevistas y hojas de vida desde un solo lugar.”',
        avatar: 'SH',
        name: 'Sofía Herrera',
        role: 'Talento Humano · Grupo Bolívar Caribe',
      },
      {
        quote: '“El seguimiento en tiempo real de mis postulaciones y el chat directo con las empresas hicieron el proceso súper claro y rápido.”',
        avatar: 'CR',
        name: 'Carlos Ramírez',
        role: 'Estudiante de Administración · Unicolombo',
      },
      {
        quote: '“Subí mi hoja de vida una sola vez y en pocos días recibí dos invitaciones a entrevista para cargos acordes a mi perfil.”',
        avatar: 'MP',
        name: 'Mateo Pérez',
        role: 'Egresado de Contaduría Pública · Analista Jr.',
      },
    ];

    let idx = 0;
    let timer = null;
    let hovered = false;

    testimonials.forEach((_, i) => {
      const dot = document.createElement('button');
      dot.type = 'button';
      dot.className = 'testi-dot' + (i === 0 ? ' active' : '');
      dot.setAttribute('aria-label', `Ver testimonio ${i + 1}`);
      dot.addEventListener('click', () => goTo(i));
      testiDots.appendChild(dot);
    });

    function render(nextIdx) {
      idx = (nextIdx + testimonials.length) % testimonials.length;
      const item = testimonials[idx];
      testiSlide.classList.add('fading');
      setTimeout(() => {
        testiQuote.textContent = item.quote;
        testiAvatar.textContent = item.avatar;
        testiName.textContent = item.name;
        testiRole.textContent = item.role;
        testiDots.querySelectorAll('.testi-dot').forEach((d, i) => {
          d.classList.toggle('active', i === idx);
        });
        testiSlide.classList.remove('fading');
      }, 160);
    }

    function schedule() {
      clearTimeout(timer);
      timer = setTimeout(() => {
        if (!document.hidden && !hovered) render(idx + 1);
        schedule();
      }, 6500);
    }

    function goTo(i) {
      render(i);
      schedule();
    }

    if (testiPrev) testiPrev.addEventListener('click', () => goTo(idx - 1));
    if (testiNext) testiNext.addEventListener('click', () => goTo(idx + 1));
    testiBox.addEventListener('mouseenter', () => { hovered = true; });
    testiBox.addEventListener('mouseleave', () => { hovered = false; });

    schedule();
  }
})();

