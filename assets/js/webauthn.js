// assets/js/webauthn.js — Acceso Rápido: WebAuthn (Huella / Face ID) + PIN de 4 dígitos
(function (window) {
  'use strict';

  const CRED_STORAGE_KEY = 'xp_webauthn_cred_id';
  const TAB_UNLOCK_KEY   = 'xp_lock_unlocked';

  function baseUrl() {
    const raw = (typeof window.APP === 'string' && window.APP)
      ? window.APP
      : (window.location.origin + window.location.pathname.replace(/\/(auth|admin|entrenador|cliente)\/.*$/i, ''));
    return raw.replace(/\/+$/, '');
  }

  function isSupported() {
    return (
      typeof window.PublicKeyCredential !== 'undefined' &&
      !!(navigator.credentials && navigator.credentials.create && navigator.credentials.get) &&
      !!window.isSecureContext
    );
  }

  async function isPlatformAvailable() {
    if (!isSupported()) return false;
    try {
      if (typeof window.PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable === 'function') {
        return await window.PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
      }
      return true;
    } catch (_) {
      return false;
    }
  }

  function b64uToBuf(str) {
    const norm = String(str || '').replace(/-/g, '+').replace(/_/g, '/');
    const pad = norm.length % 4;
    const padded = pad ? norm + '='.repeat(4 - pad) : norm;
    const bin = atob(padded);
    const bytes = new Uint8Array(bin.length);
    for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i);
    return bytes.buffer;
  }

  function bufToB64u(buf) {
    const bytes = new Uint8Array(buf);
    let bin = '';
    for (let i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
    return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
  }

  function getLocalCredId() {
    try { return localStorage.getItem(CRED_STORAGE_KEY) || ''; } catch (_) { return ''; }
  }

  function setLocalCredId(id) {
    try { if (id) localStorage.setItem(CRED_STORAGE_KEY, String(id)); } catch (_) {}
  }

  function clearLocalCredId() {
    try { localStorage.removeItem(CRED_STORAGE_KEY); } catch (_) {}
  }

  function markTabUnlocked() {
    try {
      if (window.XP_AUTH_UID) sessionStorage.setItem(TAB_UNLOCK_KEY, String(window.XP_AUTH_UID));
      localStorage.setItem('xp_last_activity_ts', String(Date.now()));
    } catch (_) {}
    document.documentElement.classList.remove('xp-app-locked');
  }

  function clearTabUnlocked() {
    try { sessionStorage.removeItem(TAB_UNLOCK_KEY); } catch (_) {}
  }

  async function apiPost(endpoint, payload) {
    const url = encodeURI(decodeURI(baseUrl()) + '/' + endpoint.replace(/^\/+/, ''));
    const body = Object.assign({ csrf_token: window.CSRF || '' }, payload || {});
    const res = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': window.CSRF || ''
      },
      body: JSON.stringify(body)
    });
    const text = await res.text();
    let json = null;
    try {
      json = JSON.parse(text);
    } catch (_) {
      throw new Error('Respuesta inválida del servidor (' + res.status + ').');
    }
    return json;
  }

  function formatFriendlyError(err, mode) {
    if (!err) return 'No se pudo completar la verificación.';
    const name = err.name || '';
    if (name === 'NotAllowedError') {
      return mode === 'login'
        ? 'No se encontró una huella vinculada en este dispositivo o cancelaste la verificación.'
        : 'Operación cancelada o no autorizada por el dispositivo.';
    }
    if (name === 'InvalidStateError') {
      return 'Este dispositivo ya está vinculado a tu cuenta.';
    }
    if (name === 'NotSupportedError') {
      return 'Tu navegador o dispositivo no soporta este tipo de verificación.';
    }
    if (name === 'SecurityError') {
      return 'Esta función requiere conexión segura (HTTPS).';
    }
    return err.message || 'No se pudo completar la verificación biométrica.';
  }

  // ── API WebAuthn & PIN ──

  async function listarEstado() {
    const res = await apiPost('auth/webauthn-list', {});
    if (!res || !res.ok) {
      throw new Error((res && res.msg) || 'No se pudo consultar el estado de seguridad.');
    }
    return {
      dispositivos: Array.isArray(res.dispositivos) ? res.dispositivos : [],
      has_pin: !!res.has_pin
    };
  }

  async function listarDispositivos() {
    const st = await listarEstado();
    return st.dispositivos;
  }

  function notifySwClearUserCache() {
    if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
      try { navigator.serviceWorker.controller.postMessage({ type: 'CLEAR_USER_CACHE' }); } catch (_) {}
    }
  }

  async function guardarPin(pin, confirmar) {
    const res = await apiPost('auth/pin-save', { pin: String(pin), confirmar_pin: String(confirmar) });
    if (!res || !res.ok) {
      throw new Error((res && res.msg) || 'No se pudo guardar el PIN.');
    }
    markTabUnlocked();
    notifySwClearUserCache();
    syncCardsUI();
    return res;
  }

  async function eliminarPin() {
    const res = await apiPost('auth/pin-delete', {});
    if (!res || !res.ok) {
      throw new Error((res && res.msg) || 'No se pudo desactivar el PIN.');
    }
    notifySwClearUserCache();
    syncCardsUI();
    return res;
  }

  async function verificarPin(pin) {
    return await apiPost('auth/pin-verify', { pin: String(pin) });
  }

  async function obtenerPreguntaSeguridad() {
    return await apiPost('auth/pin-recovery-question', {});
  }

  async function verificarRespuestaSeguridad(respuesta) {
    return await apiPost('auth/pin-recovery-verify', { respuesta: String(respuesta || '') });
  }

  async function restablecerPin(nuevoPin, confirmarPin) {
    return await apiPost('auth/pin-recovery-reset', {
      nuevo_pin: String(nuevoPin),
      confirmar_pin: String(confirmarPin)
    });
  }

  async function registrarDispositivo() {
    const available = await isPlatformAvailable();
    if (!available) {
      throw new Error(
        !window.isSecureContext
          ? 'Activar huella o Face ID requiere abrir Atlas Fit bajo HTTPS.'
          : 'Este dispositivo no tiene huella o Face ID disponible.'
      );
    }

    const optRes = await apiPost('auth/webauthn-reg-options', {});
    if (!optRes || !optRes.ok || !optRes.publicKey) {
      throw new Error((optRes && optRes.msg) || 'No se pudo iniciar el registro.');
    }

    const pk = optRes.publicKey;
    const publicKey = Object.assign({}, pk, {
      challenge: b64uToBuf(pk.challenge),
      user: Object.assign({}, pk.user, { id: b64uToBuf(pk.user.id) }),
      excludeCredentials: Array.isArray(pk.excludeCredentials)
        ? pk.excludeCredentials.map(c => Object.assign({}, c, { id: b64uToBuf(c.id) }))
        : []
    });

    let cred = null;
    try {
      cred = await navigator.credentials.create({ publicKey });
    } catch (err) {
      throw new Error(formatFriendlyError(err, 'register'));
    }
    if (!cred) {
      throw new Error('No se recibió ninguna credencial del dispositivo.');
    }

    const verifyRes = await apiPost('auth/webauthn-reg-verify', {
      clientDataJSON: bufToB64u(cred.response.clientDataJSON),
      attestationObject: bufToB64u(cred.response.attestationObject)
    });
    if (!verifyRes || !verifyRes.ok) {
      throw new Error((verifyRes && verifyRes.msg) || 'No se pudo guardar el dispositivo.');
    }

    if (verifyRes.credential_id) {
      setLocalCredId(verifyRes.credential_id);
    }
    markTabUnlocked();
    notifySwClearUserCache();
    syncCardsUI();
    return verifyRes;
  }

  async function eliminarDispositivo(id, credIdOptional) {
    const res = await apiPost('auth/webauthn-delete', { id: Number(id) });
    if (!res || !res.ok) {
      throw new Error((res && res.msg) || 'No se pudo eliminar el dispositivo.');
    }
    if (credIdOptional && getLocalCredId() === credIdOptional) {
      clearLocalCredId();
    }
    notifySwClearUserCache();
    syncCardsUI();
    return res;
  }

  async function iniciarSesion(usuarioOpcional) {
    const available = await isPlatformAvailable();
    if (!available) {
      return {
        ok: false,
        msg: !window.isSecureContext
          ? 'El acceso con huella/PIN requiere conexión segura (HTTPS).'
          : 'Este dispositivo no soporta verificación biométrica.'
      };
    }

    const localCredId = getLocalCredId();
    const userStr = String(usuarioOpcional || '').trim();
    const optRes = await apiPost('auth/webauthn-login-options', {
      usuario: userStr,
      local_cred_id: localCredId
    });
    if (!optRes || !optRes.ok || !optRes.publicKey) {
      return { ok: false, msg: (optRes && optRes.msg) || 'No se pudo iniciar la verificación.' };
    }

    // Evita disparar el diálogo vacío de Android ("No hay llaves de acceso disponibles")
    if (optRes.has_known_cred === false) {
      return {
        ok: false,
        msg: 'Aún no has activado tu huella en este dispositivo. Inicia sesión con tu contraseña o Google y actívala en Perfil / Configuración.'
      };
    }

    const pk = optRes.publicKey;
    const publicKey = Object.assign({}, pk, {
      challenge: b64uToBuf(pk.challenge),
      allowCredentials: Array.isArray(pk.allowCredentials)
        ? pk.allowCredentials.map(c => Object.assign({}, c, { id: b64uToBuf(c.id) }))
        : []
    });

    let assertion = null;
    try {
      assertion = await navigator.credentials.get({ publicKey });
    } catch (err) {
      return { ok: false, cancelled: err && err.name === 'NotAllowedError', msg: formatFriendlyError(err, 'login') };
    }
    if (!assertion) {
      return { ok: false, msg: 'No se recibió respuesta del dispositivo.' };
    }

    const credId = bufToB64u(assertion.rawId);
    const verifyRes = await apiPost('auth/webauthn-login-verify', {
      id: credId,
      clientDataJSON: bufToB64u(assertion.response.clientDataJSON),
      authenticatorData: bufToB64u(assertion.response.authenticatorData),
      signature: bufToB64u(assertion.response.signature)
    });

    if (verifyRes && verifyRes.ok) {
      setLocalCredId(credId);
    } else if (verifyRes && verifyRes.revoked && localCredId === credId) {
      clearLocalCredId();
    }
    return verifyRes;
  }

  async function desbloquearConHuella() {
    const available = await isPlatformAvailable();
    if (!available) {
      return { ok: false, msg: 'Huella no disponible en este dispositivo. Usa tu PIN.' };
    }

    const optRes = await apiPost('auth/webauthn-unlock-options', {});
    if (!optRes || !optRes.ok || !optRes.publicKey) {
      return { ok: false, msg: (optRes && optRes.msg) || 'No se pudo verificar tu huella. Intenta con tu PIN.' };
    }

    const pk = optRes.publicKey;
    const publicKey = Object.assign({}, pk, {
      challenge: b64uToBuf(pk.challenge),
      allowCredentials: Array.isArray(pk.allowCredentials)
        ? pk.allowCredentials.map(c => Object.assign({}, c, { id: b64uToBuf(c.id) }))
        : []
    });

    let assertion = null;
    try {
      assertion = await navigator.credentials.get({ publicKey });
    } catch (err) {
      return { ok: false, msg: 'No se pudo verificar tu huella. Intenta con tu PIN.' };
    }
    if (!assertion) {
      return { ok: false, msg: 'No se pudo verificar tu huella. Intenta con tu PIN.' };
    }

    const credId = bufToB64u(assertion.rawId);
    const verifyRes = await apiPost('auth/webauthn-unlock-verify', {
      id: credId,
      clientDataJSON: bufToB64u(assertion.response.clientDataJSON),
      authenticatorData: bufToB64u(assertion.response.authenticatorData),
      signature: bufToB64u(assertion.response.signature)
    });

    if (verifyRes && verifyRes.ok) {
      setLocalCredId(credId);
      markTabUnlocked();
    }
    return verifyRes;
  }

  // ── Modales de configuración (Perfil / Configuración) ──

  function escapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, s => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[s]));
  }

  function formatFechaCorta(sqlDt) {
    if (!sqlDt) return 'Sin usar aún';
    const d = new Date(String(sqlDt).replace(' ', 'T'));
    if (isNaN(d.getTime())) return String(sqlDt);
    return d.toLocaleDateString('es', { day: '2-digit', month: 'short', year: 'numeric' });
  }

  async function abrirConfigurarPinModal() {
    if (typeof Swal === 'undefined') return;
    let hasPin = false;
    try {
      const st = await listarEstado();
      hasPin = st.has_pin;
    } catch (_) {}

    const result = await Swal.fire({
      title: `<span style="color:#fff;font-size:1.1rem;font-weight:800;"><i class="ti ti-dialpad" style="color:#CCD0CF;"></i> ${hasPin ? 'Cambiar PIN (4 dígitos)' : 'Configurar PIN (4 dígitos)'}</span>`,
      html: `
        <div style="display:flex;flex-direction:column;gap:10px;text-align:left;margin-top:8px;">
          <div>
            <label style="display:block;font-size:0.74rem;color:#9BA8AB;font-weight:700;margin-bottom:4px;text-transform:uppercase;">PIN de 4 dígitos</label>
            <input id="swalPinVal" type="password" inputmode="numeric" maxlength="4" pattern="\\d{4}" placeholder="••••"
              style="width:100%;height:44px;border-radius:12px;border:1px solid #253745;background:#06141B;color:#fff;padding:0 12px;font-size:1.05rem;letter-spacing:0.35em;text-align:center;box-sizing:border-box;">
          </div>
          <div>
            <label style="display:block;font-size:0.74rem;color:#9BA8AB;font-weight:700;margin-bottom:4px;text-transform:uppercase;">Confirmar PIN</label>
            <input id="swalPinConfirm" type="password" inputmode="numeric" maxlength="4" pattern="\\d{4}" placeholder="••••"
              style="width:100%;height:44px;border-radius:12px;border:1px solid #253745;background:#06141B;color:#fff;padding:0 12px;font-size:1.05rem;letter-spacing:0.35em;text-align:center;box-sizing:border-box;">
          </div>
          <p style="margin:4px 0 0;font-size:0.74rem;color:#9BA8AB;line-height:1.35;">
            El PIN se guarda cifrado en el servidor. Si lo olvidas podrás restablecerlo con tu pregunta de seguridad.
          </p>
        </div>`,
      showCancelButton: true,
      showDenyButton: hasPin,
      confirmButtonText: 'Guardar PIN',
      denyButtonText: 'Desactivar PIN',
      cancelButtonText: 'Cancelar',
      confirmButtonColor: '#253745',
      denyButtonColor: '#7f1d1d',
      cancelButtonColor: '#1f2937',
      background: '#11212D',
      color: '#fff',
      reverseButtons: true,
      preConfirm: () => {
        const p1 = (document.getElementById('swalPinVal')?.value || '').trim();
        const p2 = (document.getElementById('swalPinConfirm')?.value || '').trim();
        if (!/^\d{4}$/.test(p1)) {
          Swal.showValidationMessage('Ingresa exactamente 4 dígitos numéricos.');
          return false;
        }
        if (p1 !== p2) {
          Swal.showValidationMessage('Los PIN ingresados no coinciden.');
          return false;
        }
        return { p1, p2 };
      }
    });

    try {
      if (result.isConfirmed && result.value) {
        await guardarPin(result.value.p1, result.value.p2);
        Swal.fire({
          icon: 'success',
          title: '¡PIN guardado!',
          text: 'Al abrir Atlas Fit con sesión iniciada se solicitará tu PIN.',
          confirmButtonColor: '#253745',
          background: '#11212D',
          color: '#fff'
        });
      } else if (result.isDenied) {
        await eliminarPin();
        Swal.fire({
          icon: 'info',
          title: 'PIN desactivado',
          confirmButtonColor: '#253745',
          background: '#11212D',
          color: '#fff'
        });
      }
    } catch (err) {
      Swal.fire({ icon: 'error', title: 'Error', text: err.message, background: '#11212D', color: '#fff' });
    }
  }

  async function abrirGestionModal() {
    let dispositivos = [];
    try {
      dispositivos = await listarDispositivos();
    } catch (err) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({ icon: 'error', title: 'Error', text: err.message, background: '#11212D', color: '#fff' });
      }
      return;
    }

    const localId = getLocalCredId();
    const listHtml = dispositivos.length === 0
      ? '<div style="padding:16px;text-align:center;color:#9BA8AB;font-size:0.85rem;">No tienes dispositivos vinculados todavía.</div>'
      : dispositivos.map(d => {
          const esEste = localId && d.credential_id === localId;
          const badge = esEste
            ? ' <span style="font-size:0.68rem;font-weight:700;padding:2px 7px;border-radius:999px;background:rgba(34,197,94,0.18);color:#4ade80;border:1px solid rgba(34,197,94,0.35);">Este equipo</span>'
            : '';
          return `
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 12px;border-radius:12px;background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);">
              <div style="text-align:left;min-width:0;">
                <div style="font-size:0.86rem;font-weight:700;color:#fff;">${escapeHtml(d.dispositivo)}${badge}</div>
                <div style="font-size:0.74rem;color:#9BA8AB;margin-top:2px;">Último uso: ${escapeHtml(formatFechaCorta(d.ultimo_uso || d.creado_en))}</div>
              </div>
              <button type="button" class="xp-wa-del-btn" data-id="${Number(d.id)}" data-cred="${escapeHtml(d.credential_id)}" style="border:1px solid rgba(239,68,68,0.4);background:rgba(239,68,68,0.14);color:#fca5a5;border-radius:9px;padding:6px 10px;font-size:0.76rem;font-weight:700;cursor:pointer;flex-shrink:0;">
                <i class="ti ti-trash"></i> Quitar
              </button>
            </div>`;
        }).join('');

    if (typeof Swal === 'undefined') return;

    const result = await Swal.fire({
      title: '<span style="color:#fff;font-size:1.1rem;font-weight:800;"><i class="ti ti-fingerprint" style="color:#CCD0CF;"></i> Huella / Face ID</span>',
      html: `
        <div style="display:flex;flex-direction:column;gap:8px;margin-top:8px;">
          ${listHtml}
        </div>
        <p style="font-size:0.75rem;color:#9BA8AB;margin:12px 0 0;line-height:1.4;text-align:center;">
          Tus huellas o Face ID nunca salen de tu teléfono. Solo se guarda una llave pública criptográfica.
        </p>`,
      showCancelButton: true,
      confirmButtonText: '<i class="ti ti-plus"></i> Vincular este dispositivo',
      cancelButtonText: 'Cerrar',
      confirmButtonColor: '#253745',
      cancelButtonColor: '#1f2937',
      background: '#11212D',
      color: '#fff',
      reverseButtons: true,
      didOpen: (popup) => {
        popup.querySelectorAll('.xp-wa-del-btn').forEach(btn => {
          btn.addEventListener('click', async () => {
            btn.disabled = true;
            try {
              await eliminarDispositivo(btn.dataset.id, btn.dataset.cred);
              Swal.close();
              abrirGestionModal();
            } catch (err) {
              btn.disabled = false;
              Swal.showValidationMessage(err.message);
            }
          });
        });
      }
    });

    if (result.isConfirmed) {
      await handleCardAction(true);
    }
  }

  async function handleCardAction(forceRegister) {
    if (!forceRegister) {
      try {
        const list = await listarDispositivos();
        if (list.length > 0) {
          await abrirGestionModal();
          return;
        }
      } catch (_) {}
    }

    const btns = document.querySelectorAll('.xp-qa-bio-btn');
    btns.forEach(b => { b.disabled = true; });
    try {
      await registrarDispositivo();
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'success',
          title: '¡Huella activada!',
          text: 'Ya puedes desbloquear e iniciar sesión con tu huella o Face ID en este dispositivo.',
          confirmButtonColor: '#253745',
          background: '#11212D',
          color: '#fff'
        });
      }
    } catch (err) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'warning',
          title: 'No se pudo activar',
          text: err.message,
          confirmButtonColor: '#253745',
          background: '#11212D',
          color: '#fff'
        });
      } else {
        alert(err.message);
      }
    } finally {
      btns.forEach(b => { b.disabled = false; });
    }
  }

  async function syncCardsUI() {
    const cards = document.querySelectorAll('.xp-webauthn-card');
    if (!cards.length) return;

    const bioSupported = await isPlatformAvailable();
    let state = { dispositivos: [], has_pin: false };
    try {
      state = await listarEstado();
    } catch (_) {}

    const bioCount = state.dispositivos.length;
    const isActive = state.has_pin || bioCount > 0;
    const localId = getLocalCredId();
    if (localId && !state.dispositivos.some(d => d.credential_id === localId)) {
      clearLocalCredId();
    }

    cards.forEach(card => {
      card.classList.toggle('is-active', isActive);
      const badge = card.querySelector('.xp-webauthn-badge');
      const pinBtn = card.querySelector('.xp-qa-pin-btn');
      const bioBtn = card.querySelector('.xp-qa-bio-btn');
      if (badge) {
        badge.classList.toggle('is-active', isActive);
        const parts = [];
        if (state.has_pin) parts.push('PIN');
        if (bioCount > 0) parts.push('Huella (' + bioCount + ')');
        badge.innerHTML = parts.length
          ? `<span class="wa-dot"></span> Activo: ${parts.join(' · ')}`
          : '<span class="wa-dot"></span> Acceso Rápido';
      }
      if (pinBtn) {
        pinBtn.innerHTML = state.has_pin
          ? '<i class="ti ti-dialpad"></i><span>Cambiar PIN</span>'
          : '<i class="ti ti-dialpad"></i><span>Configurar PIN</span>';
      }
      if (bioBtn) {
        bioBtn.style.display = bioSupported ? 'inline-flex' : 'none';
        bioBtn.innerHTML = bioCount > 0
          ? '<i class="ti ti-fingerprint"></i><span>Gestionar Huella</span>'
          : '<i class="ti ti-fingerprint"></i><span>Activar Huella</span>';
      }
    });
  }

  // ── Controlador del overlay Acceso Rápido (#xpQuickLockOverlay) ──

  function initQuickLockOverlay() {
    const overlay = document.getElementById('xpQuickLockOverlay');
    if (!overlay) return;

    const pinView   = document.getElementById('xpLockPinView');
    const recView   = document.getElementById('xpLockRecoveryView');
    const dotsWrap  = document.getElementById('xpPinDots');
    const dotEls    = dotsWrap ? Array.from(dotsWrap.querySelectorAll('.xp-pin-dot')) : [];
    const msgEl     = document.getElementById('xpLockMsg');
    const btnBio    = document.getElementById('xpBtnUnlockBio');
    const keyBioBtn = document.getElementById('xpKeyBioBtn');
    const btnCreds  = document.getElementById('xpBtnUseCreds');
    const btnForgot = document.getElementById('xpBtnForgotPin');
    const btnBack   = document.getElementById('xpBtnBackToLock');

    const recMsg    = document.getElementById('xpQlRecMsg');
    const recStep1  = document.getElementById('xpQlRecStep1');
    const recStep2  = document.getElementById('xpQlRecStep2');
    const recQEl    = document.getElementById('xpQlRecQuestion');
    const recAnsEl  = document.getElementById('xpQlRecAnswer');
    const recVerBtn = document.getElementById('xpQlRecVerifyBtn');
    const newPinEl  = document.getElementById('xpQlNewPin');
    const cnfPinEl  = document.getElementById('xpQlConfirmPin');
    const savePinBtn = document.getElementById('xpQlSaveNewPinBtn');

    let pinBuffer = '';
    let busy = false;
    let inRecovery = false;

    function setMsg(text, kind) {
      if (!msgEl) return;
      msgEl.textContent = text || '';
      msgEl.className = 'xp-ql-msg' + (kind === 'error' ? ' is-error' : (kind === 'ok' ? ' is-ok' : ''));
    }

    function setRecMsg(text, kind) {
      if (!recMsg) return;
      recMsg.textContent = text || '';
      recMsg.className = 'xp-ql-msg' + (kind === 'error' ? ' is-error' : (kind === 'ok' ? ' is-ok' : ''));
    }

    function renderDots() {
      dotEls.forEach((dot, idx) => {
        dot.classList.toggle('filled', idx < pinBuffer.length);
      });
    }

    function shakeError(msg) {
      if (dotsWrap) {
        dotsWrap.classList.add('is-error', 'shake');
        setTimeout(() => dotsWrap.classList.remove('shake'), 400);
        setTimeout(() => {
          dotsWrap.classList.remove('is-error');
          pinBuffer = '';
          renderDots();
        }, 420);
      } else {
        pinBuffer = '';
      }
      setMsg(msg, 'error');
    }

    async function submitPin() {
      if (busy || pinBuffer.length !== 4) return;
      busy = true;
      setMsg('Verificando PIN...', '');
      try {
        const res = await verificarPin(pinBuffer);
        if (res && res.ok) {
          setMsg('Acceso concedido', 'ok');
          setTimeout(() => markTabUnlocked(), 120);
        } else {
          shakeError((res && res.msg) || 'PIN incorrecto.');
        }
      } catch (err) {
        shakeError(err.message || 'Error al verificar tu PIN.');
      } finally {
        busy = false;
      }
    }

    function pushDigit(d) {
      if (busy || inRecovery || !dotsWrap) return;
      if (pinBuffer.length >= 4) return;
      pinBuffer += d;
      renderDots();
      if (pinBuffer.length === 4) {
        submitPin();
      }
    }

    function popDigit() {
      if (busy || inRecovery || !dotsWrap || !pinBuffer.length) return;
      pinBuffer = pinBuffer.slice(0, -1);
      dotsWrap.classList.remove('is-error');
      renderDots();
    }

    overlay.querySelectorAll('[data-pin-key]').forEach(btn => {
      btn.addEventListener('click', () => pushDigit(String(btn.dataset.pinKey || '')));
    });
    const backBtn = overlay.querySelector('[data-pin-action="back"]');
    if (backBtn) backBtn.addEventListener('click', popDigit);

    async function triggerBioUnlock() {
      if (busy) return;
      busy = true;
      if (btnBio) btnBio.disabled = true;
      setMsg('Esperando huella...', '');
      try {
        const res = await desbloquearConHuella();
        if (res && res.ok) {
          setMsg('Acceso concedido', 'ok');
        } else {
          setMsg((res && res.msg) || 'No se pudo verificar tu huella. Intenta con tu PIN.', 'error');
        }
      } catch (_) {
        setMsg('No se pudo verificar tu huella. Intenta con tu PIN.', 'error');
      } finally {
        busy = false;
        if (btnBio) btnBio.disabled = false;
      }
    }

    if (btnBio) btnBio.addEventListener('click', triggerBioUnlock);
    if (keyBioBtn && !keyBioBtn.disabled) keyBioBtn.addEventListener('click', triggerBioUnlock);

    if (btnCreds) {
      btnCreds.addEventListener('click', () => {
        clearTabUnlocked();
        window.location.href = overlay.dataset.logoutUrl || (baseUrl() + '/auth/logout');
      });
    }

    if (btnForgot) {
      btnForgot.addEventListener('click', async () => {
        inRecovery = true;
        if (pinView) pinView.style.display = 'none';
        if (recView) recView.style.display = 'flex';
        if (recStep1) recStep1.style.display = 'flex';
        if (recStep2) recStep2.style.display = 'none';
        if (recAnsEl) recAnsEl.value = '';
        if (newPinEl) newPinEl.value = '';
        if (cnfPinEl) cnfPinEl.value = '';
        setRecMsg('Cargando tu pregunta de seguridad...', '');
        if (recQEl) recQEl.textContent = 'Cargando...';

        try {
          const res = await obtenerPreguntaSeguridad();
          if (res && res.ok && res.pregunta) {
            if (recQEl) recQEl.textContent = res.pregunta;
            setRecMsg('Responde tu pregunta de seguridad para crear un nuevo PIN.', '');
            setTimeout(() => recAnsEl && recAnsEl.focus(), 80);
          } else {
            if (recQEl) recQEl.textContent = 'Sin pregunta configurada';
            setRecMsg((res && res.msg) || 'Usa "Colocar credenciales" para ingresar con tu contraseña.', 'error');
            if (recVerBtn) recVerBtn.disabled = true;
          }
        } catch (err) {
          setRecMsg(err.message || 'No se pudo cargar tu pregunta de seguridad.', 'error');
        }
      });
    }

    if (btnBack) {
      btnBack.addEventListener('click', () => {
        inRecovery = false;
        if (recView) recView.style.display = 'none';
        if (pinView) pinView.style.display = 'flex';
        if (recVerBtn) recVerBtn.disabled = false;
        pinBuffer = '';
        renderDots();
        setMsg(overlay.dataset.hasPin === '1' ? 'Ingresa tu PIN de 4 dígitos' : 'Usa tu huella o Face ID para continuar', '');
      });
    }

    if (recVerBtn) {
      recVerBtn.addEventListener('click', async () => {
        const ans = (recAnsEl ? recAnsEl.value : '').trim();
        if (ans.length < 2) {
          setRecMsg('Escribe tu respuesta de seguridad.', 'error');
          return;
        }
        recVerBtn.disabled = true;
        setRecMsg('Verificando respuesta...', '');
        try {
          const res = await verificarRespuestaSeguridad(ans);
          if (res && res.ok) {
            if (recStep1) recStep1.style.display = 'none';
            if (recStep2) recStep2.style.display = 'flex';
            setRecMsg('Respuesta verificada. Establece tu nuevo PIN.', 'ok');
            setTimeout(() => newPinEl && newPinEl.focus(), 80);
          } else {
            setRecMsg((res && res.msg) || 'Respuesta incorrecta.', 'error');
          }
        } catch (err) {
          setRecMsg(err.message || 'Error al verificar respuesta.', 'error');
        } finally {
          recVerBtn.disabled = false;
        }
      });
    }

    if (savePinBtn) {
      savePinBtn.addEventListener('click', async () => {
        const p1 = (newPinEl ? newPinEl.value : '').trim();
        const p2 = (cnfPinEl ? cnfPinEl.value : '').trim();
        if (!/^\d{4}$/.test(p1)) {
          setRecMsg('El nuevo PIN debe tener exactamente 4 dígitos.', 'error');
          return;
        }
        if (p1 !== p2) {
          setRecMsg('Los PIN no coinciden.', 'error');
          return;
        }
        savePinBtn.disabled = true;
        setRecMsg('Guardando nuevo PIN...', '');
        try {
          const res = await restablecerPin(p1, p2);
          if (res && res.ok) {
            setRecMsg('¡Nuevo PIN guardado! Entrando...', 'ok');
            inRecovery = false;
            setTimeout(() => markTabUnlocked(), 250);
          } else {
            setRecMsg((res && res.msg) || 'No se pudo guardar el nuevo PIN.', 'error');
          }
        } catch (err) {
          setRecMsg(err.message || 'Error al guardar el nuevo PIN.', 'error');
        } finally {
          savePinBtn.disabled = false;
        }
      });
    }

    // Teclado físico (solo cuando NO estamos en recuperación para no interferir con los inputs)
    document.addEventListener('keydown', (e) => {
      if (!document.documentElement.classList.contains('xp-app-locked') || inRecovery) return;
      if (/^[0-9]$/.test(e.key)) {
        e.preventDefault();
        pushDigit(e.key);
      } else if (e.key === 'Backspace') {
        e.preventDefault();
        popDigit();
      }
    });
  }

  const api = {
    isSupported,
    isPlatformAvailable,
    registrarDispositivo,
    eliminarDispositivo,
    listarDispositivos,
    guardarPin,
    eliminarPin,
    verificarPin,
    iniciarSesion,
    desbloquearConHuella,
    abrirConfigurarPinModal,
    abrirGestionModal,
    handleCardAction,
    syncCardsUI,
    getLocalCredId,
    clearLocalCredId,
    clearTabUnlocked
  };

  window.XpWebAuthn = api;

  function boot() {
    syncCardsUI();
    initQuickLockOverlay();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})(window);
