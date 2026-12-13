<?php $pageTitle = 'Control Diario'; require __DIR__ . '/../layout/header.php'; ?>

<?php
  $fechaSel = $_GET['date'] ?? date('Y-m-d');
  $tsSel    = strtotime($fechaSel);
  $hoyReal  = date('Y-m-d');

  $cntVerif   = count($atletasVerificar   ?? []);
  $cntPend    = count($rutinasPendientes  ?? []);
  $cntAlertas = count($atletasSinAsignar  ?? []) + count($modificacionesPendientes ?? []);

  $mesSel       = date('n', $tsSel);
  $anioSel      = date('Y', $tsSel);
  $diasEnMes    = date('t', $tsSel);
  $prevMonth    = date('Y-m-d', strtotime(date('Y-m-01', $tsSel) . ' -1 month'));
  $nextMonth    = date('Y-m-d', strtotime(date('Y-m-01', $tsSel) . ' +1 month'));
  $meses        = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
  $mesNombre    = $meses[$mesSel - 1];
  $diasSemana   = ['Mon'=>'Lun','Tue'=>'Mar','Wed'=>'Mié','Thu'=>'Jue','Fri'=>'Vie','Sat'=>'Sáb','Sun'=>'Dom'];

  // Colores de avatar por letra (paleta armoniosa)
  $avatarPalette = ['#6366f1','#9BA8AB','#ec4899','#f43f5e','#f97316','#eab308','#22c55e','#14b8a6','#0ea5e9','#3b82f6'];
  function avatarColor(string $name, array $palette): string {
    return $palette[ord(mb_strtoupper(mb_substr($name,0,1))) % count($palette)];
  }

  function renderDiasMiniBarPhp(array $diasEstado): string {
    if (empty($diasEstado)) return '';
    $out = '<div class="cd-dias-mini-bar" role="group" aria-label="Días de la semana">';
    foreach ($diasEstado as $da) {
      $extra = !empty($da['rutina_nombre']) ? ' ('.$da['rutina_nombre'].')' : '';
      $out .= '<span class="cd-dia-pill cd-dia-' . htmlspecialchars($da['color'], ENT_QUOTES, 'UTF-8') . '" title="' . htmlspecialchars($da['nombre'] . ': ' . ucfirst($da['estado']) . $extra, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($da['letra'], ENT_QUOTES, 'UTF-8') . '</span>';
    }
    $out .= '</div>';
    return $out;
  }
?>

<style>
/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
   CONTROL DIARIO — Design System (ui-ux-pro-max v2)
   Priority 1: Accessibility (WCAG 4.5:1)
   Priority 2: Touch (44x44px targets)
   Priority 4: Style Selection (Glassmorphism dark)
   Priority 5: Layout & Responsive (mobile-first)
â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */

/* ------------------------------------------------------------- */
.cd-page { display: flex; flex-direction: column; gap: 20px; }

/* ------------------------------------------------------------- */
.cd-header { display: none; }
.cd-stat-pill {
  display: flex; flex-direction: column; align-items: flex-end;
  background: rgba(94,234,212,0.08);
  border: 1px solid rgba(94,234,212,0.2);
  border-radius: 12px; padding: 8px 14px;
}
.cd-stat-pill .num { font-size: 1.6rem; font-weight: 800; color: var(--accent); line-height: 1; }
.cd-stat-pill .lbl { font-size: 0.62rem; color: rgba(255,255,255,0.45); text-transform: uppercase; letter-spacing: 0.06em; }

/* ------------------------------------------------------------- */
.cd-week-row {
  display: flex; align-items: center; gap: 8px;
}

/* Calendar icon button */
.cd-cal-btn {
  /* P2: 44x44px min touch target */
  display: flex; align-items: center; justify-content: center;
  width: 52px; height: 64px; flex-shrink: 0;
  border-radius: 14px;
  background: rgba(255,255,255,0.025);
  border: 1px solid rgba(255,255,255,0.07);
  color: rgba(255,255,255,0.55);
  cursor: pointer; position: relative;
  transition: background 0.18s, border-color 0.18s;
  -webkit-tap-highlight-color: transparent;
}
.cd-cal-btn:hover  { background: rgba(255,255,255,0.06); color: #fff; border-color: rgba(255,255,255,0.15); }
.cd-cal-btn:active { background: rgba(255,255,255,0.10); transform: scale(0.95); }
.cd-cal-btn i { font-size: 1.3rem; pointer-events: none; }
/* Invisible native date input overlaid */
.cd-cal-btn input[type=date] {
  position: absolute; inset: 0; opacity: 0;
  cursor: pointer; font-size: 16px; /* Prevent iOS zoom */
  width: 100%; height: 100%; border: none;
}

.cd-strip {
  display: flex; gap: 8px; flex: 1;
  overflow-x: auto; padding: 2px 0 14px;
  scrollbar-width: none; -ms-overflow-style: none;
  scroll-behavior: smooth;
}
.cd-strip::-webkit-scrollbar { display: none; }

.cd-day {
  display: flex; flex-direction: column; align-items: center; justify-content: center;
  /* P2: min 44x44px */
  min-width: 48px; height: 64px;
  border-radius: 14px; flex-shrink: 0;
  background: rgba(255,255,255,0.025);
  border: 1px solid rgba(255,255,255,0.05);
  color: rgba(255,255,255,0.38); text-decoration: none;
  transition: background 0.18s, border-color 0.18s, color 0.18s, transform 0.12s;
  position: relative; -webkit-tap-highlight-color: transparent;
}
.cd-day:active { transform: scale(0.94); }
.cd-day .dn { font-size: 0.62rem; text-transform: uppercase; font-weight: 700; letter-spacing: 0.06em; }
.cd-day .dd { font-size: 1.15rem; font-weight: 700; color: rgba(255,255,255,0.85); margin-top: 1px; }

/* Selected day */
.cd-day.is-sel {
  background: rgba(94,234,212,0.10);
  border-color: rgba(94,234,212,0.35);
}
.cd-day.is-sel .dd { color: var(--accent); }
.cd-day.is-sel .dn { color: rgba(94,234,212,0.8); }

/* Today indicator */
.cd-day.is-today::after {
  content: '';
  position: absolute; bottom: 7px;
  width: 4px; height: 4px; border-radius: 50%;
  background: #fbbf24;
}
.cd-day.is-today .dd { color: #fbbf24; }
.cd-day.is-today { border-color: rgba(251,191,36,0.3); background: rgba(251,191,36,0.04); }

/* Today AND selected */
.cd-day.is-today.is-sel {
  background: rgba(251,191,36,0.12);
  border-color: rgba(251,191,36,0.5);
}

/* ------------------------------------------------------------- */
.cd-tabs {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 4px;
  background: rgba(0,0,0,0.30);
  border-radius: 14px;
  padding: 4px;
  overflow: hidden;
  box-shadow: inset 0 2px 6px rgba(0,0,0,0.25);
  width: 100%;
  box-sizing: border-box;
}

.cd-tab {
  width: 100%;
  min-width: 0;
  display: flex; align-items: center; justify-content: center; gap: 5px;
  white-space: nowrap;
  height: 42px; padding: 0 6px;
  border: 1px solid transparent;
  background: transparent;
  color: rgba(255,255,255,0.45);
  font-size: 0.82rem; font-weight: 600;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.18s ease;
  -webkit-tap-highlight-color: transparent;
  box-sizing: border-box;
}
.cd-tab i {
  font-size: 1rem;
  flex-shrink: 0;
}
.cd-tab .cd-tab-text {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.cd-tab:active { opacity: 0.75; }
.cd-tab.is-active {
  background: rgba(255,255,255,0.08);
  border-color: rgba(255,255,255,0.2);
  color: #fff;
  box-shadow: 0 2px 8px rgba(0,0,0,0.3);
}
.cd-badge {
  display: inline-flex; align-items: center; justify-content: center;
  min-width: 18px; height: 18px; padding: 0 4px;
  border-radius: 99px; font-size: 0.62rem; font-weight: 800;
  flex-shrink: 0;
  line-height: 1;
}
.cd-badge-green  { background: rgba(52,211,153,0.20); color: #34d399; }
.cd-badge-blue   { background: rgba(56,189,248,0.20); color: #38bdf8; }
.cd-badge-red    { background: rgba(248,113,113,0.20); color: #f87171; }
.cd-tab.is-active .cd-badge-green { background: #34d399; color: #000; }
.cd-tab.is-active .cd-badge-blue  { background: #38bdf8; color: #000; }
.cd-tab.is-active .cd-badge-red   { background: #f87171; color: #000; }

@media (max-width: 380px) {
  .cd-tab {
    font-size: 0.72rem;
    gap: 3px;
    padding: 0 2px;
  }
  .cd-tab i {
    font-size: 0.88rem;
  }
  .cd-badge {
    min-width: 16px;
    height: 16px;
    font-size: 0.58rem;
    padding: 0 3px;
  }
}

/* ------------------------------------------------------------- */
.cd-panel { display: none; }
.cd-panel.is-active { display: flex; flex-direction: column; gap: 0; }

/* ------------------------------------------------------------- */
.cd-glass {
  background: transparent;
  border: none;
  border-radius: 0;
  overflow: visible;
  padding: 0;
}

/* ------------------------------------------------------------- */
.cd-card {
  display: flex; align-items: center; gap: 14px;
  /* P2: enough vertical padding for comfortable 44px touch zone */
  padding: 13px 16px;
  margin-bottom: 12px;
  text-decoration: none;
  transition: background 0.12s, transform 0.15s, border-color 0.12s; position: relative;
  -webkit-tap-highlight-color: transparent;
}
.cd-card:last-child { margin-bottom: 0; }
.cd-card:hover { border-color: rgba(255,255,255,0.1); }
.cd-card:active { background: rgba(12, 12, 20, 0.90); transform: scale(0.98); }

/* Avatar */
.cd-avatar {
  width: 50px; height: 50px; border-radius: 50%;
  display: grid; place-items: center; flex-shrink: 0;
  font-size: 1.2rem; font-weight: 800; color: #fff;
  /* ring color set inline per state */
}
/* Status ring variants */
.cd-avatar.ring-green { box-shadow: 0 0 0 2px #34d399; }
.cd-avatar.ring-blue  { box-shadow: 0 0 0 2px #38bdf8; }
.cd-avatar.ring-amber { box-shadow: 0 0 0 2px #fbbf24; }
.cd-avatar.ring-red   { box-shadow: 0 0 0 2px #f87171; }

/* Info block */
.cd-card-info { flex: 1; min-width: 0; }
.cd-card-name {
  font-size: 0.95rem; font-weight: 600; color: #fff;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
  line-height: 1.3;
}
.cd-card-sub {
  font-size: 0.78rem; color: rgba(255,255,255,0.45); margin-top: 2px;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
  display: flex; align-items: center; gap: 5px;
}
.cd-card-sub .dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }
.cd-card-sub .live-dot { background: #38bdf8; animation: livePulse 1.5s infinite; }
.cd-card-sub .done-dot { background: #34d399; }
@keyframes livePulse {
  0%,100% { opacity:1; transform:scale(1); }
  50%      { opacity:.5; transform:scale(1.4); }
}

/* ── Micro-badges de Días de la Semana (UI-UX-PRO-MAX) ── */
.cd-dias-mini-bar {
  display: flex;
  align-items: center;
  gap: 3px;
  margin: 3px 0 3px;
  flex-wrap: wrap;
}
.cd-dia-pill {
  width: 17px;
  height: 17px;
  border-radius: 4px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 0.62rem;
  font-weight: 800;
  line-height: 1;
  text-transform: uppercase;
  user-select: none;
  transition: transform 0.15s ease;
}
.cd-dia-pill:hover {
  transform: scale(1.15);
}
.cd-dia-pill.cd-dia-verde {
  background: rgba(52, 211, 153, 0.18);
  border: 1px solid rgba(52, 211, 153, 0.45);
  color: #34d399;
}
.cd-dia-pill.cd-dia-azul {
  background: rgba(56, 189, 248, 0.18);
  border: 1px solid rgba(56, 189, 248, 0.45);
  color: #38bdf8;
}
.cd-dia-pill.cd-dia-rojo {
  background: rgba(248, 113, 113, 0.18);
  border: 1px solid rgba(248, 113, 113, 0.45);
  color: #f87171;
}

/* Barra de leyenda en Completadas */
.cd-dias-legend-bar {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 14px;
  margin-bottom: 16px;
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 12px;
  font-size: 0.75rem;
  color: #9ca3af;
  flex-wrap: wrap;
}
.cd-dias-legend-bar .cd-legend-label {
  font-weight: 700;
  color: #e2e8f0;
  display: flex;
  align-items: center;
  gap: 5px;
}
.cd-dias-legend-bar .cd-legend-item {
  display: flex;
  align-items: center;
  gap: 6px;
}

/* Action button (P2: 44x44px) */
.cd-action {
  width: 40px; height: 40px; border-radius: 50%; flex-shrink: 0;
  display: grid; place-items: center; border: none; cursor: pointer;
  transition: transform 0.15s, opacity 0.15s; font-size: 1.05rem;
  -webkit-tap-highlight-color: transparent;
}
.cd-action:active { transform: scale(0.88); }
.cd-action.act-check  { background: rgba(52,211,153,0.12); color: #34d399; }
.cd-action.act-arrow  { background: rgba(255,255,255,0.15); color: #FFFFFF; }
.cd-action.act-plus   { background: rgba(248,113,113,0.12); color: #f87171; }
.cd-action.act-eye    { background: rgba(245,158,11,0.12);  color: #f59e0b; }
/* Loading state */
.cd-action.is-loading { opacity: 0.6; pointer-events: none; }
@keyframes spin { to { transform: rotate(360deg); } }
.cd-action.is-loading i { display: inline-block; animation: spin 0.8s linear infinite; }

/* ------------------------------------------------------------- */
.cd-empty {
  /* P1: glassmorphism wrapper ensures 4.5:1 even over the bg image */
  display: flex; flex-direction: column; align-items: center; justify-content: center;
  gap: 14px; padding: 48px 24px; text-align: center;
}
.cd-empty svg { opacity: 0.35; }
.cd-empty h3 {
  font-size: 1rem; font-weight: 700; color: #fff; margin: 0;
  /* P1: white on rgba(8,10,22,0.50) â†’ ~12:1 ratio âœ“ */
}
.cd-empty p { font-size: 0.82rem; color: rgba(255,255,255,0.45); margin: 0; max-width: 220px; line-height: 1.5; }
.cd-empty.is-ok svg  { opacity: 0.7; }
.cd-empty.is-ok svg path { stroke: #34d399; }

/* -------------------------------------------------------------
   ACCORDION ROUTINE DRAWER (BENTO UI)
------------------------------------------------------------- */
.cd-item-wrapper {
  margin-bottom: 12px;
  display: flex;
  flex-direction: column;
}
.cd-item-wrapper:last-child {
  margin-bottom: 0;
}
.cd-item-wrapper .cd-card {
  margin-bottom: 0;
  cursor: pointer;
  user-select: none;
}
.cd-item-wrapper.is-open .cd-card {
  border-bottom-left-radius: 0;
  border-bottom-right-radius: 0;
  border-bottom-color: rgba(255, 255, 255, 0.06);
}
.cd-chevron {
  transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
  display: inline-block;
  font-size: 1.1rem;
}
.cd-item-wrapper.is-open .cd-chevron {
  transform: rotate(90deg);
}

.cd-rutina-drawer {
  display: none;
  background: rgba(14, 16, 26, 0.94);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-top: none;
  border-bottom-left-radius: 18px;
  border-bottom-right-radius: 18px;
  padding: 16px;
  box-shadow: inset 0 2px 8px rgba(0,0,0,0.4), 0 8px 24px rgba(0,0,0,0.25);
}
.cd-item-wrapper.is-open .cd-rutina-drawer {
  display: flex;
  flex-direction: column;
  gap: 12px;
  animation: cddSlideDown 0.22s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes cddSlideDown {
  from { opacity: 0; transform: translateY(-6px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* Drawer Header */
.cdd-header {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding-bottom: 12px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.07);
}
.cdd-title-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}
.cdd-rutina-name {
  font-size: 0.95rem;
  font-weight: 700;
  color: #fff;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.cdd-rutina-name i {
  color: var(--accent, #6366f1);
  font-size: 1.1rem;
}
.cdd-badge {
  font-size: 0.72rem;
  font-weight: 700;
  padding: 3px 9px;
  border-radius: 12px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}
.cdd-badge.badge-done {
  background: rgba(52, 211, 153, 0.15);
  color: #34d399;
  border: 1px solid rgba(52, 211, 153, 0.3);
}
.cdd-badge.badge-plan {
  background: rgba(56, 189, 248, 0.15);
  color: #38bdf8;
  border: 1px solid rgba(56, 189, 248, 0.3);
}

/* ── Categorización por Grupo Muscular (Estilo Atleta) ── */
.cdd-grupos-container {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.cdd-group-block {
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.cdd-group-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 2px 2px 1px;
  position: relative;
}
.cdd-btn-inline-update {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 3px 9px;
  min-height: 24px;
  border-radius: 7px;
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.01em;
  background: rgba(155, 168, 171, 0.12);
  border: 1px solid rgba(155, 168, 171, 0.32);
  color: #CCD0CF;
  cursor: pointer;
  white-space: nowrap;
  flex-shrink: 0;
  transition: background 0.18s ease, border-color 0.18s ease, color 0.18s ease, transform 0.15s ease;
}
.cdd-btn-inline-update i {
  font-size: 0.78rem;
  color: #9BA8AB;
}
.cdd-btn-inline-update:hover {
  background: #9BA8AB;
  border-color: #CCD0CF;
  color: #06141B;
}
.cdd-btn-inline-update:hover i {
  color: #06141B;
}

/* ── Editor Inline de Rutina dentro del Drawer de Asistencias ── */
.asist-inline-editor {
  display: flex;
  flex-direction: column;
  gap: 10px;
  padding: 4px 0 6px;
}
.asist-ed-topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  flex-wrap: wrap;
}
.asist-ed-actions {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-left: auto;
}
.asist-ed-btn {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 6px 12px;
  border-radius: 9px;
  font-size: 0.76rem;
  font-weight: 700;
  cursor: pointer;
  border: 1px solid rgba(255, 255, 255, 0.12);
  background: rgba(255, 255, 255, 0.06);
  color: #cbd5e1;
  transition: all 0.18s ease;
}
.asist-ed-btn:hover {
  background: rgba(255, 255, 255, 0.12);
  color: #fff;
}
.asist-ed-btn.is-save {
  background: #9BA8AB;
  border-color: #CCD0CF;
  color: #06141B;
  font-weight: 800;
}
.asist-ed-btn.is-save:hover {
  background: #CCD0CF;
  color: #06141B;
}
.asist-inline-editor .ex-block {
  background: rgba(14, 18, 26, 0.92);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 14px;
  overflow: hidden;
}
.asist-inline-editor .ex-block-head {
  display: flex;
  align-items: center;
  gap: 9px;
  padding: 10px 12px 8px;
}
.asist-inline-editor .ex-thumb {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: rgba(155, 168, 171, 0.14);
  border: 1.5px solid rgba(155, 168, 171, 0.35);
  display: grid;
  place-items: center;
  font-size: 1rem;
  color: #CCD0CF;
  flex-shrink: 0;
  overflow: hidden;
}
.asist-inline-editor .ex-name {
  flex: 1;
  font-size: 0.88rem;
  font-weight: 700;
  color: #fff;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.asist-inline-editor .ex-btn-dots {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  border: none;
  background: transparent;
  color: #94a3b8;
  display: grid;
  place-items: center;
  cursor: pointer;
}
.asist-inline-editor .ex-btn-dots:hover {
  background: rgba(255, 255, 255, 0.08);
  color: #fff;
}
.asist-inline-editor .ex-impl-toolbar {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding: 0 12px 10px;
  border-bottom: 1px dashed rgba(255, 255, 255, 0.06);
  margin-bottom: 6px;
}
.asist-inline-editor .ex-impl-chips {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 5px;
}
@media (min-width: 640px) {
  .asist-inline-editor .ex-impl-chips {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}
.asist-inline-editor .impl-chip {
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.09);
  border-radius: 10px;
  color: #94a3b8;
  font-size: 0.7rem;
  font-weight: 700;
  padding: 6px 8px;
  min-height: 34px;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.asist-inline-editor .impl-chip.active {
  background: rgba(155, 168, 171, 0.2);
  border-color: rgba(155, 168, 171, 0.5);
  color: #CCD0CF;
}
.asist-inline-editor .impl-chip.active[data-impl="sin_peso"] {
  background: rgba(34, 197, 94, 0.15);
  border-color: rgba(34, 197, 94, 0.4);
  color: #4ade80;
}
.asist-inline-editor .impl-chip.active[data-impl="polea_maquina"] {
  background: rgba(56, 189, 248, 0.15);
  border-color: rgba(56, 189, 248, 0.4);
  color: #38bdf8;
}
.asist-inline-editor .ex-unit-toggle {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  background: rgba(0, 0, 0, 0.28);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 10px;
  padding: 3px 5px 3px 9px;
}
.asist-inline-editor .unit-toggle-text {
  font-size: 0.64rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: #94a3b8;
}
.asist-inline-editor .unit-pills-group {
  display: inline-flex;
  gap: 4px;
}
.asist-inline-editor .unit-pill-btn {
  background: transparent;
  border: 1px solid transparent;
  color: #94a3b8;
  font-size: 0.68rem;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 7px;
  cursor: pointer;
}
.asist-inline-editor .unit-pill-btn.active {
  background: rgba(56, 189, 248, 0.2);
  border-color: rgba(56, 189, 248, 0.45);
  color: #38bdf8;
}
.asist-inline-editor .ex-rest-row {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 0 12px 8px;
  cursor: pointer;
  font-size: 0.76rem;
  font-weight: 700;
  color: #9BA8AB;
}
.asist-inline-editor .set-cols,
.asist-inline-editor .set-row {
  display: grid;
  grid-template-columns: 40px minmax(0, 1fr) minmax(0, 1fr) minmax(0, 0.9fr);
  gap: 6px;
  padding: 5px 12px;
  align-items: center;
}
.asist-inline-editor .set-row {
  border-top: 1px solid rgba(255, 255, 255, 0.05);
}
.asist-inline-editor .set-col-label {
  font-size: 0.6rem;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: #94a3b8;
  text-align: center;
}
.asist-inline-editor .rir-toggle-header {
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  user-select: none;
}
.asist-inline-editor .rir-status-pill {
  font-size: 0.56rem;
  padding: 1px 4px;
  border-radius: 4px;
  background: rgba(155, 168, 171, 0.22);
  color: #CCD0CF;
  font-weight: 800;
}
.asist-inline-editor .ex-block.rir-disabled .rir-status-pill {
  background: rgba(239, 68, 68, 0.2);
  color: #f87171;
}
.asist-inline-editor .ex-block.rir-disabled .set-input-rir {
  opacity: 0.22;
  pointer-events: none;
}
.asist-inline-editor .set-badge {
  width: 32px;
  height: 32px;
  border-radius: 9px;
  display: grid;
  place-items: center;
  font-size: 0.78rem;
  font-weight: 800;
  border: 1.5px solid rgba(155, 168, 171, 0.38);
  background: rgba(155, 168, 171, 0.14);
  color: #CCD0CF;
  justify-self: center;
  cursor: pointer;
  padding: 0;
}
.asist-inline-editor .set-badge[data-type="calentamiento"] { background: rgba(251, 191, 36, 0.16); color: #fbbf24; border-color: rgba(251, 191, 36, 0.4); }
.asist-inline-editor .set-badge[data-type="fallo"]         { background: rgba(248, 113, 113, 0.16); color: #f87171; border-color: rgba(248, 113, 113, 0.4); }
.asist-inline-editor .set-badge[data-type="drop"]          { background: rgba(96, 165, 250, 0.16); color: #60a5fa; border-color: rgba(96, 165, 250, 0.4); }
.asist-inline-editor .set-input {
  width: 100%;
  min-width: 0;
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 9px;
  padding: 6px 4px;
  color: #fff;
  font-size: 0.82rem;
  font-weight: 700;
  text-align: center;
  outline: none;
  box-sizing: border-box;
}
.asist-inline-editor .set-input:focus {
  border-color: #9BA8AB;
}
.asist-inline-editor .btn-add-set {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
  width: calc(100% - 24px);
  margin: 8px 12px 12px;
  min-height: 36px;
  background: rgba(155, 168, 171, 0.08);
  border: 1.5px dashed rgba(155, 168, 171, 0.35);
  border-radius: 10px;
  color: #CCD0CF;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
}
.asist-inline-editor .btn-add-set:hover {
  background: rgba(155, 168, 171, 0.16);
  color: #fff;
}
.asist-ed-cardio-panel {
  background: rgba(18, 18, 26, 0.9);
  border: 1px solid rgba(239, 68, 68, 0.28);
  border-radius: 13px;
  padding: 10px 12px;
}
.asist-ed-cardio-pill {
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.12);
  color: #cbd5e1;
  padding: 3px 9px;
  border-radius: 8px;
  font-size: 0.74rem;
  font-weight: 700;
  cursor: pointer;
}
.asist-ed-cardio-pill.active {
  background: #ef4444;
  border-color: #ef4444;
  color: #fff;
}
.cdd-group-title {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 0.68rem;
  font-weight: 800;
  color: var(--text-purple, #B5C0C3);
  text-transform: uppercase;
  letter-spacing: 0.7px;
}
.cdd-group-title i {
  font-size: 0.88rem;
  color: var(--accent-primary, #9BA8AB);
}
.cdd-group-pill {
  font-size: 0.65rem;
  font-weight: 700;
  color: rgba(255, 255, 255, 0.45);
  background: rgba(255, 255, 255, 0.05);
  padding: 2px 8px;
  border-radius: 99px;
  border: 1px solid rgba(255, 255, 255, 0.06);
}

/* ── Badges de Implemento (Estilo Atleta) ── */
.wd-impl-tag {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 0.62rem;
  font-weight: 800;
  padding: 2px 7px;
  border-radius: 6px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}
.wd-impl-mancuerna {
  background: rgba(155, 168, 171, 0.16);
  color: #CCD0CF;
  border: 1px solid rgba(155, 168, 171, 0.35);
}
.wd-impl-barra {
  background: rgba(155, 168, 171, 0.15);
  color: #CCD0CF;
  border: 1px solid rgba(155, 168, 171, 0.3);
}
.wd-impl-polea {
  background: rgba(56, 189, 248, 0.15);
  color: #7dd3fc;
  border: 1px solid rgba(56, 189, 248, 0.35);
}
.wd-impl-sin_peso {
  background: rgba(74, 222, 128, 0.15);
  color: #4ade80;
  border: 1px solid rgba(74, 222, 128, 0.35);
}
.wd-impl-maquina {
  background: rgba(251, 146, 60, 0.15);
  color: #fb923c;
  border: 1px solid rgba(251, 146, 60, 0.35);
}

/* Session Notes */
.cdd-notas {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  background: rgba(245, 158, 11, 0.08);
  border: 1px solid rgba(245, 158, 11, 0.22);
  border-radius: 10px;
  padding: 9px 12px;
  font-size: 0.8rem;
  color: #fbbf24;
  line-height: 1.4;
}
.cdd-notas i {
  font-size: 1.05rem;
  flex-shrink: 0;
  margin-top: 1px;
}

/* Exercises List */
.cdd-ejercicios {
  display: flex;
  flex-direction: column;
  gap: 5px;
}
/* ── Tarjeta Compacta de Ejercicio (Estilo Atleta Bento UI) ── */
.cdd-ejercicio-card {
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.06);
  border-radius: 11px;
  padding: 6px 10px;
  display: flex;
  flex-direction: column;
  gap: 5px;
  transition: background 0.2s, border-color 0.2s;
}
.cdd-ejercicio-card:hover {
  background: rgba(255, 255, 255, 0.05);
  border-color: rgba(255, 255, 255, 0.12);
}
.cdd-ej-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  width: 100%;
}
.cdd-ej-left {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
  flex: 1;
}
.cdd-ej-num {
  width: 24px;
  height: 24px;
  border-radius: 7px;
  background: rgba(255, 255, 255, 0.06);
  display: grid;
  place-items: center;
  font-size: 0.7rem;
  font-weight: 800;
  color: #9ca3af;
  flex-shrink: 0;
}
.cdd-ej-info {
  flex: 1;
  min-width: 0;
}
.cdd-ej-name-row {
  display: flex;
  align-items: center;
  gap: 5px;
  flex-wrap: wrap;
}
.cdd-ej-nombre {
  font-size: 0.83rem;
  font-weight: 700;
  color: #fff;
  line-height: 1.18;
  word-break: break-word;
}
.cdd-btn-dots {
  width: 28px;
  height: 28px;
  border-radius: 7px;
  background: transparent;
  border: none;
  color: #9ca3af;
  display: grid;
  place-items: center;
  cursor: pointer;
  font-size: 1.05rem;
  flex-shrink: 0;
  transition: color 0.2s, background 0.2s;
}
.cdd-btn-dots:hover {
  color: #fff;
  background: rgba(255, 255, 255, 0.08);
}
.cdd-btn-dots:active {
  transform: scale(0.94);
}

/* ── Tabla de Series Minimalista (Clean Data Grid) ── */
.cdd-series-table {
  width: 100%;
  margin-top: 4px;
  display: flex;
  flex-direction: column;
}
.cdd-st-head {
  display: grid;
  grid-template-columns: 32px minmax(0, 1.15fr) minmax(0, 1.05fr) minmax(0, 0.92fr) 32px;
  gap: 5px;
  padding: 4px 2px 6px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.06);
  width: 100%;
  box-sizing: border-box;
}
.cdd-st-th {
  font-size: 0.65rem;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: #64748b;
  white-space: nowrap;
}
.cdd-st-th.col-center {
  text-align: center;
  display: flex;
  align-items: center;
  justify-content: center;
}
.cdd-st-th.col-right {
  text-align: right;
  display: flex;
  align-items: center;
  justify-content: flex-end;
  padding-right: 2px;
}
.cdd-st-body {
  display: flex;
  flex-direction: column;
  max-height: 280px;
  overflow-y: auto;
}
.cdd-st-body::-webkit-scrollbar {
  width: 3px;
}
.cdd-st-body::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.12);
  border-radius: 3px;
}
.cdd-st-row {
  display: grid;
  grid-template-columns: 32px minmax(0, 1.15fr) minmax(0, 1.05fr) minmax(0, 0.92fr) 32px;
  gap: 5px;
  align-items: center;
  padding: 4px 2px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.03);
  transition: background 0.15s ease;
  width: 100%;
  box-sizing: border-box;
}
.cdd-st-row > *,
.cdd-st-head > * {
  min-width: 0;
}
.cdd-st-row:last-child {
  border-bottom: none;
}
.cdd-st-row:hover {
  background: rgba(255, 255, 255, 0.02);
}

/* Serie badge minimalista */
.cdd-box-num {
  width: 24px;
  height: 24px;
  border-radius: 7px;
  display: grid;
  place-items: center;
  font-size: 0.74rem;
  font-weight: 800;
  user-select: none;
  background: rgba(155, 168, 171, 0.14);
  color: #CCD0CF;
  margin: 0 auto;
}
.cdd-box-num.is-warmup {
  background: rgba(251, 191, 36, 0.12);
  color: #fbbf24;
}
.cdd-box-num.is-failure {
  background: rgba(248, 113, 113, 0.12);
  color: #f87171;
}
.cdd-box-num.is-drop {
  background: rgba(96, 165, 250, 0.12);
  color: #60a5fa;
}

/* Celda de carga */
.cdd-cell-peso {
  font-size: 0.78rem;
  color: #cbd5e1;
  white-space: nowrap;
  display: flex;
  align-items: center;
  justify-content: center;
  text-align: center;
  min-width: 0;
}
.cdd-cell-peso.is-bodyweight {
  color: #4ade80;
  font-size: 0.74rem;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 3px;
}

/* Celda de repeticiones */
.cdd-cell-reps {
  text-align: center;
  font-size: 0.78rem;
  color: #f1f5f9;
  font-weight: 700;
}
.cdd-cell-reps small {
  color: #64748b;
  font-weight: 500;
  font-size: 0.68rem;
  margin-left: 2px;
}

/* Celda RIR */
.cdd-cell-rir {
  text-align: right;
  padding-right: 2px;
}
.cdd-data-rir {
  display: inline-block;
  padding: 1px 6px;
  border-radius: 5px;
  font-size: 0.68rem;
  font-weight: 800;
  background: rgba(155, 168, 171, 0.12);
  color: #CCD0CF;
}
.cdd-data-done {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  border-radius: 5px;
  background: rgba(34, 197, 94, 0.12);
  color: #4ade80;
  font-size: 0.75rem;
  margin-left: auto;
}

@media (max-width: 420px) {
  .cdd-st-head,
  .cdd-st-row {
    grid-template-columns: 28px minmax(0, 1.15fr) minmax(0, 1fr) minmax(0, 0.9fr) 28px;
    gap: 4px;
  }
  .cdd-series-table.no-rir .cdd-st-head,
  .cdd-series-table.no-rir .cdd-st-row {
    grid-template-columns: 28px minmax(0, 1.15fr) minmax(0, 1fr) 28px;
  }
}

/* ── Bottom Sheet de Opciones de Ejercicio (Drawer) ── */
.cdd-bs-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.68);
  backdrop-filter: blur(4px);
  -webkit-backdrop-filter: blur(4px);
  z-index: 9998;
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.25s ease;
}
.cdd-bs-overlay.is-open {
  display: block;
  opacity: 1;
  pointer-events: auto;
}
.cdd-bs-sheet {
  display: none; /* Crucial: no genera overflow fuera de la pantalla cuando está cerrado */
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  max-width: 500px;
  margin: 0 auto;
  background: #141724;
  border-top-left-radius: 22px;
  border-top-right-radius: 22px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-bottom: none;
  z-index: 9999;
  transform: translateY(100%);
  opacity: 0;
  pointer-events: none;
  transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.25s ease;
  box-shadow: 0 -10px 40px rgba(0, 0, 0, 0.65);
  padding-bottom: calc(18px + env(safe-area-inset-bottom, 12px));
}
.cdd-bs-sheet.is-open {
  display: block;
  transform: translateY(0);
  opacity: 1;
  pointer-events: auto;
}
.cdd-bs-handle {
  width: 40px;
  height: 4px;
  background: rgba(255, 255, 255, 0.2);
  border-radius: 2px;
  margin: 12px auto 14px;
}
.cdd-bs-title {
  font-size: 0.95rem;
  font-weight: 800;
  color: #fff;
  text-align: center;
  padding: 0 20px 14px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}
.cdd-bs-item {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 13px 20px;
  min-height: 52px;
  cursor: pointer;
  transition: background 0.15s;
  border-bottom: 1px solid rgba(255, 255, 255, 0.06);
  color: #e2e8f0;
  font-size: 0.92rem;
  user-select: none;
}
.cdd-bs-item:last-child {
  border-bottom: none;
}
.cdd-bs-item:hover {
  background: rgba(255, 255, 255, 0.05);
}
.cdd-bs-item:active {
  background: rgba(255, 255, 255, 0.09);
}
.cdd-bs-item i {
  font-size: 1.25rem;
  color: var(--text-purple, #B5C0C3);
  width: 24px;
  flex-shrink: 0;
  text-align: center;
}
.cdd-bs-item.danger {
  color: #f87171;
}
.cdd-bs-item.danger i {
  color: #f87171;
}

/* States */
.cdd-loading, .cdd-empty, .cdd-error {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 20px 12px;
  font-size: 0.82rem;
  color: rgba(255, 255, 255, 0.5);
  text-align: center;
}
.cdd-spin {
  animation: spin 0.8s linear infinite;
  font-size: 1.1rem;
  color: var(--accent, #6366f1);
}
.cdd-error {
  color: #f87171;
}
.cdd-error i {
  font-size: 1.1rem;
}

/* ------------------------------------------------------------- */
@media (max-width: 767px) {
  .xp-main  { padding-bottom: 0 !important; display: flex; flex-direction: column; }
  .xp-footer { display: none !important; }
  .cd-panel.is-active { padding-bottom: 80px; }
}

/* ════ ESTILOS PARA RUTINAS PLEGADAS, THUMBNAILS Y MODAL BENTO UI ════ */
.cdd-ejercicio-card.is-collapsed .cdd-series-table {
  display: none !important;
}
.cdd-ej-header {
  cursor: pointer;
  user-select: none;
}
.cdd-ej-right {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
}
.cdd-ej-summary-pill {
  font-size: 0.68rem;
  font-weight: 700;
  color: #B5C0C3;
  background: rgba(155, 168, 171, 0.12);
  border: 1px solid rgba(155, 168, 171, 0.25);
  border-radius: 99px;
  padding: 3px 9px;
}
.cdd-ej-chevron {
  font-size: 1.15rem;
  color: #94a3b8;
  transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}
.cdd-ejercicio-card:not(.is-collapsed) .cdd-ej-chevron {
  transform: rotate(180deg);
  color: #fff;
}
.cdd-ej-thumb-btn {
  width: 34px;
  height: 34px;
  border-radius: 9px;
  background: rgba(255, 255, 255, 0.04);
  border: 1.5px solid rgba(155, 168, 171, 0.35);
  overflow: hidden;
  position: relative;
  display: grid;
  place-items: center;
  cursor: pointer;
  flex-shrink: 0;
  padding: 0;
  transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
}
.cdd-ej-thumb-btn:hover {
  transform: scale(1.05);
  border-color: #B5C0C3;
  box-shadow: none;
}
.cdd-ej-thumb-btn:active {
  transform: scale(0.96);
}
.cdd-ej-thumb-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}
.cdd-ej-thumb-placeholder {
  color: #B5C0C3;
  font-size: 1.05rem;
  display: grid;
  place-items: center;
  width: 100%;
  height: 100%;
  background: rgba(155, 168, 171, 0.08);
}
.cdd-ej-thumb-zoom-icon {
  position: absolute;
  bottom: 1px;
  right: 1px;
  background: rgba(0, 0, 0, 0.75);
  color: #fff;
  border-radius: 3px;
  font-size: 0.55rem;
  padding: 1px 2px;
  line-height: 1;
  pointer-events: none;
}

/* Controles de series interactivos para entrenador */
.cdd-live-input-wrap {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
}
.cdd-live-input {
  background: rgba(255, 255, 255, 0.05);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 7px;
  color: #fff;
  font-weight: 700;
  font-size: 0.82rem;
  text-align: center;
  width: 46px;
  max-width: 100%;
  height: 28px;
  padding: 0 4px;
  outline: none;
  font-family: inherit;
  transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
}
.cdd-live-input:focus {
  border-color: #9BA8AB;
  background: rgba(155, 168, 171, 0.14);
  box-shadow: 0 0 0 2px rgba(155, 168, 171, 0.22);
}
.cdd-live-input:hover:not(:focus) {
  border-color: rgba(255, 255, 255, 0.18);
  background: rgba(255, 255, 255, 0.08);
}
.cdd-live-input::-webkit-outer-spin-button,
.cdd-live-input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}
.cdd-live-input[type=number] {
  -moz-appearance: textfield;
}
.cdd-live-cell-tag {
  font-size: 0.68rem;
  font-weight: 700;
  color: #4ade80;
  background: rgba(34, 197, 94, 0.1);
  border: 1px solid rgba(34, 197, 94, 0.25);
  padding: 2px 6px;
  border-radius: 6px;
  display: inline-flex;
  align-items: center;
  gap: 3px;
  white-space: nowrap;
}
.cdd-btn-serie-check {
  width: 28px;
  height: 28px;
  border-radius: 7px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  background: rgba(255, 255, 255, 0.05);
  color: #64748b;
  display: grid;
  place-items: center;
  cursor: pointer;
  font-size: 0.95rem;
  transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
  padding: 0;
  margin: 0 auto;
}
.cdd-btn-serie-check:hover {
  border-color: #10b981;
  color: #10b981;
  background: rgba(16, 185, 129, 0.1);
}
.cdd-btn-serie-check.is-checked {
  background: #10b981 !important;
  border-color: #10b981 !important;
  color: #ffffff !important;
  box-shadow: 0 0 10px rgba(16, 185, 129, 0.4);
}
.cdd-st-row.is-serie-completed {
  background: transparent;
}
.cdd-st-row.is-serie-completed .cdd-box-num {
  border-color: rgba(16, 185, 129, 0.5);
  color: #10b981;
}

/* Columnas ajustadas para incluir check interactivo y referencias fijas */
.cdd-st-head, .cdd-st-row {
  display: grid;
  grid-template-columns: 30px minmax(0, 1.35fr) minmax(0, 1fr) minmax(0, 0.85fr) 30px;
  gap: 5px;
  align-items: center;
  width: 100%;
  box-sizing: border-box;
}
.cdd-series-table.no-rir .cdd-st-head,
.cdd-series-table.no-rir .cdd-st-row {
  grid-template-columns: 32px minmax(0, 1.3fr) minmax(0, 1fr) 30px;
  gap: 6px;
}
.cdd-live-input-wrap {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  width: 100%;
  min-width: 0;
}
.cdd-target-ref {
  font-size: 0.68rem;
  font-weight: 700;
  color: #94a3b8;
  font-variant-numeric: tabular-nums;
  user-select: none;
  white-space: nowrap;
  flex-shrink: 0;
}
.cdd-live-input {
  width: 100%;
  max-width: 48px;
  min-width: 0;
  box-sizing: border-box;
}
.cdd-live-input.cdd-live-rir {
  max-width: 36px;
  color: #E2E8E9;
  border-color: rgba(155, 168, 171, 0.35);
  background: rgba(155, 168, 171, 0.1);
}

/* ════ MODAL BENTO UI DETALLE DE EJERCICIO ════ */
.cdd-modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(4, 5, 10, 0.82);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  z-index: 10050;
  opacity: 0;
  visibility: hidden;
  transition: opacity 0.25s ease, visibility 0.25s ease;
}
.cdd-modal-backdrop.is-open {
  opacity: 1;
  visibility: visible;
}
.cdd-modal-container {
  position: fixed;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -46%) scale(0.96);
  width: min(92vw, 560px);
  height: min(88vh, 740px);
  background: #0d0f18;
  border: 1px solid rgba(155, 168, 171, 0.35);
  border-radius: 22px;
  z-index: 10051;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  box-shadow: 0 24px 64px rgba(0, 0, 0, 0.75);
  opacity: 0;
  visibility: hidden;
  transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1);
}
.cdd-modal-container.is-open {
  opacity: 1;
  visibility: visible;
  transform: translate(-50%, -50%) scale(1);
}
.cdd-modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 18px;
  background: rgba(18, 20, 32, 0.95);
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  flex-shrink: 0;
}
.cdd-modal-title-wrap {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}
.cdd-modal-badge {
  font-size: 0.62rem;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.8px;
  color: #B5C0C3;
}
.cdd-modal-title {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 800;
  color: #ffffff;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.cdd-modal-close {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.1);
  color: #94a3b8;
  display: grid;
  place-items: center;
  cursor: pointer;
  font-size: 1.2rem;
  transition: all 0.18s ease;
  flex-shrink: 0;
}
.cdd-modal-close:hover {
  background: rgba(239, 68, 68, 0.18);
  border-color: rgba(239, 68, 68, 0.4);
  color: #f87171;
}
.cdd-modal-body {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-height: 0;
  overflow: hidden;
}

/* ── MITAD SUPERIOR: Carrusel de Medios (48%) ── */
.cdd-modal-media-section {
  height: 48%;
  background: #06070b;
  position: relative;
  overflow: hidden;
  flex-shrink: 0;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}
.cdd-carousel-wrapper {
  width: 100%;
  height: 100%;
  position: relative;
  overflow: hidden;
  user-select: none;
}
.cdd-carousel-track {
  display: flex;
  height: 100%;
  transition: transform 0.32s cubic-bezier(0.2, 0, 0, 1);
  will-change: transform;
}
.cdd-carousel-slide {
  min-width: 100%;
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #000;
  position: relative;
  overflow: hidden;
}
.cdd-carousel-slide img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  background: #000;
}
.cdd-carousel-slide video {
  width: 100%;
  height: 100%;
  object-fit: contain;
  background: #000;
}
.cdd-carousel-slide iframe {
  width: 100%;
  height: 100%;
  border: none;
}
.cdd-slide-label {
  position: absolute;
  top: 10px;
  left: 12px;
  background: rgba(0, 0, 0, 0.72);
  border: 1px solid rgba(255, 255, 255, 0.15);
  border-radius: 99px;
  padding: 3px 10px;
  font-size: 0.65rem;
  font-weight: 800;
  text-transform: uppercase;
  color: #fff;
  letter-spacing: 0.5px;
  z-index: 4;
}
.cdd-carousel-arrow {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: rgba(0, 0, 0, 0.65);
  border: 1px solid rgba(255, 255, 255, 0.18);
  color: #fff;
  display: grid;
  place-items: center;
  cursor: pointer;
  z-index: 5;
  font-size: 1.1rem;
  transition: background 0.18s, transform 0.18s;
}
.cdd-carousel-arrow:hover {
  background: rgba(155, 168, 171, 0.65);
  transform: translateY(-50%) scale(1.08);
}
.cdd-carousel-arrow.prev { left: 10px; }
.cdd-carousel-arrow.next { right: 10px; }
.cdd-carousel-dots {
  position: absolute;
  bottom: 10px;
  left: 50%;
  transform: translateX(-50%);
  display: flex;
  gap: 6px;
  z-index: 5;
}
.cdd-carousel-dot {
  width: 7px;
  height: 7px;
  border-radius: 99px;
  background: rgba(255, 255, 255, 0.35);
  cursor: pointer;
  transition: all 0.22s ease;
}
.cdd-carousel-dot.active {
  width: 20px;
  background: #B5C0C3;
  box-shadow: none;
}

/* ── MITAD INFERIOR: Pestañas Indicaciones & Configuración (52%) ── */
.cdd-modal-info-section {
  height: 52%;
  display: flex;
  flex-direction: column;
  background: #111422;
  min-height: 0;
  position: relative;
}
.cdd-modal-tabs {
  display: flex;
  background: rgba(0, 0, 0, 0.25);
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  flex-shrink: 0;
}
.cdd-modal-tab-btn {
  flex: 1;
  padding: 12px 14px;
  background: transparent;
  border: none;
  border-bottom: 2px solid transparent;
  color: #94a3b8;
  font-weight: 700;
  font-size: 0.82rem;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  cursor: pointer;
  transition: color 0.18s, border-color 0.18s, background 0.18s;
  font-family: inherit;
}
.cdd-modal-tab-btn:hover {
  color: #fff;
}
.cdd-modal-tab-btn.is-active {
  color: #ffffff;
  border-bottom-color: #9BA8AB;
  background: rgba(155, 168, 171, 0.08);
}
.cdd-modal-tab-panes {
  flex: 1;
  overflow-y: auto;
  min-height: 0;
  padding: 16px;
  box-sizing: border-box;
}
.cdd-tab-pane {
  display: none;
}
.cdd-tab-pane.is-active {
  display: block;
  animation: cddFadeIn 0.22s ease;
}
@keyframes cddFadeIn {
  from { opacity: 0; transform: translateY(6px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* Tarjetas de pasos */
.cdd-step-card {
  display: flex;
  gap: 12px;
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.06);
  border-radius: 14px;
  padding: 12px 14px;
  margin-bottom: 10px;
}
.cdd-step-num {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: rgba(155, 168, 171, 0.2);
  border: 1px solid rgba(155, 168, 171, 0.4);
  color: #CCD0CF;
  font-weight: 800;
  font-size: 0.8rem;
  display: grid;
  place-items: center;
  flex-shrink: 0;
}
.cdd-step-body {
  flex: 1;
  min-width: 0;
}
.cdd-step-title {
  font-weight: 700;
  font-size: 0.88rem;
  color: #ffffff;
  margin-bottom: 4px;
}
.cdd-step-desc {
  font-size: 0.8rem;
  color: #94a3b8;
  line-height: 1.45;
}
.cdd-step-media-thumb {
  width: 100%;
  max-height: 160px;
  object-fit: cover;
  border-radius: 10px;
  margin-top: 10px;
  border: 1px solid rgba(255, 255, 255, 0.1);
  display: block;
}
.cdd-step-media-video {
  width: 100%;
  max-height: 180px;
  border-radius: 10px;
  margin-top: 10px;
  background: #000;
  border: 1px solid rgba(255, 255, 255, 0.1);
  display: block;
}
.cdd-modal-empty {
  text-align: center;
  padding: 28px 16px;
  color: #64748b;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
}
.cdd-modal-empty i {
  font-size: 2.2rem;
  color: #475569;
}
</style>

<div class="cd-page">

  <!-- -- HEADER (PREMIUM BENTO UI) -- -->
  <div class="sys-top-header premium-header">
    <div class="user-info-group">
      <div class="rl-header-icon" style="width: 42px; height: 42px; border-radius: 12px; background: linear-gradient(135deg, var(--accent-primary, #9BA8AB), var(--accent-hover, #B5C0C3)); display: grid; place-items: center; color: #06141B; flex-shrink: 0; font-size: 1.25rem;">
        <i class="ti ti-calendar-check"></i>
      </div>
      <div class="user-text-wrap">
        <h1 class="sys-top-title user-name-gradient" title="Control Diario" style="font-size: 1.12rem !important; font-weight: 800; color: var(--text, #fff); margin: 0; line-height: 1.25;">
          <span class="user-name-text">Control Diario</span>
        </h1>
        <p style="font-size: .74rem; font-weight: 500; color: #94a3af; margin: 2px 0 0; letter-spacing: 0.2px; line-height: 1.2;">
          <?= date('l, d \d\e F', $tsSel) === date('l, d \d\e F', strtotime($hoyReal)) ? 'Hoy' : date('d/m/Y', $tsSel) ?> &middot; Sesiones del día
        </p>
      </div>
    </div>
    
    <div class="header-actions">
      <div id="xpPwaSyncPill" class="xp-pwa-header-pill online" title="Conectado a la red">
        <span class="xp-status-dot"></span><span class="xp-status-text">Online</span>
      </div>

      <?php 
        $unread_hdr = contarNotificacionesNoLeidas((int)($_SESSION['user_id'] ?? 0), 'entrenador');
      ?>
      <div class="header-action-buttons">
        <div class="notif-wrapper" style="position:relative; flex-shrink: 0;">
          <button type="button" class="db-icon-btn btn-notif-trigger xp-bell-trigger" id="btnNotifToggle" title="Notificaciones" aria-label="Notificaciones" onclick="toggleXpNotifDropdown(this, event)" style="cursor:pointer; position:relative;">
            <i class="ti ti-bell"></i>
            <span class="xp-notif-badge" style="<?= $unread_hdr > 0 ? '' : 'display:none;' ?>"><?= $unread_hdr ?></span>
          </button>
        </div>

        <!-- Botón Logout -->
        <a href="<?= APP_URL ?>/auth/logout" class="db-icon-btn" title="Cerrar sesión" aria-label="Cerrar sesión" style="flex-shrink: 0;">
          <i class="ti ti-logout"></i>
        </a>
      </div>
    </div>
  </div>

  <!-- -- SCROLL TABS -- -->
  <nav class="cd-tabs" role="tablist" aria-label="Secciones de control">
    <!-- 1. PENDIENTES -->
    <button class="cd-tab is-active" id="tabPendientes"
            role="tab" aria-selected="true" aria-controls="panelPendientes"
            onclick="setTab('pendientes')">
      <i class="ti ti-barbell" aria-hidden="true"></i>
      <span class="cd-tab-text">Rutinas</span>
      <?php if($cntPend > 0): ?>
        <span class="cd-badge cd-badge-blue" aria-label="<?= $cntPend ?> pendientes"><?= $cntPend ?></span>
      <?php endif; ?>
    </button>

    <!-- 2. COMPLETADAS -->
    <button class="cd-tab" id="tabCompletadas"
            role="tab" aria-selected="false" aria-controls="panelCompletadas"
            onclick="setTab('completadas')">
      <i class="ti ti-circle-check" aria-hidden="true"></i>
      <span class="cd-tab-text">Completadas</span>
      <?php if($cntVerif > 0): ?>
        <span class="cd-badge cd-badge-green" aria-label="<?= $cntVerif ?> completadas"><?= $cntVerif ?></span>
      <?php endif; ?>
    </button>

    <!-- 3. ALERTAS -->
    <button class="cd-tab" id="tabAlertas"
            role="tab" aria-selected="false" aria-controls="panelAlertas"
            onclick="setTab('alertas')">
      <i class="ti ti-bell-ringing" aria-hidden="true"></i>
      <span class="cd-tab-text">Alertas</span>
      <?php if($cntAlertas > 0): ?>
        <span class="cd-badge cd-badge-red" aria-label="<?= $cntAlertas ?> alertas"><?= $cntAlertas ?></span>
      <?php endif; ?>
    </button>
  </nav>

  <!-- -- PANEL 1: PENDIENTES -- -->
  <div class="cd-panel is-active" id="panelPendientes" role="tabpanel" aria-labelledby="tabPendientes">
    <div class="cd-glass" id="sinterminar">
      <?php if(empty($rutinasPendientes)): ?>
        <div class="cd-empty">
          <svg width="56" height="56" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <rect x="5" y="22" width="8" height="12" rx="3" stroke="white" stroke-width="2"/>
            <rect x="43" y="22" width="8" height="12" rx="3" stroke="white" stroke-width="2"/>
            <rect x="13" y="18" width="6" height="20" rx="2" stroke="white" stroke-width="2"/>
            <rect x="37" y="18" width="6" height="20" rx="2" stroke="white" stroke-width="2"/>
            <line x1="19" y1="28" x2="37" y2="28" stroke="white" stroke-width="2" stroke-linecap="round"/>
          </svg>
          <h3>Ningún pendiente</h3>
          <p>Todos los atletas han iniciado o completado su rutina de hoy.</p>
        </div>
      <?php else: ?>
        
        <?php 
          $enProgreso = array_filter($rutinasPendientes, fn($r) => ($r['estado_sesion'] ?? '') === 'iniciada');
          $noEmpezado = array_filter($rutinasPendientes, fn($r) => ($r['estado_sesion'] ?? '') !== 'iniciada');
        ?>

        <?php if(!empty($enProgreso)): ?>
          <h4 style="margin:24px 0 16px; color:var(--text); font-size:1.1rem; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:8px;">En Progreso</h4>
          <?php foreach($enProgreso as $r):
            $bg = avatarColor($r['atleta_nombre'], $avatarPalette);
            $cid = (int)$r['cliente_id'];
          ?>
          <div class="cd-item-wrapper" id="item-pen-<?= $cid ?>">
            <div class="cd-card glass-surface" role="button" tabindex="0"
                 onclick="toggleRutinaAtleta(this, <?= $cid ?>, 'pendiente')"
                 onkeydown="if(event.key==='Enter'||event.key===' ')toggleRutinaAtleta(this, <?= $cid ?>, 'pendiente')"
                 aria-expanded="false" aria-controls="drawer-pen-<?= $cid ?>"
                 aria-label="Ver rutina de <?= e($r['atleta_nombre']) ?>">
              <div class="cd-avatar ring-blue"
                   style="background: <?= $bg ?>20; color: <?= $bg ?>;"
                   aria-hidden="true">
                <?= mb_strtoupper(mb_substr($r['atleta_nombre'],0,1)) ?>
              </div>
              <div class="cd-card-info">
                <div class="cd-card-name"><?= e($r['atleta_nombre']) ?></div>
                <div class="cd-card-sub">
                  <span class="dot live-dot" role="img" aria-label="En vivo"></span>
                  <span style="color:#38bdf8">Entrenando ahora</span>
                </div>
              </div>
              <div class="cd-action act-arrow" aria-hidden="true">
                <i class="ti ti-chevron-right cd-chevron"></i>
              </div>
            </div>
            <div class="cd-rutina-drawer" id="drawer-pen-<?= $cid ?>" aria-hidden="true"></div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <?php if(!empty($noEmpezado)): ?>
          <h4 style="margin:24px 0 16px; color:var(--text); font-size:1.1rem; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:8px;">No han empezado</h4>
          <?php foreach($noEmpezado as $r):
            $bg = avatarColor($r['atleta_nombre'], $avatarPalette);
            $cid = (int)$r['cliente_id'];
          ?>
          <div class="cd-item-wrapper" id="item-pen-<?= $cid ?>">
            <div class="cd-card glass-surface" role="button" tabindex="0"
                 onclick="toggleRutinaAtleta(this, <?= $cid ?>, 'pendiente')"
                 onkeydown="if(event.key==='Enter'||event.key===' ')toggleRutinaAtleta(this, <?= $cid ?>, 'pendiente')"
                 aria-expanded="false" aria-controls="drawer-pen-<?= $cid ?>"
                 aria-label="Ver rutina de <?= e($r['atleta_nombre']) ?>">
              <div class="cd-avatar"
                   style="background: <?= $bg ?>20; color: <?= $bg ?>;"
                   aria-hidden="true">
                <?= mb_strtoupper(mb_substr($r['atleta_nombre'],0,1)) ?>
              </div>
              <div class="cd-card-info">
                <div class="cd-card-name"><?= e($r['atleta_nombre']) ?></div>
                <div class="cd-card-sub">
                  Sin iniciar &nbsp;&middot;&nbsp; <?= (int)$r['total_ej'] ?> ejercicio<?= $r['total_ej'] != 1 ? 's' : '' ?>
                </div>
              </div>
              <div class="cd-action act-arrow" aria-hidden="true">
                <i class="ti ti-chevron-right cd-chevron"></i>
              </div>
            </div>
            <div class="cd-rutina-drawer" id="drawer-pen-<?= $cid ?>" aria-hidden="true"></div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>

      <?php endif; ?>
    </div>
  </div>

  <!-- -- PANEL 2: COMPLETADAS -- -->
  <div class="cd-panel" id="panelCompletadas" role="tabpanel" aria-labelledby="tabCompletadas">
    <div class="cd-glass" id="panelCompletadasGlass">
      <?php if(empty($atletasVerificar)): ?>
        <div class="cd-empty is-ok">
          <svg width="56" height="56" viewBox="0 0 56 56" fill="none" aria-hidden="true">
            <path d="M28 6L10 13v13c0 11 8 21 18 24 10-3 18-13 18-24V13L28 6Z" stroke="#34d399" stroke-width="2" stroke-linejoin="round"/>
            <path d="M20 28l5 5 11-11" stroke="#34d399" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          <h3>Sin rutinas por verificar</h3>
          <p>No hay atletas pendientes de verificación en esta fecha.</p>
        </div>
      <?php else: ?>
        <h4 style="margin:24px 0 16px; color:var(--text); font-size:1.1rem; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:8px;">Rutinas Completadas</h4>
        <?php foreach($atletasVerificar as $a):
          $bg = avatarColor($a['atleta_nombre'], $avatarPalette);
          $notasBadge = !empty($a['notas']) ? '&nbsp;&middot;&nbsp;<i class="ti ti-message-2" style="color:#fbbf24" title="Tiene notas"></i>' : '';
          $cid = (int)$a['cliente_id'];
          $yaVerificada = ((int)($a['verificada'] ?? 0) === 1);
        ?>
        <div class="cd-item-wrapper" id="item-comp-<?= $cid ?>">
          <div class="cd-card glass-surface" role="button" tabindex="0"
               onclick="toggleRutinaAtleta(this, <?= $cid ?>, 'completada')"
               onkeydown="if(event.key==='Enter'||event.key===' ')toggleRutinaAtleta(this, <?= $cid ?>, 'completada')"
               aria-expanded="false" aria-controls="drawer-comp-<?= $cid ?>"
               aria-label="Ver rutina completada de <?= e($a['atleta_nombre']) ?>" data-card-tipo="verificar">
            <div class="cd-avatar ring-green"
                 style="background: <?= $bg ?>20; color: <?= $bg ?>;"
                 aria-hidden="true">
              <?= mb_strtoupper(mb_substr($a['atleta_nombre'],0,1)) ?>
            </div>
            <div class="cd-card-info">
              <div class="cd-card-name"><?= e($a['atleta_nombre']) ?></div>
              <div class="cd-card-sub">
                <?php if (($a['estado'] ?? '') === 'incompleta'): ?>
                  <span class="dot" style="background:#ef4444;box-shadow:0 0 6px rgba(239,68,68,0.85);"></span>
                  <span style="color:#f87171;font-weight:700;">Incompleta:</span> <?= e($a['rutina_desc'] ?: 'Rutina') ?><?= $notasBadge ?>
                <?php else: ?>
                  <span class="dot done-dot"></span>
                  <?= e($a['rutina_desc'] ?: 'Rutina completada') ?><?= $notasBadge ?>
                <?php endif; ?>
              </div>
            </div>
            <div class="cd-action act-arrow" aria-hidden="true" style="margin-right:-4px;">
              <i class="ti ti-chevron-right cd-chevron"></i>
            </div>
            <?php if ($yaVerificada): ?>
              <div class="cd-action" style="width:auto;padding:0 10px;height:30px;border-radius:999px;background:rgba(52,211,153,0.12);border:1px solid rgba(52,211,153,0.3);color:#34d399;font-size:0.72rem;font-weight:700;gap:4px;" title="Completada (sin requerir verificación)">
                <i class="ti ti-shield-check"></i> Lista
              </div>
            <?php else: ?>
              <button type="button" class="cd-action act-check" onclick="verificarRapido(event, <?= (int)$a['id'] ?>, this)" aria-label="Verificar rápido" title="Marcar como verificada">
                <i class="ti ti-check"></i>
              </button>
            <?php endif; ?>
          </div>
          <div class="cd-rutina-drawer" id="drawer-comp-<?= $cid ?>" aria-hidden="true"></div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- -- PANEL 3: ALERTAS -- -->
  <div class="cd-panel" id="panelAlertas" role="tabpanel" aria-labelledby="tabAlertas">
    <div class="cd-glass">
      <?php if($cntAlertas === 0): ?>
        <div class="cd-empty is-ok">
          <svg width="56" height="56" viewBox="0 0 56 56" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M28 6L10 13v13c0 11 8 21 18 24 10-3 18-13 18-24V13L28 6Z" stroke="#34d399" stroke-width="2" stroke-linejoin="round"/>
          </svg>
          <h3>Sin alertas</h3>
          <p>Todo está en orden. No hay atletas sin asignar ni solicitudes de modificación pendientes.</p>
        </div>
      <?php else: ?>

        <!-- Solicitudes -->
        <?php if(!empty($modificacionesPendientes)): ?>
          <h4 style="margin:20px 0 14px; color:var(--text); font-size:1.1rem; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <i class="ti ti-adjustments-alt" style="color:#fbbf24;"></i> Solicitudes
          </h4>
          <?php foreach($modificacionesPendientes as $mod):
            $cidSol = (int)$mod['cliente_id'];
            $rutSol = (int)$mod['rutina_id'];
          ?>
          <div class="cd-item-wrapper" id="item-sol-<?= $cidSol ?>">
            <div class="cd-card glass-surface" role="button" tabindex="0"
                 onclick="abrirSolicitudRutinaAtleta(this, <?= $cidSol ?>, <?= $rutSol ?>)"
                 onkeydown="if(event.key==='Enter'||event.key===' ')abrirSolicitudRutinaAtleta(this, <?= $cidSol ?>, <?= $rutSol ?>)"
                 aria-expanded="false" aria-controls="drawer-sol-<?= $cidSol ?>"
                 aria-label="Ver solicitud de modificación de <?= e($mod['atleta']) ?>" data-card-tipo="modificar">
              <div class="cd-avatar ring-amber"
                   style="background: rgba(251,191,36,0.1); color:#fbbf24;"
                   aria-hidden="true">
                <i class="ti ti-message-report" style="font-size:1.3rem"></i>
              </div>
              <div class="cd-card-info">
                <div class="cd-card-name"><?= e($mod['atleta']) ?></div>
                <?= renderDiasMiniBarPhp($mapaDiasAtletas[$mod['cliente_id']] ?? []) ?>
                <div class="cd-card-sub" style="color:#f59e0b">
                  Solicitó una modificación en su rutina (<?= $mod['tipo_modificacion'] === 'permanente' ? 'Permanente' : ($mod['tipo_modificacion'] === 'mixta' ? 'Mixta' : 'Solo por hoy') ?>)
                </div>
              </div>
              <div class="cd-action act-eye" aria-label="Ver rutina con cambios">
                <i class="ti ti-eye"></i>
              </div>
            </div>
            <div class="cd-rutina-drawer" id="drawer-sol-<?= $cidSol ?>" aria-hidden="true"></div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <!-- Sin Asignar -->
        <?php if(!empty($atletasSinAsignar)): ?>
          <h4 style="margin:24px 0 16px; color:var(--text); font-size:1.1rem; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:8px;">Atletas sin asignar</h4>
          <?php foreach($atletasSinAsignar as $a):
            $bg = avatarColor($a['atleta_nombre'], $avatarPalette);
          ?>
          <a href="<?= APP_URL ?>/entrenador/crear-rutina?atleta_id=<?= $a['cliente_id'] ?>"
             class="cd-card glass-surface" aria-label="Asignar rutina a <?= e($a['atleta_nombre']) ?>" data-card-tipo="sinasignar">
            <div class="cd-avatar ring-red"
                 style="background: rgba(248,113,113,0.1); color:#f87171;"
                 aria-hidden="true">
              <i class="ti ti-user-exclamation" style="font-size:1.3rem"></i>
            </div>
            <div class="cd-card-info">
              <div class="cd-card-name"><?= e($a['atleta_nombre']) ?></div>
              <?= renderDiasMiniBarPhp($mapaDiasAtletas[$a['cliente_id']] ?? []) ?>
              <div class="cd-card-sub" style="color:#f87171"><?= e($a['subtitulo_alerta'] ?? 'Sin rutina asignada') ?></div>
            </div>
            <div class="cd-action act-plus" aria-label="Asignar rutina">
              <i class="ti ti-plus"></i>
            </div>
          </a>
          <?php endforeach; ?>
        <?php endif; ?>

      <?php endif; ?>
    </div>
  </div>

</div><!-- /.cd-page -->

<script>
let fechaGlobal = '<?= $fechaSel ?>';
let isPollingActive = false;

/* -------------------------------------------------------------
   TAB SWITCHING
------------------------------------------------------------- */
function setTab(name) {
  if (name === 'verificar') name = 'completadas';
  
  // Buttons
  document.querySelectorAll('.cd-tab').forEach(b => {
    const active = b.id === 'tab' + name.charAt(0).toUpperCase() + name.slice(1);
    b.classList.toggle('is-active', active);
    b.setAttribute('aria-selected', active ? 'true' : 'false');
  });
  // Panels
  document.querySelectorAll('.cd-panel').forEach(p => {
    p.classList.toggle('is-active', p.id === 'panel' + name.charAt(0).toUpperCase() + name.slice(1));
  });
  // Persist
  history.replaceState(null, '', '#' + name);
}

/* -------------------------------------------------------------
   QUICK VERIFY (Completadas -> Verificada)
------------------------------------------------------------- */
async function verificarRapido(e, sesionId, btn) {
  e.preventDefault();
  e.stopPropagation();
  if (btn.classList.contains('is-loading')) return;

  const originalHtml = btn.innerHTML;
  btn.innerHTML = '<i class="ti ti-loader"></i>';
  btn.classList.add('is-loading');

  try {
    const res = await fetch('<?= APP_URL ?>/entrenador/asistencias-verificar', {
      method: 'POST',
      headers: { 
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': window.CSRF || ''
      },
      body: JSON.stringify({ sesion_id: sesionId, csrf_token: window.CSRF || '' })
    });
    const data = await res.json().catch(() => null);

    if (data && (data.success || data.ok)) {
      const donePill = document.createElement('div');
      donePill.className = 'cd-action';
      donePill.style.cssText = 'width:auto;padding:0 10px;height:30px;border-radius:999px;background:rgba(52,211,153,0.12);border:1px solid rgba(52,211,153,0.3);color:#34d399;font-size:0.72rem;font-weight:700;gap:4px;';
      donePill.title = 'Completada (sin requerir verificación)';
      donePill.innerHTML = '<i class="ti ti-shield-check"></i> Lista';
      btn.replaceWith(donePill);
    } else {
      const msg = data?.message || data?.msg || 'Error al verificar la sesión';
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'error',
          title: 'Error al verificar',
          text: msg,
          confirmButtonColor: '#9BA8AB'
        });
      } else {
        alert(msg);
      }
      btn.innerHTML = originalHtml;
      btn.classList.remove('is-loading');
    }
  } catch (err) {
    console.error(err);
    const msg = 'Error de conexión o respuesta inesperada del servidor.';
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        icon: 'error',
        title: 'Error de conexión',
        text: msg,
        confirmButtonColor: '#9BA8AB'
      });
    } else {
      alert(msg);
    }
    btn.innerHTML = originalHtml;
    btn.classList.remove('is-loading');
  }
}

/* -------------------------------------------------------------
   INIT + AJAX DATE NAVIGATION + REAL-TIME POLLING
------------------------------------------------------------- */
(function init() {
  // 1. Restaurar pestaña según query (?tab=), URL hash o default 'pendientes'
  const tabQs = (new URLSearchParams(window.location.search).get('tab') || '').trim();
  const h = tabQs || location.hash.replace('#', '');
  if (['pendientes', 'completadas', 'alertas', 'verificar'].includes(h)) {
    setTab(h);
  }

  // 1.b Si viene desde botón "Ver rutina" de una notificación de solicitud, abrir automáticamente la rutina con el diff
  try {
    const qsParams = new URLSearchParams(window.location.search);
    const verSolId = parseInt(qsParams.get('ver_solicitud') || '0', 10);
    const verCliId = parseInt(qsParams.get('cliente_id') || '0', 10);
    if (verCliId > 0) {
      setTimeout(() => {
        const solWrapper = document.getElementById(`item-sol-${verCliId}`);
        const solCard = solWrapper ? solWrapper.querySelector('.cd-card') : null;
        if (solCard) {
          abrirSolicitudRutinaAtleta(solCard, verCliId, verSolId);
        } else {
          const penWrapper = document.getElementById(`item-pen-${verCliId}`);
          const penCard = penWrapper ? penWrapper.querySelector('.cd-card') : null;
          if (penCard) {
            setTab('pendientes');
            toggleRutinaAtleta(penCard, verCliId, 'pendiente', verSolId);
          }
        }
      }, 220);
    }
  } catch (e) {}

  // 2. Centrar día activo en el calendario semanal
  centrarDiaActivo();

  // 3. Teleport del bottom sheet al body para aislarlo de transformaciones CSS de .xp-main
  const overlayEl = document.getElementById('overlayExDrawer');
  const sheetEl   = document.getElementById('sheetExDrawer');
  if (overlayEl && overlayEl.parentElement !== document.body) document.body.appendChild(overlayEl);
  if (sheetEl && sheetEl.parentElement !== document.body) document.body.appendChild(sheetEl);

  // 4. Iniciar sincronización en tiempo real
  iniciarPolling();
})();

function centrarDiaActivo() {
  const strip  = document.getElementById('calStrip');
  const active = document.getElementById('calActive');
  if (strip && active) {
    strip.scrollLeft = active.offsetLeft - (strip.offsetWidth / 2) + (active.offsetWidth / 2);
  }
}

/**
 * Seleccionar una fecha: actualiza el strip visualmente y carga datos via AJAX
 */
function elegirFechaCalendario(fecha) {
  if (!fecha) return;
  fechaGlobal = fecha;

  document.querySelectorAll('.cd-day').forEach(btn => {
    const m = btn.getAttribute('onclick')?.match(/'([^']+)'/);
    if (!m) return;
    const isSel = m[1] === fecha;
    btn.classList.toggle('is-sel', isSel);
    btn.setAttribute('aria-current', isSel ? 'date' : 'false');
    if (isSel) btn.id = 'calActive';
    else if (btn.id === 'calActive') btn.removeAttribute('id');
  });

  const picker = document.getElementById('nativeDatePicker');
  if (picker && picker.value !== fecha) picker.value = fecha;

  const headerP = document.querySelector('.user-text-wrap p');
  if (headerP) {
    const hoy = '<?= $hoyReal ?>';
    const label = fecha === hoy ? 'Hoy' : new Date(fecha + 'T00:00:00').toLocaleDateString('es-VE', { day:'2-digit', month:'2-digit', year:'numeric' });
    headerP.innerHTML = label + ' &middot; Sesiones del día';
  }

  history.replaceState({ fecha }, '', '?date=' + fecha + location.hash);
  cargarDatosPorFecha(fecha, false);
}

function generarSkeletonAsistenciasPanel() {
  return `
    <div class="xp-skeleton-panel" style="display:flex; flex-direction:column; gap:8px; margin-top:8px;">
      <div class="cd-item-wrapper" style="pointer-events:none;">
        <div class="cd-card glass-surface" style="cursor:default;">
          <div class="xp-sk-element xp-sk-avatar" style="width:42px; height:42px; flex-shrink:0;"></div>
          <div class="cd-card-info" style="display:flex; flex-direction:column; gap:7px; flex:1; min-width:0;">
            <div class="xp-sk-element" style="width:145px; height:15px;"></div>
            <div class="xp-sk-element" style="width:85px; height:11px; opacity:0.5;"></div>
          </div>
          <div class="cd-action act-arrow" style="opacity:0.3;">
            <i class="ti ti-chevron-right cd-chevron"></i>
          </div>
        </div>
      </div>
      <div class="cd-item-wrapper" style="pointer-events:none;">
        <div class="cd-card glass-surface" style="cursor:default;">
          <div class="xp-sk-element xp-sk-avatar" style="width:42px; height:42px; flex-shrink:0;"></div>
          <div class="cd-card-info" style="display:flex; flex-direction:column; gap:7px; flex:1; min-width:0;">
            <div class="xp-sk-element" style="width:120px; height:15px;"></div>
            <div class="xp-sk-element" style="width:100px; height:11px; opacity:0.5;"></div>
          </div>
          <div class="cd-action act-arrow" style="opacity:0.3;">
            <i class="ti ti-chevron-right cd-chevron"></i>
          </div>
        </div>
      </div>
      <div class="cd-item-wrapper" style="pointer-events:none;">
        <div class="cd-card glass-surface" style="cursor:default;">
          <div class="xp-sk-element xp-sk-avatar" style="width:42px; height:42px; flex-shrink:0;"></div>
          <div class="cd-card-info" style="display:flex; flex-direction:column; gap:7px; flex:1; min-width:0;">
            <div class="xp-sk-element" style="width:160px; height:15px;"></div>
            <div class="xp-sk-element" style="width:75px; height:11px; opacity:0.5;"></div>
          </div>
          <div class="cd-action act-arrow" style="opacity:0.3;">
            <i class="ti ti-chevron-right cd-chevron"></i>
          </div>
        </div>
      </div>
    </div>
  `;
}

function generarSkeletonRutinaDrawer() {
  return `
    <div class="cdd-skeleton-wrap" style="padding:14px; display:flex; flex-direction:column; gap:8px;">
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:4px;">
        <div class="xp-sk-element" style="width:110px; height:13px; opacity:0.6;"></div>
        <div class="xp-sk-element" style="width:65px; height:13px; opacity:0.4;"></div>
      </div>
      <div class="cdd-ej-item" style="pointer-events:none; display:flex; align-items:center; gap:12px; padding:10px 14px; background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.06); border-radius:12px;">
        <div class="xp-sk-element" style="width:34px; height:34px; border-radius:10px; flex-shrink:0;"></div>
        <div style="flex:1; display:flex; flex-direction:column; gap:6px;">
          <div class="xp-sk-element" style="width:50%; height:14px;"></div>
          <div class="xp-sk-element" style="width:30%; height:11px; opacity:0.5;"></div>
        </div>
        <div class="xp-sk-element" style="width:14px; height:14px; border-radius:4px; opacity:0.3;"></div>
      </div>
      <div class="cdd-ej-item" style="pointer-events:none; display:flex; align-items:center; gap:12px; padding:10px 14px; background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.06); border-radius:12px;">
        <div class="xp-sk-element" style="width:34px; height:34px; border-radius:10px; flex-shrink:0;"></div>
        <div style="flex:1; display:flex; flex-direction:column; gap:6px;">
          <div class="xp-sk-element" style="width:40%; height:14px;"></div>
          <div class="xp-sk-element" style="width:25%; height:11px; opacity:0.5;"></div>
        </div>
        <div class="xp-sk-element" style="width:14px; height:14px; border-radius:4px; opacity:0.3;"></div>
      </div>
    </div>
  `;
}

/* Cache en memoria de paneles por fecha y rutinas por atleta */
const asistenciasFechaCache = new Map();
let skPanelDelayTimer = null;
let activeDrawerFetches = 0;

function getRutinaCacheKey(clienteId, fecha = fechaGlobal, solicitudId = 0) {
  return `${parseInt(clienteId || 0, 10)}_${fecha || fechaGlobal}_${parseInt(solicitudId || 0, 10)}`;
}

function capturarDrawersAbiertos(glass) {
  const abiertos = new Map();
  if (!glass) return abiertos;
  glass.querySelectorAll('.cd-item-wrapper.is-open').forEach(el => {
    if (!el.id) return;
    const drawer = el.querySelector('.cd-rutina-drawer');
    abiertos.set(el.id, {
      id: el.id,
      drawerEl: drawer || null,
      solicitudId: parseInt(el.dataset.solicitudId || '0', 10)
    });
  });
  return abiertos;
}

function restaurarDrawersAbiertos(abiertos, modoTab) {
  if (!abiertos || abiertos.size === 0) return;
  abiertos.forEach((saved, id) => {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('is-open');
    if (saved.solicitudId > 0) {
      el.dataset.solicitudId = String(saved.solicitudId);
    }
    const card = el.querySelector('.cd-card');
    const newDrawer = el.querySelector('.cd-rutina-drawer');
    if (card) card.setAttribute('aria-expanded', 'true');

    // Conservar el nodo DOM real del drawer si ya tenía ejercicios o un fetch en curso
    if (saved.drawerEl && newDrawer && saved.drawerEl.childElementCount > 0) {
      saved.drawerEl.setAttribute('aria-hidden', 'false');
      newDrawer.replaceWith(saved.drawerEl);
      return;
    }

    if (newDrawer) {
      newDrawer.setAttribute('aria-hidden', 'false');
      const m = id.match(/item-(?:pen|comp|sol)-(\d+)/);
      if (m) {
        const cid = parseInt(m[1], 10);
        const keyExact = getRutinaCacheKey(cid, fechaGlobal, saved.solicitudId || 0);
        const keyBase  = getRutinaCacheKey(cid, fechaGlobal, 0);
        const cached = rutinaAtletaCache.get(keyExact) || rutinaAtletaCache.get(keyBase);
        if (cached) {
          renderRutinaDrawer(newDrawer, cached, modoTab);
        }
      }
    }
  });
}

function aplicarDatosPanelesAsistencias(data, appUrl) {
  renderPanelPendientes(data.pendientes || [], appUrl);
  renderPanelCompletadas(data.verificar || [], appUrl);
  renderPanelAlertas(data.sinAsignar || [], data.modificaciones || [], appUrl);
  actualizarBadges(
    (data.pendientes || []).length,
    (data.verificar || []).length,
    (data.sinAsignar || []).length + (data.modificaciones || []).length
  );
}

/**
 * Carga los datos por AJAX y actualiza los 3 paneles y contadores.
 * Si hay caché o responde rápido (<260ms), carga al instante sin mostrar el esqueleto.
 */
async function cargarDatosPorFecha(fecha, silent = false) {
  const appUrl = '<?= APP_URL ?>';
  fechaGlobal = fecha;

  const paneles = ['panelPendientes', 'panelCompletadas', 'panelAlertas'];
  if (skPanelDelayTimer) {
    clearTimeout(skPanelDelayTimer);
    skPanelDelayTimer = null;
  }

  const hasCachedDate = asistenciasFechaCache.has(fecha);
  if (!silent && hasCachedDate) {
    prevPendientesJson = '';
    prevCompletadasJson = '';
    prevAlertasJson = '';
    aplicarDatosPanelesAsistencias(asistenciasFechaCache.get(fecha), appUrl);
  } else if (!silent) {
    skPanelDelayTimer = setTimeout(() => {
      skPanelDelayTimer = null;
      if (fechaGlobal !== fecha) return;
      prevPendientesJson = '';
      prevCompletadasJson = '';
      prevAlertasJson = '';
      paneles.forEach(id => {
        const glass = document.querySelector(`#${id} .cd-glass`);
        if (glass) glass.innerHTML = generarSkeletonAsistenciasPanel();
      });
    }, 260);
  }

  try {
    const res = await fetch(`${appUrl}/entrenador/asistencias-data?date=${fecha}`, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    if (skPanelDelayTimer) {
      clearTimeout(skPanelDelayTimer);
      skPanelDelayTimer = null;
    }
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const data = await res.json();
    if (!data.success) throw new Error(data.message || 'Error del servidor');

    asistenciasFechaCache.set(fecha, data);
    if (fechaGlobal === fecha) {
      aplicarDatosPanelesAsistencias(data, appUrl);
      prefetchRutinasDelDia(data, fecha);
    }

  } catch (err) {
    if (skPanelDelayTimer) {
      clearTimeout(skPanelDelayTimer);
      skPanelDelayTimer = null;
    }
    if (!silent && !hasCachedDate) {
      console.error('[cargarDatosPorFecha]', err);
      paneles.forEach(id => {
        const glass = document.querySelector(`#${id} .cd-glass`);
        if (glass) glass.innerHTML = `
          <div class="cd-empty">
            <svg width="40" height="40" viewBox="0 0 40 40" fill="none" aria-hidden="true">
              <circle cx="20" cy="20" r="16" stroke="#f87171" stroke-width="2"/>
              <line x1="14" y1="14" x2="26" y2="26" stroke="#f87171" stroke-width="2" stroke-linecap="round"/>
              <line x1="26" y1="14" x2="14" y2="26" stroke="#f87171" stroke-width="2" stroke-linecap="round"/>
            </svg>
            <h3 style="color:#f87171">Error al cargar</h3>
            <p>Verifica tu conexión e inténtalo de nuevo.</p>
          </div>`;
      });
    }
  }
}

/* Polling silencioso en tiempo real (seguro contra colisiones de UI y edición activa) */
function iniciarPolling() {
  if (isPollingActive) return;
  isPollingActive = true;
  setInterval(() => {
    // Evitar sondeo si estamos sin red, si la pestaña no es visible, si hay un drawer cargando o si el usuario está escribiendo/en modal
    if (!navigator.onLine) return;
    if (document.hidden || document.visibilityState !== 'visible') return;
    if (activeDrawerFetches > 0) return;
    if (document.querySelector('.swal2-container, .drill-modal.open, .cdd-bs-sheet.is-open, .cdd-modal-backdrop.is-open, .asist-inline-editor, .xp-rw-overlay.is-open, input:focus, textarea:focus')) return;
    cargarDatosPorFecha(fechaGlobal, true);
  }, 12000);
}

/* Paleta de colores para avatares */
const PALETTE = ['#6366f1','#9BA8AB','#ec4899','#f43f5e','#f97316','#eab308','#22c55e','#14b8a6','#0ea5e9','#3b82f6'];
function renderDiasMiniBar(diasEstado) {
  if (!diasEstado || !Array.isArray(diasEstado) || diasEstado.length === 0) return '';
  const badges = diasEstado.map(d => {
    const extra = d.rutina_nombre ? ` (${esc(d.rutina_nombre)})` : '';
    return `<span class="cd-dia-pill cd-dia-${esc(d.color)}" title="${esc(d.nombre)}: ${esc(d.estado)}${extra}">${esc(d.letra)}</span>`;
  }).join('');
  return `<div class="cd-dias-mini-bar" role="group" aria-label="Días de la semana">${badges}</div>`;
}

function avatarBg(name) {
  return PALETTE[(name || 'A').toUpperCase().charCodeAt(0) % PALETTE.length];
}

const SVG_EMPTY_OK = `
  <svg width="56" height="56" viewBox="0 0 56 56" fill="none" aria-hidden="true">
    <path d="M28 6L10 13v13c0 11 8 21 18 24 10-3 18-13 18-24V13L28 6Z" stroke="#34d399" stroke-width="2" stroke-linejoin="round"/>
    <path d="M20 28l5 5 11-11" stroke="#34d399" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
  </svg>`;

/* Cache en memoria de rutinas por atleta y fecha */
const rutinaAtletaCache = new Map();
let prevPendientesJson = '';
let prevCompletadasJson = '';
let prevAlertasJson = '';

/* Pre-carga silenciosa en lotes paralelos de las rutinas de los atletas del día (apertura en 0ms y 100% offline) */
function prefetchRutinasDelDia(data, fecha) {
  if (!data || !navigator.onLine) return;
  const lista = [
    ...(data.pendientes || []),
    ...(data.verificar || []),
    ...(data.completadas || []),
    ...(data.modificaciones || [])
  ]
    .map(item => parseInt(item.cliente_id || item.id || 0, 10))
    .filter((cid, idx, arr) => cid > 0 && arr.indexOf(cid) === idx);
  if (!lista.length) return;

  setTimeout(async () => {
    const batchSize = 4;
    for (let i = 0; i < lista.length; i += batchSize) {
      if (fechaGlobal !== fecha || !navigator.onLine) break;
      const chunk = lista.slice(i, i + batchSize);
      await Promise.all(chunk.map(async (cid) => {
        const cacheKey = getRutinaCacheKey(cid, fecha, 0);
        if (rutinaAtletaCache.has(cacheKey)) return;
        try {
          const url = `<?= APP_URL ?>/entrenador/api-dia-detalle?cliente_id=${cid}&fecha=${encodeURIComponent(fecha)}&_t=${Date.now()}`;
          const r = await fetch(url, { cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
          if (r.ok) {
            const d = await r.json();
            if (d && d.ok) {
              d.cliente_id = cid;
              rutinaAtletaCache.set(cacheKey, d);
            }
          }
        } catch (_) {}
      }));
    }
  }, 120);
}

// Precalentar las rutinas de los atletas de hoy al iniciar la vista
document.addEventListener('DOMContentLoaded', () => {
  const initialIds = Array.from(document.querySelectorAll('#panelPendientes .cd-item-wrapper, #panelCompletadas .cd-item-wrapper, #panelAlertas .cd-item-wrapper'))
    .map(el => (el.id || '').replace(/^item-(pen|comp|ver|mod|al|sol)-/, ''))
    .filter(Boolean);
  if (initialIds.length > 0 && navigator.onLine) {
    prefetchRutinasDelDia({ pendientes: initialIds.map(id => ({ cliente_id: id })) }, fechaGlobal);
  }
});

/* Toggle accordion rutina atleta */
async function toggleRutinaAtleta(cardEl, clienteId, modoTab, solicitudId = 0) {
  const wrapper = cardEl.closest('.cd-item-wrapper');
  if (!wrapper) return;
  const drawer = wrapper.querySelector('.cd-rutina-drawer');
  if (!drawer) return;

  const isOpen = wrapper.classList.contains('is-open');

  if (isOpen && !solicitudId) {
    wrapper.classList.remove('is-open');
    cardEl.setAttribute('aria-expanded', 'false');
    drawer.setAttribute('aria-hidden', 'true');
    return;
  }

  wrapper.classList.add('is-open');
  wrapper.dataset.solicitudId = String(solicitudId || 0);
  cardEl.setAttribute('aria-expanded', 'true');
  drawer.setAttribute('aria-hidden', 'false');

  const fechaFetch = fechaGlobal;
  const cacheKey = getRutinaCacheKey(clienteId, fechaFetch, solicitudId || 0);
  const baseCacheKey = getRutinaCacheKey(clienteId, fechaFetch, 0);
  if (!solicitudId && rutinaAtletaCache.has(cacheKey)) {
    renderRutinaDrawer(drawer, rutinaAtletaCache.get(cacheKey), modoTab);
    return;
  }

  // Si solicita ver con solicitudId pero ya tenemos la rutina base en caché, pintarla al instante mientras llega el diff
  let hasInstantRender = false;
  if (solicitudId && rutinaAtletaCache.has(baseCacheKey)) {
    renderRutinaDrawer(drawer, rutinaAtletaCache.get(baseCacheKey), modoTab);
    hasInstantRender = true;
  }

  const reqSeq = parseInt(wrapper.dataset.fetchSeq || '0', 10) + 1;
  wrapper.dataset.fetchSeq = String(reqSeq);

  // Solo mostrar el esqueleto si realmente tarda más de 260ms en responder
  let skDrawerTimer = null;
  if (!hasInstantRender) {
    skDrawerTimer = setTimeout(() => {
      skDrawerTimer = null;
      const liveWrap = (wrapper.id && document.getElementById(wrapper.id)) || wrapper;
      const liveDraw = liveWrap.querySelector('.cd-rutina-drawer');
      if (liveDraw && liveWrap.classList.contains('is-open') && liveWrap.dataset.fetchSeq === String(reqSeq) && !liveDraw.querySelector('.cdd-grupos-container, .cdd-empty')) {
        liveDraw.innerHTML = generarSkeletonRutinaDrawer();
      }
    }, 260);
  }

  activeDrawerFetches++;
  try {
    let url = `<?= APP_URL ?>/entrenador/api-dia-detalle?cliente_id=${clienteId}&fecha=${encodeURIComponent(fechaFetch)}&_t=${Date.now()}`;
    if (solicitudId > 0) url += `&solicitud_id=${solicitudId}`;
    const res = await fetch(url, {
      cache: 'no-store',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    if (skDrawerTimer) {
      clearTimeout(skDrawerTimer);
      skDrawerTimer = null;
    }
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    data.cliente_id = clienteId;
    rutinaAtletaCache.set(cacheKey, data);

    const liveWrap = (wrapper.id && document.getElementById(wrapper.id)) || wrapper;
    const liveDraw = liveWrap.querySelector('.cd-rutina-drawer') || drawer;
    if (liveWrap.dataset.fetchSeq === String(reqSeq) && fechaGlobal === fechaFetch) {
      renderRutinaDrawer(liveDraw, data, modoTab);
    }
  } catch (err) {
    if (skDrawerTimer) {
      clearTimeout(skDrawerTimer);
      skDrawerTimer = null;
    }
    console.error('[toggleRutinaAtleta]', err);
    const liveWrap = (wrapper.id && document.getElementById(wrapper.id)) || wrapper;
    const liveDraw = liveWrap.querySelector('.cd-rutina-drawer') || drawer;
    if (!hasInstantRender && liveWrap.dataset.fetchSeq === String(reqSeq)) {
      liveDraw.innerHTML = `
        <div class="cdd-error" role="button" tabindex="0" onclick="event.stopPropagation(); const w=this.closest('.cd-item-wrapper'); if(w){w.classList.remove('is-open'); toggleRutinaAtleta(w.querySelector('.cd-card'), ${parseInt(clienteId,10)}, '${esc(modoTab)}', ${parseInt(solicitudId||0,10)});}">
          <i class="ti ti-alert-triangle"></i>
          <span>No se pudo cargar la rutina. Toca para reintentar.</span>
        </div>`;
    }
    rutinaAtletaCache.delete(cacheKey);
  } finally {
    activeDrawerFetches = Math.max(0, activeDrawerFetches - 1);
  }
}

function abrirSolicitudRutinaAtleta(cardEl, clienteId, solicitudId) {
  // Si el atleta está en la lista de rutinas de hoy (Pendientes), llevar directamente a su rutina y desplegarla con el mensaje del cambio
  const penWrapper = document.getElementById(`item-pen-${clienteId}`);
  if (penWrapper) {
    const penCard = penWrapper.querySelector('.cd-card');
    if (penCard) {
      if (typeof setTab === 'function') setTab('pendientes');
      penWrapper.classList.remove('is-open');
      toggleRutinaAtleta(penCard, clienteId, 'pendiente', solicitudId);
      setTimeout(() => {
        penWrapper.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }, 120);
      return;
    }
  }
  // Si la rutina pertenece a otro día, desplegar la rutina directamente bajo la tarjeta de Solicitudes
  toggleRutinaAtleta(cardEl, clienteId, 'solicitud', solicitudId);
}

async function resolverSolicitudRutinaInline(solicitudId, clienteId, accion, btnEl) {
  if (btnEl) btnEl.disabled = true;
  const endpoint = accion === 'aprobar' ? 'aprobar-modificacion' : 'rechazar-modificacion';
  try {
    const fd = new FormData();
    fd.append('csrf_token', '<?= $csrf ?>');
    fd.append('rutina_id', solicitudId);
    const res = await fetch(`<?= APP_URL ?>/entrenador/${endpoint}`, {
      method: 'POST',
      body: fd
    });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    if (data.ok) {
      rutinaAtletaCache.clear();
      if (typeof window.xpInvalidateSwApiCache === 'function') window.xpInvalidateSwApiCache();
      if (typeof Xp !== 'undefined' && typeof Xp.toast === 'function') {
        Xp.toast('success', accion === 'aprobar' ? 'Cambio aprobado' : 'Solicitud rechazada');
      }
      if (typeof cargarDatosPorFecha === 'function') {
        cargarDatosPorFecha(fechaGlobal, true);
      }
    } else {
      if (btnEl) btnEl.disabled = false;
      if (typeof Swal !== 'undefined') {
        Swal.fire({ icon: 'error', title: 'Error', text: data.msg || 'No se pudo procesar.', background: '#111827', color: '#fff' });
      }
    }
  } catch (e) {
    if (btnEl) btnEl.disabled = false;
  }
}

/* Helper de iconos para grupos musculares (Bento UI / Atleta) */
function getGrupoIcono(grupo) {
  const g = String(grupo || '').toLowerCase();
  if (g.includes('hombro') || g.includes('deltoid')) return 'ti-flame';
  if (g.includes('pecho') || g.includes('pectoral')) return 'ti-shield';
  if (g.includes('espalda') || g.includes('dorsal') || g.includes('remo')) return 'ti-arrow-autofit-up';
  if (g.includes('cuadric') || g.includes('sentadilla') || g.includes('pierna')) return 'ti-run';
  if (g.includes('femoral') || g.includes('gluteo') || g.includes('isquio')) return 'ti-user';
  if (g.includes('bicep')) return 'ti-arm';
  if (g.includes('tricep')) return 'ti-wave-sine';
  if (g.includes('abdom') || g.includes('core')) return 'ti-layout-bottombar';
  if (g.includes('gemelo') || g.includes('pantorrilla')) return 'ti-anchor';
  if (g.includes('antebrazo')) return 'ti-hand-finger';
  return 'ti-barbell';
}

/* Helper de badges de implemento (estilo módulo del atleta) */
function getImplementoBadge(equip) {
  const eq = String(equip || '').toLowerCase();
  if (eq.includes('mancuerna')) {
    return `<span class="wd-impl-tag wd-impl-mancuerna"><i class="ti ti-barbell"></i> Mancuernas</span>`;
  }
  if (eq.includes('polea')) {
    return `<span class="wd-impl-tag wd-impl-polea"><i class="ti ti-layout-sidebar"></i> Polea</span>`;
  }
  if (eq.includes('sin_peso') || eq.includes('peso corporal') || eq.includes('calistenia')) {
    return `<span class="wd-impl-tag wd-impl-sin_peso"><i class="ti ti-user"></i> Peso Corporal</span>`;
  }
  if (eq.includes('maquina')) {
    return `<span class="wd-impl-tag wd-impl-maquina"><i class="ti ti-settings"></i> Máquina</span>`;
  }
  if (eq.includes('barra')) {
    return `<span class="wd-impl-tag wd-impl-barra"><i class="ti ti-barbell"></i> Barra</span>`;
  }
  if (equip && equip.trim() !== '') {
    return `<span class="wd-impl-tag wd-impl-barra"><i class="ti ti-barbell"></i> ${esc(equip)}</span>`;
  }
  return '';
}

/* Renderiza el contenido del cajón de rutina (Bento UI categorizado) */
function toggleEjercicioCard(cardEl) {
  if (!cardEl) return;
  cardEl.classList.toggle('is-collapsed');
}

/* Helper para actualizar caché en memoria + Cache Storage offline tras marcar/editar serie */
function actualizarSerieCacheLocalEntrenador(clienteId, ejercicioId, numSerie, peso, reps, completado) {
  const cacheKey = getRutinaCacheKey(clienteId, fechaGlobal, 0);
  if (!rutinaAtletaCache.has(cacheKey)) return;
  const cacheData = rutinaAtletaCache.get(cacheKey);
  if (cacheData && Array.isArray(cacheData.ejercicios)) {
    const targetEj = cacheData.ejercicios.find(e => parseInt(e.id || 0, 10) === parseInt(ejercicioId, 10));
    if (targetEj && Array.isArray(targetEj.series_detalle)) {
      const targetSerie = targetEj.series_detalle.find(s => parseInt(s.numero || 1, 10) === parseInt(numSerie, 10));
      if (targetSerie) {
        targetSerie.peso = peso;
        targetSerie.reps = reps;
        if (typeof completado === 'boolean') targetSerie.completado = completado;
      }
    }
    if ('caches' in window) {
      const cName = window.XP_USER_CACHE || ('atlas-fit-user-' + (window.XP_SW_VER || '5.0'));
      const base = (window.APP || window.location.origin).replace(/\/+$/, '');
      const apiUrl = `${base}/entrenador/api-dia-detalle?cliente_id=${clienteId}&fecha=${encodeURIComponent(fechaGlobal)}`;
      caches.open(cName).then(c => c.put(apiUrl, new Response(JSON.stringify(cacheData), {
        headers: { 'Content-Type': 'application/json; charset=utf-8' }
      }))).catch(() => {});
    }
  }
}

/* Guardar o actualizar serie realizada por el atleta desde la vista del entrenador */
async function guardarSerieEntrenador(clienteId, ejercicioId, numSerie, tipoImp, unidadCarga, tipoSerie, rowEl) {
  if (!rowEl) return;
  const pesoInput = rowEl.querySelector('.cdd-live-peso');
  const repsInput = rowEl.querySelector('.cdd-live-reps');
  const rirInput  = rowEl.querySelector('.cdd-live-rir');
  const checkBtn  = rowEl.querySelector('.cdd-btn-serie-check');

  const peso = (tipoImp === 'sin_peso') ? 0 : (pesoInput && pesoInput.value !== '' ? parseFloat(pesoInput.value) : null);
  const reps = (repsInput && repsInput.value !== '') ? parseInt(repsInput.value, 10) : 10;
  const rir  = (rirInput && rirInput.value !== '') ? parseInt(rirInput.value, 10) : '';
  const isCompletado = checkBtn ? checkBtn.classList.contains('is-checked') : false;

  // Si la serie aún no está marcada como completada, conservar el borrador en caché local sin eliminarla del servidor
  if (!isCompletado) {
    actualizarSerieCacheLocalEntrenador(clienteId, ejercicioId, numSerie, peso, reps);
    return;
  }

  const payload = {
    accion: 'guardar',
    cliente_id: clienteId,
    ejercicio_id: ejercicioId,
    numero_serie: numSerie,
    peso: peso,
    reps: reps,
    rir: rir,
    tipo_implemento: tipoImp,
    unidad_carga: unidadCarga,
    tipo_serie: tipoSerie,
    completado: 1,
    fecha: fechaGlobal
  };
  const endpointUrl = '<?= APP_URL ?>/entrenador/api-guardar-serie-atleta';

  const encolarOffline = () => {
    actualizarSerieCacheLocalEntrenador(clienteId, ejercicioId, numSerie, peso, reps, true);
    if (window.XpSync && typeof window.XpSync.enqueue === 'function') {
      window.XpSync.enqueue({ url: endpointUrl, format: 'json', data: payload, label: `Serie ${numSerie} (Atleta #${clienteId})` });
    }
  };

  if (!navigator.onLine) {
    encolarOffline();
    return;
  }

  try {
    const res = await fetch(endpointUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': window.CSRF || ''
      },
      body: JSON.stringify(payload)
    });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    if (!data.ok) {
      if (data.offline) { encolarOffline(); return; }
      throw new Error(data.msg || 'No se pudo guardar la serie.');
    }
    actualizarSerieCacheLocalEntrenador(clienteId, ejercicioId, numSerie, peso, reps, true);
  } catch (err) {
    if (!navigator.onLine || err instanceof TypeError || /failed to fetch|network/i.test(String(err && err.message || ''))) {
      encolarOffline();
      return;
    }
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: err.message,
        background: '#141724',
        color: '#fff',
        timer: 3000
      });
    }
  }
}

async function toggleSerieCheckEntrenador(clienteId, ejercicioId, numSerie, tipoImp, unidadCarga, tipoSerie, btn) {
  const rowEl = btn.closest('.cdd-st-row');
  if (!rowEl) return;
  const wasChecked = btn.classList.contains('is-checked');
  const newChecked = !wasChecked;

  // Optimistic UI toggle
  btn.classList.toggle('is-checked', newChecked);
  rowEl.classList.toggle('is-serie-completed', newChecked);

  const pesoInput = rowEl.querySelector('.cdd-live-peso');
  const repsInput = rowEl.querySelector('.cdd-live-reps');
  const rirInput  = rowEl.querySelector('.cdd-live-rir');

  const peso = (tipoImp === 'sin_peso') ? 0 : (pesoInput && pesoInput.value !== '' ? parseFloat(pesoInput.value) : null);
  const reps = (repsInput && repsInput.value !== '') ? parseInt(repsInput.value, 10) : 10;
  const rir  = (rirInput && rirInput.value !== '') ? parseInt(rirInput.value, 10) : '';

  const payload = {
    accion: newChecked ? 'guardar' : 'desmarcar',
    cliente_id: clienteId,
    ejercicio_id: ejercicioId,
    numero_serie: numSerie,
    peso: peso,
    reps: reps,
    rir: rir,
    tipo_implemento: tipoImp,
    unidad_carga: unidadCarga,
    tipo_serie: tipoSerie,
    completado: newChecked ? 1 : 0,
    fecha: fechaGlobal
  };
  const endpointUrl = '<?= APP_URL ?>/entrenador/api-guardar-serie-atleta';

  const encolarOffline = () => {
    actualizarSerieCacheLocalEntrenador(clienteId, ejercicioId, numSerie, peso, reps, newChecked);
    if (window.XpSync && typeof window.XpSync.enqueue === 'function') {
      window.XpSync.enqueue({ url: endpointUrl, format: 'json', data: payload, label: `Serie ${numSerie} (${newChecked ? 'hecha' : 'desmarcada'})` });
    }
  };

  if (!navigator.onLine) {
    encolarOffline();
    return;
  }

  try {
    const res = await fetch(endpointUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': window.CSRF || ''
      },
      body: JSON.stringify(payload)
    });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    if (!data.ok) {
      if (data.offline) { encolarOffline(); return; }
      throw new Error(data.msg || 'Error al guardar estado de la serie');
    }

    actualizarSerieCacheLocalEntrenador(clienteId, ejercicioId, numSerie, peso, reps, newChecked);

    if (data.rutina_completada) {
      rutinaAtletaCache.delete(`${clienteId}_${fechaGlobal}_0`);
      rutinaAtletaCache.delete(`${clienteId}_${fechaGlobal}`);
      cargarDatosPorFecha(fechaGlobal, true);
    }
  } catch (err) {
    if (!navigator.onLine || err instanceof TypeError || /failed to fetch|network/i.test(String(err && err.message || ''))) {
      encolarOffline();
      return;
    }
    // Revert optimistic solo en error real del servidor
    btn.classList.toggle('is-checked', wasChecked);
    rowEl.classList.toggle('is-serie-completed', wasChecked);
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: err.message,
        background: '#141724',
        color: '#fff'
      });
    }
  }
}

/* ═══════════════════════════════════════════════════════════════
   MODAL BENTO UI DETALLE DE EJERCICIO (CARRUSEL + INDICACIONES + CONFIG)
   ═══════════════════════════════════════════════════════════════ */
let currentCarouselIndex = 0;
let carouselSlides = [];

function abrirModalEjercicioAsistencias(ej) {
  if (!ej) return;
  const modal = document.getElementById('modalEjercicioAsistencias');
  const backdrop = document.getElementById('modalBackdropEjercicioAsistencias');
  if (!modal || !backdrop) return;

  // Título y Badge
  const titEl = document.getElementById('modalEjTitulo');
  const badgeEl = document.getElementById('modalEjBadge');
  if (titEl) titEl.textContent = ej.nombre || 'Detalle del Ejercicio';
  if (badgeEl) badgeEl.textContent = (ej.grupo_muscular || 'Ejercicio').toUpperCase();

  // Construir Diapositivas de Medios (Portada, Demostración, Video)
  const track = document.getElementById('modalCarouselTrack');
  const dotsContainer = document.getElementById('modalCarouselDots');
  const prevBtn = document.getElementById('btnCarouselPrev');
  const nextBtn = document.getElementById('btnCarouselNext');

  carouselSlides = [];
  if (track) track.innerHTML = '';
  if (dotsContainer) dotsContainer.innerHTML = '';

  const appBase = '<?= APP_URL ?>';

  // 1. Portada
  if (ej.imagen_path) {
    const src = ej.imagen_path.startsWith('http') ? ej.imagen_path : `${appBase}/${ej.imagen_path}`;
    carouselSlides.push({
      tipo: 'imagen',
      etiqueta: 'Portada',
      src: src
    });
  }

  // 2. Demostración (imagen/GIF/WebP o video corto MP4/WebM/MOV)
  if (ej.imagen_demo_path) {
    const src = ej.imagen_demo_path.startsWith('http') ? ej.imagen_demo_path : `${appBase}/${ej.imagen_demo_path}`;
    const isDemoVid = /\.(mp4|webm|mov)(\?.*)?$/i.test(src);
    carouselSlides.push({
      tipo: isDemoVid ? 'video' : 'imagen',
      etiqueta: 'Demostración',
      src: src
    });
  }

  // 3. Video
  if (ej.video_url) {
    carouselSlides.push({
      tipo: 'video',
      etiqueta: 'Video Demostrativo',
      src: ej.video_url
    });
  }

  // Si no hay ningún medio, mostrar portada genérica
  if (carouselSlides.length === 0) {
    carouselSlides.push({
      tipo: 'placeholder',
      etiqueta: 'Sin medios',
      src: null
    });
  }

  carouselSlides.forEach((slide, idx) => {
    const slideDiv = document.createElement('div');
    slideDiv.className = 'cdd-carousel-slide';
    
    let mediaHtml = '';
    if (slide.tipo === 'imagen') {
      mediaHtml = `<img src="${esc(slide.src)}" alt="${esc(ej.nombre)} - ${esc(slide.etiqueta)}" loading="lazy">`;
    } else if (slide.tipo === 'video') {
      const vUrl = String(slide.src || '');
      if (vUrl.includes('youtube.com') || vUrl.includes('youtu.be')) {
        let ytId = '';
        const m1 = vUrl.match(/[?&]v=([^&#]+)/);
        const m2 = vUrl.match(/youtu\.be\/([^?&#]+)/);
        const m3 = vUrl.match(/youtube\.com\/(?:shorts|embed)\/([^?&#]+)/);
        if (m1) ytId = m1[1];
        else if (m2) ytId = m2[1];
        else if (m3) ytId = m3[1];
        mediaHtml = ytId
          ? `<iframe src="https://www.youtube.com/embed/${encodeURIComponent(ytId)}?rel=0" allowfullscreen allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture"></iframe>`
          : `<div class="cdd-modal-empty"><i class="ti ti-video-off"></i><span>Enlace de YouTube no válido.</span></div>`;
      } else {
        const fullV = /^https?:\/\//i.test(vUrl) ? vUrl : `${appBase}/${vUrl}`;
        mediaHtml = `<video controls autoplay loop muted playsinline preload="metadata"><source src="${esc(fullV)}"></video>`;
      }
    } else {
      mediaHtml = `
        <div class="cdd-modal-empty">
          <i class="ti ti-photo-off"></i>
          <span>No hay imágenes ni videos registrados para este ejercicio.</span>
        </div>`;
    }

    slideDiv.innerHTML = `
      <span class="cdd-slide-label">${slide.etiqueta}</span>
      ${mediaHtml}
    `;
    track.appendChild(slideDiv);

    // Dot
    const dot = document.createElement('div');
    dot.className = `cdd-carousel-dot ${idx === 0 ? 'active' : ''}`;
    dot.onclick = () => irASlide(idx);
    dotsContainer.appendChild(dot);
  });

  currentCarouselIndex = 0;
  actualizarTrackCarrusel();

  if (prevBtn && nextBtn) {
    const showArrows = carouselSlides.length > 1;
    prevBtn.style.display = showArrows ? 'grid' : 'none';
    nextBtn.style.display = showArrows ? 'grid' : 'none';
  }

  // ── Renderizar Pestaña 1: Indicaciones ──
  const contInd = document.getElementById('modalContentIndicaciones');
  let indHtml = '';
  let indicacionesArr = [];
  try {
    if (typeof ej.indicaciones === 'string' && ej.indicaciones.trim().startsWith('[')) {
      indicacionesArr = JSON.parse(ej.indicaciones);
    } else if (Array.isArray(ej.indicaciones)) {
      indicacionesArr = ej.indicaciones;
    } else if (ej.indicaciones) {
      indicacionesArr = [{ titulo: 'Indicación biomecánica', descripcion: String(ej.indicaciones) }];
    }
  } catch (e) {
    if (ej.indicaciones) indicacionesArr = [{ titulo: 'Indicación', descripcion: String(ej.indicaciones) }];
  }

  if (indicacionesArr.length === 0) {
    indHtml = `
      <div class="cdd-modal-empty">
        <i class="ti ti-notes-off"></i>
        <span>No se han definido indicaciones biomecánicas para este ejercicio.</span>
      </div>`;
  } else {
    indicacionesArr.forEach((p, i) => {
      indHtml += `
        <div class="cdd-step-card">
          <div class="cdd-step-num">${i + 1}</div>
          <div class="cdd-step-body">
            <div class="cdd-step-title">${esc(p.titulo || `Paso ${i + 1}`)}</div>
            <div class="cdd-step-desc">${esc(p.descripcion || p.texto || '')}</div>
          </div>
        </div>`;
    });
  }
  if (contInd) contInd.innerHTML = indHtml;

  // ── Renderizar Pestaña 2: Configuración de Máquina ──
  const contCfg = document.getElementById('modalContentConfiguracion');
  let cfgHtml = '';
  let cfgPasos = [];
  try {
    if (typeof ej.configuracion_maquina === 'string' && ej.configuracion_maquina.trim().startsWith('[')) {
      cfgPasos = JSON.parse(ej.configuracion_maquina);
    } else if (Array.isArray(ej.configuracion_maquina)) {
      cfgPasos = ej.configuracion_maquina;
    }
  } catch (e) {
    cfgPasos = [];
  }

  if (cfgPasos.length === 0) {
    cfgHtml = `
      <div class="cdd-modal-empty">
        <i class="ti ti-settings-off"></i>
        <span>No se han configurado ajustes de máquina o implemento para este ejercicio.</span>
      </div>`;
  } else {
    cfgPasos.forEach((p, i) => {
      let mediaStepHtml = '';
      const mediaPath = p.media || p.media_path || '';
      const tipoMedia = p.tipo_media || p.media_tipo || '';
      if (mediaPath) {
        const fullMedia = mediaPath.startsWith('http') ? mediaPath : `${appBase}/${mediaPath}`;
        const isVid = tipoMedia === 'video' || /\.(mp4|webm|mov)(\?.*)?$/i.test(mediaPath);
        if (isVid) {
          mediaStepHtml = `<video controls playsinline preload="metadata" class="cdd-step-media-video"><source src="${esc(fullMedia)}"></video>`;
        } else {
          mediaStepHtml = `<img src="${esc(fullMedia)}" alt="Ajuste paso ${i+1}" class="cdd-step-media-thumb" loading="lazy">`;
        }
      }

      cfgHtml += `
        <div class="cdd-step-card">
          <div class="cdd-step-num">${i + 1}</div>
          <div class="cdd-step-body">
            <div class="cdd-step-title">${esc(p.titulo || `Ajuste ${i + 1}`)}</div>
            <div class="cdd-step-desc">${esc(p.texto || p.descripcion || '')}</div>
            ${mediaStepHtml}
          </div>
        </div>`;
    });
  }
  if (contCfg) contCfg.innerHTML = cfgHtml;

  // Abrir en pestaña "indicaciones" por defecto
  setModalTab('indicaciones');

  // Inicializar Swipe táctil
  initModalTouchGestures();

  // Abrir Modal
  backdrop.classList.add('is-open');
  modal.classList.add('is-open');
  document.body.style.overflow = 'hidden';
}

function cerrarModalEjercicioAsistencias() {
  const modal = document.getElementById('modalEjercicioAsistencias');
  const backdrop = document.getElementById('modalBackdropEjercicioAsistencias');
  if (modal) modal.classList.remove('is-open');
  if (backdrop) backdrop.classList.remove('is-open');
  document.body.style.overflow = '';
}

function setModalTab(tab) {
  const btnInd = document.getElementById('tabBtnIndicaciones');
  const btnCfg = document.getElementById('tabBtnConfiguracion');
  const paneInd = document.getElementById('paneIndicaciones');
  const paneCfg = document.getElementById('paneConfiguracion');

  const isInd = (tab === 'indicaciones');

  if (btnInd) {
    btnInd.classList.toggle('is-active', isInd);
    btnInd.setAttribute('aria-selected', isInd ? 'true' : 'false');
  }
  if (btnCfg) {
    btnCfg.classList.toggle('is-active', !isInd);
    btnCfg.setAttribute('aria-selected', !isInd ? 'true' : 'false');
  }
  if (paneInd) paneInd.classList.toggle('is-active', isInd);
  if (paneCfg) paneCfg.classList.toggle('is-active', !isInd);
}

function moverCarrusel(delta) {
  if (carouselSlides.length <= 1) return;
  currentCarouselIndex = (currentCarouselIndex + delta + carouselSlides.length) % carouselSlides.length;
  actualizarTrackCarrusel();
}

function irASlide(idx) {
  if (idx < 0 || idx >= carouselSlides.length) return;
  currentCarouselIndex = idx;
  actualizarTrackCarrusel();
}

function actualizarTrackCarrusel() {
  const track = document.getElementById('modalCarouselTrack');
  const dots = document.querySelectorAll('#modalCarouselDots .cdd-carousel-dot');
  if (track) {
    track.style.transform = `translateX(-${currentCarouselIndex * 100}%)`;
  }
  dots.forEach((d, i) => d.classList.toggle('active', i === currentCarouselIndex));
}

// Soporte para gestos Swipe táctiles en Carrusel y Pestañas
let modalGesturesInit = false;
function initModalTouchGestures() {
  if (modalGesturesInit) return;
  modalGesturesInit = true;

  // Swipe en Carrusel (Mitad Superior)
  const carouselWrapper = document.getElementById('modalCarouselWrapper');
  if (carouselWrapper) {
    let startX = 0;
    let startY = 0;
    carouselWrapper.addEventListener('touchstart', (e) => {
      startX = e.touches[0].clientX;
      startY = e.touches[0].clientY;
    }, { passive: true });

    carouselWrapper.addEventListener('touchend', (e) => {
      const endX = e.changedTouches[0].clientX;
      const endY = e.changedTouches[0].clientY;
      const diffX = endX - startX;
      const diffY = endY - startY;
      if (Math.abs(diffX) > 40 && Math.abs(diffX) > Math.abs(diffY)) {
        if (diffX < 0) {
          moverCarrusel(1); // Swipe izquierda -> siguiente
        } else {
          moverCarrusel(-1); // Swipe derecha -> anterior
        }
      }
    }, { passive: true });
  }

  // Swipe en Pestañas (Mitad Inferior)
  const tabPanes = document.getElementById('modalTabPanes');
  if (tabPanes) {
    let startX = 0;
    let startY = 0;
    tabPanes.addEventListener('touchstart', (e) => {
      startX = e.touches[0].clientX;
      startY = e.touches[0].clientY;
    }, { passive: true });

    tabPanes.addEventListener('touchend', (e) => {
      const endX = e.changedTouches[0].clientX;
      const endY = e.changedTouches[0].clientY;
      const diffX = endX - startX;
      const diffY = endY - startY;
      if (Math.abs(diffX) > 45 && Math.abs(diffX) > Math.abs(diffY)) {
        if (diffX < 0) {
          // Swipe izquierda -> cambiar a Configuración
          setModalTab('configuracion');
        } else {
          // Swipe derecha -> cambiar a Indicaciones
          setModalTab('indicaciones');
        }
      }
    }, { passive: true });
  }
}

/* ═══════════════════════════════════════════════════════════════
   RENDERIZADOR DE RUTINA DRAWER CON PLEGADO, THUMBNAIL Y SERIES EN VIVO
   ═══════════════════════════════════════════════════════════════ */
function renderRutinaDrawer(drawer, data, modoTab) {
  if (!data || !data.ok) {
    drawer.innerHTML = `
      <div class="cdd-empty">
        <i class="ti ti-alert-circle"></i>
        <span>${esc(data?.msg || 'No hay información disponible para esta fecha.')}</span>
      </div>`;
    return;
  }

  const isCompletado = (data.estado === 'completado' || data.estado === 'incompleta' || modoTab === 'completada') && data.modo !== 'planificacion';
  const ejercicios = Array.isArray(data.ejercicios) ? data.ejercicios : [];
  const notas = data.notas || null;

  let incompletaHtml = '';
  if (data.estado === 'incompleta') {
    const numSets = data.resumen?.series || 0;
    const planSets = data.resumen?.series_planificadas || 0;
    incompletaHtml = `
      <div class="cdd-incompleta-banner" style="display:flex;align-items:flex-start;gap:10px;background:rgba(239,68,68,0.12);border:1px solid rgba(239,68,68,0.35);border-radius:12px;padding:12px 14px;margin-bottom:14px;color:#fca5a5;">
        <i class="ti ti-clock-pause" style="font-size:1.25rem;color:#ef4444;flex-shrink:0;margin-top:1px;"></i>
        <div>
          <strong style="display:block;font-size:0.88rem;color:#fee2e2;margin-bottom:2px;">Rutina incompleta</strong>
          <span style="font-size:0.78rem;color:#fecaca;line-height:1.35;display:block;">El atleta dejó esta rutina incompleta: registró <b>${numSets}</b> ${planSets ? `de <b>${planSets}</b>` : ''} series planificadas.</span>
        </div>
      </div>`;
  }

  let notasHtml = '';
  if (notas) {
    notasHtml = `
      <div class="cdd-notas">
        <i class="ti ti-message-2"></i>
        <div>
          <strong style="display:block; margin-bottom:2px;">Nota de la sesión:</strong>
          <span>${esc(notas)}</span>
        </div>
      </div>`;
  }

  // Agrupar ejercicios por grupo muscular
  const gruposMap = new Map();
  ejercicios.forEach(ej => {
    const grupo = (ej.grupo_muscular && String(ej.grupo_muscular).trim()) ? String(ej.grupo_muscular).trim() : 'General';
    if (!gruposMap.has(grupo)) {
      gruposMap.set(grupo, []);
    }
    gruposMap.get(grupo).push(ej);
  });

  const cidDrawer = parseInt(data.cliente_id || (ejercicios[0]?.cliente_id ?? 0) || (drawer?.id?.replace(/\D+/g, '') || 0), 10);
  const rutIdDrawer = parseInt(data.rutina?.id || ejercicios[0]?.rutina_id || 0, 10);

  let ejHtml = '';
  if (ejercicios.length === 0) {
    const emptyEditBtn = (rutIdDrawer > 0 && cidDrawer > 0 && drawer?.id)
      ? `<div style="display:flex;justify-content:flex-end;margin-bottom:6px;">
           <button type="button" class="cdd-btn-inline-update" onclick="activarEdicionRutinaAsistencias(${cidDrawer}, ${rutIdDrawer}, '${esc(drawer.id)}')" title="Actualizar rutina de este atleta">
             <i class="ti ti-edit"></i><span>Actualizar</span>
           </button>
         </div>`
      : '';
    ejHtml = `
      ${emptyEditBtn}
      <div class="cdd-empty">
        <i class="ti ti-clipboard-x"></i>
        <span>No hay ejercicios registrados para esta sesión.</span>
      </div>`;
  } else {
    let globalIdx = 1;
    let isFirstGroup = true;
    ejHtml = '<div class="cdd-grupos-container">';
    gruposMap.forEach((ejsGrupo, grupoNombre) => {
      const icono = getGrupoIcono(grupoNombre);
      const cantEj = ejsGrupo.length;
      let totalSeriesGrupo = 0;
      if (isCompletado) {
        totalSeriesGrupo = ejsGrupo.reduce((acc, ej) => acc + (Array.isArray(ej.series) ? ej.series.length : 0), 0);
      } else {
        totalSeriesGrupo = ejsGrupo.reduce((acc, ej) => acc + (parseInt(ej.series_total || ej.series || 0)), 0);
      }

      const inlineUpdateBtnHtml = (isFirstGroup && rutIdDrawer > 0 && cidDrawer > 0 && drawer?.id)
        ? `<button type="button" class="cdd-btn-inline-update"
                   onclick="activarEdicionRutinaAsistencias(${cidDrawer}, ${rutIdDrawer}, '${esc(drawer.id)}')"
                   title="Actualizar rutina de este atleta">
             <i class="ti ti-edit"></i>
             <span>Actualizar</span>
           </button>`
        : '';
      isFirstGroup = false;

      ejHtml += `
        <div class="cdd-group-block">
          <div class="cdd-group-header">
            <div class="cdd-group-title">
              <i class="ti ${icono}"></i>
              <span>${esc(grupoNombre.toUpperCase())}</span>
            </div>
            ${inlineUpdateBtnHtml}
          </div>
          <div class="cdd-ejercicios">
      `;

      ejsGrupo.forEach(ej => {
        const implBadge = getImplementoBadge(ej.equipamiento);
        const ejId = parseInt(ej.id || 0);
        const rutId = parseInt(ej.rutina_id || data.rutina?.id || 0);
        const seriesCount = parseInt(ej.series_total || ej.series || 0);
        const reps = ej.repeticiones || '—';
        const rir = ej.rir != null ? ej.rir : 2;
        const implementoVal = ej.tipo_implemento || ej.equipamiento || 'barra';
        const cid = parseInt(data.cliente_id || 0);
        const safeNombre = esc(ej.nombre).replace(/'/g, "\\'");
        const safeReps = esc(reps).replace(/'/g, "\\'");
        const safeImp = esc(implementoVal).replace(/'/g, "\\'");
        const ejJsonEsc = JSON.stringify(ej).replace(/&/g, '&amp;').replace(/"/g, '&quot;');

        const isSinPeso = (implementoVal === 'sin_peso') || 
                          String(ej.equipamiento || '').toLowerCase().includes('peso corporal') || 
                          String(ej.equipamiento || '').toLowerCase().includes('sin_peso');

        const uCargaEj = (ej.unidad_carga || 'kg').toLowerCase();
        let unitHeaderLabel = 'KG';
        if (isSinPeso || uCargaEj === 'ninguna') {
          unitHeaderLabel = 'CARGA';
        } else if (uCargaEj === 'placas') {
          unitHeaderLabel = 'PLACAS';
        } else if (uCargaEj === 'lbs' || uCargaEj === 'lb') {
          unitHeaderLabel = 'LBS';
        } else {
          unitHeaderLabel = 'KG';
        }

        let seriesTableHtml = '';

        if (isCompletado && Array.isArray(ej.series) && ej.series.length > 0) {
          const completedRows = ej.series.map(s => {
            const sNum = parseInt(s.numero || 1);
            const sTipo = s.tipo || 'normal';
            let badgeClass = '';
            let badgeText = sNum;
            if (sTipo === 'calentamiento') {
              badgeClass = 'is-warmup';
              badgeText = 'W';
            } else if (sTipo === 'fallo') {
              badgeClass = 'is-failure';
              badgeText = 'F';
            } else if (sTipo === 'drop') {
              badgeClass = 'is-drop';
              badgeText = 'D';
            }

            let pesoText = '—';
            let pesoIsBodyweight = false;
            const uSerie = (s.unidad || ej.unidad_carga || 'kg').toLowerCase();
            if (isSinPeso || uSerie === 'ninguna') {
              pesoText = '<i class="ti ti-user-check"></i> Corporal';
              pesoIsBodyweight = true;
            } else if (s.peso != null && parseFloat(s.peso) > 0) {
              const pNum = parseFloat(s.peso);
              if (uSerie === 'placas') {
                pesoText = `${pNum} plq`;
              } else if (uSerie === 'lbs' || uSerie === 'lb') {
                pesoText = `${pNum} lbs`;
              } else {
                pesoText = `${pNum} kg`;
              }
            }

            const repsText = s.reps != null ? s.reps : '—';
            const ejDescComp = (ej.descansos && typeof ej.descansos === 'object' && !Array.isArray(ej.descansos)) ? ej.descansos : {};
            const restSecComp = ejDescComp[String(sNum)] ? parseInt(ejDescComp[String(sNum)], 10) : 0;
            const restHtmlComp = (restSecComp > 0 && typeof window.xpBuildRestTimerHtml === 'function')
              ? window.xpBuildRestTimerHtml(`asist_c_${cid}_${ejId}_${sNum}`, restSecComp)
              : '';

            return `
              <div class="cdd-st-row">
                <div class="cdd-box-num ${badgeClass}" title="Serie ${sNum} (${sTipo})">${badgeText}</div>
                <div class="cdd-cell-peso ${pesoIsBodyweight ? 'is-bodyweight' : ''}" title="Peso registrado">${pesoText}</div>
                <div class="cdd-cell-reps">${repsText}<small>reps</small></div>
                <div class="cdd-cell-rir" style="display:flex;justify-content:center;"><span class="cdd-data-done" title="Completada"><i class="ti ti-check"></i></span></div>
              </div>
              ${restHtmlComp}
            `;
          }).join('');

          seriesTableHtml = `
            <div class="cdd-series-table no-rir">
              <div class="cdd-st-head">
                <span class="cdd-st-th col-center">Serie</span>
                <span class="cdd-st-th col-center">${unitHeaderLabel}</span>
                <span class="cdd-st-th col-center">Reps</span>
                <span class="cdd-st-th col-right">Estado</span>
              </div>
              <div class="cdd-st-body">
                ${completedRows}
              </div>
            </div>
          `;
        } else {
          // Vista Interactiva de Rutinas: el entrenador puede marcar y editar series para el atleta
          const seriesList = Array.isArray(ej.series_detalle) && ej.series_detalle.length > 0
            ? ej.series_detalle
            : Array.from({ length: Math.max(1, seriesCount) }, (_, i) => ({
                numero: i + 1,
                tipo: 'normal',
                reps: reps,
                peso: null,
                rir: rir,
                completado: false
              }));

          const ejDescPlan = (ej.descansos && typeof ej.descansos === 'object' && !Array.isArray(ej.descansos)) ? ej.descansos : {};
          const isRirHidden = Boolean(ej.rir_desmarcado || ej.rir === null);

          const plannedRows = seriesList.map(s => {
            const sNum = parseInt(s.numero || 1);
            const sTipo = s.tipo || 'normal';
            let badgeClass = '';
            let badgeText = sNum;
            if (sTipo === 'calentamiento') {
              badgeClass = 'is-warmup';
              badgeText = 'W';
            } else if (sTipo === 'fallo') {
              badgeClass = 'is-failure';
              badgeText = 'F';
            } else if (sTipo === 'drop') {
              badgeClass = 'is-drop';
              badgeText = 'D';
            }

            const isDone = Boolean(s.completado);

            // Peso objetivo fijo (lado izquierdo) y valor en casilla
            const pesoObj = (s.peso_objetivo != null && parseFloat(s.peso_objetivo) > 0)
              ? parseFloat(s.peso_objetivo)
              : ((s.peso != null && parseFloat(s.peso) > 0 && !isDone) ? parseFloat(s.peso) : ((ej.peso_objetivo != null && parseFloat(ej.peso_objetivo) > 0) ? parseFloat(ej.peso_objetivo) : null));
            let pesoVal = '';
            if (s.peso != null && parseFloat(s.peso) > 0) {
              pesoVal = parseFloat(s.peso);
            } else if (pesoObj != null) {
              pesoVal = pesoObj;
            }

            let pesoControl = '';
            if (isSinPeso) {
              pesoControl = '<span class="cdd-live-cell-tag"><i class="ti ti-user-check"></i> Corporal</span>';
            } else {
              const uCarga = (s.unidad || ej.unidad_carga || 'kg').toLowerCase();
              const maxW = (uCarga === 'placas') ? 40 : ((uCarga === 'lbs' || uCarga === 'lb') ? 999 : 500);
              const pesoRefHtml = pesoObj != null ? `<span class="cdd-target-ref" title="Peso asignado">${esc(pesoObj)}</span>` : '';
              pesoControl = `
                <div class="cdd-live-input-wrap">
                  ${pesoRefHtml}
                  <input type="number" step="${uCarga === 'placas' ? '1' : '0.5'}" min="0" max="${maxW}"
                         class="cdd-live-input cdd-live-peso" value="${pesoVal}" placeholder="0"
                         onchange="guardarSerieEntrenador(${cid}, ${ejId}, ${sNum}, '${safeImp}', '${uCarga}', '${sTipo}', this.closest('.cdd-st-row'))"
                         aria-label="Carga serie ${sNum}">
                </div>`;
            }

            // Reps objetivo fijo (lado izquierdo) y valor en casilla
            const repsObj = (s.reps_objetivo != null && String(s.reps_objetivo) !== '') ? String(s.reps_objetivo) : (reps !== '—' ? String(reps) : '');
            let repsVal = '';
            if (s.reps != null && s.reps !== '') {
              repsVal = s.reps;
            } else if (repsObj !== '') {
              repsVal = repsObj;
            }
            const repsRefHtml = repsObj !== '' ? `<span class="cdd-target-ref" title="Reps asignadas">${esc(repsObj)}</span>` : '';

            const repsControl = `
              <div class="cdd-live-input-wrap">
                ${repsRefHtml}
                <input type="number" step="1" min="1" max="100"
                       class="cdd-live-input cdd-live-reps" value="${repsVal}" placeholder="0"
                       onchange="guardarSerieEntrenador(${cid}, ${ejId}, ${sNum}, '${safeImp}', '${ej.unidad_carga || 'kg'}', '${sTipo}', this.closest('.cdd-st-row'))"
                       aria-label="Reps serie ${sNum}">
              </div>`;

            // RIR objetivo fijo + casilla editable (se oculta toda la columna si está desmarcado)
            const rirObj = isRirHidden ? null : ((s.rir_objetivo != null && s.rir_objetivo !== '') ? s.rir_objetivo : (s.rir != null ? s.rir : rir));
            const rirVal = isRirHidden ? '' : ((s.rir_realizado != null && s.rir_realizado !== '') ? s.rir_realizado : (s.rir != null ? s.rir : (rirObj ?? '')));
            const rirRefHtml = (rirObj !== null && rirObj !== '' && rirObj !== '—') ? `<span class="cdd-target-ref" title="RIR asignado">${esc(rirObj)}</span>` : '';
            const rirHtml = isRirHidden
              ? ''
              : `<div class="cdd-cell-rir">
                   <div class="cdd-live-input-wrap">
                     ${rirRefHtml}
                     <input type="number" step="1" min="0" max="5"
                            class="cdd-live-input cdd-live-rir" value="${esc(rirVal)}" placeholder="—"
                            oninput="if(this.value!==''&&parseInt(this.value,10)>5)this.value=5;if(this.value!==''&&parseInt(this.value,10)<0)this.value=0;"
                            onchange="guardarSerieEntrenador(${cid}, ${ejId}, ${sNum}, '${safeImp}', '${ej.unidad_carga || 'kg'}', '${sTipo}', this.closest('.cdd-st-row'))"
                            aria-label="RIR serie ${sNum}">
                   </div>
                 </div>`;

            // Botón interactivo de serie completada
            const checkBtn = `
              <div class="cdd-cell-check">
                <button type="button" class="cdd-btn-serie-check ${isDone ? 'is-checked' : ''}"
                        onclick="toggleSerieCheckEntrenador(${cid}, ${ejId}, ${sNum}, '${safeImp}', '${ej.unidad_carga || 'kg'}', '${sTipo}', this)"
                        title="${isDone ? 'Serie completada (clic para desmarcar)' : 'Marcar serie como completada'}">
                  <i class="ti ti-check"></i>
                </button>
              </div>`;

            const restSecPlan = ejDescPlan[String(sNum)] ? parseInt(ejDescPlan[String(sNum)], 10) : 0;
            const restHtmlPlan = (restSecPlan > 0 && typeof window.xpBuildRestTimerHtml === 'function')
              ? window.xpBuildRestTimerHtml(`asist_p_${cid}_${ejId}_${sNum}`, restSecPlan)
              : '';

            return `
              <div class="cdd-st-row ${isDone ? 'is-serie-completed' : ''}" data-num-serie="${sNum}" data-ej-id="${ejId}">
                <div class="cdd-box-num ${badgeClass}" title="Serie ${sNum} (${sTipo})">${badgeText}</div>
                <div class="cdd-cell-peso">${pesoControl}</div>
                <div class="cdd-cell-reps">${repsControl}</div>
                ${rirHtml}
                ${checkBtn}
              </div>
              ${restHtmlPlan}
            `;
          }).join('');

          const rirTh = isRirHidden ? '' : '<span class="cdd-st-th col-center">RIR</span>';

          seriesTableHtml = `
            <div class="cdd-series-table ${isRirHidden ? 'no-rir' : ''}">
              <div class="cdd-st-head">
                <span class="cdd-st-th col-center">Serie</span>
                <span class="cdd-st-th col-center">${unitHeaderLabel}</span>
                <span class="cdd-st-th col-center">Reps</span>
                ${rirTh}
                <span class="cdd-st-th col-right">✓</span>
              </div>
              <div class="cdd-st-body">
                ${plannedRows}
              </div>
            </div>
          `;
        }

        const showDots = !isCompletado && ejId > 0;
        const dotsBtn = showDots ? `
          <button type="button" class="cdd-btn-dots"
                  data-ej-id="${ejId}" data-rut-id="${rutId}" data-ej-nombre="${esc(ej.nombre || '')}"
                  data-series="${seriesCount}" data-reps="${esc(ej.repeticiones || '10-12')}" data-rir="${rir}"
                  data-imp="${esc(safeImp)}" data-cid="${cid}"
                  onclick="event.stopPropagation(); abrirOpcionesEjercicioDrawer(Number(this.dataset.ejId), Number(this.dataset.rutId), this.dataset.ejNombre || '', Number(this.dataset.series), this.dataset.reps || '', Number(this.dataset.rir), this.dataset.imp || 'barra', Number(this.dataset.cid))"
                  aria-label="Opciones de ${esc(ej.nombre)}" title="Opciones del ejercicio">
            <i class="ti ti-dots-vertical"></i>
          </button>` : '';

        // Thumbnail button para abrir Modal Bento UI
        const thumbSrcAsis = ej.imagen_path
          ? (/^https?:\/\//i.test(String(ej.imagen_path)) ? String(ej.imagen_path) : `<?= APP_URL ?>/${String(ej.imagen_path)}`)
          : '';
        const thumbBtn = `
          <button type="button" class="cdd-ej-thumb-btn"
                  onclick="event.stopPropagation(); abrirModalEjercicioAsistencias(${ejJsonEsc})"
                  title="Ver indicaciones y configuración de máquina" aria-label="Ver detalles de ${esc(ej.nombre)}">
            ${thumbSrcAsis
              ? `<img src="${esc(thumbSrcAsis)}" alt="${esc(ej.nombre)}" class="cdd-ej-thumb-img" loading="lazy">`
              : `<div class="cdd-ej-thumb-placeholder"><i class="ti ti-barbell"></i></div>`}
            <span class="cdd-ej-thumb-zoom-icon"><i class="ti ti-zoom-in"></i></span>
          </button>`;

        const diffMsg = ej.cambio_solicitado ? `
          <div class="cdd-ej-diff-msg" style="display:flex;align-items:center;gap:8px;padding:7px 12px;margin:8px 0 4px;border-radius:10px;background:rgba(245,158,11,0.14);border:1px solid rgba(251,191,36,0.38);color:#fde68a;font-size:0.76rem;font-weight:600;line-height:1.35;">
            <i class="ti ti-exchange" style="color:#fbbf24;font-size:0.95rem;flex-shrink:0;"></i>
            <span>${esc(ej.cambio_solicitado)}</span>
          </div>` : '';

        ejHtml += `
          ${diffMsg}
          <div class="cdd-ejercicio-card is-collapsed" id="cdd-ej-${ejId}" style="${ej.cambio_solicitado ? 'border-color:rgba(251,191,36,0.42);' : ''}">
            <div class="cdd-ej-header" onclick="toggleEjercicioCard(this.closest('.cdd-ejercicio-card'))">
              <div class="cdd-ej-left">
                ${thumbBtn}
                <div class="cdd-ej-info">
                  <div class="cdd-ej-name-row">
                    <span class="cdd-ej-nombre">${esc(ej.nombre)}</span>
                  </div>
                </div>
              </div>
              <div class="cdd-ej-right">
                ${dotsBtn}
                <i class="ti ti-chevron-down cdd-ej-chevron"></i>
              </div>
            </div>
            ${seriesTableHtml}
          </div>
        `;
      });

      ejHtml += `
          </div>
        </div>
      `;
    });
    ejHtml += '</div>';
  }

  let solicitudBarHtml = '';
  if (data.solicitud_pendiente && data.solicitud_pendiente.id) {
    const solId = parseInt(data.solicitud_pendiente.id, 10);
    const cidSol = parseInt(data.cliente_id || 0, 10);
    const tipoTxt = data.solicitud_pendiente.tipo_modificacion === 'permanente' ? 'Permanente' : 'Solo por hoy';
    solicitudBarHtml = `
      <div class="cdd-sol-bar" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;padding:11px 14px;margin-bottom:14px;border-radius:14px;background:linear-gradient(135deg,rgba(245,158,11,0.14),rgba(155, 168, 171, 0.12));border:1px solid rgba(251,191,36,0.35);">
        <div style="display:flex;align-items:center;gap:8px;">
          <i class="ti ti-adjustments-alt" style="color:#fbbf24;font-size:1.15rem;"></i>
          <span style="font-size:0.8rem;color:#fef3c7;font-weight:700;">Solicitud de modificación (${tipoTxt})</span>
        </div>
        <div style="display:flex;align-items:center;gap:8px;">
          <button type="button" onclick="resolverSolicitudRutinaInline(${solId}, ${cidSol}, 'aprobar', this)" style="padding:5px 12px;border-radius:8px;border:1px solid rgba(52,211,153,0.45);background:rgba(16,185,129,0.2);color:#6ee7b7;font-size:0.75rem;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:4px;">
            <i class="ti ti-check"></i> Aprobar
          </button>
          <button type="button" onclick="resolverSolicitudRutinaInline(${solId}, ${cidSol}, 'rechazar', this)" style="padding:5px 12px;border-radius:8px;border:1px solid rgba(248,113,113,0.4);background:rgba(239,68,68,0.16);color:#fca5a5;font-size:0.75rem;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:4px;">
            <i class="ti ti-x"></i> Rechazar
          </button>
        </div>
      </div>`;
  }

  drawer.innerHTML = `${solicitudBarHtml}${incompletaHtml}${notasHtml}${ejHtml}`;
}

/* Renderiza Panel 1: Pendientes (En Progreso + No Han Empezado) */
function renderPanelPendientes(items, appUrl) {
  const glass = document.querySelector('#panelPendientes .cd-glass');
  if (!glass) return;

  const currentJson = JSON.stringify(items);
  if (currentJson === prevPendientesJson) return;
  prevPendientesJson = currentJson;

  const abiertos = capturarDrawersAbiertos(glass);

  if (!items.length) {
    glass.innerHTML = `
      <div class="cd-empty">
        <svg width="56" height="56" viewBox="0 0 56 56" fill="none" aria-hidden="true">
          <rect x="5" y="22" width="8" height="12" rx="3" stroke="white" stroke-width="2"/>
          <rect x="43" y="22" width="8" height="12" rx="3" stroke="white" stroke-width="2"/>
          <rect x="13" y="18" width="6" height="20" rx="2" stroke="white" stroke-width="2"/>
          <rect x="37" y="18" width="6" height="20" rx="2" stroke="white" stroke-width="2"/>
          <line x1="19" y1="28" x2="37" y2="28" stroke="white" stroke-width="2" stroke-linecap="round"/>
        </svg>
        <h3>Ningún pendiente</h3>
        <p>Todos los atletas han iniciado o completado su rutina de hoy.</p>
      </div>`;
    return;
  }

  const enProgreso = items.filter(r => r.estado_sesion === 'iniciada');
  const noEmpezado = items.filter(r => r.estado_sesion !== 'iniciada');

  let html = '';

  if (enProgreso.length > 0) {
    html += '<h4 style="margin:24px 0 16px; color:var(--text); font-size:1.1rem; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:8px;">En Progreso</h4>';
    html += enProgreso.map(r => {
      const bg = avatarBg(r.atleta_nombre);
      const cid = parseInt(r.cliente_id);
      return `
        <div class="cd-item-wrapper" id="item-pen-${cid}">
          <div class="cd-card glass-surface" role="button" tabindex="0"
               onclick="toggleRutinaAtleta(this, ${cid}, 'pendiente')"
               onkeydown="if(event.key==='Enter'||event.key===' ')toggleRutinaAtleta(this, ${cid}, 'pendiente')"
               aria-expanded="false" aria-controls="drawer-pen-${cid}"
               aria-label="Ver rutina de ${esc(r.atleta_nombre)}">
            <div class="cd-avatar ring-blue" style="background:${bg}20;color:${bg}" aria-hidden="true">
              ${(r.atleta_nombre || 'A').charAt(0).toUpperCase()}
            </div>
            <div class="cd-card-info">
              <div class="cd-card-name">${esc(r.atleta_nombre)}</div>
              <div class="cd-card-sub">
                <span class="dot live-dot" role="img" aria-label="En vivo"></span>
                <span style="color:#38bdf8">Entrenando ahora</span>
              </div>
            </div>
            <div class="cd-action act-arrow" aria-hidden="true">
              <i class="ti ti-chevron-right cd-chevron"></i>
            </div>
          </div>
          <div class="cd-rutina-drawer" id="drawer-pen-${cid}" aria-hidden="true"></div>
        </div>`;
    }).join('');
  }

  if (noEmpezado.length > 0) {
    html += '<h4 style="margin:24px 0 16px; color:var(--text); font-size:1.1rem; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:8px;">No han empezado</h4>';
    html += noEmpezado.map(r => {
      const bg = avatarBg(r.atleta_nombre);
      const totalEj = parseInt(r.total_ej || '0');
      const cid = parseInt(r.cliente_id);
      return `
        <div class="cd-item-wrapper" id="item-pen-${cid}">
          <div class="cd-card glass-surface" role="button" tabindex="0"
               onclick="toggleRutinaAtleta(this, ${cid}, 'pendiente')"
               onkeydown="if(event.key==='Enter'||event.key===' ')toggleRutinaAtleta(this, ${cid}, 'pendiente')"
               aria-expanded="false" aria-controls="drawer-pen-${cid}"
               aria-label="Ver rutina de ${esc(r.atleta_nombre)}">
            <div class="cd-avatar" style="background:${bg}20;color:${bg}" aria-hidden="true">
              ${(r.atleta_nombre || 'A').charAt(0).toUpperCase()}
            </div>
            <div class="cd-card-info">
              <div class="cd-card-name">${esc(r.atleta_nombre)}</div>
              <div class="cd-card-sub">
                Sin iniciar &nbsp;&middot;&nbsp; ${totalEj} ejercicio${totalEj !== 1 ? 's' : ''}
              </div>
            </div>
            <div class="cd-action act-arrow" aria-hidden="true">
              <i class="ti ti-chevron-right cd-chevron"></i>
            </div>
          </div>
          <div class="cd-rutina-drawer" id="drawer-pen-${cid}" aria-hidden="true"></div>
        </div>`;
    }).join('');
  }

  glass.innerHTML = html;
  restaurarDrawersAbiertos(abiertos, 'pendiente');
}

/* Renderiza Panel 2: Completadas (Rutinas terminadas pendientes de verificación) */
function renderPanelCompletadas(items, appUrl) {
  const glass = document.querySelector('#panelCompletadas .cd-glass');
  if (!glass) return;

  const currentJson = JSON.stringify(items);
  if (currentJson === prevCompletadasJson) return;
  prevCompletadasJson = currentJson;

  const abiertos = capturarDrawersAbiertos(glass);

  if (!items.length) {
    glass.innerHTML = `
      <div class="cd-empty is-ok">
        ${SVG_EMPTY_OK}
        <h3>Sin rutinas por verificar</h3>
        <p>No hay atletas pendientes de verificación en esta fecha.</p>
      </div>`;
    return;
  }

  let html = `
    <h4 style="margin:24px 0 16px; color:var(--text); font-size:1.1rem; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:8px;">Rutinas Completadas</h4>
  `;
  html += items.map(a => {
    const bg = avatarBg(a.atleta_nombre);
    const notasBadge = a.notas ? '&nbsp;&middot;&nbsp;<i class="ti ti-message-2" style="color:#fbbf24" title="Tiene notas"></i>' : '';
    const cid = parseInt(a.cliente_id);
    const yaVerificada = parseInt(a.verificada || 0, 10) === 1;
    const actionBtnHtml = yaVerificada
      ? `<div class="cd-action" style="width:auto;padding:0 10px;height:30px;border-radius:999px;background:rgba(52,211,153,0.12);border:1px solid rgba(52,211,153,0.3);color:#34d399;font-size:0.72rem;font-weight:700;gap:4px;" title="Completada (sin requerir verificación)">
           <i class="ti ti-shield-check"></i> Lista
         </div>`
      : `<button type="button" class="cd-action act-check"
                 onclick="verificarRapido(event, ${a.id}, this)"
                 aria-label="Verificar rápido la rutina de ${esc(a.atleta_nombre)}" title="Marcar como verificada">
           <i class="ti ti-check"></i>
         </button>`;
    return `
      <div class="cd-item-wrapper" id="item-comp-${cid}">
        <div class="cd-card glass-surface" role="button" tabindex="0"
             onclick="toggleRutinaAtleta(this, ${cid}, 'completada')"
             onkeydown="if(event.key==='Enter'||event.key===' ')toggleRutinaAtleta(this, ${cid}, 'completada')"
             aria-expanded="false" aria-controls="drawer-comp-${cid}"
             aria-label="Ver rutina completada de ${esc(a.atleta_nombre)}" data-card-tipo="verificar">
          <div class="cd-avatar ring-green" style="background:${bg}20;color:${bg}" aria-hidden="true">
            ${(a.atleta_nombre || 'A').charAt(0).toUpperCase()}
          </div>
          <div class="cd-card-info">
            <div class="cd-card-name">${esc(a.atleta_nombre)}</div>
            <div class="cd-card-sub">
              ${a.estado === 'incompleta'
                ? `<span class="dot" style="background:#ef4444;box-shadow:0 0 6px rgba(239,68,68,0.85);"></span><span style="color:#f87171;font-weight:700;">Incompleta:</span> ${esc(a.rutina_desc || 'Rutina')}${notasBadge}`
                : `<span class="dot done-dot"></span>${esc(a.rutina_desc || 'Rutina completada')}${notasBadge}`}
            </div>
          </div>
          <div class="cd-action act-arrow" aria-hidden="true" style="margin-right:-4px;">
            <i class="ti ti-chevron-right cd-chevron"></i>
          </div>
          ${actionBtnHtml}
        </div>
        <div class="cd-rutina-drawer" id="drawer-comp-${cid}" aria-hidden="true"></div>
      </div>`;
  }).join('');

  glass.innerHTML = html;
  restaurarDrawersAbiertos(abiertos, 'completada');
}

/* Renderiza Panel 3: Alertas (Sin Asignar + Modificaciones Pendientes) */
function renderPanelAlertas(sinAsignar, modificaciones, appUrl) {
  const glass = document.querySelector('#panelAlertas .cd-glass');
  if (!glass) return;

  const currentJson = JSON.stringify({ sinAsignar, modificaciones });
  if (currentJson === prevAlertasJson) return;
  prevAlertasJson = currentJson;

  if (!sinAsignar.length && !modificaciones.length) {
    glass.innerHTML = `
      <div class="cd-empty is-ok">
        ${SVG_EMPTY_OK}
        <h3>Sin alertas</h3>
        <p>Todo está en orden. No hay atletas sin asignar ni solicitudes de modificación pendientes.</p>
      </div>`;
    return;
  }

  let html = '';

  if (modificaciones.length > 0) {
    html += '<h4 style="margin:20px 0 14px; color:var(--text); font-size:1.1rem; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:8px; display:flex; align-items:center; gap:8px;"><i class="ti ti-adjustments-alt" style="color:#fbbf24;"></i> Solicitudes</h4>';
    html += modificaciones.map(m => {
      const tipo = m.tipo_modificacion === 'permanente' ? 'Permanente' : (m.tipo_modificacion === 'mixta' ? 'Mixta' : 'Solo por hoy');
      const cidSol = parseInt(m.cliente_id || 0, 10);
      const rutSol = parseInt(m.rutina_id || 0, 10);
      return `
        <div class="cd-item-wrapper" id="item-sol-${cidSol}">
          <div class="cd-card glass-surface" role="button" tabindex="0"
               onclick="abrirSolicitudRutinaAtleta(this, ${cidSol}, ${rutSol})"
               onkeydown="if(event.key==='Enter'||event.key===' ')abrirSolicitudRutinaAtleta(this, ${cidSol}, ${rutSol})"
               aria-expanded="false" aria-controls="drawer-sol-${cidSol}"
               aria-label="Ver solicitud de modificación de ${esc(m.atleta)}" data-card-tipo="modificar">
            <div class="cd-avatar ring-amber" style="background:rgba(251,191,36,.1);color:#fbbf24" aria-hidden="true">
              <i class="ti ti-message-report" style="font-size:1.3rem"></i>
            </div>
            <div class="cd-card-info">
              <div class="cd-card-name">${esc(m.atleta)}</div>
              ${renderDiasMiniBar(m.dias_semana_estado)}
              <div class="cd-card-sub" style="color:#f59e0b">
                Solicitó una modificación en su rutina (${tipo})
              </div>
            </div>
            <div class="cd-action act-eye" aria-label="Ver rutina con cambios"><i class="ti ti-eye"></i></div>
          </div>
          <div class="cd-rutina-drawer" id="drawer-sol-${cidSol}" aria-hidden="true"></div>
        </div>`;
    }).join('');
  }

  if (sinAsignar.length > 0) {
    html += '<h4 style="margin:24px 0 16px; color:var(--text); font-size:1.1rem; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:8px;">Atletas sin asignar</h4>';
    html += sinAsignar.map(a => `
      <a href="${appUrl}/entrenador/crear-rutina?atleta_id=${a.cliente_id}" class="cd-card glass-surface"
         aria-label="Asignar rutina a ${esc(a.atleta_nombre)}" data-card-tipo="sinasignar">
        <div class="cd-avatar ring-red" style="background:rgba(248,113,113,.1);color:#f87171" aria-hidden="true">
          <i class="ti ti-user-exclamation" style="font-size:1.3rem"></i>
        </div>
        <div class="cd-card-info">
          <div class="cd-card-name">${esc(a.atleta_nombre)}</div>
          ${renderDiasMiniBar(a.dias_semana_estado)}
          <div class="cd-card-sub" style="color:#f87171">${esc(a.subtitulo_alerta || 'Sin rutina asignada')}</div>
        </div>
        <div class="cd-action act-plus" aria-label="Asignar rutina"><i class="ti ti-plus"></i></div>
      </a>`).join('');
  }

  const abiertosAlertas = capturarDrawersAbiertos(glass);
  glass.innerHTML = html;
  restaurarDrawersAbiertos(abiertosAlertas, 'solicitud');
}

/* Actualiza badges numéricos en las 3 pestañas y el stat pill */
function actualizarBadges(nPend, nCompletadas, nAlertas) {
  // Stat pill superior
  const st = document.getElementById('statVerif');
  if (st && st.textContent !== String(nCompletadas)) {
    st.textContent = nCompletadas;
  }

  // Actualizar badges de cada pestaña
  [
    ['tabPendientes', nPend, 'cd-badge-blue'],
    ['tabCompletadas', nCompletadas, 'cd-badge-green'],
    ['tabAlertas', nAlertas, 'cd-badge-red']
  ].forEach(([tabId, n, cls]) => {
    const tab = document.getElementById(tabId);
    if (!tab) return;
    let badge = tab.querySelector('.cd-badge');
    if (n > 0) {
      if (!badge) {
        badge = document.createElement('span');
        badge.className = `cd-badge ${cls}`;
        badge.textContent = n;
        tab.appendChild(badge);
      } else if (badge.textContent !== String(n)) {
        badge.textContent = n;
      }
    } else if (badge) {
      badge.remove();
    }
  });
}

function esc(str) {
  return String(str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

/* ═══════════════════════════════════════════════════════════════
   OPCIONES DEL EJERCICIO (DRAWER ENTRENADOR)
   ═══════════════════════════════════════════════════════════════ */
let currentExOpts = null;
let catalogoGlobalCache = null;

function abrirOpcionesEjercicioDrawer(ejId, rutinaId, nombre, series, reps, rir, imp, clienteId) {
  currentExOpts = { ejId, rutinaId, nombre, series, reps, rir, imp, clienteId };
  const titleEl = document.getElementById('sheetExDrawerTitle');
  if (titleEl) {
    titleEl.innerHTML = `<i class="ti ti-barbell" style="color:var(--text-purple,#B5C0C3)"></i> ${esc(nombre)}`;
  }
  const overlay = document.getElementById('overlayExDrawer');
  const sheet = document.getElementById('sheetExDrawer');
  if (overlay && sheet) {
    // Asegurar que residan directamente en el body antes de abrir
    if (overlay.parentElement !== document.body) document.body.appendChild(overlay);
    if (sheet.parentElement !== document.body) document.body.appendChild(sheet);
    overlay.classList.add('is-open');
    sheet.classList.add('is-open');
  }
}

function cerrarOpcionesDrawer() {
  const overlay = document.getElementById('overlayExDrawer');
  const sheet = document.getElementById('sheetExDrawer');
  if (overlay) overlay.classList.remove('is-open');
  if (sheet) sheet.classList.remove('is-open');
}

// Cierre accesible con tecla Escape
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    cerrarOpcionesDrawer();
  }
});

async function ejecutarEditarParametros() {
  if (!currentExOpts) return;
  const { ejId, rutinaId, nombre, series, reps, rir, imp: rawImp, clienteId } = currentExOpts;
  const impLow = String(rawImp || 'barra').toLowerCase();
  const imp = (impLow === 'mancuerna' || impLow.includes('mancuerna'))
    ? 'mancuerna'
    : ((impLow === 'polea_maquina' || impLow.includes('polea') || impLow.includes('maquina') || impLow.includes('máquina'))
      ? 'polea_maquina'
      : ((impLow === 'sin_peso' || impLow.includes('corporal') || impLow.includes('sin peso')) ? 'sin_peso' : 'barra'));
  cerrarOpcionesDrawer();

  const { value: formValues } = await Swal.fire({
    title: `<span style="font-size:1.1rem;font-weight:800;color:#fff;">Editar Ejercicio</span>`,
    html: `
      <div style="text-align:left; font-size:0.88rem; color:#cbd5e1; display:flex; flex-direction:column; gap:12px; margin-top:8px;">
        <div style="font-size:0.95rem; font-weight:700; color:#fff; border-bottom:1px solid rgba(255,255,255,0.08); padding-bottom:6px;">
          ${esc(nombre)}
        </div>
        <div>
          <label style="display:block; font-size:0.75rem; font-weight:700; color:#9ca3af; margin-bottom:4px; text-transform:uppercase;">Series Objetivo</label>
          <input id="swalSeries" type="number" min="1" max="25" value="${series}" class="swal2-input" style="width:100%; margin:0; box-sizing:border-box; height:42px; background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.12); color:#fff; border-radius:10px;">
        </div>
        <div>
          <label style="display:block; font-size:0.75rem; font-weight:700; color:#9ca3af; margin-bottom:4px; text-transform:uppercase;">Repeticiones (o rango ej. 10-12)</label>
          <input id="swalReps" type="text" maxlength="30" value="${esc(reps)}" class="swal2-input" style="width:100%; margin:0; box-sizing:border-box; height:42px; background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.12); color:#fff; border-radius:10px;">
        </div>
        <div>
          <label style="display:block; font-size:0.75rem; font-weight:700; color:#9ca3af; margin-bottom:4px; text-transform:uppercase;">RIR (Repeticiones en Reserva)</label>
          <select id="swalRir" class="swal2-select" style="width:100%; margin:0; box-sizing:border-box; height:42px; background:#1e2337; border:1px solid rgba(255,255,255,0.12); color:#fff; border-radius:10px;">
            <option value="0" ${rir == 0 ? 'selected' : ''}>RIR 0 (Al fallo muscular)</option>
            <option value="1" ${rir == 1 ? 'selected' : ''}>RIR 1 (1 rep en reserva)</option>
            <option value="2" ${rir == 2 ? 'selected' : ''}>RIR 2 (2 reps en reserva)</option>
            <option value="3" ${rir == 3 ? 'selected' : ''}>RIR 3 (3 reps en reserva)</option>
            <option value="4" ${rir == 4 ? 'selected' : ''}>RIR 4 (Carga moderada)</option>
          </select>
        </div>
        <div>
          <label style="display:block; font-size:0.75rem; font-weight:700; color:#9ca3af; margin-bottom:4px; text-transform:uppercase;">Implemento / Carga</label>
          <select id="swalImp" class="swal2-select" style="width:100%; margin:0; box-sizing:border-box; height:42px; background:#1e2337; border:1px solid rgba(255,255,255,0.12); color:#fff; border-radius:10px;">
            <option value="barra" ${imp === 'barra' ? 'selected' : ''}>Barra / Peso libre</option>
            <option value="mancuerna" ${imp === 'mancuerna' ? 'selected' : ''}>Mancuernas</option>
            <option value="polea_maquina" ${imp === 'polea_maquina' ? 'selected' : ''}>Polea / Máquina</option>
            <option value="sin_peso" ${imp === 'sin_peso' ? 'selected' : ''}>Peso Corporal / Sin Carga</option>
          </select>
        </div>
      </div>
    `,
    background: '#141724',
    color: '#fff',
    showCancelButton: true,
    confirmButtonText: '<i class="ti ti-check"></i> Guardar Cambios',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#9BA8AB',
    cancelButtonColor: 'rgba(255,255,255,0.1)',
    preConfirm: () => {
      const newSeries = parseInt(document.getElementById('swalSeries').value || '1');
      const newReps = document.getElementById('swalReps').value.trim();
      const newRir = parseInt(document.getElementById('swalRir').value || '2');
      const newImp = document.getElementById('swalImp').value;
      if (!newSeries || newSeries < 1) {
        Swal.showValidationMessage('Indica un número de series válido');
        return false;
      }
      if (!newReps) {
        Swal.showValidationMessage('Indica las repeticiones');
        return false;
      }
      return { newSeries, newReps, newRir, newImp };
    }
  });

  if (!formValues) return;

  try {
    const resp = await fetch('<?= APP_URL ?>/entrenador/api-rutina-ejercicio', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': window.CSRF || ''
      },
      body: JSON.stringify({
        accion: 'editar',
        ejercicio_id: ejId,
        series: formValues.newSeries,
        repeticiones: formValues.newReps,
        rir: formValues.newRir,
        tipo_implemento: formValues.newImp,
        csrf_token: window.CSRF || ''
      })
    });
    const resData = await resp.json();
    if (!resData.ok) {
      throw new Error(resData.msg || 'No se pudo actualizar el ejercicio');
    }

    actualizarEjercicioEnCache(clienteId, ejId, {
      series_total: formValues.newSeries,
      repeticiones: formValues.newReps,
      rir: formValues.newRir,
      tipo_implemento: formValues.newImp,
      equipamiento: resData.ejercicio?.equipamiento || formValues.newImp
    });

    Swal.fire({
      toast: true,
      position: 'top-end',
      icon: 'success',
      title: 'Ejercicio actualizado',
      showConfirmButton: false,
      timer: 2000,
      background: '#141724',
      color: '#fff'
    });
  } catch (err) {
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: err.message,
      background: '#141724',
      color: '#fff'
    });
  }
}

async function ejecutarReemplazarEjercicio() {
  if (!currentExOpts) return;
  const { ejId, nombre, clienteId } = currentExOpts;
  cerrarOpcionesDrawer();

  if (!catalogoGlobalCache) {
    try {
      const res = await fetch('<?= APP_URL ?>/entrenador/api-catalogo-list');
      const catData = await res.json();
      if (catData.ok && Array.isArray(catData.extra || catData.data || catData.catalogos || catData.ejercicios)) {
        catalogoGlobalCache = catData.extra || catData.data || catData.catalogos || catData.ejercicios;
      } else {
        catalogoGlobalCache = [];
      }
    } catch (e) {
      catalogoGlobalCache = [];
    }
  }

  const optionsHtml = catalogoGlobalCache.map(c => 
    `<option value="${esc(c.nombre)}">${esc(c.nombre)} (${esc(c.grupo_muscular || 'General')})</option>`
  ).join('');

  const { value: nuevoNombre } = await Swal.fire({
    title: `<span style="font-size:1.1rem;font-weight:800;color:#fff;">Reemplazar Ejercicio</span>`,
    html: `
      <p style="font-size:0.84rem;color:#9ca3af;margin:0 0 12px;">Sustituyendo: <strong style="color:#fff">${esc(nombre)}</strong></p>
      ${optionsHtml ? `
        <label style="display:block; text-align:left; font-size:0.75rem; font-weight:700; color:#9ca3af; margin-bottom:4px; text-transform:uppercase;">Seleccionar del Catálogo</label>
        <select id="swalSelectCat" class="swal2-select" style="width:100%; margin:0 0 12px; box-sizing:border-box; height:42px; background:#1e2337; border:1px solid rgba(255,255,255,0.12); color:#fff; border-radius:10px;">
          <option value="">-- Elige un ejercicio del catálogo --</option>
          ${optionsHtml}
        </select>
        <div style="font-size:0.75rem; color:#6b7280; margin-bottom:8px; text-align:center;">— O escribe un nombre personalizado —</div>
      ` : ''}
      <label style="display:block; text-align:left; font-size:0.75rem; font-weight:700; color:#9ca3af; margin-bottom:4px; text-transform:uppercase;">Nombre del Nuevo Ejercicio</label>
      <input id="swalNuevoNombre" type="text" placeholder="Ej. Press banca inclinado" class="swal2-input" style="width:100%; margin:0; box-sizing:border-box; height:42px; background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.12); color:#fff; border-radius:10px;">
    `,
    background: '#141724',
    color: '#fff',
    showCancelButton: true,
    confirmButtonText: '<i class="ti ti-refresh"></i> Reemplazar',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#9BA8AB',
    cancelButtonColor: 'rgba(255,255,255,0.1)',
    didOpen: () => {
      const sel = document.getElementById('swalSelectCat');
      const inp = document.getElementById('swalNuevoNombre');
      if (sel && inp) {
        sel.addEventListener('change', () => {
          if (sel.value) inp.value = sel.value;
        });
      }
    },
    preConfirm: () => {
      const val = document.getElementById('swalNuevoNombre').value.trim();
      if (!val) {
        Swal.showValidationMessage('Debes seleccionar o escribir un ejercicio');
        return false;
      }
      return val;
    }
  });

  if (!nuevoNombre) return;

  try {
    const resp = await fetch('<?= APP_URL ?>/entrenador/api-rutina-ejercicio', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': window.CSRF || ''
      },
      body: JSON.stringify({
        accion: 'reemplazar',
        ejercicio_id: ejId,
        nuevo_nombre: nuevoNombre,
        csrf_token: window.CSRF || ''
      })
    });
    const resData = await resp.json();
    if (!resData.ok) throw new Error(resData.msg || 'No se pudo reemplazar el ejercicio');

    actualizarEjercicioEnCache(clienteId, ejId, {
      nombre: resData.ejercicio.nombre,
      grupo_muscular: resData.ejercicio.grupo_muscular,
      equipamiento: resData.ejercicio.equipamiento,
      tipo_implemento: resData.ejercicio.tipo_implemento
    });

    Swal.fire({
      toast: true,
      position: 'top-end',
      icon: 'success',
      title: 'Ejercicio reemplazado',
      showConfirmButton: false,
      timer: 2000,
      background: '#141724',
      color: '#fff'
    });
  } catch (err) {
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: err.message,
      background: '#141724',
      color: '#fff'
    });
  }
}

async function ejecutarEliminarEjercicio() {
  if (!currentExOpts) return;
  const { ejId, nombre, clienteId } = currentExOpts;
  cerrarOpcionesDrawer();

  const result = await Swal.fire({
    title: '¿Eliminar ejercicio?',
    text: `Se eliminará "${nombre}" de la rutina de esta sesión.`,
    icon: 'warning',
    background: '#141724',
    color: '#fff',
    showCancelButton: true,
    confirmButtonText: 'Sí, eliminar',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#ef4444',
    cancelButtonColor: 'rgba(255,255,255,0.1)'
  });

  if (!result.isConfirmed) return;

  try {
    const resp = await fetch('<?= APP_URL ?>/entrenador/api-rutina-ejercicio', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': window.CSRF || ''
      },
      body: JSON.stringify({
        accion: 'eliminar',
        ejercicio_id: ejId,
        csrf_token: window.CSRF || ''
      })
    });
    const resData = await resp.json();
    if (!resData.ok) throw new Error(resData.msg || 'No se pudo eliminar el ejercicio');

    eliminarEjercicioDeCache(clienteId, ejId);

    Swal.fire({
      toast: true,
      position: 'top-end',
      icon: 'success',
      title: 'Ejercicio eliminado',
      showConfirmButton: false,
      timer: 2000,
      background: '#141724',
      color: '#fff'
    });
  } catch (err) {
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: err.message,
      background: '#141724',
      color: '#fff'
    });
  }
}

function actualizarEjercicioEnCache(clienteId, ejId, camposNuevos) {
  const cacheKey = getRutinaCacheKey(clienteId, fechaGlobal, 0);
  if (!rutinaAtletaCache.has(cacheKey)) return;
  const data = rutinaAtletaCache.get(cacheKey);
  if (!data || !Array.isArray(data.ejercicios)) return;

  const target = data.ejercicios.find(e => parseInt(e.id || 0) === ejId);
  if (target) {
    Object.assign(target, camposNuevos);
    const numSets = parseInt(target.series_total || target.series || 1);
    const repsVal = target.repeticiones || '10';
    const rirVal = target.rir != null ? target.rir : 2;
    const prevSeries = Array.isArray(target.series_detalle) ? target.series_detalle : [];
    target.series_detalle = Array.from({ length: Math.max(1, numSets) }, (_, i) => {
      const prev = prevSeries[i] || {};
      return {
        numero: i + 1,
        tipo: prev.tipo || 'normal',
        reps: repsVal,
        peso: (prev.peso !== undefined && prev.peso !== null) ? prev.peso : null,
        rir: rirVal,
        completado: Boolean(prev.completado)
      };
    });

    if (typeof window.xpInvalidateSwApiCache === 'function') window.xpInvalidateSwApiCache();
    const drawer = document.getElementById(`drawer-pen-${clienteId}`) || document.getElementById(`drawer-comp-${clienteId}`);
    if (drawer) {
      const modo = drawer.id.includes('pen') ? 'pendiente' : 'completada';
      renderRutinaDrawer(drawer, data, modo);
    }
  }
}

function eliminarEjercicioDeCache(clienteId, ejId) {
  const cacheKey = getRutinaCacheKey(clienteId, fechaGlobal, 0);
  if (!rutinaAtletaCache.has(cacheKey)) return;
  const data = rutinaAtletaCache.get(cacheKey);
  if (!data || !Array.isArray(data.ejercicios)) return;

  data.ejercicios = data.ejercicios.filter(e => parseInt(e.id || 0) !== ejId);
  if (typeof window.xpInvalidateSwApiCache === 'function') window.xpInvalidateSwApiCache();
  asistActualizarResumenTarjeta(clienteId, data.ejercicios.length);
  const drawer = document.getElementById(`drawer-pen-${clienteId}`) || document.getElementById(`drawer-comp-${clienteId}`);
  if (drawer) {
    const modo = drawer.id.includes('pen') ? 'pendiente' : 'completada';
    renderRutinaDrawer(drawer, data, modo);
  }
}

function asistActualizarResumenTarjeta(cid, count) {
  const wrap = document.getElementById(`item-pen-${cid}`);
  if (!wrap) return;
  const sub = wrap.querySelector('.cd-card-sub');
  if (sub && sub.textContent.includes('Sin iniciar')) {
    sub.innerHTML = `Sin iniciar &nbsp;&middot;&nbsp; ${count} ejercicio${count !== 1 ? 's' : ''}`;
  }
}

/* ═══════════════════════════════════════════════════════════════════════
   EDITOR INLINE DE RUTINA EN ASISTENCIAS → RUTINAS (MISMA LÓGICA PERFIL)
   ═══════════════════════════════════════════════════════════════════════ */
const asistInlineEditStates = new Map();

async function asegurarCatalogoAsistencias() {
  if (Array.isArray(catalogoGlobalCache) && catalogoGlobalCache.length > 0) {
    return catalogoGlobalCache;
  }
  try {
    const res = await fetch('<?= APP_URL ?>/entrenador/api-catalogo-list');
    const d = await res.json();
    if (Array.isArray(d)) catalogoGlobalCache = d;
    else if (d && d.ok) catalogoGlobalCache = d.extra || d.data || d.catalogos || d.ejercicios || [];
    else catalogoGlobalCache = [];
  } catch (_) {
    catalogoGlobalCache = [];
  }
  return catalogoGlobalCache;
}

function asistInferImplemento(ex) {
  let impl = ex.tipo_implemento || null;
  let unit = ex.unidad_carga || 'kg';
  if (!impl) {
    const nomLower = (ex.nombre || '').toLowerCase();
    if (nomLower.includes('mancuerna') || nomLower.includes('dumbbell')) {
      impl = 'mancuerna'; unit = 'kg';
    } else if (nomLower.includes('polea') || nomLower.includes('cable') || nomLower.includes('maquina') || nomLower.includes('máquina') || nomLower.includes('prensa') || nomLower.includes('jalon') || nomLower.includes('jalón')) {
      impl = 'polea_maquina'; unit = (unit === 'placas') ? 'placas' : 'kg';
    } else if (nomLower.includes('dominada') || nomLower.includes('fondo') || nomLower.includes('flexion') || nomLower.includes('flexión') || nomLower.includes('push up') || nomLower.includes('pull up') || nomLower.includes('abdominal') || nomLower.includes('crunch') || nomLower.includes('plancha') || nomLower.includes('bodyweight')) {
      impl = 'sin_peso'; unit = 'ninguna';
    } else {
      impl = 'barra'; unit = 'kg';
    }
  }
  if (impl === 'sin_peso') unit = 'ninguna';
  return { impl, unit };
}

function asistSyncInputsAndRestsFromDom(drawerId) {
  const st = asistInlineEditStates.get(drawerId);
  const drawer = document.getElementById(drawerId);
  if (!st || !drawer) return;

  const cardioStepsWrap = drawer.querySelector('.asist-cardio-steps');
  if (cardioStepsWrap) {
    const lines = [];
    cardioStepsWrap.querySelectorAll('.asist-cardio-step-inp').forEach(inp => {
      const v = inp.value.trim();
      if (v) lines.push(v);
    });
    st.cardio_indicaciones = lines.join('\n');
  }

  drawer.querySelectorAll('.asist-inline-editor .ex-block').forEach(block => {
    const exIdx = parseInt(block.dataset.idx, 10);
    const ej = st.ejercicios[exIdx];
    if (!ej) return;

    const rows = block.querySelectorAll('.set-row');
    const sets = [];
    rows.forEach((r, sIdx) => {
      const badgeEl = r.querySelector('.set-badge');
      const wInp = r.querySelector('.set-input-weight');
      const rInp = r.querySelector('.set-input-reps');
      const rirInp = r.querySelector('.set-input-rir');
      const existing = (Array.isArray(ej.series_detalle) && ej.series_detalle[sIdx]) ? ej.series_detalle[sIdx] : {};
      const tipoVal = (badgeEl && badgeEl.dataset.type) ? badgeEl.dataset.type : (existing.tipo_serie || 'normal');
      const pesoVal = (wInp && wInp.value !== '' && !wInp.disabled) ? parseFloat(wInp.value) : null;
      const repsVal = (rInp && rInp.value !== '') ? rInp.value.trim() : '10';
      const rirVal  = (rirInp && rirInp.value !== '' && !rirInp.disabled) ? parseInt(rirInp.value, 10) : null;
      sets.push({
        numero: sIdx + 1,
        tipo_serie: tipoVal,
        peso: pesoVal,
        reps: repsVal,
        rir: rirVal,
        unidad: ej.unidad_carga || 'kg'
      });
    });

    ej.series_detalle = sets;
    ej.series = sets.length;
    ej.repeticiones = sets[0]?.reps || '10';
    ej.peso = sets[0]?.peso ?? null;
    ej.rir = block.classList.contains('rir-disabled') ? null : (sets[0]?.rir ?? 2);

    const body = block.querySelector('.sets-body');
    if (body) {
      const map = {};
      let curSet = 0;
      let firstRest = null;
      Array.from(body.children).forEach(ch => {
        if (ch.classList.contains('set-row')) {
          curSet++;
        } else if (ch.classList.contains('xp-rest-builder-row') && curSet >= 1) {
          const sec = Math.max(0, Math.min(3600, parseInt(ch.dataset.segundos || '0', 10) || 0));
          map[String(curSet)] = sec;
          if (firstRest === null && sec > 0) firstRest = sec;
        }
      });
      ej.descansos = map;
      ej.descanso = firstRest;
    }
  });
}

async function activarEdicionRutinaAsistencias(cid, rutId, drawerId) {
  const drawer = document.getElementById(drawerId);
  if (!drawer || !cid || !rutId) return;

  const buildEditStateFromData = (data) => {
    const safeRir = (val) => (val === null || val === undefined || val === '') ? null : (isNaN(parseInt(val, 10)) ? null : parseInt(val, 10));
    const ejerciciosEdit = (Array.isArray(data.ejercicios) ? data.ejercicios : []).map(e => {
      const rirFallback = e.rir_desmarcado ? null : safeRir(e.rir);
      const rawSets = (Array.isArray(e.series_detalle) && e.series_detalle.length > 0) ? e.series_detalle : (Array.isArray(e.series) ? e.series : []);
      let sets = rawSets.map((s, sIdx) => ({
        numero: s.numero || (sIdx + 1),
        tipo_serie: s.tipo_serie || s.tipo || 'normal',
        peso: (s.peso_objetivo != null && !isNaN(parseFloat(s.peso_objetivo)))
          ? parseFloat(s.peso_objetivo)
          : ((s.peso !== null && s.peso !== undefined && s.peso !== '' && !isNaN(parseFloat(s.peso))) ? parseFloat(s.peso) : null),
        reps: String(s.reps_objetivo || s.reps || e.repeticiones || '10'),
        rir: rirFallback === null ? null : (safeRir(s.rir_objetivo ?? s.rir) !== null ? safeRir(s.rir_objetivo ?? s.rir) : rirFallback),
        unidad: s.unidad || e.unidad_carga || 'kg'
      }));
      if (!sets.length) {
        const totalS = Math.max(1, parseInt(e.series_total || e.series || 3, 10));
        for (let i = 1; i <= totalS; i++) {
          sets.push({ numero: i, tipo_serie: 'normal', peso: null, reps: String(e.repeticiones || '10'), rir: rirFallback, unidad: e.unidad_carga || 'kg' });
        }
      }
      const normDesc = {};
      if (e.descansos && typeof e.descansos === 'object' && !Array.isArray(e.descansos)) {
        Object.entries(e.descansos).forEach(([k, v]) => {
          const sK = parseInt(k, 10);
          const sV = parseInt(v, 10);
          if (sK >= 1 && sV > 0) normDesc[String(sK)] = Math.min(3600, sV);
        });
      } else if (e.descanso_segundos && parseInt(e.descanso_segundos, 10) > 0 && sets.length > 0) {
        normDesc[String(sets.length)] = Math.min(3600, parseInt(e.descanso_segundos, 10));
      }
      return {
        id: e.id || 0,
        nombre: e.nombre || '',
        imagen_path: e.imagen_path || null,
        grupo_muscular: e.grupo_muscular || '',
        series: sets.length,
        repeticiones: e.repeticiones || '10',
        rir: rirFallback,
        peso: sets[0]?.peso ?? null,
        tipo_implemento: e.tipo_implemento || 'barra',
        unidad_carga: e.unidad_carga || 'kg',
        descanso: e.descanso_segundos || null,
        descansos: normDesc,
        series_detalle: sets
      };
    });

    asistInlineEditStates.set(drawerId, {
      cid: Number(cid),
      rutina_id: Number(data.rutina.id || rutId),
      modoTab: drawerId.includes('comp') ? 'completada' : 'pendiente',
      cardio_activo: data.rutina.cardio_activo ? 1 : 0,
      cardio_tiempo: data.rutina.cardio_tiempo ? parseInt(data.rutina.cardio_tiempo, 10) : 15,
      cardio_indicaciones: data.rutina.cardio_indicaciones || 'Trote a ritmo constante y controlado',
      ejercicios: ejerciciosEdit
    });
    renderEditorInlineAsistencias(drawerId);
  };

  // Apertura instantánea a 0ms si ya tenemos la rutina en caché y no es historial cerrado
  const cachedBase = rutinaAtletaCache.get(getRutinaCacheKey(cid, fechaGlobal, 0));
  if (
    cachedBase && cachedBase.ok && cachedBase.rutina &&
    Number(cachedBase.rutina.id) === Number(rutId) &&
    cachedBase.estado !== 'completado' &&
    Array.isArray(cachedBase.ejercicios) && cachedBase.ejercicios.length > 0
  ) {
    buildEditStateFromData(cachedBase);
    return;
  }

  const prevHtml = drawer.innerHTML;
  drawer.innerHTML = `<div style="padding:18px;text-align:center;color:#94a3b8;font-size:0.82rem;"><i class="ti ti-loader" style="display:inline-block;margin-right:6px;"></i>Cargando editor de rutina...</div>`;

  try {
    const res = await fetch(`<?= APP_URL ?>/entrenador/api-dia-detalle?cliente_id=${cid}&fecha=${encodeURIComponent(fechaGlobal)}&programada=1&rutina_id=${encodeURIComponent(rutId)}&_t=${Date.now()}`, { cache: 'no-store' });
    const data = await res.json();
    if (!data || !data.ok || !data.rutina) {
      throw new Error(data?.msg || 'No se pudo cargar la rutina programada.');
    }
    buildEditStateFromData(data);
  } catch (err) {
    drawer.innerHTML = prevHtml;
    if (typeof Swal !== 'undefined') {
      Swal.fire({ icon: 'error', title: 'Error', text: err.message || 'No se pudo iniciar la edición.', background: '#12121a', color: '#fff' });
    }
  }
}

function renderEditorInlineAsistencias(drawerId) {
  const drawer = document.getElementById(drawerId);
  const st = asistInlineEditStates.get(drawerId);
  if (!drawer || !st) return;

  const dEsc = esc(drawerId);
  const pasosLines = String(st.cardio_indicaciones || '').split(/\r?\n/).map(l => l.trim()).filter(Boolean);
  if (!pasosLines.length) pasosLines.push('Trote a ritmo constante y controlado');

  let html = `<div class="asist-inline-editor" data-drawer-id="${dEsc}">
    <div class="asist-ed-topbar">
      <button type="button" class="cr-cardio-toggle ${st.cardio_activo == 1 ? 'active' : ''}" onclick="asistToggleCardio('${dEsc}')">
        <i class="ti ti-run"></i><span>Cardio</span>
        <span class="cr-cardio-switch"><span class="cr-cardio-knob"></span></span>
      </button>
      <div class="asist-ed-actions">
        <button type="button" class="asist-ed-btn is-save" onclick="asistGuardarEdicion('${dEsc}')">
          <i class="ti ti-device-floppy"></i> Guardar cambios
        </button>
        <button type="button" class="asist-ed-btn" onclick="asistCancelarEdicion('${dEsc}')">
          <i class="ti ti-x"></i> Cancelar
        </button>
      </div>
    </div>

    <div class="asist-ed-cardio-panel" style="${st.cardio_activo == 1 ? 'display:block;' : 'display:none;'}">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
        <span style="font-size:0.8rem;font-weight:800;color:#fff;"><i class="ti ti-flame" style="color:#ef4444;"></i> Trote / Cardio (${st.cardio_tiempo || 15} min)</span>
        <div style="display:flex;gap:5px;flex-wrap:wrap;">
          ${[10,15,20,30,45].map(m => `<button type="button" class="asist-ed-cardio-pill ${Number(st.cardio_tiempo) === m ? 'active' : ''}" onclick="asistSetCardioMin('${dEsc}', ${m})">${m}m</button>`).join('')}
        </div>
      </div>
      <div class="asist-cardio-steps" style="display:flex;flex-direction:column;gap:5px;">
        ${pasosLines.map((p, pIdx) => `
          <div style="display:flex;align-items:center;gap:6px;background:rgba(0,0,0,0.25);padding:4px 8px;border-radius:8px;">
            <span style="font-size:0.7rem;font-weight:800;color:#ef4444;">${pIdx + 1}.</span>
            <input type="text" class="asist-cardio-step-inp" value="${esc(p)}" placeholder="Indicación de cardio..." style="flex:1;background:transparent;border:none;color:#fff;font-size:0.76rem;outline:none;">
          </div>
        `).join('')}
      </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:8px;">`;

  st.ejercicios.forEach((ej, idx) => {
    const impl = ej.tipo_implemento || 'barra';
    const hasRir = ej.rir !== null && ej.rir !== undefined;
    const sets = Array.isArray(ej.series_detalle) ? ej.series_detalle : [];
    const uEj = (ej.unidad_carga || 'kg').toLowerCase();
    let labelColWeight = 'PESO (KG)';
    if (impl === 'sin_peso' || uEj === 'ninguna') labelColWeight = 'SIN PESO';
    else if (uEj === 'placas') labelColWeight = 'PLACAS';
    else if (uEj === 'lbs') labelColWeight = (impl === 'mancuerna') ? 'LBS ×2' : 'PESO (LBS)';
    else if (impl === 'mancuerna') labelColWeight = 'KG ×2';

    const ejDescMap = (ej.descansos && typeof ej.descansos === 'object') ? ej.descansos : {};
    let workingNum = 0;
    let setRowsHtml = '';

    sets.forEach((s, sIdx) => {
      const wVal = (s.peso !== null && s.peso !== undefined && s.peso !== '') ? s.peso : '';
      const rVal = (s.reps !== null && s.reps !== undefined) ? s.reps : '';
      const rirVal = (hasRir && s.rir !== null && s.rir !== undefined) ? s.rir : '';
      const pPh = (impl === 'sin_peso' || uEj === 'ninguna') ? 'Sin peso' : (uEj === 'placas' ? 'Placas' : (uEj === 'lbs' ? 'Lbs' : 'Kg'));
      const tipoSerie = (s.tipo_serie || s.tipo || 'normal').toLowerCase();
      if (tipoSerie !== 'calentamiento') workingNum++;
      const badgeTxt = tipoSerie === 'calentamiento' ? 'W' : (tipoSerie === 'fallo' ? 'F' : (tipoSerie === 'drop' ? 'D' : String(workingNum || (sIdx + 1))));

      setRowsHtml += `
        <div class="set-row" data-serie-idx="${sIdx}">
          <button type="button" class="set-badge" data-type="${esc(tipoSerie)}" onclick="asistCambiarTipoSerie('${dEsc}', ${idx}, ${sIdx})" title="Cambiar tipo o eliminar serie">${badgeTxt}</button>
          <input type="number" step="${uEj === 'placas' ? '1' : '0.5'}" class="set-input set-input-weight" value="${wVal}" placeholder="${pPh}" ${impl === 'sin_peso' ? 'disabled' : ''}>
          <input type="text" class="set-input set-input-reps" value="${esc(rVal)}" placeholder="10">
          <input type="number" min="0" max="5" class="set-input set-input-rir" value="${rirVal}" placeholder="RIR" ${!hasRir ? 'disabled' : ''}>
        </div>`;

      const slotKey = String(sIdx + 1);
      if (Object.prototype.hasOwnProperty.call(ejDescMap, slotKey)) {
        const dSec = Math.max(0, Math.min(3600, parseInt(ejDescMap[slotKey], 10) || 0));
        const mmss = (typeof window.xpFormatRestMMSS === 'function') ? window.xpFormatRestMMSS(dSec) : '00:00';
        setRowsHtml += `
          <div class="xp-rest-builder-row" data-drawer-id="${dEsc}" data-ej-idx="${idx}" data-segundos="${dSec}" data-after-serie="${slotKey}" draggable="false">
            <span class="xp-rest-drag-handle" title="Arrastra entre series o hasta el final" aria-label="Mover descanso">
              <i class="ti ti-grip-vertical"></i>
            </span>
            <button type="button" class="xp-rest-time-box ${dSec === 0 ? 'is-zero' : ''}" onclick="asistAbrirWheelDescanso('${dEsc}', ${idx}, this.closest('.xp-rest-builder-row'))" title="Toca para elegir minutos y segundos">${mmss}</button>
            <button type="button" class="xp-rest-del-btn" onclick="asistEliminarDescanso('${dEsc}', ${idx}, this.closest('.xp-rest-builder-row'))" title="Quitar descanso"><i class="ti ti-x"></i></button>
          </div>`;
      }
    });

    const restCountEj = Object.keys(ejDescMap).length;
    const thumbSrc = ej.imagen_path
      ? (/^https?:\/\//i.test(String(ej.imagen_path)) ? String(ej.imagen_path) : `<?= APP_URL ?>/${String(ej.imagen_path)}`)
      : '';
    const thumbHtml = thumbSrc
      ? `<img src="${esc(thumbSrc)}" alt="${esc(ej.nombre)}" style="width:100%;height:100%;object-fit:cover;border-radius:50%;" loading="lazy">`
      : '<i class="ti ti-barbell"></i>';

    html += `
      <div class="ex-block ${!hasRir ? 'rir-disabled' : ''}" data-idx="${idx}">
        <div class="ex-block-head">
          <div class="ex-thumb">${thumbHtml}</div>
          <div class="ex-name">${esc(ej.nombre)}</div>
          <button type="button" class="ex-btn-dots" onclick="asistOpcionesEjercicioInline('${dEsc}', ${idx})" title="Reemplazar o eliminar ejercicio">
            <i class="ti ti-dots-vertical"></i>
          </button>
        </div>

        <div class="ex-impl-toolbar">
          <div class="ex-impl-chips">
            <button type="button" class="impl-chip ${impl === 'mancuerna' ? 'active' : ''}" data-impl="mancuerna" onclick="asistCambiarImpl('${dEsc}', ${idx}, 'mancuerna')"><i class="ti ti-barbell"></i> Mancuernas (×2)</button>
            <button type="button" class="impl-chip ${impl === 'barra' ? 'active' : ''}" data-impl="barra" onclick="asistCambiarImpl('${dEsc}', ${idx}, 'barra')"><i class="ti ti-barbell-off"></i> Barra / Libre</button>
            <button type="button" class="impl-chip ${impl === 'polea_maquina' ? 'active' : ''}" data-impl="polea_maquina" onclick="asistCambiarImpl('${dEsc}', ${idx}, 'polea_maquina')"><i class="ti ti-circuit-switch-open"></i> Polea / Máq</button>
            <button type="button" class="impl-chip ${impl === 'sin_peso' ? 'active' : ''}" data-impl="sin_peso" onclick="asistCambiarImpl('${dEsc}', ${idx}, 'sin_peso')"><i class="ti ti-user-check"></i> Sin peso</button>
          </div>
          <div class="ex-unit-toggle" style="${impl !== 'sin_peso' ? 'display:flex;' : 'display:none;'}">
            <span class="unit-toggle-text">Unidad</span>
            <div class="unit-pills-group">
              <button type="button" class="unit-pill-btn ${uEj === 'kg' ? 'active' : ''}" onclick="asistCambiarUnidad('${dEsc}', ${idx}, 'kg')">KG</button>
              <button type="button" class="unit-pill-btn ${uEj === 'lbs' ? 'active' : ''}" onclick="asistCambiarUnidad('${dEsc}', ${idx}, 'lbs')">LBS</button>
              <button type="button" class="unit-pill-btn ${uEj === 'placas' ? 'active' : ''}" style="${impl === 'polea_maquina' ? '' : 'display:none;'}" onclick="asistCambiarUnidad('${dEsc}', ${idx}, 'placas')">Placas</button>
            </div>
          </div>
        </div>

        <div class="ex-rest-row" onclick="asistAgregarDescanso('${dEsc}', ${idx})" role="button" tabindex="0">
          <i class="ti ti-clock-plus"></i>
          <span>Descanso <strong>${restCountEj > 0 ? `+ Agregar (${restCountEj}/${sets.length})` : '+ Agregar'}</strong></span>
        </div>

        <div class="set-cols">
          <div class="set-col-label">SERIE</div>
          <div class="set-col-label">${labelColWeight}</div>
          <div class="set-col-label">REPS</div>
          <div class="set-col-label rir-toggle-header" onclick="asistToggleRir('${dEsc}', ${idx})" title="Activar / Desactivar RIR">
            RIR <span class="rir-status-pill">${hasRir ? 'ON' : 'OFF'}</span>
          </div>
        </div>

        <div class="sets-body" data-ej-idx="${idx}">${setRowsHtml}</div>

        <button type="button" class="btn-add-set" onclick="asistAgregarSerie('${dEsc}', ${idx})">
          <i class="ti ti-plus"></i> Agregar Serie
        </button>
      </div>`;
  });

  html += `</div>
    <div style="display:flex;flex-direction:column;gap:8px;margin-top:4px;">
      <button type="button" class="btn-add-set" style="width:100%;margin:0;min-height:42px;" onclick="asistAgregarEjercicioCatalogo('${dEsc}')">
        <i class="ti ti-circle-plus"></i> + Agregar Ejercicio a la Rutina
      </button>
      <button type="button" class="asist-ed-btn is-save" style="width:100%;justify-content:center;min-height:42px;font-size:0.84rem;" onclick="asistGuardarEdicion('${dEsc}')">
        <i class="ti ti-device-floppy"></i> Guardar Rutina Actualizada
      </button>
    </div>
  </div>`;

  drawer.innerHTML = html;
  if (typeof window.xpBindRestRowDrag === 'function') {
    drawer.querySelectorAll('.xp-rest-builder-row').forEach(rEl => {
      window.xpBindRestRowDrag(rEl, () => asistSyncInputsAndRestsFromDom(drawerId));
    });
  }
}

function asistToggleCardio(drawerId) {
  asistSyncInputsAndRestsFromDom(drawerId);
  const st = asistInlineEditStates.get(drawerId);
  if (!st) return;
  st.cardio_activo = st.cardio_activo == 1 ? 0 : 1;
  renderEditorInlineAsistencias(drawerId);
}

function asistSetCardioMin(drawerId, mins) {
  asistSyncInputsAndRestsFromDom(drawerId);
  const st = asistInlineEditStates.get(drawerId);
  if (!st) return;
  st.cardio_tiempo = mins;
  renderEditorInlineAsistencias(drawerId);
}

function asistCambiarImpl(drawerId, idx, nuevoImpl) {
  asistSyncInputsAndRestsFromDom(drawerId);
  const st = asistInlineEditStates.get(drawerId);
  if (!st || !st.ejercicios[idx]) return;
  const ej = st.ejercicios[idx];
  ej.tipo_implemento = nuevoImpl;
  if (nuevoImpl === 'sin_peso') {
    ej.unidad_carga = 'ninguna';
    ej.series_detalle.forEach(s => { s.peso = null; s.unidad = 'ninguna'; });
  } else if (ej.unidad_carga === 'ninguna' || (ej.unidad_carga === 'placas' && nuevoImpl !== 'polea_maquina')) {
    ej.unidad_carga = 'kg';
    ej.series_detalle.forEach(s => { s.unidad = 'kg'; });
  }
  renderEditorInlineAsistencias(drawerId);
}

function asistCambiarUnidad(drawerId, idx, nuevaU) {
  asistSyncInputsAndRestsFromDom(drawerId);
  const st = asistInlineEditStates.get(drawerId);
  if (!st || !st.ejercicios[idx]) return;
  st.ejercicios[idx].unidad_carga = nuevaU;
  st.ejercicios[idx].series_detalle.forEach(s => { s.unidad = nuevaU; });
  renderEditorInlineAsistencias(drawerId);
}

function asistToggleRir(drawerId, idx) {
  asistSyncInputsAndRestsFromDom(drawerId);
  const st = asistInlineEditStates.get(drawerId);
  if (!st || !st.ejercicios[idx]) return;
  const ej = st.ejercicios[idx];
  if (ej.rir !== null && ej.rir !== undefined) {
    ej.rir = null;
    ej.series_detalle.forEach(s => { s.rir = null; });
  } else {
    ej.rir = 2;
    ej.series_detalle.forEach(s => { s.rir = 2; });
  }
  renderEditorInlineAsistencias(drawerId);
}

function asistAgregarSerie(drawerId, idx) {
  asistSyncInputsAndRestsFromDom(drawerId);
  const st = asistInlineEditStates.get(drawerId);
  if (!st || !st.ejercicios[idx]) return;
  const ej = st.ejercicios[idx];
  const last = ej.series_detalle[ej.series_detalle.length - 1] || {};
  ej.series_detalle.push({
    numero: ej.series_detalle.length + 1,
    tipo_serie: 'normal',
    peso: last.peso ?? ej.peso ?? null,
    reps: last.reps || ej.repeticiones || '10',
    rir: last.rir !== undefined ? last.rir : ej.rir,
    unidad: ej.unidad_carga || 'kg'
  });
  ej.series = ej.series_detalle.length;
  renderEditorInlineAsistencias(drawerId);
}

function asistAgregarDescanso(drawerId, idx) {
  asistSyncInputsAndRestsFromDom(drawerId);
  const st = asistInlineEditStates.get(drawerId);
  if (!st || !st.ejercicios[idx]) return;
  const ej = st.ejercicios[idx];
  const setsLen = ej.series_detalle.length;
  if (setsLen < 1) return;
  if (!ej.descansos || typeof ej.descansos !== 'object') ej.descansos = {};
  if (Object.keys(ej.descansos).length >= setsLen) return;
  for (let s = setsLen; s >= 1; s--) {
    if (!Object.prototype.hasOwnProperty.call(ej.descansos, String(s))) {
      ej.descansos[String(s)] = 0;
      break;
    }
  }
  renderEditorInlineAsistencias(drawerId);
}

function asistAbrirWheelDescanso(drawerId, idx, restRowEl) {
  if (!restRowEl || typeof window.xpOpenRestWheelModal !== 'function') return;
  const curSec = parseInt(restRowEl.dataset.segundos || '0', 10) || 0;
  window.xpOpenRestWheelModal(curSec, (newSec, mmss) => {
    restRowEl.dataset.segundos = String(newSec);
    const btn = restRowEl.querySelector('.xp-rest-time-box');
    if (btn) {
      btn.textContent = mmss;
      btn.classList.toggle('is-zero', newSec === 0);
    }
    asistSyncInputsAndRestsFromDom(drawerId);
  });
}

function asistEliminarDescanso(drawerId, idx, restRowEl) {
  if (!restRowEl) return;
  restRowEl.remove();
  asistSyncInputsAndRestsFromDom(drawerId);
  renderEditorInlineAsistencias(drawerId);
}

async function asistCambiarTipoSerie(drawerId, idx, sIdx) {
  asistSyncInputsAndRestsFromDom(drawerId);
  const st = asistInlineEditStates.get(drawerId);
  if (!st || !st.ejercicios[idx] || !st.ejercicios[idx].series_detalle[sIdx]) return;
  const ej = st.ejercicios[idx];

  await Swal.fire({
    title: `Serie ${sIdx + 1}`,
    showCancelButton: true,
    cancelButtonText: 'Cerrar',
    showConfirmButton: false,
    background: '#12121a',
    color: '#fff',
    html: `
      <div style="display:flex;flex-direction:column;gap:7px;margin-top:10px;text-align:left;">
        <button type="button" class="asist-ed-btn" style="width:100%;justify-content:flex-start;padding:9px 12px;" onclick="window._asistSerieAct='calentamiento';Swal.close();"><strong style="color:#fbbf24;width:22px;">W</strong> Calentamiento</button>
        <button type="button" class="asist-ed-btn" style="width:100%;justify-content:flex-start;padding:9px 12px;" onclick="window._asistSerieAct='normal';Swal.close();"><strong style="color:#CCD0CF;width:22px;">1</strong> Serie Normal</button>
        <button type="button" class="asist-ed-btn" style="width:100%;justify-content:flex-start;padding:9px 12px;" onclick="window._asistSerieAct='fallo';Swal.close();"><strong style="color:#f87171;width:22px;">F</strong> Al Fallo</button>
        <button type="button" class="asist-ed-btn" style="width:100%;justify-content:flex-start;padding:9px 12px;" onclick="window._asistSerieAct='drop';Swal.close();"><strong style="color:#60a5fa;width:22px;">D</strong> Drop Set</button>
        ${ej.series_detalle.length > 1 ? `<button type="button" class="asist-ed-btn" style="width:100%;justify-content:flex-start;padding:9px 12px;color:#f87171;border-color:rgba(239,68,68,0.35);" onclick="window._asistSerieAct='eliminar';Swal.close();"><i class="ti ti-trash"></i> Eliminar esta serie</button>` : ''}
      </div>`
  });

  const act = window._asistSerieAct;
  window._asistSerieAct = null;
  if (!act) return;
  if (act === 'eliminar') {
    if (ej.series_detalle.length <= 1) return;
    ej.series_detalle.splice(sIdx, 1);
    ej.series_detalle.forEach((s, i) => { s.numero = i + 1; });
    ej.series = ej.series_detalle.length;
    if (ej.descansos) {
      const nextD = {};
      Object.entries(ej.descansos).forEach(([k, v]) => {
        const sk = parseInt(k, 10);
        if (sk >= 1 && sk <= ej.series) nextD[String(sk)] = v;
      });
      ej.descansos = nextD;
    }
  } else {
    ej.series_detalle[sIdx].tipo_serie = act;
  }
  renderEditorInlineAsistencias(drawerId);
}

async function asistOpcionesEjercicioInline(drawerId, idx) {
  asistSyncInputsAndRestsFromDom(drawerId);
  const st = asistInlineEditStates.get(drawerId);
  if (!st || !st.ejercicios[idx]) return;
  const ej = st.ejercicios[idx];

  await Swal.fire({
    title: esc(ej.nombre),
    showCancelButton: true,
    cancelButtonText: 'Cancelar',
    showConfirmButton: false,
    background: '#12121a',
    color: '#fff',
    html: `
      <div style="display:flex;flex-direction:column;gap:8px;margin-top:12px;">
        <button type="button" class="asist-ed-btn" style="width:100%;justify-content:flex-start;padding:10px 14px;" onclick="window._asistEjAct='reemplazar';Swal.close();">
          <i class="ti ti-replace" style="color:#38bdf8;"></i> Reemplazar por otro ejercicio
        </button>
        <button type="button" class="asist-ed-btn" style="width:100%;justify-content:flex-start;padding:10px 14px;color:#f87171;border-color:rgba(239,68,68,0.35);" onclick="window._asistEjAct='eliminar';Swal.close();">
          <i class="ti ti-trash"></i> Eliminar ejercicio de la rutina
        </button>
      </div>`
  });

  const act = window._asistEjAct;
  window._asistEjAct = null;
  if (act === 'eliminar') {
    st.ejercicios.splice(idx, 1);
    renderEditorInlineAsistencias(drawerId);
  } else if (act === 'reemplazar') {
    await asistAbrirSelectorCatalogoModal(drawerId, idx);
  }
}

async function asistAgregarEjercicioCatalogo(drawerId) {
  asistSyncInputsAndRestsFromDom(drawerId);
  await asistAbrirSelectorCatalogoModal(drawerId, null);
}

async function asistAbrirSelectorCatalogoModal(drawerId, replaceIdx) {
  const st = asistInlineEditStates.get(drawerId);
  if (!st) return;
  const cat = await asegurarCatalogoAsistencias();

  const { value: chosen } = await Swal.fire({
    title: replaceIdx !== null ? 'Reemplazar Ejercicio' : 'Agregar Ejercicio',
    background: '#12121a',
    color: '#fff',
    showCancelButton: true,
    confirmButtonText: replaceIdx !== null ? 'Reemplazar' : 'Agregar',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#9BA8AB',
    html: `
      <input id="asistCatFilter" type="search" placeholder="Buscar ejercicio en catálogo..." style="width:100%;height:40px;padding:0 12px;margin-bottom:10px;border-radius:10px;border:1px solid rgba(255,255,255,0.14);background:rgba(255,255,255,0.06);color:#fff;outline:none;">
      <div id="asistCatList" style="max-height:240px;overflow-y:auto;display:flex;flex-direction:column;gap:5px;text-align:left;"></div>
      <input id="asistCatCustom" type="text" placeholder="O escribe un nombre personalizado..." style="width:100%;height:38px;padding:0 12px;margin-top:10px;border-radius:10px;border:1px solid rgba(255,255,255,0.12);background:rgba(255,255,255,0.04);color:#fff;outline:none;font-size:0.82rem;">
    `,
    didOpen: () => {
      const listEl = document.getElementById('asistCatList');
      const filterInp = document.getElementById('asistCatFilter');
      const customInp = document.getElementById('asistCatCustom');
      window._asistPickedCat = null;

      const renderItems = (q) => {
        const normQ = (q || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
        const filtered = cat.filter(c => {
          if (!normQ) return true;
          const n = String(c.nombre || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
          const g = String(c.grupo_muscular || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
          return n.includes(normQ) || g.includes(normQ);
        }).slice(0, 60);

        listEl.innerHTML = filtered.length
          ? filtered.map((c, i) => `
              <button type="button" data-cidx="${i}" class="asist-cat-opt" style="display:flex;align-items:center;justify-content:space-between;padding:8px 10px;border-radius:9px;border:1px solid rgba(255,255,255,0.08);background:rgba(255,255,255,0.03);color:#e2e8f0;font-size:0.82rem;font-weight:700;cursor:pointer;text-align:left;">
                <span>${esc(c.nombre)}</span>
                <small style="color:#94a3b8;font-weight:600;">${esc(c.grupo_muscular || '')}</small>
              </button>`).join('')
          : '<div style="padding:14px;text-align:center;color:#64748b;font-size:0.8rem;">Sin coincidencias en catálogo</div>';

        listEl.querySelectorAll('.asist-cat-opt').forEach((btn, bIdx) => {
          btn.addEventListener('click', () => {
            window._asistPickedCat = filtered[bIdx];
            if (customInp) customInp.value = filtered[bIdx].nombre;
            listEl.querySelectorAll('.asist-cat-opt').forEach(b => {
              b.style.borderColor = 'rgba(255,255,255,0.08)';
              b.style.background = 'rgba(255,255,255,0.03)';
            });
            btn.style.borderColor = '#9BA8AB';
            btn.style.background = 'rgba(155, 168, 171, 0.2)';
          });
        });
      };

      renderItems('');
      filterInp?.addEventListener('input', () => renderItems(filterInp.value));
    },
    preConfirm: () => {
      const customVal = document.getElementById('asistCatCustom')?.value.trim() || '';
      if (window._asistPickedCat && (!customVal || customVal === window._asistPickedCat.nombre)) {
        return window._asistPickedCat;
      }
      if (!customVal) {
        Swal.showValidationMessage('Selecciona o escribe un ejercicio');
        return false;
      }
      return { nombre: customVal, imagen_path: null, tipo_implemento: null, unidad_carga: null };
    }
  });

  if (!chosen) return;
  const { impl, unit } = asistInferImplemento(chosen);

  if (replaceIdx !== null && st.ejercicios[replaceIdx]) {
    const t = st.ejercicios[replaceIdx];
    t.nombre = chosen.nombre;
    t.imagen_path = chosen.imagen_path || null;
    t.tipo_implemento = impl;
    t.unidad_carga = unit;
  } else {
    st.ejercicios.push({
      id: 0,
      nombre: chosen.nombre,
      imagen_path: chosen.imagen_path || null,
      series: 3,
      repeticiones: '10',
      rir: 2,
      peso: null,
      tipo_implemento: impl,
      unidad_carga: unit,
      descanso: null,
      descansos: {},
      series_detalle: [1, 2, 3].map(n => ({ numero: n, tipo_serie: 'normal', peso: null, reps: '10', rir: 2, unidad: unit }))
    });
  }
  renderEditorInlineAsistencias(drawerId);
}

async function asistCancelarEdicion(drawerId) {
  const st = asistInlineEditStates.get(drawerId);
  asistInlineEditStates.delete(drawerId);
  const drawer = document.getElementById(drawerId);
  if (!drawer || !st) return;
  try {
    const res = await fetch(`<?= APP_URL ?>/entrenador/api-dia-detalle?cliente_id=${st.cid}&fecha=${encodeURIComponent(fechaGlobal)}&_t=${Date.now()}`, { cache: 'no-store' });
    const d = await res.json();
    rutinaAtletaCache.set(getRutinaCacheKey(st.cid, fechaGlobal, 0), d);
    renderRutinaDrawer(drawer, d, st.modoTab);
  } catch (_) {}
}

async function asistGuardarEdicion(drawerId) {
  asistSyncInputsAndRestsFromDom(drawerId);
  const st = asistInlineEditStates.get(drawerId);
  const drawer = document.getElementById(drawerId);
  if (!st || !drawer) return;

  if (!st.ejercicios.length) {
    Swal.fire({ icon: 'warning', title: 'Rutina vacía', text: 'Agrega al menos un ejercicio antes de guardar.', background: '#12121a', color: '#fff' });
    return;
  }

  const baseKey = getRutinaCacheKey(st.cid, fechaGlobal, 0);
  const prevCached = rutinaAtletaCache.get(baseKey);
  const prevEjMap = new Map();
  if (prevCached && Array.isArray(prevCached.ejercicios)) {
    prevCached.ejercicios.forEach(e => {
      if (e && e.id) prevEjMap.set(Number(e.id), e);
    });
  }

  // Construcción inmediata 0ms (Optimistic UI) antes de enviar la petición HTTP
  const optimisticData = {
    ok: true,
    modo: (prevCached && prevCached.modo) ? prevCached.modo : 'hoy',
    estado: (prevCached && prevCached.estado) ? prevCached.estado : 'pendiente',
    cliente_id: st.cid,
    notas: (prevCached && prevCached.notas) ? prevCached.notas : '',
    solicitud_pendiente: (prevCached && prevCached.solicitud_pendiente) ? prevCached.solicitud_pendiente : null,
    rutina: {
      id: st.rutina_id,
      nombre: (prevCached && prevCached.rutina && prevCached.rutina.nombre) ? prevCached.rutina.nombre : 'Rutina',
      cardio_activo: st.cardio_activo,
      cardio_tiempo: st.cardio_activo == 1 ? (st.cardio_tiempo || 15) : null,
      cardio_indicaciones: st.cardio_activo == 1 ? (st.cardio_indicaciones || '') : ''
    },
    ejercicios: st.ejercicios.map((e, index) => {
      const oldEj = e.id ? prevEjMap.get(Number(e.id)) : null;
      const oldSets = (oldEj && Array.isArray(oldEj.series_detalle)) ? oldEj.series_detalle : [];
      const hasRir = e.rir !== null && e.rir !== undefined;
      return {
        id: e.id || 0,
        rutina_id: st.rutina_id,
        nombre: e.nombre,
        imagen_path: e.imagen_path || (oldEj ? oldEj.imagen_path : null),
        grupo_muscular: e.grupo_muscular || (oldEj ? oldEj.grupo_muscular : 'General') || 'General',
        equipamiento: oldEj ? oldEj.equipamiento : '',
        series: e.series,
        series_total: e.series,
        repeticiones: e.repeticiones,
        rir: e.rir,
        rir_desmarcado: !hasRir,
        peso: e.peso,
        peso_objetivo: e.peso,
        tipo_implemento: e.tipo_implemento || 'barra',
        unidad_carga: e.unidad_carga || 'kg',
        descanso_segundos: e.descanso || null,
        descansos: (e.descansos && typeof e.descansos === 'object') ? e.descansos : {},
        orden: index + 1,
        series_detalle: (Array.isArray(e.series_detalle) ? e.series_detalle : []).map((s, sIdx) => {
          const oldSet = oldSets[sIdx] || {};
          return {
            numero: s.numero || (sIdx + 1),
            tipo: s.tipo_serie || 'normal',
            tipo_serie: s.tipo_serie || 'normal',
            peso: (s.peso !== null && s.peso !== undefined && s.peso !== '') ? s.peso : null,
            peso_objetivo: (s.peso !== null && s.peso !== undefined && s.peso !== '') ? s.peso : null,
            reps: s.reps || e.repeticiones || '10',
            reps_objetivo: s.reps || e.repeticiones || '10',
            rir: hasRir ? s.rir : null,
            rir_objetivo: hasRir ? s.rir : null,
            rir_realizado: oldSet.rir_realizado ?? null,
            unidad: e.unidad_carga || 'kg',
            completado: Boolean(oldSet.completado)
          };
        })
      };
    })
  };

  asistInlineEditStates.delete(drawerId);
  rutinaAtletaCache.set(baseKey, optimisticData);
  renderRutinaDrawer(drawer, optimisticData, st.modoTab);
  asistActualizarResumenTarjeta(st.cid, st.ejercicios.length);

  try {
    const payload = {
      csrf_token: window.CSRF || '',
      rutina_id: st.rutina_id,
      cliente_id: st.cid,
      fecha: fechaGlobal,
      cardio_activo: st.cardio_activo,
      cardio_tiempo: st.cardio_activo == 1 ? (st.cardio_tiempo || 15) : null,
      cardio_indicaciones: st.cardio_activo == 1 ? (st.cardio_indicaciones || '') : null,
      ejercicios: st.ejercicios.map((e, index) => ({
        id: e.id || 0,
        nombre: e.nombre,
        series: e.series,
        repeticiones: e.repeticiones,
        rir: e.rir,
        rir_desmarcado: (e.rir === null || e.rir === undefined),
        peso: e.peso,
        tipo_implemento: e.tipo_implemento || 'barra',
        unidad_carga: e.unidad_carga || 'kg',
        descanso_segundos: e.descanso || null,
        descansos: (e.descansos && typeof e.descansos === 'object') ? e.descansos : {},
        orden: index + 1,
        series_detalle: (Array.isArray(e.series_detalle) ? e.series_detalle : []).map((s, sIdx) => ({
          numero_serie: s.numero || (sIdx + 1),
          tipo_serie: s.tipo_serie || 'normal',
          peso: (s.peso !== null && s.peso !== undefined && s.peso !== '' && !isNaN(parseFloat(s.peso))) ? parseFloat(s.peso) : null,
          reps: (s.reps !== null && s.reps !== undefined && s.reps !== '') ? String(s.reps).trim() : (e.repeticiones || '10'),
          rir: (s.rir !== null && s.rir !== undefined && s.rir !== '' && !isNaN(parseInt(s.rir, 10))) ? parseInt(s.rir, 10) : null
        }))
      }))
    };

    const res = await fetch('<?= APP_URL ?>/entrenador/api-actualizar-rutina-completa', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': window.CSRF || '',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!data || !data.ok) throw new Error(data?.msg || 'No se pudo actualizar la rutina.');

    rutinaAtletaCache.delete(`${st.cid}_${fechaGlobal}_1`);
    rutinaAtletaCache.delete(`${st.cid}_${fechaGlobal}`);
    if (typeof window.xpInvalidateSwApiCache === 'function') window.xpInvalidateSwApiCache();

    // Si hay algún ejercicio abierto, conservarlo abierto al sincronizar con la respuesta real del backend
    const expandedNames = new Set(
      Array.from(drawer.querySelectorAll('.cdd-ejercicio-card:not(.is-collapsed) .cdd-ej-nombre'))
        .map(el => el.textContent.trim())
    );

    if (data.detalle && data.detalle.ok) {
      data.detalle.cliente_id = st.cid;
      rutinaAtletaCache.set(baseKey, data.detalle);
      renderRutinaDrawer(drawer, data.detalle, st.modoTab);
      if (expandedNames.size > 0) {
        drawer.querySelectorAll('.cdd-ejercicio-card').forEach(card => {
          const nomEl = card.querySelector('.cdd-ej-nombre');
          if (nomEl && expandedNames.has(nomEl.textContent.trim())) {
            card.classList.remove('is-collapsed');
          }
        });
      }
      if (Array.isArray(data.detalle.ejercicios)) {
        asistActualizarResumenTarjeta(st.cid, data.detalle.ejercicios.length);
      }
    }

    if (typeof Xp !== 'undefined' && typeof Xp.toast === 'function') {
      Xp.toast('success', 'Rutina actualizada');
    } else if (typeof window.mostrarToast === 'function') {
      window.mostrarToast('Rutina actualizada');
    }
  } catch (err) {
    if (prevCached) rutinaAtletaCache.set(baseKey, prevCached);
    else rutinaAtletaCache.delete(baseKey);
    asistInlineEditStates.set(drawerId, st);
    renderEditorInlineAsistencias(drawerId);
    Swal.fire({
      icon: 'error',
      title: 'Error',
      text: err.message || 'No se pudo guardar la rutina.',
      background: '#12121a',
      color: '#fff'
    });
  }
}
</script>

<!-- ════ BOTTOM SHEET: Opciones Ejercicio (Drawer) ════ -->
<div class="cdd-bs-overlay" id="overlayExDrawer" onclick="cerrarOpcionesDrawer()"></div>
<div class="cdd-bs-sheet" id="sheetExDrawer" role="dialog" aria-modal="true" aria-label="Opciones del ejercicio">
  <div class="cdd-bs-handle"></div>
  <div class="cdd-bs-title" id="sheetExDrawerTitle">Opciones del Ejercicio</div>
  
  <div class="cdd-bs-item" onclick="ejecutarEditarParametros()" role="button" tabindex="0">
    <i class="ti ti-adjustments" aria-hidden="true"></i>
    <div>
      <div style="font-weight:700">Editar Series, Repeticiones y RIR</div>
      <div style="font-size:.75rem;color:rgba(255,255,255,0.45);margin-top:1px">Modificar parámetros de entrenamiento</div>
    </div>
  </div>

  <div class="cdd-bs-item" onclick="ejecutarReemplazarEjercicio()" role="button" tabindex="0">
    <i class="ti ti-refresh" aria-hidden="true"></i>
    <div>
      <div style="font-weight:700">Reemplazar Ejercicio</div>
      <div style="font-size:.75rem;color:rgba(255,255,255,0.45);margin-top:1px">Cambiar por otro ejercicio del catálogo</div>
    </div>
  </div>

  <div class="cdd-bs-item danger" onclick="ejecutarEliminarEjercicio()" role="button" tabindex="0">
    <i class="ti ti-trash" aria-hidden="true"></i>
    <div>
      <div style="font-weight:700">Eliminar de la Rutina</div>
      <div style="font-size:.75rem;color:#f87171;margin-top:1px">Quitar ejercicio de la sesión</div>
    </div>
  </div>
</div>


<!-- ════ MODAL BENTO UI: Detalle Ejercicio (Media Carrusel + Indicaciones & Configuración) ════ -->
<div class="cdd-modal-backdrop" id="modalBackdropEjercicioAsistencias" onclick="cerrarModalEjercicioAsistencias()"></div>
<div class="cdd-modal-container" id="modalEjercicioAsistencias" role="dialog" aria-modal="true" aria-labelledby="modalEjTitulo">
  <div class="cdd-modal-header">
    <div class="cdd-modal-title-wrap">
      <span class="cdd-modal-badge" id="modalEjBadge">EJERCICIO</span>
      <h3 class="cdd-modal-title" id="modalEjTitulo">Detalle del Ejercicio</h3>
    </div>
    <button type="button" class="cdd-modal-close" onclick="cerrarModalEjercicioAsistencias()" aria-label="Cerrar">
      <i class="ti ti-x"></i>
    </button>
  </div>
  
  <div class="cdd-modal-body">
    <!-- MITAD SUPERIOR (48%): Carrusel de Medios con Touch Swipe -->
    <div class="cdd-modal-media-section" id="modalMediaSection">
      <div class="cdd-carousel-wrapper" id="modalCarouselWrapper">
        <div class="cdd-carousel-track" id="modalCarouselTrack"></div>
        <button type="button" class="cdd-carousel-arrow prev" id="btnCarouselPrev" onclick="moverCarrusel(-1)" aria-label="Anterior">
          <i class="ti ti-chevron-left"></i>
        </button>
        <button type="button" class="cdd-carousel-arrow next" id="btnCarouselNext" onclick="moverCarrusel(1)" aria-label="Siguiente">
          <i class="ti ti-chevron-right"></i>
        </button>
        <div class="cdd-carousel-dots" id="modalCarouselDots"></div>
      </div>
    </div>

    <!-- MITAD INFERIOR (52%): Pestañas Indicaciones & Configuración con Touch Swipe -->
    <div class="cdd-modal-info-section" id="modalInfoSection">
      <div class="cdd-modal-tabs" role="tablist">
        <button type="button" class="cdd-modal-tab-btn is-active" id="tabBtnIndicaciones" onclick="setModalTab('indicaciones')" role="tab" aria-selected="true">
          <i class="ti ti-notes"></i>
          <span>Indicaciones</span>
        </button>
        <button type="button" class="cdd-modal-tab-btn" id="tabBtnConfiguracion" onclick="setModalTab('configuracion')" role="tab" aria-selected="false">
          <i class="ti ti-settings-2"></i>
          <span>Configuración</span>
        </button>
      </div>
      
      <div class="cdd-modal-tab-panes" id="modalTabPanes">
        <!-- PANE 1: Indicaciones -->
        <div class="cdd-tab-pane is-active" id="paneIndicaciones" role="tabpanel">
          <div class="cdd-pane-content" id="modalContentIndicaciones"></div>
        </div>
        <!-- PANE 2: Configuración de Máquina -->
        <div class="cdd-tab-pane" id="paneConfiguracion" role="tabpanel">
          <div class="cdd-pane-content" id="modalContentConfiguracion"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>