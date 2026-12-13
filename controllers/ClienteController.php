<?php
// controllers/ClienteController.php
requireRole('cliente');

// Failsafe: Asegurar que la sesion tenga inicializado el 'cliente_id'
if (empty($_SESSION['cliente_id']) && !empty($_SESSION['user_id'])) {
    $c = getDB()->prepare("SELECT id FROM clientes WHERE usuario_id = ?");
    $c->execute([$_SESSION['user_id']]);
    $cid = $c->fetchColumn();
    if ($cid) $_SESSION['cliente_id'] = $cid;
    else exit('Perfil de atleta no configurado.');
}
releaseSessionLockIfReadOnly();

$action = $segment[1] ?? 'dashboard';

match($action) {
    'dashboard'               => cliDashboard(),
    'rutinas'                 => cliRutinaLista(),
    'rutina-dia'              => cliRutinaDia(),
    'guardar-sesion'                => cliGuardarSesion(),
    'guardar-serie'                 => cliGuardarSerie(),
    'marcar-rutina'                 => cliMarcarRutina(),
    'iniciar-rutina'                => cliIniciarRutina(),
    'posponer-rutina'               => cliPosponerRutina(),
    'cancelar-aplazamiento'         => cliCancelarAplazamiento(),
    'solicitar-modificacion-atleta' => cliSolicitarModificacionAtleta(),
    'guardar-modificacion-directa'  => cliGuardarModificacionDirecta(),
    'estadisticas'                  => cliEstadisticas(),
    'api-dia-detalle'         => cliApiDiaDetalle(),
    'api-peso-historial'      => cliApiPesoHistorial(),
    'api-editar-peso'         => cliApiEditarPeso(),
    'api-nuevo-peso'          => cliApiNuevoPeso(),
    'api-tienda-get'          => cliApiTiendaGet(),
    'api-cambiar-password'    => cliApiCambiarPassword(),
    'api-subir-foto'          => cliApiSubirFoto(),
    'api-editar-perfil'       => cliApiEditarPerfil(),
    'api-guardar-pregunta'    => cliApiGuardarPregunta(),
    'api-tasa-bcv'            => cliApiTasaBcv(),
    'api-guardar-meta'        => cliApiGuardarMeta(),
    'api-progreso-ejercicios' => cliApiProgresoEjercicios(),
    'api-progreso-historial'  => cliApiProgresoHistorial(),
    'perfil'                  => cliPerfil(),
    'guardar-medidas'         => cliGuardarMedidas(),
    'pago'                    => cliPago(),
    'guardar-pago'            => cliGuardarPago(),
    'notificaciones'          => cliNotificaciones(),
    'api-notificaciones'      => cliApiNotificaciones(),
    'api-marcar-notificacion' => cliApiMarcarNotificacion(),
    'api-leer-notificaciones' => cliApiLeerNotificaciones(),
    'modificar-rutina'        => cliModificarRutina(),
    'guardar-modificacion'    => cliGuardarModificacion(),
    'guardar-dias'            => cliGuardarDias(),
    'reordenar-ejercicios'    => cliReordenarEjercicios(),
    'api-rutina-sync'         => cliApiRutinaSync(),
    default                   => cliDashboard(),
};

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  DASHBOARD DEL CLIENTE
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliDashboard(): void {
    $db        = getDB();
    $clienteId = $_SESSION['cliente_id'];

    // Rutina activa para el día de hoy
    $diaHoy = (int)date('N'); // 1 = Lunes, 7 = Domingo
    $diasNombres = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
    $nombreDiaHoy = $diasNombres[$diaHoy] ?? 'Hoy';

    // Comprobar si hoy ya entrenó una rutina (o completó sesión), priorizar esa rutina
    $stHoyRut = $db->prepare("
        SELECT rutina_id FROM sesion_series 
        WHERE cliente_id = ? AND fecha = CURDATE() 
        ORDER BY id DESC LIMIT 1
    ");
    $stHoyRut->execute([$clienteId]);
    $rutinaHoyEntrenada = (int)$stHoyRut->fetchColumn();

    $rutinaHoy = null;
    if ($rutinaHoyEntrenada > 0) {
        $stHoyActiva = $db->prepare("SELECT r.id, r.descripcion AS nombre, r.dias_semana, r.estado FROM rutinas r WHERE r.id = ? AND r.cliente_id = ?");
        $stHoyActiva->execute([$rutinaHoyEntrenada, $clienteId]);
        $rutinaHoy = $stHoyActiva->fetch() ?: null;
    }

    if (!$rutinaHoy) {
        $stRut = $db->prepare(
            "SELECT r.id, r.descripcion AS nombre, r.dias_semana, r.estado
             FROM rutinas r
             WHERE r.cliente_id = ?
             AND r.estado = 'en_progreso'
             AND (r.es_modificacion IS NULL OR r.es_modificacion = 0 OR r.estado_modificacion = 'aprobada')
             AND FIND_IN_SET(?, r.dias_semana) > 0
             ORDER BY r.creado_en DESC LIMIT 1"
        );
        $stRut->execute([$clienteId, $diaHoy]);
        $rutinaHoy = $stRut->fetch() ?: null;
    }

    // Comprobar si hoy es el día destino de una rutina aplazada
    if (!$rutinaHoy) {
        $stAplDest = $db->prepare("
            SELECT rutina_id FROM rutinas_aplazamientos 
            WHERE cliente_id = ? AND fecha_destino = CURDATE() AND estado = 'activo'
            LIMIT 1
        ");
        $stAplDest->execute([$clienteId]);
        $rAplId = (int)$stAplDest->fetchColumn();
        if ($rAplId > 0) {
            $stAplActiva = $db->prepare("SELECT r.id, r.descripcion AS nombre, r.dias_semana, r.estado FROM rutinas r WHERE r.id = ? AND r.cliente_id = ?");
            $stAplActiva->execute([$rAplId, $clienteId]);
            $rutinaHoy = $stAplActiva->fetch() ?: null;
        }
    }

    // Si la rutina programada para hoy fue aplazada para otro día, hoy pasa a descanso
    if ($rutinaHoy) {
        $stAplOrig = $db->prepare("
            SELECT id FROM rutinas_aplazamientos 
            WHERE cliente_id = ? AND rutina_id = ? AND fecha_origen = CURDATE() AND estado = 'activo'
            LIMIT 1
        ");
        $stAplOrig->execute([$clienteId, $rutinaHoy['id']]);
        if ($stAplOrig->fetchColumn()) {
            $rutinaHoy = null;
        }
    }

    $esRutinaDeHoy = ($rutinaHoy !== null);
    $rutinaActiva = $rutinaHoy; // ESTRICTO: NO FALLBACK A RUTINA DE OTRO DÍA

    // Determinar si hoy es día de descanso o falta rutina
    $estadoDiaHoy = obtenerEstadoDiasSemanaAtleta($db, $clienteId)[$diaHoy] ?? null;
    $esDescansoHoy = ($estadoDiaHoy && $estadoDiaHoy['color'] === 'azul');

    $numEjerciciosHoy = 0;
    $sesionHoyCompletada = false;
    if ($rutinaActiva) {
        try {
            $stCant = $db->prepare("SELECT COUNT(*) FROM ejercicios WHERE rutina_id = ?");
            $stCant->execute([$rutinaActiva['id']]);
            $numEjerciciosHoy = (int)$stCant->fetchColumn();

            // Verificar si la sesión de HOY ya fue marcada como completada
            $stSesHoy = $db->prepare("
                SELECT id FROM sesiones_asistencia 
                WHERE rutina_id = ? AND cliente_id = ? 
                  AND (DATE(inicio_en) = CURDATE() OR DATE(fin_en) = CURDATE()) 
                  AND estado = 'completada' 
                LIMIT 1
            ");
            $stSesHoy->execute([$rutinaActiva['id'], $clienteId]);
            $sesionHoyCompletada = (bool)$stSesHoy->fetch();
        } catch (\Throwable $e) {
            error_log('[Xprod Fit] Error verificando sesión de hoy: ' . $e->getMessage());
        }
    }

    // PrÃ³ximo pago
    $stPago = $db->prepare(
        "SELECT concepto, monto, fecha_vence, estado
         FROM pagos WHERE cliente_id = ? AND estado = 'pendiente'
         ORDER BY fecha_vence ASC LIMIT 1"
    );
    $stPago->execute([$clienteId]);
    $proximoPago = $stPago->fetch() ?: null;

    // Total sesiones completadas
    $stSes = $db->prepare(
        "SELECT COUNT(*) FROM sesiones_asistencia WHERE cliente_id = ? AND estado = 'completada'"
    );
    $stSes->execute([$clienteId]);
    $totalSesiones = (int)$stSes->fetchColumn();

    // Objetivos del cliente
    $stObj = $db->prepare(
        "SELECT oc.id, oc.nombre, oc.icono, oc.color
         FROM cliente_objetivos co
         JOIN objetivos_catalogo oc ON co.objetivo_id = oc.id
         WHERE co.cliente_id = ?"
    );
    $stObj->execute([$clienteId]);
    $objetivos = $stObj->fetchAll();

    // Peso actual, meta_detalle y entrenador asignado
    $stPeso = $db->prepare("SELECT peso_kg, altura_cm, objetivo, meta_detalle, entrenador_id FROM clientes WHERE id = ?");
    $stPeso->execute([$clienteId]);
    $medidas = $stPeso->fetch();

    $metaDetalle = null;
    if (!empty($medidas['meta_detalle'])) {
        $metaDetalle = json_decode($medidas['meta_detalle'], true);
    }

    // Rutinas pendientes
    $stRutPend = $db->prepare(
        "SELECT COUNT(*) FROM rutinas WHERE cliente_id = ? AND estado = 'pendiente'"
    );
    $stRutPend->execute([$clienteId]);
    $rutinasPendientes = (int)$stRutPend->fetchColumn();

    // Peso inicial (primer registro en historial) para calcular progreso
    $stHist = $db->prepare(
        "SELECT peso_kg FROM peso_historial WHERE cliente_id = ? ORDER BY fecha ASC LIMIT 1"
    );
    $stHist->execute([$clienteId]);
    $pesoInicial = (float)($stHist->fetchColumn() ?: ($medidas['peso_kg'] ?? 0));

    // Tienda: controlada por el entrenador del atleta (si tienda_activa == 1)
    $entAsignadoId   = (int)($medidas['entrenador_id'] ?? 0);
    $memEntCliente   = $entAsignadoId > 0 ? obtenerEstadoMembresiaEntrenador($entAsignadoId) : null;
    $tiendaActiva    = !empty($memEntCliente['tienda_activa']) ? 1 : 0;
    $tiendaNombre    = (string)($memEntCliente['tienda_nombre'] ?? 'SUPLEMENTOS');
    $tiendaWaNumero  = (string)($memEntCliente['whatsapp_numero'] ?? '');
    $tiendaWaMensaje = (string)($memEntCliente['whatsapp_mensaje'] ?? 'Hola, me interesa adquirir: {producto}');

    $tiendaSecciones = [];
    $tiendaProductos = [];
    if ($tiendaActiva === 1 && $entAsignadoId > 0) {
        $stSecs = $db->prepare("SELECT id, nombre FROM tienda_secciones WHERE entrenador_id = ? ORDER BY orden, nombre");
        $stSecs->execute([$entAsignadoId]);
        $tiendaSecciones = $stSecs->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($tiendaSecciones)) {
            $secIds = array_column($tiendaSecciones, 'id');
            $phSec = implode(',', array_fill(0, count($secIds), '?'));
            $params = array_merge([$entAsignadoId], $secIds);
            $stProd = $db->prepare(
                "SELECT id, seccion_id, nombre, descripcion, precio, imagen_path FROM tienda_productos
                 WHERE entrenador_id = ? AND seccion_id IN ($phSec) AND activo = 1 ORDER BY seccion_id, orden, id"
            );
            $stProd->execute($params);
            foreach ($stProd->fetchAll(PDO::FETCH_ASSOC) as $p) {
                $tiendaProductos[$p['seccion_id']][] = $p;
            }
        }
    }

    $pageTitle = 'Mi Panel';
    $stAj = $db->query("SELECT clave, valor FROM ajustes_globales");
    $ajustesGlobales = [];
    while($r = $stAj->fetch()) $ajustesGlobales[$r['clave']] = $r['valor'];
    
    // Obtener notificaciones aisladas exclusivamente para rol cliente
    $notificaciones = obtenerNotificacionesUsuario((int)$_SESSION['user_id'], 'cliente', 20, true);

    
    require BASE_DIR . '/views/cliente/dashboard.php';
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  LISTA DE RUTINAS ASIGNADAS AL ATLETA
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliRutinaLista(): void {
    // Redirigimos directamente a la agenda semanal
    redirect('cliente/rutina-dia');
}

/*─────────────────────────────────────────────────────────────
  API: SINCRONIZACIÓN AUTOMÁTICA EN RED DE RUTINA DEL ATLETA
  GET /cliente/api-rutina-sync
─────────────────────────────────────────────────────────────*/
function cliApiRutinaSync(): void {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    try {
        $db        = getDB();
        $clienteId = (int)($_SESSION['cliente_id'] ?? 0);
        $rutinaId  = (int)($_GET['rutina_id'] ?? 0);
        $diaReq    = (int)($_GET['dia'] ?? (int)date('N'));

        if ($rutinaId <= 0) {
            $stAct = $db->prepare("
                SELECT id FROM rutinas
                WHERE cliente_id = ? AND estado = 'en_progreso'
                  AND (es_modificacion IS NULL OR es_modificacion = 0 OR estado_modificacion = 'aprobada')
                  AND FIND_IN_SET(?, REPLACE(COALESCE(dias_semana, ''), ' ', ''))
                ORDER BY creado_en DESC, id DESC LIMIT 1
            ");
            $stAct->execute([$clienteId, $diaReq]);
            $rutinaId = (int)($stAct->fetchColumn() ?: 0);
        }

        if ($rutinaId <= 0) {
            echo json_encode(['ok' => true, 'hash' => 'none', 'rutina_id' => 0]);
            exit;
        }

        $stRut = $db->prepare("
            SELECT id, entrenador_id, descripcion, dias_semana, estado, plantilla_id, cardio_activo, cardio_tiempo, cardio_indicaciones
            FROM rutinas
            WHERE id = ? AND cliente_id = ?
            LIMIT 1
        ");
        $stRut->execute([$rutinaId, $clienteId]);
        $rutRow = $stRut->fetch(PDO::FETCH_ASSOC);

        if (!$rutRow) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => 'Rutina no encontrada o sin permisos.']);
            exit;
        }

        // Si la rutina fue reemplazada (ej. entrenador aprobó modificación o reasignó rutina)
        if ($rutRow && $rutRow['estado'] !== 'en_progreso') {
            $stNew = $db->prepare("
                SELECT id, entrenador_id, descripcion, dias_semana, estado, plantilla_id, cardio_activo, cardio_tiempo, cardio_indicaciones
                FROM rutinas
                WHERE cliente_id = ? AND estado = 'en_progreso'
                  AND (es_modificacion IS NULL OR es_modificacion = 0 OR estado_modificacion = 'aprobada')
                  AND FIND_IN_SET(?, REPLACE(COALESCE(dias_semana, ''), ' ', ''))
                ORDER BY creado_en DESC, id DESC LIMIT 1
            ");
            $stNew->execute([$clienteId, $diaReq]);
            $newRow = $stNew->fetch(PDO::FETCH_ASSOC);
            if ($newRow) {
                $rutRow   = $newRow;
                $rutinaId = (int)$newRow['id'];
            }
        }

        $stEj = $db->prepare("
            SELECT e.id, e.nombre, e.series, e.repeticiones, e.rir, e.nota_biomecanica,
                   e.tipo_implemento, e.unidad_carga, e.orden
            FROM ejercicios e
            WHERE e.rutina_id = ?
            ORDER BY e.orden ASC, e.id ASC
        ");
        $stEj->execute([$rutinaId]);
        $ejsRows = $stEj->fetchAll(PDO::FETCH_ASSOC);
        $entScopeRut = !empty($rutRow['entrenador_id']) ? (int)$rutRow['entrenador_id'] : null;
        $catMapa = CatalogoService::obtenerMapaPorNombre($db, $entScopeRut);
        foreach ($ejsRows as &$er) {
            $meta = $catMapa[mb_strtolower(trim((string)($er['nombre'] ?? '')), 'UTF-8')] ?? null;
            $er['cat_desc']              = $meta['descripcion'] ?? null;
            $er['cat_ind']               = $meta['indicaciones'] ?? null;
            $er['imagen_path']           = $meta['imagen_path'] ?? null;
            $er['imagen_demo_path']      = $meta['imagen_demo_path'] ?? null;
            $er['video_url']             = $meta['video_url'] ?? null;
            $er['configuracion_maquina'] = $meta['configuracion_maquina'] ?? null;
            $er['cat_imp']               = $meta['tipo_implemento'] ?? null;
            $er['cat_uni']               = $meta['unidad_carga'] ?? null;
        }
        unset($er);

        $psRows = [];
        ensureRoutineRestAndRirSchema($db);
        $plantillaId = (int)($rutRow['plantilla_id'] ?? 0);
        if ($plantillaId > 0) {
            $stPs = $db->prepare("
                SELECT pe.orden, COALESCE(pe.nombre_override, ce.nombre, '') AS nombre, pe.descanso_segundos,
                       ps.numero_serie, ps.tipo_serie, ps.reps_objetivo, ps.kg_objetivo, ps.rir,
                       ps.descanso_segundos AS serie_descanso_segundos
                FROM plantilla_ejercicios pe
                LEFT JOIN catalogo_ejercicios ce ON ce.id = pe.catalogo_id
                LEFT JOIN plantilla_series ps ON ps.plantilla_ej_id = pe.id
                WHERE pe.plantilla_id = ?
                ORDER BY pe.orden ASC, ps.numero_serie ASC
            ");
            $stPs->execute([$plantillaId]);
            $psRows = $stPs->fetchAll(PDO::FETCH_ASSOC);
        }

        // Series realizadas o modificadas hoy (para sincronizar progreso y pesos en vivo)
        $stSeries = $db->prepare("
            SELECT ss.ejercicio_id, ss.numero_serie, ss.reps_realizadas, ss.rir_realizado, ss.peso_usado, ss.completado, ss.tipo_serie
            FROM sesion_series ss
            WHERE ss.cliente_id = ? AND ss.fecha = CURDATE() AND ss.ejercicio_id IN
                  (SELECT id FROM ejercicios WHERE rutina_id = ?)
            ORDER BY ss.ejercicio_id, ss.numero_serie
        ");
        $stSeries->execute([$clienteId, $rutinaId]);
        $seriesRows = $stSeries->fetchAll(PDO::FETCH_ASSOC);

        $hash = md5(json_encode([$rutRow, $ejsRows, $psRows, $seriesRows], JSON_UNESCAPED_UNICODE));
        echo json_encode([
            'ok'        => true,
            'hash'      => $hash,
            'rutina_id' => $rutinaId
        ]);
    } catch (\Throwable $e) {
        error_log('[cliApiRutinaSync] ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'msg' => 'Error al sincronizar la rutina.']);
    }
    exit;
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  RUTINA DEL DÃA
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliRutinaDia(): void {
    $db        = getDB();
    $clienteId = $_SESSION['cliente_id'];
    $rutinaId  = (int)($_GET['rutina'] ?? 0);
    $diaReq    = (int)($_GET['dia'] ?? 0);

    $diaHoy = (int)date('N');

    // Obtener las rutinas activas para armar los tabs (persistencia cíclica activa ordenada por fecha DESC)
    $stTodas = $db->prepare(
        "SELECT id, dias_semana, " . cliSqlNombreRutina('rutinas') . " AS nombre, descripcion FROM rutinas 
         WHERE cliente_id = ? 
           AND estado = 'en_progreso'
           AND (es_modificacion IS NULL OR es_modificacion = 0 OR estado_modificacion = 'aprobada')
         ORDER BY creado_en DESC, id DESC"
    );
    $stTodas->execute([$clienteId]);
    $todasRutinas = $stTodas->fetchAll();

    $rutinaPorDia = [];
    $diasConRutinaConfigurada = [];
    foreach ($todasRutinas as $r) {
        $dArr = $r['dias_semana'] ? explode(',', $r['dias_semana']) : [];
        foreach ($dArr as $d) {
            $d = (int)$d;
            if ($d >= 1 && $d <= 7) {
                $diasConRutinaConfigurada[$d] = true;
                if (!isset($rutinaPorDia[$d])) {
                    $rutinaPorDia[$d] = (int)$r['id'];
                }
            }
        }
    }

    // Comprobar aplazamientos activos y vigentes (fecha_destino >= hoy) para este atleta
    $stAplazados = $db->prepare("
        SELECT id, rutina_id, fecha_origen, fecha_destino, dia_destino 
        FROM rutinas_aplazamientos 
        WHERE cliente_id = ? AND estado = 'activo' AND fecha_destino >= CURDATE()
    ");
    $stAplazados->execute([$clienteId]);
    $aplazamientosActivos = $stAplazados->fetchAll();

    $diasNombres = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
    $hoyFecha = date('Y-m-d');
    $aplazamientosPorDiaDestino = [];
    $aplazamientosPorDiaOrigen  = [];

    foreach ($aplazamientosActivos as &$ap) {
        $dDest = (int)$ap['dia_destino'];
        $ap['nombre_dia_destino'] = $diasNombres[$dDest] ?? "Día $dDest";

        // Determinar el día de la semana de origen exacto
        $dOrig = (int)(new DateTimeImmutable($ap['fecha_origen']))->format('N');
        $stR = $db->prepare("SELECT dias_semana FROM rutinas WHERE id = ?");
        $stR->execute([$ap['rutina_id']]);
        $diasSemanaR = explode(',', (string)$stR->fetchColumn());
        $diasSemanaR = array_map('intval', array_filter($diasSemanaR));

        if (!in_array($dOrig, $diasSemanaR, true) && !empty($diasSemanaR)) {
            if (in_array(5, $diasSemanaR, true) && $dOrig === 6) {
                $dOrig = 5;
            } elseif (in_array($diaHoy, $diasSemanaR, true)) {
                $dOrig = $diaHoy;
            } else {
                $dOrig = end($diasSemanaR);
            }
        }
        $ap['dia_origen'] = $dOrig;
        $ap['nombre_dia_origen'] = $diasNombres[$dOrig] ?? "Día $dOrig";

        if ($dDest >= 1 && $dDest <= 7) {
            $aplazamientosPorDiaDestino[$dDest] = $ap;
            // La rutina aplazada se vincula a su día destino para que esté disponible allí
            $rutinaPorDia[$dDest] = (int)$ap['rutina_id'];
        }

        if ($dOrig >= 1 && $dOrig <= 7) {
            $aplazamientosPorDiaOrigen[$dOrig] = $ap;
            // En el día de origen la rutina fue aplazada: NO debe figurar activa para entrenar en este día
            if (isset($rutinaPorDia[$dOrig]) && $rutinaPorDia[$dOrig] === (int)$ap['rutina_id']) {
                unset($rutinaPorDia[$dOrig]);
            }
        }
    }
    unset($ap);

    // DÍAS A MOSTRAR EN LOS TABS: EXCLUSIVAMENTE DÍAS QUE TIENEN RUTINA O APLAZAMIENTO
    $diasTabs = array_keys($diasConRutinaConfigurada);
    foreach ($aplazamientosActivos as $ap) {
        $dDest = (int)$ap['dia_destino'];
        if ($dDest >= 1 && $dDest <= 7 && !in_array($dDest, $diasTabs, true)) {
            $diasTabs[] = $dDest;
        }
        if (!empty($ap['dia_origen']) && !in_array($ap['dia_origen'], $diasTabs, true)) {
            $diasTabs[] = $ap['dia_origen'];
        }
    }

    if (empty($diasTabs)) {
        $diasTabs = [1, 2, 3, 4, 5];
    } else {
        $diasTabs = array_values(array_unique($diasTabs));
        sort($diasTabs);
    }

    // Determinar día activo respetando exclusivamente los tabs disponibles
    if ($diaReq >= 1 && $diaReq <= 7 && in_array($diaReq, $diasTabs, true)) {
        $diaActivo = $diaReq;
    } elseif (in_array($diaHoy, $diasTabs, true)) {
        $diaActivo = $diaHoy;
    } else {
        $diaActivo = $diasTabs[0] ?? 1;
    }

    // Aplazamiento de origen activo únicamente para el día actualmente visualizado (no contaminar otros días)
    $aplazamientoOrigenActivo = $aplazamientosPorDiaOrigen[$diaActivo] ?? null;
    $aplazamientoHoyActivo    = $aplazamientoOrigenActivo;

    // Comprobar si hoy se entrenó o completó alguna rutina
    $stHoyRut = $db->prepare("
        SELECT rutina_id FROM sesion_series 
        WHERE cliente_id = ? AND fecha = CURDATE() 
        ORDER BY id DESC LIMIT 1
    ");
    $stHoyRut->execute([$clienteId]);
    $rutinaHoyEntrenada = (int)$stHoyRut->fetchColumn();

    if (!$rutinaHoyEntrenada) {
        $stHoySes = $db->prepare("
            SELECT rutina_id FROM sesiones_asistencia 
            WHERE cliente_id = ? AND (DATE(inicio_en) = CURDATE() OR DATE(fin_en) = CURDATE()) 
            ORDER BY id DESC LIMIT 1
        ");
        $stHoySes->execute([$clienteId]);
        $rutinaHoyEntrenada = (int)$stHoySes->fetchColumn();
    }

    // Si hoy hubo actividad en una rutina específica, vincularla al día de hoy
    if ($rutinaHoyEntrenada > 0 && $diaHoy >= 1 && $diaHoy <= 7) {
        $rutinaPorDia[$diaHoy] = $rutinaHoyEntrenada;
        if (!$rutinaId && $diaActivo === $diaHoy) {
            $rutinaId = $rutinaHoyEntrenada;
        }
    }

    // Cargar la rutina del día activo (sin fallback a otras rutinas para evitar mostrar rutinas en días no asignados)
    if (!$rutinaId && isset($rutinaPorDia[$diaActivo])) {
        $rutinaId = $rutinaPorDia[$diaActivo];
    }

    $rutina = null;
    $ejercicios = [];
    $sesActiva = null;

    if ($rutinaId) {
        $stRut = $db->prepare(
            "SELECT r.id, r.entrenador_id, r.plantilla_id, r.descripcion, r.dias_semana, r.estado, r.cardio_activo, r.cardio_tiempo, r.cardio_indicaciones, u.nombre AS entrenador
             FROM rutinas r
             JOIN usuarios u ON r.entrenador_id = u.id
             WHERE r.id = ? AND r.cliente_id = ?"
        );
        $stRut->execute([$rutinaId, $clienteId]);
        $rutina = $stRut->fetch();
        
        if ($rutina) {
            ensureRoutineRestAndRirSchema($db);
            // Ejercicios + progreso de series de hoy (con media del catálogo y tipo_implemento/unidad_carga)
            $stEj = $db->prepare(
                "SELECT e.id, e.nombre, e.series, e.repeticiones, e.rir, e.descansos_json, e.descripcion, e.nota_biomecanica, e.orden,
                        COALESCE(e.tipo_implemento, 'barra') AS tipo_implemento,
                        COALESCE(e.unidad_carga, 'kg')       AS unidad_carga,
                        COALESCE(s.completado, 0) AS completado, COALESCE(s.reps_realizadas, 0) AS reps_realizadas,
                        s.peso_usado,
                        e.imagen_path, e.imagen_demo_path, e.video_path, e.video_url
                 FROM ejercicios e
                 LEFT JOIN sesiones s ON s.ejercicio_id = e.id
                   AND s.cliente_id = ? AND s.fecha = CURDATE()
                 WHERE e.rutina_id = ?
                 ORDER BY e.orden"
            );
            $stEj->execute([$clienteId, $rutinaId]);
            $ejercicios = $stEj->fetchAll();
            $catMapaEnt = CatalogoService::obtenerMapaPorNombre($db, !empty($rutina['entrenador_id']) ? (int)$rutina['entrenador_id'] : null);
            foreach ($ejercicios as &$ejItem) {
                $meta = $catMapaEnt[mb_strtolower(trim((string)($ejItem['nombre'] ?? '')), 'UTF-8')] ?? null;
                $ejItem['categoria_id']   = (int)($meta['categoria_id'] ?? 0);
                $ejItem['grupo_muscular'] = (string)($meta['grupo_muscular'] ?? '');
                if (empty($ejItem['imagen_path']) && !empty($meta['imagen_path']))           $ejItem['imagen_path']      = $meta['imagen_path'];
                if (empty($ejItem['imagen_demo_path']) && !empty($meta['imagen_demo_path'])) $ejItem['imagen_demo_path'] = $meta['imagen_demo_path'];
                if (empty($ejItem['video_path']) && !empty($meta['video_path']))             $ejItem['video_path']       = $meta['video_path'];
                if (empty($ejItem['video_url']) && !empty($meta['video_url']))               $ejItem['video_url']        = $meta['video_url'];
                if (empty($ejItem['nota_biomecanica']) && !empty($meta['indicaciones']))     $ejItem['nota_biomecanica'] = $meta['indicaciones'];
            }
            unset($ejItem);

            // Cargar series individuales guardadas HOY para cada ejercicio
            $stSeries = $db->prepare(
                "SELECT ejercicio_id, numero_serie, reps_realizadas, rir_realizado, peso_usado, completado, tipo_serie,
                        tipo_implemento, unidad_carga, peso_por_lado, kg_real
                 FROM sesion_series
                 WHERE cliente_id = ? AND fecha = CURDATE() AND ejercicio_id IN
                       (SELECT id FROM ejercicios WHERE rutina_id = ?)
                 ORDER BY ejercicio_id, numero_serie"
            );
            $stSeries->execute([$clienteId, $rutinaId]);
            $seriesRows = $stSeries->fetchAll();

            // Indexar series por ejercicio_id
            $seriesPorEjercicio = [];
            foreach ($seriesRows as $sr) {
                $seriesPorEjercicio[$sr['ejercicio_id']][$sr['numero_serie']] = $sr;
            }

            // Series previas (semana / sesión anterior) para referencia sutil
            $stSeriesPrev = $db->prepare(
                "SELECT ss.ejercicio_id, ss.numero_serie, ss.reps_realizadas, ss.rir_realizado, ss.peso_usado,
                        ss.tipo_implemento, ss.unidad_carga, ss.peso_por_lado, ss.fecha
                 FROM sesion_series ss
                 INNER JOIN (
                     SELECT ejercicio_id, MAX(fecha) as max_fecha
                     FROM sesion_series
                     WHERE cliente_id = ? AND fecha < CURDATE() AND completado = 1
                       AND ejercicio_id IN (SELECT id FROM ejercicios WHERE rutina_id = ?)
                     GROUP BY ejercicio_id
                 ) ult ON ss.ejercicio_id = ult.ejercicio_id AND ss.fecha = ult.max_fecha
                 WHERE ss.cliente_id = ? AND ss.completado = 1
                 ORDER BY ss.ejercicio_id, ss.numero_serie"
            );
            $stSeriesPrev->execute([$clienteId, $rutinaId, $clienteId]);
            $prevRows = $stSeriesPrev->fetchAll();
            $prevPorEjercicio = [];
            foreach ($prevRows as $pr) {
                $prevPorEjercicio[$pr['ejercicio_id']][$pr['numero_serie']] = $pr;
            }

            // Tipos, detalles de series y descansos configurados en plantilla si la rutina tiene plantilla_id
            $tiposPorPlantilla = [];
            $seriesPorPlantilla = [];
            $descansosPorPlantilla = [];
            $descansoLegacyPorPlantilla = [];
            if (!empty($rutina['plantilla_id'])) {
                $stPlSeries = $db->prepare(
                    "SELECT pe.orden, pe.descanso_segundos AS ej_descanso,
                            ps.numero_serie, ps.tipo_serie, ps.kg_objetivo, ps.reps_objetivo, ps.rir,
                            ps.descanso_segundos AS serie_descanso
                     FROM plantilla_ejercicios pe
                     LEFT JOIN plantilla_series ps ON ps.plantilla_ej_id = pe.id
                     WHERE pe.plantilla_id = ?
                     ORDER BY pe.orden, ps.numero_serie"
                );
                $stPlSeries->execute([(int)$rutina['plantilla_id']]);
                foreach ($stPlSeries->fetchAll(PDO::FETCH_ASSOC) as $ps) {
                    $ord = (int)$ps['orden'];
                    if (!array_key_exists($ord, $descansoLegacyPorPlantilla) && $ps['ej_descanso'] !== null) {
                        $descansoLegacyPorPlantilla[$ord] = (int)$ps['ej_descanso'];
                    }
                    if ($ps['numero_serie'] !== null) {
                        $numS = (int)$ps['numero_serie'];
                        $tiposPorPlantilla[$ord][$numS] = $ps['tipo_serie'];
                        $seriesPorPlantilla[$ord][$numS] = $ps;
                        if ($ps['serie_descanso'] !== null && (int)$ps['serie_descanso'] > 0) {
                            $descansosPorPlantilla[$ord][$numS] = min(3600, (int)$ps['serie_descanso']);
                        }
                    }
                }
            }

            // Combinar ejercicios con sus series, configuración de tipo y descansos por serie
            foreach ($ejercicios as &$ej) {
                $ord = (int)$ej['orden'];
                $ej['series_hoy'] = $seriesPorEjercicio[$ej['id']] ?? [];
                $ej['series_completadas'] = count(array_filter($ej['series_hoy'], fn($s) => $s['completado']));
                $ej['series_previas'] = $prevPorEjercicio[$ej['id']] ?? [];
                $ej['tipos_configurados'] = $tiposPorPlantilla[$ord] ?? [];
                $ej['series_configuradas'] = $seriesPorPlantilla[$ord] ?? [];
                $ej['rir_desmarcado'] = ($ej['rir'] === null);
                $descRaw = !empty($ej['descansos_json'])
                    ? $ej['descansos_json']
                    : ($descansosPorPlantilla[$ord] ?? null);
                $ej['descansos'] = xpNormalizarDescansosMap(
                    $descRaw,
                    $descansoLegacyPorPlantilla[$ord] ?? null,
                    max(1, (int)$ej['series'])
                );
            }
            unset($ej);

            $rutina['ejercicios'] = $ejercicios;

            $rutina['dias'] = $rutina['dias_semana'] ? explode(',', $rutina['dias_semana']) : [];

            // Sesión activa de hoy
            $stSes = $db->prepare(
                "SELECT id FROM sesiones_asistencia
                 WHERE rutina_id = ? AND cliente_id = ? AND estado = 'iniciada' 
                   AND DATE(inicio_en) = CURDATE() LIMIT 1"
            );
            $stSes->execute([$rutinaId, $clienteId]);
            $sesActiva = $stSes->fetch() ?: null;
            $sesionIniciada = !empty($sesActiva);

            // Comprobar si el entrenamiento de hoy ya fue completado
            $stHoyComp = $db->prepare(
                "SELECT id FROM sesiones_asistencia
                 WHERE rutina_id = ? AND cliente_id = ? 
                   AND (DATE(inicio_en) = CURDATE() OR DATE(fin_en) = CURDATE()) 
                   AND estado = 'completada' LIMIT 1"
            );
            $stHoyComp->execute([$rutinaId, $clienteId]);
            $sesionHoyCompletada = (bool)$stHoyComp->fetch();
        } else {
            $rutinaId = 0; // Fallback to empty state
            $sesionHoyCompletada = false;
            $sesionIniciada = false;
        }
    }

    $stEntCli = $db->prepare("SELECT entrenador_id FROM clientes WHERE id = ? LIMIT 1");
    $stEntCli->execute([$clienteId]);
    $entScopeCli = (int)($stEntCli->fetchColumn() ?: 0);
    $categorias = [];
    try {
        $categorias = $db->query("SELECT id, nombre, grupo, icono FROM categorias_musculares ORDER BY orden ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (\Throwable $e) {
        $categorias = [];
    }
    $catalogoVis = CatalogoService::obtenerEjerciciosVisibles($db, $entScopeCli > 0 ? $entScopeCli : null);
    $catalogo = array_map(static fn(array $c): array => [
        'id'               => (int)$c['id'],
        'nombre'           => (string)$c['nombre'],
        'categoria_id'     => $c['categoria_id'],
        'grupo_muscular'   => $c['grupo_muscular'],
        'tipo_implemento'  => $c['tipo_implemento'] ?: 'barra',
        'unidad_carga'     => $c['unidad_carga'] ?: 'kg',
        'categoria_nombre' => $c['categoria_nombre'] ?: ($c['grupo_muscular'] ?: 'General'),
    ], $catalogoVis);
    usort($catalogo, static fn(array $a, array $b): int => [$a['categoria_nombre'], $a['nombre']] <=> [$b['categoria_nombre'], $b['nombre']]);

    // Construir los próximos días disponibles para el carrusel de aplazamiento
    $proximosDiasDisponibles = [];
    $hoyTimestamp = strtotime($hoyFecha);
    for ($i = 1; $i <= 6; $i++) {
        $f = date('Y-m-d', strtotime("+$i day", $hoyTimestamp));
        $dNum = (int)date('N', strtotime($f));
        $rIdProg = $rutinaPorDia[$dNum] ?? null;
        $rNomProg = '';
        if ($rIdProg) {
            foreach ($todasRutinas as $tr) {
                if ((int)$tr['id'] === (int)$rIdProg) {
                    $rNomProg = !empty($tr['nombre']) ? $tr['nombre'] : (!empty($tr['descripcion']) ? $tr['descripcion'] : "Rutina #{$tr['id']}");
                    break;
                }
            }
        }
        $esSeleccionado = ($aplazamientoHoyActivo && $aplazamientoHoyActivo['fecha_destino'] === $f);
        $proximosDiasDisponibles[] = [
            'fecha'          => $f,
            'dia_num'        => $dNum,
            'dia_nombre'     => ($i === 1) ? 'Mañana' : ($diasNombres[$dNum] ?? ''),
            'dia_semana'     => $diasNombres[$dNum] ?? '',
            'fecha_corta'    => date('j M', strtotime($f)),
            'rutina_nombre'  => $rNomProg,
            'es_seleccionado'=> $esSeleccionado
        ];
    }

    $pageTitle = 'Agenda Semanal';
    require BASE_DIR . '/views/cliente/rutina_dia.php';
}

function cliGuardarSerie(): void {
    csrfCheck();
    try {
        $db          = getDB();
        ensureRoutineRestAndRirSchema($db);
        $clienteId   = (int)$_SESSION['cliente_id'];
        $ejercicioId = (int)($_POST['ejercicio_id'] ?? 0);
        $numSerie    = (int)($_POST['numero_serie']  ?? 0);
        $rawReps     = trim((string)($_POST['reps'] ?? ''));
        $rawPeso     = trim((string)($_POST['peso'] ?? ''));
        $rawRir      = trim((string)($_POST['rir'] ?? ($_POST['rir_realizado'] ?? '')));
        $rawUnidad   = strtolower(trim((string)($_POST['unidad_carga'] ?? '')));
        $rawTipoImp  = strtolower(trim((string)($_POST['tipo_implemento'] ?? '')));
        $tipoSerie   = strtolower(trim((string)($_POST['tipo_serie'] ?? 'normal')));
        if (!in_array($tipoSerie, ['normal', 'calentamiento', 'fallo', 'drop'], true)) {
            $tipoSerie = 'normal';
        }

        // Sanitizar fecha real del entrenamiento (preserva fecha en caso de sync offline)
        $fechaEntrenamiento = trim((string)($_POST['fecha_entrenamiento'] ?? ''));
        $hoy = date('Y-m-d');
        $fechaReal = $hoy;
        if ($fechaEntrenamiento && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEntrenamiento)) {
            if ($fechaEntrenamiento <= $hoy && $fechaEntrenamiento >= date('Y-m-d', strtotime('-14 days'))) {
                $fechaReal = $fechaEntrenamiento;
            }
        }

        if ($ejercicioId < 1 || $numSerie < 1 || $numSerie > 12) {
            http_response_code(422);
            jsonOut(false, 'El número de serie no puede superar el límite de 12.');
        }

        $accion = strtolower(trim((string)($_POST['accion'] ?? 'guardar')));
        if ($accion === 'desmarcar') {
            $db->beginTransaction();
            $db->prepare("DELETE FROM sesion_series WHERE ejercicio_id = ? AND cliente_id = ? AND fecha = ? AND numero_serie = ?")
               ->execute([$ejercicioId, $clienteId, $fechaReal, $numSerie]);

            $stCheck = $db->prepare("SELECT COUNT(*) FROM sesion_series WHERE ejercicio_id = ? AND cliente_id = ? AND fecha = ? AND completado = 1");
            $stCheck->execute([$ejercicioId, $clienteId, $fechaReal]);
            $quedan = (int)$stCheck->fetchColumn();

            if ($quedan === 0) {
                $db->prepare("DELETE FROM sesiones WHERE ejercicio_id = ? AND cliente_id = ? AND fecha = ?")
                   ->execute([$ejercicioId, $clienteId, $fechaReal]);
            } else {
                $db->prepare("UPDATE sesiones SET reps_realizadas = (SELECT MAX(reps_realizadas) FROM sesion_series WHERE ejercicio_id=? AND cliente_id=? AND fecha=?), peso_usado = (SELECT MAX(peso_usado) FROM sesion_series WHERE ejercicio_id=? AND cliente_id=? AND fecha=?) WHERE ejercicio_id = ? AND cliente_id = ? AND fecha = ?")
                   ->execute([$ejercicioId, $clienteId, $fechaReal, $ejercicioId, $clienteId, $fechaReal, $ejercicioId, $clienteId, $fechaReal]);
            }

            $db->commit();
            jsonOut(true, 'Serie desmarcada.', ['desmarcado' => true]);
            return;
        }

        // Obtener configuración del ejercicio
        $stEjInfo = $db->prepare("SELECT nombre, tipo_implemento, unidad_carga FROM ejercicios WHERE id = ?");
        $stEjInfo->execute([$ejercicioId]);
        $ejInfo = $stEjInfo->fetch();

        $tipoImplemento = in_array($rawTipoImp, ['mancuerna', 'barra', 'polea_maquina', 'sin_peso'], true)
            ? $rawTipoImp
            : ($ejInfo['tipo_implemento'] ?? 'barra');

        $unidadCarga = in_array($rawUnidad, ['kg', 'lbs', 'placas', 'ninguna'], true)
            ? $rawUnidad
            : ($ejInfo['unidad_carga'] ?? 'kg');

        if ($tipoImplemento === 'sin_peso') {
            $unidadCarga = 'ninguna';
        }

        // Validación de repeticiones (máximo 100 reps)
        $reps = null;
        if ($rawReps !== '') {
            if (!ctype_digit($rawReps) || (int)$rawReps > 100) {
                http_response_code(422);
                jsonOut(false, 'Las repeticiones no pueden superar 100 reps.');
            }
            $reps = (int)$rawReps;
        }

        // Validación y cálculo de carga según implemento y unidad
        $pesoUsado   = null;
        $pesoPorLado = null;
        $kgReal      = null;

        if ($tipoImplemento === 'sin_peso' || $unidadCarga === 'ninguna') {
            $pesoUsado   = 0.00;
            $kgReal      = 0.00;
            $pesoPorLado = null;
            $unidadCarga = 'ninguna';
        } else {
            if ($rawPeso !== '') {
                $rawPeso = str_replace(',', '.', $rawPeso);
                if (!is_numeric($rawPeso) || (float)$rawPeso < 0) {
                    http_response_code(422);
                    jsonOut(false, 'El peso o placas debe ser un valor positivo.');
                }
                $valNumeric = round((float)$rawPeso, 2);

                if ($tipoImplemento === 'mancuerna') {
                    $maxAllowed = ($unidadCarga === 'lbs') ? 450 : 200;
                    $unitTxt = ($unidadCarga === 'lbs') ? 'lbs' : 'kg';
                    if ($valNumeric > $maxAllowed) {
                        http_response_code(422);
                        jsonOut(false, "El peso en mancuernas no puede superar los {$maxAllowed} {$unitTxt} por lado.");
                    }
                    // Carga ingresada = peso de cada mancuerna (por mano / por lado)
                    $pesoUsado   = $valNumeric;
                    $pesoPorLado = $valNumeric;
                    if ($unidadCarga === 'lbs') {
                        $kgReal = round(($valNumeric * 2) / 2.20462, 2);
                    } else {
                        $kgReal = round($valNumeric * 2, 2);
                    }
                } elseif ($tipoImplemento === 'polea_maquina') {
                    if ($unidadCarga === 'placas') {
                        if ($valNumeric > 40) {
                            http_response_code(422);
                            jsonOut(false, 'El límite máximo es de 40 placas en máquinas de polea.');
                        }
                        $kgReal = $valNumeric;
                    } elseif ($unidadCarga === 'lbs') {
                        if ($valNumeric > 1000) {
                            http_response_code(422);
                            jsonOut(false, 'El peso en polea no puede superar las 1000 lbs.');
                        }
                        $kgReal = round($valNumeric / 2.20462, 2);
                    } else {
                        if ($valNumeric > 500) {
                            http_response_code(422);
                            jsonOut(false, 'El peso en polea no puede superar los 500 kg.');
                        }
                        $kgReal = $valNumeric;
                    }
                    $pesoUsado   = $valNumeric;
                    $pesoPorLado = null;
                } else {
                    if ($unidadCarga === 'lbs') {
                        if ($valNumeric > 1100) {
                            http_response_code(422);
                            jsonOut(false, 'El peso en barra no puede superar las 1100 lbs.');
                        }
                        $kgReal = round($valNumeric / 2.20462, 2);
                    } else {
                        if ($valNumeric > 500) {
                            http_response_code(422);
                            jsonOut(false, 'El peso en barra no puede superar los 500 kg.');
                        }
                        $kgReal = $valNumeric;
                    }
                    $pesoUsado   = $valNumeric;
                    $pesoPorLado = null;
                }
            }
        }

        $db->beginTransaction();

        // Verificar que el ejercicio pertenezca a una rutina del cliente
        $stCheck = $db->prepare(
            "SELECT e.id FROM ejercicios e JOIN rutinas r ON r.id = e.rutina_id WHERE e.id = ? AND r.cliente_id = ?"
        );
        $stCheck->execute([$ejercicioId, $clienteId]);
        if (!$stCheck->fetch()) {
            $db->rollBack();
            http_response_code(404);
            jsonOut(false, 'Ese ejercicio no pertenece a tus rutinas.');
        }

        // Validación opcional de RIR realizado (0..5)
        $rirRealizado = null;
        if ($rawRir !== '' && is_numeric($rawRir)) {
            $rirRealizado = max(0, min(5, (int)$rawRir));
        }

        // Historial permanente en sesion_series (upsert)
        $stSerie = $db->prepare(
            "INSERT INTO sesion_series
                (ejercicio_id, rutina_id, rutina_nombre, ejercicio_nombre, equipamiento,
                 cliente_id, fecha, numero_serie, reps_realizadas, rir_realizado, peso_usado, completado, tipo_serie,
                 tipo_implemento, unidad_carga, peso_por_lado, kg_real)
             SELECT e.id, r.id, " . cliSqlNombreRutina('r') . ", e.nombre,
                    (SELECT c.equipamiento FROM catalogo_ejercicios c
                      WHERE c.nombre = e.nombre AND c.equipamiento IS NOT NULL
                        AND COALESCE(c.oculto, 0) = 0
                        AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL)
                      ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC LIMIT 1),
                    r.cliente_id, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?
               FROM ejercicios e
               JOIN rutinas r ON r.id = e.rutina_id
              WHERE e.id = ? AND r.cliente_id = ?
             ON DUPLICATE KEY UPDATE
                reps_realizadas = VALUES(reps_realizadas),
                rir_realizado   = VALUES(rir_realizado),
                peso_usado      = VALUES(peso_usado),
                completado      = 1,
                tipo_serie      = VALUES(tipo_serie),
                tipo_implemento = VALUES(tipo_implemento),
                unidad_carga    = VALUES(unidad_carga),
                peso_por_lado   = VALUES(peso_por_lado),
                kg_real         = VALUES(kg_real)"
        );
        $stSerie->execute([
            $fechaReal, $numSerie, $reps, $rirRealizado, $pesoUsado, $tipoSerie,
            $tipoImplemento, $unidadCarga, $pesoPorLado, $kgReal,
            $ejercicioId, $clienteId
        ]);

// Serie guardada o actualizada correctamente

        // Actualizar también sesiones (resumen: max reps de las series guardadas en fechaReal)
        $db->prepare(
            "INSERT INTO sesiones (ejercicio_id, cliente_id, reps_realizadas, peso_usado, completado, fecha)
             SELECT ?, ?, MAX(reps_realizadas), MAX(peso_usado), 1, ?
             FROM sesion_series WHERE ejercicio_id=? AND cliente_id=? AND fecha=?
             ON DUPLICATE KEY UPDATE
               reps_realizadas=(SELECT MAX(reps_realizadas) FROM sesion_series WHERE ejercicio_id=? AND cliente_id=? AND fecha=?),
               peso_usado=(SELECT MAX(peso_usado) FROM sesion_series WHERE ejercicio_id=? AND cliente_id=? AND fecha=?),
               completado=1"
        )->execute([$ejercicioId, $clienteId, $fechaReal, $ejercicioId, $clienteId, $fechaReal, $ejercicioId, $clienteId, $fechaReal, $ejercicioId, $clienteId, $fechaReal]);

        // Sincronizar sesión de asistencia como iniciada si aún no está completada
        $stRutId = $db->prepare("SELECT rutina_id FROM ejercicios WHERE id = ?");
        $stRutId->execute([$ejercicioId]);
        $ejRutinaId = (int)$stRutId->fetchColumn();
        if ($ejRutinaId > 0) {
            sincronizarSesionAsistencia($db, $clienteId, $ejRutinaId, 'iniciada', false, $fechaReal);
        }

        $db->commit();
        jsonOut(true, '¡Serie guardada!');
    } catch (\Throwable $e) {
        if (isset($db) && $db->inTransaction()) $db->rollBack();
        error_log('[cliGuardarSerie] ' . $e->getMessage());
        http_response_code(500);
        jsonOut(false, 'Error al guardar la serie.');
    }
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  GUARDAR SESIÃN DE EJERCICIO â LEGACY (AJAX)
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliGuardarSesion(): void {
    csrfCheck();
    $db          = getDB();
    $clienteId   = (int)$_SESSION['cliente_id'];
    $ejercicioId = (int)($_POST['ejercicio_id'] ?? 0);
    $reps        = (int)($_POST['reps'] ?? 0);
    $pesoUsado   = isset($_POST['peso']) && $_POST['peso'] !== '' ? (float)$_POST['peso'] : null;

    if (!$ejercicioId || $reps <= 0) jsonOut(false, 'Datos inválidos.');

    try {
        $stOwn = $db->prepare(
            "SELECT e.id FROM ejercicios e
             JOIN rutinas r ON r.id = e.rutina_id
             WHERE e.id = ? AND r.cliente_id = ? LIMIT 1"
        );
        $stOwn->execute([$ejercicioId, $clienteId]);
        if (!$stOwn->fetchColumn()) {
            jsonOut(false, 'Ejercicio no autorizado.', [], 403);
        }

        $db->prepare(
            "INSERT INTO sesiones (ejercicio_id, cliente_id, reps_realizadas, peso_usado, completado, fecha)
             VALUES (?, ?, ?, ?, 1, CURDATE())
             ON DUPLICATE KEY UPDATE reps_realizadas = ?, peso_usado = ?, completado = 1"
        )->execute([$ejercicioId, $clienteId, $reps, $pesoUsado, $reps, $pesoUsado]);

        jsonOut(true, '¡Ejercicio guardado!');
    } catch (\Throwable $e) {
        error_log('[cliGuardarSesion] ' . $e->getMessage());
        jsonOut(false, 'No se pudo guardar el ejercicio.', [], 500);
    }
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  MARCAR RUTINA COMO COMPLETADA (AJAX)
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliMarcarRutina(): void {
    csrfCheck();
    $db        = getDB();
    $clienteId = (int)$_SESSION['cliente_id'];
    $userId    = (int)$_SESSION['user_id'];
    $rutinaId  = (int)($_POST['rutina_id'] ?? 0);

    if (!$rutinaId) jsonOut(false, 'ID inválido.');

    // Sanitizar fecha real del entrenamiento (preserva fecha en caso de sync offline)
    $fechaEntrenamiento = trim((string)($_POST['fecha_entrenamiento'] ?? ''));
    $hoy = date('Y-m-d');
    $fechaReal = $hoy;
    if ($fechaEntrenamiento && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEntrenamiento)) {
        if ($fechaEntrenamiento <= $hoy && $fechaEntrenamiento >= date('Y-m-d', strtotime('-14 days'))) {
            $fechaReal = $fechaEntrenamiento;
        }
    }

    // PERSISTENCIA CÍCLICA SEMANAL:
    // Verificar propiedad de la rutina antes de registrar asistencia/completado.
    $stOwn = $db->prepare("SELECT id FROM rutinas WHERE id = ? AND cliente_id = ? LIMIT 1");
    $stOwn->execute([$rutinaId, $clienteId]);
    if (!$stOwn->fetchColumn()) {
        jsonOut(false, 'Rutina no encontrada o sin permisos.', [], 403);
    }

    $db->prepare(
        "UPDATE rutinas SET estado='en_progreso' WHERE id = ? AND cliente_id = ?"
    )->execute([$rutinaId, $clienteId]);

    // Registrar o finalizar la sesión de asistencia de fechaReal como completada de forma atómica y centralizada
    sincronizarSesionAsistencia($db, $clienteId, $rutinaId, 'completada', true, $fechaReal);

    // Si esta rutina estaba pospuesta para esta fecha, marcar el aplazamiento como completado
    try {
        $db->prepare("
            UPDATE rutinas_aplazamientos 
            SET estado = 'completado' 
            WHERE cliente_id = ? AND rutina_id = ? AND fecha_destino = ? AND estado = 'activo'
        ")->execute([$clienteId, $rutinaId, $fechaReal]);
    } catch (\Throwable $e) {
        error_log('[cliMarcarRutina] Error actualizando aplazamiento: ' . $e->getMessage());
    }

    // Notificar al entrenador asignado
    try {
        $stInf = $db->prepare("
            SELECT c.entrenador_id, u.nombre AS atleta_nombre, r.descripcion AS rutina_nombre
            FROM clientes c
            JOIN usuarios u ON c.usuario_id = u.id
            LEFT JOIN rutinas r ON r.id = ?
            WHERE c.id = ?
        ");
        $stInf->execute([$rutinaId, $clienteId]);
        $inf = $stInf->fetch();

        if ($inf && !empty($inf['entrenador_id'])) {
            $atletaNom = $inf['atleta_nombre'] ?: ($_SESSION['nombre'] ?? 'Atleta');
            $rutNom    = $inf['rutina_nombre'] ?: 'su entrenamiento';
            registrarNotificacionSistema([
                'remitente_id'     => $userId,
                'destinatario_id'  => (int)$inf['entrenador_id'],
                'rol_destinatario' => 'entrenador',
                'tipo_evento'      => 'entrenamiento_completado',
                'referencia_id'    => $rutinaId,
                'cliente_id'       => $clienteId,
                'entrenador_id'    => (int)$inf['entrenador_id'],
                'mensaje'          => "¡{$atletaNom} completó su entrenamiento de hoy ({$rutNom})!",
                'enlace'           => APP_URL . '/entrenador/perfil-cliente?id=' . $clienteId,
                'metadatos'        => ['rutina_id' => $rutinaId, 'cliente_id' => $clienteId]
            ]);
        }
    } catch (\Throwable $e) {
        error_log('[cliMarcarRutina] Error notif: ' . $e->getMessage());
    }

    jsonOut(true, '¡Rutina completada!');
}

/*─────────────────────────────────────────────────────────────
  INICIAR RUTINA (AJAX)
─────────────────────────────────────────────────────────────*/
function cliIniciarRutina(): void {
    csrfCheck();
    $db        = getDB();
    $clienteId = (int)$_SESSION['cliente_id'];
    $rutinaId  = (int)($_POST['rutina_id'] ?? 0);

    if (!$rutinaId) {
        jsonOut(false, 'ID de rutina no válido.');
    }

    $stOwn = $db->prepare("SELECT id FROM rutinas WHERE id = ? AND cliente_id = ? LIMIT 1");
    $stOwn->execute([$rutinaId, $clienteId]);
    if (!$stOwn->fetchColumn()) {
        jsonOut(false, 'Rutina no encontrada o sin permisos.', [], 403);
    }

    $fechaEntrenamiento = trim((string)($_POST['fecha_entrenamiento'] ?? ''));
    $hoy = date('Y-m-d');
    $fechaReal = $hoy;
    if ($fechaEntrenamiento && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEntrenamiento)) {
        if ($fechaEntrenamiento <= $hoy && $fechaEntrenamiento >= date('Y-m-d', strtotime('-14 days'))) {
            $fechaReal = $fechaEntrenamiento;
        }
    }

    sincronizarSesionAsistencia($db, $clienteId, $rutinaId, 'iniciada', false, $fechaReal);
    jsonOut(true, '¡Rutina iniciada!');
}

/*─────────────────────────────────────────────────────────────
  POSPONER RUTINA TEMPORALMENTE (AJAX)
─────────────────────────────────────────────────────────────*/
function cliPosponerRutina(): void {
    csrfCheck();
    $db = getDB();
    $clienteId = (int)$_SESSION['cliente_id'];
    $rutinaId = (int)($_POST['rutina_id'] ?? 0);
    $fechaDestino = trim((string)($_POST['fecha_destino'] ?? ''));

    if (!$rutinaId || !$fechaDestino || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDestino)) {
        jsonOut(false, 'Parámetros inválidos para posponer la rutina.');
    }

    $hoy = date('Y-m-d');
    if ($fechaDestino <= $hoy) {
        jsonOut(false, 'La fecha de aplazamiento debe ser posterior al día de hoy.');
    }

    // Verificar que la rutina pertenezca al cliente
    $stVer = $db->prepare("SELECT id, descripcion, dias_semana FROM rutinas WHERE id = ? AND cliente_id = ?");
    $stVer->execute([$rutinaId, $clienteId]);
    $rut = $stVer->fetch();
    if (!$rut) {
        jsonOut(false, 'Rutina no encontrada.');
    }

    $diaDestino = (int)(new DateTimeImmutable($fechaDestino))->format('N');

    try {
        $db->beginTransaction();

        // Cancelar aplazamientos activos previos desde hoy para esta rutina
        $db->prepare("
            UPDATE rutinas_aplazamientos 
            SET estado = 'cancelado' 
            WHERE cliente_id = ? AND rutina_id = ? AND fecha_origen = ? AND estado = 'activo'
        ")->execute([$clienteId, $rutinaId, $hoy]);

        // Registrar el nuevo aplazamiento temporal
        $db->prepare("
            INSERT INTO rutinas_aplazamientos (cliente_id, rutina_id, fecha_origen, fecha_destino, dia_destino, estado)
            VALUES (?, ?, ?, ?, ?, 'activo')
        ")->execute([$clienteId, $rutinaId, $hoy, $fechaDestino, $diaDestino]);

        $db->commit();
        jsonOut(true, 'Rutina aplazada correctamente.', [
            'fecha_destino' => $fechaDestino,
            'dia_destino'   => $diaDestino
        ]);
    } catch (\Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('[cliPosponerRutina] Error: ' . $e->getMessage());
        jsonOut(false, 'Error al guardar el aplazamiento de la rutina.');
    }
}

/*─────────────────────────────────────────────────────────────
  CANCELAR APLAZAMIENTO DE RUTINA (AJAX)
─────────────────────────────────────────────────────────────*/
function cliCancelarAplazamiento(): void {
    csrfCheck();
    $db = getDB();
    $clienteId = (int)$_SESSION['cliente_id'];
    $rutinaId = (int)($_POST['rutina_id'] ?? 0);
    $aplazamientoId = (int)($_POST['aplazamiento_id'] ?? 0);

    try {
        $db->beginTransaction();

        // Buscar información previa del aplazamiento activo
        $aplInfo = null;
        if ($aplazamientoId > 0) {
            $stInfo = $db->prepare("SELECT id, rutina_id, fecha_origen, fecha_destino, dia_destino FROM rutinas_aplazamientos WHERE id = ? AND cliente_id = ? AND estado = 'activo'");
            $stInfo->execute([$aplazamientoId, $clienteId]);
            $aplInfo = $stInfo->fetch(PDO::FETCH_ASSOC);
        }
        if (!$aplInfo && $rutinaId > 0) {
            $stInfo = $db->prepare("SELECT id, rutina_id, fecha_origen, fecha_destino, dia_destino FROM rutinas_aplazamientos WHERE cliente_id = ? AND rutina_id = ? AND estado = 'activo' ORDER BY id DESC LIMIT 1");
            $stInfo->execute([$clienteId, $rutinaId]);
            $aplInfo = $stInfo->fetch(PDO::FETCH_ASSOC);
        }
        if (!$aplInfo) {
            $stInfo = $db->prepare("SELECT id, rutina_id, fecha_origen, fecha_destino, dia_destino FROM rutinas_aplazamientos WHERE cliente_id = ? AND estado = 'activo' ORDER BY id DESC LIMIT 1");
            $stInfo->execute([$clienteId]);
            $aplInfo = $stInfo->fetch(PDO::FETCH_ASSOC);
        }

        $targetId = $aplInfo ? (int)$aplInfo['id'] : $aplazamientoId;

        if ($targetId > 0) {
            $st = $db->prepare("
                UPDATE rutinas_aplazamientos 
                SET estado = 'cancelado' 
                WHERE id = ? AND cliente_id = ?
            ");
            $st->execute([$targetId, $clienteId]);
        }
        
        if ($rutinaId > 0) {
            $st = $db->prepare("
                UPDATE rutinas_aplazamientos 
                SET estado = 'cancelado' 
                WHERE cliente_id = ? AND rutina_id = ? AND estado = 'activo'
            ");
            $st->execute([$clienteId, $rutinaId]);
        }

        // Failsafe: Si no había targetId ni rutinaId o si quedaron otros aplazamientos activos huérfanos
        if ($targetId <= 0 && $rutinaId <= 0) {
            $st = $db->prepare("
                UPDATE rutinas_aplazamientos 
                SET estado = 'cancelado' 
                WHERE cliente_id = ? AND estado = 'activo'
            ");
            $st->execute([$clienteId]);
        }

        $db->commit();

        $diaOrigenNum = null;
        if ($aplInfo && !empty($aplInfo['fecha_origen'])) {
            $diaOrigenNum = (int)(new DateTimeImmutable($aplInfo['fecha_origen']))->format('N');
        }

        $rutIdTarget = (int)($aplInfo['rutina_id'] ?? $rutinaId);
        if ($rutIdTarget > 0) {
            $stR = $db->prepare("SELECT dias_semana FROM rutinas WHERE id = ?");
            $stR->execute([$rutIdTarget]);
            $diasSemanaR = explode(',', (string)$stR->fetchColumn());
            $diasSemanaR = array_map('intval', array_filter($diasSemanaR));
            if (!empty($diasSemanaR) && !in_array($diaOrigenNum, $diasSemanaR, true)) {
                if (in_array(5, $diasSemanaR, true) && ($diaOrigenNum === 6 || $diaOrigenNum === 7)) {
                    $diaOrigenNum = 5;
                } else {
                    $diaOrigenNum = reset($diasSemanaR);
                }
            }
        }

        jsonOut(true, 'Aplazamiento revertido. La rutina vuelve a su día asignado.', [
            'dia_origen' => $diaOrigenNum,
            'rutina_id'  => $rutIdTarget
        ]);
    } catch (\Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('[cliCancelarAplazamiento] Error: ' . $e->getMessage());
        jsonOut(false, 'Error al cancelar el aplazamiento.');
    }
}

/*─────────────────────────────────────────────────────────────
  SOLICITAR MODIFICACIÓN DE RUTINA (PRE-INICIO - AJAX)
─────────────────────────────────────────────────────────────*/
function cliSolicitarModificacionAtleta(): void {
    csrfCheck();
    $db        = getDB();
    $clienteId = (int)$_SESSION['cliente_id'];
    $userId    = (int)$_SESSION['user_id'];
    $rutinaId  = (int)($_POST['rutina_id'] ?? 0);
    $tipoMod   = trim((string)($_POST['tipo_modificacion'] ?? 'temporal'));
    if (!in_array($tipoMod, ['temporal', 'permanente'], true)) {
        $tipoMod = 'temporal';
    }
    $rawEjercicios = $_POST['ejercicios'] ?? '[]';
    $ejercicios    = json_decode($rawEjercicios, true);

    if (!$rutinaId || !is_array($ejercicios) || empty($ejercicios)) {
        jsonOut(false, 'Debes enviar al menos un ejercicio para la modificación.');
    }

    try {
        $db->beginTransaction();

        $stPadre = $db->prepare("SELECT entrenador_id, descripcion, dias_semana FROM rutinas WHERE id = ? AND cliente_id = ?");
        $stPadre->execute([$rutinaId, $clienteId]);
        $padre = $stPadre->fetch();
        if (!$padre) {
            $db->rollBack();
            jsonOut(false, 'Rutina no encontrada.');
        }

        $entIdPadre = (int)($padre['entrenador_id'] ?? 0);
        if ($entIdPadre <= 0) {
            $stEntFallback = $db->prepare("SELECT entrenador_id FROM clientes WHERE id = ? LIMIT 1");
            $stEntFallback->execute([$clienteId]);
            $entIdPadre = (int)($stEntFallback->fetchColumn() ?: 0);
        }
        if ($entIdPadre <= 0) {
            $db->rollBack();
            jsonOut(false, 'No tienes un entrenador asignado para enviar esta solicitud.', [], 400);
        }

        $desc = 'Modificación de rutina (' . ($tipoMod === 'permanente' ? 'Permanente' : 'Solo por hoy') . ')';
        $diasSemana = $padre['dias_semana'] ?? '';

        // Archivar solicitudes pendientes previas de la misma rutina padre para evitar duplicados (ENUM válido: 'rechazada')
        $db->prepare("
            UPDATE rutinas 
            SET estado_modificacion = 'rechazada', estado = 'archivada'
            WHERE cliente_id = ? AND rutina_padre_id = ? AND es_modificacion = 1 AND estado_modificacion = 'pendiente'
        ")->execute([$clienteId, $rutinaId]);

        $stIns = $db->prepare("
            INSERT INTO rutinas (cliente_id, entrenador_id, titulo, descripcion, dias_semana, estado, es_modificacion, estado_modificacion, tipo_modificacion, rutina_padre_id, creado_en)
            VALUES (?, ?, ?, ?, ?, 'pendiente', 1, 'pendiente', ?, ?, NOW())
        ");
        $stIns->execute([$clienteId, $entIdPadre, $desc, $desc, $diasSemana, $tipoMod, $rutinaId]);
        $nuevaRutinaId = (int)$db->lastInsertId();

        $stEj = $db->prepare("
            INSERT INTO ejercicios (rutina_id, nombre, series, repeticiones, rir, nota_biomecanica, tipo_implemento, unidad_carga, orden)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $orden = 1;
        $validImp = ['mancuerna', 'barra', 'polea_maquina', 'sin_peso'];
        $validUni = ['kg', 'lbs', 'placas', 'ninguna'];
        foreach ($ejercicios as $ej) {
            $nom = trim((string)($ej['nombre'] ?? ''));
            if (!$nom) continue;
            $series = max(1, min(12, (int)($ej['series'] ?? 3)));
            $reps   = trim((string)($ej['repeticiones'] ?? '10-12'));
            $rawRir = trim((string)($ej['rir'] ?? ''));
            $rir    = ($rawRir !== '' && strtolower($rawRir) !== 'null' && is_numeric($rawRir)) ? max(0, min(5, (int)$rawRir)) : null;
            $nota   = trim((string)($ej['nota_biomecanica'] ?? ''));
            $impRaw = strtolower(trim((string)($ej['tipo_implemento'] ?? 'barra')));
            $imp    = in_array($impRaw, $validImp, true) ? $impRaw : 'barra';
            $uniRaw = strtolower(trim((string)($ej['unidad_carga'] ?? 'kg')));
            $uni    = $imp === 'sin_peso' ? 'ninguna' : (in_array($uniRaw, $validUni, true) ? $uniRaw : 'kg');

            $stEj->execute([$nuevaRutinaId, $nom, $series, $reps, $rir, $nota, $imp, $uni, $orden++]);
        }

        // Notificar al entrenador asignado con el formato exacto y botón Ver rutina
        $stCli = $db->prepare("SELECT c.entrenador_id, u.nombre AS atleta_nombre FROM clientes c JOIN usuarios u ON c.usuario_id = u.id WHERE c.id = ?");
        $stCli->execute([$clienteId]);
        $cliInfo = $stCli->fetch();

        if ($cliInfo && !empty($cliInfo['entrenador_id'])) {
            $entId = (int)$cliInfo['entrenador_id'];
            $atletaNom = $cliInfo['atleta_nombre'] ?: 'Un atleta';
            registrarNotificacionSistema([
                'remitente_id'     => $userId,
                'destinatario_id'  => $entId,
                'rol_destinatario' => 'entrenador',
                'tipo_evento'      => 'solicitud_modificacion',
                'referencia_id'    => $nuevaRutinaId,
                'cliente_id'       => $clienteId,
                'entrenador_id'    => $entId,
                'mensaje'          => "{$atletaNom} solicitó una modificación en su rutina",
                'enlace'           => APP_URL . "/entrenador/asistencias?ver_solicitud={$nuevaRutinaId}&cliente_id={$clienteId}#alertas",
                'metadatos'        => ['solicitud_id' => $nuevaRutinaId, 'cliente_id' => $clienteId]
            ]);
        }

        $db->commit();
        jsonOut(true, 'Solicitud de modificación enviada al entrenador.');
    } catch (\Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('[cliSolicitarModificacionAtleta] ' . $e->getMessage());
        http_response_code(500);
        jsonOut(false, 'Error interno al procesar la solicitud.');
    }
}

/*─────────────────────────────────────────────────────────────
  GUARDAR MODIFICACIÓN DIRECTA (POST-INICIO / EN VIVO - AJAX)
─────────────────────────────────────────────────────────────*/
function cliGuardarModificacionDirecta(): void {
    // Unificar flujo: cualquier modificación del atleta genera solicitud con diff para el entrenador
    $_POST['tipo_modificacion'] = $_POST['tipo_modificacion'] ?? 'temporal';
    cliSolicitarModificacionAtleta();
}

function cliGuardarModificacionDirectaLegacy(): void {
    csrfCheck();
    $db            = getDB();
    $clienteId     = (int)$_SESSION['cliente_id'];
    $userId        = (int)$_SESSION['user_id'];
    $rutinaId      = (int)($_POST['rutina_id'] ?? 0);
    $rawEjercicios = $_POST['ejercicios'] ?? '[]';
    $ejercicios    = json_decode($rawEjercicios, true);

    if (!$rutinaId || !is_array($ejercicios) || empty($ejercicios)) {
        jsonOut(false, 'Debes enviar al menos un ejercicio.');
    }

    try {
        $db->beginTransaction();

        $stCheck = $db->prepare("SELECT id FROM rutinas WHERE id = ? AND cliente_id = ?");
        $stCheck->execute([$rutinaId, $clienteId]);
        if (!$stCheck->fetch()) {
            $db->rollBack();
            jsonOut(false, 'Rutina no encontrada.');
        }

        // Obtener ids de ejercicios actuales
        $stCurrent = $db->prepare("SELECT id FROM ejercicios WHERE rutina_id = ?");
        $stCurrent->execute([$rutinaId]);
        $currentIds = $stCurrent->fetchAll(PDO::FETCH_COLUMN);

        $keptIds = [];
        $orden = 1;

        $stUp = $db->prepare("
            UPDATE ejercicios 
            SET nombre = ?, series = ?, repeticiones = ?, rir = ?, nota_biomecanica = ?, tipo_implemento = ?, unidad_carga = ?, orden = ?
            WHERE id = ? AND rutina_id = ?
        ");
        $stIns = $db->prepare("
            INSERT INTO ejercicios (rutina_id, nombre, series, repeticiones, rir, nota_biomecanica, tipo_implemento, unidad_carga, orden)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($ejercicios as $ej) {
            $ejId = (int)($ej['id'] ?? 0);
            $nom = trim((string)($ej['nombre'] ?? ''));
            if (!$nom) continue;
            $series = max(1, (int)($ej['series'] ?? 3));
            $reps = trim((string)($ej['repeticiones'] ?? '10-12'));
            $rir = isset($ej['rir']) && $ej['rir'] !== '' ? trim((string)$ej['rir']) : null;
            $nota = trim((string)($ej['nota_biomecanica'] ?? ''));
            $imp = trim((string)($ej['tipo_implemento'] ?? 'barra'));
            $uni = trim((string)($ej['unidad_carga'] ?? 'kg'));

            if ($ejId > 0 && in_array($ejId, $currentIds)) {
                $stUp->execute([$nom, $series, $reps, $rir, $nota, $imp, $uni, $orden, $ejId, $rutinaId]);
                $keptIds[] = $ejId;
            } else {
                $stIns->execute([$rutinaId, $nom, $series, $reps, $rir, $nota, $imp, $uni, $orden]);
                $keptIds[] = (int)$db->lastInsertId();
            }
            $orden++;
        }

        // Eliminar ejercicios quitados
        $toDelete = array_diff($currentIds, $keptIds);
        if (!empty($toDelete)) {
            $phDel = implode(',', array_fill(0, count($toDelete), '?'));
            $stDel = $db->prepare("DELETE FROM ejercicios WHERE id IN ($phDel) AND rutina_id = ?");
            $stDel->execute(array_merge(array_values($toDelete), [$rutinaId]));
        }

        // Notificación informativa al entrenador (aviso, no pregunta)
        $stCli = $db->prepare("SELECT c.entrenador_id, u.nombre AS atleta_nombre FROM clientes c JOIN usuarios u ON c.usuario_id = u.id WHERE c.id = ?");
        $stCli->execute([$clienteId]);
        $cliInfo = $stCli->fetch();

        if ($cliInfo && !empty($cliInfo['entrenador_id'])) {
            $entId = (int)$cliInfo['entrenador_id'];
            $atletaNom = $cliInfo['atleta_nombre'] ?: 'Un atleta';
            registrarNotificacionSistema([
                'remitente_id'     => $userId,
                'destinatario_id'  => $entId,
                'rol_destinatario' => 'entrenador',
                'tipo_evento'      => 'aviso_modificacion_en_vivo',
                'referencia_id'    => $rutinaId,
                'cliente_id'       => $clienteId,
                'entrenador_id'    => $entId,
                'mensaje'          => "{$atletaNom} modificó ejercicios de su rutina en vivo.",
                'enlace'           => APP_URL . "/entrenador/asistencias",
                'metadatos'        => ['rutina_id' => $rutinaId, 'cliente_id' => $clienteId]
            ]);
        }

        $db->commit();
        jsonOut(true, 'Cambios guardados en tu rutina.');
    } catch (\Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('[cliGuardarModificacionDirecta] ' . $e->getMessage());
        http_response_code(500);
        jsonOut(false, 'Error interno al guardar los cambios.');
    }
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  ESTADÃSTICAS DEL CLIENTE
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliEstadisticas(): void {
    $db        = getDB();
    $clienteId = (int)$_SESSION['cliente_id'];
    session_write_close();

    // ── 1. Calendario del mes visible (por parámetro GET) ─────
    $mesReq = (int)($_GET['mes'] ?? date('n'));
    $anoReq = (int)($_GET['ano'] ?? date('Y'));
    if ($mesReq < 1 || $mesReq > 12)     { $mesReq = (int)date('n'); }
    if ($anoReq < 2020 || $anoReq > 2099) { $anoReq = (int)date('Y'); }

    $fechaHoy = date('Y-m-d');

    // ── 2. Snapshot completo en lote (3 consultas totales, 0 N+1) para soporte 100% Offline ──
    $offlineStatsSnapshot = construirSnapshotEstadisticasOffline($db, $clienteId, 'cliente');

    $fechasEntrenadas   = $offlineStatsSnapshot['fechas_entrenadas'] ?? [];
    $fechasIncompletas  = $offlineStatsSnapshot['fechas_incompletas'] ?? [];
    $diasProgramados    = $offlineStatsSnapshot['dias_programados'] ?? [];
    $rutinasCompletadas = (int)($offlineStatsSnapshot['rutinas_completadas_count'] ?? 0);
    $diasEntrenados     = count($fechasEntrenadas);

    $rachaActual = 0;
    if (!empty($fechasEntrenadas)) {
        $fechasDesc = $fechasEntrenadas;
        rsort($fechasDesc);
        $checkDate = new DateTime('today');
        foreach ($fechasDesc as $f) {
            if ($f === $checkDate->format('Y-m-d')) {
                $rachaActual++;
                $checkDate->modify('-1 day');
            } else {
                break;
            }
        }
    }

    // ── 3. Historial de peso (para mini gráfica) ──────────
    $stPeso = $db->prepare(
        "SELECT fecha, peso_kg FROM peso_historial WHERE cliente_id = ? ORDER BY fecha ASC"
    );
    $stPeso->execute([$clienteId]);
    $pesoHistorial = $stPeso->fetchAll();

    $graficaData = [];
    $sesiones    = [];
    $calMes      = $mesReq;
    $calAno      = $anoReq;

    $pageTitle = 'Mis Estadísticas';
    require BASE_DIR . '/views/cliente/estadisticas.php';
}


/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  API: CAMBIAR CONTRASEÃA DEL CLIENTE
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliApiCambiarPassword(): void {
    csrfCheck();
    header('Content-Type: application/json');

    $body = json_decode(file_get_contents('php://input'), true);
    $actual = $body['actual'] ?? '';
    $nueva  = $body['nueva']  ?? '';

    if (empty($actual) || strlen($nueva) < 8) {
        echo json_encode(['ok' => false, 'msg' => 'Datos incompletos o contraseÃ±a muy corta.']);
        exit;
    }

    $db     = getDB();
    $userId = $_SESSION['user_id'] ?? null;

    if (!$userId) {
        echo json_encode(['ok' => false, 'msg' => 'Sesión inválida.']);
        exit;
    }

    // Obtener hash actual
    $st = $db->prepare("SELECT id, rol, activo, estado_cuenta, password_hash FROM usuarios WHERE id = ?");
    $st->execute([$userId]);
    $usuario = $st->fetch();

    if (!$usuario || !password_verify($actual, $usuario['password_hash'])) {
        echo json_encode(['ok' => false, 'msg' => 'La contraseña actual es incorrecta.']);
        exit;
    }

    // Actualizar con nuevo hash y rotar cookie persistente xp_remember
    $nuevoHash = password_hash($nueva, PASSWORD_BCRYPT, ['cost' => 12]);
    $db->prepare("UPDATE usuarios SET password_hash = ? WHERE id = ?")->execute([$nuevoHash, $userId]);
    $usuario['password_hash'] = $nuevoHash;
    if (function_exists('xpSetRememberCookie')) {
        xpSetRememberCookie($usuario);
    }

    echo json_encode(['ok' => true]);
    exit;
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  API: SUBIR FOTO DE PERFIL (base64 â JPEG)
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliApiSubirFoto(): void {
    csrfCheck();
    header('Content-Type: application/json');
    $body     = json_decode(file_get_contents('php://input'), true);
    $dataUrl  = (string)($body['imagen'] ?? '');

    if (!preg_match('/^data:image\/(jpeg|png|webp);base64,/', $dataUrl)) {
        echo json_encode(['ok' => false, 'msg' => 'Formato inválido.']); exit;
    }

    $base64  = preg_replace('/^data:image\/[a-z]+;base64,/', '', $dataUrl);
    $imgData = base64_decode((string)$base64, true);
    if ($imgData === false || $imgData === '' || strlen($imgData) > 5 * 1024 * 1024) {
        echo json_encode(['ok' => false, 'msg' => 'Imagen inválida o supera el tamaño máximo (5 MB).']); exit;
    }

    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $realMime = $fi ? (string)finfo_buffer($fi, $imgData) : '';
        if ($fi) finfo_close($fi);
        if (!in_array($realMime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            echo json_encode(['ok' => false, 'msg' => 'El archivo no corresponde a una imagen válida.']); exit;
        }
    }

    $clienteId = (int)$_SESSION['cliente_id'];
    $filename  = 'uploads/fotos/cli_' . $clienteId . '_' . bin2hex(random_bytes(8)) . '.jpg';

    // Comprimir y guardar (comprimirImagenGD también valida decodificación real de imagen)
    if (!guardarMediaPermanente($imgData, $filename, 360, 80, false)) {
        echo json_encode(['ok' => false, 'msg' => 'Error al procesar o guardar la imagen.']); exit;
    }

    // Delete old photo if any
    $db  = getDB();
    $st  = $db->prepare("SELECT foto FROM clientes WHERE id = ?");
    $st->execute([$clienteId]);
    $oldFoto = $st->fetchColumn();
    if ($oldFoto) eliminarMediaPermanente((string)$oldFoto);

    $db->prepare("UPDATE clientes SET foto = ? WHERE id = ?")->execute([$filename, $clienteId]);

    echo json_encode(['ok' => true, 'url' => xpMediaUrl($filename)]);
    exit;
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  API: EDITAR DATOS DEL PERFIL
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliApiEditarPerfil(): void {
    csrfCheck();
    header('Content-Type: application/json');
    try {
        $body      = json_decode(file_get_contents('php://input'), true) ?? [];
        $clienteId = $_SESSION['cliente_id'] ?? null;
        $userId    = $_SESSION['user_id'] ?? null;
        $db        = getDB();

        if (!$clienteId || !$userId) {
            echo json_encode(['ok' => false, 'msg' => 'Sesión inválida o expirada.']);
            exit;
        }

        // Sanitize
        $nombre   = preg_replace('/\s+/u', ' ', trim((string)($body['nombre'] ?? '')));
        $apellido = preg_replace('/\s+/u', ' ', trim((string)($body['apellido'] ?? '')));
        $fechaNac = trim((string)($body['fecha_nac'] ?? ''));
        $pesoRaw  = $body['peso_kg'] ?? '';
        $alturaRaw= $body['altura_cm'] ?? '';
        $peso     = ($pesoRaw !== '' && $pesoRaw !== null) ? (float)str_replace(',', '.', (string)$pesoRaw) : null;
        $altura   = ($alturaRaw !== '' && $alturaRaw !== null) ? (float)str_replace(',', '.', (string)$alturaRaw) : null;

        if (empty($nombre)) {
            echo json_encode(['ok' => false, 'msg' => 'El nombre es obligatorio.']);
            exit;
        }

        // Validación de fecha de nacimiento (YYYY-MM-DD)
        if (!empty($fechaNac)) {
            $d = \DateTime::createFromFormat('Y-m-d', $fechaNac);
            if (!$d || $d->format('Y-m-d') !== $fechaNac) {
                echo json_encode(['ok' => false, 'msg' => 'Formato de fecha inválido.']);
                exit;
            }
            $ano = (int)$d->format('Y');
            $anoActual = (int)date('Y');
            if ($ano < 1920 || $ano > $anoActual) {
                echo json_encode(['ok' => false, 'msg' => 'Fecha de nacimiento fuera de rango permitido.']);
                exit;
            }
        } else {
            $fechaNac = null;
        }

        if ($peso !== null && ($peso < 35 || $peso > 160)) {
        echo json_encode(['ok' => false, 'msg' => 'Peso fuera de rango (35-160 kg)']);
            exit;
        }
        if ($altura !== null && ($altura < 50 || $altura > 250)) {
            echo json_encode(['ok' => false, 'msg' => 'Altura fuera de rango (50 - 250 cm).']);
            exit;
        }

        // Nombre completo sincronizado con la columna usuarios.nombre
        $nombreCompleto = trim($nombre . ($apellido !== '' ? ' ' . $apellido : ''));

        // Actualizar tabla usuarios y sincronizar nombre en sesión
        $db->prepare("UPDATE usuarios SET nombre = ? WHERE id = ?")->execute([$nombreCompleto, $userId]);
        $_SESSION['nombre'] = $nombreCompleto;

        // Actualizar tabla clientes (los días de entrenamiento se calculan automáticamente y no se sobreescriben)
        $db->prepare(
            "UPDATE clientes SET peso_kg = ?, altura_cm = ?, fecha_nac = ? WHERE id = ?"
        )->execute([
            $peso ?: null,
            $altura ?: null,
            $fechaNac ?: null,
            $clienteId
        ]);

        // Sincronizar peso corporal con historial diario
        if ($peso !== null) {
            $db->prepare(
                "INSERT INTO peso_historial (cliente_id, peso_kg, fecha)
                 VALUES (?, ?, CURDATE())
                 ON DUPLICATE KEY UPDATE peso_kg = VALUES(peso_kg)"
            )->execute([$clienteId, $peso]);
        }

        echo json_encode([
            'ok'              => true,
            'nombre'          => $nombre,
            'apellido'        => $apellido,
            'nombre_completo' => $nombreCompleto,
            'fecha_nac'       => $fechaNac,
            'peso_kg'         => $peso,
            'altura_cm'       => $altura
        ]);
        exit;
    } catch (\Throwable $e) {
        error_log('[cliApiEditarPerfil] Error: ' . $e->getMessage());
        echo json_encode(['ok' => false, 'msg' => 'Error al procesar la actualización del perfil.']);
        exit;
    }
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  API: GUARDAR PREGUNTA DE SEGURIDAD
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliApiGuardarPregunta(): void {
    csrfCheck();
    header('Content-Type: application/json');
    $body      = json_decode(file_get_contents('php://input'), true);
    $userId    = $_SESSION['user_id'] ?? null;
    $preguntaRaw = trim((string)($body['pregunta'] ?? ''));
    $mapaPreguntas = [
        'mascota' => 'Nombre de tu primera mascota',
        'ciudad'  => 'Ciudad de nacimiento',
        'colegio' => 'Nombre de tu colegio',
        'madre'   => 'Apellido de soltera de tu madre',
        'equipo'  => 'Equipo deportivo favorito',
    ];
    $pregunta  = $mapaPreguntas[$preguntaRaw] ?? $preguntaRaw;
    $respuesta = trim((string)($body['respuesta'] ?? ''));
    $password  = (string)($body['password'] ?? '');

    if (!$userId || $pregunta === '' || empty($respuesta) || empty($password)) {
        echo json_encode(['ok' => false, 'msg' => 'Datos incompletos.']); exit;
    }

    $db = getDB();
    $st = $db->prepare("SELECT password_hash FROM usuarios WHERE id = ?");
    $st->execute([$userId]);
    $hash = $st->fetchColumn();

    if (!$hash || !password_verify($password, $hash)) {
        echo json_encode(['ok' => false, 'msg' => 'Contraseña incorrecta.']); exit;
    }

    // Store as hashed answer for security
    $respuestaHash = password_hash(strtolower($respuesta), PASSWORD_DEFAULT);
    // Use users table meta or a dedicated column â store as JSON meta for now
    $db->prepare("UPDATE usuarios SET pregunta_seguridad=?, respuesta_seguridad=? WHERE id=?")
       ->execute([$pregunta, $respuestaHash, $userId]);

    echo json_encode(['ok' => true]);
    exit;
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  PERFIL DEL CLIENTE
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliPerfil(): void {
    $db        = getDB();
    $clienteId = $_SESSION['cliente_id'];

    $stmt = $db->prepare(
        "SELECT u.nombre, u.email, c.foto, c.peso_kg, c.altura_cm, c.objetivo, c.fecha_nac, c.dias_entrenamiento
         FROM clientes c JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.id = ?"
    );
    $stmt->execute([$clienteId]);
    $perfil = $stmt->fetch();

    $stObj = $db->prepare(
        "SELECT oc.id, oc.nombre, oc.icono, oc.color,
                (SELECT 1 FROM cliente_objetivos co2 WHERE co2.cliente_id=? AND co2.objetivo_id=oc.id) AS activo
         FROM objetivos_catalogo oc"
    );
    $stObj->execute([$clienteId]);
    $objetivos = $stObj->fetchAll();

    // Historial de peso para mini grÃ¡fica
    $stPeso = $db->prepare(
        "SELECT fecha, peso_kg FROM peso_historial WHERE cliente_id = ? ORDER BY fecha ASC"
    );
    $stPeso->execute([$clienteId]);
    $pesoHistorial = $stPeso->fetchAll();
    // --- NUEVOS WIDGETS DASHBOARD ---
    // Entrenamiento total y semanal
    $stEnt = $db->prepare(
        "SELECT 
            COALESCE(SUM(TIMESTAMPDIFF(MINUTE, inicio_en, fin_en)), 0) AS total_minutos,
            COALESCE(SUM(CASE WHEN inicio_en >= DATE_ADD(CURDATE(), INTERVAL -WEEKDAY(CURDATE()) DAY) THEN TIMESTAMPDIFF(MINUTE, inicio_en, fin_en) ELSE 0 END), 0) AS semana_minutos
         FROM sesiones_asistencia 
         WHERE cliente_id = ? AND estado = 'completada' AND fin_en IS NOT NULL"
    );
    $stEnt->execute([$clienteId]);
    $entrenamiento = $stEnt->fetch();

    // Peso hace 30 dÃ­as
    $stPeso30 = $db->prepare(
        "SELECT peso_kg FROM peso_historial 
         WHERE cliente_id = ? AND fecha <= DATE_SUB(CURDATE(), INTERVAL 30 DAY) 
         ORDER BY fecha DESC LIMIT 1"
    );
    $stPeso30->execute([$clienteId]);
    $peso30 = $stPeso30->fetchColumn();

    // Sesiones de esta semana (para el check en el calendario)
    // El calendario muestra toda la semana, asÃ­ que podemos extraer quÃ© dÃ­as del 1 al 7 hubo sesiÃ³n completada
    $stSesSemana = $db->prepare(
        "SELECT DISTINCT DAYOFWEEK(inicio_en) AS dia_semana 
         FROM sesiones_asistencia 
         WHERE cliente_id = ? AND estado = 'completada' AND inicio_en >= DATE_ADD(CURDATE(), INTERVAL -WEEKDAY(CURDATE()) DAY)"
    );
    // PrÃ³ximo pago pendiente
    $stPago = $db->prepare(
        "SELECT id, concepto, monto, fecha_vence, estado
         FROM pagos WHERE cliente_id = ? AND estado = 'pendiente'
         ORDER BY fecha_vence ASC LIMIT 1"
    );
    $stPago->execute([$clienteId]);
    $proximoPago = $stPago->fetch() ?: null;

    $stEnt = $db->prepare("SELECT entrenador_id FROM clientes WHERE id = ?");
    $stEnt->execute([$clienteId]);
    $entId = (int)($stEnt->fetchColumn() ?: 0);

    $metodosPago = [];
    if ($entId) {
        $stMetodos = $db->prepare("SELECT id, tipo, banco, titular, numero_cuenta, cedula, telefono, instrucciones, monto_dolares, monto_bs, correo_binance FROM metodos_pago WHERE entrenador_id = ? AND activo = 1");
        $stMetodos->execute([$entId]);
        $metodosPago = $stMetodos->fetchAll();

    }

    // Días únicos de entrenamiento completados en la semana actual (Lunes a Domingo)
    $stDiasSem = $db->prepare(
        "SELECT COUNT(DISTINCT dia) AS dias_semana FROM (
            SELECT DATE(inicio_en) AS dia FROM sesiones_asistencia 
            WHERE cliente_id = ? AND estado = 'completada' AND YEARWEEK(inicio_en, 1) = YEARWEEK(CURDATE(), 1)
            UNION
            SELECT fecha AS dia FROM sesion_series 
            WHERE cliente_id = ? AND completado = 1 AND YEARWEEK(fecha, 1) = YEARWEEK(CURDATE(), 1)
            UNION
            SELECT fecha AS dia FROM sesiones 
            WHERE cliente_id = ? AND completado = 1 AND YEARWEEK(fecha, 1) = YEARWEEK(CURDATE(), 1)
        ) AS t_dias"
    );
    $stDiasSem->execute([$clienteId, $clienteId, $clienteId]);
    $diasEntrenadosSemana = (int)($stDiasSem->fetchColumn() ?: 0);

    // Total histórico de días entrenados
    $stDiasTot = $db->prepare(
        "SELECT COUNT(DISTINCT dia) AS total_dias FROM (
            SELECT DATE(inicio_en) AS dia FROM sesiones_asistencia 
            WHERE cliente_id = ? AND estado = 'completada'
            UNION
            SELECT fecha AS dia FROM sesion_series 
            WHERE cliente_id = ? AND completado = 1
            UNION
            SELECT fecha AS dia FROM sesiones 
            WHERE cliente_id = ? AND completado = 1
        ) AS t_tot"
    );
    $stDiasTot->execute([$clienteId, $clienteId, $clienteId]);
    $totalDiasEntrenados = (int)($stDiasTot->fetchColumn() ?: 0);

    // Calcular valores de suscripción y tasa BCV garantizados desde el backend
    $tasaBcv  = obtenerTasaBCV();
    $montoUSD = $proximoPago ? (float)$proximoPago['monto'] : 0.0;
    $montoVES = $montoUSD * $tasaBcv;
    $csrf     = csrfGenerate();

    $pageTitle = 'Mi Perfil';
    require BASE_DIR . '/views/cliente/perfil.php';
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  API TASA BCV (Para consumo seguro del frontend)
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliApiTasaBcv(): void {
    session_write_close();
    $tasa = obtenerTasaBCV();
    jsonOut(true, 'Tasa obtenida con éxito.', ['tasa' => $tasa]);
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  GUARDAR MEDIDAS (ActualizaciÃ³n hecha por el atleta)
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliGuardarMedidas(): void {
    csrfCheck();
    $db        = getDB();
    $clienteId = $_SESSION['cliente_id'];
    $pesoStr   = str_replace(',', '.', $_POST['peso'] ?? '0');
    $alturaStr = str_replace(',', '.', $_POST['altura'] ?? '0');
    $peso      = (float)$pesoStr;
    $altura    = (float)$alturaStr;

    if ($peso < 35 || $peso > 160 || $altura < 50 || $altura > 250) {
        jsonOut(false, 'Valores de peso o altura fuera de rango.');
    }

    $db->prepare("UPDATE clientes SET peso_kg = ?, altura_cm = ? WHERE id = ?")
       ->execute([$peso, $altura, $clienteId]);

    // Guardar en historial de peso siempre que haya cambio o sea registro reciente
    $db->prepare("INSERT INTO peso_historial (cliente_id, peso_kg, fecha) VALUES (?, ?, CURDATE())
                  ON DUPLICATE KEY UPDATE peso_kg = ?")
       ->execute([$clienteId, $peso, $peso]);

    jsonOut(true, 'Tus medidas han sido actualizadas.');
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  GUARDAR DÃAS DE ENTRENAMIENTO (AJAX)
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliGuardarDias(): void {
    csrfCheck();
    $db        = getDB();
    $clienteId = $_SESSION['cliente_id'];
    $dias      = $_POST['dias'] ?? [];

    $dias    = array_filter(array_map('intval', (array)$dias), fn($d) => $d >= 1 && $d <= 7);
    $diasStr = implode(',', array_unique($dias));

    $db->prepare("UPDATE clientes SET dias_entrenamiento = ? WHERE id = ?")
       ->execute([$diasStr ?: null, $clienteId]);

    jsonOut(true, 'Plan semanal actualizado.');
}

/*─────────────────────────────────────────────────────────────
  PAGOS
─────────────────────────────────────────────────────────────*/
function cliPago(): void {
    $db        = getDB();
    $clienteId = (int)$_SESSION['cliente_id'];

    $stCliente = $db->prepare("SELECT entrenador_id FROM clientes WHERE id = ?");
    $stCliente->execute([$clienteId]);
    $entId = (int)($stCliente->fetchColumn() ?: 0);

    $stMetodos = $db->prepare(
        "SELECT id, tipo, banco, titular, numero_cuenta, cedula, telefono, instrucciones, monto_dolares, monto_bs, correo_binance FROM metodos_pago WHERE entrenador_id = ? AND activo = 1"
    );

    $stMetodos->execute([$entId]);
    $metodos = $stMetodos->fetchAll();

    $stPagos = $db->prepare(
        "SELECT id, concepto, monto, fecha_emision, fecha_vence, estado, referencia, comprobante_img, notas_cliente
         FROM pagos
         WHERE cliente_id = ?
         ORDER BY fecha_emision DESC, id DESC"
    );
    $stPagos->execute([$clienteId]);
    $pagos = $stPagos->fetchAll();

    $pageTitle = 'Mis Pagos';
    require BASE_DIR . '/views/cliente/pago.php';
}

function cliGuardarPago(): void {
    csrfCheck();
    $db        = getDB();
    $clienteId = (int)$_SESSION['cliente_id'];
    $userId    = (int)$_SESSION['user_id'];
    $pagoId    = (int)($_POST['pago_id']   ?? 0);
    $referencia= trim($_POST['referencia'] ?? '');
    $notas     = trim($_POST['notas']      ?? '');

    // Verificar propiedad y estado del pago ANTES de aceptar o guardar cualquier archivo
    $stPagoOwn = $db->prepare("SELECT id, estado FROM pagos WHERE id = ? AND cliente_id = ? LIMIT 1");
    $stPagoOwn->execute([$pagoId, $clienteId]);
    $pagoRowOwn = $stPagoOwn->fetch(PDO::FETCH_ASSOC);
    if (!$pagoRowOwn) {
        jsonOut(false, 'Pago no encontrado o sin permisos.', [], 404);
    }
    if (($pagoRowOwn['estado'] ?? '') === 'pagado') {
        jsonOut(false, 'Este pago ya fue aprobado y no puede modificarse.', [], 409);
    }

    // Subir comprobante si viene (validando error, tamaño máximo 8 MB y MIME real)
    $imgPath = null;
    if (!empty($_FILES['comprobante']['name'])) {
        $f = $_FILES['comprobante'];
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            jsonOut(false, 'Error al subir el archivo del comprobante.');
        }
        if ((int)($f['size'] ?? 0) <= 0 || (int)($f['size'] ?? 0) > 8 * 1024 * 1024) {
            jsonOut(false, 'El comprobante no puede superar los 8 MB.');
        }
        $ext     = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp','pdf'];
        if (!in_array($ext, $allowed, true)) {
            jsonOut(false, 'Formato de archivo no permitido.');
        }
        $rawCmp = (string)@file_get_contents((string)$f['tmp_name']);
        if ($rawCmp === '') {
            jsonOut(false, 'No se pudo leer el archivo del comprobante.');
        }
        if (function_exists('finfo_open')) {
            $fi = finfo_open(FILEINFO_MIME_TYPE);
            $realMime = $fi ? (string)finfo_buffer($fi, $rawCmp) : '';
            if ($fi) finfo_close($fi);
            $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
            if (!in_array($realMime, $allowedMimes, true)) {
                jsonOut(false, 'El contenido del comprobante no corresponde a una imagen o PDF válido.');
            }
            if ($realMime === 'application/pdf') {
                $ext = 'pdf';
            }
        }
        $filename = 'uploads/comprobantes/cmp_' . $clienteId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        purgarComprobantesVencidos($db, 10);
        if (!guardarMediaPermanente($rawCmp, $filename, 900, 75, true)) {
            jsonOut(false, 'No se pudo procesar la imagen del comprobante. Verifica el archivo.');
        }
        $imgPath = $filename;
    }

    $upd = $db->prepare(
        "UPDATE pagos SET referencia=?, notas_cliente=?" .
        ($imgPath ? ", comprobante_img=?" : "") .
        " WHERE id=? AND cliente_id=?"
    );
    $params = [$referencia, $notas];
    if ($imgPath) $params[] = $imgPath;
    $params[] = $pagoId;
    $params[] = $clienteId;
    $upd->execute($params);

    // Notificar al entrenador del pago registrado
    try {
        $stEnt = $db->prepare("
            SELECT c.entrenador_id, u.nombre AS atleta_nombre
            FROM clientes c
            JOIN usuarios u ON c.usuario_id = u.id
            WHERE c.id = ?
        ");
        $stEnt->execute([$clienteId]);
        $entRow = $stEnt->fetch();
        if ($entRow && !empty($entRow['entrenador_id'])) {
            $atletaNom = $entRow['atleta_nombre'] ?: ($_SESSION['nombre'] ?? 'Atleta');
            registrarNotificacionSistema([
                'remitente_id'     => $userId,
                'destinatario_id'  => (int)$entRow['entrenador_id'],
                'rol_destinatario' => 'entrenador',
                'tipo_evento'      => 'pago',
                'referencia_id'    => $pagoId,
                'cliente_id'       => $clienteId,
                'entrenador_id'    => (int)$entRow['entrenador_id'],
                'mensaje'          => "El atleta {$atletaNom} ha registrado un reporte de pago (Ref: {$referencia}).",
                'enlace'           => APP_URL . '/entrenador/pagos-recibidos',
                'metadatos'        => ['pago_id' => $pagoId, 'cliente_id' => $clienteId]
            ]);
        }
    } catch (\Throwable $e) {
        error_log('[cliGuardarPago] Error notif: ' . $e->getMessage());
    }

    jsonOut(true, 'Pago registrado. Tu entrenador lo revisará.');
}

/*─────────────────────────────────────────────────────────────
  NOTIFICACIONES (POLLING BIDIRECCIONAL & REAL-TIME)
─────────────────────────────────────────────────────────────*/
function cliNotificaciones(): void {
    $userId    = (int)$_SESSION['user_id'];
    $pageTitle = 'Notificaciones';

    $notificaciones = obtenerNotificacionesUsuario($userId, 'cliente', 100);
    marcarTodasNotificacionesLeidas($userId, 'cliente');

    require BASE_DIR . '/views/cliente/notificaciones.php';
}

function cliApiNotificaciones(): void {
    header('Content-Type: application/json; charset=utf-8');
    $userId = (int)$_SESSION['user_id'];
    $notifs = obtenerNotificacionesUsuario($userId, 'cliente', 30, true);
    $unread = contarNotificacionesNoLeidas($userId, 'cliente');
    echo json_encode([
        'ok'             => true,
        'unread_count'   => $unread,
        'notificaciones' => $notifs
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function cliApiMarcarNotificacion(): void {
    csrfCheck();
    $userId  = (int)$_SESSION['user_id'];
    $raw     = file_get_contents('php://input');
    $data    = json_decode($raw, true) ?: $_POST;
    $notifId = (int)($data['id'] ?? 0);
    if ($notifId > 0) {
        marcarNotificacionLeida($notifId, $userId);
    }
    $unread = contarNotificacionesNoLeidas($userId, 'cliente');
    jsonOut(true, 'Notificación leída.', ['unread_count' => $unread]);
}

function cliApiLeerNotificaciones(): void {
    csrfCheck();
    $userId = (int)$_SESSION['user_id'];
    marcarTodasNotificacionesLeidas($userId, 'cliente');
    jsonOut(true, 'Todas las notificaciones fueron marcadas como leídas.', ['unread_count' => 0]);
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  MODIFICAR RUTINA (solicitud de cambio)
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliModificarRutina(): void {
    $db        = getDB();
    $clienteId = $_SESSION['cliente_id'];
    $rutinaId  = (int)($_GET['rutina'] ?? 0);

    $stRut = $db->prepare(
        "SELECT r.id, r.entrenador_id, r.descripcion, r.dias_semana
         FROM rutinas r WHERE r.id = ? AND r.cliente_id = ?"
    );
    $stRut->execute([$rutinaId, $clienteId]);
    $rutina = $stRut->fetch();
    if (!$rutina) redirect('cliente/dashboard');

    $stEj = $db->prepare(
        "SELECT id, nombre, series, repeticiones, rir, nota_biomecanica, orden
         FROM ejercicios WHERE rutina_id = ? ORDER BY orden"
    );
    $stEj->execute([$rutinaId]);
    $rutina['ejercicios'] = $stEj->fetchAll();

    $entScopeMod = !empty($rutina['entrenador_id']) ? (int)$rutina['entrenador_id'] : null;
    $catalogo = array_map(static fn(array $c): array => [
        'id'           => (int)$c['id'],
        'nombre'       => (string)$c['nombre'],
        'nota_default' => (string)($c['nota_default'] ?? ''),
    ], CatalogoService::obtenerEjerciciosVisibles($db, $entScopeMod));
    usort($catalogo, static fn(array $a, array $b): int => strcasecmp($a['nombre'], $b['nombre']));

    $pageTitle = 'Modificar Rutina';
    require BASE_DIR . '/views/cliente/modificar_rutina.php';
}

function cliGuardarModificacion(): void {
    csrfCheck();
    $db        = getDB();
    $clienteId = (int)($_SESSION['cliente_id'] ?? 0);
    $rutinaId  = (int)($_POST['rutina_id'] ?? 0);
    $tipo      = in_array($_POST['tipo_modificacion'] ?? '', ['temporal', 'permanente']) ? $_POST['tipo_modificacion'] : 'temporal';
    $notas     = trim($_POST['notas'] ?? '');

    $ejerciciosNombres = $_POST['ejercicio_nombre'] ?? [];
    $ejerciciosSeries  = $_POST['ejercicio_series'] ?? [];
    $ejerciciosReps    = $_POST['ejercicio_reps']   ?? [];
    $ejerciciosRir     = $_POST['ejercicio_rir']    ?? [];
    $ejerciciosNota    = $_POST['ejercicio_nota']   ?? [];

    if (!$clienteId || !$rutinaId || empty($ejerciciosNombres)) {
        jsonOut(false, 'Debes agregar al menos un ejercicio o los datos son invÃ¡lidos.');
    }

    $stRut = $db->prepare("SELECT entrenador_id, dias_semana, descripcion FROM rutinas WHERE id = ? AND cliente_id = ?");
    $stRut->execute([$rutinaId, $clienteId]);
    $rutinaOriginal = $stRut->fetch();
    
    if (!$rutinaOriginal) {
        jsonOut(false, 'Rutina original no encontrada o no autorizada.');
    }

    $db->beginTransaction();
    try {
        // ââ LÃGICA UPSERT: Si ya existe una solicitud pendiente para esta rutina/atleta, se sobrescribe con la versiÃ³n mÃ¡s reciente ââ
        $stExist = $db->prepare(
            "SELECT id FROM rutinas 
             WHERE cliente_id = ? AND rutina_padre_id = ? AND es_modificacion = 1 AND estado_modificacion = 'pendiente'
             ORDER BY id DESC LIMIT 1"
        );
        $stExist->execute([$clienteId, $rutinaId]);
        $solicitudId = (int)$stExist->fetchColumn();

        if ($solicitudId > 0) {
            // Actualizar la solicitud existente a la versiÃ³n mÃ¡s reciente
            $upRut = $db->prepare(
                "UPDATE rutinas SET 
                    descripcion = ?, 
                    dias_semana = ?, 
                    tipo_modificacion = ?, 
                    creado_en = NOW() 
                 WHERE id = ?"
            );
            $upRut->execute([
                $notas ?: $rutinaOriginal['descripcion'],
                $rutinaOriginal['dias_semana'],
                $tipo,
                $solicitudId
            ]);

            // Limpiar ejercicios previos de esta solicitud pendiente
            $db->prepare("DELETE FROM ejercicios WHERE rutina_id = ?")->execute([$solicitudId]);
        } else {
            // Insertar nueva propuesta de rutina (estado ENUM válido: 'pendiente')
            $insRut = $db->prepare(
                "INSERT INTO rutinas (cliente_id, entrenador_id, descripcion, dias_semana, estado, rutina_padre_id, es_modificacion, tipo_modificacion, estado_modificacion, creado_en)
                 VALUES (?, ?, ?, ?, 'pendiente', ?, 1, ?, 'pendiente', NOW())"
            );
            $insRut->execute([
                $clienteId, 
                $rutinaOriginal['entrenador_id'], 
                $notas ?: $rutinaOriginal['descripcion'], 
                $rutinaOriginal['dias_semana'], 
                $rutinaId, 
                $tipo
            ]);
            $solicitudId = (int)$db->lastInsertId();
        }

        // Insertar ejercicios actualizados
        $insEj = $db->prepare(
            "INSERT INTO ejercicios (rutina_id, nombre, series, repeticiones, rir, nota_biomecanica, orden)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $ordenIdx = 1;
        foreach ($ejerciciosNombres as $i => $nombreEj) {
            $nom = trim((string)$nombreEj);
            if ($nom === '') continue;
            $rawRir = trim((string)($ejerciciosRir[$i] ?? ''));
            $rirVal = ($rawRir !== '' && strtolower($rawRir) !== 'null' && is_numeric($rawRir))
                ? max(0, min(5, (int)$rawRir))
                : null;
            $insEj->execute([
                $solicitudId,
                $nom,
                max(1, (int)($ejerciciosSeries[$i] ?? 3)),
                trim((string)($ejerciciosReps[$i] ?? '10')),
                $rirVal,
                trim((string)($ejerciciosNota[$i] ?? '')),
                $ordenIdx,
            ]);
            $ordenIdx++;
        }

        // ââ TRIGGER DE NOTIFICACIÃN EN TIEMPO REAL HACIA EL ENTRENADOR ââ
        $diasMap = [1=>'Lunes', 2=>'Martes', 3=>'MiÃ©rcoles', 4=>'Jueves', 5=>'Viernes', 6=>'SÃ¡bado', 7=>'Domingo'];
        $diasArr = array_filter(array_map('intval', explode(',', (string)$rutinaOriginal['dias_semana'])));
        $diasNombres = !empty($diasArr) ? implode(', ', array_map(fn($d) => $diasMap[$d] ?? "DÃ­a $d", $diasArr)) : 'Rutina';

        // Nombre del atleta
        $stAtleta = $db->prepare("SELECT u.nombre FROM clientes c JOIN usuarios u ON c.usuario_id = u.id WHERE c.id = ?");
        $stAtleta->execute([$clienteId]);
        $atletaNombre = $stAtleta->fetchColumn() ?: ($_SESSION['nombre'] ?? 'Atleta');

        $notifTituloMsg = 'Cambio en rutina Â· ' . $atletaNombre;
        $notifDetalle   = $notifTituloMsg . ': ActualizÃ³ su solicitud de cambios para ' . $diasNombres . ' (hace instantes).';
        $notifDetalle = "{$atletaNombre} solicitó una modificación en su rutina";
        $enlace = APP_URL . '/entrenador/asistencias?ver_solicitud=' . $solicitudId . '&cliente_id=' . $clienteId . '#alertas';
        $meta   = json_encode([
            'rutina_id' => $solicitudId, 
            'tipo'      => 'rutina', 
            'atleta'    => $atletaNombre, 
            'dias'      => $diasNombres
        ], JSON_UNESCAPED_UNICODE);

        $entrenadorUsuarioId = (int)$rutinaOriginal['entrenador_id'];
        $atletaUsuarioId     = (int)$_SESSION['user_id'];
        $notifExistenteId    = 0;

        if ($notifExistenteId > 0) {
            $upNotif = $db->prepare(
                "UPDATE notificaciones 
                 SET mensaje = ?, enlace = ?, metadatos = ?, leida = 0, leido = 0, fecha = NOW(), created_at = NOW(),
                     remitente_id = ?, destinatario_id = ?, rol_destinatario = 'entrenador', tipo_evento = 'edicion_rutina', referencia_id = ?
                 WHERE id = ?"
            );
            $upNotif->execute([$notifDetalle, $enlace, $meta, $atletaUsuarioId, $entrenadorUsuarioId, $solicitudId, $notifExistenteId]);
        } else {
            registrarNotificacionSistema([
                'remitente_id'     => $atletaUsuarioId,
                'destinatario_id'  => $entrenadorUsuarioId,
                'rol_destinatario' => 'entrenador',
                'tipo_evento'      => 'edicion_rutina',
                'referencia_id'    => $solicitudId,
                'cliente_id'       => $clienteId,
                'entrenador_id'    => $entrenadorUsuarioId,
                'mensaje'          => $notifDetalle,
                'enlace'           => $enlace,
                'metadatos'        => $meta
            ]);
        }

        $db->commit();
        jsonOut(true, 'Solicitud enviada a tu entrenador con la versiÃ³n mÃ¡s reciente.');
    } catch (\Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('[cliGuardarModificacion] Error: ' . $e->getMessage());
        http_response_code(500);
        jsonOut(false, 'Ocurrió un error al guardar la modificación.');
    }
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  API: DETALLE DEL DÃA â historial real / hoy / planificaciÃ³n
  GET /cliente/api-dia-detalle?fecha=YYYY-MM-DD   (sÃ³lo lectura, rol cliente)

  Modo segÃºn la fecha frente a "hoy" del sistema (date('Y-m-d'), APP_TIMEZONE):
    Â· fecha <  hoy â 'historial'     series REALES de sesion_series (o estado vacÃ­o)
    Â· fecha == hoy â 'hoy'           resumen si ya entrenÃ³; si no, rutina de hoy + acciÃ³n
    Â· fecha >  hoy â 'planificacion' rutina programada en sÃ³lo lectura (sin pesos/reps)
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/

/** ExpresiÃ³n SQL con el nombre legible de una rutina (alias $a de la tabla rutinas). */
function cliSqlNombreRutina(string $a = 'r'): string {
    return "COALESCE(NULLIF(TRIM($a.titulo), ''), NULLIF(TRIM($a.zona_muscular), ''), "
         . "NULLIF(LEFT(TRIM($a.descripcion), 60), ''), CONCAT('Rutina #', $a.id))";
}

/**
 * Mapa dÃ­a ISO (1=Lunâ¦7=Dom) â rutina vigente del atleta.
 * Misma regla que cliRutinaDia (no completadas; modificaciones sÃ³lo si fueron aprobadas);
 * si dos rutinas comparten dÃ­a gana la de menor id (la que muestra la pestaÃ±a Rutina).
 *
 * @return array<int, array{id:int, nombre:string}>
 */
function cliRutinasProgramadasPorDia(PDO $db, int $clienteId): array {
    $st = $db->prepare(
        "SELECT r.id, r.dias_semana, " . cliSqlNombreRutina('r') . " AS nombre
           FROM rutinas r
          WHERE r.cliente_id = ? AND r.estado = 'en_progreso'
            AND (r.es_modificacion IS NULL OR r.es_modificacion = 0 OR r.estado_modificacion = 'aprobada')
          ORDER BY r.creado_en DESC, r.id DESC"
    );
    $st->execute([$clienteId]);

    $mapa = [];
    foreach ($st->fetchAll() as $r) {
        foreach (explode(',', (string)$r['dias_semana']) as $d) {
            $d = (int)trim($d);
            if ($d >= 1 && $d <= 7 && !isset($mapa[$d])) {
                $mapa[$d] = ['id' => (int)$r['id'], 'nombre' => (string)$r['nombre']];
            }
        }
    }
    return $mapa;
}

/** Respaldo cuando el ejercicio no está en el catálogo: deduce el equipo por palabra clave del nombre. */
function cliInferirEquipamiento(string $nombre): ?string {
    $n = strtr(mb_strtolower($nombre, 'UTF-8'), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
    // Coincidencias específicas de equipo
    if (str_contains($n, 'mancuerna')) return 'Mancuernas';
    if (str_contains($n, 'polea'))      return 'Polea';
    if (str_contains($n, 'barra'))      return 'Barra';
    if (str_contains($n, 'maquina'))    return 'Máquina';
    // Deducción por ejercicio tradicional
    if (str_contains($n, 'press militar') || str_contains($n, 'press banca') || str_contains($n, 'press inclinado') || str_contains($n, 'sentadilla') || str_contains($n, 'peso muerto')) return 'Barra';
    if (str_contains($n, 'vuelos') || str_contains($n, 'aperturas') || str_contains($n, 'pajaros')) return 'Mancuernas';
    if (str_contains($n, 'fondos') || str_contains($n, 'dominadas') || str_contains($n, 'flexiones')) return 'Peso Corporal';
    if (str_contains($n, 'prensa') || str_contains($n, 'hack') || str_contains($n, 'extension') || str_contains($n, 'femoral acostado') || str_contains($n, 'abductor')) return 'Máquina';
    return null;
}

/**
 * Series completadas REALES de un día, agrupadas por ejercicio. Un único query (sin N+1):
 * usa el snapshot de sesion_series y recurre a ejercicios/rutinas/catálogo sólo si falta.
 *
 * @return array{ejercicios:array, rutinas:array<int,array{id:?int,nombre:string}>, series:int, volumen:float}
 */
function cliHistorialDia(PDO $db, int $clienteId, string $fecha): array {
    $st = $db->prepare(
        "SELECT ss.ejercicio_id, ss.numero_serie, ss.tipo_serie, ss.reps_realizadas, ss.peso_usado,
                ss.unidad_carga, ss.tipo_implemento, ss.kg_real,
                COALESCE(ss.ejercicio_nombre, e.nombre)            AS ejercicio_nombre,
                e.grupo_muscular, e.unidad_carga AS ej_unidad_carga, e.tipo_implemento AS ej_tipo_implemento,
                COALESCE(ss.rutina_id, e.rutina_id)                AS rutina_id,
                COALESCE(ss.rutina_nombre, " . cliSqlNombreRutina('r') . ") AS rutina_nombre,
                COALESCE(ss.equipamiento,
                         (SELECT c.equipamiento FROM catalogo_ejercicios c
                           WHERE c.nombre = COALESCE(ss.ejercicio_nombre, e.nombre)
                             AND COALESCE(c.oculto, 0) = 0
                             AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL)
                             AND c.equipamiento IS NOT NULL
                           ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC LIMIT 1)) AS equipamiento
           FROM sesion_series ss
           LEFT JOIN ejercicios e ON e.id = ss.ejercicio_id
           LEFT JOIN rutinas    r ON r.id = COALESCE(ss.rutina_id, e.rutina_id)
          WHERE ss.cliente_id = ? AND ss.fecha = ? AND ss.completado = 1
          ORDER BY COALESCE(e.orden, 255), ss.ejercicio_id, ss.numero_serie, ss.id"
    );
    $st->execute([$clienteId, $fecha]);

    $ejercicios = [];
    $rutinas    = [];
    $totalSeries = 0;
    $volumen     = 0.0;

    foreach ($st->fetchAll() as $row) {
        $nombre = (string)($row['ejercicio_nombre'] ?? 'Ejercicio');
        $key    = $row['ejercicio_id'] !== null ? 'id' . $row['ejercicio_id'] : 'n' . $nombre;
        $unidad = strtolower(trim((string)($row['unidad_carga'] ?: ($row['ej_unidad_carga'] ?: 'kg'))));
        $imp    = strtolower(trim((string)($row['tipo_implemento'] ?: ($row['ej_tipo_implemento'] ?: 'barra'))));

        if (!isset($ejercicios[$key])) {
            $ejercicios[$key] = [
                'nombre'          => $nombre,
                'grupo_muscular'  => $row['grupo_muscular'],
                'equipamiento'    => $row['equipamiento'] ?: cliInferirEquipamiento($nombre),
                'unidad_carga'    => $unidad,
                'tipo_implemento' => $imp,
                'series'          => [],
            ];
        }

        $reps   = $row['reps_realizadas'] !== null ? (int)$row['reps_realizadas'] : null;
        $peso   = $row['peso_usado']      !== null ? (float)$row['peso_usado']    : null;
        $kgReal = $row['kg_real']         !== null ? (float)$row['kg_real']       : $peso;

        $ejercicios[$key]['series'][] = [
            'numero' => (int)$row['numero_serie'],
            'tipo'   => (string)$row['tipo_serie'],
            'reps'   => $reps,
            'peso'   => $peso,
            'unidad' => $unidad,
            'kg_real'=> $kgReal,
        ];
        $totalSeries++;

        // El calentamiento y peso corporal no inflan el volumen en kg
        if ($row['tipo_serie'] !== 'calentamiento' && $reps !== null && $kgReal !== null && $unidad !== 'placas' && $imp !== 'sin_peso') {
            $volumen += $reps * $kgReal;
        }

        $rid = $row['rutina_id'] !== null ? (int)$row['rutina_id'] : 0;
        if (!isset($rutinas[$rid])) {
            $rutinas[$rid] = ['id' => $rid ?: null, 'nombre' => (string)($row['rutina_nombre'] ?: 'Rutina')];
        }
    }

    return [
        'ejercicios' => array_values($ejercicios),
        'rutinas'    => array_values($rutinas),
        'series'     => $totalSeries,
        'volumen'    => round($volumen, 1),
    ];
}

/** Ejercicios asignados por el entrenador a una rutina (vista previa, sin datos de ejecuciÃ³n). */
function cliEjerciciosProgramados(PDO $db, int $rutinaId): array {
    $st = $db->prepare(
        "SELECT e.nombre, e.grupo_muscular, e.series, e.repeticiones, e.rir,
                (SELECT c.equipamiento FROM catalogo_ejercicios c
                  WHERE c.nombre = e.nombre AND c.equipamiento IS NOT NULL
                    AND COALESCE(c.oculto, 0) = 0
                    AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL)
                  ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC LIMIT 1) AS equipamiento
           FROM ejercicios e
           JOIN rutinas r ON r.id = e.rutina_id
          WHERE e.rutina_id = ?
          ORDER BY e.orden, e.id"
    );
    $st->execute([$rutinaId]);

    return array_map(static fn(array $e): array => [
        'nombre'         => (string)$e['nombre'],
        'grupo_muscular' => $e['grupo_muscular'],
        'equipamiento'   => $e['equipamiento'] ?: cliInferirEquipamiento((string)$e['nombre']),
        'series_total'   => (int)$e['series'],
        'repeticiones'   => $e['repeticiones'],
        'rir'            => $e['rir'],
    ], $st->fetchAll());
}

/** Respuesta JSON uniforme (anti-XSS: HEX_TAG/AMP/APOS/QUOT) y terminaciÃ³n. */
function cliJson(array $payload, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(
        $payload,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function cliApiDiaDetalle(): void {
    try {
        $db        = getDB();
        $clienteId = (int)$_SESSION['cliente_id'];
        session_write_close();
        $fecha     = (string)($_GET['fecha'] ?? '');

        // 1. ValidaciÃ³n estricta: formato Y fecha real (rechaza 2026-02-31) dentro de un rango sensato
        $dt   = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        $errs = DateTimeImmutable::getLastErrors();
        if (!$dt || ($errs && ($errs['warning_count'] > 0 || $errs['error_count'] > 0)) || $dt->format('Y-m-d') !== $fecha) {
            cliJson(['ok' => false, 'msg' => 'Fecha invÃ¡lida.'], 400);
        }
        $hoy = date('Y-m-d');
        if ($fecha < '2020-01-01' || $fecha > date('Y-m-d', strtotime($hoy . ' +62 days'))) {
            cliJson(['ok' => false, 'msg' => 'Fecha fuera de rango.'], 422);
        }

        // 2. Modo temporal frente a la fecha actual del sistema
        $modo = $fecha < $hoy ? 'historial' : ($fecha === $hoy ? 'hoy' : 'planificacion');
        $dow  = (int)$dt->format('N');

        $base = ['ok' => true, 'fecha' => $fecha, 'fecha_hoy' => $hoy, 'modo' => $modo, 'accion' => null];

        // 3. HISTORIAL y HOY: datos reales guardados desde el mÃ³dulo de Rutina
        if ($modo !== 'planificacion') {
            $hist = cliHistorialDia($db, $clienteId, $fecha);

            if ($hist['series'] > 0) {
                $estado       = 'completado';
                $accion       = null;
                $planificadas = 0;

                // Calcular total de series planificadas para las rutinas entrenadas en este día
                $rutinasIds = array_filter(array_column($hist['rutinas'], 'id'));
                if (!empty($rutinasIds)) {
                    $inIds = implode(',', array_map('intval', $rutinasIds));
                    $stPlan = $db->query("SELECT COALESCE(SUM(series), 0) FROM ejercicios WHERE rutina_id IN ($inIds)");
                    $planificadas = (int)$stPlan->fetchColumn();
                }

                // Consultar estado de sesión en sesiones_asistencia
                $stAsis = $db->prepare("
                    SELECT estado FROM sesiones_asistencia 
                    WHERE cliente_id = ? AND DATE(inicio_en) = ? 
                    ORDER BY id DESC LIMIT 1
                ");
                $stAsis->execute([$clienteId, $fecha]);
                $estadoAsis = (string)($stAsis->fetchColumn() ?: '');

                if ($modo === 'hoy') {
                    $prog = cliRutinasProgramadasPorDia($db, $clienteId)[$dow] ?? null;
                    if ($prog) {
                        if ($planificadas === 0) {
                            $stPlan = $db->prepare('SELECT COALESCE(SUM(series), 0) FROM ejercicios WHERE rutina_id = ?');
                            $stPlan->execute([$prog['id']]);
                            $planificadas = (int)$stPlan->fetchColumn();
                        }
                        if ($planificadas > $hist['series'] && $estadoAsis !== 'completada') {
                            $estado = 'parcial';
                            $accion = [
                                'label' => 'Continuar entrenando',
                                'url'   => APP_URL . '/cliente/rutina-dia?rutina=' . $prog['id'],
                            ];
                        }
                    }
                } else {
                    // Modo HISTORIAL: Si quedaron series pendientes o la sesión no se completó
                    if (($planificadas > 0 && $hist['series'] < $planificadas) || $estadoAsis === 'incompleta' || ($estadoAsis !== 'completada' && $hist['series'] > 0)) {
                        $estado = 'incompleta';
                    }
                }

                cliJson(array_merge($base, [
                    'accion'  => $accion,
                    'estado'  => $estado,
                    'rutina'  => ['nombre' => implode(' · ', array_column($hist['rutinas'], 'nombre'))],
                    'resumen' => [
                        'ejercicios'          => count($hist['ejercicios']),
                        'series'              => $hist['series'],
                        'series_planificadas' => $planificadas,
                        'volumen_kg'          => $hist['volumen'],
                    ],
                    'ejercicios' => $hist['ejercicios'],
                ]));
            }

            if ($modo === 'historial') {
                cliJson(array_merge($base, ['estado' => 'sin_actividad', 'rutina' => null, 'resumen' => null, 'ejercicios' => []]));
            }
            // hoy sin actividad â cae a la rutina programada de hoy (abajo)
        }

        // 4. HOY pendiente y PLANIFICACIÃN: rutina programada para ese dÃ­a de la semana
        $prog = cliRutinasProgramadasPorDia($db, $clienteId)[$dow] ?? null;
        if (!$prog) {
            cliJson(array_merge($base, ['estado' => 'sin_rutina', 'rutina' => null, 'resumen' => null, 'ejercicios' => []]));
        }

        $ejs = cliEjerciciosProgramados($db, $prog['id']);
        cliJson(array_merge($base, [
            'estado'  => $modo === 'hoy' ? 'pendiente' : 'programado',
            'rutina'  => ['id' => $prog['id'], 'nombre' => $prog['nombre']],
            'resumen' => ['ejercicios' => count($ejs), 'series' => array_sum(array_column($ejs, 'series_total'))],
            'ejercicios' => $ejs,
            'accion'  => $modo === 'hoy'
                ? ['label' => 'Ir a entrenar hoy', 'url' => APP_URL . '/cliente/rutina-dia?rutina=' . $prog['id']]
                : null,
        ]));
    } catch (\Throwable $e) {
        error_log('[cliApiDiaDetalle] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        cliJson(['ok' => false, 'msg' => 'No se pudo cargar el detalle del dÃ­a.'], 500);
    }
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  API: HISTORIAL COMPLETO DE PESO CORPORAL
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliApiPesoHistorial(): void {
    header('Content-Type: application/json');
    $db        = getDB();
    $clienteId = $_SESSION['cliente_id'];

    $st = $db->prepare(
        "SELECT fecha, peso_kg FROM peso_historial
         WHERE cliente_id = ?
         ORDER BY fecha ASC"
    );
    $st->execute([$clienteId]);
    $rows = $st->fetchAll();

    echo json_encode(['ok' => true, 'data' => $rows]);
    exit;
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  API: EDITAR UN REGISTRO DE PESO (por fecha)
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliApiEditarPeso(): void {
    header('Content-Type: application/json');
    csrfCheck();
    $db        = getDB();
    $clienteId = $_SESSION['cliente_id'];
    $fecha     = $_POST['fecha']    ?? '';
    $pesoRaw   = $_POST['peso'] ?? '0';
    $pesoStr   = str_replace(',', '.', $pesoRaw);
    $nuevoPeso = (float)$pesoStr;
    error_log("Recibido peso: '$pesoRaw' -> convertido a float: $nuevoPeso");

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        echo json_encode(['ok' => false, 'msg' => 'Fecha invÃ¡lida']);
        exit;
    }
    if ($nuevoPeso < 35 || $nuevoPeso > 160) {
        echo json_encode(['ok' => false, 'msg' => 'Peso fuera de rango (35-160 kg)']);
        exit;
    }

    // Verificar que el registro pertenece a este cliente
    $st = $db->prepare(
        "SELECT id FROM peso_historial WHERE cliente_id = ? AND fecha = ?"
    );
    $st->execute([$clienteId, $fecha]);
    if (!$st->fetch()) {
        echo json_encode(['ok' => false, 'msg' => 'Registro no encontrado']);
        exit;
    }

    $db->prepare(
        "UPDATE peso_historial SET peso_kg = ? WHERE cliente_id = ? AND fecha = ?"
    )->execute([$nuevoPeso, $clienteId, $fecha]);

    // Si es el registro mÃ¡s reciente, actualizar tambiÃ©n clientes.peso_kg
    $stLast = $db->prepare(
        "SELECT fecha FROM peso_historial WHERE cliente_id = ? ORDER BY fecha DESC LIMIT 1"
    );
    $stLast->execute([$clienteId]);
    $lastFecha = $stLast->fetchColumn();
    if ($lastFecha === $fecha) {
        $db->prepare("UPDATE clientes SET peso_kg = ? WHERE id = ?")
           ->execute([$nuevoPeso, $clienteId]);
    }

    echo json_encode(['ok' => true, 'msg' => 'Peso actualizado correctamente']);
    exit;
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  API: REGISTRAR NUEVO PESO CORPORAL (HOY)
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliApiNuevoPeso(): void {
    header('Content-Type: application/json');
    csrfCheck();
    $db        = getDB();
    $clienteId = $_SESSION['cliente_id'];
    $pesoRaw   = $_POST['peso'] ?? '0';
    $pesoStr   = str_replace(',', '.', $pesoRaw);
    $nuevoPeso = (float)$pesoStr;

    if ($nuevoPeso < 35 || $nuevoPeso > 160) {
        echo json_encode(['ok' => false, 'msg' => 'Peso fuera de rango (35-160 kg)']);
        exit;
    }

    // Insertar o actualizar para el dÃ­a de hoy
    $db->prepare("INSERT INTO peso_historial (cliente_id, peso_kg, fecha) VALUES (?, ?, CURDATE())
                  ON DUPLICATE KEY UPDATE peso_kg = ?")
       ->execute([$clienteId, $nuevoPeso, $nuevoPeso]);

    // Actualizar el peso del perfil siempre
    $db->prepare("UPDATE clientes SET peso_kg = ? WHERE id = ?")
       ->execute([$nuevoPeso, $clienteId]);

    echo json_encode(['ok' => true, 'msg' => 'Nuevo peso registrado con Ã©xito']);
    exit;
}

/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  API: OBTENER TIENDA (secciones + productos) â CLIENTE
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliApiTiendaGet(): void {
    $db = getDB();
    $clienteId = (int)($_SESSION['cliente_id'] ?? 0);
    $stEnt = $db->prepare("SELECT entrenador_id FROM clientes WHERE id = ? LIMIT 1");
    $stEnt->execute([$clienteId]);
    $entAsignadoId = (int)($stEnt->fetchColumn() ?: 0);
    $mem = $entAsignadoId > 0 ? obtenerEstadoMembresiaEntrenador($entAsignadoId) : null;
    if (!$mem || empty($mem['tienda_activa'])) {
        jsonResponse(['ok' => true, 'tienda_activa' => 0, 'secciones' => []]);
    }

    $stSecs = $db->prepare("SELECT id, nombre FROM tienda_secciones WHERE entrenador_id = ? ORDER BY orden, nombre");
    $stSecs->execute([$entAsignadoId]);
    $secs = $stSecs->fetchAll(PDO::FETCH_ASSOC);
    $result = [];
    if (!empty($secs)) {
        $secIds = array_column($secs, 'id');
        $phSec = implode(',', array_fill(0, count($secIds), '?'));
        $params = array_merge([$entAsignadoId], $secIds);
        $stProds = $db->prepare(
            "SELECT id, seccion_id, nombre, descripcion, precio, imagen_path FROM tienda_productos
             WHERE entrenador_id = ? AND seccion_id IN ($phSec) AND activo = 1 ORDER BY seccion_id, orden, id"
        );
        $stProds->execute($params);
        $prodsBySec = [];
        foreach ($stProds->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $prodsBySec[$p['seccion_id']][] = $p;
        }
        foreach ($secs as $sec) {
            $result[] = [
                'id'        => $sec['id'],
                'nombre'    => $sec['nombre'],
                'productos' => $prodsBySec[$sec['id']] ?? [],
            ];
        }
    }
    jsonResponse([
        'ok'            => true,
        'tienda_activa' => 1,
        'tienda_nombre' => $mem['tienda_nombre'] ?? 'SUPLEMENTOS',
        'secciones'     => $result,
    ]);
}


/*âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ
  API: REORDENAR EJERCICIOS DE LA RUTINA â CLIENTE
âââââââââââââââââââââââââââââââââââââââââââââââââââââââââââââ*/
function cliReordenarEjercicios(): void {
    header('Content-Type: application/json; charset=utf-8');
    csrfCheck();

    $clienteId = (int)($_SESSION['cliente_id'] ?? 0);
    $rutinaId  = (int)($_POST['rutina_id'] ?? 0);
    $ordenRaw  = $_POST['orden'] ?? '[]';
    $ordenIds  = is_array($ordenRaw) ? $ordenRaw : json_decode((string)$ordenRaw, true);

    if (!$clienteId || !$rutinaId || !is_array($ordenIds) || empty($ordenIds)) {
        echo json_encode(['ok' => false, 'msg' => 'Datos incompletos para actualizar el orden.']);
        exit;
    }

    $db = getDB();

    // VerificaciÃ³n defensiva de pertenencia de la rutina
    $stRut = $db->prepare("SELECT id FROM rutinas WHERE id = ? AND cliente_id = ?");
    $stRut->execute([$rutinaId, $clienteId]);
    if (!$stRut->fetch()) {
        echo json_encode(['ok' => false, 'msg' => 'Rutina no vÃ¡lida o no autorizada.']);
        exit;
    }

    try {
        $db->beginTransaction();

        $stUpdate = $db->prepare("UPDATE ejercicios SET orden = ? WHERE id = ? AND rutina_id = ?");
        $pos = 1;
        foreach ($ordenIds as $id) {
            $ejId = (int)$id;
            if ($ejId > 0) {
                $stUpdate->execute([$pos, $ejId, $rutinaId]);
                $pos++;
            }
        }

        // Si se enviaron ejercicios para eliminar
        $delRaw = $_POST['eliminados'] ?? '[]';
        $delIds = is_array($delRaw) ? $delRaw : json_decode((string)$delRaw, true);
        if (is_array($delIds) && !empty($delIds)) {
            $stDel = $db->prepare("DELETE FROM ejercicios WHERE id = ? AND rutina_id = ?");
            foreach ($delIds as $id) {
                $ejId = (int)$id;
                if ($ejId > 0) {
                    $stDel->execute([$ejId, $rutinaId]);
                }
            }
        }

        // Notificar al entrenador sobre la alteración de orden de la rutina
        try {
            $stEnt = $db->prepare("
                SELECT c.entrenador_id, u.nombre AS atleta_nombre, r.descripcion AS rutina_nombre
                FROM clientes c
                JOIN usuarios u ON c.usuario_id = u.id
                LEFT JOIN rutinas r ON r.id = ?
                WHERE c.id = ?
            ");
            $stEnt->execute([$rutinaId, $clienteId]);
            $entRow = $stEnt->fetch();
            if ($entRow && !empty($entRow['entrenador_id'])) {
                $atletaNom = $entRow['atleta_nombre'] ?: ($_SESSION['nombre'] ?? 'Atleta');
                $rutNom    = $entRow['rutina_nombre'] ?: 'su rutina';
                registrarNotificacionSistema([
                    'remitente_id'     => (int)$_SESSION['user_id'],
                    'destinatario_id'  => (int)$entRow['entrenador_id'],
                    'rol_destinatario' => 'entrenador',
                    'tipo_evento'      => 'edicion_rutina',
                    'referencia_id'    => $rutinaId,
                    'cliente_id'       => $clienteId,
                    'entrenador_id'    => (int)$entRow['entrenador_id'],
                    'mensaje'          => "El atleta {$atletaNom} ha reordenado los ejercicios de {$rutNom}.",
                    'enlace'           => APP_URL . '/entrenador/perfil-cliente?id=' . $clienteId,
                    'metadatos'        => ['rutina_id' => $rutinaId, 'cliente_id' => $clienteId]
                ]);
            }
        } catch (\Throwable $e) {
            error_log('[Reordenar Rutina] Error notif: ' . $e->getMessage());
        }

        $db->commit();
        echo json_encode(['ok' => true, 'msg' => '¡Nuevo orden guardado exitosamente!']);
    } catch (\Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('[Reordenar Rutina] Error: ' . $e->getMessage());
        echo json_encode(['ok' => false, 'msg' => 'Error al guardar el orden en la base de datos.']);
    }
    exit;
}

/*─────────────────────────────────────────────────────────────
  API: GUARDAR / ACTUALIZAR META DEL ATLETA (IN-SITU)
─────────────────────────────────────────────────────────────*/
function cliApiGuardarMeta(): void {
    header('Content-Type: application/json; charset=utf-8');
    csrfCheck();

    $clienteId = (int)($_SESSION['cliente_id'] ?? 0);
    if (!$clienteId) {
        echo json_encode(['ok' => false, 'msg' => 'Sesión no válida o expirada.']);
        exit;
    }

    $raw = file_get_contents('php://input');
    $body = json_decode($raw, true) ?? [];

    $id          = sanitizeInput($body['id'] ?? '', 50);
    $titulo      = sanitizeInput($body['titulo'] ?? '', 100);
    $categoria   = sanitizeInput($body['categoria'] ?? 'general', 50);
    $icono       = sanitizeInput($body['icono'] ?? 'ti-target', 50);
    $color       = sanitizeInput($body['color'] ?? '#9BA8AB', 30);
    $customTexto = !empty($body['custom_texto']) ? sanitizeInput((string)$body['custom_texto'], 255) : null;
    $omitido     = !empty($body['omitido']);

    $subnivel = null;
    if (!empty($body['subnivel']) && is_array($body['subnivel'])) {
        $subnivel = [
            'clave'     => sanitizeInput($body['subnivel']['clave'] ?? '', 50),
            'titulo'    => sanitizeInput($body['subnivel']['titulo'] ?? '', 100),
            'subtitulo' => sanitizeInput($body['subnivel']['subtitulo'] ?? '', 200),
            'silueta'   => sanitizeInput($body['subnivel']['silueta'] ?? '', 50),
            'icono'     => sanitizeInput($body['subnivel']['icono'] ?? 'ti-sparkles', 50)
        ];
    }

    if ($omitido) {
        $metaDetalle = [
            'id'             => null,
            'titulo'         => null,
            'subnivel'       => null,
            'custom_texto'   => null,
            'omitido'        => true,
            'actualizado_en' => date('Y-m-d H:i:s')
        ];
        $objetivoTexto = null;
    } else {
        if ($id === 'otros') {
            if (empty($customTexto)) {
                echo json_encode(['ok' => false, 'msg' => 'Por favor escribe tu meta personalizada.']);
                exit;
            }
            $titulo = $customTexto;
        } elseif (empty($titulo)) {
            echo json_encode(['ok' => false, 'msg' => 'Debes seleccionar una meta válida.']);
            exit;
        }

        $metaDetalle = [
            'id'             => $id ?: 'meta',
            'titulo'         => $titulo,
            'categoria'      => $categoria,
            'icono'          => $icono,
            'color'          => $color,
            'subnivel'       => $subnivel,
            'custom_texto'   => $customTexto,
            'omitido'        => false,
            'actualizado_en' => date('Y-m-d H:i:s')
        ];
        $objetivoTexto = $customTexto ?: ($subnivel ? ($titulo . ' (' . $subnivel['titulo'] . ')') : $titulo);
    }

    $db = getDB();
    try {
        $metaJson = json_encode($metaDetalle, JSON_UNESCAPED_UNICODE);

        $st = $db->prepare("UPDATE clientes SET objetivo = ?, meta_detalle = ? WHERE id = ?");
        $st->execute([$objetivoTexto, $metaJson, $clienteId]);

        // Sincronizar catálogo/metas activas si no fue omitido
        if (!$omitido && !empty($titulo)) {
            $stCat = $db->prepare("SELECT id FROM objetivos_catalogo WHERE LOWER(TRIM(nombre)) = LOWER(TRIM(?)) LIMIT 1");
            $stCat->execute([$titulo]);
            $objId = $stCat->fetchColumn();
            if (!$objId) {
                $insCat = $db->prepare("INSERT INTO objetivos_catalogo (nombre, icono, color) VALUES (?, ?, ?)");
                $insCat->execute([$titulo, $icono, $color]);
                $objId = $db->lastInsertId();
            }
            if ($objId) {
                $db->prepare("INSERT IGNORE INTO cliente_objetivos (cliente_id, objetivo_id, prioridad) VALUES (?, ?, 1)")
                   ->execute([$clienteId, $objId]);
            }
        }

        echo json_encode(['ok' => true, 'msg' => '¡Meta actualizada correctamente!', 'meta' => $metaDetalle]);
    } catch (\Throwable $e) {
        error_log('[cliApiGuardarMeta] Error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'msg' => 'Error al guardar la meta en el servidor.']);
    }
    exit;
}

/*─────────────────────────────────────────────────────────────
  API: EJERCICIOS REALES POR GRUPO MUSCULAR (ESTRICTO)
─────────────────────────────────────────────────────────────*/
function cliApiProgresoEjercicios(): void {
    header('Content-Type: application/json');
    $db = getDB();

    $clienteId = (int)($_SESSION['cliente_id'] ?? 0);
    $reqAtletaId = (int)($_GET['atleta_id'] ?? 0);
    if ($reqAtletaId > 0 && ($_SESSION['rol'] ?? '') === 'entrenador') {
        $clienteId = $reqAtletaId;
    }
    session_write_close();

    $grupo = trim($_GET['grupo'] ?? '');
    if (!$clienteId || empty($grupo)) {
        echo json_encode(['ok' => false, 'ejercicios' => [], 'msg' => 'Parámetros inválidos']);
        exit;
    }

    try {
        $ejercicios = obtenerProgresoEjercicios($db, $clienteId, $grupo);
        echo json_encode([
            'ok'         => true,
            'grupo'      => $grupo,
            'ejercicios' => $ejercicios
        ], JSON_UNESCAPED_UNICODE);
    } catch (\Throwable $e) {
        error_log('[cliApiProgresoEjercicios] Error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'msg' => 'Error al consultar ejercicios']);
    }
    exit;
}

/*─────────────────────────────────────────────────────────────
  API: HISTORIAL CRONOLÓGICO Y CONSOLIDADO DE PESOS POR EJERCICIO
─────────────────────────────────────────────────────────────*/
function cliApiProgresoHistorial(): void {
    header('Content-Type: application/json');
    $db = getDB();

    $clienteId = (int)($_SESSION['cliente_id'] ?? 0);
    $reqAtletaId = (int)($_GET['atleta_id'] ?? 0);
    if ($reqAtletaId > 0 && ($_SESSION['rol'] ?? '') === 'entrenador') {
        $clienteId = $reqAtletaId;
    }
    session_write_close();

    $nombreEj = trim($_GET['ejercicio_nombre'] ?? '');
    $ejId = (int)($_GET['ejercicio_id'] ?? 0);

    if (!$clienteId || (empty($nombreEj) && $ejId <= 0)) {
        echo json_encode(['ok' => false, 'historial' => [], 'msg' => 'Parámetros inválidos']);
        exit;
    }

    try {
        $resultado = obtenerProgresoHistorial($db, $clienteId, $nombreEj, $ejId);
        echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
    } catch (\Throwable $e) {
        error_log('[cliApiProgresoHistorial] Error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'msg' => 'Error al consultar historial']);
    }
    exit;
}




