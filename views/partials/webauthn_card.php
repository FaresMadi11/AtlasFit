<?php
// views/partials/webauthn_card.php — Tarjeta Bento reutilizable para configurar PIN (4 dígitos) y Huella / Face ID
// Usa clases .xp-webauthn-* propias para nunca colisionar con .xp-pwa-install-card de pwa-sync.js
?>
<style>
.xp-webauthn-card {
  background: linear-gradient(135deg, rgba(17, 33, 45, 0.92) 0%, rgba(12, 22, 30, 0.96) 100%);
  border: 1px solid rgba(155, 168, 171, 0.25);
  border-radius: 20px;
  padding: 20px 22px;
  margin-bottom: 22px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  box-shadow: 0 10px 28px rgba(0, 0, 0, 0.34), inset 0 1px 0 rgba(255, 255, 255, 0.08);
  transition: transform 0.2s ease, border-color 0.2s ease;
}
.xp-webauthn-card:hover {
  border-color: rgba(155, 168, 171, 0.45);
}
.xp-webauthn-card.is-active {
  border-color: rgba(34, 197, 94, 0.38);
  background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(17, 33, 45, 0.96) 100%);
}
.xp-webauthn-left {
  display: flex;
  align-items: center;
  gap: 14px;
  flex: 1;
  min-width: 0;
}
.xp-webauthn-ico {
  width: 48px;
  height: 48px;
  border-radius: 14px;
  background: #182A38;
  border: 1px solid #253745;
  color: #CCD0CF;
  display: grid;
  place-items: center;
  font-size: 1.5rem;
  flex-shrink: 0;
}
.xp-webauthn-card.is-active .xp-webauthn-ico {
  background: rgba(34, 197, 94, 0.16);
  border-color: rgba(34, 197, 94, 0.38);
  color: #4ade80;
}
.xp-webauthn-info {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}
.xp-webauthn-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 2px 9px;
  border-radius: 999px;
  background: rgba(155, 168, 171, 0.14);
  border: 1px solid rgba(155, 168, 171, 0.28);
  color: #CCD0CF;
  font-size: 0.68rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  width: fit-content;
}
.xp-webauthn-badge .wa-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: #9BA8AB;
}
.xp-webauthn-badge.is-active {
  background: rgba(34, 197, 94, 0.15);
  border-color: rgba(34, 197, 94, 0.35);
  color: #4ade80;
}
.xp-webauthn-badge.is-active .wa-dot {
  background: #22c55e;
}
.xp-webauthn-title {
  margin: 0;
  font-size: 0.98rem;
  font-weight: 800;
  color: #fff;
  line-height: 1.3;
}
.xp-webauthn-sub {
  margin: 0;
  font-size: 0.78rem;
  color: #9BA8AB;
  line-height: 1.35;
}
.xp-webauthn-actions {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-shrink: 0;
  flex-wrap: wrap;
}
.xp-webauthn-btn {
  background: #CCD0CF;
  border: 1px solid rgba(255, 255, 255, 0.15);
  color: #06141B;
  padding: 10px 16px;
  border-radius: 12px;
  font-size: 0.82rem;
  font-weight: 700;
  font-family: inherit;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 7px;
  flex-shrink: 0;
  transition: transform 0.18s ease, background 0.18s ease;
}
.xp-webauthn-btn.is-secondary {
  background: #182A38;
  border-color: #253745;
  color: #CCD0CF;
}
.xp-webauthn-btn.is-secondary:hover {
  background: #253745;
  color: #fff;
}
.xp-webauthn-btn:hover {
  background: #fff;
  transform: translateY(-1px);
}
.xp-webauthn-btn:disabled {
  opacity: 0.6;
  cursor: wait;
}
@media (max-width: 640px) {
  .xp-webauthn-card {
    flex-direction: column;
    align-items: stretch;
    padding: 16px 18px;
    gap: 14px;
  }
  .xp-webauthn-actions {
    width: 100%;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 8px;
  }
  .xp-webauthn-btn {
    width: 100%;
    justify-content: center;
  }
}
</style>

<div class="xp-webauthn-card">
  <div class="xp-webauthn-left">
    <div class="xp-webauthn-ico" aria-hidden="true">
      <i class="ti ti-lock-check"></i>
    </div>
    <div class="xp-webauthn-info">
      <span class="xp-webauthn-badge"><span class="wa-dot"></span> Acceso Rápido</span>
      <h3 class="xp-webauthn-title">Acceso Rápido (PIN y Huella)</h3>
      <p class="xp-webauthn-sub">Al abrir Atlas Fit con sesión iniciada, solicita tu PIN de 4 dígitos o tu huella.</p>
    </div>
  </div>
  <div class="xp-webauthn-actions">
    <button type="button" class="xp-webauthn-btn xp-qa-pin-btn" onclick="window.XpWebAuthn && window.XpWebAuthn.abrirConfigurarPinModal()">
      <i class="ti ti-dialpad"></i>
      <span>PIN (4 dígitos)</span>
    </button>
    <button type="button" class="xp-webauthn-btn is-secondary xp-qa-bio-btn" onclick="window.XpWebAuthn && window.XpWebAuthn.handleCardAction(false)" style="display:none;">
      <i class="ti ti-fingerprint"></i>
      <span>Huella / Face ID</span>
    </button>
  </div>
</div>
