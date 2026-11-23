(function () {
  'use strict';

  // ── ZONA 1 + ZONA 2: Efecto 3D parallax entre el fondo Unicolombo y el estudiante ──
  const heroPanel = document.getElementById('hero-3d-panel');
  const campusBg = document.getElementById('campus-bg-layer');
  const studentFigure = document.getElementById('student-3d-figure');
  const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (heroPanel && campusBg && studentFigure && !prefersReducedMotion) {
    let rafId = null;

    heroPanel.addEventListener('mousemove', (e) => {
      const rect = heroPanel.getBoundingClientRect();
      const nx = ((e.clientX - rect.left) / rect.width) * 2 - 1; // -1 a 1
      const ny = ((e.clientY - rect.top) / rect.height) * 2 - 1; // -1 a 1

      if (rafId) cancelAnimationFrame(rafId);
      rafId = requestAnimationFrame(() => {
        studentFigure.style.animation = 'none';
        campusBg.style.transform = `translate3d(${(-nx * 10).toFixed(2)}px, ${(-ny * 8).toFixed(2)}px, -40px) scale(1.08)`;
        studentFigure.style.transform =
          `translate3d(${(nx * 16).toFixed(2)}px, ${(ny * 10).toFixed(2)}px, 48px) rotateY(${(nx * 7).toFixed(2)}deg) rotateX(${(-ny * 5).toFixed(2)}deg)`;
      });
    });

    heroPanel.addEventListener('mouseleave', () => {
      if (rafId) cancelAnimationFrame(rafId);
      campusBg.style.transform = 'translate3d(0, 0, -40px) scale(1.07)';
      studentFigure.style.transform = 'translate3d(0, 0, 42px) rotateY(0deg) rotateX(0deg)';
      setTimeout(() => {
        studentFigure.style.animation = '';
      }, 240);
    });
  }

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
      return 'Si eres egresado de Unicolombo, selecciona la pestaña "Egresado" e inicia sesión con tu número de cédula (o haz clic en "Gmail" para usar tu correo registrado).';
    }
    if (q.includes('estudiante') || q.includes('codigo') || q.includes('ingreso') || q.includes('entrar') || q.includes('iniciar')) {
      return 'Para ingresar selecciona tu rol arriba: Estudiante (código institucional), Egresado (cédula) o Empresa (NIT). También puedes entrar con tu correo pulsando el botón "Gmail".';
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
})();

