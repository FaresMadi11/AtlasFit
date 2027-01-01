// assets/js/webauthn.js — Cliente WebAuthn (Huella / Face ID / PIN) para Atlas Fit
(function (window) {
  'use strict';

  const CRED_STORAGE_KEY = 'xp_webauthn_cred_id';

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
    try {
      if (id) localStorage.setItem(CRED_STORAGE_KEY, String(id));
    } catch (_) {}
  }

  function clearLocalCredId() {
    try { localStorage.removeItem(CRED_STORAGE_KEY); } catch (_) {}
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
        ? 'Verificación cancelada o aún no has activado tu huella/PIN en este dispositivo.'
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

  async function listarDispositivos() {
    const res = await apiPost('auth/webauthn-list', {});
    if (!res || !res.ok) {
      throw new Error((res && res.msg) || 'No se pudieron cargar los dispositivos.');
    }
    return Array.isArray(res.dispositivos) ? res.dispositivos : [];
  }

  async function registrarDispositivo() {
    const available = await isPlatformAvailable();
    if (!available) {
      throw new Error(
        !window.isSecureContext
          ? 'Activar huella o PIN requiere abrir Atlas Fit bajo HTTPS.'
          : 'Este dispositivo no tiene huella, Face ID o bloqueo por PIN disponible.'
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
    syncCardsUI(verifyRes.dispositivos);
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
    syncCardsUI(res.dispositivos);
    return res;
  }

  async function iniciarSesion(usuarioOpcional) {
    const available = await isPlatformAvailable();
    if (!available) {
      return {
        ok: false,
        msg: !window.isSecureContext
          ? 'El acceso con huella/PIN requiere conexión segura (HTTPS).'
          : 'Este dispositivo no soporta verificación biométrica o PIN.'
      };
    }

    const localCredId = getLocalCredId();
    const optRes = await apiPost('auth/webauthn-login-options', {
      usuario: String(usuarioOpcional || '').trim(),
      local_cred_id: localCredId
    });
    if (!optRes || !optRes.ok || !optRes.publicKey) {
      return { ok: false, msg: (optRes && optRes.msg) || 'No se pudo iniciar la verificación.' };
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
      title: '<span style="color:#fff;font-size:1.1rem;font-weight:800;"><i class="ti ti-fingerprint" style="color:#CCD0CF;"></i> Acceso con Huella / PIN</span>',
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
    const cards = document.querySelectorAll('.xp-webauthn-card');
    if (!forceRegister) {
      const hasAny = Array.from(cards).some(c => c.classList.contains('is-active'));
      if (hasAny) {
        await abrirGestionModal();
        return;
      }
    }

    const btns = document.querySelectorAll('.xp-webauthn-btn');
    btns.forEach(b => { b.disabled = true; });
    try {
      await registrarDispositivo();
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'success',
          title: '¡Huella / PIN activado!',
          text: 'Ya puedes iniciar sesión en Atlas Fit con la biometría o PIN de este dispositivo.',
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

  function applyCardsState(cards, dispositivos, supported) {
    const count = Array.isArray(dispositivos) ? dispositivos.length : 0;
    const isActive = count > 0;
    cards.forEach(card => {
      const badge = card.querySelector('.xp-webauthn-badge');
      const title = card.querySelector('.xp-webauthn-title');
      const btn = card.querySelector('.xp-webauthn-btn');
      if (!supported) {
        card.style.display = 'none';
        return;
      }
      card.style.display = '';
      card.classList.toggle('is-active', isActive);
      if (badge) {
        badge.classList.toggle('is-active', isActive);
        badge.innerHTML = isActive
          ? `<span class="wa-dot"></span> Activo (${count})`
          : '<span class="wa-dot"></span> Inicio rápido';
      }
      if (title) {
        title.textContent = isActive
          ? 'Acceso con Huella / Face ID / PIN activo'
          : 'Activar acceso con Huella / Face ID / PIN';
      }
      if (btn) {
        btn.innerHTML = isActive
          ? '<i class="ti ti-settings"></i><span>Gestionar</span>'
          : '<i class="ti ti-fingerprint"></i><span>Activar</span>';
      }
    });
  }

  async function syncCardsUI(preloadedList) {
    const cards = document.querySelectorAll('.xp-webauthn-card');
    if (!cards.length) return;

    const available = await isPlatformAvailable();
    if (!available) {
      applyCardsState(cards, [], false);
      return;
    }

    if (Array.isArray(preloadedList)) {
      applyCardsState(cards, preloadedList, true);
      return;
    }

    try {
      const list = await listarDispositivos();
      const localId = getLocalCredId();
      if (localId && !list.some(d => d.credential_id === localId)) {
        clearLocalCredId();
      }
      applyCardsState(cards, list, true);
    } catch (_) {
      applyCardsState(cards, [], true);
    }
  }

  const api = {
    isSupported,
    isPlatformAvailable,
    registrarDispositivo,
    eliminarDispositivo,
    listarDispositivos,
    iniciarSesion,
    abrirGestionModal,
    handleCardAction,
    syncCardsUI,
    getLocalCredId,
    clearLocalCredId
  };

  window.XpWebAuthn = api;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => syncCardsUI());
  } else {
    syncCardsUI();
  }
})(window);
