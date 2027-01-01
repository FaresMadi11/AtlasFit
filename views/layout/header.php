<?php
// views/layout/header.php
$csrf    = csrfGenerate();
$flash   = getFlash();
$xpJustLoggedIn   = false;
$xpServerUnlocked = true;
$xpQuickAccess    = ['has_pin' => false, 'has_webauthn' => false, 'webauthn_count' => 0];
$xpNeedsQuickLock = false;
if (!empty($_SESSION['user_id'])) {
    $uidMeta = (int)$_SESSION['user_id'];
    if (!empty($_SESSION['xp_just_logged_in'])) {
        $xpJustLoggedIn = true;
        unset($_SESSION['xp_just_logged_in']);
    }
    $xpServerUnlocked = !empty($_SESSION['xp_lock_unlocked']);
    $cachedQa = $_SESSION['xp_quick_access_meta'] ?? null;
    if (!is_array($cachedQa) || (int)($cachedQa['uid'] ?? 0) !== $uidMeta) {
        try {
            $qaState = WebAuthnService::getQuickAccessState(getDB(), $uidMeta);
            $cachedQa = array_merge(['uid' => $uidMeta], $qaState);
            $_SESSION['xp_quick_access_meta'] = $cachedQa;
        } catch (\Throwable $e) {
            $cachedQa = ['uid' => $uidMeta, 'has_pin' => false, 'has_webauthn' => false, 'webauthn_count' => 0];
        }
    }
    $xpQuickAccess    = $cachedQa;
    $xpNeedsQuickLock = !empty($xpQuickAccess['has_pin']) || !empty($xpQuickAccess['has_webauthn']);
}
if (function_exists('releaseSessionLockIfReadOnly')) { releaseSessionLockIfReadOnly(); }
$rolUser = $_SESSION['rol'] ?? '';
$nomUser = $_SESSION['nombre'] ?? '';
// Nunca mostrar un flash residual de error de login OAuth dentro de un perfil ya autenticado
if ($flash && !empty($rolUser) && isset($flash['msg']) && (
    str_contains((string)$flash['msg'], 'iniciar sesión con Google') ||
    str_contains((string)$flash['msg'], 'invalid_grant') ||
    str_contains((string)$flash['msg'], 'Código de autorización') ||
    str_contains((string)$flash['msg'], 'sesión de inicio con Google expiró')
)) {
    $flash = null;
}
global $route, $segment;
$route   = $route ?? (($segment[0] ?? '') . '/' . ($segment[1] ?? ''));

// Añadir security headers (antes de cualquier output HTML)
addSecurityHeaders();
if ($rolUser !== '' && !headers_sent()) {
    header('X-Atlas-Auth-Role: ' . $rolUser);
    if ($xpJustLoggedIn || ($xpNeedsQuickLock && !$xpServerUnlocked)) {
        header('X-Atlas-No-Cache: 1');
    }
}

$temaInfoUser = ['tema' => 'deep-ocean', 'tema_global' => 'deep-ocean', 'global_ver' => 1, 'global_activo' => false];
try {
    if (function_exists('xpResolverTemaWeb') && function_exists('getDB')) {
        $temaInfoUser = xpResolverTemaWeb(getDB(), (int)($_SESSION['user_id'] ?? 0));
    }
} catch (\Throwable $e) {}
$temaGlobalDefecto = $temaInfoUser['tema'] ?? 'deep-ocean';
$temaGlobalVer     = (int)($temaInfoUser['global_ver'] ?? 1);
?><?php // No añadir salto de línea antes del DOCTYPE ?><!DOCTYPE html>
<html lang="es" data-theme="<?= e($temaGlobalDefecto) ?>" id="htmlRoot">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover, interactive-widget=overlays-content">
  <title><?= e($pageTitle ?? 'Atlas Fit') ?> | Atlas Fit</title>
  <meta name="theme-color" content="#06141b">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="Atlas Fit">
  <meta name="mobile-web-app-capable" content="yes">

  <!-- ── Speculation Rules API (Prefetch instantáneo al pasar cursor o tocar pestañas) ── -->
  <script type="speculationrules">
  {
    "prefetch": [{
      "where": {
        "and": [
          { "href_matches": "/*" },
          { "not": { "href_matches": "/*logout*" } },
          { "not": { "href_matches": "/*do-*" } },
          { "not": { "href_matches": "/*api-*" } }
        ]
      },
      "eagerness": "moderate"
    }]
  }
  </script>

  <?php
    $xpBuildVer = xpAppBuildVersion();
    $xpCacheName = xpAppCacheName();
    $vIcon192  = xpAssetVer('assets/img/icon-192.png');
    $vIcon512  = xpAssetVer('assets/img/icon-512.png');
    $vIcon1080 = xpAssetVer('assets/img/icon-1080.png');
    $vIconSvg  = xpAssetVer('assets/img/favicon.svg');
    $vIcon32   = xpAssetVer('assets/img/favicon-32.png');
    $vApple    = xpAssetVer('assets/img/apple-touch-icon.png');
    $vFavIco   = xpAssetVer('favicon.ico');
    $vWoff2    = xpAssetVer('assets/vendor/tabler-icons/fonts/tabler-icons.woff2');
    $vTabler   = xpAssetVer('assets/vendor/tabler-icons/tabler-icons.min.css');
    $vSwal     = xpAssetVer('assets/vendor/sweetalert2/sweetalert2.all.min.js');
    $vAnime    = xpAssetVer('assets/vendor/animejs/anime.min.js');
  ?>
  <meta name="description" content="Atlas Fit: plataforma de gestión y entrenamiento personalizado para entrenadores y atletas.">
  <meta property="og:type" content="website">
  <meta property="og:title" content="Atlas Fit — Plataforma de Entrenamiento">
  <meta property="og:description" content="Rutinas interactivas, control diario, métricas de fuerza y seguimiento biométrico en tiempo real.">
  <meta property="og:image" content="<?= e(APP_URL . '/assets/img/icon-1080.png?v=' . $vIcon1080) ?>">
  <meta name="twitter:card" content="summary">
  <!-- ── PWA Manifest & App Icons (versionado automático por filemtime) ── -->
  <link rel="manifest" href="<?= APP_URL ?>/manifest.webmanifest?v=<?= e($xpBuildVer) ?>">
  <script>
    (function() {
      window.__xpDeferredInstallPrompt = window.__xpDeferredInstallPrompt || null;
      window.addEventListener('beforeinstallprompt', function(e) {
        e.preventDefault();
        window.__xpDeferredInstallPrompt = e;
        window.deferredInstallPrompt = e;
        try { localStorage.removeItem('xp_pwa_installed'); } catch (_) {}
        try { window.dispatchEvent(new CustomEvent('xp:pwa-prompt-ready')); } catch (_) {}
      });
    })();
  </script>
  <link rel="icon" type="image/svg+xml" sizes="any" href="<?= APP_URL ?>/assets/img/favicon.svg?v=<?= e($vIconSvg) ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= APP_URL ?>/assets/img/favicon-32.png?v=<?= e($vIcon32) ?>">
  <link rel="alternate icon" href="<?= APP_URL ?>/favicon.ico?v=<?= e($vFavIco) ?>">
  <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/apple-touch-icon.png?v=<?= e($vApple) ?>">

  <!-- ── Preconnect & Preload de fuentes/recursos críticos (mejora LCP & FOUT) ── -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
  <link rel="preload" href="<?= APP_URL ?>/assets/vendor/tabler-icons/fonts/tabler-icons.woff2?v=<?= e($vWoff2) ?>" as="font" type="font/woff2" crossorigin>

  <!-- ── Google Fonts (no bloqueante con preload + swap) ── -->
  <link rel="preload" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
  <noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>

  <!-- ── CSS crítico: cargado de forma síncrona (versionado automático) ── -->
  <!-- Tabler Icons (Local: 0ms, 100% offline sin fallos de CDN) -->
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/tabler-icons/tabler-icons.min.css?v=<?= e($vTabler) ?>">
  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <!-- App CSS (versionado con filemtime para cache inteligente sin descargas repetidas) -->
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css?v=<?= xpAssetVer('assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/custom-select.css?v=<?= xpAssetVer('assets/css/custom-select.css') ?>">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/custom-date.css?v=<?= xpAssetVer('assets/css/custom-date.css') ?>">
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/cookies.css?v=<?= xpAssetVer('assets/css/cookies.css') ?>">

  <!-- ── JavaScript no crítico: diferido para no bloquear render ── -->
  <?php if ($route === 'entrenador/pagos-recibidos'): ?>
  <!-- Bootstrap JS (solo requerido para el modal de pagos recibidos) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
  <?php endif; ?>
  <!-- Custom Searchable Select -->
  <script src="<?= APP_URL ?>/assets/js/custom-select.js?v=<?= xpAssetVer('assets/js/custom-select.js') ?>" defer></script>
  <!-- Custom Minimalist Date Picker -->
  <script src="<?= APP_URL ?>/assets/js/custom-date.js?v=<?= xpAssetVer('assets/js/custom-date.js') ?>" defer></script>
  <!-- SweetAlert2 (Local Vendor - diferido para no bloquear render inicial) -->
  <script src="<?= APP_URL ?>/assets/vendor/sweetalert2/sweetalert2.all.min.js?v=<?= e($vSwal) ?>" defer></script>
  <!-- Anime.js (Local Vendor - 0ms online y offline) -->
  <script src="<?= APP_URL ?>/assets/vendor/animejs/anime.min.js?v=<?= e($vAnime) ?>" defer></script>
  <?php if (in_array($route, ['cliente/rutina-dia', 'entrenador/crear-rutina', 'admin/crear-rutina'], true)): ?>
  <!-- SortableJS (solo en vistas con reordenamiento táctil de ejercicios) -->
  <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js" defer></script>
  <?php endif; ?>
  <?php if ($xpNeedsQuickLock || in_array($route, ['cliente/perfil', 'entrenador/configuracion', 'admin/configuracion'], true)): ?>
  <!-- WebAuthn & PIN (Acceso Rápido) -->
  <script src="<?= APP_URL ?>/assets/js/webauthn.js?v=<?= xpAssetVer('assets/js/webauthn.js') ?>" defer></script>
  <?php endif; ?>
  <!-- PWA & Offline Sync Manager -->
  <script src="<?= APP_URL ?>/assets/js/pwa-sync.js?v=<?= xpAssetVer('assets/js/pwa-sync.js') ?>" defer></script>

  <!-- ── Variables globales JS (inline, no bloquea render) ── -->
  <script>
    // Constantes globales disponibles para todos los scripts
    window.APP           = '<?= APP_URL ?>';
    window.BASE_PATH     = '<?= BASE_PATH ?>';
    window.CSRF          = '<?= $csrf ?>';
    window.XP_SW_VER       = '<?= e($xpBuildVer) ?>';
    window.XP_CACHE_NAME   = '<?= e($xpCacheName) ?>';
    window.XP_STATIC_CACHE = 'atlas-fit-static-<?= e($xpBuildVer) ?>';
    window.XP_USER_CACHE   = 'atlas-fit-user-<?= e($xpBuildVer) ?>';
    window.XP_AUTH_ROLE    = '<?= e($rolUser) ?>';
    window.XP_AUTH_UID     = '<?= (int)($_SESSION['user_id'] ?? 0) ?>';
    window.XP_SW_URL       = window.APP + '/sw.js?v=<?= e($xpBuildVer) ?>';
    const APP            = window.APP;
    const CSRF           = window.CSRF;

    // Iconos SVG anatómicos minimalistas por grupo muscular (SSOT sincronizado con PHP)
    window.XP_MUSCLE_ICONS = <?= json_encode(xpMuscleIconsPaths(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    window.xpNormalizarGrupoMuscularIcono = function(grupo) {
      const s = String(grupo || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
      if (!s) return 'otro';
      if (s.includes('pech') || s.includes('pector')) return 'pecho';
      if (s.includes('espalda') || s.includes('dorsal')) return 'espalda';
      if (s.includes('hombr') || s.includes('deltoid')) return 'hombros';
      if (s.includes('bicep')) return 'biceps';
      if (s.includes('tricep')) return 'triceps';
      if (s.includes('trapeci')) return 'trapecio';
      if (s.includes('antebraz')) return 'antebrazos';
      if (s.includes('cuello')) return 'cuello';
      if (s.includes('cuadricep') || s.includes('cuadicep')) return 'cuadriceps';
      if (s.includes('femor') || s.includes('isquio')) return 'femoral';
      if (s.includes('glute')) return 'gluteos';
      if (s.includes('gemel') || s.includes('pantorrill')) return 'gemelos';
      if (s.includes('abduct')) return 'abductores';
      if (s.includes('aduct')) return 'aductores';
      if (s.includes('abdom') || s.includes('core')) return 'abdomen';
      if (s.includes('cardio') || s.includes('aerob')) return 'cardio';
      if (s.includes('full') || s.includes('cuerpo') || s.includes('entero')) return 'full_body';
      return 'otro';
    };
    window.xpMuscleIconSvg = function(grupo, size, extraClass) {
      const icons = window.XP_MUSCLE_ICONS || {};
      const key = window.xpNormalizarGrupoMuscularIcono(grupo);
      const inner = icons[key] || icons.otro || '';
      const sz = Math.max(12, Math.min(64, parseInt(size, 10) || 20));
      const safeCls = extraClass ? ' ' + String(extraClass).replace(/[^a-zA-Z0-9_\- ]/g, '') : '';
      return '<svg class="xp-muscle-svg' + safeCls + '" width="' + sz + '" height="' + sz + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + inner + '</svg>';
    };

    // Aplicar tema efectivo del usuario/web ANTES de pintar el DOM (evita flash y sincroniza cambios globales)
    (function() {
      const validThemes = ['deep-ocean', 'obsidian'];
      const normalizeTheme = function(val) {
        const v = String(val || '').toLowerCase().trim();
        return validThemes.indexOf(v) !== -1 ? v : 'deep-ocean';
      };
      const ssrTheme = normalizeTheme(<?= json_encode($temaGlobalDefecto) ?>);
      const ssrUid   = <?= json_encode((string)((int)($_SESSION['user_id'] ?? 0))) ?>;
      const ssrGVer  = <?= (int)$temaGlobalVer ?>;
      let t = ssrTheme;
      try {
        const rawLsTheme = localStorage.getItem('xp_theme');
        const lsTheme = rawLsTheme ? normalizeTheme(rawLsTheme) : '';
        const lsUid   = localStorage.getItem('xp_theme_uid');
        const lsGVer  = Number(localStorage.getItem('xp_theme_gver') || '0');
        // Si el usuario activo ya eligió una paleta en este dispositivo y el tema global no se ha actualizado a una versión mayor,
        // preservar lsTheme incluso cuando el Service Worker sirve una vista HTML pre-cacheada con un ssrTheme anterior.
        if (lsTheme && lsUid === ssrUid && lsGVer >= ssrGVer) {
          t = lsTheme;
          if (rawLsTheme !== lsTheme) {
            localStorage.setItem('xp_theme', lsTheme);
          }
        } else {
          t = ssrTheme;
          localStorage.setItem('xp_theme', ssrTheme);
          localStorage.setItem('xp_theme_uid', ssrUid);
          localStorage.setItem('xp_theme_gver', String(ssrGVer));
        }
      } catch (_) {}
      const rootEl = document.getElementById('htmlRoot');
      rootEl.setAttribute('data-theme', t);
      // Bloquear la altura inicial del fondo para que el teclado móvil nunca lo achique ni cambie su escala
      const initH = Math.max(window.innerHeight || 0, document.documentElement.clientHeight || 0);
      if (initH > 0) rootEl.style.setProperty('--xp-init-vh', initH + 'px');
      <?php if ($rolUser): $homePathJs = $rolUser === 'admin' ? 'admin/rutina' : ($rolUser === 'entrenador' ? 'entrenador/dashboard' : 'cliente/dashboard'); ?>try { localStorage.setItem('xp_auth_active', '1'); localStorage.setItem('xp_auth_role', '<?= e($rolUser) ?>'); localStorage.setItem('xp_auth_uid', '<?= (int)($_SESSION['user_id'] ?? 0) ?>'); localStorage.setItem('xp_auth_home', window.APP + '/<?= $homePathJs ?>'); } catch (_) {}<?php endif; ?>
      if ('caches' in window) {
        caches.keys().then(function(ks) {
          ks.forEach(function(k) {
            if (k !== window.XP_STATIC_CACHE && k !== window.XP_USER_CACHE) caches.delete(k);
          });
        }).catch(function(){});
      }
      if ('serviceWorker' in navigator) {
        let lastVerCheck = 0;
        navigator.serviceWorker.register(window.XP_SW_URL, { scope: window.APP + '/', updateViaCache: 'none' })
          .then(function(r) {
            if (r.waiting) r.waiting.postMessage({ type: 'SKIP_WAITING' });
            r.update().catch(function(){});
          })
          .catch(function(){});

        // Actualizar Service Worker y cachés en segundo plano sin recargar la página automáticamente
        const checkBuildOnResume = function(force) {
          if (!navigator.onLine) return;
          const now = Date.now();
          if (!force && (now - lastVerCheck) < 8000) return;
          lastVerCheck = now;
          fetch(window.APP + '/public/version?t=' + now, { cache: 'no-store', credentials: 'same-origin' })
            .then(function(res) { return res.ok ? res.json() : null; })
            .then(function(data) {
              if (!data || !data.v || data.v === window.XP_SW_VER) return;
              if ('caches' in window) {
                caches.keys().then(function(ks) {
                  ks.forEach(function(k) {
                    if (k !== ('atlas-fit-static-' + data.v) && k !== ('atlas-fit-user-' + data.v)) caches.delete(k);
                  });
                }).catch(function(){});
              }
              navigator.serviceWorker.register(window.APP + '/sw.js?v=' + encodeURIComponent(data.v), {
                scope: window.APP + '/',
                updateViaCache: 'none'
              }).then(function(r) {
                if (r.waiting) r.waiting.postMessage({ type: 'SKIP_WAITING' });
                r.update().catch(function(){});
              }).catch(function(){});
            })
            .catch(function(){});
        };
        checkBuildOnResume(true);
        document.addEventListener('visibilitychange', function() {
          if (document.visibilityState === 'visible') checkBuildOnResume(false);
        });
        window.addEventListener('online', function() { checkBuildOnResume(true); });
      }
    })();
  </script>
  <?php if ($rolUser): ?>
  <script>
    (function() {
      var IDLE_MS = 900000; // 15 minutos
      var KEY = 'xp_last_activity_ts';
      var hasQuickLock = <?= $xpNeedsQuickLock ? 'true' : 'false' ?>;
      var justLoggedIn = <?= $xpJustLoggedIn ? 'true' : 'false' ?>;
      window.XP_IDLE_TIMEOUT_MS = IDLE_MS;
      window.XP_HAS_QUICK_LOCK = hasQuickLock;

      var uidKey = String(<?= (int)($_SESSION['user_id'] ?? 0) ?>);
      if (justLoggedIn) {
        try { localStorage.setItem(KEY, String(Date.now())); } catch (_) {}
        <?php if ($xpNeedsQuickLock): ?>
        try { sessionStorage.setItem('xp_lock_unlocked', uidKey); } catch (_) {}
        <?php endif; ?>
      } else {
        try {
          if (!localStorage.getItem(KEY)) localStorage.setItem(KEY, String(Date.now()));
        } catch (_) {}
      }

      <?php if ($xpNeedsQuickLock): ?>
      var serverUnlocked = <?= $xpServerUnlocked ? 'true' : 'false' ?>;
      var tabUnlocked = false;
      try { tabUnlocked = sessionStorage.getItem('xp_lock_unlocked') === uidKey; } catch (_) {}
      // No bloquear al abrir sin internet para no atrapar al usuario (el PIN/huella valida en servidor)
      if (navigator.onLine && (!serverUnlocked || !tabUnlocked)) {
        document.documentElement.classList.add('xp-app-locked');
      }
      <?php endif; ?>

      var lastWrite = 0;
      function markActive() {
        if (document.documentElement.classList.contains('xp-app-locked')) return;
        var now = Date.now();
        if (now - lastWrite < 15000) return;
        lastWrite = now;
        try { localStorage.setItem(KEY, String(now)); } catch (_) {}
      }

      function enforceIdle() {
        if (!navigator.onLine) return;
        if (document.documentElement.classList.contains('xp-app-locked')) return;
        var last = 0;
        try { last = Number(localStorage.getItem(KEY) || '0'); } catch (_) {}
        if (!last || (Date.now() - last) < IDLE_MS) return;

        if (hasQuickLock) {
          try { sessionStorage.removeItem('xp_lock_unlocked'); } catch (_) {}
          document.documentElement.classList.add('xp-app-locked');
          try {
            fetch((window.APP || '') + '/auth/lock-session', {
              method: 'POST',
              keepalive: true,
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': window.CSRF || ''
              },
              body: JSON.stringify({ csrf_token: window.CSRF || '' })
            }).catch(function(){});
          } catch (_) {}
        } else {
          try { localStorage.removeItem(KEY); } catch (_) {}
          window.location.href = (window.APP || '') + '/auth/logout?timeout=1';
        }
      }

      ['pointerdown', 'keydown', 'touchstart', 'click', 'scroll'].forEach(function(ev) {
        window.addEventListener(ev, markActive, { passive: true });
      });
      setInterval(enforceIdle, 30000);
      document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') enforceIdle();
      });
      window.addEventListener('focus', enforceIdle);
      window.addEventListener('pageshow', enforceIdle);
    })();
  </script>
  <?php endif; ?>
</head>
<body>
<?php if ($rolUser && $xpNeedsQuickLock): ?>
  <?php require BASE_DIR . '/views/partials/quick_lock_overlay.php'; ?>
<?php endif; ?>
<?php if ($rolUser): 
  $initialNotifsNav = obtenerNotificacionesUsuario((int)$_SESSION['user_id'], $rolUser, 15, true);
  $unreadNav = count($initialNotifsNav);
?>
<nav class="xp-nav" id="mainNav">
  <div class="xp-nav-brand">
    <div class="brand-icon" style="background:transparent;box-shadow:none;padding:0;overflow:visible;"><img src="<?= APP_URL ?>/assets/img/favicon.svg?v=<?= e($vIconSvg) ?>" alt="AF" style="width:28px;height:28px;object-fit:contain;display:block;"></div>
    <span class="brand-name">Atlas<strong>Fit</strong></span>
  </div>

  <div class="xp-nav-links">
    <?php 
      $currentAction = $segment[1] ?? '';
      if ($currentAction === '') $currentAction = 'dashboard';
    ?>
    <?php if ($rolUser === 'admin'): ?>
      <a href="<?= APP_URL ?>/admin/rutina" class="<?= ($currentAction === 'dashboard' || $currentAction === 'rutina') ? 'active' : '' ?>">
        <span class="nav-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:middle;display:inline-block;"><rect x="2" y="9" width="3" height="6" rx="1.5" fill="currentColor" fill-opacity="0.25"/><rect x="5" y="6" width="3" height="12" rx="1.5" fill="currentColor"/><line x1="8" y1="12" x2="16" y2="12" stroke-width="2.5"/><rect x="16" y="6" width="3" height="12" rx="1.5" fill="currentColor"/><rect x="19" y="9" width="3" height="6" rx="1.5" fill="currentColor" fill-opacity="0.25"/></svg></span>
        <span>Rutina</span>
      </a>
      <a href="<?= APP_URL ?>/admin/gestion" class="<?= $currentAction === 'gestion' ? 'active' : '' ?>">
        <span class="nav-icon"><i class="ti ti-users-group"></i></span>
        <span>Gestión</span>
      </a>
      <a href="<?= APP_URL ?>/admin/configuracion" class="<?= $currentAction === 'configuracion' ? 'active' : '' ?>">
        <span class="nav-icon"><i class="ti ti-settings"></i></span>
        <span>Configuración</span>
      </a>
    <?php elseif ($rolUser === 'entrenador'): ?>
      <a href="<?= APP_URL ?>/entrenador/dashboard" class="<?= $currentAction === 'dashboard' ? 'active' : '' ?>">
        <span class="nav-icon"><i class="ti ti-home"></i></span>
        <span>Inicio</span>
      </a>
      <a href="<?= APP_URL ?>/entrenador/clientes" class="<?= $currentAction === 'clientes' ? 'active' : '' ?>">
        <span class="nav-icon"><i class="ti ti-users"></i></span>
        <span>Atletas</span>
      </a>
      <a href="<?= APP_URL ?>/entrenador/asistencias" class="<?= str_contains($currentAction, 'asistencia') ? 'active' : '' ?>">
        <span class="nav-icon"><i class="ti ti-calendar-check"></i></span>
        <span>Asistencias</span>
      </a>
      <a href="<?= APP_URL ?>/entrenador/configuracion" class="<?= $currentAction === 'configuracion' ? 'active' : '' ?>">
        <span class="nav-icon"><i class="ti ti-settings"></i></span>
        <span>Configuración</span>
      </a>
    <?php else: ?>
      <a href="<?= APP_URL ?>/cliente/dashboard" class="<?= $currentAction === 'dashboard' ? 'active' : '' ?>">
        <span class="nav-icon"><i class="ti ti-layout-dashboard"></i></span>
        <span>Inicio</span>
      </a>
      <a href="<?= APP_URL ?>/cliente/rutina-dia" class="<?= str_contains($currentAction, 'rutin') ? 'active' : '' ?>">
        <span class="nav-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:middle;display:inline-block;"><rect x="2" y="9" width="3" height="6" rx="1.5" fill="currentColor" fill-opacity="0.25"/><rect x="5" y="6" width="3" height="12" rx="1.5" fill="currentColor"/><line x1="8" y1="12" x2="16" y2="12" stroke-width="2.5"/><rect x="16" y="6" width="3" height="12" rx="1.5" fill="currentColor"/><rect x="19" y="9" width="3" height="6" rx="1.5" fill="currentColor" fill-opacity="0.25"/></svg></span>
        <span>Rutina</span>
      </a>
      <a href="<?= APP_URL ?>/cliente/estadisticas" class="<?= $currentAction === 'estadisticas' ? 'active' : '' ?>">
        <span class="nav-icon"><i class="ti ti-chart-bar"></i></span>
        <span>Stats</span>
      </a>
      <a href="<?= APP_URL ?>/cliente/perfil" class="<?= $currentAction === 'perfil' ? 'active' : '' ?>">
        <span class="nav-icon"><i class="ti ti-user"></i></span>
        <span>Perfil</span>
      </a>
    <?php endif; ?>
  </div>
</nav>

<!-- ── DESPLEGABLE INTERACTIVO DE NOTIFICACIONES (GLASSMORPHISM BENTO UI) ── -->
<div class="notif-dropdown" id="xpGlobalNotifDropdown" role="dialog" aria-labelledby="xpNotifTitle" aria-hidden="true" onclick="event.stopPropagation()">
  <div class="notif-dd-header">
    <div class="notif-dd-title" id="xpNotifTitle">
      <i class="ti ti-bell-ringing" style="color:#B5C0C3;"></i>
      <span>Notificaciones</span>
      <span class="notif-dd-count" id="xpNotifHeaderCount" style="<?= $unreadNav > 0 ? '' : 'display:none;' ?>"><?= $unreadNav ?> nuevas</span>
    </div>
    <button type="button" class="notif-btn-mark-all" id="xpBtnMarkAllRead" onclick="xpMarcarTodoLeido(event)" title="Marcar todas como leídas">
      <i class="ti ti-check-double"></i> Marcar todo
    </button>
  </div>
  <div class="notif-dd-body" id="xpNotifListBody">
    <div class="xp-skeleton-wrap" style="padding:14px; display:flex; flex-direction:column; gap:10px;">
      <div style="display:flex; align-items:center; gap:10px; padding:10px; background:rgba(255,255,255,0.03); border-radius:12px; border:1px solid rgba(255,255,255,0.06);">
        <div class="xp-sk-element xp-sk-avatar" style="width:36px; height:36px; flex-shrink:0;"></div>
        <div style="flex:1; display:flex; flex-direction:column; gap:6px;">
          <div class="xp-sk-element" style="width:68%; height:13px;"></div>
          <div class="xp-sk-element" style="width:40%; height:10px; opacity:0.5;"></div>
        </div>
      </div>
      <div style="display:flex; align-items:center; gap:10px; padding:10px; background:rgba(255,255,255,0.03); border-radius:12px; border:1px solid rgba(255,255,255,0.06);">
        <div class="xp-sk-element xp-sk-avatar" style="width:36px; height:36px; flex-shrink:0;"></div>
        <div style="flex:1; display:flex; flex-direction:column; gap:6px;">
          <div class="xp-sk-element" style="width:82%; height:13px;"></div>
          <div class="xp-sk-element" style="width:32%; height:10px; opacity:0.5;"></div>
        </div>
      </div>
      <div style="display:flex; align-items:center; gap:10px; padding:10px; background:rgba(255,255,255,0.03); border-radius:12px; border:1px solid rgba(255,255,255,0.06);">
        <div class="xp-sk-element xp-sk-avatar" style="width:36px; height:36px; flex-shrink:0;"></div>
        <div style="flex:1; display:flex; flex-direction:column; gap:6px;">
          <div class="xp-sk-element" style="width:52%; height:13px;"></div>
          <div class="xp-sk-element" style="width:45%; height:10px; opacity:0.5;"></div>
        </div>
      </div>
    </div>
  </div>
  <a href="<?= APP_URL ?>/<?= $rolUser ?>/notificaciones" class="notif-view-all">
    Ver historial completo &rarr;
  </a>
</div>

<script>
  // ══════════════════════════════════════════════════════════════════
  // GESTOR DE NOTIFICACIONES BIDIRECCIONALES & TIEMPO REAL (XPROD FIT)
  // ══════════════════════════════════════════════════════════════════
  const USER_ROLE = '<?= $rolUser ?>';
  let xpActiveTrigger = null;
  let xpNotifsCache   = <?= json_encode($initialNotifsNav, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  let xpUnreadCount   = <?= (int)$unreadNav ?>;
  let xpNotifsLoaded  = true;

  function toggleXpNotifDropdown(triggerEl, ev) {
    if (ev) {
      if (typeof ev.stopPropagation === 'function') ev.stopPropagation();
      if (typeof ev.preventDefault === 'function') ev.preventDefault();
    }
    const dd = document.getElementById('xpGlobalNotifDropdown');
    if (!dd) return;

    const isOpen = dd.classList.contains('active');
    if (isOpen && xpActiveTrigger === triggerEl) {
      closeXpNotifDropdown();
      return;
    }

    xpActiveTrigger = triggerEl;
    document.querySelectorAll('.btn-notif-trigger, .xp-bell-trigger, .db-icon-btn').forEach(b => b.classList.remove('active'));
    triggerEl.classList.add('active');

    // Posicionar dinámicamente según viewport y trigger
    xpPositionDropdown(triggerEl);
    dd.classList.add('active');
    dd.setAttribute('aria-hidden', 'false');

    // Pintar al instante desde caché SSR (0ms sin esqueleto) y revalidar en segundo plano
    if (xpNotifsLoaded) {
      xpRenderNotifList(xpNotifsCache);
      xpFetchNotificaciones(true);
    } else {
      xpFetchNotificaciones(false);
    }
  }

  function closeXpNotifDropdown() {
    const dd = document.getElementById('xpGlobalNotifDropdown');
    if (dd) {
      dd.classList.remove('active');
      dd.setAttribute('aria-hidden', 'true');
    }
    document.querySelectorAll('.btn-notif-trigger, .xp-bell-trigger, .db-icon-btn').forEach(b => b.classList.remove('active'));
    xpActiveTrigger = null;
  }

  function xpPositionDropdown(triggerEl) {
    const dd = document.getElementById('xpGlobalNotifDropdown');
    if (!dd || !triggerEl) return;

    const rect = triggerEl.getBoundingClientRect();
    const isMobile = window.innerWidth < 768;

    if (isMobile) {
      dd.style.position = 'fixed';
      dd.style.top = Math.max(14, Math.min(window.innerHeight - 440, rect.bottom + 10)) + 'px';
      dd.style.right = '14px';
      dd.style.left = 'auto';
      dd.style.bottom = 'auto';
    } else {
      const isInSidebar = triggerEl.closest('.xp-nav');
      if (isInSidebar) {
        dd.style.position = 'fixed';
        dd.style.left = (rect.right + 14) + 'px';
        dd.style.bottom = Math.max(16, window.innerHeight - rect.bottom - 40) + 'px';
        dd.style.top = 'auto';
        dd.style.right = 'auto';
      } else {
        dd.style.position = 'fixed';
        dd.style.top = (rect.bottom + 10) + 'px';
        dd.style.right = Math.max(16, window.innerWidth - rect.right) + 'px';
        dd.style.left = 'auto';
        dd.style.bottom = 'auto';
      }
    }
  }

  function xpUpdateBadges(count) {
    xpUnreadCount = Math.max(0, parseInt(count, 10) || 0);
    const badges = document.querySelectorAll('.xp-notif-badge');
    badges.forEach(b => {
      b.textContent = xpUnreadCount > 99 ? '99+' : xpUnreadCount;
      b.style.display = xpUnreadCount > 0 ? 'flex' : 'none';
    });

    const headerCount = document.getElementById('xpNotifHeaderCount');
    if (headerCount) {
      headerCount.textContent = xpUnreadCount + ' nuevas';
      headerCount.style.display = xpUnreadCount > 0 ? 'inline-block' : 'none';
    }
  }

  function xpRenderNotifList(notifs) {
    const body = document.getElementById('xpNotifListBody');
    if (!body) return;

    if (!notifs || notifs.length === 0) {
      body.innerHTML = `
        <div class="notif-empty">
          <i class="ti ti-bell-z" style="font-size:2.4rem; opacity:0.35; margin-bottom:8px; color:#B5C0C3;"></i>
          <p style="margin:0; font-size:0.9rem; color:#94a3b8; font-weight:500;">Todo al día</p>
          <span style="font-size:0.75rem; color:#64748b; margin-top:4px;">No tienes notificaciones pendientes</span>
        </div>`;
      return;
    }

    let html = '';
    notifs.forEach(n => {
      const isUnread = (n.leido === 0 || n.leida === 0);
      const icon = n.icono || 'ti-bell';
      const time = n.tiempo_relativo || '';
      const fechaHora = (n.fecha_formateada && n.hora_formateada) ? ` · ${n.fecha_formateada} ${n.hora_formateada}` : '';
      const enlace = n.enlace && n.enlace !== '#' ? n.enlace : '';
      const tipoEv = String(n.tipo_evento || n.tipo || '').toLowerCase();
      const isSolicitudReg = (tipoEv === 'solicitud_atleta' || tipoEv === 'registro');
      const isSolicitudEnt = (USER_ROLE === 'admin' && tipoEv === 'solicitud_entrenador');
      const targetEntUid   = Number(n.referencia_id || n.entrenador_id || n.remitente_id || 0);
      const isRutinaMod = (
        tipoEv === 'solicitud_modificacion' ||
        tipoEv === 'modificacion_directa' ||
        tipoEv === 'edicion_rutina' ||
        tipoEv === 'rutina' ||
        String(n.mensaje || '').toLowerCase().includes('rutina')
      );

      const safeIcon = /^[a-z0-9\-]+$/i.test(String(icon)) ? String(icon) : 'ti-bell';
      const safeEnlace = (enlace && !/^\s*javascript:/i.test(enlace)) ? enlace : '';
      const nid = parseInt(n.id, 10) || 0;

      html += `
        <div class="notif-item ${isUnread ? 'unread' : ''}" 
             data-id="${nid}" 
             data-enlace="${xpEscapeHtml(safeEnlace)}" 
             onclick="xpClickNotifItem(Number(this.dataset.id), this.dataset.enlace || '', event)">
          <div class="n-icon">
            <i class="ti ${safeIcon}"></i>
          </div>
          <div class="n-content">
            <p class="n-msg">${xpEscapeHtml(n.mensaje)}</p>
            <div class="n-time">
              <i class="ti ti-clock" style="font-size:0.75rem;"></i>
              <span>${xpEscapeHtml(time)}${xpEscapeHtml(fechaHora)}</span>
            </div>
            ${isSolicitudEnt && targetEntUid > 0 ? `
              <div class="notif-actions" style="margin-top:8px; display:flex; gap:6px; flex-wrap:wrap;" onclick="event.stopPropagation()">
                <button type="button" onclick="aprobarEntrenadorBtn(${targetEntUid}, 'aprobar', this, event)" style="padding:4px 10px; font-size:0.74rem; font-weight:700; border-radius:7px; border:1px solid rgba(16,185,129,0.4); background:rgba(16,185,129,0.16); color:#34d399; cursor:pointer; display:inline-flex; align-items:center; gap:4px;">
                  <i class="ti ti-check"></i> Aceptar
                </button>
                <button type="button" onclick="aprobarEntrenadorBtn(${targetEntUid}, 'rechazar', this, event)" style="padding:4px 10px; font-size:0.74rem; font-weight:700; border-radius:7px; border:1px solid rgba(239,68,68,0.38); background:rgba(239,68,68,0.14); color:#f87171; cursor:pointer; display:inline-flex; align-items:center; gap:4px;">
                  <i class="ti ti-x"></i> Rechazar
                </button>
              </div>` : ''}
            ${isSolicitudReg && enlace ? `
              <div style="margin-top:6px;">
                <span style="display:inline-flex; align-items:center; gap:4px; font-size:0.72rem; color:#CCD0CF; background:rgba(155, 168, 171, 0.14); border:1px solid rgba(155, 168, 171, 0.28); padding:2px 8px; border-radius:6px; font-weight:600;">
                  Revisar atleta <i class="ti ti-arrow-right" style="font-size:0.7rem;"></i>
                </span>
              </div>` : ''}
            ${isRutinaMod && enlace ? `
              <div style="margin-top:6px;">
                <span style="display:inline-flex; align-items:center; gap:5px; font-size:0.73rem; color:#06141B; background:linear-gradient(135deg, #9BA8AB, #9BA8AB); border:1px solid rgba(155, 168, 171, 0.4); padding:3px 10px; border-radius:7px; font-weight:700; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.32);">
                  <i class="ti ti-barbell" style="font-size:0.76rem;"></i> Ver rutina <i class="ti ti-arrow-right" style="font-size:0.7rem;"></i>
                </span>
              </div>` : ''}
          </div>
          ${isUnread ? '<div class="n-dot"></div>' : ''}
        </div>`;
    });

    body.innerHTML = html;
  }

  function xpEscapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
  }

  // 1. Lectura individual + Deep Linking
  async function xpClickNotifItem(id, enlace, ev) {
    if (ev) ev.stopPropagation();

    // Retirar de la vista rápida al marcarse como leída
    xpNotifsCache = (xpNotifsCache || []).filter(n => Number(n.id) !== Number(id));
    const itemEl = document.querySelector(`.notif-item[data-id="${id}"]`);
    if (itemEl) {
      xpUpdateBadges(xpUnreadCount - 1);
      if (!enlace || enlace === '#') {
        itemEl.style.transition = 'opacity 0.2s ease, transform 0.2s ease';
        itemEl.style.opacity = '0';
        itemEl.style.transform = 'translateX(12px)';
        setTimeout(() => xpRenderNotifList(xpNotifsCache), 200);
      }
    }

    try {
      fetch(APP + '/' + USER_ROLE + '/api-marcar-notificacion', {
        method: 'POST',
        keepalive: true,
        headers: { 
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': CSRF
        },
        body: JSON.stringify({ id: id, csrf_token: CSRF })
      }).catch(() => {});
    } catch (e) {}

    // Navegación Deep Linking instantánea
    if (enlace && enlace !== '' && enlace !== '#') {
      closeXpNotifDropdown();
      window.location.href = enlace;
    }
  }

  // 2. Marcar todo como leído (idempotente y limpia la vista rápida al instante)
  async function xpMarcarTodoLeido(ev) {
    if (ev) ev.stopPropagation();
    
    // Limpiar inmediatamente las notificaciones de la vista rápida
    xpNotifsCache = [];
    xpUpdateBadges(0);
    xpRenderNotifList([]);

    try {
      const res = await fetch(APP + '/' + USER_ROLE + '/api-leer-notificaciones', {
        method: 'POST',
        headers: { 
          'Content-Type': 'application/x-www-form-urlencoded',
          'X-CSRF-TOKEN': CSRF
        },
        body: 'csrf_token=' + encodeURIComponent(CSRF)
      });
      const data = await res.json();
      if (data.ok) {
        xpUpdateBadges(0);
      }
    } catch(err) {
      console.error('[Xprod Fit] Error al marcar todas como leídas:', err);
    }
  }

  // 3. Sondeo silencioso (Silent Polling cada 30-35s)
  async function xpFetchNotificaciones(isBackground = true) {
    try {
      const res = await fetch(APP + '/' + USER_ROLE + '/api-notificaciones', {
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
      });
      if (res.status === 401) {
        try {
          const errData = await res.json();
          if (errData && errData.locked) {
            try { sessionStorage.removeItem('xp_lock_unlocked'); } catch (_) {}
            document.documentElement.classList.add('xp-app-locked');
          } else if (errData && errData.session_expired && errData.redirect) {
            window.location.href = errData.redirect;
          }
        } catch (_) {}
        return;
      }
      if (!res.ok) return;
      const data = await res.json();
      if (data.ok) {
        xpNotifsCache = data.notificaciones || [];
        xpUpdateBadges(data.unread_count || 0);

        const dd = document.getElementById('xpGlobalNotifDropdown');
        if (dd && (dd.classList.contains('active') || !isBackground)) {
          xpRenderNotifList(xpNotifsCache);
        }
      }
    } catch(err) {
      // Silencioso ante pérdidas transitorias de conexión
    }
  }

  // Listeners globales de inicialización y click-outside
  document.addEventListener('DOMContentLoaded', () => {
    // Escuchar triggers exclusivos de notificaciones (NUNCA enlaces de logout)
    document.querySelectorAll('.xp-bell-trigger, #btnNavNotif, #btnNotifToggle, #btnCliNotifToggle').forEach(btn => {
      if (btn.tagName === 'A' && btn.href && btn.href.includes('logout')) return;
      btn.onclick = (e) => toggleXpNotifDropdown(btn, e);
    });

    // Cierre suave al hacer clic fuera
    document.addEventListener('click', (e) => {
      const dd = document.getElementById('xpGlobalNotifDropdown');
      if (dd && dd.classList.contains('active')) {
        const isTrigger = e.target.closest('.xp-bell-trigger, #btnNavNotif, #btnNotifToggle, #btnCliNotifToggle');
        if (!dd.contains(e.target) && !isTrigger) {
          closeXpNotifDropdown();
        }
      }
    });

    // Cierre con tecla Escape
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeXpNotifDropdown();
    });

    // Sondeo silencioso diferido (usa primero el conteo SSR y evita bloquear la red al cambiar de módulo)
    setInterval(() => {
      if (!document.hidden && !document.body.classList.contains('is-typing')) {
        xpFetchNotificaciones(true);
      }
    }, 35000);
  });

  // Revalidar en foco de pestaña
  window.addEventListener('focus', () => xpFetchNotificaciones(true));

  async function aprobarAtletaBtn(targetId, accion, btnElement, ev) {
    if (ev && typeof ev.stopPropagation === 'function') ev.stopPropagation();
    else if (window.event && typeof window.event.stopPropagation === 'function') window.event.stopPropagation();

    const originalText = btnElement.innerText;
    btnElement.innerText = '...';
    btnElement.disabled = true;
    
    try {
      const res = await fetch(APP + '/entrenador/api-aprobar-atleta', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
          csrf_token: typeof CSRF !== 'undefined' ? CSRF : '',
          cliente_id: targetId,
          usuario_id: targetId,
          accion: accion 
        })
      });
      const data = await res.json();
      if (data.ok) {
        Swal.fire({
          icon: 'success',
          title: '¡Listo!',
          text: data.msg || 'Atleta activado exitosamente.',
          background: '#111827',
          color: '#fff',
          confirmButtonColor: '#9BA8AB'
        });
        const actionsContainer = btnElement.closest('.notif-actions');
        if (actionsContainer) {
          actionsContainer.innerHTML = '<span style="font-size:0.75rem; color:#4ade80; font-weight:600;"><i class="ti ti-check"></i> ' + (accion === 'aprobar' ? 'Atleta Aprobado' : 'Solicitud Rechazada') + '</span>';
        }
        if (window.location.href.includes('perfil-cliente')) {
          setTimeout(() => window.location.reload(), 1200);
        }
      } else {
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: data.msg || 'No se pudo procesar la solicitud.',
          background: '#111827',
          color: '#fff',
          confirmButtonColor: '#9BA8AB'
        });
        btnElement.innerText = originalText;
        btnElement.disabled = false;
      }
    } catch (err) {
      console.error(err);
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: 'Error de red o conexión.',
        background: '#111827',
        color: '#fff',
        confirmButtonColor: '#9BA8AB'
      });
      btnElement.innerText = originalText;
      btnElement.disabled = false;
    }
  }

  async function aprobarEntrenadorBtn(targetUid, accion, btnElement, ev) {
    if (ev && typeof ev.stopPropagation === 'function') ev.stopPropagation();
    else if (window.event && typeof window.event.stopPropagation === 'function') window.event.stopPropagation();

    const actionsContainer = btnElement.closest('.notif-actions');
    const allBtns = actionsContainer ? actionsContainer.querySelectorAll('button') : [btnElement];
    const originalHtml = btnElement.innerHTML;
    allBtns.forEach(b => b.disabled = true);
    btnElement.innerText = '...';

    try {
      const res = await fetch(APP + '/admin/api-aprobar-entrenador', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': typeof CSRF !== 'undefined' ? CSRF : ''
        },
        body: JSON.stringify({
          csrf_token: typeof CSRF !== 'undefined' ? CSRF : '',
          usuario_id: targetUid,
          accion: accion
        })
      });
      const data = await res.json();
      if (data.ok) {
        Swal.fire({
          icon: 'success',
          title: accion === 'aprobar' ? '¡Entrenador aprobado!' : 'Solicitud rechazada',
          text: data.msg || 'Solicitud procesada correctamente.',
          background: '#111827',
          color: '#fff',
          confirmButtonColor: '#9BA8AB'
        });
        if (actionsContainer) {
          actionsContainer.innerHTML = accion === 'aprobar'
            ? '<span style="font-size:0.75rem; color:#4ade80; font-weight:600;"><i class="ti ti-check"></i> Entrenador Aprobado</span>'
            : '<span style="font-size:0.75rem; color:#f87171; font-weight:600;"><i class="ti ti-x"></i> Solicitud Rechazada</span>';
        }
        xpFetchNotificaciones(true);
        if (window.location.href.includes('/admin/gestion')) {
          setTimeout(() => window.location.reload(), 1200);
        }
      } else {
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: data.msg || 'No se pudo procesar la solicitud.',
          background: '#111827',
          color: '#fff',
          confirmButtonColor: '#9BA8AB'
        });
        btnElement.innerHTML = originalHtml;
        allBtns.forEach(b => b.disabled = false);
      }
    } catch (err) {
      console.error(err);
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: 'Error de red o conexión.',
        background: '#111827',
        color: '#fff',
        confirmButtonColor: '#9BA8AB'
      });
      btnElement.innerHTML = originalHtml;
      allBtns.forEach(b => b.disabled = false);
    }
  }
</script>
<?php endif; ?>



<main class="xp-main">
<?php if ($rolUser === 'entrenador'):
  $membresiaHeader = obtenerEstadoMembresiaEntrenador((int)($_SESSION['user_id'] ?? 0));
  if (!empty($membresiaHeader['mostrar_banner'])):
    $esGracia = (($membresiaHeader['tipo_banner'] ?? '') === 'gracia');
    if ($esGracia):
?>
  <div class="xp-membresia-banner is-grace" role="status" style="margin: 0 0 16px 0; padding: 14px 18px; border-radius: 14px; display: flex; align-items: flex-start; gap: 13px; background: #fcebea; border: 1px solid rgba(155, 28, 28, 0.08); box-shadow: none;">
    <i class="ti ti-alert-circle" aria-hidden="true" style="color: #9b1c1c; font-size: 1.45rem; line-height: 1; flex-shrink: 0; margin-top: 2px;"></i>
    <div style="display:flex; flex-direction:column; gap:3px; min-width:0;">
      <strong style="font-size:0.98rem; font-weight:800; color:#111111; line-height:1.25;">Suscripción vencida</strong>
      <span style="font-size:0.86rem; font-weight:400; color:#1f1f1f; line-height:1.38;">
        <?= e($membresiaHeader['mensaje_alerta'] ?? '') ?>
      </span>
    </div>
  </div>
<?php else: ?>
  <div class="xp-membresia-banner is-reminder" role="status" style="margin: 0 0 16px 0; padding: 13px 16px; border-radius: 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; background: rgba(155, 168, 171, 0.14); border: 1px solid rgba(155, 168, 171, 0.42); box-shadow: 0 8px 24px rgba(0,0,0,0.22);">
    <div style="display:flex; align-items:center; gap:12px; flex:1; min-width:220px;">
      <div style="width:38px; height:38px; border-radius:12px; display:flex; align-items:center; justify-content:center; flex-shrink:0; background: rgba(155, 168, 171, 0.24); color: #CCD0CF; font-size:1.25rem;">
        <i class="ti ti-calendar-event"></i>
      </div>
      <div style="display:flex; flex-direction:column; gap:2px;">
        <span style="font-size:0.72rem; font-weight:800; text-transform:uppercase; letter-spacing:0.6px; color: var(--accent-light, #CCD0CF);">
          Recordatorio de Membresía Mensual
        </span>
        <span style="font-size:0.86rem; color:var(--text, #f8fafc); font-weight:500; line-height:1.35;">
          <?= e($membresiaHeader['mensaje_alerta'] ?? '') ?>
        </span>
      </div>
    </div>
    <span style="font-size:0.75rem; font-weight:700; padding:5px 11px; border-radius:99px; background:rgba(128,128,160,0.12); color:var(--text2, #e2e8f0); border:1px solid var(--border, rgba(255,255,255,0.1)); white-space:nowrap;">
      Corte: <?= e(date('d/m/Y', strtotime((string)$membresiaHeader['fecha_proximo_pago']))) ?>
    </span>
  </div>
<?php endif; endif; endif; ?>
<?php if ($flash): ?>
  <div id="flashMsg" class="flash-msg flash-<?= e($flash['type']) ?>">
    <i class="ti ti-<?= $flash['type'] === 'success' ? 'check' : 'alert-circle' ?>"></i>
    <?= e($flash['msg']) ?>
  </div>
<?php endif; ?>
