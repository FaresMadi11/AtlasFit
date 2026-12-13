<?php
$esModoAdminPropio = (($_SESSION['rol'] ?? '') === 'admin');
$esRutinaPropia    = $esModoAdminPropio
    || !empty($esRutinaPropiaEntrenador)
    || !empty($_GET['propia'])
    || (!empty($miClienteIdEnt) && !empty($atleta_id) && (int)$atleta_id === (int)$miClienteIdEnt);
$crApiPrefix       = $esModoAdminPropio ? 'admin' : 'entrenador';
$crBackUrl         = $esModoAdminPropio
    ? (APP_URL . '/admin/rutina')
    : ($esRutinaPropia ? (APP_URL . '/entrenador/dashboard') : '');
$pageTitle         = $pageTitle ?? ($esRutinaPropia ? 'Crear Mi Rutina' : 'Crear Rutina');
require __DIR__ . "/../layout/header.php";
?>

<style>
/* ════════════════════════════════════════════════════
   CREADOR DE RUTINAS PRO — Design System Aligned
   - Usa tokens del sistema: var(--accent), var(--bg2)…
   - Glassmorphism real con backdrop-filter
   - Touch targets >= 44px (WCAG 2.5.5)
   ════════════════════════════════════════════════════ */

/* ── Layout wrapper ── */
.cr-wrapper {
  max-width: 640px;
  margin: 0 auto;
  padding: 0 0 120px;
}

/* ── Top bar ── */
.cr-topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 24px;
  gap: 8px;
  position: sticky;
  top: 0;
  z-index: 100;
  background: var(--bg);
  padding: 12px 0 8px;
}
.cr-topbar-title {
  font-size: 1rem;
  font-weight: 700;
  color: var(--text);
  flex: 1;
  text-align: center;
  letter-spacing: -.01em;
}
.cr-btn-back {
  display: flex;
  align-items: center;
  gap: 4px;
  min-width: 44px;
  min-height: 44px;
  background: transparent;
  border: none;
  font-size: .9rem;
  font-weight: 600;
  cursor: pointer;
  padding: 6px 12px;
  border-radius: 12px;
  color: var(--muted);
  transition: color var(--trans), background var(--trans);
  font-family: inherit;
}
.cr-btn-back:hover { color: var(--text); background: rgba(255,255,255,0.05); }

.cr-btn-save {
  min-height: 44px;
  padding: 10px 20px;
  background: var(--accent);
  border: none;
  color: #fff;
  border-radius: 22px;
  font-size: .9rem;
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.32);
  transition: filter var(--trans), transform var(--trans), box-shadow var(--trans);
  font-family: inherit;
  white-space: nowrap;
}
.cr-btn-save:hover  { filter: brightness(1.12); transform: translateY(-1px); box-shadow: 0 6px 20px rgba(0, 0, 0, 0.32); }
.cr-btn-save:active { filter: brightness(.95); transform: translateY(0); }
.cr-btn-save:disabled { opacity: .6; cursor: not-allowed; }

/* ── Título rutina ── */
.cr-title-input {
  width: 100%;
  background: transparent;
  border: none;
  border-bottom: 2px solid var(--border);
  color: var(--text);
  font-size: 1.35rem;
  font-weight: 700;
  padding: 10px 0;
  margin-bottom: 20px;
  outline: none;
  transition: border-color var(--trans);
  font-family: inherit;
  caret-color: var(--accent);
}
.cr-title-input::placeholder { color: var(--muted); font-weight: 400; }
.cr-title-input:focus { border-color: var(--accent); }

/* ── Detalles Rutina ── */
.cr-details-group {
  display: flex;
  flex-direction: column;
  gap: 16px;
  margin-bottom: 24px;
}
.cr-textarea {
  width: 100%;
  background: var(--input-bg);
  border: 1px solid var(--input-border);
  color: var(--text);
  border-radius: 12px;
  padding: 9px 14px;
  font-size: .88rem;
  line-height: 1.4;
  resize: none;
  min-height: 40px;
  height: 40px;
  overflow-y: hidden;
  outline: none;
  font-family: inherit;
  transition: border-color var(--trans);
}
.cr-desc-plantilla-row {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-top: 10px;
  flex-wrap: wrap;
}
.cr-textarea:focus { border-color: var(--accent); }
/* Glassmorphism para el form container */
.cr-form-glass {
  background: rgba(15, 15, 19, 0.6);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 16px;
  padding: 24px 20px;
  margin-bottom: 24px;
}

/* Custom Select Dropdown */
.cr-custom-select {
  position: relative;
  margin-bottom: 24px;
}
.cr-select-trigger {
  display: flex;
  align-items: center;
  gap: 10px;
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 14px 16px;
  cursor: pointer;
  color: var(--text);
  font-size: .95rem;
  font-weight: 600;
  transition: border-color var(--trans);
}
.cr-select-trigger:hover { border-color: var(--border-accent); }
.cr-select-trigger i.ti-user { color: var(--muted); }
.cr-select-dropdown {
  position: absolute;
  top: calc(100% + 8px);
  left: 0; right: 0;
  background: rgba(20, 20, 25, 0.95);
  backdrop-filter: blur(16px);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 14px;
  box-shadow: 0 12px 32px rgba(0,0,0,0.4);
  z-index: 50;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  max-height: 300px;
  opacity: 0;
  transform: translateY(-10px);
  pointer-events: none;
  transition: opacity .2s, transform .2s;
}
.cr-custom-select.open .cr-select-dropdown {
  opacity: 1;
  transform: translateY(0);
  pointer-events: auto;
}
.cr-select-search {
  padding: 12px;
  border-bottom: 1px solid rgba(255,255,255,0.08);
}
.cr-select-search input {
  width: 100%;
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 8px;
  padding: 10px 14px;
  color: var(--text);
  font-size: .9rem;
  outline: none;
  transition: border-color var(--trans);
}
.cr-select-search input:focus { border-color: var(--accent); }
.cr-select-options { overflow-y: auto; }
.cr-select-option {
  padding: 12px 16px;
  cursor: pointer;
  font-size: .9rem;
  font-weight: 500;
  color: var(--text);
  border-bottom: 1px solid rgba(255,255,255,0.03);
  transition: background var(--trans);
}
.cr-select-option:last-child { border-bottom: none; }
.cr-select-option:hover { background: rgba(155, 168, 171, 0.15); }
.cr-select-option.selected {
  background: rgba(155, 168, 171, 0.25);
  color: #fff;
  font-weight: 700;
}

/* ── Días Toggle ── */
.cr-days-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.cr-day-toggle {
  display: none;
}
.cr-day-label {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  color: #ccc;
  border-radius: 50%;
  width: 48px;
  height: 48px;
  font-size: .9rem;
  font-weight: 700;
  cursor: pointer;
  user-select: none;
  transition: all 0.3s ease;
}
.cr-day-toggle:checked + .cr-day-label {
  background: var(--accent);
  color: #fff;
  border-color: var(--accent);
  transform: scale(1.08);
}
.cr-day-label.is-assigned {
  background: rgba(52, 211, 153, 0.12) !important;
  border-color: rgba(52, 211, 153, 0.5) !important;
  color: #34d399 !important;
  cursor: not-allowed !important;
  opacity: 0.75;
  position: relative;
}
.cr-day-label.is-assigned::after {
  content: '✓';
  position: absolute;
  bottom: 2px;
  right: 5px;
  font-size: 0.62rem;
  font-weight: 900;
  color: #34d399;
}
.cr-day-label.is-rest {
  border-color: rgba(56, 189, 248, 0.4);
  color: #7dd3fc;
  background: rgba(56, 189, 248, 0.08);
}
.cr-day-label.is-missing {
  border-color: rgba(248, 113, 113, 0.4);
  color: #fca5a5;
  background: rgba(248, 113, 113, 0.08);
}
.cr-days-legend {
  display: flex;
  align-items: center;
  gap: 8px 14px;
  font-size: 0.73rem;
  color: #9ca3af;
  margin-top: 10px;
  flex-wrap: wrap;
}
.cr-days-legend-avail {
  display: inline-flex;
  align-items: center;
  gap: 14px;
  flex-wrap: nowrap;
}
.cr-days-legend-item {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  white-space: nowrap;
}
.cr-days-legend-dot {
  width: 9px;
  height: 9px;
  border-radius: 50%;
  display: inline-block;
}
.cr-label-text {
  font-size: .85rem;
  font-weight: 600;
  color: var(--muted);
  margin-bottom: 6px;
  display: block;
}



/* ── Exercise Canvas ── */
#exerciseCanvas {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

/* ── Exercise block (Fondo Sólido Oscuro) ── */
.ex-block {
  background: #121216;
  border: 1px solid rgba(255,255,255,0.05);
  border-radius: var(--radius);
  overflow: hidden;
  animation: cr-slideUp .28s cubic-bezier(0.34,1.56,0.64,1) both;
  transition: border-color var(--trans), box-shadow var(--trans);
}
.ex-block:hover { border-color: rgba(255,255,255,0.12); }

@keyframes cr-slideUp {
  from { opacity: 0; transform: translateY(16px) scale(.98); }
  to   { opacity: 1; transform: translateY(0)    scale(1);   }
}

.ex-block-head {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 13px 14px 10px;
}
.ex-thumb {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: rgba(155, 168, 171, .15);
  border: 1.5px solid rgba(155, 168, 171, .35);
  display: grid;
  place-items: center;
  font-size: 1.15rem;
  color: var(--accent-light);
  flex-shrink: 0;
}
.ex-name {
  flex: 1;
  font-size: .95rem;
  font-weight: 700;
  color: var(--accent-light);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ex-btn-dots {
  min-width: 44px;
  min-height: 44px;
  display: grid;
  place-items: center;
  background: transparent;
  border: none;
  color: var(--muted);
  font-size: 1.2rem;
  cursor: pointer;
  border-radius: 10px;
  transition: color var(--trans), background var(--trans);
  flex-shrink: 0;
}
.ex-btn-dots:hover { color: var(--text); background: rgba(255,255,255,.06); }

/* ── Rest timer ── */
.ex-rest-row {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 0 14px 10px;
  cursor: pointer;
}
.ex-rest-label {
  font-size: .78rem;
  color: var(--accent);
  font-weight: 600;
  transition: color var(--trans);
}
.ex-rest-row:hover .ex-rest-label { color: var(--accent-light); }
.ex-rest-input {
  display: none;
  width: 64px;
  background: var(--input-bg);
  border: 1px solid var(--input-border);
  border-radius: 8px;
  padding: 4px 8px;
  color: var(--text);
  font-size: .8rem;
  font-family: inherit;
  text-align: center;
  outline: none;
}
.ex-rest-input:focus { border-color: var(--accent); }
.ex-rest-row.active .ex-rest-input { display: inline-block; }
.ex-rest-row.active .ex-rest-toggle-label { display: none; }

/* ── Implement Toolbar & Unit Toggle (Grid Simétrico Estético) ── */
.ex-impl-toolbar {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 0 14px 12px;
  border-bottom: 1px dashed rgba(255,255,255,0.06);
  margin-bottom: 8px;
}
.ex-impl-chips {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 6px;
  width: 100%;
}
@media (min-width: 640px) {
  .ex-impl-chips {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}
.impl-chip {
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.09);
  border-radius: 12px;
  color: var(--muted);
  font-size: 0.72rem;
  font-weight: 700;
  padding: 8px 10px;
  min-height: 38px;
  width: 100%;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  transition: all var(--trans);
  font-family: inherit;
}
.impl-chip:hover {
  background: rgba(255,255,255,0.08);
  color: var(--text);
}
.impl-chip.active {
  background: rgba(155, 168, 171, 0.18);
  border-color: rgba(155, 168, 171, 0.45);
  color: var(--accent-light);
}
.impl-chip.active[data-impl="mancuerna"] {
  background: rgba(155, 168, 171, 0.18);
  border-color: rgba(155, 168, 171, 0.5);
  color: #CCD0CF;
}
.impl-chip.active[data-impl="sin_peso"] {
  background: rgba(34,197,94,0.15);
  border-color: rgba(34,197,94,0.4);
  color: #4ade80;
}
.impl-chip.active[data-impl="polea_maquina"] {
  background: rgba(56,189,248,0.15);
  border-color: rgba(56,189,248,0.4);
  color: #38bdf8;
}

/* Unit Toggle Segmented Control */
.ex-unit-toggle {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  width: 100%;
  background: rgba(0,0,0,0.32);
  border: 1px solid rgba(255,255,255,0.09);
  border-radius: 12px;
  padding: 4px 6px 4px 10px;
}
.unit-toggle-text {
  font-size: 0.66rem;
  font-weight: 800;
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: 0.05em;
  flex-shrink: 0;
}
.unit-pills-group {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  flex: 1;
  justify-content: flex-end;
}
.unit-pill-btn {
  background: transparent;
  border: 1px solid transparent;
  color: var(--muted);
  font-size: 0.7rem;
  font-weight: 700;
  padding: 5px 12px;
  min-height: 30px;
  border-radius: 8px;
  cursor: pointer;
  transition: all var(--trans);
  font-family: inherit;
}
.unit-pill-btn.active {
  background: rgba(56,189,248,0.22);
  border-color: rgba(56,189,248,0.45);
  color: #38bdf8;
}

/* Dumbbell hint */
.dumbbell-hint {
  font-size: 0.62rem;
  color: #CCD0CF;
  font-weight: 700;
  display: block;
  text-align: center;
  margin-top: 2px;
}

/* Bodyweight pill */
.set-bodyweight-pill {
  width: 100%;
  padding: 8px 4px;
  border-radius: 10px;
  background: rgba(34,197,94,0.08);
  border: 1px dashed rgba(34,197,94,0.3);
  color: #4ade80;
  font-size: 0.72rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  user-select: none;
}

/* ── Set columns ── */
.set-cols {
  display: grid;
  grid-template-columns: 44px 1fr 1fr 1fr;
  gap: 6px;
  padding: 6px 14px 4px;
}
.set-col-label {
  font-size: .62rem;
  font-weight: 700;
  letter-spacing: .08em;
  text-transform: uppercase;
  color: var(--muted);
  text-align: center;
}
.rir-toggle-header {
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 3px;
  user-select: none;
  transition: opacity .15s;
}
.rir-toggle-header:hover { opacity: .9; }
.rir-status-pill {
  font-size: .58rem;
  padding: 1px 4px;
  border-radius: 4px;
  background: rgba(155, 168, 171, .25);
  color: #CCD0CF;
  font-weight: 800;
}
.ex-block.rir-disabled .rir-status-pill {
  background: rgba(239,68,68,.2);
  color: #f87171;
}
.ex-block.rir-disabled .rir-toggle-header {
  opacity: .5;
  text-decoration: line-through;
}
.ex-block.rir-disabled .set-input-rir {
  opacity: .2;
  pointer-events: none;
  background: rgba(255,255,255,.02) !important;
}

.set-row {
  display: grid;
  grid-template-columns: 44px 1fr 1fr 1fr;
  gap: 6px;
  padding: 5px 14px;
  align-items: center;
  border-top: 1px solid var(--border);
  animation: cr-slideUp .2s ease both;
}

/* ── Serie badge ── */
.set-badge {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  font-size: .83rem;
  font-weight: 800;
  cursor: pointer;
  transition: transform .15s, border-color .15s;
  user-select: none;
  border: 1.5px solid transparent;
  justify-self: center;
}
.set-badge:active { transform: scale(.92); }
.set-badge[data-type="normal"]        { background:rgba(155, 168, 171, .14); color:#B5C0C3; border-color:rgba(155, 168, 171, .35); }
.set-badge[data-type="calentamiento"] { background:rgba(251,191,36,.14); color:#fbbf24; border-color:rgba(251,191,36,.35); }
.set-badge[data-type="fallo"]         { background:rgba(248,113,113,.14); color:#f87171; border-color:rgba(248,113,113,.35); }
.set-badge[data-type="drop"]          { background:rgba(96,165,250,.14); color:#60a5fa; border-color:rgba(96,165,250,.35); }

/* ── Set inputs ── */
.set-input {
  width: 100%;
  background: var(--input-bg);
  border: 1px solid var(--input-border);
  border-radius: 10px;
  padding: 9px 8px;
  color: var(--text);
  font-size: .9rem;
  font-weight: 600;
  text-align: center;
  outline: none;
  transition: border-color var(--trans);
  font-family: inherit;
}
.set-input:focus { border-color: var(--accent); }
.set-input::placeholder { color: var(--muted); font-weight: 400; }

/* ── Add Serie button ── */
.btn-add-set {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  width: calc(100% - 28px);
  margin: 10px 14px 14px;
  min-height: 44px;
  background: rgba(155, 168, 171, .06);
  border: 1.5px dashed rgba(155, 168, 171, .35);
  border-radius: 12px;
  color: var(--accent-light);
  font-size: .85rem;
  font-weight: 700;
  font-family: inherit;
  cursor: pointer;
  transition: background var(--trans), border var(--trans);
}
.btn-add-set:hover {
  background: rgba(155, 168, 171, .14);
  border-style: solid;
  border-color: var(--accent);
}

/* ── Add Ejercicio global ── */
.btn-add-exercise-global {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  min-height: 56px;
  background: transparent;
  border: 2px dashed var(--accent);
  border-radius: var(--radius);
  color: var(--accent);
  font-size: 1rem;
  font-weight: 700;
  font-family: inherit;
  cursor: pointer;
  transition: background var(--trans), border var(--trans), transform var(--trans);
  margin-top: 8px;
}
.btn-add-exercise-global:hover {
  background: rgba(155, 168, 171, .1);
  border-style: solid;
  transform: translateY(-1px);
}
.btn-add-exercise-global:active { transform: translateY(0); }

/* ════════════════════════════════════════════════════
   BOTTOM SHEETS — MODAL PORTAL ARCHITECTURE
   Los elementos son movidos a <body> via JS portal para
   escapar el overflow-x:hidden de .xp-main que rompe
   position:fixed en navegadores Chromium/WebKit.
   z-index: 9999 garantiza visibilidad sobre cualquier capa.
   ════════════════════════════════════════════════════ */
.bs-overlay {
  position: fixed;
  inset: 0;
  top: 0; left: 0;          /* explícito: algunos browsers lo necesitan */
  width: 100%; height: 100%;
  background: rgba(0,0,0,.65);
  backdrop-filter: blur(4px);
  -webkit-backdrop-filter: blur(4px);
  z-index: 9998;             /* debajo del sheet, encima de todo lo demás */
  opacity: 0;
  pointer-events: none;
  transition: opacity .3s ease;
}
.bs-overlay.is-open  { opacity: 1; pointer-events: all; }

.bs-sheet {
  position: fixed;
  bottom: 0;
  left: 0;
  width: 100%;               /* explícito en lugar de right:0 */
  z-index: 9999;
  background: var(--bg2);
  border-radius: 24px 24px 0 0;
  border-top: 1px solid var(--border);
  /* Estado cerrado: empujado 100% de su altura hacia abajo (invisible) */
  transform: translateY(100%);
  transition: transform .38s cubic-bezier(0.32,0.72,0,1);
  max-height: 85vh;
  overflow-y: auto;
  padding-bottom: env(safe-area-inset-bottom, 20px);
  box-shadow: 0 -12px 48px rgba(0,0,0,.6);
  will-change: transform;
}
/* Clase .is-open (nuestro sistema) y alias .modal-activo (solicitado) */
.bs-sheet.is-open,
.bs-sheet.modal-activo { transform: translateY(0); }

.bs-handle {
  width: 40px;
  height: 4px;
  background: rgba(255,255,255,.18);
  border-radius: 2px;
  margin: 14px auto 18px;
}
.bs-title {
  font-size: .95rem;
  font-weight: 700;
  color: var(--text);
  text-align: center;
  padding: 0 20px 14px;
  border-bottom: 1px solid var(--border);
}

.bs-item {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 0 20px;
  min-height: 56px;
  cursor: pointer;
  transition: background var(--trans);
  border-bottom: 1px solid var(--border);
  font-size: .95rem;
  color: var(--text);
  font-weight: 500;
  user-select: none;
}
.bs-item:last-child { border-bottom: none; }
.bs-item:hover { background: rgba(255,255,255,.04); }
.bs-item:active { background: rgba(255,255,255,.08); }
.bs-item i { font-size: 1.2rem; color: var(--muted); width: 24px; flex-shrink: 0; }
.bs-item.danger { color: var(--danger); }
.bs-item.danger i { color: var(--danger); }

.bs-badge-pill {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  font-size: .88rem;
  font-weight: 800;
  flex-shrink: 0;
}

/* ══════════════════════════════════════════════════
   BOTTOM SHEET — CATEGORÍAS (scroll oculto)
══════════════════════════════════════════════════ */

/* Scroll fluido sin scrollbar visible */
.bs-sheet::-webkit-scrollbar { display: none; }
.bs-sheet { scrollbar-width: none; }

/* ── PANEL SISTEMA (drill-down) ── */
/* El sheet contiene paneles horizontales; solo uno visible */
.cats-panels {
  /* Panels apilados verticalmente; mostramos uno a la vez */
}

/* ── HEADER interno del sheet (sticky dentro del scroll) ── */
.modal-header-sticky {
  position: sticky;
  top: 0;
  background: var(--bg2);
  z-index: 20;
  border-bottom: 1px solid var(--border);
  padding-bottom: 15px;
}
.cats-header-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 4px 12px 12px;
}
.cats-btn-back-inner {
  display: flex;
  align-items: center;
  gap: 5px;
  min-height: 40px;
  min-width: 40px;
  padding: 6px 10px;
  background: rgba(255,255,255,.06);
  border: 1px solid var(--border);
  border-radius: 12px;
  color: var(--accent-light);
  font-size: .82rem;
  font-weight: 700;
  cursor: pointer;
  font-family: inherit;
  transition: background var(--trans), color var(--trans);
  white-space: nowrap;
  flex-shrink: 0;
}
.cats-btn-back-inner:hover { background: rgba(155, 168, 171, .14); color: var(--accent); }
.cats-header-title {
  flex: 1;
  font-size: .95rem;
  font-weight: 700;
  color: var(--text);
  text-align: center;
  letter-spacing: -.01em;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

/* Search bar */
.cats-search-wrap {
  padding: 0 14px 0;
  position: relative;
}
.cats-search {
  width: 100%;
  background: var(--input-bg);
  border: 1px solid var(--input-border);
  border-radius: 12px;
  padding: 10px 14px 10px 38px;
  color: var(--text);
  font-size: .88rem;
  font-family: inherit;
  outline: none;
  transition: border-color var(--trans);
}
.cats-search:focus { border-color: var(--accent); }
.cats-search-wrap { position: relative; }
.cats-search-icon {
  position: absolute;
  left: 26px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--muted);
  font-size: 1rem;
  pointer-events: none;
}

/* Panel visibility */
.cats-panel { animation: cr-slideUp .22s ease both; }
.cats-panel.hidden { display: none; }

/* ── Vista B: Grilla de Categorías ── */
.cat-section-label {
  font-size: .68rem;
  font-weight: 800;
  letter-spacing: .12em;
  text-transform: uppercase;
  color: var(--muted);
  padding: 14px 20px 8px;
}
.cat-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
  padding: 0 14px 4px;
}
.cat-card {
  background: rgba(255,255,255,.04);
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 13px 12px;
  display: flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
  transition: background var(--trans), border-color var(--trans), transform .15s;
  font-size: .88rem;
  font-weight: 600;
  color: var(--text);
  min-height: 56px;
  position: relative;
}
.cat-card:hover  { background: rgba(155, 168, 171, .12); border-color: rgba(155, 168, 171, .4); }
.cat-card:active { transform: scale(.97); }
/* Chevron indicator */
.cat-card::after {
  content: '';
  display: block;
  width: 6px;
  height: 6px;
  border-right: 2px solid var(--muted);
  border-top: 2px solid var(--muted);
  transform: rotate(45deg);
  position: absolute;
  right: 14px;
  opacity: .5;
  transition: opacity var(--trans);
}
.cat-card:hover::after { opacity: 1; }
.cat-icon {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  background: rgba(255,255,255,.08);
  display: grid;
  place-items: center;
  font-size: 1.1rem;
  color: var(--accent-light);
  flex-shrink: 0;
}

/* ── Vista B2: Lista de Ejercicios (con miniatura) ── */
.ex-list {
  display: flex;
  flex-direction: column;
  padding: 15px 14px 100px; /* espacio top y espacio bottom para el botón flotante */
  gap: 6px;
}
.ex-list-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 11px 14px;
  border-radius: 14px;
  border: 1.5px solid var(--border);
  cursor: pointer;
  transition: background var(--trans), border-color var(--trans), transform .12s;
  user-select: none;
  min-height: 64px;
  background: rgba(255,255,255,.03);
  position: relative;
}
.ex-list-item:hover  { background: rgba(255,255,255,.06); }
.ex-list-item:active { transform: scale(.98); }

/* Estado: seleccionado */
.ex-list-item.selected {
  border-color: var(--accent);
  background: rgba(155, 168, 171, .1);
}
.ex-list-item.selected .ex-li-check {
  opacity: 1;
  transform: scale(1);
}

/* Miniatura circular del ejercicio */
.ex-li-thumb {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  flex-shrink: 0;
  overflow: hidden;
  background: rgba(155, 168, 171, .15);
  border: 1.5px solid rgba(155, 168, 171, .25);
  display: grid;
  place-items: center;
  font-size: 1.15rem;
  color: var(--accent-light);
  position: relative;
}
.ex-li-thumb img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
  position: absolute;
  inset: 0;
}

/* Texto del ejercicio */
.ex-li-body { flex: 1; min-width: 0; }
.ex-li-name {
  font-size: .9rem;
  font-weight: 700;
  color: var(--text);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.ex-li-desc {
  font-size: .75rem;
  color: var(--muted);
  margin-top: 2px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

/* Checkmark de selección */
.ex-li-check {
  width: 22px;
  height: 22px;
  border-radius: 50%;
  background: var(--accent);
  display: grid;
  place-items: center;
  flex-shrink: 0;
  opacity: 0;
  transform: scale(.5);
  transition: opacity .18s, transform .18s cubic-bezier(0.34,1.56,0.64,1);
}
.ex-li-check i { font-size: .75rem; color: #fff; }

/* Estado vacío */
.ex-list-empty {
  text-align: center;
  padding: 40px 20px;
  color: var(--muted);
  font-size: .9rem;
}

/* ── Botón flotante de confirmación ── */
.cats-confirm-bar {
  position: sticky;
  bottom: 0;
  left: 0; right: 0;
  padding: 12px 16px;
  padding-bottom: max(12px, env(safe-area-inset-bottom, 12px));
  background: linear-gradient(to top, var(--bg2) 70%, transparent);
  display: none;          /* visible solo en panel ejercicios con selección */
  z-index: 20;
}
.cats-confirm-bar.visible { display: block; }
.cats-btn-confirm {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  min-height: 52px;
  background: var(--accent);
  border: none;
  border-radius: 16px;
  color: #fff;
  font-size: 1rem;
  font-weight: 700;
  font-family: inherit;
  cursor: pointer;
  box-shadow: 0 6px 24px rgba(0, 0, 0, 0.32);
  transition: filter var(--trans), transform var(--trans);
}
.cats-btn-confirm:hover  { filter: brightness(1.1); transform: translateY(-1px); }
.cats-btn-confirm:active { transform: translateY(0); filter: brightness(.95); }
.cats-btn-confirm .confirm-count {
  background: rgba(255,255,255,.25);
  border-radius: 8px;
  padding: 2px 9px;
  font-size: .85rem;
  font-weight: 800;
}

/* ── Drag-to-reorder ── */
.ex-block.dragging    { opacity: .5; border-color: var(--accent); box-shadow: 0 0 0 2px var(--accent); }
.ex-block.drag-over   { border-color: var(--accent-light); background: rgba(155, 168, 171, .08); }

/* ── Spinner ── */
@keyframes cr-spin { to { transform: rotate(360deg); } }
.cr-spin { display: inline-block; animation: cr-spin .8s linear infinite; }

/* ── Barra de Acciones y Switch Cardio / Plantillas (Bento UI) ── */
.cr-cardio-toggle {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.12);
  color: #cbd5e1;
  padding: 5px 12px;
  border-radius: 20px;
  font-size: 0.8rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
  font-family: inherit;
  user-select: none;
}
.cr-cardio-toggle:hover {
  background: rgba(255, 255, 255, 0.08);
  border-color: rgba(255, 255, 255, 0.2);
  color: #fff;
}
.cr-cardio-toggle.active {
  background: rgba(239, 68, 68, 0.15);
  border-color: rgba(239, 68, 68, 0.45);
  color: #fca5a5;
  box-shadow: 0 0 12px rgba(239, 68, 68, 0.2);
}
.cr-cardio-switch {
  width: 26px;
  height: 15px;
  background: rgba(255, 255, 255, 0.18);
  border-radius: 10px;
  position: relative;
  transition: background 0.2s ease;
  display: inline-block;
  pointer-events: none;
}
.cr-cardio-toggle.active .cr-cardio-switch {
  background: #ef4444;
}
.cr-cardio-knob {
  width: 11px;
  height: 11px;
  background: #ffffff;
  border-radius: 50%;
  position: absolute;
  top: 2px;
  left: 2px;
  transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1);
  box-shadow: 0 1px 3px rgba(0,0,0,0.4);
}
.cr-cardio-toggle.active .cr-cardio-knob {
  transform: translateX(11px);
}

.btn-plantilla-action {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: rgba(155, 168, 171, 0.12);
  border: 1px solid rgba(155, 168, 171, 0.32);
  color: #CCD0CF;
  padding: 5px 13px;
  border-radius: 20px;
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
  font-family: inherit;
  user-select: none;
}
.btn-plantilla-action:hover {
  background: rgba(155, 168, 171, 0.2);
  border-color: rgba(155, 168, 171, 0.5);
  color: #E2E8E9;
  transform: translateY(-1px);
}
.btn-plantilla-action.is-dirty {
  background: linear-gradient(135deg, rgba(155, 168, 171, 0.25), rgba(155, 168, 171, 0.35));
  border-color: rgba(155, 168, 171, 0.6);
  color: #ffffff;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.32);
}

.canvas-header-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin: 16px 0 10px;
  padding: 0 4px;
  gap: 8px;
  flex-wrap: wrap;
}
.canvas-ex-count-badge {
  font-size: 0.85rem;
  font-weight: 700;
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}
.canvas-header-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
@media (max-width: 520px) {
  .canvas-header-bar {
    gap: 8px;
  }
  .canvas-header-actions {
    gap: 6px;
    width: 100%;
    justify-content: flex-end;
  }
  .btn-plantilla-action {
    padding: 5px 9px;
    font-size: 0.76rem;
  }
}

/* ── Panel Compacto de Cardio (Bento UI) ── */
.cr-cardio-panel {
  background: rgba(18, 18, 26, 0.9);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  border: 1px solid rgba(239, 68, 68, 0.28);
  border-radius: 16px;
  padding: 13px 15px;
  margin: 0 0 14px 0;
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.35);
  animation: crSlideDown 0.22s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes crSlideDown {
  from { opacity: 0; transform: translateY(-8px); }
  to   { opacity: 1; transform: translateY(0); }
}
.cr-cardio-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 10px;
}
.cr-cardio-title {
  display: flex;
  align-items: center;
  gap: 10px;
}
.cr-cardio-icon-wrap {
  width: 32px;
  height: 32px;
  border-radius: 10px;
  background: rgba(239, 68, 68, 0.15);
  color: #ef4444;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.1rem;
}
.cr-cardio-heading {
  font-size: 0.88rem;
  font-weight: 800;
  color: #fff;
  line-height: 1.2;
}
.cr-cardio-sub {
  font-size: 0.73rem;
  color: #fca5a5;
  font-weight: 600;
}
.cr-cardio-close-btn {
  background: rgba(255, 255, 255, 0.08);
  border: none;
  color: #94a3b8;
  width: 26px;
  height: 26px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: background 0.15s, color 0.15s;
}
.cr-cardio-close-btn:hover {
  background: rgba(255, 255, 255, 0.15);
  color: #fff;
}
.cr-time-section {
  margin-bottom: 10px;
}
.cr-cardio-field-lbl {
  font-size: 0.72rem;
  font-weight: 700;
  color: #94a3b8;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  margin-bottom: 4px;
  display: block;
}
.cr-time-pills {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}
.cr-time-pill {
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.12);
  color: #cbd5e1;
  padding: 4px 10px;
  border-radius: 10px;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.15s ease;
  font-family: inherit;
}
.cr-time-pill:hover {
  background: rgba(255, 255, 255, 0.1);
  color: #fff;
}
.cr-time-pill.active {
  background: #ef4444;
  border-color: #ef4444;
  color: #fff;
  box-shadow: 0 2px 8px rgba(239, 68, 68, 0.35);
}
.cr-time-custom-wrap {
  display: flex;
  align-items: center;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 10px;
  padding: 2px 8px;
  width: 76px;
}
.cr-time-custom-input {
  background: transparent;
  border: none;
  color: #fff;
  width: 36px;
  font-size: 0.78rem;
  font-weight: 700;
  text-align: center;
  outline: none;
  font-family: inherit;
}
.cr-time-custom-suffix {
  font-size: 0.72rem;
  color: #94a3b8;
  font-weight: 600;
}
.cr-cardio-steps-section {
  border-top: 1px solid rgba(255, 255, 255, 0.06);
  padding-top: 8px;
}
.cr-cardio-steps-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 6px;
}
.cr-cardio-add-step-btn {
  background: rgba(239, 68, 68, 0.12);
  border: 1px solid rgba(239, 68, 68, 0.25);
  color: #fca5a5;
  font-size: 0.73rem;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 8px;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 4px;
  transition: all 0.15s ease;
  font-family: inherit;
}
.cr-cardio-add-step-btn:hover {
  background: rgba(239, 68, 68, 0.22);
  color: #fff;
}
.cr-cardio-step-item {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 5px;
  background: rgba(0, 0, 0, 0.25);
  padding: 4px 8px;
  border-radius: 8px;
  border: 1px solid rgba(255, 255, 255, 0.05);
}
.cr-cardio-step-num {
  font-size: 0.7rem;
  font-weight: 800;
  color: #ef4444;
  min-width: 14px;
}
.cr-cardio-step-input {
  flex: 1;
  background: transparent;
  border: none;
  color: #f1f5f9;
  font-size: 0.78rem;
  outline: none;
  font-family: inherit;
}
.cr-cardio-step-input::placeholder {
  color: #64748b;
}
.cr-cardio-step-del {
  background: transparent;
  border: none;
  color: #64748b;
  cursor: pointer;
  padding: 2px;
  border-radius: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.cr-cardio-step-del:hover {
  color: #ef4444;
}

/* ── Tarjetas en Sheet de Plantillas ── */
.plantilla-card-item {
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 14px;
  padding: 12px 14px;
  transition: all 0.2s ease;
}
.plantilla-card-item:hover {
  background: rgba(255, 255, 255, 0.05);
  border-color: rgba(155, 168, 171, 0.3);
}
.plantilla-chip-tag {
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.08);
  color: #cbd5e1;
  font-size: 0.7rem;
  font-weight: 600;
  padding: 2px 7px;
  border-radius: 6px;
  white-space: nowrap;
}

/* ═══════════════════════════════════════════════════════════════
   DRUM WHEEL PICKER (ROSCAS iOS 3D) PARA CARGA Y REPS
   ═══════════════════════════════════════════════════════════════ */
.set-wheel-trigger {
  width: 100%;
  background: var(--input-bg);
  border: 1px solid var(--input-border);
  border-radius: 10px;
  padding: 8px 6px;
  color: var(--text);
  font-size: .95rem;
  font-weight: 700;
  text-align: center;
  cursor: pointer;
  transition: border-color var(--trans), background var(--trans), transform 0.12s ease;
  user-select: none;
  min-height: 38px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-sizing: border-box;
}
.set-wheel-trigger:hover {
  border-color: var(--accent);
  background: rgba(155, 168, 171, 0.08);
}
.set-wheel-trigger:active {
  transform: scale(0.96);
}
.set-val-display {
  font-weight: 800;
  color: #fff;
  font-size: 0.95rem;
}
.set-val-display[data-empty="true"],
.set-val-display:empty {
  color: var(--muted);
  font-weight: 400;
}

/* Drum Wheel Sheet & Container */
.wheel-picker-header {
  text-align: center;
  padding: 4px 16px 10px;
}
.wheel-picker-title {
  font-size: 1.05rem;
  font-weight: 800;
  color: #fff;
}
.wheel-picker-sub {
  font-size: 0.75rem;
  color: var(--muted);
  margin-top: 2px;
}
.wheel-picker-labels {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
  padding: 0 16px 6px;
  text-align: center;
}
.wheel-picker-lbl {
  font-size: 0.65rem;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #B5C0C3;
}
.wheel-dual-container {
  position: relative !important;
  height: 140px !important;
  background: rgba(9, 6, 17, 0.94) !important;
  border: 1px solid rgba(155, 168, 171, 0.35) !important;
  border-radius: 16px !important;
  overflow: hidden !important;
  margin: 0 16px 14px !important;
  display: grid !important;
  grid-template-columns: 1fr 1fr !important;
  box-shadow: inset 0 2px 14px rgba(0, 0, 0, 0.8) !important;
  mask-image: linear-gradient(to bottom, transparent 0%, black 25%, black 75%, transparent 100%) !important;
  -webkit-mask-image: linear-gradient(to bottom, transparent 0%, black 25%, black 75%, transparent 100%) !important;
}
.wheel-dual-container .date-wheel-highlight {
  position: absolute !important;
  top: 50px !important;
  left: 8px !important;
  right: 8px !important;
  height: 40px !important;
  border-radius: 10px !important;
  pointer-events: none !important;
  z-index: 2 !important;
  box-shadow: none;
  background: rgba(155, 168, 171, 0.16) !important;
  border: 1.5px solid rgba(155, 168, 171, 0.45) !important;
}
.wheel-dual-container .wheel-column {
  height: 140px !important;
  overflow-y: scroll !important;
  scroll-snap-type: y mandatory !important;
  scrollbar-width: none !important;
  -ms-overflow-style: none !important;
  padding: 50px 0 !important;
  box-sizing: border-box !important;
  position: relative !important;
  z-index: 1 !important;
}
.wheel-dual-container .wheel-column::-webkit-scrollbar { display: none !important; }
.wheel-dual-container .wheel-item {
  height: 40px !important;
  line-height: 40px !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  color: #64748b !important;
  cursor: pointer !important;
  user-select: none !important;
  font-size: 1rem !important;
  transition: color 0.12s ease, font-weight 0.12s ease, font-size 0.12s ease !important;
}
.wheel-dual-container .wheel-item.active {
  color: #ffffff !important;
  font-weight: 800 !important;
  font-size: 1.25rem !important;
  text-shadow: none!important;
}
.wheel-picker-footer {
  display: flex;
  gap: 10px;
  padding: 0 16px 14px;
}
.btn-wheel-all {
  flex: 1;
  padding: 12px 14px;
  border-radius: 12px;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  color: #cbd5e1;
  font-weight: 700;
  font-size: 0.85rem;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  cursor: pointer;
  transition: all 0.18s ease;
  font-family: inherit;
}
.btn-wheel-all:hover {
  background: rgba(255, 255, 255, 0.09);
  color: #fff;
}
.btn-wheel-done {
  flex: 1.2;
  padding: 12px 14px;
  border-radius: 12px;
  background: linear-gradient(135deg, var(--accent, #9BA8AB), #B5C0C3);
  border: none;
  color: #06141B;
  font-weight: 800;
  font-size: 0.9rem;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  cursor: pointer;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.32);
  transition: all 0.18s ease;
  font-family: inherit;
}
.btn-wheel-done:hover {
  transform: translateY(-1px);
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.32);
}
.btn-wheel-done:active {
  transform: scale(0.98);
}
</style>

<div class="cr-wrapper">

  <!-- Top bar -->
  <div class="cr-topbar">
    <button type="button" class="cr-btn-back" onclick="<?= $crBackUrl !== '' ? "window.location.href='" . e($crBackUrl) . "'" : 'history.back()' ?>" aria-label="Cancelar y volver">
      <i class="ti ti-arrow-left"></i> Cancelar
    </button>
    <span class="cr-topbar-title" role="heading" aria-level="1"><?= $pageTitle ?></span>
    <button type="button" class="cr-btn-save" id="btnGuardar">Guardar</button>
  </div>

  <!-- Formulario Superior (Glassmorphism) -->
  <div class="cr-form-glass">
    <?php if ($esRutinaPropia): ?>
      <input type="hidden" id="selectAtleta" name="cliente_id" value="<?= (int)($atleta_id ?? ($miClienteIdEnt ?? 0)) ?>">
    <?php else: ?>
      <!-- Custom Select Atleta -->
      <div class="cr-custom-select" id="customAtletaSelect">
        <div class="cr-select-trigger" onclick="toggleAtletaDropdown()">
          <i class="ti ti-user"></i>
          <span id="atletaSelectedText"><?= $atleta_id ? e($atleta_nombre) : '— Seleccionar Atleta —' ?></span>
          <i class="ti ti-chevron-down" style="margin-left:auto"></i>
        </div>
        <div class="cr-select-dropdown" id="atletaDropdown">
          <div class="cr-select-search">
            <input type="text" id="atletaSearch" placeholder="Buscar atleta..." onkeyup="filterAtletas()" autocomplete="off">
          </div>
          <div class="cr-select-options">
            <?php foreach($clientes as $c): ?>
            <div class="cr-select-option <?= (isset($atleta_id) && $atleta_id == $c['id']) ? 'selected' : '' ?>" data-value="<?= $c['id'] ?>" onclick="selectAtleta(<?= $c['id'] ?>, '<?= e(addslashes($c['nombre'])) ?>')">
              <?= e($c['nombre']) ?>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <input type="hidden" id="selectAtleta" name="cliente_id" value="<?= $atleta_id ?? '' ?>">
      </div>
    <?php endif; ?>

    <div>
      <label class="cr-label-text">Nombre / Enfoque de la rutina</label>
      <input type="text" id="rutinaTitulo" class="cr-title-input" style="font-size:1.05rem; margin-bottom:18px; padding:8px 0;"
             placeholder="Ej: Día A — Pecho, Hombro y Tríceps"
             value="<?= e($rutinaEditar['titulo'] ?? ($rutinaEditar['descripcion'] ?? '')) ?>">
    </div>

    <?php if (!empty($rutinaEditar)): ?>
    <!-- Forma de Edición (solo cuando se edita una rutina ya creada) -->
    <div style="margin-bottom:18px;background:rgba(155, 168, 171, 0.08);border:1px solid rgba(155, 168, 171, 0.25);border-radius:14px;padding:14px 16px;">
      <label style="display:block;font-size:0.88rem;font-weight:700;color:#CCD0CF;margin-bottom:8px;">
        <i class="ti ti-adjustments-horizontal"></i> ¿Forma de edición?
      </label>
      <div style="display:flex;gap:18px;align-items:center;">
        <label style="display:flex;align-items:center;gap:6px;font-size:0.88rem;color:#e2e8f0;cursor:pointer;">
          <input type="radio" name="forma_edicion" id="formaEdicionTemporal" value="temporal" checked style="accent-color:#9BA8AB;width:17px;height:17px;"> Solo por hoy
        </label>
        <label style="display:flex;align-items:center;gap:6px;font-size:0.88rem;color:#e2e8f0;cursor:pointer;">
          <input type="radio" name="forma_edicion" id="formaEdicionPermanente" value="permanente" style="accent-color:#9BA8AB;width:17px;height:17px;"> Permanente
        </label>
      </div>
    </div>
    <?php endif; ?>

    <div class="cr-details-group">
      <div>
        <label class="cr-label-text">Días de la semana</label>
        <div class="cr-days-grid">
          <?php 
            $dias = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];
            $diasNombres = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
            $diasEditSet = [];
            if (!empty($rutinaEditar['dias_semana'])) {
                foreach (explode(',', (string)$rutinaEditar['dias_semana']) as $dp) {
                    $dn = (int)trim($dp);
                    if ($dn >= 1 && $dn <= 7) $diasEditSet[$dn] = true;
                }
            }
            foreach($dias as $i => $letra):
              $dNum = $i + 1;
              $infoDia = $estadoDiasInicial[$dNum] ?? null;
              $lblExtraCls = '';
              $chkDisabled = false;
              $chkChecked  = false;
              if (isset($diasEditSet[$dNum])) {
                  $chkChecked = true;
              } elseif ($infoDia && ($infoDia['color'] ?? '') === 'verde') {
                  $lblExtraCls = 'is-assigned';
                  $chkDisabled = true;
              } else {
                  if (empty($rutinaEditar) && !empty($diaPreseleccionado) && (int)$diaPreseleccionado === $dNum) {
                      $chkChecked = true;
                  }
                  if ($infoDia && ($infoDia['color'] ?? '') === 'azul') {
                      $lblExtraCls = 'is-rest';
                  } elseif ($infoDia && ($infoDia['color'] ?? '') === 'rojo') {
                      $lblExtraCls = 'is-missing';
                  }
              }
          ?>
          <input type="checkbox" id="dia_<?= $i ?>" class="cr-day-toggle" value="<?= $dNum ?>" <?= $chkChecked ? 'checked' : '' ?> <?= $chkDisabled ? 'disabled' : '' ?>>
          <label for="dia_<?= $i ?>" class="cr-day-label <?= $lblExtraCls ?>" title="<?= $diasNombres[$i] ?>"><?= $letra ?></label>
          <?php endforeach; ?>
        </div>
        <div class="cr-days-legend">
          <div class="cr-days-legend-avail">
            <div class="cr-days-legend-item"><span class="cr-days-legend-dot" style="background:#f87171"></span> Falta Programar</div>
            <div class="cr-days-legend-item"><span class="cr-days-legend-dot" style="background:#38bdf8"></span> Descanso</div>
          </div>
          <div class="cr-days-legend-item"><span class="cr-days-legend-dot" style="background:#34d399"></span> Con Rutina (Ocupado)</div>
        </div>
      </div>
      
      <div>
        <label class="cr-label-text">Descripción (opcional)</label>
        <textarea id="rutinaDesc" class="cr-textarea" rows="1" oninput="autoGrowDescTextarea(this)" placeholder="Notas generales sobre la rutina..."></textarea>
        <div class="cr-desc-plantilla-row">
          <button type="button" id="btnCargarPlantilla" class="btn-plantilla-action" onclick="abrirSheetPlantillas()" title="Cargar una plantilla guardada">
            <i class="ti ti-folder-open"></i>
            <span>Cargar plantilla</span>
          </button>
          <button type="button" id="btnGuardarPlantilla" class="btn-plantilla-action is-dirty" style="display:none;" onclick="guardarComoPlantilla()" title="Guardar rutina actual como plantilla en tu catálogo">
            <i class="ti ti-device-floppy"></i>
            <span>Guardar plantilla</span>
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Barra superior de ejercicios con contador y suiche Cardio -->
  <div class="canvas-header-bar" id="canvasHeaderBar">
    <span class="canvas-ex-count-badge" id="canvasExCount">Ejercicios</span>
    <div class="canvas-header-actions">
      <button type="button" id="btnToggleCardio" class="cr-cardio-toggle" onclick="toggleCardioPanel()" title="Activar / Desactivar Cardio">
        <i class="ti ti-run"></i>
        <span>Cardio</span>
        <span class="cr-cardio-switch"><span class="cr-cardio-knob"></span></span>
      </button>
    </div>
  </div>

  <!-- Panel Compacto de Cardio Bento UI -->
  <div id="cardioCompactPanel" class="cr-cardio-panel" style="display:none;">
    <div class="cr-cardio-header">
      <div class="cr-cardio-title">
        <div class="cr-cardio-icon-wrap">
          <i class="ti ti-flame"></i>
        </div>
        <div>
          <div class="cr-cardio-heading">Trote / Cardio</div>
          <div class="cr-cardio-sub" id="cardioTiempoSummary">15 min asignados</div>
        </div>
      </div>
      <button type="button" class="cr-cardio-close-btn" onclick="toggleCardioPanel(false)" title="Cerrar panel de cardio">
        <i class="ti ti-x"></i>
      </button>
    </div>

    <!-- Selector Rápido de Tiempo -->
    <div class="cr-time-section">
      <label class="cr-cardio-field-lbl">Tiempo de trote / cardio</label>
      <div class="cr-time-pills">
        <button type="button" class="cr-time-pill" data-mins="10" onclick="setCardioMinutos(10)">10m</button>
        <button type="button" class="cr-time-pill active" data-mins="15" onclick="setCardioMinutos(15)">15m</button>
        <button type="button" class="cr-time-pill" data-mins="20" onclick="setCardioMinutos(20)">20m</button>
        <button type="button" class="cr-time-pill" data-mins="30" onclick="setCardioMinutos(30)">30m</button>
        <button type="button" class="cr-time-pill" data-mins="45" onclick="setCardioMinutos(45)">45m</button>
        <div class="cr-time-custom-wrap">
          <input type="number" id="cardioTiempoInput" class="cr-time-custom-input" min="1" max="180" placeholder="Otro" oninput="onCustomCardioMin(this)">
          <span class="cr-time-custom-suffix">min</span>
        </div>
      </div>
    </div>

    <!-- Indicaciones Compactas Paso a Paso -->
    <div class="cr-cardio-steps-section">
      <div class="cr-cardio-steps-header">
        <label class="cr-cardio-field-lbl" style="margin-bottom:0;">Indicaciones del entrenador</label>
        <button type="button" class="cr-cardio-add-step-btn" onclick="agregarPasoCardio()">
          <i class="ti ti-plus"></i> Paso
        </button>
      </div>
      <div id="cardioPasosContainer" class="cr-cardio-steps-list">
        <!-- Generado dinámicamente -->
      </div>
    </div>
  </div>

  <!-- ════ VISTA REORDENAR COMPACTA FULL-SCREEN (IMAGE_27 / IMAGE_28) ════ -->
  <div id="vista-reordenar-wrap" role="dialog" aria-modal="true" aria-label="Reordenar ejercicios">
    <div class="reorder-compact-header">
      <button type="button" class="reorder-back-btn" onclick="cancelarReordenarCompacto()" aria-label="Volver">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <line x1="19" y1="12" x2="5" y2="12"></line>
          <polyline points="12 19 5 12 12 5"></polyline>
        </svg>
      </button>
      <h3 class="reorder-compact-title">Reordenar</h3>
      <div style="width: 38px;"></div>
    </div>

    <div class="reorder-scroll-container">
      <div id="lista-compacta-reordenar"></div>
    </div>

    <div class="reorder-compact-footer">
      <button type="button" class="reorder-btn-listo" id="btnListoReordenar" onclick="guardarNuevoOrdenCompacto()">
        Listo
      </button>
    </div>
  </div>

  <!-- Canvas de ejercicios -->
  <div id="exerciseCanvas" role="list" aria-label="Ejercicios de la rutina"></div>

  <!-- Botón global agregar ejercicio -->
  <button
    type="button"
    class="btn-add-exercise-global"
    id="btnAddExercise"
    onclick="openCategorySheet()"
    aria-label="Agregar ejercicio"
  >
    <i class="ti ti-plus" aria-hidden="true"></i> Agregar Ejercicio
  </button>

</div><!-- /.cr-wrapper -->

<!-- ════ BOTTOM SHEET: Opciones Ejercicio (Vista C) ════ -->
<div class="bs-overlay" id="overlayExOpts" aria-hidden="true" onclick="closeSheet('sheetExOpts')"></div>
<div class="bs-sheet"  id="sheetExOpts"   role="dialog" aria-modal="true" aria-label="Opciones del ejercicio">
  <div class="bs-handle" aria-hidden="true"></div>
  <div class="bs-title">Opciones del Ejercicio</div>
  <div class="bs-item" onclick="startReorder()" role="button" tabindex="0">
    <i class="ti ti-arrows-sort" aria-hidden="true"></i> Reordenar Ejercicios
  </div>
  <div class="bs-item" onclick="replaceExercise()" role="button" tabindex="0">
    <i class="ti ti-refresh" aria-hidden="true"></i> Reemplazar Ejercicio
  </div>
  <div class="bs-item danger" onclick="deleteExercise()" role="button" tabindex="0">
    <i class="ti ti-trash" aria-hidden="true"></i> Eliminar Ejercicio
  </div>
</div>

<!-- ════ BOTTOM SHEET: Tipo de Serie (Vista D) ════ -->

<!-- ════ BOTTOM SHEET: Drum Wheel Picker Carga & Reps (iOS 3D Style) ════ -->
<div class="bs-overlay" id="overlayWheelPicker" aria-hidden="true" onclick="cerrarWheelPicker()"></div>
<div class="bs-sheet" id="sheetWheelPicker" role="dialog" aria-modal="true" aria-label="Ajustar carga y repeticiones">
  <div class="bs-handle" aria-hidden="true"></div>
  <div class="wheel-picker-header">
    <div class="wheel-picker-title" id="wheelPickerTitle">Serie 1</div>
    <div class="wheel-picker-sub" id="wheelPickerSub">Ajustar Carga y Reps</div>
  </div>

  <div class="wheel-picker-labels">
    <div class="wheel-picker-lbl" id="lblWheelCarga">CARGA (KG)</div>
    <div class="wheel-picker-lbl" id="lblWheelReps">REPETICIONES</div>
  </div>

  <div class="date-wheel-container wheel-dual-container" id="wheelContainer">
    <div class="date-wheel-highlight" aria-hidden="true"></div>
    <!-- Columna Carga -->
    <div class="wheel-column" id="wheelColCarga" tabindex="0" role="listbox" aria-label="Carga"></div>
    <!-- Columna Reps -->
    <div class="wheel-column" id="wheelColReps" tabindex="0" role="listbox" aria-label="Repeticiones"></div>
  </div>

  <div class="wheel-picker-footer">
    <button type="button" class="btn-wheel-all" onclick="copiarValoresATodasLasSeries()" title="Aplicar a todas las series de este ejercicio">
      <i class="ti ti-copy"></i> Copiar a todas
    </button>
    <button type="button" class="btn-wheel-done" onclick="cerrarWheelPicker()">
      <i class="ti ti-check"></i> Listo
    </button>
  </div>
</div>

<div class="bs-overlay" id="overlaySetType" aria-hidden="true" onclick="closeSheet('sheetSetType')"></div>
<div class="bs-sheet"  id="sheetSetType"   role="dialog" aria-modal="true" aria-label="Tipo de serie">
  <div class="bs-handle" aria-hidden="true"></div>
  <div class="bs-title">Tipo de Serie</div>
  <div class="bs-item" onclick="setSerieType('calentamiento')" role="button" tabindex="0">
    <span class="bs-badge-pill" style="background:rgba(251,191,36,.18);color:#fbbf24" aria-hidden="true">W</span>
    <div>
      <div style="font-weight:700">Calentamiento</div>
      <div style="font-size:.75rem;color:var(--muted);margin-top:2px">No cuenta para volumen total</div>
    </div>
  </div>
  <div class="bs-item" onclick="setSerieType('normal')" role="button" tabindex="0">
    <span class="bs-badge-pill" style="background:rgba(155, 168, 171, .18);color:#B5C0C3" aria-hidden="true">1</span>
    <div>
      <div style="font-weight:700">Normal</div>
      <div style="font-size:.75rem;color:var(--muted);margin-top:2px">Serie estándar con reps y peso</div>
    </div>
  </div>
  <div class="bs-item" onclick="setSerieType('fallo')" role="button" tabindex="0">
    <span class="bs-badge-pill" style="background:rgba(248,113,113,.18);color:#f87171" aria-hidden="true">F</span>
    <div>
      <div style="font-weight:700">Al Fallo</div>
      <div style="font-size:.75rem;color:var(--muted);margin-top:2px">Máximas reps hasta el fallo</div>
    </div>
  </div>
  <div class="bs-item" onclick="setSerieType('drop')" role="button" tabindex="0">
    <span class="bs-badge-pill" style="background:rgba(96,165,250,.18);color:#60a5fa" aria-hidden="true">D</span>
    <div>
      <div style="font-weight:700">Drop Set</div>
      <div style="font-size:.75rem;color:var(--muted);margin-top:2px">Reducir peso sin descanso</div>
    </div>
  </div>
  <div class="bs-item danger" onclick="deleteSerie()" role="button" tabindex="0">
    <i class="ti ti-trash" aria-hidden="true"></i> Eliminar esta Serie
  </div>
</div>

<!-- ════ BOTTOM SHEET: Categorías → Ejercicios (Drill-down + Multi-select) ════ -->
<div class="bs-overlay" id="overlayCats" aria-hidden="true" onclick="closeSheet('sheetCats')"></div>
<div class="bs-sheet" id="sheetCats" role="dialog" aria-modal="true" aria-label="Seleccionar ejercicios">

  <!-- Handle universal -->
  <div class="bs-handle" aria-hidden="true"></div>

  <!-- Header sticky (cambia según el panel activo) -->
  <div class="modal-header-sticky" id="catsHeader">
    <div class="cats-header-bar">
      <!-- Botón volver (oculto en panel cats) -->
      <button type="button" class="cats-btn-back-inner hidden" id="catsBtnBack"
              onclick="catsDrillBack()" aria-label="Volver a categorías">
        <i class="ti ti-arrow-left" aria-hidden="true"></i> Categorías
      </button>
      <span class="cats-header-title" id="catsHeaderTitle">Grupo Muscular</span>
    </div>
    <!-- Buscador (visible solo en panel ejercicios) -->
    <div class="cats-search-wrap hidden" id="catsSearchWrap">
      <i class="ti ti-search cats-search-icon" aria-hidden="true"></i>
      <input type="search" class="cats-search" id="catsSearchInput"
             placeholder="Buscar ejercicio…"
             aria-label="Buscar ejercicio"
             oninput="catsFilterExercises(this.value)">
    </div>
  </div>

  <!-- ── Panel A: Grilla de Categorías ── -->
  <div class="cats-panel" id="panelCats" role="list">
    <div class="cat-section-label">Upper Body</div>
    <div class="cat-grid" id="catGridUpper" role="list"></div>
    <div class="cat-section-label">Lower Body</div>
    <div class="cat-grid" id="catGridLower" role="list"></div>
    <div class="cat-section-label">Other</div>
    <div class="cat-grid" id="catGridOther" role="list"></div>
    <div style="height:16px"></div>
  </div>

  <!-- ── Panel B: Lista de ejercicios de la categoría ── -->
  <div class="cats-panel hidden" id="panelExercises" role="list" aria-label="Ejercicios de la categoría">
    <div class="ex-list" id="exList"></div>
  </div>

  <!-- ── Botón flotante de confirmación (multi-select) ── -->
  <div class="cats-confirm-bar" id="catsConfirmBar">
    <button type="button" class="cats-btn-confirm" id="catsBtnConfirm"
            onclick="confirmSelection()" aria-live="polite">
      <i class="ti ti-plus" aria-hidden="true"></i>
      Agregar <span class="confirm-count" id="confirmCount">0</span> Ejercicio(s)
    </button>
  </div>

</div><!-- /#sheetCats -->

<!-- ════ BOTTOM SHEET: Catálogo de Plantillas ════ -->
<div class="bs-overlay" id="overlayPlantillas" aria-hidden="true" onclick="closeSheet('sheetPlantillas')"></div>
<div class="bs-sheet" id="sheetPlantillas" role="dialog" aria-modal="true" aria-label="Catálogo de Plantillas">
  <div class="bs-handle" aria-hidden="true"></div>
  <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; padding:0 4px;">
    <div>
      <div style="font-size:1.05rem; font-weight:800; color:#fff;">Plantillas de Rutina</div>
      <div style="font-size:0.78rem; color:#94a3b8;">Carga una rutina de tu catálogo personal</div>
    </div>
    <button type="button" class="cr-cardio-close-btn" onclick="closeSheet('sheetPlantillas')" aria-label="Cerrar modal">
      <i class="ti ti-x"></i>
    </button>
  </div>
  <div id="plantillasListContainer" style="display:flex; flex-direction:column; gap:10px; max-height:60vh; overflow-y:auto; padding-bottom:16px;">
    <!-- Renderizado dinámicamente -->
  </div>
</div>

<script>
/* ════════════════════════════════════════════════════
   MODAL PORTAL — Mover todos los modales a <body>
   ─────────────────────────────────────────────────
   CAUSA RAÍZ DEL BUG: .xp-main tiene overflow-x:hidden
   (style.css línea 228). Esto crea un Bloque de Formato
   que "captura" position:fixed, haciendo que los modales
   queden confinados dentro de <main> y se vean al hacer
   scroll, en lugar de anclarse al viewport.

   SOLUCIÓN: appendChild a document.body extrae los nodos
   del árbol de .xp-main antes de que ningún sheet se abra.
   Después de la extracción, position:fixed funciona
   correctamente relativo al viewport.
   ════════════════════════════════════════════════════ */
(function modalPortal() {
  const IDS = [
    'overlayExOpts',      'sheetExOpts',
    'overlaySetType',     'sheetSetType',
    'overlayWheelPicker', 'sheetWheelPicker',
    'overlayCats',        'sheetCats',
    'overlayPlantillas',  'sheetPlantillas',
    'vista-reordenar-wrap',
  ];
  /* Ejecutar en DOMContentLoaded si el DOM aún no está listo,
     o de inmediato si el script corre después del HTML (defer) */
  function moveToBody() {
    IDS.forEach(id => {
      const el = document.getElementById(id);
      if (el && el.parentElement !== document.body) {
        document.body.appendChild(el);
      }
    });
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', moveToBody);
  } else {
    moveToBody();
  }
})();
/* ════════════════════════════════════════════════════
   CREADOR DE RUTINAS PRO — JavaScript v2
   FIXES:
     [1] No redeclara APP ni csrf (ya vienen del header como APP y CSRF)
     [2] numero_serie enviado correctamente al backend
     [3] replaceExercise sin memory-leak (flag _replaceModeActive)
     [4] Drag-to-reorder nativo HTML5
     [5] Rest timer toggle funcional
     [6] Escape key cierra sheet activo
     [7] Bottom Sheet usa var(--bg2) — no hardcoded
   ════════════════════════════════════════════════════ */

/* ── Datos PHP → JS ─────────────────────────────── */
/* APP y CSRF ya declarados en header.php como window.APP y window.CSRF */
const CR_API_PREFIX      = <?= json_encode($crApiPrefix, JSON_HEX_TAG | JSON_HEX_APOS) ?>;
const CR_BACK_URL        = <?= json_encode($crBackUrl, JSON_HEX_TAG | JSON_HEX_APOS) ?>;
const DIA_PRESELECCIONADO = <?= json_encode($diaPreseleccionado ?? (isset($_GET['dia']) ? max(1, min(7, (int)$_GET['dia'])) : null)) ?>;
const catalogoEjercicios = <?= json_encode($catalogo   ?? [], JSON_HEX_TAG | JSON_HEX_APOS) ?>;
const categoriasDB       = <?= json_encode($categorias ?? [], JSON_HEX_TAG | JSON_HEX_APOS) ?>;

/* ── Estado ───────────────────────────────────────── */
let ejercicioCount     = 0;
let activeExBlockEl    = null;
let activeBadgeEl      = null;
let _replaceModeActive = false;
let dragSrc            = null;

/* ═══════════════════════════════════════════════════
   SHEETS: open / close / escape
═══════════════════════════════════════════════════ */
const SHEET_OVERLAY_MAP = {
  sheetExOpts      : 'overlayExOpts',
  sheetSetType     : 'overlaySetType',
  sheetWheelPicker : 'overlayWheelPicker',
  sheetCats        : 'overlayCats',
  sheetPlantillas  : 'overlayPlantillas',
};

function openSheet(sheetId, overlayId) {
  const sheet = document.getElementById(sheetId);
  if (!sheet) return;
  /* Agregar .is-open Y alias .modal-activo (solicitado) */
  sheet.classList.add('is-open', 'modal-activo');
  const ovId = overlayId || SHEET_OVERLAY_MAP[sheetId];
  const ov   = document.getElementById(ovId);
  if (ov) {
    ov.classList.add('is-open');
    ov.removeAttribute('aria-hidden');
    ov.setAttribute('aria-hidden','false');
  }
  document.body.style.overflow = 'hidden';
  /* Focus trap: primer elemento interactivo */
  const first = sheet.querySelector('button,[tabindex="0"]');
  if (first) setTimeout(() => first.focus(), 60);
}

function closeSheet(sheetId) {
  const sheet = document.getElementById(sheetId);
  if (!sheet) return;
  /* Quitar ambas clases */
  sheet.classList.remove('is-open', 'modal-activo');
  const ov = document.getElementById(SHEET_OVERLAY_MAP[sheetId]);
  if (ov) {
    ov.classList.remove('is-open');
    ov.setAttribute('aria-hidden','true');
  }
  document.body.style.overflow = '';
}

document.addEventListener('keydown', e => {
  if (e.key !== 'Escape') return;
  const openId = Object.keys(SHEET_OVERLAY_MAP).find(id =>
    document.getElementById(id)?.classList.contains('is-open')
  );
  if (openId) { e.preventDefault(); closeSheet(openId); }
});

/* ═══════════════════════════════════════════════════
   CATEGORÍAS + EJERCICIOS — Drill-down & Multi-select
═══════════════════════════════════════════════════ */
const iconMap = {
  'pecho':'ti-heart',
  'espalda':'ti-arrow-autofit-up',
  'dorsales':'ti-arrow-autofit-up',
  'hombros':'ti-arrow-up-circle',
  'hombro':'ti-arrow-up-circle',
  'biceps':'ti-arm',
  'bíceps':'ti-arm',
  'triceps':'ti-wave-sine',
  'tríceps':'ti-wave-sine',
  'trapecio':'ti-triangle',
  'antebrazos':'ti-hand-finger',
  'cuello':'ti-man',
  'cuadriceps':'ti-run',
  'cuádriceps':'ti-run',
  'femoral':'ti-run',
  'isquiotibiales':'ti-run',
  'gluteos':'ti-user',
  'glúteos':'ti-user',
  'gemelos':'ti-anchor',
  'pantorrillas':'ti-anchor',
  'abductores':'ti-layout-sidebar',
  'aductores':'ti-layout-sidebar-right',
  'abdomen':'ti-layout-bottombar',
  'abdominales':'ti-layout-bottombar',
  'full body':'ti-body-scan',
  'cuerpo entero':'ti-body-scan',
  'cardio':'ti-heart-rate-monitor',
  'otro':'ti-dots',
};

const fallbackCats = [
  { grupo: 'upper_body', nombre: 'Pecho',      icono: 'ti-heart' },
  { grupo: 'upper_body', nombre: 'Espalda',    icono: 'ti-arrow-autofit-up' },
  { grupo: 'upper_body', nombre: 'Hombros',    icono: 'ti-arrow-up-circle' },
  { grupo: 'upper_body', nombre: 'Bíceps',     icono: 'ti-arm' },
  { grupo: 'upper_body', nombre: 'Tríceps',    icono: 'ti-wave-sine' },
  { grupo: 'upper_body', nombre: 'Trapecio',   icono: 'ti-triangle' },
  { grupo: 'upper_body', nombre: 'Antebrazos', icono: 'ti-hand-finger' },
  { grupo: 'upper_body', nombre: 'Cuello',     icono: 'ti-man' },
  { grupo: 'lower_body', nombre: 'Cuádriceps', icono: 'ti-run' },
  { grupo: 'lower_body', nombre: 'Femoral',    icono: 'ti-run' },
  { grupo: 'lower_body', nombre: 'Glúteos',    icono: 'ti-user' },
  { grupo: 'lower_body', nombre: 'Gemelos',    icono: 'ti-anchor' },
  { grupo: 'lower_body', nombre: 'Abductores', icono: 'ti-layout-sidebar' },
  { grupo: 'lower_body', nombre: 'Aductores',  icono: 'ti-layout-sidebar-right' },
  { grupo: 'other',      nombre: 'Abdomen',    icono: 'ti-layout-bottombar' },
  { grupo: 'other',      nombre: 'Full Body',  icono: 'ti-body-scan' },
  { grupo: 'other',      nombre: 'Cardio',     icono: 'ti-heart-rate-monitor' },
  { grupo: 'other',      nombre: 'Otro',       icono: 'ti-dots' },
];

/* ── Mock de ejercicios (por categoría - fallback secundario si DB no tiene) ── */
const mockExercises = {
  'Abdomen': [
    { id:'abs_1', nombre:'Crunch abdominal',    descripcion:'Contracción abdominal clásica',  imagen_path:null },
    { id:'abs_2', nombre:'Plancha',             descripcion:'Isométrico de core completo',    imagen_path:null },
    { id:'abs_3', nombre:'Rueda abdominal',     descripcion:'Ab roller para core avanzado',   imagen_path:null },
    { id:'abs_4', nombre:'Elevación de piernas',descripcion:'Cuelga en barra o tumbado',      imagen_path:null },
    { id:'abs_5', nombre:'Russian Twist',       descripcion:'Rotación con o sin peso',        imagen_path:null },
  ],
  'Bíceps': [
    { id:'bic_1', nombre:'Curl con barra',      descripcion:'Bíceps con barra recta o EZ',   imagen_path:null },
    { id:'bic_2', nombre:'Curl martillo',       descripcion:'Curl neutral, trabaja braquial', imagen_path:null },
    { id:'bic_3', nombre:'Curl predicador',     descripcion:'Banca Scott para pico del bícep',imagen_path:null },
    { id:'bic_4', nombre:'Curl concentrado',    descripcion:'Aislamiento unilateral',         imagen_path:null },
  ],
  'Pecho': [
    { id:'pec_1', nombre:'Press banca plana',   descripcion:'Empuje horizontal con barra',   imagen_path:null },
    { id:'pec_2', nombre:'Press inclinado',     descripcion:'45° énfasis en pecho superior', imagen_path:null },
    { id:'pec_3', nombre:'Aperturas con mancuernas',descripcion:'Stretch y contracción del pectoral',imagen_path:null },
    { id:'pec_4', nombre:'Fondos en paralelas', descripcion:'Calisténico para pecho y tríceps',imagen_path:null },
    { id:'pec_5', nombre:'Pullover',            descripcion:'Expansión de caja torácica',     imagen_path:null },
  ],
  'Espalda': [
    { id:'dor_1', nombre:'Dominadas',           descripcion:'Jalón con peso corporal',       imagen_path:null },
    { id:'dor_2', nombre:'Jalón al pecho',      descripcion:'Polea alta, ancho de dorsales', imagen_path:null },
    { id:'dor_3', nombre:'Remo con barra',      descripcion:'Remo horizontal con barra',     imagen_path:null },
    { id:'dor_4', nombre:'Remo con mancuerna',  descripcion:'Remo unilateral en banco',      imagen_path:null },
  ],
  'Cuádriceps': [
    { id:'cua_1', nombre:'Sentadilla',          descripcion:'Squat libre con barra',         imagen_path:null },
    { id:'cua_2', nombre:'Prensa de pierna',    descripcion:'Máquina de presión de piernas', imagen_path:null },
    { id:'cua_3', nombre:'Extensión de pierna', descripcion:'Aislamiento en máquina',        imagen_path:null },
    { id:'cua_4', nombre:'Zancadas',            descripcion:'Lunge con o sin peso',          imagen_path:null },
  ],
  'Glúteos': [
    { id:'glu_1', nombre:'Hip Thrust',          descripcion:'Empuje de caderas con barra',   imagen_path:null },
    { id:'glu_2', nombre:'Romanian Deadlift',   descripcion:'Peso muerto rumano',            imagen_path:null },
    { id:'glu_3', nombre:'Patada de glúteo',    descripcion:'Máquina o cable glúteo',        imagen_path:null },
  ],
  'Cardio': [
    { id:'car_1', nombre:'Carrera en cinta',    descripcion:'Cardio continuo o intervalos',  imagen_path:null },
    { id:'car_2', nombre:'Bicicleta estática',  descripcion:'Low-impact cardio vascular',    imagen_path:null },
    { id:'car_3', nombre:'Remo ergómetro',      descripcion:'Full body cardiovascular',      imagen_path:null },
    { id:'car_4', nombre:'Saltar la cuerda',    descripcion:'Alta intensidad, bajo costo',   imagen_path:null },
  ],
};

/* Selección múltiple: Set de ejercicios seleccionados { id, nombre, descripcion, imagen_path } */
let selectedExercises = new Map(); /* key=id, value=objeto ejercicio */
let _currentCategory  = null;

/* Helper URL limpia de miniatura */
function getExerciseThumbUrl(path) {
  if (!path) return '';
  if (path.startsWith('http://') || path.startsWith('https://')) return path;
  const clean = path.replace(/^\/+/, '').replace(/^public\//, '');
  return `${APP}/${clean}`;
}

/* Helper normalizador canónico para grupos musculares */
function getCanonicalMuscleGroup(str) {
  if (!str) return 'otro';
  const s = String(str).toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").trim();
  if (s.includes('pech') || s.includes('pector')) return 'pecho';
  if (s.includes('espalda') || s.includes('dorsal')) return 'espalda';
  if (s.includes('hombr') || s.includes('deltoid')) return 'hombros';
  if (s.includes('bicep')) return 'biceps';
  if (s.includes('tricep')) return 'triceps';
  if (s.includes('trapeci')) return 'trapecio';
  if (s.includes('antebraz')) return 'antebrazos';
  if (s.includes('cuello')) return 'cuello';
  if (s.includes('cuadicep') || s.includes('cuadricep')) return 'cuadriceps';
  if (s.includes('femor') || s.includes('isquio')) return 'femoral';
  if (s.includes('glute')) return 'gluteos';
  if (s.includes('gemel') || s.includes('pantorrill')) return 'gemelos';
  if (s.includes('abduct')) return 'abductores';
  if (s.includes('aduct')) return 'aductores';
  if (s.includes('abdom') || s.includes('core')) return 'abdomen';
  if (s.includes('cardio') || s.includes('aerob')) return 'cardio';
  if (s.includes('full') || s.includes('cuerpo') || s.includes('entero')) return 'full_body';
  return 'otro';
}

/* ────────────────────────────────────────────────────
   CONSTRUCCIÓN DE LA GRILLA DE CATEGORÍAS
──────────────────────────────────────────────────── */
(function buildCategoryGrid() {
  const cats  = (categoriasDB && categoriasDB.length) ? categoriasDB : fallbackCats;
  const grids = { upper_body:'catGridUpper', lower_body:'catGridLower', other:'catGridOther' };

  cats.forEach(cat => {
    const grid = document.getElementById(grids[cat.grupo]);
    if (!grid) return;
    const icon = cat.icono || iconMap[(cat.nombre || '').toLowerCase()] || 'ti-dumbbell';

    const card = document.createElement('div');
    card.className = 'cat-card';
    card.setAttribute('role','listitem');
    card.setAttribute('tabindex','0');
    card.setAttribute('aria-label', cat.nombre + ': ver ejercicios');
    card.innerHTML = `<div class="cat-icon" aria-hidden="true"><i class="ti ${icon}"></i></div><span>${cat.nombre}</span>`;

    card.addEventListener('click',   () => catsDrillInto(cat.nombre));
    card.addEventListener('keydown', e => { if(e.key==='Enter'||e.key===' ') catsDrillInto(cat.nombre); });
    grid.appendChild(card);
  });
})();

/* ────────────────────────────────────────────────────
   DRILL-DOWN: Panel Cats → Panel Exercises
──────────────────────────────────────────────────── */
function catsDrillInto(catNombre) {
  _currentCategory = catNombre;

  /* Si estamos en modo reemplazo (single-select), desactivamos multi */
  const isSingle = _replaceModeActive;

  /* Cambiar header */
  document.getElementById('catsHeaderTitle').textContent = catNombre;
  document.getElementById('catsBtnBack').classList.remove('hidden');
  document.getElementById('catsSearchWrap').classList.remove('hidden');
  document.getElementById('catsSearchInput').value = '';

  /* Cambiar paneles */
  document.getElementById('panelCats').classList.add('hidden');
  const panelEx = document.getElementById('panelExercises');
  panelEx.classList.remove('hidden');

  /* Scroll top del sheet */
  document.getElementById('sheetCats').scrollTop = 0;

  /* Renderizar lista */
  renderExerciseList(catNombre, '', isSingle);
}

function catsDrillBack() {
  _currentCategory = null;

  document.getElementById('catsHeaderTitle').textContent = 'Grupo Muscular';
  document.getElementById('catsBtnBack').classList.add('hidden');
  document.getElementById('catsSearchWrap').classList.add('hidden');
  document.getElementById('panelCats').classList.remove('hidden');
  document.getElementById('panelExercises').classList.add('hidden');
  document.getElementById('catsConfirmBar').classList.remove('visible');

  document.getElementById('sheetCats').scrollTop = 0;
}

/* ────────────────────────────────────────────────────
   RENDER: Lista de ejercicios (con miniatura)
   isSingle = true → modo reemplazo (no multi-select)
──────────────────────────────────────────────────── */
function renderExerciseList(catNombre, filter, isSingle) {
  const list = document.getElementById('exList');
  list.innerHTML = '';

  /* Prioriza datos reales del catálogo PHP; si no, usa mock */
  let exercises = getExercisesForCategory(catNombre);

  if (filter) {
    const q = filter.toLowerCase();
    exercises = exercises.filter(ex => ex.nombre.toLowerCase().includes(q) || (ex.descripcion||'').toLowerCase().includes(q));
  }

  if (!exercises.length) {
    list.innerHTML = `<div class="ex-list-empty"><i class="ti ti-mood-empty" style="font-size:2rem;display:block;margin-bottom:8px"></i>Sin ejercicios para esta categoría</div>`;
    return;
  }

  exercises.forEach(ex => {
    const isSelected = selectedExercises.has(ex.id);
    const item = document.createElement('div');
    item.className = 'ex-list-item' + (isSelected ? ' selected' : '');
    item.dataset.exId = ex.id;
    item.setAttribute('role','checkbox');
    item.setAttribute('aria-checked', isSelected ? 'true' : 'false');
    item.setAttribute('tabindex','0');
    item.setAttribute('aria-label', ex.nombre);

    /* Miniatura: imagen si existe, ícono fallback si no */
    const thumbInner = ex.imagen_path
      ? `<img src="${getExerciseThumbUrl(ex.imagen_path)}" alt="${ex.nombre}" loading="lazy">`
      : `<i class="ti ti-dumbbell" aria-hidden="true"></i>`;

    item.innerHTML = `
      <div class="ex-li-thumb" aria-hidden="true">${thumbInner}</div>
      <div class="ex-li-body">
        <div class="ex-li-name">${ex.nombre}</div>
        ${ex.descripcion ? `<div class="ex-li-desc">${ex.descripcion}</div>` : ''}
      </div>
      <div class="ex-li-check" aria-hidden="true"><i class="ti ti-check"></i></div>`;

    item.addEventListener('click',   () => toggleExerciseSelection(ex, item, isSingle));
    item.addEventListener('keydown', e => { if(e.key==='Enter'||e.key===' ') toggleExerciseSelection(ex, item, isSingle); });
    list.appendChild(item);
  });
}

/* ────────────────────────────────────────────────────
   TOGGLE: seleccionar / deseleccionar ejercicio
──────────────────────────────────────────────────── */
function toggleExerciseSelection(ex, itemEl, isSingle) {
  if (isSingle) {
    /* Modo reemplazo: confirmar inmediatamente */
    closeSheet('sheetCats');
    _replaceModeActive = false;
    if (activeExBlockEl) {
      const nameEl = document.getElementById('exName_' + activeExBlockEl.dataset.idx);
      const thumbEl = activeExBlockEl.querySelector('.ex-thumb');
      if (nameEl) nameEl.textContent = ex.nombre;
      if (thumbEl) {
        thumbEl.innerHTML = ex.imagen_path
          ? `<img src="${getExerciseThumbUrl(ex.imagen_path)}" alt="${ex.nombre}" style="width:100%;height:100%;object-fit:cover;border-radius:50%;" loading="lazy">`
          : `<i class="ti ti-dumbbell"></i>`;

      }
    }
    activeExBlockEl = null;
    selectedExercises.clear();
    return;
  }

  /* Multi-select */
  if (selectedExercises.has(ex.id)) {
    selectedExercises.delete(ex.id);
    itemEl.classList.remove('selected');
    itemEl.setAttribute('aria-checked','false');
  } else {
    selectedExercises.set(ex.id, ex);
    itemEl.classList.add('selected');
    itemEl.setAttribute('aria-checked','true');
  }

  /* Micro-animación del checkmark ya manejada por CSS transition */
  updateConfirmBar();
}

function updateConfirmBar() {
  const count = selectedExercises.size;
  const bar   = document.getElementById('catsConfirmBar');
  const cnt   = document.getElementById('confirmCount');
  cnt.textContent = count;
  bar.classList.toggle('visible', count > 0);
  /* Actualizar aria */
  document.getElementById('catsBtnConfirm').setAttribute('aria-label',
    count > 0 ? `Agregar ${count} ejercicio${count>1?'s':''} al canvas` : 'Sin ejercicios seleccionados'
  );
}

/* ────────────────────────────────────────────────────
   SEARCH: filtrar ejercicios en tiempo real (RAF-debounced para 60fps en móvil)
──────────────────────────────────────────────────── */
let _catsFilterRaf = null;
function catsFilterExercises(value) {
  if (_catsFilterRaf) cancelAnimationFrame(_catsFilterRaf);
  _catsFilterRaf = requestAnimationFrame(() => {
    renderExerciseList(_currentCategory, value, Boolean(_replaceModeActive));
    /* Restaurar estado de selección visualmente */
    if (!_replaceModeActive) {
      document.querySelectorAll('.ex-list-item').forEach(item => {
        const id = item.dataset.exId;
        if (selectedExercises.has(id)) item.classList.add('selected');
      });
    }
  });
}

/* ────────────────────────────────────────────────────
   CONFIRM: Inyectar ejercicios al Canvas
──────────────────────────────────────────────────── */
function confirmSelection() {
  if (!selectedExercises.size) return;

  const toAdd = [...selectedExercises.values()];
  closeSheet('sheetCats');

  /* Limpiar estado */
  selectedExercises.clear();
  catsDrillBack();
  updateConfirmBar();

  /* Inyectar ejercicios con delay escalonado para animación fluida */
  toAdd.forEach((ex, i) => {
    setTimeout(() => addExercise(ex), i * 80);
  });
  actualizarBotonPlantilla('guardar');
}

/* ────────────────────────────────────────────────────
   OPEN: abrir modal categorías (reset estado)
──────────────────────────────────────────────────── */
function openCategorySheet() {
  /* Si no es modo replace, limpiamos selección previa al abrir */
  if (!_replaceModeActive) selectedExercises.clear();
  /* Si veníamos del panel ejercicios, volvemos al panel cats */
  catsDrillBack();
  updateConfirmBar();
  openSheet('sheetCats','overlayCats');
}

/* ────────────────────────────────────────────────────
   HELPER: obtener ejercicios por categoría
   → Prioriza catálogo PHP; si vacío, usa mock
──────────────────────────────────────────────────── */
function getExercisesForCategory(catNombre) {
  const targetCanon = getCanonicalMuscleGroup(catNombre);

  // 1. Filtrar ejercicios reales de la base de datos pertenecientes a la categoría
  const fromDB = (catalogoEjercicios || []).filter(e => {
    if (e.categoria_nombre && getCanonicalMuscleGroup(e.categoria_nombre) === targetCanon) return true;
    return getCanonicalMuscleGroup(e.grupo_muscular) === targetCanon;
  });

  if (fromDB.length) {
    return fromDB;
  }

  // 2. Fallback a mock si la categoría en BD está completamente vacía
  for (const mockCat in mockExercises) {
    if (getCanonicalMuscleGroup(mockCat) === targetCanon) {
      return mockExercises[mockCat] || [];
    }
  }

  return [];
}

/* ═══════════════════════════════════════════════════
   VISTA A — Canvas: añadir ejercicio
   Acepta: objeto { id, nombre, descripcion, imagen_path, tipo_implemento, unidad_carga, series }
           o string (retrocompat con replaceExercise)
═══════════════════════════════════════════════════ */
const typeLabels = { calentamiento:'W', normal:null, fallo:'F', drop:'D' };
const typeNames  = { calentamiento:'calentamiento', normal:'normal', fallo:'fallo', drop:'drop set' };

function addExercise(exOrName) {
  /* Normalizar: acepta string o objeto de ejercicio */
  const ex = (typeof exOrName === 'string')
    ? { id: null, nombre: exOrName, descripcion: '', imagen_path: null, tipo_implemento: null, unidad_carga: null }
    : exOrName;

  ejercicioCount++;
  const idx   = ejercicioCount;
  const block = document.createElement('div');
  block.className    = 'ex-block';
  block.dataset.idx  = idx;
  /* Guardamos metadatos del ejercicio en el bloque para el payload */
  if (ex.id)          block.dataset.catId  = ex.id;
  if (ex.imagen_path) block.dataset.img    = ex.imagen_path;

  // Clasificación de implemento inicial inteligente
  let impl = ex.tipo_implemento || null;
  let unit = ex.unidad_carga || 'kg';
  if (!impl) {
    const nomLower = (ex.nombre || '').toLowerCase();
    if (nomLower.includes('mancuerna') || nomLower.includes('dumbbell')) {
      impl = 'mancuerna';
      unit = 'kg';
    } else if (nomLower.includes('polea') || nomLower.includes('cable') || nomLower.includes('maquina') || nomLower.includes('máquina') || nomLower.includes('prensa') || nomLower.includes('jalon') || nomLower.includes('jalón')) {
      impl = 'polea_maquina';
      unit = (unit === 'placas') ? 'placas' : 'kg';
    } else if (nomLower.includes('dominada') || nomLower.includes('fondo') || nomLower.includes('flexion') || nomLower.includes('flexión') || nomLower.includes('push up') || nomLower.includes('pull up') || nomLower.includes('abdominal') || nomLower.includes('crunch') || nomLower.includes('plancha') || nomLower.includes('bodyweight')) {
      impl = 'sin_peso';
      unit = 'ninguna';
    } else {
      impl = 'barra';
      unit = 'kg';
    }
  }
  if (impl === 'sin_peso') unit = 'ninguna';

  block.dataset.implemento = impl;
  block.dataset.unidad     = unit;

  block.setAttribute('role','listitem');
  block.setAttribute('aria-label','Ejercicio: ' + ex.nombre);
  block.setAttribute('draggable','true');

  /* Miniatura: imagen si existe, ícono fallback */
  const thumbContent = ex.imagen_path
    ? `<img src="${getExerciseThumbUrl(ex.imagen_path)}" alt="${ex.nombre}"
            style="width:100%;height:100%;object-fit:cover;border-radius:50%;position:absolute;inset:0;"
            loading="lazy">`
    : `<i class="ti ti-dumbbell" aria-hidden="true"></i>`;

  const labelColWeight = (impl === 'mancuerna')
    ? 'KG (c/u) ×2'
    : (impl === 'polea_maquina' && unit === 'placas')
      ? 'PLACAS'
      : (impl === 'sin_peso')
        ? 'SIN PESO'
        : 'KG';

  block.innerHTML = `
    <div class="ex-block-head">
      <div class="ex-thumb" aria-hidden="true" style="position:relative;overflow:hidden;">${thumbContent}</div>
      <div class="ex-name" id="exName_${idx}">${ex.nombre}</div>
      <button type="button" class="ex-btn-dots"
              onclick="openExOptions(this.closest('.ex-block'))"
              aria-label="Opciones de ${ex.nombre}" aria-haspopup="dialog">
        <i class="ti ti-dots-vertical" aria-hidden="true"></i>
      </button>
    </div>

    <!-- Toolbar de Implemento y Selector Rápido KG / Placas -->
    <div class="ex-impl-toolbar" id="implToolbar_${idx}">
      <div class="ex-impl-chips" role="group" aria-label="Seleccionar implemento de entrenamiento">
        <button type="button" class="impl-chip ${impl==='mancuerna'?'active':''}" data-impl="mancuerna"
                onclick="cambiarImplemento(${idx}, 'mancuerna')" title="Mancuernas (por mano / lado)">
          <i class="ti ti-barbell"></i> Mancuernas (×2)
        </button>
        <button type="button" class="impl-chip ${impl==='barra'?'active':''}" data-impl="barra"
                onclick="cambiarImplemento(${idx}, 'barra')" title="Barra / Peso libre">
          <i class="ti ti-barbell-off"></i> Barra / Libre
        </button>
        <button type="button" class="impl-chip ${impl==='polea_maquina'?'active':''}" data-impl="polea_maquina"
                onclick="cambiarImplemento(${idx}, 'polea_maquina')" title="Polea o Máquina de placas">
          <i class="ti ti-circuit-switch-open"></i> Polea / Máq
        </button>
        <button type="button" class="impl-chip ${impl==='sin_peso'?'active':''}" data-impl="sin_peso"
                onclick="cambiarImplemento(${idx}, 'sin_peso')" title="Peso corporal / Sin carga externa">
          <i class="ti ti-user-check"></i> Sin peso
        </button>
      </div>

      <div class="ex-unit-toggle" id="unitToggle_${idx}" style="${impl!=='sin_peso'?'display:flex':'display:none'}">
        <span class="unit-toggle-text">Unidad</span>
        <div class="unit-pills-group">
          <button type="button" class="unit-pill-btn ${unit==='kg'?'active':''}" data-unit="kg"
                  onclick="cambiarUnidad(${idx}, 'kg')">KG</button>
          <button type="button" class="unit-pill-btn ${unit==='lbs'?'active':''}" data-unit="lbs"
                  onclick="cambiarUnidad(${idx}, 'lbs')">LBS</button>
          <button type="button" class="unit-pill-btn ${unit==='placas'?'active':''}" data-unit="placas" id="btnPlacas_${idx}"
                  style="${impl==='polea_maquina'?'':'display:none;'}"
                  onclick="cambiarUnidad(${idx}, 'placas')">Placas</button>
        </div>
      </div>
    </div>

    <div class="ex-rest-row" id="restRow_${idx}" onclick="agregarDescansoEjercicio(${idx})"
         role="button" tabindex="0" aria-label="Agregar hilera de descanso">
      <i class="ti ti-clock-plus" style="font-size:.98rem;color:var(--accent)" aria-hidden="true"></i>
      <span class="ex-rest-label ex-rest-toggle-label">Descanso <strong id="restCountLbl_${idx}" style="opacity:0.8;">+ Agregar</strong></span>
    </div>

    <div class="set-cols" id="setCols_${idx}" aria-hidden="true">
      <div class="set-col-label">SERIE</div>
      <div class="set-col-label label-weight" id="colWeight_${idx}">${labelColWeight}</div>
      <div class="set-col-label">REPS</div>
      <div class="set-col-label rir-toggle-header" onclick="toggleRirExercise(${idx})" role="button" tabindex="0" title="Toca para activar/desactivar RIR opcional">
        RIR <span class="rir-status-pill">ON</span>
      </div>
    </div>

    <div class="sets-body" id="setsBody_${idx}" role="list" aria-label="Series"></div>

    <button type="button" class="btn-add-set" onclick="addSet(${idx})"
            aria-label="Agregar serie a ${ex.nombre}">
      <i class="ti ti-plus" aria-hidden="true"></i> Agregar Serie
    </button>`;

  document.getElementById('exerciseCanvas').appendChild(block);
  initDragHandlers(block);

  if (Array.isArray(ex.series) && ex.series.length > 0) {
    ex.series.forEach(s => {
      addSet(idx);
      const rows = block.querySelectorAll('.set-row');
      const lastRow = rows[rows.length - 1];
      if (lastRow) {
        const badge = lastRow.querySelector('.set-badge');
        const tipoSerie = s.tipo_serie || s.tipo || 'normal';
        if (badge) {
          badge.dataset.type = tipoSerie;
          badge.textContent = (tipoSerie === 'normal') ? lastRow.dataset.serieNum : (typeLabels[tipoSerie] || lastRow.dataset.serieNum);
          badge.setAttribute('aria-label', `Serie ${lastRow.dataset.serieNum}, tipo: ${typeNames[tipoSerie] || tipoSerie}. Toca para cambiar`);
        }
        const wInput = lastRow.querySelector('.set-input-weight');
        const pesoVal = (s.kg_objetivo !== null && s.kg_objetivo !== undefined && s.kg_objetivo !== '') ? s.kg_objetivo : (s.peso ?? s.kg ?? null);
        if (wInput && pesoVal !== null && pesoVal !== undefined && pesoVal !== '') {
          wInput.value = pesoVal;
          actualizarHintMancuerna(wInput);
        }
        const rInput = lastRow.querySelector('.set-input-reps');
        const repsVal = (s.reps_objetivo !== null && s.reps_objetivo !== undefined && s.reps_objetivo !== '') ? s.reps_objetivo : (s.reps ?? s.repeticiones ?? null);
        if (rInput && repsVal !== null && repsVal !== undefined && repsVal !== '') {
          rInput.value = repsVal;
        }
        const rirInput = lastRow.querySelector('.set-input-rir');
        const rirVal = (s.rir !== null && s.rir !== undefined && s.rir !== '') ? s.rir : null;
        if (rirInput && rirVal !== null) {
          rirInput.value = rirVal;
        }
        syncRowDisplay(lastRow);
      }
    });
  } else {
    const countSets = (typeof ex.series === 'number' && ex.series > 0) ? ex.series : (parseInt(ex.series || 1) || 1);
    for (let si = 0; si < countSets; si++) {
      addSet(idx);
      const rows = block.querySelectorAll('.set-row');
      const lastRow = rows[rows.length - 1];
      if (lastRow) {
        if (ex.repeticiones) {
          const rInput = lastRow.querySelector('.set-input-reps');
          if (rInput) rInput.value = ex.repeticiones;
        }
        syncRowDisplay(lastRow);
        if (ex.rir !== undefined && ex.rir !== null && ex.rir !== '') {
          const rirInput = lastRow.querySelector('.set-input-rir');
          if (rirInput) rirInput.value = ex.rir;
        }
      }
    }
  }

  // Restaurar estado RIR desmarcado si corresponde
  if (ex.rir_desmarcado || ex.rir === null) {
    const hasAnyRir = Array.isArray(ex.series) && ex.series.some(s => s && s.rir !== null && s.rir !== undefined && s.rir !== '');
    if (ex.rir_desmarcado || (!hasAnyRir && ex.rir === null)) {
      block.classList.add('rir-disabled');
      const rirPill = block.querySelector('.rir-status-pill');
      if (rirPill) rirPill.textContent = 'OFF';
      block.querySelectorAll('.set-input-rir').forEach(inp => { inp.value = ''; inp.disabled = true; });
    }
  }

  // Restaurar descansos posicionados por serie (o descanso legacy al final)
  const rawDescMap = (ex.descansos && typeof ex.descansos === 'object' && !Array.isArray(ex.descansos))
    ? ex.descansos
    : null;
  const descEntries = rawDescMap
    ? Object.entries(rawDescMap)
        .map(([k, v]) => [parseInt(k, 10), parseInt(v, 10)])
        .filter(([k, v]) => k >= 1 && v > 0)
        .sort((a, b) => a[0] - b[0])
    : ((ex.descanso_segundos && parseInt(ex.descanso_segundos, 10) > 0)
        ? [[block.querySelectorAll('.set-row').length, parseInt(ex.descanso_segundos, 10)]]
        : []);

  descEntries.forEach(([afterSerie, segs]) => {
    insertarFilaDescansoBuilder(idx, segs, afterSerie);
  });
  actualizarResumenDescansosBuilder(idx);

  updateCanvasHeader();
  setTimeout(() => block.scrollIntoView({behavior:'smooth',block:'nearest'}), 60);
}


/* ═══════════════════════════════════════════════════════════════
   DRUM WHEEL PICKER (ROSCAS iOS 3D) — LÓGICA Y SINCRONIZACIÓN
   ═══════════════════════════════════════════════════════════════ */
let currentWheelRow = null;
let currentWheelBlock = null;

function syncRowDisplay(row) {
  if (!row) return;
  const wInp = row.querySelector('.set-input-weight');
  const wDisp = row.querySelector('.set-weight-display');
  if (wInp && wDisp) {
    const val = wInp.value;
    const isSinPeso = row.closest('.ex-block')?.dataset.implemento === 'sin_peso';
    if (isSinPeso) {
      wDisp.textContent = 'Sin peso';
      wDisp.removeAttribute('data-empty');
    } else if (val !== '' && val !== null && val !== '0') {
      wDisp.textContent = val;
      wDisp.removeAttribute('data-empty');
    } else {
      wDisp.textContent = '—';
      wDisp.setAttribute('data-empty', 'true');
    }
  }

  const rInp = row.querySelector('.set-input-reps');
  const rDisp = row.querySelector('.set-reps-display');
  if (rInp && rDisp) {
    const val = rInp.value;
    if (val !== '' && val !== null) {
      rDisp.textContent = val;
      rDisp.removeAttribute('data-empty');
    } else {
      rDisp.textContent = '—';
      rDisp.setAttribute('data-empty', 'true');
    }
  }
}

function abrirWheelPicker(row, focusTarget) {
  currentWheelRow = row;
  currentWheelBlock = row.closest('.ex-block');
  if (!currentWheelRow || !currentWheelBlock) return;

  const sNum = currentWheelRow.dataset.serieNum || '1';
  const exName = currentWheelBlock.querySelector('.ex-name')?.textContent.trim() || 'Ejercicio';
  const impl = currentWheelBlock.dataset.implemento || 'barra';
  const unit = currentWheelBlock.dataset.unidad || 'kg';

  const titEl = document.getElementById('wheelPickerTitle');
  const subEl = document.getElementById('wheelPickerSub');
  if (titEl) titEl.textContent = `Serie ${sNum}`;
  if (subEl) subEl.textContent = exName;

  const lblCarga = document.getElementById('lblWheelCarga');
  const lblReps = document.getElementById('lblWheelReps');
  if (lblCarga) {
    if (impl === 'sin_peso') lblCarga.textContent = 'SIN PESO';
    else if (unit === 'placas') lblCarga.textContent = 'PLACAS';
    else if (unit === 'lbs') lblCarga.textContent = 'CARGA (LBS)';
    else lblCarga.textContent = 'CARGA (KG)';
  }
  if (lblReps) lblReps.textContent = 'REPETICIONES';

  const colCarga = document.getElementById('wheelColCarga');
  const colReps = document.getElementById('wheelColReps');
  if (!colCarga || !colReps) return;

  // 1. Población Columna Carga
  colCarga.innerHTML = '';
  if (impl === 'sin_peso') {
    const item = document.createElement('div');
    item.className = 'wheel-item active';
    item.dataset.val = '0';
    item.textContent = 'Sin peso';
    colCarga.appendChild(item);
  } else if (unit === 'placas') {
    for (let p = 1; p <= 30; p++) {
      const item = document.createElement('div');
      item.className = 'wheel-item';
      item.dataset.val = String(p);
      item.textContent = String(p);
      const curIdx = p - 1;
      item.onclick = () => {
        colCarga.scrollTop = curIdx * 40;
      };
      colCarga.appendChild(item);
    }
  } else {
    // KG o LBS: de 0 a 350 en saltos de 2.5
    for (let w = 0; w <= 350; w += 2.5) {
      const valStr = (w % 1 === 0) ? String(w) : w.toFixed(1);
      const item = document.createElement('div');
      item.className = 'wheel-item';
      item.dataset.val = valStr;
      item.textContent = valStr;
      const curIdx = Math.round(w / 2.5);
      item.onclick = () => {
        colCarga.scrollTop = curIdx * 40;
      };
      colCarga.appendChild(item);
    }
  }

  // 2. Población Columna Repeticiones: de 1 a 100 de 1 en 1
  colReps.innerHTML = '';
  for (let r = 1; r <= 100; r++) {
    const item = document.createElement('div');
    item.className = 'wheel-item';
    item.dataset.val = String(r);
    item.textContent = String(r);
    const curIdx = r - 1;
    item.onclick = () => {
      colReps.scrollTop = curIdx * 40;
    };
    colReps.appendChild(item);
  }

  // 3. Obtener valores actuales
  const curWeightInput = currentWheelRow.querySelector('.set-input-weight');
  const curRepsInput = currentWheelRow.querySelector('.set-input-reps');

  let curWeightVal = (curWeightInput && curWeightInput.value !== '') ? parseFloat(curWeightInput.value) : 20;
  if (isNaN(curWeightVal) || curWeightVal < 0) curWeightVal = (impl === 'sin_peso') ? 0 : 20;

  let curRepsVal = (curRepsInput && curRepsInput.value !== '') ? parseInt(curRepsInput.value, 10) : 10;
  if (isNaN(curRepsVal) || curRepsVal < 1) curRepsVal = 10;

  // 4. Posicionar scrolls de las roscas
  setTimeout(() => {
    if (impl === 'sin_peso') {
      colCarga.scrollTop = 0;
      actualizarWheelActivo(colCarga, '0');
    } else if (unit === 'placas') {
      const pIdx = Math.max(0, Math.min(29, Math.round(curWeightVal) - 1));
      colCarga.scrollTop = pIdx * 40;
      actualizarWheelActivo(colCarga, String(pIdx + 1));
    } else {
      const roundKg = Math.round(curWeightVal / 2.5) * 2.5;
      const wIdx = Math.max(0, Math.min(140, Math.round(roundKg / 2.5)));
      colCarga.scrollTop = wIdx * 40;
      const vStr = (roundKg % 1 === 0) ? String(roundKg) : roundKg.toFixed(1);
      actualizarWheelActivo(colCarga, vStr);
    }

    const rIdx = Math.max(0, Math.min(99, curRepsVal - 1));
    colReps.scrollTop = rIdx * 40;
    actualizarWheelActivo(colReps, String(curRepsVal));
  }, 35);

  // Abrir Bottom Sheet
  openSheet('sheetWheelPicker', 'overlayWheelPicker');
}

function actualizarWheelActivo(col, targetVal) {
  const items = col.querySelectorAll('.wheel-item');
  items.forEach(it => {
    it.classList.toggle('active', it.dataset.val === targetVal);
  });
}

function initWheelEvents() {
  const colCarga = document.getElementById('wheelColCarga');
  const colReps = document.getElementById('wheelColReps');

  if (colCarga && !colCarga._hasWheelInit) {
    colCarga._hasWheelInit = true;
    colCarga.addEventListener('scroll', () => {
      clearTimeout(colCarga._t);
      colCarga._t = setTimeout(() => {
        const idx = Math.max(0, Math.round(colCarga.scrollTop / 40));
        const items = colCarga.querySelectorAll('.wheel-item');
        items.forEach((it, i) => it.classList.toggle('active', i === idx));
        const activeItem = items[idx];
        if (activeItem && currentWheelRow) {
          const val = activeItem.dataset.val;
          const wInp = currentWheelRow.querySelector('.set-input-weight');
          if (wInp) {
            wInp.value = val;
            actualizarHintMancuerna(wInp);
          }
          syncRowDisplay(currentWheelRow);
        }
      }, 45);
    }, { passive: true });
  }

  if (colReps && !colReps._hasWheelInit) {
    colReps._hasWheelInit = true;
    colReps.addEventListener('scroll', () => {
      clearTimeout(colReps._t);
      colReps._t = setTimeout(() => {
        const idx = Math.max(0, Math.round(colReps.scrollTop / 40));
        const items = colReps.querySelectorAll('.wheel-item');
        items.forEach((it, i) => it.classList.toggle('active', i === idx));
        const activeItem = items[idx];
        if (activeItem && currentWheelRow) {
          const val = activeItem.dataset.val;
          const rInp = currentWheelRow.querySelector('.set-input-reps');
          if (rInp) {
            rInp.value = val;
          }
          syncRowDisplay(currentWheelRow);
        }
      }, 45);
    }, { passive: true });
  }
}

function cerrarWheelPicker() {
  if (currentWheelRow) {
    syncRowDisplay(currentWheelRow);
  }
  closeSheet('sheetWheelPicker');
}

function copiarValoresATodasLasSeries() {
  if (!currentWheelRow || !currentWheelBlock) return;
  const wInp = currentWheelRow.querySelector('.set-input-weight');
  const rInp = currentWheelRow.querySelector('.set-input-reps');
  const peso = wInp ? wInp.value : '';
  const reps = rInp ? rInp.value : '';

  currentWheelBlock.querySelectorAll('.set-row').forEach(row => {
    const rwInp = row.querySelector('.set-input-weight');
    const rrInp = row.querySelector('.set-input-reps');
    if (rwInp && row.closest('.ex-block')?.dataset.implemento !== 'sin_peso') {
      rwInp.value = peso;
      actualizarHintMancuerna(rwInp);
    }
    if (rrInp) {
      rrInp.value = reps;
    }
    syncRowDisplay(row);
  });

  if (typeof Xp !== 'undefined' && Xp.toast) {
    Xp.toast('success', 'Valores aplicados a todas las series.');
  }
  cerrarWheelPicker();
}

function actualizarResumenDescansosBuilder(exIdx) {
  const body = document.getElementById('setsBody_' + exIdx);
  const lbl  = document.getElementById('restCountLbl_' + exIdx);
  if (!body || !lbl) return;
  const setCount  = body.querySelectorAll(':scope > .set-row').length;
  const restCount = body.querySelectorAll(':scope > .xp-rest-builder-row').length;
  lbl.textContent = restCount > 0 ? `+ Agregar (${restCount}/${setCount})` : '+ Agregar';
}

function insertarFilaDescansoBuilder(exIdx, segundosIniciales = 0, despuesDeSerie = null) {
  const body = document.getElementById('setsBody_' + exIdx);
  if (!body) return false;
  const setRows = Array.from(body.querySelectorAll(':scope > .set-row'));
  if (!setRows.length) return false;

  const restRows = body.querySelectorAll(':scope > .xp-rest-builder-row');
  if (restRows.length >= setRows.length) {
    if (typeof Xp !== 'undefined' && Xp.toast) {
      Xp.toast('warning', `Puedes añadir hasta ${setRows.length} descansos (uno por cada serie).`);
    }
    return false;
  }

  const occupied = window.xpGetOccupiedRestSlots ? window.xpGetOccupiedRestSlots(body, null) : new Set();
  let slot = (despuesDeSerie !== null && despuesDeSerie >= 1 && despuesDeSerie <= setRows.length && !occupied.has(despuesDeSerie))
    ? despuesDeSerie
    : null;

  if (slot === null) {
    // Preferir el final del ejercicio; si ya está ocupado, elegir el último slot libre
    for (let s = setRows.length; s >= 1; s--) {
      if (!occupied.has(s)) { slot = s; break; }
    }
  }
  if (slot === null) return false;

  const sec = Math.max(0, Math.min(3600, parseInt(segundosIniciales, 10) || 0));
  const mmss = window.xpFormatRestMMSS ? window.xpFormatRestMMSS(sec) : '00:00';

  const row = document.createElement('div');
  row.className = 'xp-rest-builder-row';
  row.dataset.segundos = String(sec);
  row.dataset.afterSerie = String(slot);
  row.setAttribute('draggable', 'false');
  row.innerHTML = `
    <span class="xp-rest-drag-handle" title="Arrastra entre series o hasta el final" aria-label="Mover descanso">
      <i class="ti ti-grip-vertical"></i>
    </span>
    <button type="button" class="xp-rest-time-box ${sec === 0 ? 'is-zero' : ''}" title="Toca para elegir minutos y segundos">${mmss}</button>
    <button type="button" class="xp-rest-del-btn" title="Quitar descanso" aria-label="Quitar descanso"><i class="ti ti-x"></i></button>
  `;

  const timeBtn = row.querySelector('.xp-rest-time-box');
  timeBtn?.addEventListener('click', (e) => {
    e.stopPropagation();
    const curSec = parseInt(row.dataset.segundos || '0', 10) || 0;
    if (typeof window.xpOpenRestWheelModal === 'function') {
      window.xpOpenRestWheelModal(curSec, (newSec, formatted) => {
        row.dataset.segundos = String(newSec);
        timeBtn.textContent = formatted;
        timeBtn.classList.toggle('is-zero', newSec === 0);
      });
    }
  });

  row.querySelector('.xp-rest-del-btn')?.addEventListener('click', (e) => {
    e.stopPropagation();
    row.remove();
    actualizarResumenDescansosBuilder(exIdx);
  });

  setRows[slot - 1].insertAdjacentElement('afterend', row);
  if (typeof window.xpBindRestRowDrag === 'function') {
    window.xpBindRestRowDrag(row, () => actualizarResumenDescansosBuilder(exIdx));
  }
  actualizarResumenDescansosBuilder(exIdx);
  return true;
}

function agregarDescansoEjercicio(exIdx) {
  // Sin abrir modal: inserta una casilla rectangular 00:00 deslizable entre series y al final
  insertarFilaDescansoBuilder(exIdx, 0, null);
}

function toggleRestTimer(rowEl) {
  const block = rowEl?.closest('.ex-block');
  if (block && block.dataset.idx) {
    agregarDescansoEjercicio(block.dataset.idx);
  }
}

/* ═══════════════════════════════════════════════════
   SERIES — añadir / cambiar tipo / eliminar
═══════════════════════════════════════════════════ */
function prevenirExcesoMax(e, maxVal) {
  const controlKeys = ['Backspace', 'Tab', 'Enter', 'Delete', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'];
  if (controlKeys.includes(e.key) || e.ctrlKey || e.metaKey || e.altKey) {
    return;
  }
  if (!/[\d.,]/.test(e.key)) return;

  const input = e.target;
  const start = input.selectionStart ?? input.value.length;
  const end = input.selectionEnd ?? input.value.length;
  const current = input.value;
  const simulatedStr = current.slice(0, start) + e.key.replace(',', '.') + current.slice(end);
  const nextVal = parseFloat(simulatedStr);
  const max = (maxVal !== undefined) ? maxVal : parseFloat(input.getAttribute('max') || input.dataset.max || 9999);

  if (!isNaN(nextVal) && nextVal > max) {
    e.preventDefault();
  }
}

function validarMaxInput(input, maxVal) {
  const max = (maxVal !== undefined) ? maxVal : parseFloat(input.getAttribute('max') || input.dataset.max || 9999);
  if (input.value === '') return;
  const val = parseFloat(input.value);
  if (!isNaN(val) && val > max) {
    input.value = max;
  } else if (!isNaN(val) && val < 0) {
    input.value = 0;
  }
}

function validarMaxCarga(input, maxVal) {
  validarMaxInput(input, maxVal);
}

function addSet(exIdx) {
  const body = document.getElementById('setsBody_' + exIdx);
  if (!body) return;

  const currentCount = body.querySelectorAll('.set-row').length;
  if (currentCount >= 12) {
    return;
  }

  const block = body.closest('.ex-block');
  const impl  = block?.dataset.implemento || 'barra';
  const unit  = block?.dataset.unidad || 'kg';

  const num  = currentCount + 1;
  const row  = document.createElement('div');
  row.className      = 'set-row';
  row.dataset.serieNum = num;
  row.setAttribute('role','listitem');

  /* Badge de tipo */
  const badge = document.createElement('div');
  badge.className      = 'set-badge';
  badge.dataset.type   = 'normal';
  badge.textContent    = num;
  badge.setAttribute('tabindex','0');
  badge.setAttribute('role','button');
  badge.setAttribute('aria-label','Serie ' + num + ', tipo: normal. Toca para cambiar');
  badge.onclick  = () => openSetTypeSheet(badge);
  badge.onkeydown = e => { if(e.key==='Enter'||e.key===' ') openSetTypeSheet(badge); };
  row.appendChild(badge);

  // Columna Carga con Rosca Drum Wheel
  const weightWrap = document.createElement('div');
  weightWrap.className = 'set-weight-cell';

  if (impl === 'sin_peso') {
    weightWrap.innerHTML = `
      <div class="set-bodyweight-pill" title="Sin peso / Peso corporal">
        <i class="ti ti-user-check"></i> Sin peso
      </div>
      <input type="hidden" class="set-input set-input-weight" value="0">`;
  } else {
    weightWrap.innerHTML = `
      <div class="set-wheel-trigger set-weight-trigger" onclick="abrirWheelPicker(this.closest('.set-row'), 'weight')" role="button" tabindex="0" title="Toca para ajustar carga con la rosca">
        <span class="set-val-display set-weight-display">—</span>
        <input type="hidden" class="set-input set-input-weight" value="">
      </div>
      <span class="dumbbell-hint" style="display:none"></span>`;
  }
  row.appendChild(weightWrap);

  // Columna REPS con Rosca Drum Wheel
  const repsWrap = document.createElement('div');
  repsWrap.innerHTML = `
    <div class="set-wheel-trigger set-reps-trigger" onclick="abrirWheelPicker(this.closest('.set-row'), 'reps')" role="button" tabindex="0" title="Toca para ajustar repeticiones con la rosca">
      <span class="set-val-display set-reps-display">—</span>
      <input type="hidden" class="set-input set-input-reps" value="">
    </div>`;
  row.appendChild(repsWrap);

  // Columna RIR (máximo RIR 5)
  const rirWrap = document.createElement('div');
  rirWrap.innerHTML = `<input type="number" class="set-input set-input-rir" placeholder="RIR" min="0" max="5" step="1" inputmode="numeric" aria-label="Reps en Reserva (0-5)" onkeydown="prevenirExcesoMax(event, 5)" oninput="validarMaxInput(this, 5)">`;
  row.appendChild(rirWrap);

  body.appendChild(row);
  syncRowDisplay(row);
}

/* ═══════════════════════════════════════════════════
   CONTROLADORES DE IMPLEMENTO Y UNIDAD DE CARGA
═══════════════════════════════════════════════════ */
function cambiarImplemento(exIdx, nuevoImpl) {
  const block = document.querySelector(`.ex-block[data-idx="${exIdx}"]`);
  if (!block) return;

  block.dataset.implemento = nuevoImpl;

  // Actualizar chips activos
  block.querySelectorAll('.impl-chip').forEach(btn => {
    btn.classList.toggle('active', btn.dataset.impl === nuevoImpl);
  });

  const unitToggle = document.getElementById('unitToggle_' + exIdx);
  const colWeight  = document.getElementById('colWeight_' + exIdx);
  const btnPlacas  = document.getElementById('btnPlacas_' + exIdx);

  if (nuevoImpl === 'sin_peso') {
    if (unitToggle) unitToggle.style.display = 'none';
    block.dataset.unidad = 'ninguna';
  } else {
    if (unitToggle) unitToggle.style.display = 'flex';
    if (btnPlacas) btnPlacas.style.display = (nuevoImpl === 'polea_maquina') ? '' : 'none';
    if (!block.dataset.unidad || block.dataset.unidad === 'ninguna' || (block.dataset.unidad === 'placas' && nuevoImpl !== 'polea_maquina')) {
      block.dataset.unidad = 'kg';
    }
  }

  const unit = block.dataset.unidad || 'kg';
  if (unitToggle) {
    unitToggle.querySelectorAll('.unit-pill-btn').forEach(btn => {
      btn.classList.toggle('active', btn.dataset.unit === unit);
    });
  }

  // Actualizar label de columna
  if (colWeight) {
    if (nuevoImpl === 'sin_peso') colWeight.textContent = 'SIN PESO';
    else if (unit === 'placas') colWeight.textContent = 'PLACAS';
    else if (unit === 'lbs') colWeight.textContent = (nuevoImpl === 'mancuerna') ? 'LBS (c/u) ×2' : 'PESO (LBS)';
    else colWeight.textContent = (nuevoImpl === 'mancuerna') ? 'KG (c/u) ×2' : 'PESO (KG)';
  }

  // Actualizar filas de series existentes
  block.querySelectorAll('.set-row').forEach(row => {
    const weightCell = row.querySelector('.set-weight-cell');
    if (!weightCell) return;
    if (nuevoImpl === 'sin_peso') {
      weightCell.innerHTML = `
        <div class="set-bodyweight-pill" title="Sin peso / Peso corporal">
          <i class="ti ti-user-check"></i> Sin peso
        </div>
        <input type="hidden" class="set-input set-input-weight" value="0">`;
    } else {
      const existingInput = weightCell.querySelector('.set-input-weight');
      let val = (existingInput && existingInput.value !== '0') ? existingInput.value : '';
      weightCell.innerHTML = `
        <div class="set-wheel-trigger set-weight-trigger" onclick="abrirWheelPicker(this.closest('.set-row'), 'weight')" role="button" tabindex="0" title="Toca para ajustar carga con la rosca">
          <span class="set-val-display set-weight-display">${val || '—'}</span>
          <input type="hidden" class="set-input set-input-weight" value="${val || ''}">
        </div>
        <span class="dumbbell-hint" style="display:none"></span>`;
      const input = weightCell.querySelector('.set-input-weight');
      if (input && val) actualizarHintMancuerna(input);
    }
    syncRowDisplay(row);
  });
}

function cambiarUnidad(exIdx, nuevaUnidad) {
  const block = document.querySelector(`.ex-block[data-idx="${exIdx}"]`);
  if (!block) return;

  block.dataset.unidad = nuevaUnidad;

  // Actualizar botones de toggle
  const unitToggle = document.getElementById('unitToggle_' + exIdx);
  if (unitToggle) {
    unitToggle.querySelectorAll('.unit-pill-btn').forEach(btn => {
      btn.classList.toggle('active', btn.dataset.unit === nuevaUnidad);
    });
  }

  const impl = block.dataset.implemento || 'barra';
  // Actualizar encabezado
  const colWeight = document.getElementById('colWeight_' + exIdx);
  if (colWeight) {
    if (impl === 'sin_peso') colWeight.textContent = 'SIN PESO';
    else if (nuevaUnidad === 'placas') colWeight.textContent = 'PLACAS';
    else if (nuevaUnidad === 'lbs') colWeight.textContent = (impl === 'mancuerna') ? 'LBS (c/u) ×2' : 'PESO (LBS)';
    else colWeight.textContent = (impl === 'mancuerna') ? 'KG (c/u) ×2' : 'PESO (KG)';
  }

  // Actualizar placeholders, steps y límites de las series
  block.querySelectorAll('.set-weight-cell').forEach(cell => {
    const input = cell.querySelector('.set-input-weight');
    if (input) {
      const maxW = (nuevaUnidad === 'placas') ? 40 : (nuevaUnidad === 'lbs' ? 999 : 500);
      input.placeholder = (nuevaUnidad === 'placas') ? 'Placas' : (nuevaUnidad === 'lbs' ? 'Lbs' : 'Kg');
      input.step = (nuevaUnidad === 'placas') ? '1' : '0.5';
      input.setAttribute('max', maxW);
      input.dataset.max = maxW;
      if (parseFloat(input.value) > maxW) input.value = maxW;
      actualizarHintMancuerna(input);
    }
  });
}

function actualizarHintMancuerna(input) {
  const block = input.closest('.ex-block');
  const hint  = input.closest('.set-weight-cell')?.querySelector('.dumbbell-hint') || input.nextElementSibling;
  if (!block || !hint) return;
  const isMancuerna = (block.dataset.implemento === 'mancuerna');
  const unit = block.dataset.unidad || 'kg';
  const val = parseFloat(input.value);
  if (isMancuerna && val > 0) {
    hint.textContent = `(${val} ${unit} c/u = ${val * 2} ${unit} tot)`;
    hint.style.display = 'block';
  } else {
    hint.style.display = 'none';
  }
}

/* Vista D: abrir / cambiar / eliminar */
function openSetTypeSheet(badge) { activeBadgeEl = badge; openSheet('sheetSetType','overlaySetType'); }

function setSerieType(type) {
  if (!activeBadgeEl) return;
  const num = activeBadgeEl.closest('.set-row')?.dataset.serieNum ?? '1';
  activeBadgeEl.dataset.type = type;
  activeBadgeEl.textContent  = (type === 'normal') ? num : (typeLabels[type] || num);
  activeBadgeEl.setAttribute('aria-label','Serie ' + num + ', tipo: ' + typeNames[type] + '. Toca para cambiar');
  closeSheet('sheetSetType');
  activeBadgeEl = null;
}

function deleteSerie() {
  if (!activeBadgeEl) return;
  const row  = activeBadgeEl.closest('.set-row');
  const body = row?.parentElement;
  if (!row || !body) { closeSheet('sheetSetType'); return; }

  row.animate([{opacity:1},{opacity:0,transform:'translateX(20px)'}],{duration:180}).onfinish = () => {
    row.remove();
    body.querySelectorAll('.set-row').forEach((r, i) => {
      r.dataset.serieNum = i + 1;
      const b = r.querySelector('.set-badge');
      if (b && b.dataset.type === 'normal') {
        b.textContent = i + 1;
        b.setAttribute('aria-label','Serie ' + (i+1) + ', tipo: normal. Toca para cambiar');
      }
    });
    // Evitar descansos huérfanos al inicio o excediendo la cantidad de series
    const remainingSets = body.querySelectorAll(':scope > .set-row');
    let restEls = Array.from(body.querySelectorAll(':scope > .xp-rest-builder-row'));
    while (restEls.length > remainingSets.length) {
      restEls.pop()?.remove();
    }
    const firstSet = remainingSets[0];
    if (firstSet) {
      Array.from(body.children).forEach(ch => {
        if (ch === firstSet) return;
        if (ch.classList.contains('xp-rest-builder-row') && ch.compareDocumentPosition(firstSet) & Node.DOCUMENT_POSITION_FOLLOWING) {
          firstSet.insertAdjacentElement('afterend', ch);
        }
      });
    }
    const blk = body.closest('.ex-block');
    if (blk?.dataset?.idx) actualizarResumenDescansosBuilder(blk.dataset.idx);
  };
  closeSheet('sheetSetType');
  activeBadgeEl = null;
}

/* ═══════════════════════════════════════════════════
   VISTA C — Opciones de Ejercicio
═══════════════════════════════════════════════════ */
function openExOptions(blockEl) { activeExBlockEl = blockEl; openSheet('sheetExOpts','overlayExOpts'); }

function deleteExercise() {
  if (!activeExBlockEl) return;
  const el = activeExBlockEl;
  closeSheet('sheetExOpts');
  activeExBlockEl = null;
  el.animate(
    [{opacity:1,transform:'scale(1)'},{opacity:0,transform:'scale(.96) translateY(6px)'}],
    {duration:220}
  ).onfinish = () => {
    el.remove();
    updateCanvasHeader();
    actualizarBotonPlantilla('guardar');
  };
}

function replaceExercise() {
  closeSheet('sheetExOpts');
  _replaceModeActive = true;   /* single-select mode en toggleExerciseSelection */
  /* Limpiar selección múltiple previa y abrir en panel cats */
  selectedExercises.clear();
  catsDrillBack();
  updateConfirmBar();
  openSheet('sheetCats','overlayCats');
}

/* ═══════════════════════════════════════════════════
   REORDER — Drag & Drop nativo HTML5
═══════════════════════════════════════════════════ */
function initDragHandlers(block) {
  block.addEventListener('dragstart', e => {
    if (e.target && e.target.closest && e.target.closest('.xp-rest-builder-row')) {
      e.preventDefault();
      return;
    }
    dragSrc = block;
    block.classList.add('dragging');
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', block.dataset.idx);
  });
  block.addEventListener('dragend', () => {
    block.classList.remove('dragging');
    document.querySelectorAll('.ex-block').forEach(b => b.classList.remove('drag-over'));
    dragSrc = null;
  });
  block.addEventListener('dragover', e => {
    e.preventDefault();
    e.dataTransfer.dropEffect = 'move';
    if (block !== dragSrc) block.classList.add('drag-over');
  });
  block.addEventListener('dragleave', () => block.classList.remove('drag-over'));
  block.addEventListener('drop', e => {
    e.preventDefault();
    block.classList.remove('drag-over');
    if (!dragSrc || dragSrc === block) return;
    const canvas = document.getElementById('exerciseCanvas');
    const allBlocks = [...canvas.querySelectorAll('.ex-block')];
    const fromIdx   = allBlocks.indexOf(dragSrc);
    const toIdx     = allBlocks.indexOf(block);
    canvas.insertBefore(dragSrc, fromIdx < toIdx ? block.nextSibling : block);
    actualizarBotonPlantilla('guardar');
  });
}

/* ═══════════════════════════════════════════════════
   VISTA COMPACTA DE REORDENAR (IMAGE_27 / IMAGE_28)
═══════════════════════════════════════════════════ */
let sortableCompacto = null;
let eliminadosEnReordenar = [];

function autoGrowDescTextarea(el) {
  if (!el) return;
  el.style.height = 'auto';
  el.style.height = Math.max(40, el.scrollHeight) + 'px';
}

function updateCanvasHeader() {
  const bar = document.getElementById('canvasHeaderBar');
  const countEl = document.getElementById('canvasExCount');
  const blocks = document.querySelectorAll('#exerciseCanvas .ex-block');
  if (bar) bar.style.display = 'flex';
  if (countEl) {
    countEl.textContent = blocks.length > 0 ? `Ejercicios (${blocks.length})` : 'Ejercicios';
  }
  actualizarBotonPlantilla();
}

function startReorder() {
  closeSheet('sheetExOpts');
  activeExBlockEl = null;
  eliminadosEnReordenar = [];

  const canvas = document.getElementById('exerciseCanvas');
  const wrap = document.getElementById('vista-reordenar-wrap');
  const compactList = document.getElementById('lista-compacta-reordenar');

  if (!canvas || !wrap || !compactList) return;

  const blocks = canvas.querySelectorAll('.ex-block');
  if (!blocks.length) {
    if (typeof Xp !== 'undefined' && Xp.toast) Xp.toast('warning', 'No hay ejercicios para reordenar.');
    return;
  }

  // 1. Poblar la lista compacta (una sola fila de 62px por ejercicio)
  compactList.innerHTML = '';
  blocks.forEach(b => {
    const idx = b.dataset.idx;
    const nameEl = document.getElementById('exName_' + idx);
    const nombre = nameEl ? nameEl.textContent.trim() : 'Ejercicio';
    const thumbEl = b.querySelector('.ex-thumb');
    const imgEl = thumbEl ? thumbEl.querySelector('img') : null;
    const imgSrc = imgEl ? imgEl.src : '';

    const avatarHtml = imgSrc
      ? `<img src="${imgSrc}" alt="${nombre}" style="width:100%;height:100%;object-fit:cover;" loading="lazy">`
      : `<span style="color:#aaa;font-weight:700;font-size:0.85rem;">${nombre.substring(0, 2).toUpperCase()}</span>`;


    const item = document.createElement('div');
    item.className = 'reorder-item';
    item.dataset.idx = idx;
    item.innerHTML = `
      <!-- Izquierda: Botón Eliminar Rojo con signo - en blanco -->
      <button type="button" class="delete-btn" onclick="eliminarItemCompacto('${idx}')" aria-label="Eliminar ${nombre}" title="Eliminar">
        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="3.5" stroke-linecap="round"><line x1="4" y1="12" x2="20" y2="12"></line></svg>
      </button>
      
      <!-- Centro: Avatar y Nombre -->
      <div class="item-info">
        <div class="avatar-ejercicio">
          ${avatarHtml}
        </div>
        <span class="item-nombre">${nombre}</span>
      </div>
      
      <!-- Derecha: Handle de Arrastre (3 líneas horizontales grises) -->
      <div class="drag-handle" title="Arrastrar para reordenar" aria-label="Arrastrar">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2.2" stroke-linecap="round"><line x1="4" y1="6" x2="20" y2="6"></line><line x1="4" y1="12" x2="20" y2="12"></line><line x1="4" y1="18" x2="20" y2="18"></line></svg>
      </div>
    `;
    compactList.appendChild(item);
  });

  // 2. Mostrar pantalla completa de reordenar
  wrap.classList.add('active');
  document.body.style.overflow = 'hidden';

  // 3. Inicializar SortableJS con handle en las 3 rayitas
  initSortableCompacto();
}

function initSortableCompacto() {
  const lista = document.getElementById('lista-compacta-reordenar');
  if (!lista || typeof Sortable === 'undefined') return;

  if (sortableCompacto) {
    try { sortableCompacto.destroy(); } catch (_) {}
  }

  sortableCompacto = new Sortable(lista, {
    handle: '.drag-handle', // Solo se arrastra desde las rayitas
    animation: 150, // Animación suave al intercambiar posiciones (mms)
    ghostClass: 'sortable-ghost', // Clase CSS para el elemento fantasma
    touchStartThreshold: 3,
    onEnd: function () {
      if (navigator.vibrate) {
        try { navigator.vibrate(20); } catch (_) {}
      }
    }
  });
}

function eliminarItemCompacto(idx) {
  const item = document.querySelector(`#lista-compacta-reordenar .reorder-item[data-idx="${idx}"]`);
  if (!item) return;

  if (!eliminadosEnReordenar.includes(idx)) {
    eliminadosEnReordenar.push(idx);
  }

  item.animate([
    { opacity: 1, transform: 'scale(1)', height: '62px' },
    { opacity: 0, transform: 'scale(0.85) translateX(-25px)', height: '0px', padding: '0px' }
  ], { duration: 180, easing: 'ease-out' }).onfinish = () => item.remove();
}

function cancelarReordenarCompacto() {
  const wrap = document.getElementById('vista-reordenar-wrap');
  if (wrap) {
    wrap.classList.remove('active');
  }
  document.body.style.overflow = '';
}

function guardarNuevoOrdenCompacto() {
  const canvas = document.getElementById('exerciseCanvas');
  const items = document.querySelectorAll('#lista-compacta-reordenar .reorder-item');
  if (!canvas) return;

  // 1. Reordenar los bloques grandes en exerciseCanvas según el nuevo orden
  items.forEach(it => {
    const idx = it.dataset.idx;
    const block = canvas.querySelector(`.ex-block[data-idx="${idx}"]`);
    if (block) canvas.appendChild(block);
  });

  // 2. Eliminar de exerciseCanvas los bloques que se borraron con el botón rojo
  eliminadosEnReordenar.forEach(idx => {
    const block = canvas.querySelector(`.ex-block[data-idx="${idx}"]`);
    if (block) block.remove();
  });

  // 3. Ocultar vista compacta y restaurar el canvas normal
  cancelarReordenarCompacto();
  updateCanvasHeader();
  actualizarBotonPlantilla('guardar');

  if (typeof Xp !== 'undefined' && Xp.toast) {
    Xp.toast('success', 'Orden de ejercicios actualizado.');
  }
}

/* ═══════════════════════════════════════════════════
   SERIALIZADOR DE EJERCICIOS DEL CANVAS (DRY / SOLID)
═══════════════════════════════════════════════════ */
function serializarEjerciciosCanvas() {
  const blocks = document.querySelectorAll('#exerciseCanvas .ex-block');
  if (!blocks.length) {
    return { ok: false, msg: 'Agrega al menos un ejercicio a la rutina.' };
  }

  let errorValidacion = null;
  const ejercicios = [];
  for (let orden = 0; orden < blocks.length; orden++) {
    const b        = blocks[orden];
    const idx      = b.dataset.idx;
    const nombre   = document.getElementById('exName_' + idx)?.textContent.trim() || 'Ejercicio ' + (orden + 1);
    const setsBody = document.getElementById('setsBody_' + idx);

    // Recorrer sets y descansos en orden exacto del DOM para registrar tras qué serie va cada descanso
    const descansosMap = {};
    let primerDescanso = null;
    if (setsBody) {
      let currentSetNum = 0;
      Array.from(setsBody.children).forEach(ch => {
        if (ch.classList.contains('set-row')) {
          currentSetNum++;
        } else if (ch.classList.contains('xp-rest-builder-row') && currentSetNum >= 1) {
          const sec = Math.min(3600, Math.max(0, parseInt(ch.dataset.segundos || '0', 10) || 0));
          if (sec > 0) {
            descansosMap[String(currentSetNum)] = sec;
            if (primerDescanso === null) primerDescanso = sec;
          }
        }
      });
    }
    const descanso = primerDescanso;

    const setRows = b.querySelectorAll('.set-row');
    if (setRows.length > 12) {
      errorValidacion = `"${nombre}" tiene ${setRows.length} series. El límite máximo es de 12 series.`;
      break;
    }

    const impl = b.dataset.implemento || 'barra';
    let unit   = b.dataset.unidad || (impl === 'sin_peso' ? 'ninguna' : 'kg');

    const series = [];
    let tienePesoValido = false;

    for (let si = 0; si < setRows.length; si++) {
      const row         = setRows[si];
      const badge       = row.querySelector('.set-badge');
      const weightInput = row.querySelector('.set-input-weight') || row.querySelectorAll('input[type="number"]')[0];
      const repsInput   = row.querySelector('.set-input-reps')   || row.querySelectorAll('input[type="number"]')[1];
      const rirInput    = row.querySelector('.set-input-rir')    || row.querySelectorAll('input[type="number"]')[2];

      let repsVal = (repsInput && repsInput.value !== '') ? parseInt(repsInput.value, 10) : null;
      if (repsVal !== null && repsVal > 100) repsVal = 100;
      if (repsVal !== null && repsVal < 1)   repsVal = 1;

      let rirVal = b.classList.contains('rir-disabled') ? null : ((rirInput && rirInput.value !== '') ? parseInt(rirInput.value, 10) : 2);
      if (rirVal !== null && rirVal > 5) rirVal = 5;
      if (rirVal !== null && rirVal < 0) rirVal = 0;

      let pesoVal = (impl !== 'sin_peso' && weightInput && weightInput.value !== '')
                      ? parseFloat(weightInput.value) : null;
      if (pesoVal !== null && isNaN(pesoVal)) pesoVal = null;
      if (pesoVal !== null && pesoVal > 0) tienePesoValido = true;

      if (pesoVal !== null) {
        if (impl === 'mancuerna' && pesoVal > 200) pesoVal = 200;
        else if (impl === 'polea_maquina' && unit === 'placas' && pesoVal > 30) pesoVal = 30;
        else if (pesoVal > 500) pesoVal = 500;
        if (pesoVal < 0) pesoVal = 0;
      }

      series.push({
        numero_serie  : si + 1,
        tipo_serie    : badge?.dataset.type || 'normal',
        kg_objetivo   : pesoVal,
        reps_objetivo : repsVal,
        rir           : rirVal,
      });
    }

    let finalImpl = impl;
    let finalUnit = (impl === 'sin_peso') ? 'ninguna' : unit;

    if (nombre) ejercicios.push({
      nombre,
      orden: orden + 1,
      tipo_implemento: finalImpl,
      unidad_carga: finalUnit,
      descanso_segundos: descanso ? Math.min(3600, descanso) : null,
      descansos: descansosMap,
      rir_desmarcado: b.classList.contains('rir-disabled'),
      series
    });
  }

  if (errorValidacion) return { ok: false, msg: errorValidacion };
  if (!ejercicios.length) return { ok: false, msg: 'Ningún ejercicio tiene nombre válido.' };

  return { ok: true, ejercicios };
}

/* ═══════════════════════════════════════════════════
   CARDIO & TROTAR — Estado y Controlador Bento UI
═══════════════════════════════════════════════════ */
const cardioState = {
  activo: false,
  tiempo: 15,
};

function toggleCardioPanel(forceState) {
  if (forceState !== undefined) {
    cardioState.activo = !!forceState;
  } else {
    cardioState.activo = !cardioState.activo;
  }

  const btn = document.getElementById('btnToggleCardio');
  const panel = document.getElementById('cardioCompactPanel');
  if (btn) btn.classList.toggle('active', cardioState.activo);
  if (panel) {
    panel.style.display = cardioState.activo ? 'block' : 'none';
  }
  actualizarCardioSummary();
}

function setCardioMinutos(mins) {
  const m = parseInt(mins, 10) || 15;
  cardioState.tiempo = m;

  const pills = document.querySelectorAll('.cr-time-pill');
  let matched = false;
  pills.forEach(p => {
    const isThis = parseInt(p.dataset.mins, 10) === m;
    p.classList.toggle('active', isThis);
    if (isThis) matched = true;
  });

  const customInput = document.getElementById('cardioTiempoInput');
  if (customInput) {
    customInput.value = matched ? '' : m;
  }
  actualizarCardioSummary();
}

function onCustomCardioMin(input) {
  const v = parseInt(input.value, 10);
  if (!isNaN(v) && v > 0) {
    cardioState.tiempo = Math.min(180, v);
    document.querySelectorAll('.cr-time-pill').forEach(p => p.classList.remove('active'));
    actualizarCardioSummary();
  }
}

function actualizarCardioSummary() {
  const summaryEl = document.getElementById('cardioTiempoSummary');
  if (summaryEl) {
    summaryEl.textContent = `${cardioState.tiempo} min asignados`;
  }
}

function agregarPasoCardio(texto = '') {
  const container = document.getElementById('cardioPasosContainer');
  if (!container) return;

  const count = container.querySelectorAll('.cr-cardio-step-item').length + 1;
  const item = document.createElement('div');
  item.className = 'cr-cardio-step-item';
  item.innerHTML = `
    <span class="cr-cardio-step-num">${count}.</span>
    <input type="text" class="cr-cardio-step-input" placeholder="Ej: 5 min trote suave a ritmo constante..." value="${escapeHtmlAttr(texto)}">
    <button type="button" class="cr-cardio-step-del" onclick="eliminarPasoCardio(this)" title="Quitar paso">
      <i class="ti ti-x"></i>
    </button>
  `;
  container.appendChild(item);
  const input = item.querySelector('input');
  if (input && !texto) input.focus();
}

function eliminarPasoCardio(btn) {
  const item = btn.closest('.cr-cardio-step-item');
  if (!item) return;
  item.remove();
  actualizarNumerosPasosCardio();
}

function actualizarNumerosPasosCardio() {
  const container = document.getElementById('cardioPasosContainer');
  if (!container) return;
  container.querySelectorAll('.cr-cardio-step-item').forEach((it, i) => {
    const num = it.querySelector('.cr-cardio-step-num');
    if (num) num.textContent = `${i + 1}.`;
  });
}

function consolidarPasosCardio() {
  const container = document.getElementById('cardioPasosContainer');
  if (!container) return '';
  const lines = [];
  container.querySelectorAll('.cr-cardio-step-input').forEach(inp => {
    const val = inp.value.trim();
    if (val) lines.push(val);
  });
  return lines.join('\n');
}

function cargarPasosCardio(indicacionesStr) {
  const container = document.getElementById('cardioPasosContainer');
  if (!container) return;
  container.innerHTML = '';
  if (!indicacionesStr) {
    agregarPasoCardio('Trote a ritmo constante y controlado');
    return;
  }
  const lines = indicacionesStr.split(/\r?\n/).map(l => l.trim()).filter(Boolean);
  if (!lines.length) {
    agregarPasoCardio('Trote a ritmo constante y controlado');
  } else {
    lines.forEach(l => agregarPasoCardio(l));
  }
}

/* ═══════════════════════════════════════════════════
   PLANTILLAS DE RUTINA — Estado y Controlador
═══════════════════════════════════════════════════ */
let plantillaEstado = 'plantillas'; // 'plantillas' | 'guardar'
window._catalogoPlantillasCache = [];

function actualizarBotonPlantilla(nuevoEstado) {
  const btnGuardar = document.getElementById('btnGuardarPlantilla');
  if (btnGuardar) {
    const hasExercises = document.querySelectorAll('#exerciseCanvas .ex-block').length > 0;
    btnGuardar.classList.toggle('is-dirty', hasExercises);
    btnGuardar.style.display = hasExercises ? 'inline-flex' : 'none';
  }
}

function handlePlantillaClick() {
  abrirSheetPlantillas();
}

async function abrirSheetPlantillas() {
  openSheet('sheetPlantillas', 'overlayPlantillas');
  const container = document.getElementById('plantillasListContainer');
  if (!container) return;

  container.innerHTML = `
    <div style="text-align:center; padding:32px 10px; color:#B5C0C3;">
      <i class="ti ti-loader-2 cr-spin" style="font-size:1.8rem;"></i>
      <div style="margin-top:8px; font-size:0.85rem; color:#94a3b8;">Cargando tus plantillas...</div>
    </div>
  `;

  try {
    const res = await fetch(`${APP}/${CR_API_PREFIX}/api-listar-plantillas-catalogo`);
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    if (!data.ok) throw new Error(data.msg || 'Error al obtener plantillas');

    window._catalogoPlantillasCache = data.plantillas || [];
    renderPlantillasList(window._catalogoPlantillasCache);
  } catch (err) {
    container.innerHTML = `
      <div style="text-align:center; padding:24px 12px; color:#ef4444;">
        <i class="ti ti-alert-circle" style="font-size:2rem; margin-bottom:6px;"></i>
        <div style="font-size:0.85rem; font-weight:700;">No se pudieron cargar las plantillas</div>
        <button type="button" class="btn-plantilla-action" style="margin-top:10px;" onclick="abrirSheetPlantillas()">
          <i class="ti ti-refresh"></i> Reintentar
        </button>
      </div>
    `;
  }
}

function renderPlantillasList(plantillas) {
  const container = document.getElementById('plantillasListContainer');
  if (!container) return;

  if (!plantillas || !plantillas.length) {
    container.innerHTML = `
      <div style="text-align:center; padding:36px 16px; background:rgba(255,255,255,0.02); border-radius:16px; border:1px dashed rgba(255,255,255,0.1);">
        <i class="ti ti-template-off" style="font-size:2.2rem; color:#64748b; margin-bottom:10px; display:inline-block;"></i>
        <div style="font-weight:700; color:#e2e8f0; font-size:0.95rem;">No tienes plantillas guardadas</div>
        <div style="font-size:0.8rem; color:#94a3b8; margin-top:6px; max-width:280px; margin-left:auto; margin-right:auto; line-height:1.4;">
          Agrega ejercicios a tu lienzo y usa el botón <strong>"Guardar plantilla"</strong> para guardarlas y reutilizarlas en otros atletas.
        </div>
      </div>
    `;
    return;
  }

  let html = '';
  plantillas.forEach(p => {
    const ejCount = (p.ejercicios || []).length;
    const cardioBadge = (p.cardio_activo == 1)
      ? `<span style="background:rgba(239,68,68,0.18); border:1px solid rgba(239,68,68,0.3); color:#fca5a5; font-size:0.72rem; font-weight:700; padding:2px 8px; border-radius:8px; display:inline-flex; align-items:center; gap:4px;">
           <i class="ti ti-run"></i> ${p.cardio_tiempo || 15}m Cardio
         </span>`
      : '';

    const firstChips = (p.ejercicios || []).slice(0, 3).map(e =>
      `<span class="plantilla-chip-tag">${escapeHtmlAttr(e.nombre)}</span>`
    ).join('');
    const extraChip = ejCount > 3 ? `<span class="plantilla-chip-tag">+${ejCount - 3} más</span>` : '';

    html += `
      <div class="plantilla-card-item">
        <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:8px;">
          <div>
            <div style="font-weight:800; font-size:0.95rem; color:#fff;">${escapeHtmlAttr(p.titulo)}</div>
            <div style="display:flex; align-items:center; gap:8px; margin-top:4px; flex-wrap:wrap;">
              <span style="font-size:0.75rem; color:#94a3b8;"><i class="ti ti-barbell"></i> ${ejCount} ejercicio(s)</span>
              ${cardioBadge}
            </div>
          </div>
          <button type="button" onclick="eliminarPlantillaGuardada(${p.id}, '${escapeJs(p.titulo)}')"
                  style="background:transparent; border:none; color:#64748b; cursor:pointer; padding:4px; border-radius:6px; display:flex; align-items:center;"
                  title="Eliminar plantilla" aria-label="Eliminar plantilla">
            <i class="ti ti-trash" style="font-size:1.05rem;"></i>
          </button>
        </div>

        <div style="display:flex; flex-wrap:wrap; gap:4px; margin:10px 0 12px;">
          ${firstChips} ${extraChip}
        </div>

        <button type="button" onclick="cargarPlantillaEnRutina(${p.id})"
                style="width:100%; display:inline-flex; align-items:center; justify-content:center; gap:6px; background:linear-gradient(135deg,#9BA8AB,#9BA8AB); border:none; color:#06141B; padding:7px 14px; border-radius:10px; font-size:0.82rem; font-weight:700; cursor:pointer;">
          <i class="ti ti-download"></i> Cargar en la rutina
        </button>
      </div>
    `;
  });

  container.innerHTML = html;
}

function cargarPlantillaEnRutina(id) {
  const p = (window._catalogoPlantillasCache || []).find(it => it.id == id);
  if (!p) return;

  const canvas = document.getElementById('exerciseCanvas');
  const currentCount = canvas ? canvas.querySelectorAll('.ex-block').length : 0;

  const aplicar = () => {
    if (canvas) canvas.innerHTML = '';
    ejercicioCount = 0;

    // Configurar cardio
    if (p.cardio_activo == 1) {
      toggleCardioPanel(true);
      setCardioMinutos(p.cardio_tiempo || 15);
      if (p.cardio_indicaciones) {
        cargarPasosCardio(p.cardio_indicaciones);
      }
    } else {
      toggleCardioPanel(false);
    }

    // Agregar ejercicios de la plantilla
    if (Array.isArray(p.ejercicios) && p.ejercicios.length > 0) {
      p.ejercicios.forEach(ej => {
        addExercise({
          id: ej.ejercicio_id || null,
          nombre: ej.nombre,
          tipo_implemento: ej.tipo_implemento || 'barra',
          unidad_carga: ej.unidad_carga || 'kg',
          descanso_segundos: ej.descanso_segundos || null,
          series: ej.series || [],
          imagen_path: ej.imagen_path || null,
        });
      });
    }

    closeSheet('sheetPlantillas');
    actualizarBotonPlantilla('plantillas');

    if (typeof Xp !== 'undefined' && Xp.toast) {
      Xp.toast('success', `Plantilla "${p.titulo}" cargada.`);
    }
  };

  if (currentCount > 0) {
    Swal.fire({
      title: '¿Reemplazar ejercicios?',
      text: 'Tu lienzo ya tiene ejercicios. Si cargas esta plantilla, se reemplazarán por los de la plantilla seleccionada.',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Sí, cargar',
      cancelButtonText: 'Cancelar',
      confirmButtonColor: '#9BA8AB',
      cancelButtonColor: '#475569',
      background: '#12121a',
      color: '#ffffff',
    }).then(result => {
      if (result.isConfirmed) aplicar();
    });
  } else {
    aplicar();
  }
}

async function eliminarPlantillaGuardada(id, titulo) {
  const result = await Swal.fire({
    title: '¿Eliminar plantilla?',
    text: `¿Deseas eliminar la plantilla "${titulo}" del catálogo?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Sí, eliminar',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#475569',
    background: '#12121a',
    color: '#ffffff',
  });
  if (!result.isConfirmed) return;

  try {
    const res = await fetch(`${APP}/${CR_API_PREFIX}/api-eliminar-plantilla-catalogo`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ plantilla_id: id, csrf_token: window.CSRF }),
    });
    const data = await res.json();
    if (data.ok) {
      if (typeof Xp !== 'undefined' && Xp.toast) Xp.toast('success', data.msg || 'Plantilla eliminada.');
      abrirSheetPlantillas();
    } else {
      if (typeof Xp !== 'undefined' && Xp.toast) Xp.toast('error', data.msg || 'No se pudo eliminar.');
    }
  } catch (_) {
    if (typeof Xp !== 'undefined' && Xp.toast) Xp.toast('error', 'Error al conectar con el servidor.');
  }
}

async function guardarComoPlantilla() {
  const serializado = serializarEjerciciosCanvas();
  if (!serializado.ok) {
    if (typeof Xp !== 'undefined' && Xp.toast) {
      Xp.toast('warning', serializado.msg || 'Agrega al menos un ejercicio a la rutina para guardarla como plantilla.');
    } else {
      Swal.fire({
        icon: 'warning',
        title: 'Lienzo sin ejercicios',
        text: serializado.msg || 'Agrega al menos un ejercicio a la rutina para guardarla como plantilla.',
        confirmButtonColor: '#9BA8AB',
        background: '#12121a',
        color: '#ffffff'
      });
    }
    return;
  }

  const defaultTitulo = (document.getElementById('rutinaTitulo')?.value.trim()) ||
                        (typeof RUTINA_EDITAR !== 'undefined' && RUTINA_EDITAR?.descripcion) || '';

  const { value: nombrePlantilla } = await Swal.fire({
    title: 'Guardar como plantilla',
    text: 'Asigna un nombre a esta plantilla para reutilizarla:',
    input: 'text',
    inputValue: defaultTitulo,
    inputPlaceholder: 'Ej: Pierna & Glúteos - Hipertrofia',
    showCancelButton: true,
    confirmButtonText: 'Guardar plantilla',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#9BA8AB',
    cancelButtonColor: '#475569',
    background: '#12121a',
    color: '#ffffff',
    inputValidator: (value) => {
      if (!value || !value.trim()) {
        return 'Debes escribir un nombre para la plantilla.';
      }
    }
  });

  if (!nombrePlantilla) return;

  const btn = document.getElementById('btnGuardarPlantilla');
  const originalHtml = btn ? btn.innerHTML : null;
  if (btn) {
    btn.disabled = true;
    btn.innerHTML = '<i class="ti ti-loader-2 cr-spin"></i> <span>Guardando...</span>';
  }

  try {
    const res = await fetch(`${APP}/${CR_API_PREFIX}/api-guardar-plantilla-catalogo`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': window.CSRF,
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify({
        titulo: nombrePlantilla.trim(),
        ejercicios: serializado.ejercicios,
        cardio_activo: cardioState.activo ? 1 : 0,
        cardio_tiempo: cardioState.activo ? cardioState.tiempo : null,
        cardio_indicaciones: cardioState.activo ? consolidarPasosCardio() : null,
        csrf_token: window.CSRF,
      }),
    });

    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();

    if (data.ok) {
      if (typeof Xp !== 'undefined' && Xp.toast) {
        Xp.toast('success', data.msg || 'Plantilla guardada con éxito.');
      } else {
        Swal.fire({
          icon: 'success',
          title: '¡Guardada!',
          text: data.msg || 'Plantilla guardada con éxito en tu catálogo.',
          timer: 2000,
          showConfirmButton: false,
          background: '#12121a',
          color: '#ffffff'
        });
      }
    } else {
      if (data.duplicado) {
        if (typeof Xp !== 'undefined' && Xp.toast) {
          Xp.toast('warning', data.msg || 'Ya existe una plantilla con estas características.');
        } else {
          Swal.fire({
            icon: 'info',
            title: 'Plantilla existente',
            text: data.msg || 'Ya existe una plantilla con estas características.',
            confirmButtonColor: '#9BA8AB',
            background: '#12121a',
            color: '#ffffff'
          });
        }
      } else {
        if (typeof Xp !== 'undefined' && Xp.toast) {
          Xp.toast('error', data.msg || 'No se pudo guardar la plantilla.');
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Error',
            text: data.msg || 'No se pudo guardar la plantilla.',
            background: '#12121a',
            color: '#ffffff'
          });
        }
      }
    }
  } catch (err) {
    console.error(err);
    if (typeof Xp !== 'undefined' && Xp.toast) {
      Xp.toast('error', 'Error al guardar la plantilla.');
    }
  } finally {
    if (btn && originalHtml !== null) {
      btn.disabled = false;
      btn.innerHTML = originalHtml;
    }
  }
}

function escapeHtmlAttr(str) {
  if (!str) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');
}

function escapeJs(str) {
  if (!str) return '';
  return String(str)
    .replace(/\\/g, '\\\\')
    .replace(/'/g, "\\'")
    .replace(/"/g, '&quot;')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/\r/g, '\\r')
    .replace(/\n/g, '\\n');
}

/* ═══════════════════════════════════════════════════
   GUARDAR — POST JSON al backend
   FIX[1]: usa window.CSRF (del header) — no redeclarado
   FIX[2]: numero_serie incluido en cada serie
═══════════════════════════════════════════════════ */
document.getElementById('btnGuardar').addEventListener('click', async () => {
  const btn         = document.getElementById('btnGuardar');
  const clienteId   = document.getElementById('selectAtleta').value;
  const descripcion = document.getElementById('rutinaDesc').value.trim();
  const dias        = Array.from(document.querySelectorAll('.cr-day-toggle:checked')).map(el => parseInt(el.value));

  if (!clienteId) {
    if (typeof Xp !== 'undefined') Xp.toast('warning','Selecciona un atleta antes de guardar.');
    document.getElementById('selectAtleta').focus();
    return;
  }

  const serializado = serializarEjerciciosCanvas();
  if (!serializado.ok) {
    if (typeof Xp !== 'undefined') Xp.toast('warning', serializado.msg);
    return;
  }

  btn.disabled = true;
  btn.innerHTML = '<i class="ti ti-loader-2 cr-spin" aria-hidden="true"></i>';

  try {
    const rutinaEditarId = (typeof RUTINA_EDITAR !== 'undefined' && RUTINA_EDITAR && RUTINA_EDITAR.id) ? parseInt(RUTINA_EDITAR.id, 10) : 0;
    const formaEdicionEl = document.querySelector('input[name="forma_edicion"]:checked');
    const formaEdicion   = formaEdicionEl ? formaEdicionEl.value : 'permanente';

    const res = await fetch(`${APP}/${CR_API_PREFIX}/guardar-plantilla-rutina`, {
      method  : 'POST',
      headers : { 'Content-Type': 'application/json' },
      body    : JSON.stringify({
        rutina_editar_id : rutinaEditarId,
        forma_edicion    : formaEdicion,
        titulo     : (document.getElementById('rutinaTitulo')?.value.trim()) || (RUTINA_EDITAR?.titulo) || 'Entrenamiento',
        cliente_id : clienteId,
        descripcion,
        dias,
        ejercicios : serializado.ejercicios,
        cardio_activo : cardioState.activo ? 1 : 0,
        cardio_tiempo : cardioState.activo ? cardioState.tiempo : null,
        cardio_indicaciones : cardioState.activo ? consolidarPasosCardio() : null,
        csrf_token : window.CSRF,    /* FIX: CSRF correcto del header */
      }),
    });

    if (!res.ok) throw new Error('HTTP ' + res.status);
    const r = await res.json();

    if (r.ok) {
      if (typeof Xp !== 'undefined') Xp.toast('success', r.msg || '¡Rutina guardada!');
      setTimeout(() => {
        if (CR_BACK_URL) window.location.href = CR_BACK_URL;
        else history.back();
      }, 1100);
    } else {
      if (typeof Xp !== 'undefined') Xp.toast('error', r.msg || 'No se pudo guardar la rutina.');
    }
  } catch (_) {
    if (typeof Xp !== 'undefined') Xp.toast('error','Error de conexión. Intenta de nuevo.');
  } finally {
    btn.disabled = false;
    btn.innerHTML = 'Guardar';
  }
});

// ── Custom Select Atleta ──
function toggleAtletaDropdown() {
  const sel = document.getElementById('customAtletaSelect');
  sel.classList.toggle('open');
  if(sel.classList.contains('open')) {
    setTimeout(() => document.getElementById('atletaSearch').focus(), 50);
  }
}
function filterAtletas() {
  const v = document.getElementById('atletaSearch').value.toLowerCase();
  document.querySelectorAll('.cr-select-option').forEach(el => {
    el.style.display = el.textContent.toLowerCase().includes(v) ? 'block' : 'none';
  });
}
function selectAtleta(id, nombre) {
  document.getElementById('selectAtleta').value = id;
  document.getElementById('atletaSelectedText').textContent = nombre;
  document.querySelectorAll('.cr-select-option').forEach(el => el.classList.remove('selected'));
  const opt = document.querySelector('.cr-select-option[data-value="'+id+'"]');
  if (opt) opt.classList.add('selected');
  toggleAtletaDropdown();
  cargarDiasAtleta(id);
}

// Cargar estado de días de la semana del atleta para colorear y deshabilitar colisiones
const ESTADO_DIAS_INICIAL = <?= json_encode($estadoDiasInicial ?? null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

function aplicarEstadoDiasAtleta(diasMap) {
  if (!diasMap || typeof diasMap !== 'object') return;
  const diasPropiosEdit = new Set(
    (typeof RUTINA_EDITAR !== 'undefined' && RUTINA_EDITAR && RUTINA_EDITAR.dias_semana)
      ? String(RUTINA_EDITAR.dias_semana).split(',').map(s => parseInt(s.trim(), 10)).filter(n => n >= 1 && n <= 7)
      : []
  );

  for (let d = 1; d <= 7; d++) {
    const info = diasMap[d];
    const chk = document.getElementById(`dia_${d - 1}`);
    const lbl = document.querySelector(`label[for="dia_${d - 1}"]`);
    if (!chk || !lbl) continue;

    lbl.classList.remove('is-assigned', 'is-rest', 'is-missing');

    if (diasPropiosEdit.has(d)) {
      chk.disabled = false;
      chk.checked = true;
      lbl.onclick = null;
      lbl.title = `${info?.nombre || 'Día'}: Asignado actualmente a esta rutina`;
    } else if (info && info.color === 'verde') {
      chk.checked = false;
      chk.disabled = true;
      lbl.classList.add('is-assigned');
      lbl.title = `${info.nombre}: Ya asignado a "${info.rutina_nombre || 'otra rutina'}". No se permite más de una rutina por día.`;
      lbl.onclick = (e) => {
        if (chk.disabled) {
          e.preventDefault();
          Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'info',
            title: `${info.nombre} ya tiene rutina`,
            text: `Ya existe la rutina "${info.rutina_nombre || 'otra rutina'}" asignada para este día.`,
            showConfirmButton: false,
            timer: 3000,
            background: '#141724',
            color: '#fff'
          });
        }
      };
    } else {
      chk.disabled = false;
      lbl.onclick = null;
      if (!RUTINA_EDITAR && DIA_PRESELECCIONADO && Number(DIA_PRESELECCIONADO) === d) {
        chk.checked = true;
      }
      if (info && info.color === 'azul') {
        lbl.classList.add('is-rest');
        lbl.title = `${info.nombre}: Día de descanso (puedes seleccionarlo si deseas asignarle rutina)`;
      } else if (info && info.color === 'rojo') {
        lbl.classList.add('is-missing');
        lbl.title = `${info.nombre}: Falta programar rutina`;
      }
    }
  }
}

async function cargarDiasAtleta(clienteId) {
  if (!clienteId) {
    resetearDiasSelector();
    return;
  }
  try {
    const res = await fetch(`<?= APP_URL ?>/${CR_API_PREFIX}/api-dias-atleta?id=${clienteId}&_t=${Date.now()}`, {
      cache: 'no-store'
    });
    const data = await res.json();
    if (!data.ok || !data.dias) return;
    aplicarEstadoDiasAtleta(data.dias);
  } catch (err) {
    console.error('Error al cargar días del atleta:', err);
  }
}

function resetearDiasSelector() {
  for (let d = 0; d < 7; d++) {
    const chk = document.getElementById(`dia_${d}`);
    const lbl = document.querySelector(`label[for="dia_${d}"]`);
    if (chk) chk.disabled = false;
    if (lbl) {
      lbl.classList.remove('is-assigned', 'is-rest', 'is-missing');
      lbl.title = '';
      lbl.onclick = null;
    }
  }
}

// Inicializar días si ya hay un atleta seleccionado
const RUTINA_EDITAR = <?= json_encode($rutinaEditar ?? null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
const EJERCICIOS_EDITAR = <?= json_encode($ejerciciosEditar ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

function toggleRirExercise(idx) {
  const block = document.querySelector(`.ex-block[data-idx="${idx}"]`);
  if (!block) return;
  const isOff = block.classList.toggle('rir-disabled');
  const pill = block.querySelector('.rir-status-pill');
  if (pill) {
    pill.textContent = isOff ? 'OFF' : 'ON';
  }
  if (isOff) {
    block.querySelectorAll('.set-input-rir').forEach(inp => inp.value = '');
  }
}

document.addEventListener('DOMContentLoaded', () => {
  initWheelEvents();
  if (ESTADO_DIAS_INICIAL) {
    aplicarEstadoDiasAtleta(ESTADO_DIAS_INICIAL);
  }
  const initCid = document.getElementById('selectAtleta') ? document.getElementById('selectAtleta').value : '';
  if (initCid) {
    cargarDiasAtleta(initCid);
  }

  // Pre-carga de rutina en modo edición
  if (RUTINA_EDITAR) {
    if (RUTINA_EDITAR.cardio_activo == 1) {
      toggleCardioPanel(true);
      setCardioMinutos(RUTINA_EDITAR.cardio_tiempo || 15);
      if (RUTINA_EDITAR.cardio_indicaciones) {
        cargarPasosCardio(RUTINA_EDITAR.cardio_indicaciones);
      }
    } else {
      cargarPasosCardio('Trote a ritmo constante y controlado');
    }

    const titleInp = document.getElementById('rutinaTitulo');
    if (titleInp && (RUTINA_EDITAR.titulo || RUTINA_EDITAR.descripcion)) {
      titleInp.value = RUTINA_EDITAR.titulo || RUTINA_EDITAR.descripcion;
    }
    const descInp = document.getElementById('rutinaDesc');
    if (descInp && RUTINA_EDITAR.descripcion) {
      descInp.value = RUTINA_EDITAR.descripcion;
      autoGrowDescTextarea(descInp);
    }
    if (RUTINA_EDITAR.dias_semana) {
      const diasArr = String(RUTINA_EDITAR.dias_semana).split(',').map(s => parseInt(s.trim(), 10)).filter(n => n >= 1 && n <= 7);
      diasArr.forEach(d => {
        const chk = document.getElementById(`dia_${d - 1}`);
        if (chk) chk.checked = true;
      });
    }
    if (Array.isArray(EJERCICIOS_EDITAR) && EJERCICIOS_EDITAR.length > 0) {
      EJERCICIOS_EDITAR.forEach((ej, i) => {
        setTimeout(() => {
          addExercise({
            id: ej.id,
            nombre: ej.nombre,
            nota_default: ej.nota_biomecanica || '',
            tipo_implemento: ej.tipo_implemento || 'barra',
            unidad_carga: ej.unidad_carga || 'kg',
            descanso_segundos: ej.descanso_segundos || null,
            descansos: ej.descansos || null,
            rir_desmarcado: Boolean(ej.rir_desmarcado || ej.rir === null),
            series: Array.isArray(ej.series) ? ej.series : parseInt(ej.series || 3, 10),
            repeticiones: ej.repeticiones || '10-12',
            rir: ej.rir !== null && ej.rir !== undefined ? ej.rir : null,
          });
        }, i * 60);
      });
    }
  } else {
    cargarPasosCardio('Trote a ritmo constante y controlado');
  }
  actualizarBotonPlantilla('plantillas');
});

// Cerrar clickeando afuera
document.addEventListener('click', e => {
  const sel = document.getElementById('customAtletaSelect');
  if (sel && !sel.contains(e.target)) sel.classList.remove('open');
});
</script>

<?php require __DIR__ . "/../layout/footer.php"; ?>
