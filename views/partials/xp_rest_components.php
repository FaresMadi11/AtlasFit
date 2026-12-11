<?php
/**
 * views/partials/xp_rest_components.php
 * Componentes compartidos (DRY/SOLID) para:
 *  1. Modal Wheel Picker de Descanso (solo min 00-60 y s 00-59, tope 60:00)
 *  2. Motor Drag & Drop vertical (táctil + ratón) para hileras de descanso entre series
 *  3. Contador regresivo de descanso en vivo (Descanso + MM:SS sin casilla + Reiniciar + Play/Pausa)
 */
if (defined('XP_REST_COMPONENTS_RENDERED')) {
    return;
}
define('XP_REST_COMPONENTS_RENDERED', true);
?>
<style id="xpRestComponentsCss">
/* ══════════════════════════════════════════════════════════════════
   1. MODAL WHEEL PICKER DE DESCANSO (MIN / SEG) — ESTILO RUEDA OSCURA
   ══════════════════════════════════════════════════════════════════ */
.xp-rw-overlay {
  position: fixed;
  inset: 0;
  z-index: 10090;
  background: rgba(0, 0, 0, 0.78);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  display: none;
  align-items: center;
  justify-content: center;
  padding: 16px;
  opacity: 0;
  transition: opacity 0.2s ease;
}
.xp-rw-overlay.is-open {
  display: flex;
  opacity: 1;
}
.xp-rw-modal {
  width: min(92vw, 340px);
  background: #07080d;
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 24px;
  padding: 20px 18px 18px;
  box-shadow: 0 28px 72px rgba(0, 0, 0, 0.88);
  transform: scale(0.95) translateY(8px);
  transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1);
  color: #f8fafc;
}
.xp-rw-overlay.is-open .xp-rw-modal {
  transform: scale(1) translateY(0);
}
.xp-rw-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 14px;
}
.xp-rw-title {
  font-size: 0.96rem;
  font-weight: 800;
  color: #ffffff;
  display: flex;
  align-items: center;
  gap: 8px;
}
.xp-rw-title i {
  color: var(--accent-light, #a78bfa);
  font-size: 1.1rem;
}
.xp-rw-close {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  border: 1px solid rgba(255, 255, 255, 0.1);
  background: rgba(255, 255, 255, 0.05);
  color: #94a3b8;
  display: grid;
  place-items: center;
  cursor: pointer;
  transition: all 0.15s ease;
}
.xp-rw-close:hover {
  background: rgba(255, 255, 255, 0.12);
  color: #fff;
}

.xp-rw-wheels-stage {
  position: relative;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
  height: 162px;
  background: #020305;
  border-radius: 18px;
  border: 1px solid rgba(255, 255, 255, 0.06);
  padding: 0 14px;
  overflow: hidden;
  user-select: none;
}
.xp-rw-selection-bar {
  position: absolute;
  left: 12px;
  right: 12px;
  top: 50%;
  height: 54px;
  transform: translateY(-50%);
  border-top: 1px solid rgba(255, 255, 255, 0.12);
  border-bottom: 1px solid rgba(255, 255, 255, 0.12);
  background: rgba(255, 255, 255, 0.03);
  border-radius: 10px;
  pointer-events: none;
  z-index: 1;
}
.xp-rw-col-wrap {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  height: 162px;
  z-index: 2;
}
.xp-rw-col {
  width: 78px;
  height: 162px;
  overflow-y: auto;
  scroll-snap-type: y mandatory;
  scrollbar-width: none;
  -ms-overflow-style: none;
  -webkit-overflow-scrolling: touch;
}
.xp-rw-col::-webkit-scrollbar {
  display: none;
}
.xp-rw-spacer {
  height: 54px;
  flex-shrink: 0;
}
.xp-rw-item {
  height: 54px;
  display: flex;
  align-items: center;
  justify-content: center;
  scroll-snap-align: center;
  font-size: 1.55rem;
  font-weight: 400;
  font-variant-numeric: tabular-nums;
  color: rgba(255, 255, 255, 0.28);
  cursor: pointer;
  transition: color 0.14s ease, transform 0.14s ease, font-size 0.14s ease;
}
.xp-rw-item.is-active {
  color: #ffffff;
  font-size: 2.05rem;
  font-weight: 500;
}
.xp-rw-unit {
  font-size: 0.92rem;
  font-weight: 700;
  color: #ffffff;
  margin-left: 2px;
  letter-spacing: 0.02em;
  pointer-events: none;
  align-self: center;
  margin-top: 6px;
}

.xp-rw-footer {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
  margin-top: 16px;
}
.xp-rw-btn {
  min-height: 44px;
  border-radius: 13px;
  font-size: 0.86rem;
  font-weight: 700;
  cursor: pointer;
  border: 1px solid rgba(255, 255, 255, 0.1);
  transition: all 0.15s ease;
  font-family: inherit;
}
.xp-rw-btn-cancel {
  background: rgba(255, 255, 255, 0.05);
  color: #cbd5e1;
}
.xp-rw-btn-cancel:hover {
  background: rgba(255, 255, 255, 0.1);
  color: #fff;
}
.xp-rw-btn-ok {
  background: linear-gradient(135deg, var(--accent, #8b5cf6), var(--accent-hover, #7c3aed));
  border-color: rgba(167, 139, 250, 0.45);
  color: #ffffff;
  box-shadow: 0 6px 18px rgba(139, 92, 246, 0.35);
}
.xp-rw-btn-ok:hover {
  filter: brightness(1.08);
}

/* ══════════════════════════════════════════════════════════════════
   2. HILERA DE DESCANSO ARRASTRABLE EN CREADOR / EDITOR DE RUTINAS
   ══════════════════════════════════════════════════════════════════ */
.xp-rest-builder-row {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  margin: 4px 10px;
  padding: 4px 6px;
  border-radius: 10px;
  background: transparent;
  border: none;
  transition: background 0.16s ease, box-shadow 0.16s ease, transform 0.12s ease;
  user-select: none;
  touch-action: none;
  cursor: grab;
}
.xp-rest-builder-row.is-dragging {
  background: rgba(139, 92, 246, 0.12);
  box-shadow: 0 10px 28px rgba(0, 0, 0, 0.55);
  position: relative;
  z-index: 30;
  opacity: 0.96;
  cursor: grabbing;
}
.xp-rest-drag-handle {
  width: 32px;
  height: 34px;
  border-radius: 8px;
  display: grid;
  place-items: center;
  color: #94a3b8;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.09);
  cursor: grab;
  touch-action: none;
  flex-shrink: 0;
  font-size: 1rem;
  transition: color 0.15s ease, background 0.15s ease;
}
.xp-rest-drag-handle:hover {
  color: #ffffff;
  background: rgba(255, 255, 255, 0.09);
}
.xp-rest-drag-handle:active {
  cursor: grabbing;
}
.xp-rest-time-box {
  min-width: 84px;
  height: 34px;
  padding: 0 14px;
  border-radius: 8px;
  border: 1.5px solid rgba(255, 255, 255, 0.22);
  background: rgba(10, 12, 22, 0.85);
  color: #ffffff;
  font-size: 0.9rem;
  font-weight: 800;
  font-variant-numeric: tabular-nums;
  letter-spacing: 0.04em;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.15s ease;
  font-family: inherit;
}
.xp-rest-time-box.is-zero {
  color: #94a3b8;
  border-color: rgba(255, 255, 255, 0.14);
}
.xp-rest-time-box:hover {
  border-color: rgba(167, 139, 250, 0.65);
  background: rgba(139, 92, 246, 0.16);
}
.xp-rest-del-btn {
  width: 30px;
  height: 34px;
  border-radius: 8px;
  border: 1px solid rgba(255, 255, 255, 0.09);
  background: rgba(255, 255, 255, 0.04);
  color: #94a3b8;
  display: grid;
  place-items: center;
  cursor: pointer;
  font-size: 0.9rem;
  padding: 0;
  transition: all 0.15s ease;
}
.xp-rest-del-btn:hover {
  color: #f87171;
  border-color: rgba(239, 68, 68, 0.45);
  background: rgba(239, 68, 68, 0.14);
}

/* ══════════════════════════════════════════════════════════════════
   3. CONTADOR DE DESCANSO EN VIVO (RUTINA GUARDADA: ATLETA/ENTRENADOR)
   ══════════════════════════════════════════════════════════════════ */
.xp-rt-row-tr td {
  padding: 1px 0 !important;
  border-top: none !important;
  border-bottom: none !important;
}
.xp-rt-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  padding: 1px 4px;
  margin: 1px 0;
  min-height: 22px;
  border-radius: 0;
  background: transparent;
  border: none;
  box-sizing: border-box;
}
.xp-rt-bar.is-running,
.xp-rt-bar.is-finished {
  background: transparent;
  border: none;
}
.xp-rt-info {
  display: flex;
  align-items: center;
  gap: 6px;
  min-width: 0;
  flex-wrap: wrap;
}
.xp-rt-word {
  font-size: 0.68rem;
  font-weight: 700;
  color: #a78bfa;
  letter-spacing: 0.02em;
  line-height: 1;
}
.xp-rt-clock {
  font-size: 0.78rem;
  font-weight: 800;
  color: #f8fafc;
  font-variant-numeric: tabular-nums;
  letter-spacing: 0.03em;
  background: transparent;
  border: none;
  padding: 0;
  line-height: 1;
}
.xp-rt-bar.is-running .xp-rt-clock {
  color: #e9d5ff;
}
.xp-rt-bar.is-finished .xp-rt-clock {
  color: #6ee7b7;
}
.xp-rt-done-notice {
  display: none;
  font-size: 0.62rem;
  font-weight: 700;
  color: #6ee7b7;
  background: rgba(16, 185, 129, 0.14);
  border: 1px solid rgba(52, 211, 153, 0.28);
  padding: 1px 6px;
  border-radius: 999px;
  white-space: nowrap;
  line-height: 1.25;
}
.xp-rt-bar.is-finished .xp-rt-done-notice {
  display: inline-flex;
  align-items: center;
}
.xp-rt-controls {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  flex-shrink: 0;
}
.xp-rt-btn {
  width: 22px;
  height: 22px;
  border-radius: 6px;
  border: 1px solid rgba(255, 255, 255, 0.12);
  background: rgba(255, 255, 255, 0.05);
  color: #e2e8f0;
  display: grid;
  place-items: center;
  cursor: pointer;
  font-size: 0.74rem;
  padding: 0;
  transition: all 0.15s ease;
}
.xp-rt-btn:hover:not(:disabled) {
  background: rgba(139, 92, 246, 0.22);
  border-color: rgba(167, 139, 250, 0.5);
  color: #ffffff;
}
.xp-rt-btn-play {
  background: rgba(139, 92, 246, 0.2);
  border-color: rgba(167, 139, 250, 0.42);
  color: #e9d5ff;
}
.xp-rt-btn-play.is-playing {
  background: rgba(245, 158, 11, 0.2);
  border-color: rgba(251, 191, 36, 0.45);
  color: #fde68a;
}
.xp-rt-btn:disabled {
  opacity: 0.32;
  cursor: not-allowed;
  pointer-events: none;
}

/* ══════════════════════════════════════════════════════════════════
   4. REFERENCIA FIJA DEL ENTRENADOR AL LADO IZQUIERDO DE CADA CASILLA
   ══════════════════════════════════════════════════════════════════ */
.xp-target-input-pair {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
  max-width: 100%;
}
.xp-target-ref {
  font-size: 0.72rem;
  font-weight: 700;
  color: #94a3b8;
  font-variant-numeric: tabular-nums;
  user-select: none;
  white-space: nowrap;
  flex-shrink: 0;
  line-height: 1;
}
</style>

<!-- Modal Wheel Picker de Descanso (Portaled a <body>) -->
<div class="xp-rw-overlay" id="xpRestWheelOverlay" role="dialog" aria-modal="true" aria-labelledby="xpRwTitle">
  <div class="xp-rw-modal" id="xpRestWheelModal">
    <div class="xp-rw-header">
      <div class="xp-rw-title" id="xpRwTitle"><i class="ti ti-clock"></i> Tiempo de Descanso</div>
      <button type="button" class="xp-rw-close" id="xpRwCloseBtn" aria-label="Cerrar selector de descanso">
        <i class="ti ti-x"></i>
      </button>
    </div>

    <div class="xp-rw-wheels-stage">
      <div class="xp-rw-selection-bar" aria-hidden="true"></div>
      <div class="xp-rw-col-wrap">
        <div class="xp-rw-col" id="xpRwColMin" role="listbox" aria-label="Minutos"></div>
        <span class="xp-rw-unit">min</span>
      </div>
      <div class="xp-rw-col-wrap">
        <div class="xp-rw-col" id="xpRwColSec" role="listbox" aria-label="Segundos"></div>
        <span class="xp-rw-unit">s</span>
      </div>
    </div>

    <div class="xp-rw-footer">
      <button type="button" class="xp-rw-btn xp-rw-btn-cancel" id="xpRwCancelBtn">Cancelar</button>
      <button type="button" class="xp-rw-btn xp-rw-btn-ok" id="xpRwConfirmBtn">Confirmar</button>
    </div>
  </div>
</div>

<script>
(function() {
  if (window.__xpRestComponentsLoaded) return;
  window.__xpRestComponentsLoaded = true;

  const ITEM_H = 54;
  let rwCallback = null;
  let rwCurMin = 0;
  let rwCurSec = 0;
  let rwBuilt = false;

  window.xpFormatRestMMSS = function(totalSec) {
    const s = Math.max(0, Math.min(3600, parseInt(totalSec, 10) || 0));
    const m = Math.floor(s / 60);
    const r = s % 60;
    return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0');
  };

  function ensurePortal() {
    const ov = document.getElementById('xpRestWheelOverlay');
    if (ov && ov.parentElement !== document.body) {
      document.body.appendChild(ov);
    }
    return ov;
  }

  function buildWheels() {
    if (rwBuilt) return;
    rwBuilt = true;
    const colMin = document.getElementById('xpRwColMin');
    const colSec = document.getElementById('xpRwColSec');
    if (!colMin || !colSec) return;

    const fill = (col, maxVal, isMin) => {
      let html = '<div class="xp-rw-spacer"></div>';
      for (let i = 0; i <= maxVal; i++) {
        html += `<div class="xp-rw-item" data-val="${i}">${String(i).padStart(2, '0')}</div>`;
      }
      html += '<div class="xp-rw-spacer"></div>';
      col.innerHTML = html;

      col.addEventListener('click', (e) => {
        const it = e.target.closest('.xp-rw-item');
        if (!it) return;
        const v = parseInt(it.dataset.val, 10) || 0;
        col.scrollTo({ top: v * ITEM_H, behavior: 'smooth' });
      });

      let timer = null;
      const syncActive = () => {
        const idx = Math.max(0, Math.min(maxVal, Math.round(col.scrollTop / ITEM_H)));
        const items = col.querySelectorAll('.xp-rw-item');
        items.forEach((el, i) => el.classList.toggle('is-active', i === idx));
        if (isMin) {
          rwCurMin = idx;
          // Límite máximo 60:00 -> si min = 60, forzar seg = 00
          if (rwCurMin >= 60 && rwCurSec > 0) {
            rwCurSec = 0;
            colSec.scrollTo({ top: 0, behavior: 'smooth' });
            colSec.querySelectorAll('.xp-rw-item').forEach((el, i) => el.classList.toggle('is-active', i === 0));
          }
        } else {
          if (rwCurMin >= 60 && idx > 0) {
            rwCurSec = 0;
            col.scrollTo({ top: 0, behavior: 'smooth' });
            items.forEach((el, i) => el.classList.toggle('is-active', i === 0));
          } else {
            rwCurSec = idx;
          }
        }
      };

      col.addEventListener('scroll', () => {
        syncActive();
        clearTimeout(timer);
        timer = setTimeout(() => {
          const idx = Math.max(0, Math.min(maxVal, Math.round(col.scrollTop / ITEM_H)));
          if (Math.abs(col.scrollTop - idx * ITEM_H) > 1) {
            col.scrollTo({ top: idx * ITEM_H, behavior: 'smooth' });
          }
          syncActive();
        }, 70);
      }, { passive: true });
    };

    fill(colMin, 60, true);
    fill(colSec, 59, false);

    const ov = ensurePortal();
    const close = () => {
      if (ov) ov.classList.remove('is-open');
      rwCallback = null;
    };

    document.getElementById('xpRwCloseBtn')?.addEventListener('click', close);
    document.getElementById('xpRwCancelBtn')?.addEventListener('click', close);
    ov?.addEventListener('click', (e) => { if (e.target === ov) close(); });
    document.getElementById('xpRwConfirmBtn')?.addEventListener('click', () => {
      const total = Math.min(3600, (rwCurMin * 60) + (rwCurMin >= 60 ? 0 : rwCurSec));
      const cb = rwCallback;
      close();
      if (typeof cb === 'function') cb(total, window.xpFormatRestMMSS(total));
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && ov && ov.classList.contains('is-open')) close();
    });
  }

  window.xpOpenRestWheelModal = function(initialSeconds, onConfirm) {
    const ov = ensurePortal();
    buildWheels();
    rwCallback = onConfirm;
    const clamped = Math.max(0, Math.min(3600, parseInt(initialSeconds, 10) || 0));
    rwCurMin = Math.floor(clamped / 60);
    rwCurSec = rwCurMin >= 60 ? 0 : (clamped % 60);

    if (ov) ov.classList.add('is-open');

    requestAnimationFrame(() => {
      const colMin = document.getElementById('xpRwColMin');
      const colSec = document.getElementById('xpRwColSec');
      if (colMin) {
        colMin.scrollTop = rwCurMin * ITEM_H;
        colMin.querySelectorAll('.xp-rw-item').forEach((el, i) => el.classList.toggle('is-active', i === rwCurMin));
      }
      if (colSec) {
        colSec.scrollTop = rwCurSec * ITEM_H;
        colSec.querySelectorAll('.xp-rw-item').forEach((el, i) => el.classList.toggle('is-active', i === rwCurSec));
      }
    });
  };

  /* ══════════════════════════════════════════════════════════════════
     MOTOR DE ARRASTRE Y REUBICACIÓN DE HILERAS DE DESCANSO ENTRE SERIES
     ══════════════════════════════════════════════════════════════════ */
  window.xpGetOccupiedRestSlots = function(setsBody, excludeRow) {
    const occupied = new Set();
    let seenSets = 0;
    Array.from(setsBody.children).forEach(ch => {
      if (ch.classList.contains('set-row')) {
        seenSets++;
      } else if (ch.classList.contains('xp-rest-builder-row') && ch !== excludeRow) {
        if (seenSets >= 1) occupied.add(seenSets);
      }
    });
    return occupied;
  };

  window.xpMoveRestRowByStep = function(restRow, direction, onChanged) {
    const body = restRow?.parentElement;
    if (!body) return;
    const setRows = Array.from(body.querySelectorAll(':scope > .set-row'));
    if (!setRows.length) return;

    // Determinar tras qué serie está actualmente (1..N)
    let curAfter = 0;
    for (const ch of Array.from(body.children)) {
      if (ch === restRow) break;
      if (ch.classList.contains('set-row')) curAfter++;
    }
    const occupied = window.xpGetOccupiedRestSlots(body, restRow);
    let target = curAfter + direction;
    while (target >= 1 && target <= setRows.length && occupied.has(target)) {
      target += direction;
    }
    if (target < 1 || target > setRows.length) return;

    const anchorSet = setRows[target - 1];
    if (anchorSet) {
      anchorSet.insertAdjacentElement('afterend', restRow);
      if (typeof onChanged === 'function') onChanged(body);
    }
  };

  window.xpBindRestRowDrag = function(restRow, onChanged) {
    if (!restRow || restRow._xpDragBound) return;
    restRow._xpDragBound = true;
    restRow.setAttribute('draggable', 'false');
    restRow.addEventListener('dragstart', (ev) => {
      ev.preventDefault();
      ev.stopPropagation();
    });

    restRow.addEventListener('pointerdown', (e) => {
      if (e.button !== undefined && e.button !== 0) return;
      if (e.target && e.target.closest && e.target.closest('.xp-rest-time-box, .xp-rest-del-btn')) {
        return;
      }
      e.preventDefault();
      e.stopPropagation();
      const body = restRow.parentElement;
      if (!body) return;

      const exBlock = restRow.closest('.ex-block');
      const prevDraggable = exBlock ? exBlock.getAttribute('draggable') : null;
      if (exBlock) exBlock.setAttribute('draggable', 'false');

      const prevUserSelect = document.body.style.userSelect;
      document.body.style.userSelect = 'none';
      restRow.classList.add('is-dragging');
      let moved = false;

      const onMove = (ev) => {
        if (ev.cancelable) ev.preventDefault();
        const y = ev.clientY;
        const setRows = Array.from(body.querySelectorAll(':scope > .set-row'));
        if (!setRows.length) return;
        const occupied = window.xpGetOccupiedRestSlots(body, restRow);

        // Algoritmo sin histéresis: contar series cuyo centro vertical está por encima o igual al puntero
        let countAbove = 0;
        setRows.forEach((sr) => {
          const rect = sr.getBoundingClientRect();
          const midY = rect.top + rect.height * 0.5;
          if (midY <= y) countAbove++;
        });
        const desiredSlot = Math.max(1, Math.min(setRows.length, countAbove));

        // Elegir el slot libre más cercano al deseado
        let bestIdx = null;
        let bestDelta = Infinity;
        for (let s = 1; s <= setRows.length; s++) {
          if (occupied.has(s)) continue;
          const d = Math.abs(s - desiredSlot);
          if (d < bestDelta) {
            bestDelta = d;
            bestIdx = s;
          }
        }
        if (bestIdx === null) return;

        const targetSet = setRows[bestIdx - 1];
        if (targetSet && targetSet.nextElementSibling !== restRow) {
          targetSet.insertAdjacentElement('afterend', restRow);
          restRow.dataset.afterSerie = String(bestIdx);
          moved = true;
          if (typeof onChanged === 'function') onChanged(body);
        }
      };

      const onUp = () => {
        restRow.classList.remove('is-dragging');
        document.body.style.userSelect = prevUserSelect;
        if (exBlock) {
          if (prevDraggable === null) exBlock.removeAttribute('draggable');
          else exBlock.setAttribute('draggable', prevDraggable);
        }
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onUp);
        if (moved && typeof onChanged === 'function') {
          onChanged(body);
        }
      };

      window.addEventListener('pointermove', onMove, { passive: false });
      window.addEventListener('pointerup', onUp);
      window.addEventListener('pointercancel', onUp);
    });
  };

  /* ══════════════════════════════════════════════════════════════════
     CONTADOR REGRESIVO DE DESCANSO EN VIVO (RUTINA GUARDADA)
     ══════════════════════════════════════════════════════════════════ */
  const restTimers = new Map();

  function getTimerObj(uid, initialSec) {
    let st = restTimers.get(uid);
    if (!st) {
      st = {
        uid,
        initialSec: Math.max(1, parseInt(initialSec, 10) || 60),
        remainingMs: Math.max(1, parseInt(initialSec, 10) || 60) * 1000,
        endAt: null,
        running: false,
        finished: false,
        intervalId: null
      };
      restTimers.set(uid, st);
    }
    return st;
  }

  function renderTimerDom(st) {
    const bar = document.getElementById('xpRtBar_' + st.uid);
    if (!bar) return;
    const clockEl  = bar.querySelector('.xp-rt-clock');
    const playBtn  = bar.querySelector('.xp-rt-btn-play');
    const playIcon = playBtn?.querySelector('i');

    const secLeft = Math.max(0, Math.ceil(st.remainingMs / 1000));
    if (clockEl) clockEl.textContent = window.xpFormatRestMMSS(secLeft);

    bar.classList.toggle('is-running', st.running);
    bar.classList.toggle('is-finished', st.finished);

    if (playBtn) {
      playBtn.disabled = st.finished;
      playBtn.classList.toggle('is-playing', st.running);
      playBtn.setAttribute('aria-label', st.running ? 'Pausar descanso' : 'Iniciar descanso');
      playBtn.title = st.finished ? 'Reinicia para volver a iniciar' : (st.running ? 'Pausar' : 'Iniciar descanso');
    }
    if (playIcon) {
      playIcon.className = st.running ? 'ti ti-player-pause-filled' : 'ti ti-player-play-filled';
    }
  }

  function finishTimer(st) {
    if (st.intervalId) {
      clearInterval(st.intervalId);
      st.intervalId = null;
    }
    st.running = false;
    st.finished = true;
    st.remainingMs = 0;
    st.endAt = null;
    renderTimerDom(st);

    if (navigator.vibrate) {
      try { navigator.vibrate([120, 60, 120]); } catch (_) {}
    }
    if (typeof Xp !== 'undefined' && typeof Xp.toast === 'function') {
      Xp.toast('info', 'Descanso terminado. ¡Listo para la siguiente serie!');
    }
  }

  window.xpRestTimerToggle = function(uid, initialSec) {
    const st = getTimerObj(uid, initialSec);
    if (st.finished) return;

    if (st.running) {
      // Pausar
      if (st.endAt) st.remainingMs = Math.max(0, st.endAt - Date.now());
      if (st.intervalId) { clearInterval(st.intervalId); st.intervalId = null; }
      st.running = false;
      st.endAt = null;
      renderTimerDom(st);
      return;
    }

    // Iniciar / reanudar
    st.running = true;
    st.endAt = Date.now() + st.remainingMs;
    renderTimerDom(st);
    st.intervalId = setInterval(() => {
      const left = st.endAt - Date.now();
      if (left <= 0) {
        finishTimer(st);
      } else {
        st.remainingMs = left;
        renderTimerDom(st);
      }
    }, 200);
  };

  window.xpRestTimerReset = function(uid, initialSec) {
    const st = getTimerObj(uid, initialSec);
    if (st.intervalId) {
      clearInterval(st.intervalId);
      st.intervalId = null;
    }
    st.initialSec  = Math.max(1, parseInt(initialSec, 10) || st.initialSec);
    st.remainingMs = st.initialSec * 1000;
    st.endAt       = null;
    st.running     = false;
    st.finished    = false;
    renderTimerDom(st);
  };

  window.xpBuildRestTimerHtml = function(uid, seconds, readOnly) {
    const sec = Math.max(1, Math.min(3600, parseInt(seconds, 10) || 0));
    const safeUid = String(uid).replace(/[^a-zA-Z0-9_-]/g, '_');
    const mmss = window.xpFormatRestMMSS(sec);
    if (readOnly) {
      return `
      <div class="xp-rt-bar is-readonly" data-rest-sec="${sec}">
        <div class="xp-rt-info">
          <span class="xp-rt-word">Descanso</span>
          <span class="xp-rt-clock">${mmss}</span>
        </div>
      </div>`;
    }
    return `
      <div class="xp-rt-bar" id="xpRtBar_${safeUid}" data-rest-sec="${sec}">
        <div class="xp-rt-info">
          <span class="xp-rt-word">Descanso</span>
          <span class="xp-rt-clock">${mmss}</span>
          <span class="xp-rt-done-notice">Tiempo terminado</span>
        </div>
        <div class="xp-rt-controls">
          <button type="button" class="xp-rt-btn xp-rt-btn-reset"
                  onclick="xpRestTimerReset('${safeUid}', ${sec})"
                  aria-label="Reiniciar descanso" title="Reiniciar">
            <i class="ti ti-refresh"></i>
          </button>
          <button type="button" class="xp-rt-btn xp-rt-btn-play"
                  onclick="xpRestTimerToggle('${safeUid}', ${sec})"
                  aria-label="Iniciar descanso" title="Iniciar">
            <i class="ti ti-player-play-filled"></i>
          </button>
        </div>
      </div>`;
  };
})();
</script>
