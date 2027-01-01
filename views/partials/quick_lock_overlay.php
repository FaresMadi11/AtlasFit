<?php
// views/partials/quick_lock_overlay.php — Pantalla de bloqueo Acceso Rápido (PIN 4 dígitos + Huella + Recuperación)
$qlEmail   = (string)($_SESSION['email'] ?? '');
$qlHasPin  = !empty($xpQuickAccess['has_pin']);
$qlHasBio  = !empty($xpQuickAccess['has_webauthn']);
$qlLogoUrl = APP_URL . '/assets/img/logo-atlas-1080.png?v=' . e($vLogo1080 ?? xpAssetVer('assets/img/logo-atlas-1080.png'));
?>
<style>
html.xp-app-locked body {
  overflow: hidden !important;
  touch-action: manipulation;
}
html.xp-app-locked #xpQuickLockOverlay {
  display: flex !important;
}
#xpQuickLockOverlay {
  display: none;
  position: fixed;
  inset: 0;
  z-index: 2147483000;
  background: radial-gradient(circle at 50% 18%, #11212D 0%, #06141B 58%, #040b10 100%);
  color: #f8fafc;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: max(22px, env(safe-area-inset-top)) 20px max(22px, env(safe-area-inset-bottom));
  overflow-y: auto;
  font-family: 'Inter', system-ui, -apple-system, sans-serif;
  -webkit-user-select: none;
  user-select: none;
}
.xp-ql-wrap {
  width: 100%;
  max-width: 340px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 14px;
}
.xp-ql-logo-box {
  width: 58px;
  height: 58px;
  border-radius: 18px;
  background: rgba(17, 33, 45, 0.85);
  border: 1px solid rgba(155, 168, 171, 0.25);
  display: grid;
  place-items: center;
  box-shadow: 0 10px 26px rgba(0, 0, 0, 0.4);
}
.xp-ql-logo-box img {
  width: 36px;
  height: 36px;
  object-fit: contain;
  display: block;
}
.xp-ql-brand {
  font-size: 0.78rem;
  font-weight: 800;
  letter-spacing: 0.22em;
  color: #CCD0CF;
  text-transform: uppercase;
  margin-top: -2px;
}
.xp-ql-title {
  margin: -6px 0 0;
  font-size: 1.45rem;
  font-weight: 800;
  color: #ffffff;
  letter-spacing: -0.02em;
}
.xp-ql-email {
  margin: -8px 0 2px;
  font-size: 0.82rem;
  color: #9BA8AB;
  word-break: break-all;
  text-align: center;
}
.xp-pin-dots {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 16px;
  margin: 4px 0 2px;
}
.xp-pin-dot {
  width: 15px;
  height: 15px;
  border-radius: 50%;
  border: 2px solid #9BA8AB;
  background: transparent;
  transition: transform 0.14s ease, background 0.14s ease, border-color 0.14s ease;
}
.xp-pin-dot.filled {
  background: #CCD0CF;
  border-color: #CCD0CF;
  transform: scale(1.1);
}
.xp-pin-dots.is-error .xp-pin-dot {
  border-color: #f87171;
  background: rgba(248, 113, 113, 0.2);
}
.xp-pin-dots.is-error .xp-pin-dot.filled {
  background: #f87171;
}
@keyframes xpQlShake {
  0%, 100% { transform: translateX(0); }
  20%, 60% { transform: translateX(-8px); }
  40%, 80% { transform: translateX(8px); }
}
.xp-pin-dots.shake {
  animation: xpQlShake 0.36s ease;
}
.xp-ql-msg {
  min-height: 20px;
  font-size: 0.8rem;
  font-weight: 600;
  color: #9BA8AB;
  text-align: center;
  line-height: 1.35;
}
.xp-ql-msg.is-error {
  color: #f87171;
}
.xp-ql-msg.is-ok {
  color: #4ade80;
}
.xp-ql-pad {
  width: 100%;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
  margin-top: 6px;
}
.xp-ql-key {
  height: 62px;
  border-radius: 18px;
  border: 1px solid #253745;
  background: rgba(17, 33, 45, 0.92);
  color: #ffffff;
  font-size: 1.35rem;
  font-weight: 700;
  font-family: inherit;
  display: grid;
  place-items: center;
  cursor: pointer;
  transition: transform 0.1s ease, background 0.14s ease, border-color 0.14s ease;
  -webkit-tap-highlight-color: transparent;
}
.xp-ql-key:hover {
  background: #182A38;
  border-color: rgba(155, 168, 171, 0.45);
}
.xp-ql-key:active {
  transform: scale(0.95);
  background: #253745;
}
.xp-ql-key.is-muted {
  color: #9BA8AB;
}
.xp-ql-key.is-bio {
  color: #CCD0CF;
  font-size: 1.55rem;
}
.xp-ql-key:disabled {
  opacity: 0.4;
  cursor: default;
}
.xp-ql-pill {
  width: 100%;
  margin-top: 8px;
  height: 50px;
  border: none;
  border-radius: 16px;
  background: #CCD0CF;
  color: #06141B;
  font-size: 0.85rem;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  font-family: inherit;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  cursor: pointer;
  transition: background 0.16s ease, transform 0.12s ease;
  -webkit-tap-highlight-color: transparent;
}
.xp-ql-pill:hover {
  background: #ffffff;
}
.xp-ql-pill:active {
  transform: scale(0.98);
}
.xp-ql-pill:disabled {
  opacity: 0.65;
  cursor: wait;
}
.xp-ql-secondary {
  width: 100%;
  height: 44px;
  border: 1px solid #253745;
  border-radius: 14px;
  background: rgba(17, 33, 45, 0.55);
  color: #CCD0CF;
  font-size: 0.84rem;
  font-weight: 700;
  font-family: inherit;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  cursor: pointer;
  transition: background 0.16s ease, border-color 0.16s ease;
}
.xp-ql-secondary:hover {
  background: #182A38;
  border-color: rgba(155, 168, 171, 0.45);
  color: #ffffff;
}
.xp-ql-link {
  background: none;
  border: none;
  color: #9BA8AB;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
  padding: 4px 10px;
  text-decoration: underline;
  text-underline-offset: 3px;
}
.xp-ql-link:hover {
  color: #ffffff;
}
.xp-ql-rec-card {
  width: 100%;
  background: rgba(17, 33, 45, 0.9);
  border: 1px solid #253745;
  border-radius: 18px;
  padding: 18px 16px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  -webkit-user-select: text;
  user-select: text;
}
.xp-ql-rec-q {
  font-size: 0.86rem;
  font-weight: 700;
  color: #ffffff;
  line-height: 1.4;
  background: rgba(6, 20, 27, 0.65);
  border: 1px solid rgba(155, 168, 171, 0.22);
  border-radius: 12px;
  padding: 10px 12px;
}
.xp-ql-input {
  width: 100%;
  height: 44px;
  border-radius: 12px;
  border: 1px solid #253745;
  background: #06141B;
  color: #ffffff;
  padding: 0 13px;
  font-size: 0.92rem;
  font-family: inherit;
  outline: none;
  box-sizing: border-box;
}
.xp-ql-input:focus {
  border-color: #CCD0CF;
}
.xp-ql-label {
  display: block;
  font-size: 0.74rem;
  font-weight: 700;
  color: #9BA8AB;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin-bottom: 5px;
}
</style>

<div id="xpQuickLockOverlay"
     role="dialog"
     aria-modal="true"
     aria-label="Acceso Rápido Atlas Fit"
     data-has-pin="<?= $qlHasPin ? '1' : '0' ?>"
     data-has-bio="<?= $qlHasBio ? '1' : '0' ?>"
     data-logout-url="<?= e(APP_URL . '/auth/logout') ?>">
  <div class="xp-ql-wrap">
    <div class="xp-ql-logo-box" aria-hidden="true">
      <img src="<?= $qlLogoUrl ?>" alt="Atlas Fit" draggable="false">
    </div>
    <span class="xp-ql-brand">ATLAS FIT</span>
    <h1 class="xp-ql-title">Acceso Rápido</h1>
    <p class="xp-ql-email"><?= e($qlEmail) ?></p>

    <!-- ── Vista principal: PIN + Huella ── -->
    <div id="xpLockPinView" style="width:100%; display:flex; flex-direction:column; align-items:center; gap:10px;">
      <?php if ($qlHasPin): ?>
        <div class="xp-pin-dots" id="xpPinDots" aria-hidden="true">
          <span class="xp-pin-dot"></span>
          <span class="xp-pin-dot"></span>
          <span class="xp-pin-dot"></span>
          <span class="xp-pin-dot"></span>
        </div>
      <?php endif; ?>

      <div class="xp-ql-msg" id="xpLockMsg" role="alert">
        <?= $qlHasPin ? 'Ingresa tu PIN de 4 dígitos' : 'Usa tu huella o Face ID para continuar' ?>
      </div>

      <?php if ($qlHasPin): ?>
        <div class="xp-ql-pad" id="xpLockKeypad" aria-label="Teclado numérico">
          <?php for ($d = 1; $d <= 9; $d++): ?>
            <button type="button" class="xp-ql-key" data-pin-key="<?= $d ?>"><?= $d ?></button>
          <?php endfor; ?>
          <button type="button" class="xp-ql-key is-bio" id="xpKeyBioBtn" aria-label="Desbloquear con huella" <?= $qlHasBio ? '' : 'disabled title="Sin huella vinculada"' ?>>
            <i class="ti ti-fingerprint" aria-hidden="true"></i>
          </button>
          <button type="button" class="xp-ql-key" data-pin-key="0">0</button>
          <button type="button" class="xp-ql-key is-muted" data-pin-action="back" aria-label="Borrar último dígito">
            <i class="ti ti-backspace" aria-hidden="true"></i>
          </button>
        </div>
      <?php endif; ?>

      <button type="button" class="xp-ql-pill" id="xpBtnUnlockBio" <?= $qlHasBio ? '' : 'style="display:none;"' ?>>
        <i class="ti ti-fingerprint" style="font-size:1.25rem;" aria-hidden="true"></i>
        <span>DESBLOQUEAR CON HUELLA</span>
      </button>

      <button type="button" class="xp-ql-secondary" id="xpBtnUseCreds">
        <i class="ti ti-login" aria-hidden="true"></i>
        <span>Colocar credenciales</span>
      </button>

      <?php if ($qlHasPin): ?>
        <button type="button" class="xp-ql-link" id="xpBtnForgotPin">¿Olvidaste tu PIN?</button>
      <?php endif; ?>
    </div>

    <!-- ── Sub-vista: Recuperar PIN por pregunta de seguridad ── -->
    <div id="xpLockRecoveryView" style="display:none; width:100%; flex-direction:column; align-items:center; gap:12px;">
      <div class="xp-ql-rec-card">
        <div id="xpQlRecMsg" class="xp-ql-msg" style="min-height:18px; text-align:left;">Responde tu pregunta de seguridad para crear un nuevo PIN.</div>

        <div id="xpQlRecStep1" style="display:flex; flex-direction:column; gap:10px;">
          <div>
            <span class="xp-ql-label">Pregunta de seguridad</span>
            <div class="xp-ql-rec-q" id="xpQlRecQuestion">Cargando pregunta...</div>
          </div>
          <div>
            <label for="xpQlRecAnswer" class="xp-ql-label">Tu respuesta</label>
            <input type="text" id="xpQlRecAnswer" class="xp-ql-input" placeholder="Escribe tu respuesta" autocomplete="off">
          </div>
          <button type="button" class="xp-ql-pill" id="xpQlRecVerifyBtn" style="margin-top:2px;">Verificar respuesta</button>
        </div>

        <div id="xpQlRecStep2" style="display:none; flex-direction:column; gap:10px;">
          <div>
            <label for="xpQlNewPin" class="xp-ql-label">Nuevo PIN (4 dígitos)</label>
            <input type="password" id="xpQlNewPin" class="xp-ql-input" inputmode="numeric" maxlength="4" pattern="\d{4}" placeholder="••••" autocomplete="new-password">
          </div>
          <div>
            <label for="xpQlConfirmPin" class="xp-ql-label">Confirmar PIN</label>
            <input type="password" id="xpQlConfirmPin" class="xp-ql-input" inputmode="numeric" maxlength="4" pattern="\d{4}" placeholder="••••" autocomplete="new-password">
          </div>
          <button type="button" class="xp-ql-pill" id="xpQlSaveNewPinBtn" style="margin-top:2px;">Guardar nuevo PIN</button>
        </div>
      </div>

      <button type="button" class="xp-ql-link" id="xpBtnBackToLock">Volver al acceso rápido</button>
    </div>
  </div>
</div>
