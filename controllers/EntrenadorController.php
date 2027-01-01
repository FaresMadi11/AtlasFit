<?php
// controllers/EntrenadorController.php
require_once BASE_DIR . '/models/UsuarioModel.php';
requireRole('entrenador');
releaseSessionLockIfReadOnly();

$action = $segment[1] ?? 'dashboard';

match($action) {
    'dashboard'         => entDashboard(),
    'clientes'          => entClientes(),
    'registrar-cliente' => entRegistrarCliente(),
    'guardar-cliente'   => entGuardarCliente(),
    'perfil-cliente'    => entPerfilCliente(),
    'asignar-rutina'    => entAsignarRutina(),
    'guardar-rutina'          => entGuardarRutina(),
    'guardar-plantilla-rutina'=> entGuardarPlantillaRutina(),
    'crear-rutina'            => entCrearRutina(),
    'estadisticas-cliente' => entEstadisticasCliente(),
    'actualizar-medidas'=> entActualizarMedidas(),
    'terminar-sesion'   => entTerminarSesion(),
    'asistencias'       => entAsistencias(),
    'asistencias-filtro' => entAsistenciasFiltro(),
    'asistencias-verificar' => entVerificarSesion(),
    'asistencias-data'  => entAsistenciasData(),
    'pagos-recibidos'   => entPagosRecibidos(),
    'metodos-pago'      => entMetodosPago(),
    'guardar-metodo'    => entGuardarMetodo(),
    'eliminar-metodo'   => entEliminarMetodo(),
    'aprobar-pago'      => entAprobarPago(),
    'api-pagos-cliente'      => entApiPagosCliente(),
    'api-guardar-mensualidad' => entApiGuardarMensualidad(),
    'configuracion'     => entConfiguracion(),
    'guardar-config'    => entGuardarConfig(),
    'guardar-ajustes-whatsapp' => entGuardarAjustesWhatsApp(),
    'api-toggle-tienda'        => entApiToggleTienda(),
    'api-tienda-nombre'        => entApiTiendaNombre(),
    'api-generar-codigo'       => entApiGenerarCodigo(),
    'revisar-modificacion'  => entRevisarModificacion(),
    'aprobar-modificacion'  => entAprobarModificacion(),
    'rechazar-modificacion' => entRechazarModificacion(),
    'grafica-ejercicio'    => entGraficaEjercicio(),
    'cambiar-password-atleta' => entCambiarPasswordAtleta(),
    'cambiar-rol-atleta'   => entCambiarRolAtleta(),
    'eliminar-atleta'      => entEliminarAtleta(),
    'api-tienda-get'        => entApiTiendaGet(),
    'api-tienda-secciones'  => entApiTiendaSecciones(),
    'api-tienda-agregar'    => entApiTiendaAgregar(),
    'api-tienda-editar'     => entApiTiendaEditar(),
    'api-tienda-borrar'     => entApiTiendaBorrar(),
    'api-tienda-nueva-seccion' => entApiTiendaNuevaSeccion(),
    'api-catalogo-list'        => entApiCatalogoList(),
    'api-catalogo-agregar'     => entApiCatalogoAgregar(),
    'api-catalogo-editar'      => entApiCatalogoEditar(),
    'api-catalogo-borrar'      => entApiCatalogoBorrar(),
    'api-leer-notificaciones'  => entApiLeerNotificaciones(),
    'api-marcar-notificacion'  => entApiMarcarNotificacion(),
    'api-notificaciones'       => entApiNotificaciones(),
    'notificaciones'           => entNotificaciones(),
    'api-rutina-live'          => entApiRutinaLive(),
    'api-aprobar-atleta'       => entApiAprobarAtleta(),
    'api-progreso-ejercicios'  => entApiProgresoEjercicios(),
    'api-progreso-historial'   => entApiProgresoHistorial(),
    'api-dia-detalle'          => entApiDiaDetalle(),
    'api-rutina-ejercicio'     => entApiRutinaEjercicio(),
    'api-guardar-serie-atleta' => entApiGuardarSerieAtleta(),
    'api-dias-atleta'          => entApiDiasAtleta(),
    'api-listar-plantillas-catalogo'  => entApiListarPlantillasCatalogo(),
    'api-guardar-plantilla-catalogo' => entApiGuardarPlantillaCatalogo(),
    'api-guardar-rutina-como-plantilla' => entApiGuardarRutinaComoPlantilla(),
    'api-eliminar-plantilla-catalogo'=> entApiEliminarPlantillaCatalogo(),
    'api-guardar-tema-sistema'       => entApiGuardarTemaSistema(),
    'api-eliminar-rutina'            => entApiEliminarRutina(),
    'api-actualizar-rutina-completa' => entApiActualizarRutinaCompleta(),
    'api-importar-historial-analizar'=> entApiImportarHistorialAnalizar(),
    'api-importar-historial-guardar' => entApiImportarHistorialGuardar(),
    'descargar-respaldo-db'          => entDescargarRespaldoDb(),
    'exportar-atleta-excel'          => entExportarAtletaExcel(),
    'api-cliente-medidas'            => entApiClienteMedidas(),
    'api-guardar-cliente-medidas'    => entApiGuardarClienteMedidas(),
    'api-cambiar-genero-cliente'     => entApiCambiarGeneroCliente(),
    default             => entDashboard(),
};

/*─────────────────────────────────────────────────────────────
  PERFIL DE ATLETA PERSONAL DEL ENTRENADOR (MI RUTINA)
─────────────────────────────────────────────────────────────*/
function entObtenerClienteIdPropio(PDO $db, int $entId): int {
    if ($entId <= 0) {
        return 0;
    }

    $st = $db->prepare("SELECT id, entrenador_id FROM clientes WHERE usuario_id = ? LIMIT 1");
    $st->execute([$entId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $cid = (int)$row['id'];
        if ((int)($row['entrenador_id'] ?? 0) !== $entId) {
            $db->prepare("UPDATE clientes SET entrenador_id = ? WHERE id = ?")->execute([$entId, $cid]);
        }
        return $cid;
    }

    $db->prepare(
        "INSERT INTO clientes (usuario_id, entrenador_id, peso_kg, altura_cm, objetivo)
         VALUES (?, ?, 75.0, 175.0, 'Mi Rutina Personal')"
    )->execute([$entId, $entId]);

    return (int)$db->lastInsertId();
}

function entObtenerDiasProgramados(PDO $db, int $clienteId): array {
    if ($clienteId <= 0) {
        return [];
    }
    $st = $db->prepare(
        "SELECT dias_semana
         FROM rutinas
         WHERE cliente_id = ?
           AND estado = 'en_progreso'
           AND (es_modificacion IS NULL OR es_modificacion = 0 OR estado_modificacion = 'aprobada')"
    );
    $st->execute([$clienteId]);
    $diasSet = [];
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $ds) {
        foreach (explode(',', (string)$ds) as $part) {
            $d = (int)trim($part);
            if ($d >= 1 && $d <= 7) {
                $diasSet[$d] = true;
            }
        }
    }
    $dias = array_keys($diasSet);
    sort($dias);
    return $dias;
}

/*─────────────────────────────────────────────────────────────
  DASHBOARD
─────────────────────────────────────────────────────────────*/
function entDashboard(): void {
    $db          = getDB();
    $entId       = (int)$_SESSION['user_id'];
    $membresiaEntrenador = obtenerEstadoMembresiaEntrenador($entId);
    $miClienteIdEnt      = entObtenerClienteIdPropio($db, $entId);
    $miDiasProgramadosEnt = entObtenerDiasProgramados($db, $miClienteIdEnt);

    $stClientes  = $db->prepare("SELECT COUNT(*) FROM clientes c JOIN usuarios u ON c.usuario_id = u.id WHERE c.entrenador_id = ? AND c.usuario_id != ? AND u.rol = 'cliente' AND u.estado_cuenta = 'activo'");
    $stClientes->execute([$entId, $entId]);
    $totalClientes = (int)$stClientes->fetchColumn();

    $hoy = date('N');

    $stVerificar = $db->prepare(
        "SELECT COUNT(DISTINCT sa.cliente_id) FROM sesiones_asistencia sa
         JOIN clientes c ON sa.cliente_id = c.id
         JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.entrenador_id = ? AND c.usuario_id != ? AND u.rol = 'cliente' AND u.estado_cuenta = 'activo' AND sa.estado = 'completada' 
           AND DATE(sa.fin_en) = CURDATE()
           AND (sa.verificada = 0 OR sa.verificada IS NULL)"
    );
    $stVerificar->execute([$entId, $entId]);
    $totalVerificar = (int)$stVerificar->fetchColumn();

    $stSinTerminar = $db->prepare(
        "SELECT COUNT(DISTINCT c.id) FROM clientes c
         JOIN usuarios u ON c.usuario_id = u.id
         JOIN (
             SELECT cliente_id, MAX(id) AS max_id
             FROM rutinas r2
             WHERE r2.estado = 'en_progreso'
               AND (r2.es_modificacion IS NULL OR r2.es_modificacion = 0 OR r2.estado_modificacion = 'aprobada')
               AND (r2.dias_semana = '' OR FIND_IN_SET(?, r2.dias_semana))
             GROUP BY cliente_id
         ) r_lat ON r_lat.cliente_id = c.id
         JOIN rutinas r ON r.id = r_lat.max_id
         WHERE c.entrenador_id = ? AND c.usuario_id != ? AND u.rol = 'cliente' AND u.estado_cuenta = 'activo'
           AND NOT EXISTS (
               SELECT 1 FROM sesiones_asistencia sa 
               WHERE sa.cliente_id = c.id 
                 AND (DATE(sa.inicio_en) = CURDATE() OR DATE(sa.fin_en) = CURDATE())
           )"
    );
    $stSinTerminar->execute([$hoy, $entId, $entId]);
    $totalSinTerminar = (int)$stSinTerminar->fetchColumn();

    $stSinAsignar = $db->prepare(
        "SELECT COUNT(DISTINCT c.id) FROM clientes c
         JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.entrenador_id = ? AND c.usuario_id != ? AND u.rol = 'cliente' AND u.estado_cuenta = 'activo'
           AND NOT EXISTS (
               SELECT 1 FROM rutinas r 
               WHERE r.cliente_id = c.id 
                 AND r.estado = 'en_progreso'
                 AND (r.es_modificacion IS NULL OR r.es_modificacion = 0)
           )"
    );
    $stSinAsignar->execute([$entId, $entId]);
    $totalSinAsignar = (int)$stSinAsignar->fetchColumn();

    // Objetivos del entrenador para el widget
    $stObj = $db->prepare("SELECT u.nombre FROM usuarios u WHERE u.id = ?");
    $stObj->execute([$entId]);
    $entrenador = $stObj->fetch();

    // Tareas urgentes: modificaciones pendientes (una entrada por atleta)
    $stModPendientes = $db->prepare(
        "SELECT MAX(r.id) AS rutina_id, COUNT(*) AS total_solicitudes,
                u.nombre AS atleta_nombre, u.id AS atleta_id
         FROM rutinas r
         JOIN clientes c ON r.cliente_id = c.id
         JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.entrenador_id = ? AND r.es_modificacion = 1 AND r.estado_modificacion = 'pendiente'
         GROUP BY r.cliente_id, u.id, u.nombre"
    );
    $stModPendientes->execute([$entId]);
    $urgentTasks = $stModPendientes->fetchAll();
    $totalModPendientes = count($urgentTasks);

    // Tienda: secciones y productos del entrenador (solo si tiene la tienda activada)
    $tiendaActiva = (int)($membresiaEntrenador['tienda_activa'] ?? 0);
    $tiendaNombre = (string)($membresiaEntrenador['tienda_nombre'] ?? 'SUPLEMENTOS');
    $tiendaSecciones = [];
    $tiendaProductos = [];
    if ($tiendaActiva === 1) {
        $stSecs = $db->prepare("SELECT id, nombre FROM tienda_secciones WHERE entrenador_id = ? ORDER BY orden, nombre");
        $stSecs->execute([$entId]);
        $tiendaSecciones = $stSecs->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($tiendaSecciones)) {
            $secIds = array_column($tiendaSecciones, 'id');
            $phSec = implode(',', array_fill(0, count($secIds), '?'));
            $params = array_merge([$entId], $secIds);
            $stProd = $db->prepare(
                "SELECT id, seccion_id, nombre, descripcion, precio, imagen_path, activo FROM tienda_productos
                 WHERE entrenador_id = ? AND seccion_id IN ($phSec) ORDER BY seccion_id, orden, id"
            );
            $stProd->execute($params);
            foreach ($stProd->fetchAll(PDO::FETCH_ASSOC) as $p) {
                $tiendaProductos[$p['seccion_id']][] = $p;
            }
        }
    }


    // Notificaciones aisladas por rol
    $notificaciones = obtenerNotificacionesUsuario((int)$entId, 'entrenador', 10, true);
    $unreadNotifs   = contarNotificacionesNoLeidas((int)$entId, 'entrenador');

    $pageTitle = 'Dashboard';
    require BASE_DIR . '/views/entrenador/dashboard.php';
}

/*─────────────────────────────────────────────────────────────
  LISTA DE CLIENTES
─────────────────────────────────────────────────────────────*/
function entClientes(): void {
    $db    = getDB();
    $entId = $_SESSION['user_id'];

    $stmt  = $db->prepare(
        "SELECT u.id, u.nombre, u.email, u.activo, u.estado_cuenta,
                c.id AS cliente_id, c.peso_kg, c.altura_cm, c.objetivo
         FROM clientes c
         JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.entrenador_id = ? AND c.usuario_id != ? AND u.rol != 'admin' AND u.estado_cuenta = 'activo'
         ORDER BY LOWER(TRIM(u.nombre)) ASC, u.id ASC"
    );
    $stmt->execute([$entId, $entId]);
    $clientes = $stmt->fetchAll();
    xpOrdenarPorNombreAlfabetico($clientes, 'nombre');

    // Zero N+1: cargar el primer peso registrado de todos los clientes en 1 sola consulta
    if (!empty($clientes)) {
        $cIds = array_values(array_unique(array_filter(array_map(static fn($r) => (int)$r['cliente_id'], $clientes))));
        $pesoInicialMap = [];
        if (!empty($cIds)) {
            $phC = implode(',', array_fill(0, count($cIds), '?'));
            $stPh = $db->prepare(
                "SELECT cliente_id, peso_kg
                 FROM peso_historial
                 WHERE cliente_id IN ($phC)
                 ORDER BY cliente_id ASC, fecha ASC, id ASC"
            );
            $stPh->execute($cIds);
            foreach ($stPh->fetchAll(PDO::FETCH_ASSOC) as $phRow) {
                $cidKey = (int)$phRow['cliente_id'];
                if (!array_key_exists($cidKey, $pesoInicialMap)) {
                    $pesoInicialMap[$cidKey] = $phRow['peso_kg'];
                }
            }
        }
        foreach ($clientes as &$cliRow) {
            $cliRow['peso_inicial'] = $pesoInicialMap[(int)$cliRow['cliente_id']] ?? null;
        }
        unset($cliRow);
    }

    $stPend = $db->prepare(
        "SELECT u.id AS usuario_id, u.nombre, u.email, u.estado_cuenta, c.id AS cliente_id
         FROM clientes c
         JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.entrenador_id = ? AND u.estado_cuenta = 'pendiente'
         ORDER BY u.id DESC"
    );
    $stPend->execute([$entId]);
    $solicitudesPendientes = $stPend->fetchAll();

    // Solicitudes de modificación pendientes, indexadas por cliente_id
    $stMod = $db->prepare(
        "SELECT r.id AS rutina_id, r.cliente_id, r.tipo_modificacion, r.descripcion, r.creado_en,
                u.nombre AS atleta
         FROM rutinas r
         JOIN clientes c ON r.cliente_id = c.id
         JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.entrenador_id = ? AND r.es_modificacion = 1 AND r.estado_modificacion = 'pendiente'
         ORDER BY r.creado_en ASC"
    );
    $stMod->execute([$entId]);
    $modificacionesPendientes = [];
    foreach ($stMod->fetchAll() as $mod) {
        $modificacionesPendientes[$mod['cliente_id']] = $mod;
    }

    $pageTitle = 'Mis Atletas';
    require BASE_DIR . '/views/entrenador/clientes.php';
}

/*─────────────────────────────────────────────────────────────
  REGISTRAR / GUARDAR CLIENTE
─────────────────────────────────────────────────────────────*/
function entRegistrarCliente(): void {
    $pageTitle = 'Registrar Atleta';
    require BASE_DIR . '/views/entrenador/registrar_cliente.php';
}

function entGuardarCliente(): void {
    csrfCheck();
    header('Content-Type: application/json');

    $db    = getDB();
    $entId = (int)$_SESSION['user_id'];

    // Soportar tanto payload JSON (fetch) como FormData clásico
    $raw = file_get_contents('php://input');
    $jsonData = json_decode($raw, true);
    $in = is_array($jsonData) ? $jsonData : $_POST;

    $nombres   = trim((string)($in['nombres'] ?? ''));
    $apellidos = trim((string)($in['apellidos'] ?? ''));
    if (!$nombres && !empty($in['nombre'])) {
        $parts = explode(' ', trim((string)$in['nombre']), 2);
        $nombres = $parts[0] ?? '';
        $apellidos = $parts[1] ?? '';
    }
    $cedulaRaw = trim((string)($in['cedula'] ?? ''));
    $cedula    = UsuarioModel::normalizarCedula($cedulaRaw);
    $email     = sanitizeEmail((string)($in['email'] ?? ''));
    $password  = trim((string)($in['password'] ?? ''));
    $pregunta  = trim((string)($in['pregunta_seguridad'] ?? '¿Cuál fue tu primera mascota?'));
    $respuesta = trim((string)($in['respuesta_seguridad'] ?? 'Mascota'));

    $fechaNacRaw = trim((string)($in['fecha_nacimiento'] ?? ($in['fecha_nac'] ?? '2005-06-15')));
    $fechaNac    = '2005-06-15';
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fechaNacRaw, $fnM) && checkdate((int)$fnM[2], (int)$fnM[3], (int)$fnM[1])) {
        $fechaNac = $fechaNacRaw;
    }

    $pesoRaw     = (float)($in['peso_kg'] ?? ($in['peso'] ?? 70.0));
    $pesoKg      = ($pesoRaw >= 35 && $pesoRaw <= 160) ? round($pesoRaw, 1) : 70.0;

    $alturaRaw   = (float)($in['altura_cm'] ?? ($in['altura'] ?? 170.0));
    $alturaCm    = ($alturaRaw >= 100 && $alturaRaw <= 250) ? round($alturaRaw) : 170.0;

    // Metas seleccionadas
    $metas = [];
    $metaDetalle = null;
    $rawMetasJson = $in['metas_json'] ?? null;
    if (is_string($rawMetasJson)) {
        $decoded = json_decode($rawMetasJson, true);
        if (is_array($decoded)) {
            $metaDetalle = $decoded;
            if (!empty($decoded['titulo'])) $metas[] = $decoded['titulo'];
            elseif (!empty($decoded['custom_texto'])) $metas[] = $decoded['custom_texto'];
        }
    } elseif (is_array($rawMetasJson)) {
        $metaDetalle = $rawMetasJson;
        if (!empty($rawMetasJson['titulo'])) $metas[] = $rawMetasJson['titulo'];
        elseif (!empty($rawMetasJson['custom_texto'])) $metas[] = $rawMetasJson['custom_texto'];
    } elseif (!empty($in['objetivo'])) {
        $metas[] = trim((string)$in['objetivo']);
    }

    if (empty($nombres) || empty($email) || empty($password)) {
        jsonOut(false, 'Nombres, email y contraseña son requeridos.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonOut(false, 'Email inválido.');
    }
    if (strlen($password) < 8) {
        jsonOut(false, 'La contraseña debe tener al menos 8 caracteres.');
    }
    if ($cedula === null && !empty($cedulaRaw)) {
        jsonOut(false, 'La cédula no tiene un formato válido (ej. V-12345678).');
    }

    $um = new UsuarioModel();
    if ($um->emailExists($email)) {
        jsonOut(false, 'Ese correo electrónico ya está registrado.');
    }
    if ($cedula && $um->cedulaExists($cedula)) {
        jsonOut(false, 'Esa cédula ya está registrada.');
    }

    try {
        $passHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $respHash = password_hash(strtolower(trim($respuesta)), PASSWORD_DEFAULT);
        $nombreCompleto = trim($nombres . ' ' . $apellidos);

        $ids = $um->registrarAtleta(
            $nombreCompleto,
            $email,
            $passHash,
            $cedula ?: ('V-' . time()),
            $pregunta,
            $respHash,
            $entId,
            $fechaNac,
            $pesoKg,
            $alturaCm,
            $metas,
            $metaDetalle
        );

        // Cuenta activa inmediatamente al ser creada por el entrenador
        $db->prepare("UPDATE usuarios SET estado_cuenta = 'activo' WHERE id = ?")->execute([$ids['usuario_id']]);

        jsonOut(true, 'Atleta registrado y vinculado correctamente.', [
            'cliente_id' => $ids['cliente_id'],
            'usuario_id' => $ids['usuario_id']
        ]);
    } catch (\Throwable $e) {
        error_log('[entGuardarCliente] ' . $e->getMessage());
        jsonOut(false, 'Error interno al guardar el atleta.', [], 500);
    }
}

/*─────────────────────────────────────────────────────────────
  PERFIL DEL CLIENTE
─────────────────────────────────────────────────────────────*/
function entPerfilCliente(): void {
    $db       = getDB();
    $entId    = $_SESSION['user_id'];
    $clienteId = (int)($_GET['id'] ?? 0);
    
    // Soporte para fecha seleccionada
    $fechaSeleccionada = $_GET['date'] ?? date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaSeleccionada)) {
        $fechaSeleccionada = date('Y-m-d');
    }
    $diaHoyNum = (int)date('N', strtotime($fechaSeleccionada));

    // Verificar que pertenece a este entrenador
    $stmt = $db->prepare(
        "SELECT u.id AS usuario_id, u.nombre, u.email, u.estado_cuenta, u.activo,
                c.id AS cliente_id, c.peso_kg, c.altura_cm, COALESCE(c.genero, 'masculino') AS genero, c.objetivo, c.fecha_nac, c.dias_entrenamiento
         FROM clientes c
         JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.id = ? AND c.entrenador_id = ?"
    );
    $stmt->execute([$clienteId, $entId]);
    $cliente = $stmt->fetch();
    if (!$cliente) redirect('entrenador/clientes');
    $cliente['id'] = $clienteId;
    $cliente['usuario_id'] = (int)($cliente['usuario_id'] ?? 0);

    // Días de entrenamiento del atleta
    $diasEntrenamiento = $cliente['dias_entrenamiento'] ?? '';

    // Objetivos y metas del atleta
    $stObj = $db->prepare(
        "SELECT oc.id, oc.nombre, oc.icono, oc.color
         FROM cliente_objetivos co
         JOIN objetivos_catalogo oc ON co.objetivo_id = oc.id
         WHERE co.cliente_id = ?
         ORDER BY co.prioridad ASC, oc.id ASC"
    );
    $stObj->execute([$clienteId]);
    $clienteObjetivos = $stObj->fetchAll();

    // Rutinas del cliente (con ejercicios + reps)
    $filtroF1 = $_GET['f1'] ?? null;
    $filtroF2 = $_GET['f2'] ?? null;
    
    $sqlRutinas = "SELECT r.id, r.descripcion, r.estado, r.dias_semana, r.creado_en
         FROM rutinas r
         WHERE r.cliente_id = ?";
    $paramsRutinas = [$clienteId];

    if ($filtroF1 && $filtroF2) {
        $sqlRutinas .= " AND DATE(r.creado_en) BETWEEN ? AND ?";
        $paramsRutinas[] = $filtroF1;
        $paramsRutinas[] = $filtroF2;
    } elseif ($filtroF1) {
        $sqlRutinas .= " AND DATE(r.creado_en) = ?";
        $paramsRutinas[] = $filtroF1;
    }

    $sqlRutinas .= " ORDER BY r.creado_en DESC";

    $stRut = $db->prepare($sqlRutinas);
    $stRut->execute($paramsRutinas);
    $rutinas = $stRut->fetchAll();

    // Zero N+1: pre-cargar todos los ejercicios de todas las rutinas del cliente en 1 sola consulta
    $ejerciciosPorRutina = [];
    if (!empty($rutinas)) {
        $rutIds = array_values(array_unique(array_filter(array_map(static fn($r) => (int)$r['id'], $rutinas))));
        if (!empty($rutIds)) {
            $phR = implode(',', array_fill(0, count($rutIds), '?'));
            $stEjRut = $db->prepare(
                "SELECT e.id, e.rutina_id, e.nombre, e.series, e.repeticiones, e.grupo_muscular, e.orden, e.rir,
                        COUNT(CASE WHEN s.completado=1 THEN 1 END) AS series_hechas,
                        COALESCE(MAX(s.reps_realizadas), 0) AS max_reps,
                        COALESCE(MAX(s.peso_usado), 0) AS max_peso
                 FROM ejercicios e
                 LEFT JOIN sesiones s ON s.ejercicio_id = e.id AND s.cliente_id = ?
                 WHERE e.rutina_id IN ($phR)
                 GROUP BY e.id, e.rutina_id, e.nombre, e.series, e.repeticiones, e.grupo_muscular, e.orden, e.rir
                 ORDER BY e.rutina_id, e.orden"
            );
            $stEjRut->execute(array_merge([$clienteId], $rutIds));
            foreach ($stEjRut->fetchAll() as $ejRow) {
                $ejerciciosPorRutina[(int)$ejRow['rutina_id']][] = $ejRow;
            }
        }
    }

    $rutinaHoy = null;
    $ejerciciosHoy = [];

    foreach ($rutinas as &$rut) {
        $rut['ejercicios'] = $ejerciciosPorRutina[(int)$rut['id']] ?? [];
        
        $grupos = array_filter(array_unique(array_column($rut['ejercicios'], 'grupo_muscular')));
        $rut['grupos_musculares'] = !empty($grupos) ? implode(', ', $grupos) : 'General';
        
        // Detectar si esta es la rutina asignada para la fecha seleccionada
        if (!$rutinaHoy && in_array($rut['estado'] ?? '', ['en_progreso', 'pendiente'], true)) {
            $dias = array_map('intval', explode(',', $rut['dias_semana'] ?? ''));
            // Si el día seleccionado está en los días de la semana O es una rutina genérica sin días específicos
            if (in_array($diaHoyNum, $dias) || empty($rut['dias_semana'])) {
                $rutinaHoy = $rut;
                
                // Cargar el estado exacto de los ejercicios para esta fecha
                $stHoy = $db->prepare(
                    "SELECT e.id, e.nombre, e.series, e.repeticiones, e.rir, e.orden,
                            (SELECT 1 FROM sesiones s 
                             WHERE s.ejercicio_id = e.id 
                               AND s.cliente_id = ? 
                               AND s.fecha = ?
                               AND s.completado = 1 
                             LIMIT 1) AS completado,
                            (SELECT s.reps_realizadas FROM sesiones s 
                             WHERE s.ejercicio_id = e.id 
                               AND s.cliente_id = ? 
                               AND s.fecha = ?
                               AND s.completado = 1 
                             ORDER BY s.id DESC LIMIT 1) AS reps_realizadas
                     FROM ejercicios e
                     WHERE e.rutina_id = ? ORDER BY e.orden"
                );
                $stHoy->execute([$clienteId, $fechaSeleccionada, $clienteId, $fechaSeleccionada, $rut['id']]);
                $ejerciciosHoy = $stHoy->fetchAll();
            }
        }
    }
    unset($rut);

    // Pagos
    $stPag = $db->prepare(
        "SELECT id, concepto, monto, fecha_vence, estado, comprobante_img
         FROM pagos WHERE cliente_id = ? ORDER BY fecha_vence DESC"
    );
    $stPag->execute([$clienteId]);
    $pagos = $stPag->fetchAll();

    // Sesión activa
    $stSes = $db->prepare(
        "SELECT sa.id, sa.inicio_en, r.descripcion AS rutina_nombre
         FROM sesiones_asistencia sa
         JOIN rutinas r ON sa.rutina_id = r.id
         WHERE sa.cliente_id = ? AND sa.estado = 'iniciada'
         ORDER BY sa.inicio_en DESC LIMIT 1"
    );
    $stSes->execute([$clienteId]);
    $sesActiva = $stSes->fetch() ?: null;

    // Historial de peso completo para gráfica Aurora (sin límite artificial para abarcar todo el progreso)
    $stPeso = $db->prepare(
        "SELECT fecha, peso_kg FROM peso_historial WHERE cliente_id = ? ORDER BY fecha ASC"
    );
    $stPeso->execute([$clienteId]);
    $pesoRows = $stPeso->fetchAll();
    $pesoData = [
        'primero' => $pesoRows[0] ?? null,
        'ultimo'  => end($pesoRows) ?: null,
        'todos'   => $pesoRows,
    ];

    // Lista de ejercicios disponibles para la gráfica de cargas
    $stEjFilter = $db->prepare(
        "SELECT DISTINCT e.id, e.nombre
         FROM ejercicios e
         JOIN rutinas r ON e.rutina_id = r.id
         JOIN sesiones s ON s.ejercicio_id = e.id
         WHERE r.cliente_id = ? AND s.peso_usado IS NOT NULL AND s.peso_usado > 0
         ORDER BY e.nombre"
    );
    $stEjFilter->execute([$clienteId]);
    $ejerciciosFiltro = $stEjFilter->fetchAll();

    // Historial y medidas anatómicas y biomecánicas del atleta
    $stMedidas = $db->prepare("
        SELECT *
        FROM cliente_medidas
        WHERE cliente_id = ?
        ORDER BY fecha DESC, id DESC
    ");
    $stMedidas->execute([$clienteId]);
    $historialMedidas = $stMedidas->fetchAll(PDO::FETCH_ASSOC);
    $medidasActuales = !empty($historialMedidas) ? $historialMedidas[0] : null;

    // Categorías musculares para el catálogo visual de ejercicios en modo Actualizar Rutina
    $categoriasCatalogo = [];
    try {
        $categoriasCatalogo = $db->query(
            "SELECT id, nombre, grupo, icono FROM categorias_musculares ORDER BY FIELD(grupo, 'upper_body', 'lower_body', 'other'), orden ASC, nombre ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (\Throwable $e) {
        $categoriasCatalogo = [];
    }

    $pageTitle = 'Perfil del Atleta';
    require BASE_DIR . '/views/entrenador/perfil_cliente.php';
}

/*─────────────────────────────────────────────────────────────
  GRÁFICA DE PESO DE EJERCICIO (AJAX)
─────────────────────────────────────────────────────────────*/
function entGraficaEjercicio(): void {
    requireRole('entrenador');
    $db         = getDB();
    $entId      = $_SESSION['user_id'];
    $ejercicioId = (int)($_GET['ejercicio_id'] ?? 0);
    $clienteId   = (int)($_GET['cliente_id'] ?? 0);

    // Seguridad: verificar que el cliente pertenece a este entrenador
    $stVerif = $db->prepare("SELECT id FROM clientes WHERE id = ? AND entrenador_id = ?");
    $stVerif->execute([$clienteId, $entId]);
    if (!$stVerif->fetch()) { jsonOut(false, 'No autorizado.'); return; }

    // Historial de pesos usados en este ejercicio
    $st = $db->prepare(
        "SELECT s.fecha, s.peso_usado, s.reps_realizadas, e.nombre AS ejercicio
         FROM sesiones s
         JOIN ejercicios e ON e.id = s.ejercicio_id
         WHERE s.ejercicio_id = ? AND s.cliente_id = ? AND s.peso_usado IS NOT NULL AND s.peso_usado > 0
         ORDER BY s.fecha ASC"
    );
    $st->execute([$ejercicioId, $clienteId]);
    $rows = $st->fetchAll();

    if (empty($rows)) { jsonOut(true, 'ok', ['rows' => [], 'diff' => null]); return; }

    $primero = $rows[0];
    $ultimo  = end($rows);
    $diffPeso = round((float)$ultimo['peso_usado'] - (float)$primero['peso_usado'], 2);
    $diffDias = (int)((strtotime($ultimo['fecha']) - strtotime($primero['fecha'])) / 86400);

    header('Content-Type: application/json');
    echo json_encode([
        'ok'   => true,
        'rows' => $rows,
        'diff' => [
            'nombre'     => $primero['ejercicio'],
            'pesoInicio' => $primero['peso_usado'],
            'pesoActual' => $ultimo['peso_usado'],
            'fechaInicio'=> $primero['fecha'],
            'fechaActual'=> $ultimo['fecha'],
            'diffPeso'   => $diffPeso,
            'diffDias'   => $diffDias,
        ]
    ]);
    exit;
}

/*─────────────────────────────────────────────────────────────
  ASIGNAR / GUARDAR RUTINA
─────────────────────────────────────────────────────────────*/
function entAsignarRutina(): void {
    $id = (int)($_GET['id'] ?? 0);
    redirect('entrenador/crear-rutina' . ($id ? "?atleta_id=$id" : ""));
}

function entGuardarRutina(): void {
    csrfCheck();
    $db        = getDB();
    $entId     = $_SESSION['user_id'];
    $clienteId = (int)($_POST['cliente_id'] ?? 0);
    $descripcion = trim($_POST['descripcion'] ?? '');
    $dias      = $_POST['dias'] ?? []; // Array de días seleccionados (1-7)

    $ejerciciosNombres = $_POST['ejercicio_nombre']    ?? [];
    $ejerciciosSeries  = $_POST['ejercicio_series']    ?? [];
    $ejerciciosReps    = $_POST['ejercicio_reps']      ?? [];
    $ejerciciosRir     = $_POST['ejercicio_rir']       ?? [];
    $ejerciciosNota    = $_POST['ejercicio_nota']      ?? [];

    if (!$clienteId || empty($ejerciciosNombres)) {
        jsonOut(false, 'Debes agregar al menos un ejercicio.');
    }

    // Verificar que cliente pertenece al entrenador
    $chk = $db->prepare("SELECT id FROM clientes WHERE id = ? AND entrenador_id = ?");
    $chk->execute([$clienteId, $entId]);
    if (!$chk->fetch()) jsonOut(false, 'Cliente no encontrado.');

    // Validar colisión de días con rutinas activas (Zero Multiple Routines per Day)
    $diasNums = array_filter(array_map('intval', (array)$dias));
    if (!empty($diasNums)) {
        $stCol = $db->prepare(
            "SELECT r.id, r.dias_semana, 
                    COALESCE(NULLIF(TRIM(r.titulo), ''), NULLIF(TRIM(r.zona_muscular), ''), 
                             NULLIF(LEFT(TRIM(r.descripcion), 60), ''), CONCAT('Rutina #', r.id)) AS nombre
             FROM rutinas r
             WHERE r.cliente_id = ?
               AND r.estado IN ('en_progreso', 'pendiente')
               AND (r.es_modificacion IS NULL OR r.es_modificacion = 0 OR r.estado_modificacion = 'aprobada')"
        );
        $stCol->execute([$clienteId]);
        $activas = $stCol->fetchAll(PDO::FETCH_ASSOC);

        $diasMetaNombres = [1=>'Lunes', 2=>'Martes', 3=>'Miércoles', 4=>'Jueves', 5=>'Viernes', 6=>'Sábado', 7=>'Domingo'];
        $colisiones = [];
        foreach ($activas as $act) {
            $actDias = array_filter(array_map('intval', explode(',', (string)$act['dias_semana'])));
            foreach ($diasNums as $dReq) {
                if (in_array($dReq, $actDias, true)) {
                    $colisiones[] = ($diasMetaNombres[$dReq] ?? "Día $dReq") . " (ocupado por \"{$act['nombre']}\")";
                }
            }
        }
        if (!empty($colisiones)) {
            jsonOut(false, 'El atleta ya tiene una rutina asignada para ' . implode(', ', array_unique($colisiones)) . '. No se puede asignar más de una rutina por día.');
            return;
        }
    }

    $db->beginTransaction();
    try {
        $diasStr = implode(',', $dias);
        if (empty($diasStr)) $diasStr = (string)date('N');
        
        $insRut = $db->prepare(
            "INSERT INTO rutinas (cliente_id, entrenador_id, descripcion, dias_semana, estado)
             VALUES (?, ?, ?, ?, 'en_progreso')"
        );
        $insRut->execute([$clienteId, $entId, $descripcion, $diasStr]);
        $rutinaId = (int)$db->lastInsertId();

        // Ejercicios
        $insEj = $db->prepare(
            "INSERT INTO ejercicios (rutina_id, nombre, series, repeticiones, rir, nota_biomecanica, orden, tipo_implemento, unidad_carga)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($ejerciciosNombres as $i => $nombreEj) {
            $nom = trim($nombreEj);
            if (!$nom) continue;

            // Inferencia de tipo de implemento por catálogo o nombre
            $tipoImp = 'barra';
            $uniCarga = 'kg';
            $nomLower = strtolower($nom);
            if (strpos($nomLower, 'mancuerna') !== false) {
                $tipoImp = 'mancuerna';
            } elseif (strpos($nomLower, 'polea') !== false || strpos($nomLower, 'maquina') !== false || strpos($nomLower, 'máquina') !== false) {
                $tipoImp = 'polea_maquina';
            } elseif (strpos($nomLower, 'corporal') !== false || strpos($nomLower, 'plank') !== false || strpos($nomLower, 'flexion') !== false || strpos($nomLower, 'dominada') !== false || strpos($nomLower, 'fondo') !== false || strpos($nomLower, 'crunch') !== false || strpos($nomLower, 'abdomen') !== false) {
                $tipoImp = 'sin_peso';
                $uniCarga = 'ninguna';
            }

            $rawRir = trim((string)($ejerciciosRir[$i] ?? ''));
            $rirClean = ($rawRir !== '' && is_numeric($rawRir)) ? max(0, min(5, (int)$rawRir)) : null;

            $insEj->execute([
                $rutinaId,
                $nom,
                max(1, min(30, (int)($ejerciciosSeries[$i] ?? 3))),
                trim((string)($ejerciciosReps[$i]   ?? '10')) ?: '10',
                $rirClean,
                trim((string)($ejerciciosNota[$i]    ?? '')),
                $i + 1,
                $tipoImp,
                $uniCarga
            ]);
        }

        $db->commit();
        registrarNotificacionSistema([
            'remitente_id'     => $entId,
            'cliente_id'       => $clienteId,
            'entrenador_id'    => $entId,
            'rol_destinatario' => 'cliente',
            'tipo_evento'      => 'rutina_asignada',
            'referencia_id'    => $rutinaId,
            'mensaje'          => 'El entrenador te ha asignado/actualizado una rutina: ' . $descripcion,
            'enlace'           => APP_URL . '/cliente/rutinas',
            'metadatos'        => ['rutina_id' => $rutinaId]
        ]);
        jsonOut(true, 'Rutina guardada correctamente.');
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('[entGuardarRutina] ' . $e->getMessage());
        jsonOut(false, 'Error interno al guardar la rutina.', [], 500);
    }
}

function entCrearRutina(): void {
    $db    = getDB();
    $entId = (int)$_SESSION['user_id'];
    $miClienteIdEnt = entObtenerClienteIdPropio($db, $entId);
    $entNombre = trim((string)($_SESSION['nombre'] ?? 'Entrenador')) ?: 'Entrenador';

    // Clientes del entrenador (incluye el perfil personal del entrenador en primer lugar)
    $stmt = $db->prepare(
        "SELECT c.id, u.nombre, c.usuario_id
         FROM clientes c
         JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.entrenador_id = ?
         ORDER BY (c.usuario_id = ?) DESC, u.nombre ASC"
    );
    $stmt->execute([$entId, $entId]);
    $rowsCli = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $clientes = [];
    foreach ($rowsCli as $rc) {
        if ((int)($rc['usuario_id'] ?? 0) === $entId) {
            $rc['nombre'] = $entNombre . ' (Mi Rutina Personal)';
        }
        $clientes[] = $rc;
    }

    $catalogo = CatalogoService::obtenerEjerciciosVisibles($db, (int)$entId);
    usort($catalogo, static fn(array $a, array $b): int => strcasecmp((string)$a['nombre'], (string)$b['nombre']));

    // Categorías musculares para Vista B
    $categorias = $db->query(
        "SELECT id, grupo, nombre, icono FROM categorias_musculares ORDER BY orden, id"
    )->fetchAll();

    $rutina_id = isset($_GET['editar']) ? (int)$_GET['editar'] : (isset($_GET['rutina_id']) ? (int)$_GET['rutina_id'] : null);
    $rutinaEditar = null;
    $ejerciciosEditar = [];
    if ($rutina_id) {
        $stR = $db->prepare(
            "SELECT r.* FROM rutinas r
             JOIN clientes c ON c.id = r.cliente_id
             WHERE r.id = ? AND c.entrenador_id = ?"
        );
        $stR->execute([$rutina_id, (int)$_SESSION['user_id']]);
        $rutinaEditar = $stR->fetch() ?: null;
        if ($rutinaEditar) {
            ensureRoutineRestAndRirSchema($db);
            $atleta_id = (int)$rutinaEditar['cliente_id'];
            $stEj = $db->prepare("SELECT * FROM ejercicios WHERE rutina_id = ? ORDER BY orden ASC");
            $stEj->execute([$rutina_id]);
            $ejerciciosEditar = $stEj->fetchAll(PDO::FETCH_ASSOC);

            // Cargar series detalladas y descansos por serie desde plantilla_series si existe
            $plantillaId = (int)($rutinaEditar['plantilla_id'] ?? 0);
            foreach ($ejerciciosEditar as &$ej) {
                $seriesList = [];
                $descansoEj = null;
                $descansosSeriePl = [];
                $rirDesmarcado = ($ej['rir'] === null);
                if ($plantillaId > 0) {
                    $stS = $db->prepare("
                        SELECT pe.descanso_segundos, ps.numero_serie, ps.tipo_serie, ps.kg_objetivo, ps.reps_objetivo, ps.rir,
                               ps.descanso_segundos AS serie_descanso_segundos
                        FROM plantilla_ejercicios pe
                        LEFT JOIN plantilla_series ps ON ps.plantilla_ej_id = pe.id
                        WHERE pe.plantilla_id = ? AND (pe.orden = ? OR LOWER(TRIM(pe.nombre_override)) = LOWER(TRIM(?)))
                        ORDER BY ps.numero_serie ASC
                    ");
                    $stS->execute([$plantillaId, (int)$ej['orden'], $ej['nombre']]);
                    foreach ($stS->fetchAll(PDO::FETCH_ASSOC) as $rowS) {
                        if ($descansoEj === null && $rowS['descanso_segundos'] !== null) {
                            $descansoEj = (int)$rowS['descanso_segundos'];
                        }
                        if ($rowS['numero_serie'] !== null) {
                            $sNumPl = (int)$rowS['numero_serie'];
                            $seriesList[] = [
                                'numero_serie'  => $sNumPl,
                                'tipo_serie'    => (string)($rowS['tipo_serie'] ?: 'normal'),
                                'kg_objetivo'   => $rowS['kg_objetivo'] !== null ? (float)$rowS['kg_objetivo'] : null,
                                'reps_objetivo' => $rowS['reps_objetivo'] !== null ? (int)$rowS['reps_objetivo'] : null,
                                'rir'           => $rirDesmarcado ? null : ($rowS['rir'] !== null ? (int)$rowS['rir'] : null),
                            ];
                            if ($rowS['serie_descanso_segundos'] !== null && (int)$rowS['serie_descanso_segundos'] > 0) {
                                $descansosSeriePl[$sNumPl] = min(3600, (int)$rowS['serie_descanso_segundos']);
                            }
                        }
                    }
                }

                if (empty($seriesList)) {
                    $numS = max(1, (int)($ej['series'] ?? 3));
                    $repsNum = is_numeric($ej['repeticiones'] ?? null) ? (int)$ej['repeticiones'] : 10;
                    $rirNum  = $rirDesmarcado ? null : (int)$ej['rir'];
                    for ($s = 1; $s <= $numS; $s++) {
                        $seriesList[] = [
                            'numero_serie'  => $s,
                            'tipo_serie'    => 'normal',
                            'kg_objetivo'   => null,
                            'reps_objetivo' => $repsNum,
                            'rir'           => $rirNum
                        ];
                    }
                }
                $descRaw = !empty($ej['descansos_json']) ? $ej['descansos_json'] : (!empty($descansosSeriePl) ? $descansosSeriePl : null);
                $descMap = xpNormalizarDescansosMap($descRaw, $descansoEj, count($seriesList));
                $ej['descanso_segundos'] = !empty($descMap) ? (int)reset($descMap) : $descansoEj;
                $ej['descansos']         = (object)$descMap;
                $ej['rir_desmarcado']    = $rirDesmarcado;
                $ej['series']            = $seriesList;
            }
            unset($ej);
        }
    }

    $atleta_id = $atleta_id ?? (isset($_GET['atleta_id']) ? (int)$_GET['atleta_id'] : (!empty($_GET['propia']) ? $miClienteIdEnt : null));
    $esRutinaPropiaEntrenador = (!empty($_GET['propia']) || ($atleta_id && (int)$atleta_id === (int)$miClienteIdEnt));
    if (!$esRutinaPropiaEntrenador) {
        // Cuando crea rutina para sus atletas, no mezclar el registro propio del entrenador en el selector
        $clientes = array_values(array_filter($clientes, static fn($c) => (int)($c['id'] ?? 0) !== (int)$miClienteIdEnt));
    }
    $atleta_nombre = null;
    if ($atleta_id) {
        foreach ($clientes as $c) {
            if ($c['id'] == $atleta_id) {
                $atleta_nombre = $c['nombre'];
                break;
            }
        }
    }
    $estadoDiasInicial  = $atleta_id ? obtenerEstadoDiasSemanaAtleta($db, (int)$atleta_id) : null;
    $diaPreseleccionado = isset($_GET['dia']) ? max(1, min(7, (int)$_GET['dia'])) : null;

    $pageTitle = $esRutinaPropiaEntrenador
        ? ($rutinaEditar ? 'Editar Mi Rutina' : 'Crear Mi Rutina')
        : ($rutinaEditar ? 'Editar Rutina' : ($atleta_nombre ? 'Asignar Rutina a ' . e($atleta_nombre) : 'Crear Rutina'));
    require BASE_DIR . '/views/entrenador/crear_rutina.php';
}

/*─────────────────────────────────────────────────────────────
  GUARDAR PLANTILLA DE RUTINA (nuevo Creador Pro)
  POST /entrenador/guardar-plantilla-rutina  — JSON body
─────────────────────────────────────────────────────────────*/
function entGuardarPlantillaRutina(): void {
    csrfCheck();                           // valida token CSRF
    header('Content-Type: application/json');

    $db    = getDB();
    $entId = (int)$_SESSION['user_id'];

    // Leer JSON body
    $raw   = file_get_contents('php://input');
    $data  = json_decode($raw, true);

    $titulo      = trim($data['titulo'] ?? '');
    if (!$titulo) {
        $titulo = 'Entrenamiento';
    }
    $clienteId      = (int)($data['cliente_id'] ?? 0);
    $rutinaEditarId = (int)($data['rutina_editar_id'] ?? 0);
    $ejercicios     = $data['ejercicios'] ?? [];
    $descripcion    = trim($data['descripcion'] ?? '');
    $dias           = $data['dias'] ?? [];
    $cardioActivo   = !empty($data['cardio_activo']) ? 1 : 0;
    $cardioTiempo   = (!empty($data['cardio_tiempo']) && is_numeric($data['cardio_tiempo'])) ? (int)$data['cardio_tiempo'] : null;
    $cardioIndicaciones = isset($data['cardio_indicaciones']) ? trim((string)$data['cardio_indicaciones']) : null;

    // Validaciones básicas
    if (!$clienteId || empty($ejercicios)) {
        echo json_encode(['ok'=>false,'msg'=>'Faltan datos obligatorios.']);
        return;
    }

    // Verificar que el cliente pertenece al entrenador
    $chk = $db->prepare("SELECT id, usuario_id FROM clientes WHERE id=? AND entrenador_id = ?");
    $chk->execute([$clienteId, $entId]);
    $cliOwnerRow = $chk->fetch(PDO::FETCH_ASSOC);
    if (!$cliOwnerRow) {
        echo json_encode(['ok'=>false,'msg'=>'Cliente no encontrado.']);
        return;
    }
    $esRutinaPropiaEnt = ((int)($cliOwnerRow['usuario_id'] ?? 0) === $entId);

    // Si estamos editando una rutina existente, verificar que pertenezca al cliente y entrenador
    if ($rutinaEditarId > 0) {
        $chkEdit = $db->prepare("SELECT id FROM rutinas WHERE id = ? AND cliente_id = ? LIMIT 1");
        $chkEdit->execute([$rutinaEditarId, $clienteId]);
        if (!$chkEdit->fetchColumn()) {
            $rutinaEditarId = 0;
        }
    }

    // Validar colisión de días con rutinas activas (Zero Multiple Routines per Day), incluyendo fallback a hoy si dias=[]
    $diasNums = array_values(array_unique(array_filter(array_map('intval', (array)$dias), static fn($d) => $d >= 1 && $d <= 7)));
    if (empty($diasNums)) {
        $diasNums = [(int)date('N')];
    }
    if (!empty($diasNums)) {
        $stCol = $db->prepare(
            "SELECT r.id, r.dias_semana, 
                    COALESCE(NULLIF(TRIM(r.titulo), ''), NULLIF(TRIM(r.zona_muscular), ''), 
                             NULLIF(LEFT(TRIM(r.descripcion), 60), ''), CONCAT('Rutina #', r.id)) AS nombre
             FROM rutinas r
             WHERE r.cliente_id = ?
               AND r.id != ?
               AND r.estado IN ('en_progreso', 'pendiente')
               AND (r.es_modificacion IS NULL OR r.es_modificacion = 0 OR r.estado_modificacion = 'aprobada')"
        );
        $stCol->execute([$clienteId, $rutinaEditarId]);
        $activas = $stCol->fetchAll(PDO::FETCH_ASSOC);

        $diasMetaNombres = [1=>'Lunes', 2=>'Martes', 3=>'Miércoles', 4=>'Jueves', 5=>'Viernes', 6=>'Sábado', 7=>'Domingo'];
        $colisiones = [];
        foreach ($activas as $act) {
            $actDias = array_filter(array_map('intval', explode(',', (string)$act['dias_semana'])));
            foreach ($diasNums as $dReq) {
                if (in_array($dReq, $actDias, true)) {
                    $colisiones[] = ($diasMetaNombres[$dReq] ?? "Día $dReq") . " (ocupado por \"{$act['nombre']}\")";
                }
            }
        }
        if (!empty($colisiones)) {
            echo json_encode([
                'ok'  => false,
                'msg' => 'Conflicto de días: El atleta ya tiene rutina asignada para ' . implode(', ', array_unique($colisiones)) . '. No se permite asignar más de una rutina por día.'
            ]);
            return;
        }
    }

    // Validar límites estrictos de rutina solicitados
    foreach ($ejercicios as $ex) {
        $nomEx = trim($ex['nombre'] ?? 'Ejercicio');
        $sList = $ex['series'] ?? [];
        if (count($sList) > 12) {
            echo json_encode(['ok' => false, 'msg' => "El ejercicio '{$nomEx}' supera el límite máximo de 12 series."]);
            return;
        }
        if (isset($ex['descanso_segundos']) && is_numeric($ex['descanso_segundos']) && (int)$ex['descanso_segundos'] > 3600) {
            echo json_encode(['ok' => false, 'msg' => "El tiempo de descanso en '{$nomEx}' supera el límite de 60 minutos (3600 seg)."]);
            return;
        }
        if (isset($ex['descansos']) && is_array($ex['descansos'])) {
            foreach ($ex['descansos'] as $dItem) {
                $dSec = is_array($dItem) ? (int)($dItem['segundos'] ?? 0) : (int)$dItem;
                if ($dSec > 3600) {
                    echo json_encode(['ok' => false, 'msg' => "El tiempo de descanso en '{$nomEx}' supera el límite de 60 minutos (60:00)."]);
                    return;
                }
            }
        }
        $imp = $ex['tipo_implemento'] ?? 'barra';
        $uni = $ex['unidad_carga'] ?? 'kg';
        foreach ($sList as $si => $sRow) {
            $sNum = $si + 1;
            if (isset($sRow['reps_objetivo']) && is_numeric($sRow['reps_objetivo']) && (int)$sRow['reps_objetivo'] > 100) {
                echo json_encode(['ok' => false, 'msg' => "Las repeticiones de '{$nomEx}' (serie {$sNum}) no pueden superar 100 reps."]);
                return;
            }
            if (isset($sRow['rir']) && is_numeric($sRow['rir']) && (int)$sRow['rir'] > 5) {
                echo json_encode(['ok' => false, 'msg' => "El RIR de '{$nomEx}' (serie {$sNum}) no puede superar 5."]);
                return;
            }
            if (isset($sRow['kg_objetivo']) && is_numeric($sRow['kg_objetivo'])) {
                $pesoKg = (float)$sRow['kg_objetivo'];
                $maxBarra = ($uni === 'lbs') ? 1100 : 500;
                $maxManc  = ($uni === 'lbs') ? 450 : 200;
                if ($imp === 'barra' && $pesoKg > $maxBarra) {
                    echo json_encode(['ok' => false, 'msg' => "El peso en barra de '{$nomEx}' (serie {$sNum}) no puede superar {$maxBarra} {$uni}."]);
                    return;
                }
                if ($imp === 'mancuerna' && $pesoKg > $maxManc) {
                    echo json_encode(['ok' => false, 'msg' => "El peso en mancuernas de '{$nomEx}' (serie {$sNum}) no puede superar {$maxManc} {$uni} por lado."]);
                    return;
                }
                if ($imp === 'polea_maquina' && $uni === 'placas' && $pesoKg > 40) {
                    echo json_encode(['ok' => false, 'msg' => "Las placas en polea de '{$nomEx}' (serie {$sNum}) no pueden superar 40 placas."]);
                    return;
                }
                if ($pesoKg > 1100) {
                    echo json_encode(['ok' => false, 'msg' => "El peso de '{$nomEx}' (serie {$sNum}) supera el límite máximo permitido."]);
                    return;
                }
            }
        }
    }

    ensureRoutineRestAndRirSchema($db);
    try {
        $db->beginTransaction();

        // 1. Crear plantilla
        $stPl = $db->prepare(
            "INSERT INTO plantillas_rutinas (entrenador_id, titulo, cardio_activo, cardio_tiempo, cardio_indicaciones) VALUES (?,?,?,?,?)"
        );
        $stPl->execute([$entId, $titulo, $cardioActivo, $cardioTiempo, $cardioIndicaciones]);
        $plantillaId = (int)$db->lastInsertId();

        // 2. Insertar ejercicios y sus series
        $stEx = $db->prepare(
            "INSERT INTO plantilla_ejercicios (plantilla_id, nombre_override, orden, descanso_segundos, tipo_implemento, unidad_carga)
             VALUES (?,?,?,?,?,?)"
        );
        $stSerie = $db->prepare(
            "INSERT INTO plantilla_series (plantilla_ej_id, numero_serie, tipo_serie, kg_objetivo, reps_objetivo, rir, descanso_segundos)
             VALUES (?,?,?,?,?,?,?)"
        );

        foreach ($ejercicios as $ex) {
            $nombre   = trim($ex['nombre'] ?? '');
            if (!$nombre) continue;
            $seriesListEx = is_array($ex['series'] ?? null) ? $ex['series'] : [];
            $numSeriesEx  = max(1, count($seriesListEx));
            $descLegacy   = isset($ex['descanso_segundos']) && is_numeric($ex['descanso_segundos'])
                            ? min(3600, max(0, (int)$ex['descanso_segundos'])) : null;
            $descMapEx    = xpNormalizarDescansosMap($ex['descansos'] ?? null, $descLegacy, $numSeriesEx);
            $descanso     = !empty($descMapEx) ? (int)reset($descMapEx) : ($descLegacy ?: null);
            $rirOff       = !empty($ex['rir_desmarcado']);

            $tipoImplemento = in_array($ex['tipo_implemento'] ?? '', ['mancuerna', 'barra', 'polea_maquina', 'sin_peso'], true)
                        ? $ex['tipo_implemento'] : 'barra';
            $unidadCarga    = in_array($ex['unidad_carga'] ?? '', ['kg', 'lbs', 'placas', 'ninguna'], true)
                        ? $ex['unidad_carga'] : 'kg';

            // Auto-detección: si el entrenador deja el peso en 0, vacío o marca 'Sin peso', guardarlo como sin_peso
            $tieneCargaExterna = false;
            foreach ($seriesListEx as $s) {
                if (is_numeric($s['kg_objetivo'] ?? null) && (float)$s['kg_objetivo'] > 0) {
                    $tieneCargaExterna = true;
                    break;
                }
            }
            if ($tipoImplemento === 'sin_peso' || (!$tieneCargaExterna && empty($seriesListEx[0]['kg_objetivo']) && $tipoImplemento !== 'mancuerna' && $tipoImplemento !== 'polea_maquina')) {
                if ($tipoImplemento === 'sin_peso') {
                    $unidadCarga = 'ninguna';
                }
            }

            $stEx->execute([$plantillaId, $nombre, (int)($ex['orden'] ?? 1), $descanso, $tipoImplemento, $unidadCarga]);
            $ejId = (int)$db->lastInsertId();

            foreach ($seriesListEx as $sIdx => $s) {
                $sNum  = (int)($s['numero_serie'] ?? ($sIdx + 1));
                $tipo  = in_array($s['tipo_serie'] ?? '', ['normal','calentamiento','fallo','drop'])
                       ? $s['tipo_serie'] : 'normal';
                $kg    = ($tipoImplemento !== 'sin_peso' && is_numeric($s['kg_objetivo'] ?? null) && (float)$s['kg_objetivo'] > 0)
                       ? (float)$s['kg_objetivo'] : null;
                $reps  = is_numeric($s['reps_objetivo'] ?? null) ? (int)$s['reps_objetivo']    : null;
                $rir   = (!$rirOff && isset($s['rir']) && is_numeric($s['rir'])) ? max(0, min(5, (int)$s['rir'])) : null;
                $sDesc = isset($descMapEx[$sNum]) ? (int)$descMapEx[$sNum] : null;
                $stSerie->execute([$ejId, $sNum, $tipo, $kg, $reps, $rir, $sDesc]);
            }
        }

        // 3. Crear o actualizar rutina asignada al cliente desde esta plantilla
        $diasStr = implode(',', $diasNums);

        if ($rutinaEditarId > 0) {
            $db->prepare(
                "UPDATE rutinas
                 SET titulo = ?, descripcion = ?, plantilla_id = ?, dias_semana = ?,
                     cardio_activo = ?, cardio_tiempo = ?, cardio_indicaciones = ?
                 WHERE id = ? AND cliente_id = ?"
            )->execute([$titulo, $descripcion, $plantillaId, $diasStr, $cardioActivo, $cardioTiempo, $cardioIndicaciones, $rutinaEditarId, $clienteId]);
            $rutinaAsignadaId = $rutinaEditarId;
            $db->prepare("DELETE FROM ejercicios WHERE rutina_id = ?")->execute([$rutinaAsignadaId]);
            $db->prepare("DELETE FROM rutina_dias WHERE rutina_id = ?")->execute([$rutinaAsignadaId]);
        } else {
            $stRut = $db->prepare(
                "INSERT INTO rutinas (cliente_id, entrenador_id, titulo, descripcion, plantilla_id, dias_semana, estado, cardio_activo, cardio_tiempo, cardio_indicaciones)
                 VALUES (?, ?, ?, ?, ?, ?, 'en_progreso', ?, ?, ?)"
            );
            $stRut->execute([$clienteId, $entId, $titulo, $descripcion, $plantillaId, $diasStr, $cardioActivo, $cardioTiempo, $cardioIndicaciones]);
            $rutinaAsignadaId = (int)$db->lastInsertId();
        }

        // 3.1 Insertar ejercicios en tabla ejercicios para que el cliente los visualice y registre
        $stInsCliEj = $db->prepare(
            "INSERT INTO ejercicios (rutina_id, nombre, series, repeticiones, orden, rir, descansos_json, tipo_implemento, unidad_carga, grupo_muscular)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($ejercicios as $ex) {
            $nombre = trim($ex['nombre'] ?? '');
            if (!$nombre) continue;
            $numSeries = count($ex['series'] ?? []);
            if ($numSeries === 0) $numSeries = 3;
            $primerReps = 10;
            if (!empty($ex['series'][0]['reps_objetivo'])) {
                $primerReps = (int)$ex['series'][0]['reps_objetivo'];
            }
            $primerRir = !empty($ex['rir_desmarcado']) ? null : 2;
            if ($primerRir !== null) {
                foreach (($ex['series'] ?? []) as $sRow) {
                    if (isset($sRow['rir']) && is_numeric($sRow['rir']) && $sRow['rir'] !== '') {
                        $primerRir = max(0, min(5, (int)$sRow['rir']));
                        break;
                    }
                }
            }
            $descLegacyEx = isset($ex['descanso_segundos']) && is_numeric($ex['descanso_segundos'])
                ? min(3600, max(0, (int)$ex['descanso_segundos'])) : null;
            $descJsonEx = xpSerializarDescansosJson(xpNormalizarDescansosMap($ex['descansos'] ?? null, $descLegacyEx, $numSeries));

            $tipoImplemento = in_array($ex['tipo_implemento'] ?? '', ['mancuerna', 'barra', 'polea_maquina', 'sin_peso'], true)
                        ? $ex['tipo_implemento'] : 'barra';
            $unidadCarga    = in_array($ex['unidad_carga'] ?? '', ['kg', 'lbs', 'placas', 'ninguna'], true)
                        ? $ex['unidad_carga'] : 'kg';
            if ($tipoImplemento === 'sin_peso') {
                $unidadCarga = 'ninguna';
            }

            $grupoMuscular = inferirGrupoMuscularProgreso($nombre);

            $stInsCliEj->execute([
                $rutinaAsignadaId,
                $nombre,
                $numSeries,
                (string)$primerReps,
                (int)($ex['orden'] ?? 1),
                $primerRir,
                $descJsonEx,
                $tipoImplemento,
                $unidadCarga,
                $grupoMuscular
            ]);
        }

        // 4. Asignar Días
        if (!empty($diasNums)) {
            $stDias = $db->prepare("INSERT INTO rutina_dias (rutina_id, dia_semana) VALUES (?,?)");
            foreach ($diasNums as $d) {
                if ($d >= 1 && $d <= 7) {
                    $stDias->execute([$rutinaAsignadaId, (int)$d]);
                }
            }
        }

        // Notificar en tiempo real al atleta sobre la nueva rutina (omitir si es rutina personal del propio entrenador)
        if (!empty($clienteId) && !$esRutinaPropiaEnt) {
            registrarNotificacionSistema([
                'remitente_id'     => $entId,
                'cliente_id'       => (int)$clienteId,
                'entrenador_id'    => $entId,
                'rol_destinatario' => 'cliente',
                'tipo_evento'      => 'rutina_asignada',
                'referencia_id'    => $rutinaAsignadaId,
                'mensaje'          => 'Tu entrenador te ha asignado una nueva rutina: ' . $titulo,
                'enlace'           => APP_URL . '/cliente/rutinas',
                'metadatos'        => ['rutina_id' => $rutinaAsignadaId, 'plantilla_id' => $plantillaId]
            ]);
        }

        $db->commit();
        echo json_encode(['ok'=>true,'msg'=>'Rutina guardada correctamente.','plantilla_id'=>$plantillaId]);

    } catch (\Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('[Xprod] entGuardarPlantillaRutina: ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
        echo json_encode(['ok'=>false,'msg'=>'Error interno al guardar la rutina.']);
    }
}

/*─────────────────────────────────────────────────────────────
  ESTADÍSTICAS DEL CLIENTE
─────────────────────────────────────────────────────────────*/
function entEstadisticasCliente(): void {
    $db        = getDB();
    $entId     = $_SESSION['user_id'];
    $clienteId = (int)($_GET['id'] ?? 0);

    $stmt = $db->prepare(
        "SELECT u.nombre, c.id AS cliente_id, c.peso_kg, c.altura_cm
         FROM clientes c JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.id = ? AND c.entrenador_id = ?"
    );
    $stmt->execute([$clienteId, $entId]);
    $cliente = $stmt->fetch();
    if (!$cliente) redirect('entrenador/clientes');

    // Historial de peso
    $stPeso = $db->prepare(
        "SELECT fecha, peso_kg FROM peso_historial WHERE cliente_id = ? ORDER BY fecha ASC"
    );
    $stPeso->execute([$clienteId]);
    $pesoHistorial = $stPeso->fetchAll();

    // Sesiones completadas por mes
    $stSes = $db->prepare(
        "SELECT DATE_FORMAT(fin_en,'%Y-%m') AS mes, COUNT(*) AS total
         FROM sesiones_asistencia
         WHERE cliente_id = ? AND estado = 'completada'
         GROUP BY mes ORDER BY mes DESC LIMIT 12"
    );
    $stSes->execute([$clienteId]);
    $sesiones = $stSes->fetchAll();

    $pageTitle = 'Estadísticas del Atleta';
    require BASE_DIR . '/views/entrenador/estadisticas_cliente.php';
}

/*─────────────────────────────────────────────────────────────
  ACTUALIZAR MEDIDAS (AJAX)
─────────────────────────────────────────────────────────────*/
function entActualizarMedidas(): void {
    csrfCheck();
    $db        = getDB();
    $entId     = $_SESSION['user_id'];
    $clienteId = (int)($_POST['cliente_id'] ?? 0);
    $peso      = (float)($_POST['peso']   ?? 0);
    $altura    = (float)($_POST['altura'] ?? 0);

    if (!$clienteId || $peso <= 0 || $peso > 500 || $altura < 0 || $altura > 300) {
        jsonOut(false, 'Datos de peso o altura fuera de rango válido.', [], 422);
    }

    // Verificar pertenencia
    $chk = $db->prepare("SELECT id FROM clientes WHERE id = ? AND entrenador_id = ?");
    $chk->execute([$clienteId, $entId]);
    if (!$chk->fetch()) jsonOut(false, 'No autorizado.', [], 403);

    try {
        $db->beginTransaction();
        $db->prepare("UPDATE clientes SET peso_kg = ?, altura_cm = ? WHERE id = ?")
           ->execute([$peso, $altura, $clienteId]);

        // Registrar en historial
        $db->prepare(
            "INSERT INTO peso_historial (cliente_id, peso_kg, fecha, tipo)
             VALUES (?, ?, CURDATE(), 'manual')
             ON DUPLICATE KEY UPDATE peso_kg = ?"
        )->execute([$clienteId, $peso, $peso]);
        $db->commit();
    } catch (\Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('[entActualizarMedidas] ' . $e->getMessage());
        jsonOut(false, 'Error interno al actualizar medidas.', [], 500);
    }

    registrarNotificacion($clienteId, $entId, 'El entrenador ha actualizado tus medidas.');
    jsonOut(true, 'Medidas actualizadas.');
}

/*─────────────────────────────────────────────────────────────
  TERMINAR SESIÓN ACTIVA (AJAX)
─────────────────────────────────────────────────────────────*/
function entTerminarSesion(): void {
    csrfCheck();
    $db    = getDB();
    $in    = array_merge($_POST, getJsonPayload());
    $sesId = (int)($in['sesion_id'] ?? 0);
    $notas = trim((string)($in['notas'] ?? ''));

    if (!$sesId) jsonOut(false, 'ID inválido.');

    $upd = $db->prepare(
        "UPDATE sesiones_asistencia sa
         JOIN clientes c ON sa.cliente_id = c.id
         SET sa.estado='completada', sa.verificada=1, sa.fin_en=NOW(), sa.notas=?
         WHERE sa.id = ? AND c.entrenador_id = ?"
    );
    $upd->execute([$notas, $sesId, $_SESSION['user_id']]);
    if ($upd->rowCount() === 0) {
        jsonOut(false, 'Sesión no encontrada o sin permisos.', [], 404);
    }

    // Marcar rutina en progreso → completada si fue registrada por el entrenador
    jsonOut(true, 'Sesión completada y registrada por el entrenador.', ['verificada' => 1]);
}

/*─────────────────────────────────────────────────────────────
  ASISTENCIAS
─────────────────────────────────────────────────────────────*/
function entAsistencias(): void {
    $db    = getDB();
    $entId = $_SESSION['user_id'];
    
    // Soporte para selector de fechas
    $fechaSeleccionada = $_GET['date'] ?? date('Y-m-d');
    
    // Validar formato de fecha simple
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaSeleccionada)) {
        $fechaSeleccionada = date('Y-m-d');
    }
    
    $timestamp = strtotime($fechaSeleccionada);
    $hoy = date('N', $timestamp); // 1=Lun ... 7=Dom

    // ── Panel 1: Completadas en la fecha seleccionada (incluye verificadas por entrenador y pendientes de verificar)
    $stVerificar = $db->prepare(
        "SELECT sa.id, sa.fin_en, sa.notas, COALESCE(sa.verificada, 0) AS verificada, sa.estado, u.nombre AS atleta_nombre, c.id AS cliente_id, r.descripcion AS rutina_desc
         FROM sesiones_asistencia sa
         JOIN clientes c ON sa.cliente_id = c.id
         JOIN usuarios u ON c.usuario_id = u.id
         JOIN rutinas r ON sa.rutina_id = r.id
         WHERE c.entrenador_id = ? AND c.usuario_id != ?
           AND (sa.estado = 'completada' OR sa.estado = 'incompleta')
           AND DATE(COALESCE(sa.fin_en, sa.inicio_en)) = ?
         ORDER BY COALESCE(sa.verificada, 0) ASC, COALESCE(sa.fin_en, sa.inicio_en) DESC"
    );
    $stVerificar->execute([$entId, $entId, $fechaSeleccionada]);
    $atletasVerificar = $stVerificar->fetchAll();

    // ── Panel 2: En Vivo / Sin Terminar (Asignadas para esa fecha, o iniciadas esa fecha)
    // Extraemos las que están en curso
    $stEnVivo = $db->prepare(
        "SELECT sa.id, sa.inicio_en, u.nombre AS atleta_nombre, c.id AS cliente_id, r.descripcion AS rutina_desc,
                (SELECT COUNT(*) FROM ejercicios e WHERE e.rutina_id = r.id) AS total_ej,
                'iniciada' as estado_sesion
         FROM sesiones_asistencia sa
         JOIN clientes c ON sa.cliente_id = c.id
         JOIN usuarios u ON c.usuario_id = u.id
         JOIN rutinas r ON sa.rutina_id = r.id
         WHERE c.entrenador_id = ? AND c.usuario_id != ? AND sa.estado = 'iniciada' AND DATE(sa.inicio_en) = ?
         ORDER BY sa.inicio_en DESC"
    );
    $stEnVivo->execute([$entId, $entId, $fechaSeleccionada]);
    $rutinasEnVivo = $stEnVivo->fetchAll();

    // Extraemos las asignadas no iniciadas para ese día (1:1 por atleta)
    $stSinTerminar = $db->prepare(
        "SELECT r.id, r.descripcion, r.estado, u.nombre AS atleta_nombre, c.id AS cliente_id, r.dias_semana,
                (SELECT COUNT(*) FROM ejercicios e WHERE e.rutina_id = r.id) AS total_ej,
                'pendiente' as estado_sesion
         FROM clientes c
         JOIN usuarios u ON c.usuario_id = u.id
         JOIN (
             SELECT cliente_id, MAX(id) AS max_id
             FROM rutinas r2
             WHERE r2.estado = 'en_progreso'
               AND (r2.es_modificacion IS NULL OR r2.es_modificacion = 0 OR r2.estado_modificacion = 'aprobada')
               AND (r2.dias_semana IS NULL OR r2.dias_semana = '' OR FIND_IN_SET(?, REPLACE(r2.dias_semana, ' ', '')))
             GROUP BY cliente_id
         ) r_lat ON r_lat.cliente_id = c.id
         JOIN rutinas r ON r.id = r_lat.max_id
         WHERE c.entrenador_id = ? AND c.usuario_id != ?
           AND NOT EXISTS (
               SELECT 1 FROM sesiones_asistencia sa 
               WHERE sa.cliente_id = c.id 
                 AND (DATE(sa.inicio_en) = ? OR DATE(sa.fin_en) = ?)
           )
         ORDER BY LOWER(TRIM(u.nombre)) ASC, u.id ASC"
    );
    $stSinTerminar->execute([$hoy, $entId, $entId, $fechaSeleccionada, $fechaSeleccionada]);
    $rutinasSinTerminar = $stSinTerminar->fetchAll();
    xpOrdenarPorNombreAlfabetico($rutinasSinTerminar, 'atleta');
    
    // Juntamos ambas en "En Progreso" / Pendientes
    $rutinasPendientes = array_merge($rutinasEnVivo, $rutinasSinTerminar);

    // ── Panel 3: Alertas (Sin Asignar + Modificar)
    // Modificaciones Pendientes (agrupadas: una tarjeta por atleta)
    $stMods = $db->prepare(
        "SELECT MAX(r.id) AS rutina_id, r.cliente_id,
                CASE WHEN COUNT(DISTINCT r.tipo_modificacion) > 1 THEN 'mixta' ELSE MAX(r.tipo_modificacion) END AS tipo_modificacion,
                COUNT(*) AS total_solicitudes, MAX(r.creado_en) AS creado_en,
                u.nombre AS atleta, u.id AS atleta_id
         FROM rutinas r
         JOIN clientes c ON r.cliente_id = c.id
         JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.entrenador_id = ? AND c.usuario_id != ? AND r.es_modificacion = 1 AND r.estado_modificacion = 'pendiente'
         GROUP BY r.cliente_id, u.id, u.nombre
         ORDER BY creado_en DESC"
    );
    $stMods->execute([$entId, $entId]);
    $modificacionesPendientes = $stMods->fetchAll();

    // Obtener todos los clientes activos para evaluar asignaciones y estado de semana
    $stTodosClientes = $db->prepare(
        "SELECT u.nombre AS atleta_nombre, c.id AS cliente_id, c.objetivo, c.dias_entrenamiento
         FROM clientes c
         JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.entrenador_id = ? AND c.usuario_id != ? AND u.rol = 'cliente' AND (u.activo = 1 OR u.activo IS NULL)
         ORDER BY LOWER(TRIM(u.nombre)) ASC, u.id ASC"
    );
    $stTodosClientes->execute([$entId, $entId]);
    $todosLosClientes = $stTodosClientes->fetchAll();
    xpOrdenarPorNombreAlfabetico($todosLosClientes, 'atleta_nombre');

    // ── Pre-calcular estado semanal de días (L M X J V S D) para todos los atletas (Zero N+1) ──
    $todosClienteIds = array_unique(array_filter(array_merge(
        array_column($rutinasEnVivo, 'cliente_id'),
        array_column($rutinasSinTerminar, 'cliente_id'),
        array_column($atletasVerificar, 'cliente_id'),
        array_column($todosLosClientes, 'cliente_id'),
        array_column($modificacionesPendientes, 'cliente_id')
    )));
    $mapaDiasAtletas = obtenerEstadoDiasSemanaAtletasBatch($db, $todosClienteIds);

    // ── Filtrar Atletas Sin Asignar / Con Días Faltantes (Lunes a Viernes, excluyendo Sáb y Dom) ──
    $atletasSinAsignar = [];
    foreach ($todosLosClientes as $cli) {
        $cid = (int)$cli['cliente_id'];
        $semana = $mapaDiasAtletas[$cid] ?? [];

        $diasFaltantes = [];
        $diasAsignados = 0;

        // Días 1 a 5 (L a V): si el estado es 'falta', falta rutina en ese día de la semana
        for ($d = 1; $d <= 5; $d++) {
            $estadoDia = $semana[$d]['estado'] ?? 'falta';
            if ($estadoDia === 'falta') {
                $diasFaltantes[] = $semana[$d]['letra'] ?? '';
            } elseif ($estadoDia === 'asignada') {
                $diasAsignados++;
            }
        }

        // Si le falta al menos un día entre lunes y viernes
        if (!empty($diasFaltantes)) {
            $cli['dias_faltantes'] = $diasFaltantes;
            $cli['subtitulo_alerta'] = ($diasAsignados === 0)
                ? 'Sin rutina asignada'
                : 'Falta asignar: ' . implode(', ', $diasFaltantes);
            $atletasSinAsignar[] = $cli;
        }
    }

    $pageTitle = 'Asistencias';
    require BASE_DIR . '/views/entrenador/asistencias.php';
}

/*─────────────────────────────────────────────────────────────
  ENDPOINTS AJAX PARA ASISTENCIAS
─────────────────────────────────────────────────────────────*/
function entAsistenciasFiltro(): void {
    $db = getDB();
    $entId = $_SESSION['user_id'];
    $hoy = date('N');
    $grupo = $_GET['grupo'] ?? 'Todos';

    $sql = "SELECT r.id, r.descripcion, r.estado, u.nombre AS atleta_nombre, c.id AS cliente_id, r.dias_semana,
                (SELECT COUNT(*) FROM ejercicios e WHERE e.rutina_id = r.id) AS total_ej
            FROM clientes c
            JOIN usuarios u ON c.usuario_id = u.id
            JOIN (
                SELECT cliente_id, MAX(id) AS max_id
                FROM rutinas r2
                WHERE r2.estado = 'en_progreso'
                  AND (r2.es_modificacion IS NULL OR r2.es_modificacion = 0 OR r2.estado_modificacion = 'aprobada')
                  AND (r2.dias_semana IS NULL OR r2.dias_semana = '' OR FIND_IN_SET(?, REPLACE(r2.dias_semana, ' ', '')))
                GROUP BY cliente_id
            ) r_lat ON r_lat.cliente_id = c.id
            JOIN rutinas r ON r.id = r_lat.max_id
            WHERE c.entrenador_id = ? AND c.usuario_id != ?
              AND NOT EXISTS (
                  SELECT 1 FROM sesiones_asistencia sa 
                  WHERE sa.cliente_id = c.id 
                    AND (DATE(sa.inicio_en) = CURDATE() OR DATE(sa.fin_en) = CURDATE())
              )";
              
    $params = [$hoy, $entId, $entId];

    if ($grupo !== 'Todos') {
        $sql .= " AND EXISTS (SELECT 1 FROM ejercicios ej WHERE ej.rutina_id = r.id AND ej.grupo_muscular = ?)";
        $params[] = $grupo;
    }

    $sql .= " ORDER BY LOWER(TRIM(u.nombre)) ASC, r.id ASC";

    $st = $db->prepare($sql);
    $st->execute($params);
    $filtroRows = $st->fetchAll(PDO::FETCH_ASSOC);
    xpOrdenarPorNombreAlfabetico($filtroRows, 'atleta');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['data' => $filtroRows]);
    exit;
}

function entVerificarSesion(): void {
    requireRole('entrenador');
    csrfCheck();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonOut(false, 'Método no permitido.', [], 405);
    }

    $entId = (int)($_SESSION['user_id'] ?? 0);
    $data = getJsonPayload();
    $sesionId = (int)($data['sesion_id'] ?? $_POST['sesion_id'] ?? 0);

    if ($sesionId <= 0) {
        jsonOut(false, 'ID de sesión inválido.');
    }

    try {
        $db = getDB();
        $stOwn = $db->prepare(
            "SELECT sa.id FROM sesiones_asistencia sa
             JOIN clientes c ON sa.cliente_id = c.id
             WHERE sa.id = ? AND c.entrenador_id = ? LIMIT 1"
        );
        $stOwn->execute([$sesionId, $entId]);
        if (!$stOwn->fetchColumn()) {
            jsonOut(false, 'No tienes permiso para verificar esta sesión.');
        }

        $st = $db->prepare("UPDATE sesiones_asistencia SET verificada = 1 WHERE id = ?");
        $ok = $st->execute([$sesionId]);

        if ($ok) {
            jsonOut(true, "Sesión verificada correctamente.");
        } else {
            jsonOut(false, "No se pudo verificar la sesión en la base de datos.");
        }
    } catch (\Throwable $e) {
        error_log("Error en entVerificarSesion: " . $e->getMessage());
        jsonOut(false, "Error interno al verificar la sesión.");
    }
}

/*─────────────────────────────────────────────────────────────
  ENDPOINT AJAX: datos de asistencias por fecha (JSON)
─────────────────────────────────────────────────────────────*/
function entAsistenciasData(): void {
    $db    = getDB();
    $entId = $_SESSION['user_id'];

    $fechaSeleccionada = $_GET['date'] ?? date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaSeleccionada)) {
        $fechaSeleccionada = date('Y-m-d');
    }
    $hoy = date('N', strtotime($fechaSeleccionada));

    // ── Completadas (incluye registradas por entrenador con verificada=1 y por verificar con verificada=0) ──
    $stV = $db->prepare(
        "SELECT sa.id, sa.fin_en, sa.notas, COALESCE(sa.verificada, 0) AS verificada, sa.estado,
                u.nombre AS atleta_nombre, c.id AS cliente_id,
                r.descripcion AS rutina_desc
         FROM sesiones_asistencia sa
         JOIN clientes c ON sa.cliente_id = c.id
         JOIN usuarios u ON c.usuario_id = u.id
         JOIN rutinas r ON sa.rutina_id = r.id
         WHERE c.entrenador_id = ? AND c.usuario_id != ?
           AND (sa.estado = 'completada' OR sa.estado = 'incompleta')
           AND DATE(COALESCE(sa.fin_en, sa.inicio_en)) = ?
         ORDER BY COALESCE(sa.verificada, 0) ASC, COALESCE(sa.fin_en, sa.inicio_en) DESC"
    );
    $stV->execute([$entId, $entId, $fechaSeleccionada]);
    $verificar = $stV->fetchAll();

    // ── En vivo ──
    $stL = $db->prepare(
        "SELECT sa.id, sa.inicio_en, u.nombre AS atleta_nombre,
                c.id AS cliente_id, r.descripcion AS rutina_desc,
                (SELECT COUNT(*) FROM ejercicios e WHERE e.rutina_id = r.id) AS total_ej,
                'iniciada' AS estado_sesion
         FROM sesiones_asistencia sa
         JOIN clientes c ON sa.cliente_id = c.id
         JOIN usuarios u ON c.usuario_id = u.id
         JOIN rutinas r ON sa.rutina_id = r.id
         WHERE c.entrenador_id = ? AND c.usuario_id != ? AND sa.estado = 'iniciada'
           AND DATE(sa.inicio_en) = ?
         ORDER BY sa.inicio_en DESC"
    );
    $stL->execute([$entId, $entId, $fechaSeleccionada]);
    $enVivo = $stL->fetchAll();

    // ── Sin iniciar (1:1 por atleta) ──
    $stS = $db->prepare(
        "SELECT r.id, r.descripcion, r.estado,
                u.nombre AS atleta_nombre, c.id AS cliente_id, r.dias_semana,
                (SELECT COUNT(*) FROM ejercicios e WHERE e.rutina_id = r.id) AS total_ej,
                'pendiente' AS estado_sesion
         FROM clientes c
         JOIN usuarios u ON c.usuario_id = u.id
         JOIN (
             SELECT cliente_id, MAX(id) AS max_id
             FROM rutinas r2
             WHERE r2.estado = 'en_progreso'
               AND (r2.es_modificacion IS NULL OR r2.es_modificacion = 0 OR r2.estado_modificacion = 'aprobada')
               AND (r2.dias_semana IS NULL OR r2.dias_semana = '' OR FIND_IN_SET(?, REPLACE(r2.dias_semana, ' ', '')))
             GROUP BY cliente_id
         ) r_lat ON r_lat.cliente_id = c.id
         JOIN rutinas r ON r.id = r_lat.max_id
         WHERE c.entrenador_id = ? AND c.usuario_id != ?
           AND NOT EXISTS (
               SELECT 1 FROM sesiones_asistencia sa
               WHERE sa.cliente_id = c.id
                 AND (DATE(sa.inicio_en) = ? OR DATE(sa.fin_en) = ?)
           )
         ORDER BY LOWER(TRIM(u.nombre)) ASC, u.id ASC"
    );
    $stS->execute([$hoy, $entId, $entId, $fechaSeleccionada, $fechaSeleccionada]);
    $sinIniciar = $stS->fetchAll();
    xpOrdenarPorNombreAlfabetico($sinIniciar, 'atleta');

    // ── Modificaciones (agrupadas: una tarjeta por atleta) ──
    $stM = $db->prepare(
        "SELECT MAX(r.id) AS rutina_id, r.cliente_id,
                CASE WHEN COUNT(DISTINCT r.tipo_modificacion) > 1 THEN 'mixta' ELSE MAX(r.tipo_modificacion) END AS tipo_modificacion,
                COUNT(*) AS total_solicitudes, MAX(r.creado_en) AS creado_en,
                u.nombre AS atleta
         FROM rutinas r
         JOIN clientes c ON r.cliente_id = c.id
         JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.entrenador_id = ? AND c.usuario_id != ? AND r.es_modificacion = 1
           AND r.estado_modificacion = 'pendiente'
         GROUP BY r.cliente_id, u.id, u.nombre
         ORDER BY creado_en DESC"
    );
    $stM->execute([$entId, $entId]);
    $modificaciones = $stM->fetchAll();

    // Obtener todos los clientes activos para evaluar asignaciones y estado de semana
    $stTodosClientes = $db->prepare(
        "SELECT u.nombre AS atleta_nombre, c.id AS cliente_id,
                c.objetivo, c.dias_entrenamiento
         FROM clientes c
         JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.entrenador_id = ? AND c.usuario_id != ? AND u.rol != 'admin' AND (u.activo = 1 OR u.activo IS NULL)
         ORDER BY LOWER(TRIM(u.nombre)) ASC, u.id ASC"
    );
    $stTodosClientes->execute([$entId, $entId]);
    $todosLosClientes = $stTodosClientes->fetchAll();
    xpOrdenarPorNombreAlfabetico($todosLosClientes, 'atleta_nombre');

    // Inyectar estado de días en cada lista para renderizado dinámico (Zero N+1)
    $todosClienteIds = array_unique(array_filter(array_merge(
        array_column($verificar, 'cliente_id'),
        array_column($enVivo, 'cliente_id'),
        array_column($sinIniciar, 'cliente_id'),
        array_column($todosLosClientes, 'cliente_id'),
        array_column($modificaciones, 'cliente_id')
    )));
    $mapaDias = obtenerEstadoDiasSemanaAtletasBatch($db, $todosClienteIds);

    // ── Filtrar Atletas Sin Asignar / Con Días Faltantes (Lunes a Viernes, excluyendo Sáb y Dom) ──
    $sinAsignar = [];
    foreach ($todosLosClientes as $cli) {
        $cid = (int)$cli['cliente_id'];
        $semana = $mapaDias[$cid] ?? [];

        $diasFaltantes = [];
        $diasAsignados = 0;

        for ($d = 1; $d <= 5; $d++) {
            $estadoDia = $semana[$d]['estado'] ?? 'falta';
            if ($estadoDia === 'falta') {
                $diasFaltantes[] = $semana[$d]['letra'] ?? '';
            } elseif ($estadoDia === 'asignada') {
                $diasAsignados++;
            }
        }

        if (!empty($diasFaltantes)) {
            $cli['dias_faltantes'] = $diasFaltantes;
            $cli['subtitulo_alerta'] = ($diasAsignados === 0)
                ? 'Sin rutina asignada'
                : 'Falta asignar: ' . implode(', ', $diasFaltantes);
            $cli['dias_semana_estado'] = array_values($semana);
            $sinAsignar[] = $cli;
        }
    }

    foreach ($verificar as &$v) {
        $cid = (int)$v['cliente_id'];
        $v['dias_semana_estado'] = array_values($mapaDias[$cid] ?? []);
    }
    unset($v);
    foreach ($enVivo as &$l) {
        $cid = (int)$l['cliente_id'];
        $l['dias_semana_estado'] = array_values($mapaDias[$cid] ?? []);
    }
    unset($l);
    foreach ($sinIniciar as &$s) {
        $cid = (int)$s['cliente_id'];
        $s['dias_semana_estado'] = array_values($mapaDias[$cid] ?? []);
    }
    unset($s);
    foreach ($modificaciones as &$m) {
        $cid = (int)$m['cliente_id'];
        $m['dias_semana_estado'] = array_values($mapaDias[$cid] ?? []);
    }
    unset($m);

    header('Content-Type: application/json');
    echo json_encode([
        'success'        => true,
        'fecha'          => $fechaSeleccionada,
        'verificar'      => array_values($verificar),
        'pendientes'     => array_values(array_merge($enVivo, $sinIniciar)),
        'sinAsignar'     => array_values($sinAsignar),
        'modificaciones' => array_values($modificaciones),
    ]);
    exit;
}

/*─────────────────────────────────────────────────────────────
  ENDPOINT AJAX: días de entrenamiento y rutinas del atleta
  GET /entrenador/api-dias-atleta?id=X
─────────────────────────────────────────────────────────────*/
function entApiDiasAtleta(): void {
    $db = getDB();
    $clienteId = (int)($_GET['id'] ?? $_GET['cliente_id'] ?? 0);
    if (!$clienteId) {
        jsonOut(false, 'Cliente no especificado.');
    }
    assertClienteBelongsToEntrenador($clienteId);
    $dias = obtenerEstadoDiasSemanaAtleta($db, $clienteId);
    jsonOut(true, 'OK', ['dias' => $dias]);
}

/*─────────────────────────────────────────────────────────────
  PAGOS RECIBIDOS
─────────────────────────────────────────────────────────────*/
function entPagosRecibidos(): void {
    $db    = getDB();
    $entId = $_SESSION['user_id'];

    $stmt = $db->prepare(
        "SELECT p.id, p.concepto, p.monto, p.fecha_emision, p.fecha_vence,
                p.estado, p.comprobante_img, p.referencia, p.notas_cliente,
                u.nombre AS cliente_nombre
         FROM pagos p
         JOIN clientes c ON p.cliente_id = c.id
         JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.entrenador_id = ? AND p.estado != 'pagado'
         ORDER BY p.fecha_emision DESC"
    );
    $stmt->execute([$entId]);
    $pagos = $stmt->fetchAll();

    $stRev = $db->prepare(
        "SELECT COUNT(*) FROM pagos p
         JOIN clientes c ON p.cliente_id = c.id
         WHERE c.entrenador_id = ? AND p.estado = 'pagado'"
    );
    $stRev->execute([$entId]);
    $cntRevisadosDb = (int)$stRev->fetchColumn();

    $pageTitle = 'Pagos Recibidos';
    require BASE_DIR . '/views/entrenador/pagos_recibidos.php';
}

/*─────────────────────────────────────────────────────────────
  MÉTODOS DE PAGO
─────────────────────────────────────────────────────────────*/
function entMetodosPago(): void {
    $db    = getDB();
    $entId = $_SESSION['user_id'];

    $stmt = $db->prepare("SELECT id, entrenador_id, tipo, banco, titular, numero_cuenta, cedula, telefono, activo, instrucciones, monto_dolares, monto_bs, correo_binance FROM metodos_pago WHERE entrenador_id = ? ORDER BY id");
    $stmt->execute([$entId]);
    $metodos = $stmt->fetchAll();


    $pageTitle = 'Métodos de Pago';
    require BASE_DIR . '/views/entrenador/metodos_pago.php';
}

function entGuardarMetodo(): void {
    csrfCheck();
    $db    = getDB();
    $entId = $_SESSION['user_id'];

    $metodoId     = (int)($_POST['id'] ?? 0);
    $tipo         = trim($_POST['tipo'] ?? '');
    $monto        = (float)($_POST['monto_dolares'] ?? 0);
    $instrucciones= trim($_POST['instrucciones'] ?? '');
    
    // Vars
    $banco = ''; $titular = ''; $cedula = ''; $telefono = ''; $cuenta = ''; $monto_bs = null; $correo_binance = '';

    if (!$tipo) jsonOut(false, 'El tipo de método de pago es requerido.');
    if ($monto < 0 || $monto > 999999) jsonOut(false, 'El monto en dólares es inválido.');

    $bancosVenezuelaValidos = [
        '0102 - Banco de Venezuela',
        '0104 - Banco Venezolano de Crédito',
        '0105 - Banco Mercantil',
        '0108 - Banco Provincial',
        '0114 - Bancaribe',
        '0115 - Banco Exterior',
        '0128 - Banco Caroní',
        '0134 - Banesco',
        '0137 - Banco Sofitasa',
        '0138 - Banco Plaza',
        '0146 - Bangente',
        '0151 - BFC Banco Fondo Común',
        '0156 - 100% Banco',
        '0157 - DelSur Banco Universal',
        '0163 - Banco del Tesoro',
        '0166 - Banco Agrícola de Venezuela',
        '0168 - Bancrecer',
        '0169 - R4 Banco Microfinanciero',
        '0171 - Banco Activo',
        '0172 - Bancamiga',
        '0173 - Banco Internacional de Desarrollo',
        '0174 - Banplus',
        '0175 - Banco Digital de los Trabajadores (Bicentenario)',
        '0177 - Banfanb',
        '0178 - N58 Banco Digital',
        '0191 - Banco Nacional de Crédito (BNC)',
    ];

    // Limpieza y validación estricta de campos según tipo
    if ($tipo === 'Binance') {
        $cuenta = trim($_POST['numero_cuenta'] ?? ''); // ID Binance se guarda en numero_cuenta
        $correo_binance = trim($_POST['correo_binance'] ?? '');
        if (!$cuenta || !$correo_binance) jsonOut(false, 'El ID Binance y el Correo son requeridos.');
        if (!filter_var($correo_binance, FILTER_VALIDATE_EMAIL)) {
            jsonOut(false, 'Ingresa un correo electrónico válido para Binance.');
        }
    } elseif ($tipo === 'Transferencia Bancaria') {
        $banco = trim($_POST['banco'] ?? '');
        $cuenta = preg_replace('/\D+/', '', trim((string)($_POST['numero_cuenta'] ?? '')));
        $telefono = preg_replace('/\D+/', '', trim((string)($_POST['telefono'] ?? '')));
        if (!$banco || !$cuenta || !$telefono) jsonOut(false, 'Banco, Cuenta y Teléfono son requeridos.');
        if (!in_array($banco, $bancosVenezuelaValidos, true)) {
            jsonOut(false, 'Selecciona un banco válido de Venezuela.');
        }
        if (!preg_match('/^\d{7,15}$/', $telefono)) {
            jsonOut(false, 'El número de teléfono solo debe contener números.');
        }
        if (!preg_match('/^\d{10,20}$/', $cuenta)) {
            jsonOut(false, 'El número de cuenta solo debe contener números.');
        }
    } elseif ($tipo === 'Pago Móvil') {
        $banco = trim($_POST['banco'] ?? '');
        $telefono = preg_replace('/[\s\-]+/', '', trim((string)($_POST['telefono'] ?? '')));
        $cedula = preg_replace('/[\s\.\-]+/', '', trim((string)($_POST['cedula'] ?? '')));
        if (!$banco || !$telefono || !$cedula) jsonOut(false, 'Banco, Teléfono y Cédula son requeridos.');
        if (!in_array($banco, $bancosVenezuelaValidos, true)) {
            jsonOut(false, 'Selecciona un banco válido de Venezuela.');
        }
        if (!preg_match('/^\d{7,15}$/', $telefono)) {
            jsonOut(false, 'El número de teléfono solo debe contener números.');
        }
        if (!preg_match('/^\d{7,8}$/', $cedula)) {
            jsonOut(false, 'La cédula solo debe contener números (mínimo 7 y máximo 8 dígitos).');
        }
    } elseif ($tipo === 'Efectivo') {
        $monto_bs = trim((string)($_POST['monto_bs'] ?? '')); // Opcional, pero se acepta
    } else {
        jsonOut(false, 'Tipo de pago no soportado.');
    }

    require_once BASE_DIR . '/models/MetodoPagoModel.php';
    $model = new MetodoPagoModel();
    $data = [
        'entrenador_id'  => $entId,
        'tipo'           => $tipo,
        'monto_dolares'  => $monto,
        'banco'          => $banco,
        'titular'        => $titular,
        'cedula'         => $cedula,
        'telefono'       => $telefono,
        'numero_cuenta'  => $cuenta,
        'instrucciones'  => $instrucciones,
        'monto_bs'       => ($monto_bs !== null && $monto_bs !== '' && is_numeric($monto_bs)) ? max(0.0, (float)$monto_bs) : null,
        'correo_binance' => $correo_binance
    ];

    if ($metodoId > 0) {
        $model->update($metodoId, $entId, $data);
        jsonOut(true, 'Método de pago actualizado.');
    } else {
        $model->save($data);
        jsonOut(true, 'Método de pago agregado.');
    }
}

function entEliminarMetodo(): void {
    csrfCheck();
    $entId = $_SESSION['user_id'];
    $metodoId = (int)($_POST['id'] ?? 0);
    if (!$metodoId) jsonOut(false, 'ID inválido.');
    
    require_once BASE_DIR . '/models/MetodoPagoModel.php';
    $model = new MetodoPagoModel();
    $model->delete($metodoId, $entId);
    jsonOut(true, 'Método de pago eliminado.');
}

function entAprobarPago(): void {
    csrfCheck();
    $db = getDB();
    $entId = $_SESSION['user_id'];
    $pagoId = (int)($_POST['pago_id'] ?? 0);

    // Verify it belongs to one of his clients
    $check = $db->prepare(
        "SELECT p.id, p.cliente_id, p.concepto, c.usuario_id
         FROM pagos p
         JOIN clientes c ON p.cliente_id = c.id
         WHERE p.id = ? AND c.entrenador_id = ?"
    );
    $check->execute([$pagoId, $entId]);
    $pagoRow = $check->fetch(PDO::FETCH_ASSOC);
    if (!$pagoRow) jsonOut(false, 'Pago no encontrado o sin permisos.');

    $db->prepare("UPDATE pagos SET estado = 'pagado' WHERE id = ?")->execute([$pagoId]);

    try {
        if (!empty($pagoRow['usuario_id']) && function_exists('registrarNotificacionSistema')) {
            $conceptoTxt = trim((string)($pagoRow['concepto'] ?? 'Mensualidad'));
            registrarNotificacionSistema([
                'remitente_id'     => (int)$entId,
                'destinatario_id'  => (int)$pagoRow['usuario_id'],
                'rol_destinatario' => 'cliente',
                'tipo_evento'      => 'pago_aprobado',
                'referencia_id'    => $pagoId,
                'entrenador_id'    => (int)$entId,
                'mensaje'          => 'Tu pago ("' . $conceptoTxt . '") fue verificado y aprobado por tu entrenador.',
                'enlace'           => APP_URL . '/cliente/pago',
            ]);
        }
    } catch (\Throwable $eNotif) {
        error_log('[entAprobarPago] Notif atleta: ' . $eNotif->getMessage());
    }

    jsonOut(true, 'Comprobante revisado y pago aprobado.');
}

/*─────────────────────────────────────────────────────────────
  PAGOS DEL ATLETA (JSON · Fetch) — mensualidad + historial
─────────────────────────────────────────────────────────────*/

/** Salida JSON endurecida contra XSS (JSON_HEX_*) para datos que vienen del atleta. */
function entPagosJson(array $payload, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

/** Devuelve la URL pública del comprobante solo si está dentro de uploads/comprobantes/. */
function entComprobanteUrl(?string $path): ?string {
    $path = trim((string)$path);
    if ($path === '' || strpos($path, 'uploads/comprobantes/') !== 0 || strpos($path, '..') !== false) {
        return null;
    }
    return APP_URL . '/' . $path;
}

function entApiPagosCliente(): void {
    try {
        $db        = getDB();
        $entId     = $_SESSION['user_id'];
        $clienteId = (int)($_GET['id'] ?? $_GET['cliente_id'] ?? 0);
        if ($clienteId <= 0) entPagosJson(['ok' => false, 'msg' => 'Atleta inválido.'], 422);

        $stCli = $db->prepare("SELECT id, monto_mensualidad FROM clientes WHERE id = ? AND entrenador_id = ?");
        $stCli->execute([$clienteId, $entId]);
        $cli = $stCli->fetch();
        if (!$cli) entPagosJson(['ok' => false, 'msg' => 'Atleta no encontrado.'], 404);

        // Una sola consulta: historial completo ordenado (el scroll se encarga de mostrar 5)
        $stPag = $db->prepare(
            "SELECT id, concepto, monto, fecha_emision, fecha_vence, estado, referencia, comprobante_img
             FROM pagos WHERE cliente_id = ? ORDER BY fecha_emision DESC, id DESC"
        );
        $stPag->execute([$clienteId]);

        $pagos = [];
        foreach ($stPag->fetchAll() as $p) {
            $url = entComprobanteUrl($p['comprobante_img']);
            $pagos[] = [
                'id'              => (int)$p['id'],
                'concepto'        => (string)$p['concepto'],
                'monto'           => (float)$p['monto'],
                'fecha_emision'   => (string)$p['fecha_emision'],
                'fecha_vence'     => (string)$p['fecha_vence'],
                'estado'          => (string)$p['estado'],
                'referencia'      => $p['referencia'] !== null ? (string)$p['referencia'] : null,
                'comprobante_url' => $url,
                'es_pdf'          => $url !== null && strtolower(pathinfo($url, PATHINFO_EXTENSION)) === 'pdf',
            ];
        }

        entPagosJson([
            'ok'                => true,
            'monto_mensualidad' => $cli['monto_mensualidad'] !== null ? (float)$cli['monto_mensualidad'] : null,
            'pagos'             => $pagos,
        ]);
    } catch (\Throwable $e) {
        error_log('entApiPagosCliente: ' . $e->getMessage());
        entPagosJson(['ok' => false, 'msg' => 'No se pudieron cargar los pagos.'], 500);
    }
}

function entApiGuardarMensualidad(): void {
    try {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            entPagosJson(['ok' => false, 'msg' => 'Método no permitido.'], 405);
        }
        csrfCheck();

        $db        = getDB();
        $entId     = $_SESSION['user_id'];
        $clienteId = (int)($_POST['cliente_id'] ?? 0);
        $raw       = str_replace(',', '.', trim((string)($_POST['monto'] ?? '')));

        if ($clienteId <= 0) entPagosJson(['ok' => false, 'msg' => 'Atleta inválido.'], 422);
        if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $raw)) {
            entPagosJson(['ok' => false, 'msg' => 'Ingresa un monto válido (máx. 2 decimales).'], 422);
        }
        $monto = round((float)$raw, 2);
        if ($monto <= 0 || $monto > 999999.99) {
            entPagosJson(['ok' => false, 'msg' => 'El monto debe ser mayor a 0.'], 422);
        }

        $chk = $db->prepare("SELECT id FROM clientes WHERE id = ? AND entrenador_id = ?");
        $chk->execute([$clienteId, $entId]);
        if (!$chk->fetch()) entPagosJson(['ok' => false, 'msg' => 'Atleta no encontrado.'], 404);

        $db->prepare("UPDATE clientes SET monto_mensualidad = ? WHERE id = ?")->execute([$monto, $clienteId]);

        entPagosJson(['ok' => true, 'msg' => 'Mensualidad actualizada.', 'monto_mensualidad' => $monto]);
    } catch (\Throwable $e) {
        error_log('entApiGuardarMensualidad: ' . $e->getMessage());
        entPagosJson(['ok' => false, 'msg' => 'No se pudo guardar la mensualidad.'], 500);
    }
}

/*─────────────────────────────────────────────────────────────
  CONFIGURACIÓN
─────────────────────────────────────────────────────────────*/
function entConfiguracion(): void {
    $db   = getDB();
    $entId = $_SESSION['user_id'];

    $stmt = $db->prepare("SELECT id, nombre, email FROM usuarios WHERE id = ?");
    $stmt->execute([$entId]);
    $user = $stmt->fetch();

    // Lista de atletas para la gestion de usuarios (excluyendo el propio perfil del entrenador y superadmin)
    $stAtl = $db->prepare(
        "SELECT u.id AS usuario_id, u.nombre, u.email, u.activo, u.creado_en, u.estado_cuenta,
                c.id AS cliente_id, c.cedula, c.fecha_nac, c.peso_kg, c.altura_cm, c.objetivo
         FROM clientes c
         JOIN usuarios u ON c.usuario_id = u.id
         WHERE c.entrenador_id = ? AND c.usuario_id != ? AND u.rol != 'admin'
         ORDER BY LOWER(TRIM(u.nombre)) ASC, u.id ASC"
    );
    $stAtl->execute([$entId, $entId]);
    $atletasList = $stAtl->fetchAll();
    xpOrdenarPorNombreAlfabetico($atletasList, 'nombre');

    // Categorias de la BD para el catalogo
    $categorias = $db->query("SELECT id, grupo, nombre, icono FROM categorias_musculares ORDER BY orden, id")->fetchAll();

    // Catálogo de ejercicios visibles para este entrenador (globales + overrides/privados propios)
    $catalogoPorGrupo = CatalogoService::obtenerCatalogoAgrupado($db, (int)$entId);

    $ajustesGlobales = getAjustesGlobales();
    $membresiaEnt    = obtenerEstadoMembresiaEntrenador((int)$entId);

    // Estadísticas aisladas para Bento Card de Respaldo del Entrenador (solo sus atletas)
    try {
        $dbName = 'Mis Atletas';
        $totalTablas = count($atletasList);
        $stSerEnt = $db->prepare(
            "SELECT COUNT(*) FROM sesion_series ss
             JOIN clientes c ON c.id = ss.cliente_id
             WHERE c.entrenador_id = ?"
        );
        $stSerEnt->execute([$entId]);
        $totalSeries = (int)$stSerEnt->fetchColumn();
    } catch (\Throwable $e) {
        $dbName = 'Mis Atletas';
        $totalTablas = count($atletasList);
        $totalSeries = 0;
    }

    $pageTitle = 'Configuracion';
    require BASE_DIR . '/views/entrenador/configuracion.php';
}

function entGuardarConfig(): void {
    csrfCheck();
    $db       = getDB();
    $nombre   = trim($_POST['nombre']   ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($nombre) {
        $db->prepare("UPDATE usuarios SET nombre = ? WHERE id = ?")
           ->execute([$nombre, $_SESSION['user_id']]);
        $_SESSION['nombre'] = $nombre;
    }
    if ($password) {
        if (strlen($password) < 6) jsonOut(false, 'Mínimo 6 caracteres.');
        $db->prepare("UPDATE usuarios SET password_hash = ? WHERE id = ?")
           ->execute([password_hash($password, PASSWORD_BCRYPT), $_SESSION['user_id']]);
    }

    jsonOut(true, 'Configuracion guardada.');
}

/*─────────────────────────────────────────────────────────────
  CAMBIAR PASSWORD DE UN ATLETA (desde configuracion)
─────────────────────────────────────────────────────────────*/
function entCambiarPasswordAtleta(): void {
    csrfCheck();
    $db       = getDB();
    $entId    = $_SESSION['user_id'];
    $usuarioId = (int)($_POST['usuario_id'] ?? 0);
    $password  = trim($_POST['password'] ?? '');

    if (!$usuarioId) jsonOut(false, 'Usuario no especificado.');
    if (strlen($password) < 6) jsonOut(false, 'Minimo 6 caracteres.');

    // Verificar que el atleta pertenece a este entrenador
    $check = $db->prepare(
        "SELECT c.id FROM clientes c
         JOIN usuarios u ON c.usuario_id = u.id
         WHERE u.id = ? AND c.entrenador_id = ?"
    );
    $check->execute([$usuarioId, $entId]);
    if (!$check->fetch()) jsonOut(false, 'No tienes permiso para modificar este usuario.');

    $db->prepare("UPDATE usuarios SET password_hash = ? WHERE id = ?")
       ->execute([password_hash($password, PASSWORD_BCRYPT), $usuarioId]);

    jsonOut(true, 'Contrasena actualizada correctamente.');
}

/*─────────────────────────────────────────────────────────────
  CAMBIAR ROL DE UN ATLETA
─────────────────────────────────────────────────────────────*/
function entCambiarRolAtleta(): void {
    csrfCheck();
    // Zero-Trust: solo el Super Admin puede promover o cambiar cuentas a rol entrenador
    jsonOut(false, 'Solo el Super Admin puede asignar o modificar el rol de entrenador.', [], 403);
}

/*─────────────────────────────────────────────────────────────
  ELIMINAR ATLETA / USUARIO (desde configuración o perfil)
─────────────────────────────────────────────────────────────*/
function entEliminarAtleta(): void {
    csrfCheck();
    $db        = getDB();
    $entId     = $_SESSION['user_id'];
    $usuarioId = (int)($_POST['usuario_id'] ?? 0);

    if (!$usuarioId) {
        jsonOut(false, 'Usuario no especificado.');
    }

    // Seguridad: Un entrenador no puede eliminarse a sí mismo
    if ($usuarioId === (int)$entId) {
        jsonOut(false, 'No puedes eliminar tu propia cuenta de entrenador.');
    }

    // Verificar que el usuario exista y pertenezca como atleta/cliente
    $check = $db->prepare(
        "SELECT u.id, u.nombre, u.rol, c.id AS cliente_id, c.foto 
         FROM usuarios u
         LEFT JOIN clientes c ON c.usuario_id = u.id
         WHERE u.id = ? AND c.entrenador_id = ?"
    );
    $check->execute([$usuarioId, $entId]);
    $user = $check->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        jsonOut(false, 'El usuario no existe o no tienes permiso para eliminarlo.');
    }

    if (($user['rol'] ?? '') !== 'cliente') {
        jsonOut(false, 'Solo está permitido eliminar cuentas de atletas.');
    }

    try {
        $db->beginTransaction();

        // 1. Limpiar tokens CSRF del usuario si existieran
        $db->prepare("DELETE FROM csrf_tokens WHERE usuario_id = ?")->execute([$usuarioId]);

        // 2. Si tenía foto de perfil almacenada localmente, borrarla del filesystem
        if (!empty($user['foto'])) {
            $fotoPath = BASE_DIR . '/' . ltrim($user['foto'], '/');
            if (file_exists($fotoPath) && is_file($fotoPath)) {
                @unlink($fotoPath);
            }
        }

        // 3. Eliminar el usuario de la tabla usuarios.
        // Debido a ON DELETE CASCADE en las claves foráneas de MariaDB,
        // se eliminarán en cascada: clientes, cliente_objetivos, metas, rutinas,
        // sesiones, asistencias, pagos y notificaciones.
        $del = $db->prepare("DELETE FROM usuarios WHERE id = ?");
        $del->execute([$usuarioId]);

        $db->commit();
        jsonOut(true, "El atleta {$user['nombre']} ha sido eliminado correctamente del sistema.");
    } catch (\Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('[Xprod Fit] Error al eliminar atleta: ' . $e->getMessage());
        jsonOut(false, 'Ocurrió un error en el servidor al intentar eliminar el atleta.');
    }
}


/*─────────────────────────────────────────────────────────────
  REVISAR MODIFICACIÓN
─────────────────────────────────────────────────────────────*/
function entRevisarModificacion(): void {
    $db = getDB();
    $entId = $_SESSION['user_id'];
    $rutinaId = (int)($_GET['id'] ?? $_GET['rutina_id'] ?? 0);
    if ($rutinaId <= 0) redirect('entrenador/dashboard');

    try {
        // 1. Solicitud de referencia (define el atleta)
        $stRut = $db->prepare(
            "SELECT r.*, u.nombre AS atleta
             FROM rutinas r
             JOIN clientes c ON r.cliente_id = c.id
             JOIN usuarios u ON c.usuario_id = u.id
             WHERE r.id = ? AND r.es_modificacion = 1 AND c.entrenador_id = ?"
        );
        $stRut->execute([$rutinaId, $entId]);
        $rutina = $stRut->fetch();
        if (!$rutina) redirect('entrenador/dashboard');

        // 2. Todas las solicitudes pendientes del mismo atleta (una sola vista consolidada)
        $stSol = $db->prepare(
            "SELECT r.id, r.rutina_padre_id, r.dias_semana, r.descripcion, r.tipo_modificacion, r.creado_en, r.estado_modificacion
             FROM rutinas r
             WHERE r.cliente_id = ? AND r.es_modificacion = 1 AND r.estado_modificacion = 'pendiente'
             ORDER BY r.creado_en ASC, r.id ASC"
        );
        $stSol->execute([$rutina['cliente_id']]);
        $solicitudes = $stSol->fetchAll();

        // Si la solicitud abierta ya no está pendiente, se muestra sólo esa (modo lectura/histórico)
        if (empty($solicitudes)) {
            $solicitudes = [[
                'id' => $rutina['id'], 
                'rutina_padre_id' => $rutina['rutina_padre_id'],
                'dias_semana' => $rutina['dias_semana'], 
                'descripcion' => $rutina['descripcion'],
                'tipo_modificacion' => $rutina['tipo_modificacion'], 
                'creado_en' => $rutina['creado_en'] ?? null,
                'estado_modificacion' => $rutina['estado_modificacion'] ?? 'aprobada',
            ]];
        }

        // 3. Ejercicios de solicitudes y rutinas padre en UNA sola consulta (evita N+1)
        $ids = [];
        foreach ($solicitudes as $s) {
            $ids[] = (int)$s['id'];
            if (!empty($s['rutina_padre_id'])) $ids[] = (int)$s['rutina_padre_id'];
        }
        $ids = array_values(array_unique($ids));
        $ph  = implode(',', array_fill(0, count($ids), '?'));
        $stEj = $db->prepare("SELECT * FROM ejercicios WHERE rutina_id IN ($ph) ORDER BY rutina_id, orden");
        $stEj->execute($ids);
        $ejPorRutina = [];
        foreach ($stEj->fetchAll() as $ej) {
            $ejPorRutina[(int)$ej['rutina_id']][] = $ej;
        }

        // 4. Construir datos agrupados por solicitud y generar Diff detallado contra la rutina padre
        $diasMap = [1=>'Lunes', 2=>'Martes', 3=>'Miércoles', 4=>'Jueves', 5=>'Viernes', 6=>'Sábado', 7=>'Domingo'];
        $dias = [];
        $hayPendientes = false;

        foreach ($solicitudes as $s) {
            $esPendiente = ($s['estado_modificacion'] ?? '') === 'pendiente';
            if ($esPendiente) $hayPendientes = true;

            $ejercicios = $ejPorRutina[(int)$s['id']] ?? [];
            $ejPadres   = $ejPorRutina[(int)($s['rutina_padre_id'] ?? 0)] ?? [];

            $mapPadre = [];
            foreach ($ejPadres as $ep) {
                $mapPadre[(int)$ep['orden']] = $ep;
            }

            $mapNuevo = [];
            foreach ($ejercicios as $en) {
                $mapNuevo[(int)$en['orden']] = $en;
            }

            $maxOrden = max(
                !empty($mapPadre) ? max(array_keys($mapPadre)) : 0,
                !empty($mapNuevo) ? max(array_keys($mapNuevo)) : 0
            );

            $diferencias = [];
            $ordenesCambiados = [];

            for ($pos = 1; $pos <= $maxOrden; $pos++) {
                $tienePadre = isset($mapPadre[$pos]);
                $tieneNuevo = isset($mapNuevo[$pos]);

                if ($tienePadre && $tieneNuevo) {
                    $p = $mapPadre[$pos];
                    $n = $mapNuevo[$pos];

                    if (strcasecmp(trim((string)$p['nombre']), trim((string)$n['nombre'])) !== 0) {
                        // Reemplazo o cambio de posición
                        $diferencias[] = [
                            'orden' => $pos,
                            'tipo'  => 'reemplazo',
                            'viejo' => $p['nombre'],
                            'nuevo' => $n['nombre'],
                        ];
                        $ordenesCambiados[] = $pos;
                    } elseif ((int)$p['series'] !== (int)$n['series'] || trim((string)$p['repeticiones']) !== trim((string)$n['repeticiones']) || trim((string)($p['rir'] ?? '')) !== trim((string)($n['rir'] ?? ''))) {
                        // Mismo ejercicio pero con variación en series / reps / RIR
                        $viejoDetalle = $p['nombre'] . ' (' . (int)$p['series'] . ' series × ' . $p['repeticiones'] . ($p['rir'] !== '' ? ' · RIR ' . $p['rir'] : '') . ')';
                        $nuevoDetalle = $n['nombre'] . ' (' . (int)$n['series'] . ' series × ' . $n['repeticiones'] . ($n['rir'] !== '' ? ' · RIR ' . $n['rir'] : '') . ')';
                        $diferencias[] = [
                            'orden' => $pos,
                            'tipo'  => 'ajuste',
                            'viejo' => $viejoDetalle,
                            'nuevo' => $nuevoDetalle,
                        ];
                        $ordenesCambiados[] = $pos;
                    }
                } elseif (!$tienePadre && $tieneNuevo) {
                    // Ejercicio nuevo agregado
                    $n = $mapNuevo[$pos];
                    $diferencias[] = [
                        'orden' => $pos,
                        'tipo'  => 'agregado',
                        'viejo' => 'Nuevo ejercicio',
                        'nuevo' => $n['nombre'],
                    ];
                    $ordenesCambiados[] = $pos;
                } elseif ($tienePadre && !$tieneNuevo) {
                    // Ejercicio eliminado
                    $p = $mapPadre[$pos];
                    $diferencias[] = [
                        'orden' => $pos,
                        'tipo'  => 'eliminado',
                        'viejo' => $p['nombre'],
                        'nuevo' => 'Eliminado',
                    ];
                }
            }

            $bloque = [
                'solicitud_id'      => (int)$s['id'],
                'tipo'              => $s['tipo_modificacion'],
                'notas'             => $s['descripcion'],
                'ejercicios'        => $ejercicios,
                'ejercicios_padre'  => $ejPadres,
                'diferencias'       => $diferencias,
                'ordenes_cambiados' => $ordenesCambiados,
                'estado_mod'        => $s['estado_modificacion'] ?? 'pendiente',
            ];

            $nums = array_filter(array_map('intval', explode(',', (string)$s['dias_semana'])), fn($n) => isset($diasMap[$n]));
            if (empty($nums)) {
                $nombreTab = 'Todos los días';
            } else {
                $nombres = array_map(fn($n) => $diasMap[$n], $nums);
                $nombreTab = implode(', ', $nombres);
            }
            
            $dias[(int)$s['id']] = [
                'nombre'  => $nombreTab,
                'bloques' => [$bloque]
            ];
        }

        $solicitudIds = array_map(fn($s) => (int)$s['id'], $solicitudes);
    } catch (\Throwable $e) {
        error_log('entRevisarModificacion: ' . $e->getMessage());
        redirect('entrenador/dashboard');
    }

    $pageTitle = 'Revisar Modificación';
    require BASE_DIR . '/views/entrenador/revisar_modificacion.php';
}

function entAprobarModificacion(): void {
    csrfCheck();
    $db = getDB();
    $entId = $_SESSION['user_id'];

    // Acepta varias solicitudes (rutina_ids[]) o una sola (rutina_id) por compatibilidad
    $raw = $_POST['rutina_ids'] ?? [$_POST['rutina_id'] ?? 0];
    if (!is_array($raw)) $raw = [$raw];
    $ids = array_values(array_unique(array_filter(array_map('intval', $raw), fn($n) => $n > 0)));
    if (empty($ids) || count($ids) > 50) jsonOut(false, 'Solicitud inválida.');

    try {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stRut = $db->prepare(
            "SELECT r.id, r.rutina_padre_id, r.cliente_id, r.dias_semana, r.tipo_modificacion
             FROM rutinas r JOIN clientes c ON r.cliente_id = c.id
             WHERE r.id IN ($ph) AND r.es_modificacion = 1 AND r.estado_modificacion = 'pendiente' AND c.entrenador_id = ?"
        );
        $stRut->execute(array_merge($ids, [$entId]));
        $rutinas = $stRut->fetchAll();
        if (empty($rutinas) || ($entId === null)) jsonOut(false, 'No hay solicitudes pendientes para verificar.');

        $db->beginTransaction();
        $upMod       = $db->prepare("UPDATE rutinas SET estado_modificacion = 'aprobada', estado = 'en_progreso', revisada = 1 WHERE id = ?");
        $stPadreDias = $db->prepare("SELECT dias_semana FROM rutinas WHERE id = ? LIMIT 1");
        $upPadreArch = $db->prepare("UPDATE rutinas SET estado = 'archivada', dias_semana = '' WHERE id = ?");
        $upPadreDias = $db->prepare("UPDATE rutinas SET dias_semana = ? WHERE id = ?");

        foreach ($rutinas as $rut) {
            $upMod->execute([$rut['id']]);
            $tipoMod = strtolower(trim((string)($rut['tipo_modificacion'] ?? 'permanente')));
            if (!empty($rut['rutina_padre_id']) && $tipoMod !== 'temporal') {
                $padreId = (int)$rut['rutina_padre_id'];
                $stPadreDias->execute([$padreId]);
                $pDiasRaw = (string)($stPadreDias->fetchColumn() ?: '');
                $pDias    = array_values(array_filter(array_map('intval', explode(',', $pDiasRaw)), static fn($x) => $x >= 1 && $x <= 7));
                $mDias    = array_values(array_filter(array_map('intval', explode(',', (string)($rut['dias_semana'] ?? ''))), static fn($x) => $x >= 1 && $x <= 7));
                $restantes = (!empty($pDias) && !empty($mDias)) ? array_values(array_diff($pDias, $mDias)) : [];
                if (!empty($restantes)) {
                    sort($restantes);
                    $upPadreDias->execute([implode(',', $restantes), $padreId]);
                } else {
                    $upPadreArch->execute([$padreId]);
                }
            }

            // Marcar como atendida la notificación correspondiente para el entrenador (exacto por referencia_id o enlace)
            $solId = (int)$rut['id'];
            $stNotifClose = $db->prepare(
                "UPDATE notificaciones SET leida = 1, leido = 1 
                 WHERE (destinatario_id = ? OR entrenador_id = ?) AND (referencia_id = ? OR enlace LIKE ?)"
            );
            $stNotifClose->execute([$entId, $entId, $solId, "%id=$solId%"]);
        }

        // Notificar de vuelta al atleta: 'Tu entrenador ha verificado y aprobado los cambios de tu rutina'
        $clientesAfectados = array_unique(array_column($rutinas, 'cliente_id'));
        foreach ($clientesAfectados as $cId) {
            $msgAtleta = 'Tu entrenador ha verificado y aprobado los cambios de tu rutina.';
            $enlaceAtleta = APP_URL . '/cliente/rutinas';
            $metaAtleta = ['tipo' => 'verificado', 'rutinas' => $ids];
            registrarNotificacionSistema([
                'remitente_id'     => $entId,
                'cliente_id'       => (int)$cId,
                'entrenador_id'    => $entId,
                'rol_destinatario' => 'cliente',
                'tipo_evento'      => 'cambios_aprobados',
                'referencia_id'    => (int)($ids[0] ?? 0),
                'mensaje'          => $msgAtleta,
                'enlace'           => $enlaceAtleta,
                'metadatos'        => $metaAtleta
            ]);
        }

        $db->commit();

        $n = count($rutinas);
        jsonOut(true, $n > 1 ? "Se verificaron y aprobaron $n solicitudes del atleta." : 'La modificación fue verificada y aprobada.');
    } catch (\Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('entAprobarModificacion: ' . $e->getMessage());
        jsonOut(false, 'No se pudo verificar la solicitud.', [], 500);
    }
}

function entRechazarModificacion(): void {
    csrfCheck();
    $db = getDB();
    $entId = $_SESSION['user_id'];

    $raw = $_POST['rutina_ids'] ?? [$_POST['rutina_id'] ?? 0];
    if (!is_array($raw)) $raw = [$raw];
    $ids = array_values(array_unique(array_filter(array_map('intval', $raw), fn($n) => $n > 0)));
    if (empty($ids) || count($ids) > 50) jsonOut(false, 'Solicitud inválida.');

    try {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $stRut = $db->prepare(
            "SELECT r.id, r.rutina_padre_id, r.cliente_id
             FROM rutinas r JOIN clientes c ON r.cliente_id = c.id
             WHERE r.id IN ($ph) AND r.es_modificacion = 1 AND r.estado_modificacion = 'pendiente' AND c.entrenador_id = ?"
        );
        $stRut->execute(array_merge($ids, [$entId]));
        $rutinas = $stRut->fetchAll();
        if (empty($rutinas)) jsonOut(false, 'No hay solicitudes pendientes.');

        $db->beginTransaction();
        $upMod = $db->prepare("UPDATE rutinas SET estado_modificacion = 'rechazada', estado = 'archivada' WHERE id = ?");

        foreach ($rutinas as $rut) {
            $upMod->execute([$rut['id']]);

            $solId = (int)$rut['id'];
            $stNotifClose = $db->prepare(
                "UPDATE notificaciones SET leida = 1, leido = 1 
                 WHERE (destinatario_id = ? OR entrenador_id = ?) AND (referencia_id = ? OR enlace LIKE ?)"
            );
            $stNotifClose->execute([$entId, $entId, $solId, "%id=$solId%"]);
        }

        $clientesAfectados = array_unique(array_column($rutinas, 'cliente_id'));
        foreach ($clientesAfectados as $cId) {
            registrarNotificacionSistema([
                'remitente_id'     => $entId,
                'cliente_id'       => (int)$cId,
                'entrenador_id'    => $entId,
                'rol_destinatario' => 'cliente',
                'tipo_evento'      => 'cambios_rechazados',
                'referencia_id'    => (int)($ids[0] ?? 0),
                'mensaje'          => 'Tu entrenador ha revisado y rechazado la solicitud de modificación de tu rutina.',
                'enlace'           => APP_URL . '/cliente/rutinas',
                'metadatos'        => ['tipo' => 'rechazado', 'rutinas' => $ids]
            ]);
        }

        $db->commit();
        jsonOut(true, 'La solicitud fue rechazada correctamente.');
    } catch (\Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('entRechazarModificacion: ' . $e->getMessage());
        jsonOut(false, 'No se pudo rechazar la solicitud.', [], 500);
    }
}

/*─────────────────────────────────────────────────────────────
  API: TIENDA - OBTENER TODO (SECCIONES Y PRODUCTOS)
─────────────────────────────────────────────────────────────*/
function entApiTiendaGet(): void {
    $db = getDB();
    $entId = (int)$_SESSION['user_id'];
    $mem = obtenerEstadoMembresiaEntrenador($entId);
    $stSecs = $db->prepare("SELECT id, nombre FROM tienda_secciones WHERE entrenador_id = ? ORDER BY orden, nombre");
    $stSecs->execute([$entId]);
    $secs = $stSecs->fetchAll(PDO::FETCH_ASSOC);
    $result = [];
    if (!empty($secs)) {
        $secIds = array_column($secs, 'id');
        $phSec = implode(',', array_fill(0, count($secIds), '?'));
        $params = array_merge([$entId], $secIds);
        $stProds = $db->prepare(
            "SELECT id, seccion_id, nombre, descripcion, precio, imagen_path, activo FROM tienda_productos
             WHERE entrenador_id = ? AND seccion_id IN ($phSec) ORDER BY seccion_id, orden, id"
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
        'tienda_activa' => (int)($mem['tienda_activa'] ?? 0),
        'tienda_nombre' => (string)($mem['tienda_nombre'] ?? 'SUPLEMENTOS'),
        'secciones'     => $result,
    ]);
}


/*─────────────────────────────────────────────────────────────
  API: TIENDA - OBTENER SOLO SECCIONES
─────────────────────────────────────────────────────────────*/
function entApiTiendaSecciones(): void {
    header('Content-Type: application/json');
    $db = getDB();
    $entId = (int)$_SESSION['user_id'];
    obtenerEstadoMembresiaEntrenador($entId);
    $st = $db->prepare("SELECT id, nombre FROM tienda_secciones WHERE entrenador_id = ? ORDER BY orden, nombre");
    $st->execute([$entId]);
    echo json_encode(['ok' => true, 'secciones' => $st->fetchAll()]);
    exit;
}

/*─────────────────────────────────────────────────────────────
  API: TIENDA - NUEVA SECCION
─────────────────────────────────────────────────────────────*/
function entApiTiendaNuevaSeccion(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(false, 'Método no permitido');
    csrfCheck();
    $nombre = sanitizeInput(trim((string)($_POST['nombre'] ?? '')), 60);
    if (!$nombre) jsonOut(false, 'El nombre es obligatorio');

    $db = getDB();
    $entId = (int)$_SESSION['user_id'];
    obtenerEstadoMembresiaEntrenador($entId);

    try {
        $stmt = $db->prepare("SELECT id FROM tienda_secciones WHERE entrenador_id = ? AND LOWER(nombre) = LOWER(?) LIMIT 1");
        $stmt->execute([$entId, $nombre]);
        $exists = $stmt->fetchColumn();
        if ($exists) {
            jsonOut(true, 'Sección existente', ['id' => $exists]);
        }

        try {
            $stmt = $db->prepare("INSERT INTO tienda_secciones (entrenador_id, nombre) VALUES (?, ?)");
            $stmt->execute([$entId, $nombre]);
        } catch (\PDOException $pe) {
            if ((string)$pe->getCode() === '23000') {
                // Migrar índice global legacy UNIQUE(nombre) a multi-tenant UNIQUE(entrenador_id, nombre)
                try {
                    $idxRows = $db->query("SHOW INDEX FROM tienda_secciones WHERE Non_unique = 0 AND Key_name != 'PRIMARY'")->fetchAll(PDO::FETCH_ASSOC);
                    $idxCols = [];
                    foreach ($idxRows as $ir) {
                        $idxCols[$ir['Key_name']][] = $ir['Column_name'];
                    }
                    foreach ($idxCols as $keyName => $cols) {
                        if ($cols === ['nombre']) {
                            $safeKey = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$keyName);
                            if ($safeKey !== '') {
                                $db->exec("ALTER TABLE tienda_secciones DROP INDEX `{$safeKey}`");
                            }
                        }
                    }
                    try {
                        $db->exec("ALTER TABLE tienda_secciones ADD UNIQUE KEY uq_tienda_sec_ent_nombre (entrenador_id, nombre)");
                    } catch (\Throwable $_) {}
                } catch (\Throwable $_) {}

                $stmt = $db->prepare("INSERT INTO tienda_secciones (entrenador_id, nombre) VALUES (?, ?)");
                $stmt->execute([$entId, $nombre]);
            } else {
                throw $pe;
            }
        }
        jsonOut(true, 'Sección creada', ['id' => $db->lastInsertId()]);
    } catch (\Throwable $e) {
        error_log('[entApiTiendaNuevaSeccion] ' . $e->getMessage());
        jsonOut(false, 'No se pudo crear la sección. Verifica que no esté duplicada.', [], 409);
    }
}

/*─────────────────────────────────────────────────────────────
  API: TIENDA - AGREGAR PRODUCTO
─────────────────────────────────────────────────────────────*/
function entApiTiendaAgregar(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(false, 'Método no permitido');
    csrfCheck();
    $nombre = sanitizeInput(trim((string)($_POST['nombre'] ?? '')), 100);
    $descripcion = sanitizeInput(trim((string)($_POST['descripcion'] ?? '')), 300);
    $precio = (float)($_POST['precio'] ?? 0);
    $seccion_id = (int)($_POST['seccion_id'] ?? 0);
    $entId = (int)$_SESSION['user_id'];

    if (!$nombre || !$seccion_id || $precio <= 0) {
        jsonOut(false, 'Faltan datos obligatorios o el precio es inválido.');
    }

    $db = getDB();
    obtenerEstadoMembresiaEntrenador($entId);
    $stSec = $db->prepare("SELECT id FROM tienda_secciones WHERE id = ? AND entrenador_id = ? LIMIT 1");
    $stSec->execute([$seccion_id, $entId]);
    if (!$stSec->fetchColumn()) {
        jsonOut(false, 'La sección seleccionada no es válida para tu tienda.');
    }

    $imgPath = null;
    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $imgType = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
        if (in_array($imgType, ['jpg', 'jpeg', 'png', 'webp'])) {
            $saveExt = ($imgType === 'webp') ? 'webp' : 'jpg';
            $baseName = pathinfo(preg_replace("/[^a-zA-Z0-9\.]/", "", basename($_FILES['imagen']['name'])), PATHINFO_FILENAME);
            $relFile = 'assets/img/tienda/' . time() . '_' . ($baseName ?: 'prod') . '.' . $saveExt;
            $rawBytes = (string)@file_get_contents($_FILES['imagen']['tmp_name']);
            if ($rawBytes !== '' && guardarMediaPermanente($rawBytes, $relFile, 700, 78, false)) {
                $imgPath = $relFile;
            }
        } else {
            jsonOut(false, 'Formato de imagen inválido. Solo JPG, PNG, WEBP.');
        }
    }

    $stmt = $db->prepare("INSERT INTO tienda_productos (entrenador_id, seccion_id, nombre, descripcion, precio, imagen_path) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$entId, $seccion_id, $nombre, $descripcion, $precio, $imgPath]);

    jsonOut(true, 'Producto agregado correctamente.');
}

/*─────────────────────────────────────────────────────────────
  API: TIENDA - EDITAR PRODUCTO
─────────────────────────────────────────────────────────────*/
function entApiTiendaEditar(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(false, 'Método no permitido');
    csrfCheck();
    $id = (int)($_POST['id'] ?? 0);
    $nombre = sanitizeInput(trim((string)($_POST['nombre'] ?? '')), 100);
    $descripcion = sanitizeInput(trim((string)($_POST['descripcion'] ?? '')), 300);
    $precio = (float)($_POST['precio'] ?? 0);
    $seccion_id = (int)($_POST['seccion_id'] ?? 0);
    $entId = (int)$_SESSION['user_id'];

    if (!$id || !$nombre || !$seccion_id || $precio <= 0) {
        jsonOut(false, 'Faltan datos obligatorios.');
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT imagen_path FROM tienda_productos WHERE id = ? AND entrenador_id = ? LIMIT 1");
    $stmt->execute([$id, $entId]);
    $prod = $stmt->fetch();
    if (!$prod) jsonOut(false, 'Producto no encontrado');

    $stSec = $db->prepare("SELECT id FROM tienda_secciones WHERE id = ? AND entrenador_id = ? LIMIT 1");
    $stSec->execute([$seccion_id, $entId]);
    if (!$stSec->fetchColumn()) {
        jsonOut(false, 'Sección inválida.');
    }

    $imgPath = $prod['imagen_path'];

    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $imgType = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
        if (in_array($imgType, ['jpg', 'jpeg', 'png', 'webp'])) {
            $saveExt = ($imgType === 'webp') ? 'webp' : 'jpg';
            $baseName = pathinfo(preg_replace("/[^a-zA-Z0-9\.]/", "", basename($_FILES['imagen']['name'])), PATHINFO_FILENAME);
            $relFile = 'assets/img/tienda/' . time() . '_' . ($baseName ?: 'prod') . '.' . $saveExt;
            $rawBytes = (string)@file_get_contents($_FILES['imagen']['tmp_name']);
            if ($rawBytes !== '' && guardarMediaPermanente($rawBytes, $relFile, 700, 78, false)) {
                if ($imgPath) {
                    eliminarMediaPermanente((string)$imgPath);
                }
                $imgPath = $relFile;
            }
        } else {
            jsonOut(false, 'Formato de imagen inválido.');
        }
    }

    $stmt = $db->prepare("UPDATE tienda_productos SET seccion_id = ?, nombre = ?, descripcion = ?, precio = ?, imagen_path = ? WHERE id = ? AND entrenador_id = ?");
    $stmt->execute([$seccion_id, $nombre, $descripcion, $precio, $imgPath, $id, $entId]);

    jsonOut(true, 'Producto actualizado correctamente.');
}

/*─────────────────────────────────────────────────────────────
  API: TIENDA - BORRAR PRODUCTO
─────────────────────────────────────────────────────────────*/
function entApiTiendaBorrar(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonOut(false, 'Método no permitido');
    csrfCheck();
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) jsonOut(false, 'ID inválido');

    $db = getDB();
    $entId = (int)$_SESSION['user_id'];
    $stmt = $db->prepare("SELECT imagen_path FROM tienda_productos WHERE id = ? AND entrenador_id = ? LIMIT 1");
    $stmt->execute([$id, $entId]);
    $prod = $stmt->fetch();
    if (!$prod) jsonOut(false, 'Producto no encontrado.');

    if (!empty($prod['imagen_path'])) {
        eliminarMediaPermanente((string)$prod['imagen_path']);
    }

    $db->prepare("DELETE FROM tienda_productos WHERE id = ? AND entrenador_id = ?")->execute([$id, $entId]);

    jsonOut(true, 'Producto eliminado.');
}

/* (Legacy CRUD endpoints removed - Refactored at the bottom of the file) */

function getAjustesGlobales(bool $forceRefresh = false) {
    static $cached = null;
    if (!$forceRefresh && $cached !== null) {
        return $cached;
    }
    try {
        $db = getDB();
        $stmt = $db->query("SELECT clave, valor FROM ajustes_globales");
        $result = [];
        while ($row = $stmt->fetch()) {
            $result[$row['clave']] = $row['valor'];
        }
        $cached = $result;
        return $result;
    } catch(Exception $e) { return []; }
}

function entGuardarAjustesWhatsApp(): void {
    csrfCheck();
    try {
        $db = getDB();
        $entId = (int)$_SESSION['user_id'];
        obtenerEstadoMembresiaEntrenador($entId);
        $in = array_merge($_POST, getJsonPayload());

        $numeroRaw = (string)($in['whatsapp_numero'] ?? '');
        $numeroDigits = normalizarTelefonoWhatsApp($numeroRaw);
        $mensaje = sanitizeInput(trim((string)($in['whatsapp_mensaje'] ?? '')), 255);

        if (strlen($numeroDigits) < 7) {
            jsonOut(false, 'Ingresa un número de WhatsApp válido con código de país (ej: 584141234567).');
        }
        if ($mensaje === '') {
            $mensaje = 'Hola, me interesa adquirir: {producto}';
        }

        $db->prepare("UPDATE entrenadores_membresias SET whatsapp_numero = ?, whatsapp_mensaje = ? WHERE entrenador_id = ?")
           ->execute([$numeroDigits, $mensaje, $entId]);

        jsonOut(true, 'Ajustes de WhatsApp guardados correctamente.', [
            'whatsapp_numero'  => $numeroDigits,
            'whatsapp_mensaje' => $mensaje,
        ]);
    } catch (\Throwable $e) {
        error_log('[entGuardarAjustesWhatsApp] ' . $e->getMessage());
        jsonOut(false, 'Error al guardar ajustes de WhatsApp.');
    }
}

function entApiToggleTienda(): void {
    csrfCheck();
    try {
        $db = getDB();
        $entId = (int)$_SESSION['user_id'];
        obtenerEstadoMembresiaEntrenador($entId);
        $in = array_merge($_POST, getJsonPayload());
        $activo = !empty($in['activo']) && (string)$in['activo'] !== '0' && $in['activo'] !== false ? 1 : 0;

        $db->prepare("UPDATE entrenadores_membresias SET tienda_activa = ? WHERE entrenador_id = ?")
           ->execute([$activo, $entId]);

        $msg = $activo === 1
            ? 'Tienda activada para ti y todos tus atletas.'
            : 'Tienda desactivada para ti y tus atletas.';

        jsonOut(true, $msg, ['tienda_activa' => $activo]);
    } catch (\Throwable $e) {
        error_log('[entApiToggleTienda] ' . $e->getMessage());
        jsonOut(false, 'No se pudo actualizar el estado de la tienda.');
    }
}

function entApiTiendaNombre(): void {
    csrfCheck();
    try {
        $db = getDB();
        $entId = (int)$_SESSION['user_id'];
        obtenerEstadoMembresiaEntrenador($entId);
        $in = array_merge($_POST, getJsonPayload());
        $nombre = sanitizeInput(trim((string)($in['nombre'] ?? '')), 60);
        if (mb_strlen($nombre) < 2) {
            jsonOut(false, 'El nombre de la tienda debe tener al menos 2 caracteres.');
        }

        $db->prepare("UPDATE entrenadores_membresias SET tienda_nombre = ? WHERE entrenador_id = ?")
           ->execute([$nombre, $entId]);

        jsonOut(true, 'Nombre de tienda actualizado.', ['tienda_nombre' => $nombre]);
    } catch (\Throwable $e) {
        error_log('[entApiTiendaNombre] ' . $e->getMessage());
        jsonOut(false, 'No se pudo actualizar el nombre de la tienda.');
    }
}

function entApiGenerarCodigo(): void {
    csrfCheck();
    try {
        $db = getDB();
        $entId = (int)$_SESSION['user_id'];
        $mem = obtenerEstadoMembresiaEntrenador($entId);
        $in = array_merge($_POST, getJsonPayload());
        $customRaw = trim((string)($in['codigo'] ?? ''));
        $esEdicion = ($customRaw !== '');

        if ($esEdicion) {
            $conGuiones = preg_replace('/\s+/', '-', sinAcentos($customRaw)) ?? '';
            $soloValidos = preg_replace('/[^A-Za-z0-9\-_]/', '', $conGuiones) ?? '';
            $clean = strtoupper(trim((string)preg_replace('/-{2,}/', '-', $soloValidos), '-_'));
            if (strlen($clean) < 4 || strlen($clean) > 32) {
                jsonOut(false, 'El código debe tener entre 4 y 32 caracteres (letras, números o guion).');
            }
            $stDup = $db->prepare("SELECT entrenador_id FROM entrenadores_membresias WHERE UPPER(codigo_referido) = ? AND entrenador_id != ? LIMIT 1");
            $stDup->execute([$clean, $entId]);
            if ($stDup->fetchColumn()) {
                jsonOut(false, "El código '{$clean}' ya está en uso por otro entrenador.");
            }
            $nuevoCodigo = $clean;
        } else {
            $stNom = $db->prepare("SELECT nombre FROM usuarios WHERE id = ? LIMIT 1");
            $stNom->execute([$entId]);
            $nom = (string)($stNom->fetchColumn() ?: 'COACH');
            $nuevoCodigo = generarCodigoEntrenadorUnico($db, $nom, $entId, true, (string)($mem['codigo_referido'] ?? ''));
        }

        $db->prepare("UPDATE entrenadores_membresias SET codigo_referido = ? WHERE entrenador_id = ?")
           ->execute([$nuevoCodigo, $entId]);

        $baseAppUrl = str_replace(' ', '%20', rtrim((string)APP_URL, '/'));
        $nuevoLink = $baseAppUrl . '/auth/registro?ref=' . rawurlencode($nuevoCodigo);

        jsonOut(true, $esEdicion ? 'Código y link de entrenador actualizados.' : 'Nuevo código y link generados correctamente.', [
            'codigo_referido' => $nuevoCodigo,
            'link_referido'   => $nuevoLink,
        ]);
    } catch (\PDOException $e) {
        if (str_contains($e->getMessage(), 'Duplicate')) {
            jsonOut(false, 'Ese código ya está siendo utilizado por otro entrenador.');
        }
        error_log('[entApiGenerarCodigo] ' . $e->getMessage());
        jsonOut(false, 'No se pudo actualizar el código de entrenador.');
    } catch (\Throwable $e) {
        error_log('[entApiGenerarCodigo] ' . $e->getMessage());
        jsonOut(false, 'No se pudo actualizar el código de entrenador.');
    }
}

function registrarNotificacion($clienteId, $entrenadorId, $mensaje, ?string $enlace = null, ?string $tipoEvento = null) {
    if (!$tipoEvento) {
        $tipoEvento = str_contains(strtolower($mensaje), 'medida') ? 'medidas_actualizadas' : 'sistema';
    }
    if (!$enlace) {
        $enlace = str_contains(strtolower($mensaje), 'medida') 
            ? APP_URL . '/cliente/estadisticas' 
            : APP_URL . '/cliente/rutinas';
    }
    return registrarNotificacionSistema([
        'cliente_id'       => $clienteId,
        'entrenador_id'    => $entrenadorId,
        'rol_destinatario' => 'cliente',
        'tipo_evento'      => $tipoEvento,
        'mensaje'          => $mensaje,
        'enlace'           => $enlace
    ]);
}

function entApiNotificaciones(): void {
    header('Content-Type: application/json; charset=utf-8');
    $entId  = (int)$_SESSION['user_id'];
    $notifs = obtenerNotificacionesUsuario($entId, 'entrenador', 30, true);
    $unread = contarNotificacionesNoLeidas($entId, 'entrenador');
    echo json_encode([
        'ok'             => true,
        'unread_count'   => $unread,
        'notificaciones' => $notifs
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function entApiMarcarNotificacion(): void {
    csrfCheck();
    $entId = (int)$_SESSION['user_id'];
    $raw   = file_get_contents('php://input');
    $data  = json_decode($raw, true) ?: $_POST;
    $notifId = (int)($data['id'] ?? 0);
    if ($notifId > 0) {
        marcarNotificacionLeida($notifId, $entId);
    }
    $unread = contarNotificacionesNoLeidas($entId, 'entrenador');
    jsonOut(true, 'Notificación leída.', ['unread_count' => $unread]);
}

function entApiLeerNotificaciones(): void {
    csrfCheck();
    $entId = (int)$_SESSION['user_id'];
    marcarTodasNotificacionesLeidas($entId, 'entrenador');
    jsonOut(true, 'Todas las notificaciones fueron marcadas como leídas.', ['unread_count' => 0]);
}

function entNotificaciones(): void {
    $entId     = (int)$_SESSION['user_id'];
    $pageTitle = 'Notificaciones';

    // Obtener notificaciones
    $notificaciones = obtenerNotificacionesUsuario($entId, 'entrenador', 100);

    // Marcar como leídas al entrar
    marcarTodasNotificacionesLeidas($entId, 'entrenador');

    require BASE_DIR . '/views/entrenador/notificaciones.php';
}

/*─────────────────────────────────────────────────────────────
  API RUTINA LIVE (Polling para ver progreso del atleta)
─────────────────────────────────────────────────────────────*/
function entApiRutinaLive(): void {
    $db = getDB();
    $entId = $_SESSION['user_id'];
    $clienteId = (int)($_GET['id'] ?? 0);
    $fechaSeleccionada = $_GET['date'] ?? date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaSeleccionada)) {
        $fechaSeleccionada = date('Y-m-d');
    }

    // Verify ownership
    $chk = $db->prepare("SELECT id FROM clientes WHERE id = ? AND entrenador_id = ?");
    $chk->execute([$clienteId, $entId]);
    if (!$chk->fetch()) {
        jsonOut(false, 'No autorizado.');
    }

    // Buscar la rutina asignada para hoy
    $stRut = $db->prepare(
        "SELECT r.id, r.dias_semana, r.estado 
         FROM rutinas r 
         WHERE r.cliente_id = ? ORDER BY r.creado_en DESC"
    );
    $stRut->execute([$clienteId]);
    $rutinas = $stRut->fetchAll();

    $rutinaHoyId = null;
    $diaHoyNum = (int)date('N', strtotime($fechaSeleccionada));
    foreach ($rutinas as $r) {
        $dias = array_map('intval', explode(',', $r['dias_semana'] ?? ''));
        if (in_array($diaHoyNum, $dias) && in_array($r['estado'] ?? '', ['en_progreso', 'pendiente'], true)) {
            $rutinaHoyId = $r['id'];
            break;
        }
    }

    if (!$rutinaHoyId) {
        jsonOut(true, 'ok', ['ejercicios' => []]);
    }

    try {
        $stHoy = $db->prepare(
            "SELECT e.id, e.nombre,
                    (SELECT 1 FROM sesiones s
                     WHERE s.ejercicio_id = e.id
                       AND s.cliente_id = ?
                       AND s.fecha = ?
                       AND s.completado = 1
                     LIMIT 1) AS completado,
                    (SELECT s.reps_realizadas FROM sesiones s
                     WHERE s.ejercicio_id = e.id
                       AND s.cliente_id = ?
                       AND s.fecha = ?
                       AND s.completado = 1
                     ORDER BY s.id DESC LIMIT 1) AS reps_realizadas
             FROM ejercicios e
             WHERE e.rutina_id = ? ORDER BY e.orden"
        );
        $stHoy->execute([$clienteId, $fechaSeleccionada, $clienteId, $fechaSeleccionada, $rutinaHoyId]);

        $ejercicios = [];
        foreach ($stHoy->fetchAll() as $ej) {
            $ejercicios[$ej['id']] = [
                'completado' => (bool)$ej['completado'],
                'reps'       => $ej['reps_realizadas']
            ];
        }

        jsonOut(true, 'ok', ['ejercicios' => $ejercicios]);
    } catch (\Throwable $e) {
        error_log('[entApiRutinaLive] ' . $e->getMessage());
        jsonOut(false, 'No se pudo consultar el estado en vivo.', [], 500);
    }
}

/*─────────────────────────────────────────────────────────────
  CATÁLOGO CMS (CRUD Nivel 3 — delega a CatalogoService)
─────────────────────────────────────────────────────────────*/
function resolverCategoriaId(PDO $db, ?string $grupo): ?int {
    return CatalogoService::resolverCategoriaId($db, $grupo);
}

function entApiCatalogoList(): void {
    $db    = getDB();
    $entId = (int)($_SESSION['user_id'] ?? 0);
    CatalogoService::apiList($db, $entId > 0 ? $entId : null);
}

function entApiCatalogoAgregar(): void {
    csrfCheck();
    $db    = getDB();
    $entId = (int)($_SESSION['user_id'] ?? 0);
    CatalogoService::apiAgregar($db, $entId > 0 ? $entId : null);
}

function entApiCatalogoEditar(): void {
    csrfCheck();
    $db    = getDB();
    $entId = (int)($_SESSION['user_id'] ?? 0);
    CatalogoService::apiEditar($db, $entId > 0 ? $entId : null);
}

function entApiCatalogoBorrar(): void {
    csrfCheck();
    $db    = getDB();
    $entId = (int)($_SESSION['user_id'] ?? 0);
    CatalogoService::apiBorrar($db, $entId > 0 ? $entId : null);
}

/*─────────────────────────────────────────────────────────────
  APROBAR / RECHAZAR ATLETA (ONBOARDING GATE)
─────────────────────────────────────────────────────────────*/
function entApiAprobarAtleta(): void {
    requireRole('entrenador');
    csrfCheck();
    $db = getDB();
    $entId = (int)($_SESSION['user_id'] ?? 0);
    
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true) ?: [];
    
    $usuarioId = (int)($data['usuario_id'] ?? 0);
    $clienteId = (int)($data['cliente_id'] ?? 0);
    $accion    = trim($data['accion'] ?? ''); // 'aprobar' o 'rechazar'
    
    if ((!$usuarioId && !$clienteId) || !in_array($accion, ['aprobar', 'rechazar'], true)) {
        jsonOut(false, 'Datos inválidos o acción no permitida.');
        return;
    }
    
    // Resolver usuario_id y cliente_id de forma bidireccional
    $targetUsuarioId = 0;
    $targetClienteId = 0;

    // 1. Si viene cliente_id, buscar usuario_id correspondiente (solo atletas reales del entrenador, nunca el propio entrenador)
    if ($clienteId > 0) {
        $stC = $db->prepare("SELECT c.id AS cliente_id, c.usuario_id FROM clientes c JOIN usuarios u ON u.id = c.usuario_id WHERE c.id = ? AND c.entrenador_id = ? AND c.usuario_id != ? AND u.rol = 'cliente'");
        $stC->execute([$clienteId, $entId, $entId]);
        $rowC = $stC->fetch(PDO::FETCH_ASSOC);
        if ($rowC) {
            $targetClienteId = (int)$rowC['cliente_id'];
            $targetUsuarioId = (int)$rowC['usuario_id'];
        }
    }

    // 2. Si no se resolvió por cliente_id pero viene usuario_id:
    if (!$targetUsuarioId && $usuarioId > 0) {
        $stU = $db->prepare("SELECT u.id AS usuario_id, c.id AS cliente_id FROM usuarios u JOIN clientes c ON c.usuario_id = u.id WHERE u.id = ? AND c.entrenador_id = ? AND u.id != ? AND u.rol = 'cliente'");
        $stU->execute([$usuarioId, $entId, $entId]);
        $rowU = $stU->fetch(PDO::FETCH_ASSOC);
        if ($rowU) {
            $targetUsuarioId = (int)$rowU['usuario_id'];
            $targetClienteId = (int)($rowU['cliente_id'] ?? 0);
        } else {
            $stAlt = $db->prepare("SELECT c.id AS cliente_id, c.usuario_id FROM clientes c JOIN usuarios u ON u.id = c.usuario_id WHERE c.id = ? AND c.entrenador_id = ? AND c.usuario_id != ? AND u.rol = 'cliente'");
            $stAlt->execute([$usuarioId, $entId, $entId]);
            $rowAlt = $stAlt->fetch(PDO::FETCH_ASSOC);
            if ($rowAlt) {
                $targetClienteId = (int)$rowAlt['cliente_id'];
                $targetUsuarioId = (int)$rowAlt['usuario_id'];
            }
        }
    }

    if (!$targetUsuarioId || $targetUsuarioId === $entId) {
        jsonOut(false, 'No se encontró el atleta especificado.', [], 404);
        return;
    }
    
    $nuevoEstado = ($accion === 'aprobar') ? 'activo' : 'rechazado';
    $activoVal   = ($accion === 'aprobar') ? 1 : 0;
    
    $db->prepare("UPDATE usuarios SET estado_cuenta = ?, activo = ? WHERE id = ? AND rol = 'cliente'")
       ->execute([$nuevoEstado, $activoVal, $targetUsuarioId]);

    // Marcar la notificación como leída en la campana (ambas columnas leida y leido)
    if ($targetClienteId > 0) {
        $db->prepare("UPDATE notificaciones SET leida = 1, leido = 1 WHERE cliente_id = ? AND (tipo = 'registro' OR tipo_evento = 'solicitud_atleta')")
           ->execute([$targetClienteId]);
    }

    // Notificación en el sistema para el atleta
    if ($targetClienteId > 0 && $accion === 'aprobar') {
        try {
            $msgAtleta = '¡Tu cuenta ha sido activada por tu entrenador! Ya tienes acceso completo al sistema.';
            $enlaceAtleta = APP_URL . '/cliente/dashboard';
            registrarNotificacionSistema([
                'remitente_id'     => (int)$entId,
                'rol_destinatario' => 'cliente',
                'tipo_evento'      => 'sistema',
                'cliente_id'       => $targetClienteId,
                'entrenador_id'    => (int)$entId,
                'mensaje'          => $msgAtleta,
                'enlace'           => $enlaceAtleta
            ]);
        } catch (\Throwable $e) {
            error_log('[entApiAprobarAtleta] Notificación al atleta: ' . $e->getMessage());
        }
    }
    
    jsonOut(true, $accion === 'aprobar' ? '¡Atleta activado con éxito! Ahora puede iniciar sesión y acceder a sus rutinas.' : 'Solicitud de acceso rechazada.');
}

/*─────────────────────────────────────────────────────────────
  API: EJERCICIOS POR GRUPO MUSCULAR (VISTA ENTRENADOR)
─────────────────────────────────────────────────────────────*/
function entApiProgresoEjercicios(): void {
    header('Content-Type: application/json');
    $db = getDB();
    $entId = (int)($_SESSION['user_id'] ?? 0);
    $clienteId = (int)($_GET['cliente_id'] ?? $_GET['atleta_id'] ?? 0);
    $grupo = trim($_GET['grupo'] ?? '');

    // Verificar que el atleta pertenezca al entrenador
    $st = $db->prepare("SELECT id FROM clientes WHERE id = ? AND entrenador_id = ?");
    $st->execute([$clienteId, $entId]);
    if (!$st->fetch()) {
        echo json_encode(['ok' => false, 'ejercicios' => [], 'msg' => 'Atleta no encontrado o sin permisos']);
        exit;
    }

    try {
        $ejercicios = obtenerProgresoEjercicios($db, $clienteId, $grupo);
        echo json_encode([
            'ok' => true,
            'grupo' => $grupo,
            'ejercicios' => $ejercicios
        ], JSON_UNESCAPED_UNICODE);

    } catch (\Throwable $e) {
        error_log('[entApiProgresoEjercicios] Error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'msg' => 'Error al consultar ejercicios', 'error' => $e->getMessage()]);
    }
    exit;
}

/*─────────────────────────────────────────────────────────────
  API: HISTORIAL Y RÉCORDS DE EJERCICIO (VISTA ENTRENADOR)
─────────────────────────────────────────────────────────────*/
function entApiProgresoHistorial(): void {
    header('Content-Type: application/json');
    $db = getDB();
    $entId = (int)($_SESSION['user_id'] ?? 0);
    $clienteId = (int)($_GET['cliente_id'] ?? $_GET['atleta_id'] ?? 0);
    $nombreEj = trim($_GET['ejercicio_nombre'] ?? '');
    $ejId = (int)($_GET['ejercicio_id'] ?? 0);

    // Verificar que el atleta pertenezca al entrenador
    $st = $db->prepare("SELECT id FROM clientes WHERE id = ? AND entrenador_id = ?");
    $st->execute([$clienteId, $entId]);
    if (!$st->fetch()) {
        echo json_encode(['ok' => false, 'historial' => [], 'msg' => 'Atleta no encontrado o sin permisos']);
        exit;
    }

    try {
        $resultado = obtenerProgresoHistorial($db, $clienteId, $nombreEj, $ejId);
        echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
    } catch (\Throwable $e) {
        error_log('[entApiProgresoHistorial] Error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'msg' => 'Error al consultar historial', 'error' => $e->getMessage()]);
    }
    exit;
}

/*─────────────────────────────────────────────────────────────
  API: DETALLE DEL DÍA PARA ENTRENADOR (RUTINAS & HISTORIAL REAL)
─────────────────────────────────────────────────────────────*/
function entApiDiaDetalle(): void {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $db = getDB();
    $entId = (int)($_SESSION['user_id'] ?? 0);
    $clienteId = (int)($_GET['cliente_id'] ?? $_GET['atleta_id'] ?? 0);
    $fecha = trim((string)($_GET['fecha'] ?? ''));

    // Verificar que el atleta pertenezca al entrenador
    $st = $db->prepare("SELECT id FROM clientes WHERE id = ? AND entrenador_id = ?");
    $st->execute([$clienteId, $entId]);
    if (!$st->fetch()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'msg' => 'Atleta no encontrado o sin permisos']);
        exit;
    }

    try {
        $solicitudIdReq = (int)($_GET['solicitud_id'] ?? 0);
        $soloProgramada = !empty($_GET['programada']);
        $rutinaForzada  = (int)($_GET['rutina_id'] ?? 0);
        $resultado = obtenerDetalleDia($db, $clienteId, $fecha, 'entrenador', $soloProgramada, $rutinaForzada);
        $resultado['dias_programados'] = entObtenerDiasProgramados($db, $clienteId);
        $resultado['cliente_id']       = $clienteId;

        // Verificar si el atleta tiene una solicitud de modificación pendiente que corresponda a esta rutina/día
        $sqlSol = "SELECT id, rutina_padre_id, tipo_modificacion, dias_semana, descripcion, creado_en 
                   FROM rutinas 
                   WHERE cliente_id = ? AND es_modificacion = 1 AND estado_modificacion = 'pendiente'";
        $paramsSol = [$clienteId];
        if ($solicitudIdReq > 0) {
            $sqlSol .= " AND id = ?";
            $paramsSol[] = $solicitudIdReq;
        }
        $sqlSol .= " ORDER BY id DESC";

        $stSol = $db->prepare($sqlSol);
        $stSol->execute($paramsSol);
        $solCandidates = $stSol->fetchAll(PDO::FETCH_ASSOC);

        $rutinaDiaId = (int)($resultado['rutina']['id'] ?? 0);
        $diaFechaNum = (int)date('N', strtotime($fecha ?: date('Y-m-d')));
        $solRow = null;
        foreach ($solCandidates as $cand) {
            if ($solicitudIdReq > 0) {
                $solRow = $cand;
                break;
            }
            $candPadre = (int)($cand['rutina_padre_id'] ?? 0);
            $candDias  = array_filter(array_map('intval', explode(',', (string)($cand['dias_semana'] ?? ''))));
            if (($rutinaDiaId > 0 && $candPadre === $rutinaDiaId) || in_array($diaFechaNum, $candDias, true)) {
                $solRow = $cand;
                break;
            }
        }

        if ($solRow) {
            $solId   = (int)$solRow['id'];
            $padreId = (int)($solRow['rutina_padre_id'] ?? 0);
            $ejsNuevos = obtenerEjerciciosProgramados($db, $solId, $clienteId, $fecha);
            $ejsViejos = ($padreId > 0)
                ? obtenerEjerciciosProgramados($db, $padreId, $clienteId, $fecha)
                : ($resultado['ejercicios'] ?? []);

            if (empty($resultado['ejercicios']) && !empty($ejsViejos)) {
                $resultado['ejercicios'] = $ejsViejos;
                $resultado['estado']     = 'pendiente';
                $resultado['rutina']     = [
                    'id'     => $padreId ?: $solId,
                    'nombre' => $solRow['descripcion'] ?: 'Rutina con solicitud de cambio'
                ];
            }

            // Construir lista de ejercicios con mensaje diff únicamente en lo que el atleta decidió cambiar
            $maxCount = max(count($ejsViejos), count($ejsNuevos));
            $ejsConDiff = [];
            for ($i = 0; $i < $maxCount; $i++) {
                $old = $ejsViejos[$i] ?? null;
                $new = $ejsNuevos[$i] ?? null;

                if ($old && $new) {
                    $item = $new;
                    if (!empty($old['id'])) {
                        $item['id'] = $old['id'];
                    }
                    $nomOld = trim((string)($old['nombre'] ?? ''));
                    $nomNew = trim((string)($new['nombre'] ?? ''));

                    if (mb_strtolower($nomOld) !== mb_strtolower($nomNew)) {
                        $partes = ["Antes: \"{$nomOld}\" → Quiere cambiarlo a: \"{$nomNew}\""];
                        $sOld = (int)($old['series_total'] ?? $old['series'] ?? 0);
                        $sNew = (int)($new['series_total'] ?? $new['series'] ?? 0);
                        if ($sOld !== $sNew) {
                            $partes[] = "Series: {$sOld} → {$sNew}";
                        }
                        $rOld = trim((string)($old['repeticiones'] ?? ''));
                        $rNew = trim((string)($new['repeticiones'] ?? ''));
                        if ($rOld !== $rNew) {
                            $partes[] = "Reps: {$rOld} → {$rNew}";
                        }
                        $item['cambio_solicitado'] = implode(' · ', $partes);
                    } else {
                        $cambios = [];
                        $sOld = (int)($old['series_total'] ?? $old['series'] ?? 0);
                        $sNew = (int)($new['series_total'] ?? $new['series'] ?? 0);
                        if ($sOld !== $sNew) {
                            $cambios[] = "Series: antes {$sOld} → quiere {$sNew}";
                        }
                        $rOld = trim((string)($old['repeticiones'] ?? ''));
                        $rNew = trim((string)($new['repeticiones'] ?? ''));
                        if ($rOld !== $rNew) {
                            $cambios[] = "Reps: antes {$rOld} → quiere {$rNew}";
                        }
                        $rirOld = trim((string)($old['rir'] ?? ''));
                        $rirNew = trim((string)($new['rir'] ?? ''));
                        if ($rirOld !== $rirNew) {
                            $cambios[] = "RIR: antes " . ($rirOld !== '' ? $rirOld : 'ninguno') . " → quiere " . ($rirNew !== '' ? $rirNew : 'ninguno');
                        }
                        $impOld = strtolower(trim((string)($old['tipo_implemento'] ?? '')));
                        $impNew = strtolower(trim((string)($new['tipo_implemento'] ?? '')));
                        if ($impOld !== '' && $impNew !== '' && $impOld !== $impNew) {
                            $cambios[] = "Implemento: antes {$impOld} → quiere {$impNew}";
                        }
                        $uniOld = strtolower(trim((string)($old['unidad_carga'] ?? '')));
                        $uniNew = strtolower(trim((string)($new['unidad_carga'] ?? '')));
                        if ($uniOld !== '' && $uniNew !== '' && $uniOld !== $uniNew) {
                            $cambios[] = "Unidad: antes {$uniOld} → quiere {$uniNew}";
                        }
                        if (!empty($cambios)) {
                            $item['cambio_solicitado'] = implode(' · ', $cambios);
                        }
                    }
                    $ejsConDiff[] = $item;
                } elseif ($new && !$old) {
                    $item = $new;
                    $sNew = (int)($new['series_total'] ?? $new['series'] ?? 3);
                    $rNew = trim((string)($new['repeticiones'] ?? '10'));
                    $item['cambio_solicitado'] = "Nuevo ejercicio: antes no estaba → quiere agregar \"{$new['nombre']}\" ({$sNew} series × {$rNew} reps)";
                    $ejsConDiff[] = $item;
                } elseif ($old && !$new) {
                    $item = $old;
                    $item['cambio_solicitado'] = "Quitar ejercicio: antes tenía \"{$old['nombre']}\" → solicita eliminarlo";
                    $ejsConDiff[] = $item;
                }
            }

            if (!empty($ejsConDiff)) {
                $resultado['ejercicios'] = $ejsConDiff;
            }
            $resultado['solicitud_pendiente'] = [
                'id'                => $solId,
                'rutina_padre_id'   => $padreId,
                'tipo_modificacion' => $solRow['tipo_modificacion'] ?? 'temporal',
                'creado_en'         => $solRow['creado_en'] ?? ''
            ];
        }

        $status = $resultado['status'] ?? ($resultado['ok'] ? 200 : 400);
        http_response_code($status);
        echo json_encode(
            $resultado,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    } catch (\Throwable $e) {
        error_log('[entApiDiaDetalle] Error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'msg' => 'Error al consultar detalle del día', 'error' => $e->getMessage()]);
    }
    exit;
}

/*─────────────────────────────────────────────────────────────
  API: ACCIONES SOBRE EJERCICIOS DE LA RUTINA (ENTRENADOR)
  POST /entrenador/api-rutina-ejercicio
─────────────────────────────────────────────────────────────*/
function entApiRutinaEjercicio(): void {
    header('Content-Type: application/json; charset=utf-8');
    csrfCheck();

    $entId = (int)($_SESSION['user_id'] ?? 0);
    $payload = getJsonPayload();
    if (empty($payload)) {
        $payload = $_POST;
    }

    $accion      = trim((string)($payload['accion'] ?? ''));
    $ejercicioId = (int)($payload['ejercicio_id'] ?? 0);

    if (!$ejercicioId || empty($accion)) {
        jsonOut(false, 'Parámetros incompletos.', [], 400);
    }

    $db = getDB();

    // Verificación defensiva de pertenencia y permisos del entrenador
    $stCheck = $db->prepare("
        SELECT e.id, e.rutina_id, e.orden, e.nombre, e.grupo_muscular, e.tipo_implemento, e.unidad_carga, r.cliente_id
        FROM ejercicios e
        JOIN rutinas r ON r.id = e.rutina_id
        JOIN clientes c ON c.id = r.cliente_id
        WHERE e.id = ? AND c.entrenador_id = ?
    ");
    $stCheck->execute([$ejercicioId, $entId]);
    $ejRow = $stCheck->fetch(PDO::FETCH_ASSOC);
    if (!$ejRow) {
        jsonOut(false, 'Ejercicio no encontrado o no tienes permiso para modificarlo.', [], 403);
    }

    try {
        if ($accion === 'editar') {
            $series = max(1, min(30, (int)($payload['series'] ?? 3)));
            $reps   = trim((string)($payload['repeticiones'] ?? '10'));
            if ($reps === '') $reps = '10';
            $rir    = max(0, min(5, (int)($payload['rir'] ?? 2)));
            $imp    = trim((string)($payload['tipo_implemento'] ?? ''));
            if (!in_array($imp, ['mancuerna', 'barra', 'polea_maquina', 'sin_peso'], true)) {
                $imp = $ejRow['tipo_implemento'] ?: 'barra';
            }
            $uniEdit = ($imp === 'sin_peso')
                ? 'ninguna'
                : (in_array((string)($payload['unidad_carga'] ?? ''), ['kg', 'lbs', 'placas', 'ninguna'], true)
                    ? (string)$payload['unidad_carga']
                    : (($ejRow['unidad_carga'] ?? '') !== '' && $ejRow['unidad_carga'] !== 'ninguna' ? $ejRow['unidad_carga'] : 'kg'));

            $db->beginTransaction();
            $stUp = $db->prepare("
                UPDATE ejercicios 
                SET series = ?, repeticiones = ?, rir = ?, tipo_implemento = ?, unidad_carga = ?
                WHERE id = ?
            ");
            $stUp->execute([$series, $reps, $rir, $imp, $uniEdit, $ejercicioId]);

            // Sincronizar plantilla vinculada si existe
            $rutId = (int)$ejRow['rutina_id'];
            $stPl = $db->prepare("SELECT plantilla_id FROM rutinas WHERE id = ?");
            $stPl->execute([$rutId]);
            $plId = (int)$stPl->fetchColumn();
            if ($plId > 0) {
                $ordenEj = (int)($ejRow['orden'] ?? 1);
                $stPlEj = $db->prepare("SELECT id FROM plantilla_ejercicios WHERE plantilla_id = ? AND orden = ? LIMIT 1");
                $stPlEj->execute([$plId, $ordenEj]);
                $plEjId = (int)$stPlEj->fetchColumn();
                if ($plEjId > 0) {
                    $repsNum = preg_match('/\d+/', $reps, $mReps) ? max(1, min(100, (int)$mReps[0])) : 10;
                    $db->prepare("UPDATE plantilla_ejercicios SET tipo_implemento = ?, unidad_carga = ? WHERE id = ?")
                       ->execute([$imp, $uniEdit, $plEjId]);
                    $db->prepare("UPDATE plantilla_series SET reps_objetivo = ?, rir = ? WHERE plantilla_ej_id = ?")
                       ->execute([$repsNum, $rir, $plEjId]);
                }
            }
            $db->commit();

            $equipamiento = inferirEquipamientoProgreso($ejRow['nombre'], $imp);

            jsonOut(true, 'Ejercicio actualizado correctamente.', [
                'ejercicio' => [
                    'id'             => $ejercicioId,
                    'nombre'         => $ejRow['nombre'],
                    'series_total'   => $series,
                    'repeticiones'   => $reps,
                    'rir'            => $rir,
                    'tipo_implemento'=> $imp,
                    'equipamiento'   => $equipamiento,
                    'grupo_muscular' => inferirGrupoMuscularProgreso($ejRow['nombre'], $ejRow['grupo_muscular']),
                ]
            ]);
        }

        if ($accion === 'reemplazar') {
            $nuevoNombre = trim((string)($payload['nuevo_nombre'] ?? ''));
            if (empty($nuevoNombre)) {
                jsonOut(false, 'Debes indicar el nombre del nuevo ejercicio.', [], 422);
            }

            $cat = CatalogoService::obtenerMetaPorNombre($db, $nuevoNombre, (int)$entId);

            $nuevoGrupo = $cat['grupo_muscular'] ?? inferirGrupoMuscularProgreso($nuevoNombre);
            $nuevoEquip = $cat['equipamiento'] ?? inferirEquipamientoProgreso($nuevoNombre);
            $imp = $cat['tipo_implemento'] ?? null;
            if (!$imp || !in_array($imp, ['mancuerna', 'barra', 'polea_maquina', 'sin_peso'], true)) {
                $impLower = strtolower(trim((string)$nuevoEquip));
                $imp = match(true) {
                    str_contains($impLower, 'mancuerna')   => 'mancuerna',
                    str_contains($impLower, 'polea') || str_contains($impLower, 'maquina') => 'polea_maquina',
                    str_contains($impLower, 'corporal') || str_contains($impLower, 'sin peso') => 'sin_peso',
                    default                                => 'barra'
                };
            }

            $uniReemp = ($imp === 'sin_peso')
                ? 'ninguna'
                : (in_array((string)($cat['unidad_carga'] ?? ''), ['kg', 'lbs', 'placas', 'ninguna'], true) ? (string)$cat['unidad_carga'] : 'kg');
            $imgReemp     = $cat['imagen_path'] ?? null;
            $imgDemoReemp = $cat['imagen_demo_path'] ?? null;

            $stUp = $db->prepare("
                UPDATE ejercicios 
                SET nombre = ?, grupo_muscular = ?, tipo_implemento = ?, unidad_carga = ?, imagen_path = ?, imagen_demo_path = ?
                WHERE id = ?
            ");
            $stUp->execute([$nuevoNombre, $nuevoGrupo, $imp, $uniReemp, $imgReemp, $imgDemoReemp, $ejercicioId]);

            // Sincronizar plantilla vinculada si existe
            $rutId = (int)$ejRow['rutina_id'];
            $stPl = $db->prepare("SELECT plantilla_id FROM rutinas WHERE id = ?");
            $stPl->execute([$rutId]);
            $plId = (int)$stPl->fetchColumn();
            if ($plId > 0) {
                $ordenEj = (int)($ejRow['orden'] ?? 1);
                $db->prepare("UPDATE plantilla_ejercicios SET nombre_override = ?, tipo_implemento = ?, unidad_carga = ? WHERE plantilla_id = ? AND orden = ?")
                   ->execute([$nuevoNombre, $imp, $uniReemp, $plId, $ordenEj]);
            }

            jsonOut(true, 'Ejercicio reemplazado correctamente.', [
                'ejercicio' => [
                    'id'              => $ejercicioId,
                    'nombre'          => $nuevoNombre,
                    'grupo_muscular'  => $nuevoGrupo,
                    'equipamiento'    => $nuevoEquip,
                    'tipo_implemento' => $imp,
                    'unidad_carga'    => $uniReemp,
                    'imagen_path'     => $imgReemp,
                    'imagen_demo_path'=> $imgDemoReemp,
                ]
            ]);
        }

        if ($accion === 'eliminar') {
            $stDel = $db->prepare("DELETE FROM ejercicios WHERE id = ?");
            $stDel->execute([$ejercicioId]);

            // Sincronizar plantilla vinculada si existe
            $rutId = (int)$ejRow['rutina_id'];
            $stPl = $db->prepare("SELECT plantilla_id FROM rutinas WHERE id = ?");
            $stPl->execute([$rutId]);
            $plId = (int)$stPl->fetchColumn();
            if ($plId > 0) {
                $ordenEj = (int)($ejRow['orden'] ?? 1);
                $db->prepare("DELETE FROM plantilla_series WHERE plantilla_ej_id IN (SELECT id FROM plantilla_ejercicios WHERE plantilla_id = ? AND orden = ?)")
                   ->execute([$plId, $ordenEj]);
                $db->prepare("DELETE FROM plantilla_ejercicios WHERE plantilla_id = ? AND orden = ?")
                   ->execute([$plId, $ordenEj]);
            }

            jsonOut(true, 'Ejercicio eliminado de la rutina.', ['id' => $ejercicioId]);
        }

        jsonOut(false, 'Acción no válida.', [], 400);

    } catch (\Throwable $e) {
        error_log('[entApiRutinaEjercicio] Error: ' . $e->getMessage());
        jsonOut(false, 'Error interno al procesar la solicitud.', [], 500);
    }
}

/*─────────────────────────────────────────────────────────────
  CATÁLOGO DE PLANTILLAS REUTILIZABLES (LISTAR, GUARDAR, ELIMINAR)
─────────────────────────────────────────────────────────────*/
function entApiListarPlantillasCatalogo(): void {
    requireRole('entrenador');
    header('Content-Type: application/json');
    $db = getDB();
    $entId = (int)$_SESSION['user_id'];

    $st = $db->prepare(
        "SELECT p.id, p.titulo, p.descripcion, p.creado_en, p.cardio_activo, p.cardio_tiempo, p.cardio_indicaciones,
                COUNT(pe.id) AS total_ejercicios
         FROM plantillas_rutinas p
         LEFT JOIN plantilla_ejercicios pe ON pe.plantilla_id = p.id
         WHERE p.entrenador_id = ? AND p.es_catalogo = 1
         GROUP BY p.id
         ORDER BY p.id DESC"
    );
    $st->execute([$entId]);
    $plantillas = $st->fetchAll(PDO::FETCH_ASSOC);

    $catMapaPl = CatalogoService::obtenerMapaPorNombre($db, (int)$entId);

    // Zero N+1: cargar ejercicios y series en 2 consultas por lotes
    $plIds = array_values(array_unique(array_filter(array_map(static fn($r) => (int)$r['id'], $plantillas))));
    $ejsPorPl = [];
    if (!empty($plIds)) {
        $phPl = implode(',', array_fill(0, count($plIds), '?'));
        $stEj = $db->prepare(
            "SELECT pe.id, pe.plantilla_id, pe.nombre_override AS nombre, pe.orden, pe.descanso_segundos, pe.tipo_implemento, pe.unidad_carga
             FROM plantilla_ejercicios pe
             WHERE pe.plantilla_id IN ($phPl)
             ORDER BY pe.plantilla_id DESC, pe.orden ASC, pe.id ASC"
        );
        $stEj->execute($plIds);
        $todosEjs = $stEj->fetchAll(PDO::FETCH_ASSOC);

        $ejIds = array_values(array_unique(array_filter(array_map(static fn($r) => (int)$r['id'], $todosEjs))));
        $seriesPorEj = [];
        if (!empty($ejIds)) {
            $phEj = implode(',', array_fill(0, count($ejIds), '?'));
            $stS = $db->prepare(
                "SELECT plantilla_ej_id, numero_serie, tipo_serie, kg_objetivo, reps_objetivo, rir
                 FROM plantilla_series
                 WHERE plantilla_ej_id IN ($phEj)
                 ORDER BY plantilla_ej_id ASC, numero_serie ASC"
            );
            $stS->execute($ejIds);
            foreach ($stS->fetchAll(PDO::FETCH_ASSOC) as $sRow) {
                $ejKey = (int)$sRow['plantilla_ej_id'];
                unset($sRow['plantilla_ej_id']);
                $seriesPorEj[$ejKey][] = $sRow;
            }
        }

        foreach ($todosEjs as $ex) {
            $pid = (int)$ex['plantilla_id'];
            $exId = (int)$ex['id'];
            unset($ex['plantilla_id']);
            $metaPl = $catMapaPl[mb_strtolower(trim((string)($ex['nombre'] ?? '')), 'UTF-8')] ?? null;
            $ex['imagen_path'] = $metaPl['imagen_path'] ?? null;
            $ex['series'] = $seriesPorEj[$exId] ?? [];
            $ejsPorPl[$pid][] = $ex;
        }
    }

    foreach ($plantillas as &$pl) {
        $pl['ejercicios'] = $ejsPorPl[(int)$pl['id']] ?? [];
    }
    unset($pl);

    echo json_encode(['ok' => true, 'plantillas' => $plantillas]);
    exit;
}

/**
 * Calcula un hash/firma determinista de las características de una plantilla:
 * orden de ejercicios, ejercicios, tipo de serie, cantidad de series, cardio, reps y pesos.
 */
function calcularFirmaPlantilla(int $cardioActivo, ?int $cardioTiempo, ?string $cardioIndicaciones, array $ejercicios): string {
    $cAct = $cardioActivo ? 1 : 0;
    $cTmp = $cAct ? (int)($cardioTiempo ?? 15) : 0;
    $cInd = $cAct ? mb_strtolower(trim((string)$cardioIndicaciones)) : '';

    $ejsList = array_values($ejercicios);
    usort($ejsList, fn($a, $b) => ((int)($a['orden'] ?? 0)) <=> ((int)($b['orden'] ?? 0)));

    $ejsNorm = [];
    foreach ($ejsList as $idx => $ex) {
        $nombre = mb_strtolower(trim((string)($ex['nombre'] ?? '')));
        if (!$nombre) continue;

        $seriesNorm = [];
        $series = array_values($ex['series'] ?? []);
        usort($series, fn($a, $b) => ((int)($a['numero_serie'] ?? 0)) <=> ((int)($b['numero_serie'] ?? 0)));

        foreach ($series as $s) {
            $tipo = in_array($s['tipo_serie'] ?? '', ['normal','calentamiento','fallo','drop'], true) ? $s['tipo_serie'] : 'normal';
            $kg   = (is_numeric($s['kg_objetivo'] ?? null) && (float)$s['kg_objetivo'] > 0) ? round((float)$s['kg_objetivo'], 2) : 0.0;
            $reps = is_numeric($s['reps_objetivo'] ?? null) ? (int)$s['reps_objetivo'] : 0;

            $seriesNorm[] = [
                't' => $tipo,
                'k' => $kg,
                'r' => $reps
            ];
        }

        $ejsNorm[] = [
            'o' => $idx + 1,
            'n' => $nombre,
            's' => $seriesNorm,
        ];
    }

    return md5(json_encode([
        'c' => ['a' => $cAct, 't' => $cTmp, 'i' => $cInd],
        'e' => $ejsNorm
    ]));
}

/**
 * Comprueba si ya existe una plantilla en el catálogo del entrenador con las mismas características.
 */
function verificarPlantillaDuplicada(PDO $db, int $entId, int $cardioActivo, ?int $cardioTiempo, ?string $cardioIndicaciones, array $ejercicios): array {
    $st = $db->prepare("
        SELECT 
            p.id, p.titulo, p.cardio_activo, p.cardio_tiempo, p.cardio_indicaciones,
            pe.id AS pe_id, pe.nombre_override, pe.orden, pe.descanso_segundos, pe.tipo_implemento, pe.unidad_carga,
            ps.numero_serie, ps.tipo_serie, ps.kg_objetivo, ps.reps_objetivo, ps.rir
        FROM plantillas_rutinas p
        LEFT JOIN plantilla_ejercicios pe ON pe.plantilla_id = p.id
        LEFT JOIN plantilla_series ps ON ps.plantilla_ej_id = pe.id
        WHERE p.entrenador_id = ? AND p.es_catalogo = 1
        ORDER BY p.id DESC, pe.orden ASC, pe.id ASC, ps.numero_serie ASC, ps.id ASC
    ");
    $st->execute([$entId]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);

    if (empty($rows)) {
        return ['duplicado' => false];
    }

    $existentes = [];
    foreach ($rows as $r) {
        $pid = (int)$r['id'];
        if (!isset($existentes[$pid])) {
            $existentes[$pid] = [
                'titulo'              => $r['titulo'],
                'cardio_activo'       => (int)$r['cardio_activo'],
                'cardio_tiempo'       => $r['cardio_tiempo'] !== null ? (int)$r['cardio_tiempo'] : null,
                'cardio_indicaciones' => $r['cardio_indicaciones'],
                'ejercicios'          => []
            ];
        }
        $peId = $r['pe_id'];
        if ($peId) {
            if (!isset($existentes[$pid]['ejercicios'][$peId])) {
                $existentes[$pid]['ejercicios'][$peId] = [
                    'nombre'            => $r['nombre_override'],
                    'orden'             => (int)$r['orden'],
                    'descanso_segundos' => $r['descanso_segundos'] !== null ? (int)$r['descanso_segundos'] : null,
                    'tipo_implemento'   => $r['tipo_implemento'],
                    'unidad_carga'      => $r['unidad_carga'],
                    'series'            => []
                ];
            }
            if ($r['numero_serie'] !== null) {
                $existentes[$pid]['ejercicios'][$peId]['series'][] = [
                    'numero_serie'  => (int)$r['numero_serie'],
                    'tipo_serie'    => $r['tipo_serie'],
                    'kg_objetivo'   => $r['kg_objetivo'] !== null ? (float)$r['kg_objetivo'] : null,
                    'reps_objetivo' => $r['reps_objetivo'] !== null ? (int)$r['reps_objetivo'] : null,
                    'rir'           => $r['rir'] !== null ? (int)$r['rir'] : null,
                ];
            }
        }
    }

    $firmaNueva = calcularFirmaPlantilla($cardioActivo, $cardioTiempo, $cardioIndicaciones, $ejercicios);

    foreach ($existentes as $exPl) {
        $firmaExistente = calcularFirmaPlantilla(
            $exPl['cardio_activo'],
            $exPl['cardio_tiempo'],
            $exPl['cardio_indicaciones'],
            $exPl['ejercicios']
        );
        if ($firmaNueva === $firmaExistente) {
            return [
                'duplicado' => true,
                'msg'       => 'Ya existe una plantilla con estas características' . ($exPl['titulo'] ? ' ("' . $exPl['titulo'] . '")' : '') . '.'
            ];
        }
    }

    return ['duplicado' => false];
}

function entApiGuardarPlantillaCatalogo(): void {
    requireRole('entrenador');
    csrfCheck();
    header('Content-Type: application/json');

    $db    = getDB();
    $entId = (int)$_SESSION['user_id'];
    $raw   = file_get_contents('php://input');
    $data  = json_decode($raw, true) ?: [];

    $titulo = trim($data['titulo'] ?? '');
    if (!$titulo) {
        $titulo = 'Plantilla de Rutina';
    }
    $descripcion = trim($data['descripcion'] ?? '');
    $ejercicios  = $data['ejercicios'] ?? [];
    if (empty($ejercicios)) {
        echo json_encode(['ok' => false, 'msg' => 'Agrega al menos un ejercicio a la plantilla.']);
        exit;
    }

    $cardioActivo = !empty($data['cardio_activo']) ? 1 : 0;
    $cardioTiempo = (!empty($data['cardio_tiempo']) && is_numeric($data['cardio_tiempo'])) ? (int)$data['cardio_tiempo'] : null;
    $cardioIndicaciones = isset($data['cardio_indicaciones']) ? trim((string)$data['cardio_indicaciones']) : null;

    // Validación preventiva de duplicados con aviso inteligente
    $dupCheck = verificarPlantillaDuplicada($db, $entId, $cardioActivo, $cardioTiempo, $cardioIndicaciones, $ejercicios);
    if ($dupCheck['duplicado']) {
        echo json_encode([
            'ok'        => false,
            'duplicado' => true,
            'msg'       => $dupCheck['msg']
        ]);
        exit;
    }

    try {
        $db->beginTransaction();

        $stPl = $db->prepare(
            "INSERT INTO plantillas_rutinas (entrenador_id, titulo, descripcion, es_catalogo, cardio_activo, cardio_tiempo, cardio_indicaciones)
             VALUES (?, ?, ?, 1, ?, ?, ?)"
        );
        $stPl->execute([$entId, $titulo, $descripcion, $cardioActivo, $cardioTiempo, $cardioIndicaciones]);
        $plantillaId = (int)$db->lastInsertId();

        $stEx = $db->prepare(
            "INSERT INTO plantilla_ejercicios (plantilla_id, nombre_override, orden, descanso_segundos, tipo_implemento, unidad_carga)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stSerie = $db->prepare(
            "INSERT INTO plantilla_series (plantilla_ej_id, numero_serie, tipo_serie, kg_objetivo, reps_objetivo, rir)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        foreach ($ejercicios as $ex) {
            $nombre = trim($ex['nombre'] ?? '');
            if (!$nombre) continue;
            $descanso = isset($ex['descanso_segundos']) && is_numeric($ex['descanso_segundos']) ? (int)$ex['descanso_segundos'] : null;
            $tipoImp  = in_array($ex['tipo_implemento'] ?? '', ['mancuerna', 'barra', 'polea_maquina', 'sin_peso'], true) ? $ex['tipo_implemento'] : 'barra';
            $uniCarga = in_array($ex['unidad_carga'] ?? '', ['kg', 'lbs', 'placas', 'ninguna'], true) ? $ex['unidad_carga'] : 'kg';
            if ($tipoImp === 'sin_peso') $uniCarga = 'ninguna';

            $stEx->execute([$plantillaId, $nombre, (int)($ex['orden'] ?? 1), $descanso, $tipoImp, $uniCarga]);
            $ejId = (int)$db->lastInsertId();

            foreach (($ex['series'] ?? []) as $s) {
                $tipo = in_array($s['tipo_serie'] ?? '', ['normal','calentamiento','fallo','drop'], true) ? $s['tipo_serie'] : 'normal';
                $kg   = ($tipoImp !== 'sin_peso' && is_numeric($s['kg_objetivo'] ?? null) && (float)$s['kg_objetivo'] > 0) ? (float)$s['kg_objetivo'] : null;
                $reps = is_numeric($s['reps_objetivo'] ?? null) ? (int)$s['reps_objetivo'] : null;
                $rir  = (isset($s['rir']) && is_numeric($s['rir'])) ? max(0, min(5, (int)$s['rir'])) : null;
                $stSerie->execute([$ejId, (int)($s['numero_serie'] ?? 1), $tipo, $kg, $reps, $rir]);
            }
        }

        $db->commit();
        echo json_encode(['ok' => true, 'msg' => 'Plantilla "' . $titulo . '" guardada con éxito.', 'plantilla_id' => $plantillaId]);
    } catch (\Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('[Xprod] entApiGuardarPlantillaCatalogo: ' . $e->getMessage());
        echo json_encode(['ok' => false, 'msg' => 'Error interno al guardar la plantilla.']);
    }
    exit;
}

/**
 * Guarda directamente la rutina asignada de un atleta como plantilla en el catálogo del entrenador.
 */
function entApiGuardarRutinaComoPlantilla(): void {
    requireRole('entrenador');
    csrfCheck();
    header('Content-Type: application/json; charset=utf-8');

    $db    = getDB();
    $entId = (int)$_SESSION['user_id'];
    $raw   = file_get_contents('php://input');
    $data  = json_decode($raw, true) ?: [];

    $rutinaId = (int)($data['rutina_id'] ?? 0);
    $titulo   = trim((string)($data['titulo'] ?? ''));

    if (!$rutinaId) {
        echo json_encode(['ok' => false, 'msg' => 'ID de rutina no válido.']);
        exit;
    }

    // 1. Obtener la rutina y validar que pertenezca a un atleta de este entrenador
    $stR = $db->prepare("
        SELECT r.*, c.usuario_id 
        FROM rutinas r
        JOIN clientes c ON c.id = r.cliente_id
        WHERE r.id = ? AND c.entrenador_id = ?
    ");
    $stR->execute([$rutinaId, $entId]);
    $rutina = $stR->fetch(PDO::FETCH_ASSOC);

    if (!$rutina) {
        echo json_encode(['ok' => false, 'msg' => 'Rutina no encontrada o sin permisos.']);
        exit;
    }

    if (!$titulo) {
        $titulo = trim((string)($rutina['descripcion'] ?? '')) ?: 'Plantilla de Rutina';
    }

    // 2. Obtener los ejercicios de la rutina
    $stEj = $db->prepare("
        SELECT id, nombre, series, repeticiones, orden, rir, nota_biomecanica, tipo_implemento, unidad_carga
        FROM ejercicios
        WHERE rutina_id = ?
        ORDER BY orden ASC, id ASC
    ");
    $stEj->execute([$rutinaId]);
    $ejerciciosDb = $stEj->fetchAll(PDO::FETCH_ASSOC);

    if (empty($ejerciciosDb)) {
        echo json_encode(['ok' => false, 'msg' => 'La rutina no contiene ejercicios para guardar.']);
        exit;
    }

    $cardioActivo = !empty($rutina['cardio_activo']) ? 1 : 0;
    $cardioTiempo = (!empty($rutina['cardio_tiempo']) && is_numeric($rutina['cardio_tiempo'])) ? (int)$rutina['cardio_tiempo'] : null;
    $cardioIndicaciones = isset($rutina['cardio_indicaciones']) ? trim((string)$rutina['cardio_indicaciones']) : null;

    // Cargar series detalladas desde la plantilla base si existe para preservar tipo de serie (fallo, calentamiento, etc.), kilos, placas y reps
    $plantillaIdRutina = (int)($rutina['plantilla_id'] ?? 0);
    $seriesPorOrden = [];
    if ($plantillaIdRutina > 0) {
        $stPlS = $db->prepare("
            SELECT pe.orden, ps.numero_serie, ps.tipo_serie, ps.kg_objetivo, ps.reps_objetivo, ps.rir
            FROM plantilla_ejercicios pe
            JOIN plantilla_series ps ON ps.plantilla_ej_id = pe.id
            WHERE pe.plantilla_id = ?
            ORDER BY pe.orden, ps.numero_serie
        ");
        $stPlS->execute([$plantillaIdRutina]);
        foreach ($stPlS->fetchAll(PDO::FETCH_ASSOC) as $psRow) {
            $seriesPorOrden[(int)$psRow['orden']][] = $psRow;
        }
    }

    // Construir estructura de ejercicios y series normalizadas
    $ejerciciosPayload = [];
    foreach ($ejerciciosDb as $idx => $eRow) {
        $ord       = (int)($eRow['orden'] ?? ($idx + 1));
        $numSeries = max(1, min(12, (int)($eRow['series'] ?? 3)));
        $repsStr   = trim((string)($eRow['repeticiones'] ?? '10'));
        $repsNum   = is_numeric($repsStr) ? (int)$repsStr : ((int)filter_var($repsStr, FILTER_SANITIZE_NUMBER_INT) ?: 10);
        $rirVal    = (isset($eRow['rir']) && is_numeric($eRow['rir'])) ? max(0, min(5, (int)$eRow['rir'])) : 2;
        $tipoImp   = in_array($eRow['tipo_implemento'] ?? '', ['mancuerna', 'barra', 'polea_maquina', 'sin_peso'], true) ? $eRow['tipo_implemento'] : 'barra';
        $uniCarga  = in_array($eRow['unidad_carga'] ?? '', ['kg', 'lbs', 'placas', 'ninguna'], true) ? $eRow['unidad_carga'] : 'kg';
        if ($tipoImp === 'sin_peso') $uniCarga = 'ninguna';

        $seriesList = [];
        if (!empty($seriesPorOrden[$ord])) {
            foreach ($seriesPorOrden[$ord] as $psRow) {
                $seriesList[] = [
                    'numero_serie'  => (int)$psRow['numero_serie'],
                    'tipo_serie'    => in_array($psRow['tipo_serie'] ?? '', ['normal','calentamiento','fallo','drop']) ? $psRow['tipo_serie'] : 'normal',
                    'kg_objetivo'   => is_numeric($psRow['kg_objetivo'] ?? null) ? (float)$psRow['kg_objetivo'] : null,
                    'reps_objetivo' => is_numeric($psRow['reps_objetivo'] ?? null) ? (int)$psRow['reps_objetivo'] : $repsNum,
                    'rir'           => (isset($psRow['rir']) && is_numeric($psRow['rir'])) ? max(0, min(5, (int)$psRow['rir'])) : $rirVal,
                ];
            }
        } else {
            for ($s = 1; $s <= $numSeries; $s++) {
                $seriesList[] = [
                    'numero_serie'  => $s,
                    'tipo_serie'    => 'normal',
                    'kg_objetivo'   => null,
                    'reps_objetivo' => $repsNum,
                    'rir'           => $rirVal,
                ];
            }
        }

        $ejerciciosPayload[] = [
            'nombre'            => $eRow['nombre'],
            'orden'             => $ord,
            'tipo_implemento'   => $tipoImp,
            'unidad_carga'      => $uniCarga,
            'descanso_segundos' => 90,
            'series'            => $seriesList,
        ];
    }

    // 3. Chequeo de duplicados
    $dupCheck = verificarPlantillaDuplicada($db, $entId, $cardioActivo, $cardioTiempo, $cardioIndicaciones, $ejerciciosPayload);
    if ($dupCheck['duplicado']) {
        echo json_encode([
            'ok'        => false,
            'duplicado' => true,
            'msg'       => $dupCheck['msg']
        ]);
        exit;
    }

    // 4. Guardar como plantilla en catálogo
    try {
        $db->beginTransaction();

        $stPl = $db->prepare(
            "INSERT INTO plantillas_rutinas (entrenador_id, titulo, descripcion, es_catalogo, cardio_activo, cardio_tiempo, cardio_indicaciones)
             VALUES (?, ?, ?, 1, ?, ?, ?)"
        );
        $stPl->execute([$entId, $titulo, $rutina['descripcion'] ?? '', $cardioActivo, $cardioTiempo, $cardioIndicaciones]);
        $plantillaId = (int)$db->lastInsertId();

        $stEx = $db->prepare(
            "INSERT INTO plantilla_ejercicios (plantilla_id, nombre_override, orden, descanso_segundos, tipo_implemento, unidad_carga)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stSerie = $db->prepare(
            "INSERT INTO plantilla_series (plantilla_ej_id, numero_serie, tipo_serie, kg_objetivo, reps_objetivo, rir)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        foreach ($ejerciciosPayload as $ex) {
            $stEx->execute([$plantillaId, $ex['nombre'], $ex['orden'], $ex['descanso_segundos'], $ex['tipo_implemento'], $ex['unidad_carga']]);
            $ejId = (int)$db->lastInsertId();

            foreach ($ex['series'] as $s) {
                $stSerie->execute([$ejId, $s['numero_serie'], $s['tipo_serie'], $s['kg_objetivo'], $s['reps_objetivo'], $s['rir']]);
            }
        }

        $db->commit();
        echo json_encode([
            'ok'           => true,
            'msg'          => 'Plantilla "' . $titulo . '" guardada en tu catálogo con éxito.',
            'plantilla_id' => $plantillaId
        ]);
    } catch (\Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('[Xprod] entApiGuardarRutinaComoPlantilla: ' . $e->getMessage());
        echo json_encode(['ok' => false, 'msg' => 'Error interno al guardar la plantilla.']);
    }
    exit;
}
function entApiEliminarPlantillaCatalogo(): void {
    requireRole('entrenador');
    csrfCheck();
    header('Content-Type: application/json');

    $db    = getDB();
    $entId = (int)$_SESSION['user_id'];
    $raw   = file_get_contents('php://input');
    $data  = json_decode($raw, true);
    $plantillaId = (int)($data['plantilla_id'] ?? 0);

    if (!$plantillaId) {
        echo json_encode(['ok' => false, 'msg' => 'ID de plantilla inválido.']);
        exit;
    }

    $chk = $db->prepare("SELECT id FROM plantillas_rutinas WHERE id = ? AND entrenador_id = ?");
    $chk->execute([$plantillaId, $entId]);
    if (!$chk->fetch()) {
        echo json_encode(['ok' => false, 'msg' => 'Plantilla no encontrada o sin permisos.']);
        exit;
    }

    try {
        $db->beginTransaction();
        $db->prepare("DELETE FROM plantilla_series WHERE plantilla_ej_id IN (SELECT id FROM plantilla_ejercicios WHERE plantilla_id = ?)")->execute([$plantillaId]);
        $db->prepare("DELETE FROM plantilla_ejercicios WHERE plantilla_id = ?")->execute([$plantillaId]);
        $db->prepare("DELETE FROM plantillas_rutinas WHERE id = ?")->execute([$plantillaId]);
        $db->commit();
        echo json_encode(['ok' => true, 'msg' => 'Plantilla eliminada correctamente.']);
    } catch (\Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        echo json_encode(['ok' => false, 'msg' => 'Error al eliminar la plantilla.']);
    }
    exit;
}

function entApiGuardarTemaSistema(): void {
    requireRole('entrenador');
    csrfCheck();
    header('Content-Type: application/json');

    $raw  = file_get_contents('php://input');
    $data = json_decode($raw, true);
    $tema = trim((string)($data['tema'] ?? ''));

    if (!in_array($tema, ['deep-ocean', 'obsidian'], true)) {
        echo json_encode(['ok' => false, 'msg' => 'Tema no válido.']);
        exit;
    }

    try {
        $db    = getDB();
        $entId = (int)($_SESSION['user_id'] ?? 0);
        $gVer  = (int)($db->query("SELECT valor FROM ajustes_globales WHERE clave = 'tema_global_ver' LIMIT 1")->fetchColumn() ?: 1);
        $clave = 'tema_usuario_' . $entId;
        $valor = $tema . '|' . $gVer;

        $st = $db->prepare("INSERT INTO ajustes_globales (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
        $st->execute([$clave, $valor]);
        unset($_SESSION['_xp_theme_cache']);

        echo json_encode([
            'ok'         => true,
            'msg'        => 'Tu paleta personal se ha actualizado sin alterar la web global.',
            'tema'       => $tema,
            'alcance'    => 'personal',
            'global_ver' => $gVer,
        ]);
    } catch (\Throwable $e) {
        error_log('[Xprod] entApiGuardarTemaSistema: ' . $e->getMessage());
        echo json_encode(['ok' => false, 'msg' => 'Error al guardar el tema: ' . $e->getMessage()]);
    }
    exit;
}



/*─────────────────────────────────────────────────────────────
  API: REGISTRAR / DESMARCAR SERIE DEL ATLETA DESDE ASISTENCIAS
─────────────────────────────────────────────────────────────*/
function entApiGuardarSerieAtleta(): void {
    csrfCheck();
    header('Content-Type: application/json; charset=utf-8');
    try {
        $db          = getDB();
        $in          = array_merge($_POST, getJsonPayload());
        $entId       = (int)($_SESSION['user_id'] ?? 0);
        $clienteId   = (int)($in['cliente_id'] ?? 0);
        $ejercicioId = (int)($in['ejercicio_id'] ?? 0);
        $numSerie    = (int)($in['numero_serie']  ?? 0);
        $rawReps     = trim((string)($in['reps'] ?? ''));
        $rawPeso     = trim((string)($in['peso'] ?? ''));
        $rawRir      = trim((string)($in['rir'] ?? ($in['rir_realizado'] ?? '')));
        $rawUnidad   = strtolower(trim((string)($in['unidad_carga'] ?? '')));
        $rawTipoImp  = strtolower(trim((string)($in['tipo_implemento'] ?? '')));
        $tipoSerie   = strtolower(trim((string)($in['tipo_serie'] ?? 'normal')));
        if (!in_array($tipoSerie, ['normal', 'calentamiento', 'fallo', 'drop'], true)) {
            $tipoSerie = 'normal';
        }

        // Validar que el cliente pertenece al entrenador
        $stVerif = $db->prepare("SELECT id FROM clientes WHERE id = ? AND entrenador_id = ?");
        $stVerif->execute([$clienteId, $entId]);
        if (!$stVerif->fetch()) {
            http_response_code(403);
            jsonOut(false, 'Atleta no encontrado o sin permisos.');
        }

        $fechaEntrenamiento = trim((string)($in['fecha'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEntrenamiento)) {
            $fechaEntrenamiento = date('Y-m-d');
        }

        if ($ejercicioId < 1 || $numSerie < 1 || $numSerie > 30) {
            http_response_code(422);
            jsonOut(false, 'El número de serie no puede superar el límite de 30.');
        }

        // Obtener configuración del ejercicio garantizando que pertenezca a una rutina del atleta
        $stEjInfo = $db->prepare(
            "SELECT e.nombre, e.rutina_id, e.tipo_implemento, e.unidad_carga
             FROM ejercicios e
             JOIN rutinas r ON r.id = e.rutina_id
             WHERE e.id = ? AND r.cliente_id = ?"
        );
        $stEjInfo->execute([$ejercicioId, $clienteId]);
        $ejInfo = $stEjInfo->fetch();
        if (!$ejInfo) {
            http_response_code(404);
            jsonOut(false, 'Ejercicio no encontrado.');
        }
        $rutinaId = (int)$ejInfo['rutina_id'];

        $accion = strtolower(trim((string)($in['accion'] ?? '')));
        // Solo desmarcar si el cliente pidió explícitamente 'desmarcar' o no envió acción con completado=0
        $esDesmarcar = ($accion === 'desmarcar') || ($accion === '' && isset($in['completado']) && (int)$in['completado'] === 0);
        if ($accion === 'borrador') {
            jsonOut(true, 'Borrador de serie actualizado.', ['desmarcado' => false, 'borrador' => true]);
            return;
        }
        if ($esDesmarcar) {
            $db->beginTransaction();
            $db->prepare("DELETE FROM sesion_series WHERE ejercicio_id = ? AND cliente_id = ? AND fecha = ? AND numero_serie = ?")
               ->execute([$ejercicioId, $clienteId, $fechaEntrenamiento, $numSerie]);

            $stCheck = $db->prepare("SELECT COUNT(*) FROM sesion_series WHERE ejercicio_id = ? AND cliente_id = ? AND fecha = ? AND completado = 1");
            $stCheck->execute([$ejercicioId, $clienteId, $fechaEntrenamiento]);
            $quedan = (int)$stCheck->fetchColumn();

            if ($quedan === 0) {
                $db->prepare("DELETE FROM sesiones WHERE ejercicio_id = ? AND cliente_id = ? AND fecha = ?")
                   ->execute([$ejercicioId, $clienteId, $fechaEntrenamiento]);
            } else {
                $db->prepare("UPDATE sesiones SET reps_realizadas = (SELECT MAX(reps_realizadas) FROM sesion_series WHERE ejercicio_id=? AND cliente_id=? AND fecha=?), peso_usado = (SELECT MAX(peso_usado) FROM sesion_series WHERE ejercicio_id=? AND cliente_id=? AND fecha=?) WHERE ejercicio_id = ? AND cliente_id = ? AND fecha = ?")
                   ->execute([$ejercicioId, $clienteId, $fechaEntrenamiento, $ejercicioId, $clienteId, $fechaEntrenamiento, $ejercicioId, $clienteId, $fechaEntrenamiento]);
            }

            // Verificar si aún quedan series en toda la rutina para esa fecha
            $stTotalRut = $db->prepare("SELECT COUNT(*) FROM sesion_series ss JOIN ejercicios e ON ss.ejercicio_id = e.id WHERE ss.cliente_id = ? AND e.rutina_id = ? AND ss.fecha = ? AND ss.completado = 1");
            $stTotalRut->execute([$clienteId, $rutinaId, $fechaEntrenamiento]);
            $quedanRutina = (int)$stTotalRut->fetchColumn();

            if ($quedanRutina === 0) {
                $db->prepare("DELETE FROM sesiones_asistencia WHERE cliente_id = ? AND rutina_id = ? AND (DATE(inicio_en) = ? OR DATE(fin_en) = ?)")
                   ->execute([$clienteId, $rutinaId, $fechaEntrenamiento, $fechaEntrenamiento]);
            } else {
                $db->prepare("UPDATE sesiones_asistencia SET estado = 'iniciada', fin_en = NULL WHERE cliente_id = ? AND rutina_id = ? AND (DATE(inicio_en) = ? OR DATE(fin_en) = ?)")
                   ->execute([$clienteId, $rutinaId, $fechaEntrenamiento, $fechaEntrenamiento]);
            }

            $db->commit();
            jsonOut(true, 'Serie desmarcada correctamente.', ['desmarcado' => true, 'rutina_completada' => false]);
            return;
        }

        $tipoImplemento = in_array($rawTipoImp, ['mancuerna', 'barra', 'polea_maquina', 'sin_peso'], true)
            ? $rawTipoImp
            : ($ejInfo['tipo_implemento'] ?? 'barra');

        $unidadCarga = in_array($rawUnidad, ['kg', 'lbs', 'placas', 'ninguna'], true)
            ? $rawUnidad
            : ($ejInfo['unidad_carga'] ?? 'kg');

        if ($tipoImplemento === 'sin_peso') {
            $unidadCarga = 'ninguna';
        }

        $reps = 10;
        if ($rawReps !== '') {
            $reps = max(1, min(100, (int)$rawReps));
        }

        $pesoUsado   = 0.00;
        $pesoPorLado = null;
        $kgReal      = 0.00;

        if ($tipoImplemento !== 'sin_peso' && $unidadCarga !== 'ninguna' && $rawPeso !== '') {
            $valNumeric = max(0.0, round((float)str_replace(',', '.', $rawPeso), 2));
            if ($tipoImplemento === 'mancuerna') {
                $maxM = ($unidadCarga === 'lbs') ? 450 : 200;
                $pesoUsado   = min($maxM, $valNumeric);
                $pesoPorLado = $pesoUsado;
                if ($unidadCarga === 'lbs') {
                    $kgReal = round(($pesoUsado * 2) / 2.20462, 2);
                } else {
                    $kgReal = round($pesoUsado * 2, 2);
                }
            } elseif ($tipoImplemento === 'polea_maquina') {
                $maxP = ($unidadCarga === 'placas') ? 40 : (($unidadCarga === 'lbs') ? 1000 : 500);
                $pesoUsado   = min($maxP, $valNumeric);
                if ($unidadCarga === 'lbs') {
                    $kgReal = round($pesoUsado / 2.20462, 2);
                } else {
                    $kgReal = $pesoUsado;
                }
            } else {
                $maxB = ($unidadCarga === 'lbs') ? 1100 : 500;
                $pesoUsado   = min($maxB, $valNumeric);
                if ($unidadCarga === 'lbs') {
                    $kgReal = round($pesoUsado / 2.20462, 2);
                } else {
                    $kgReal = $pesoUsado;
                }
            }
        }

        ensureRoutineRestAndRirSchema($db);
        $rirRealizado = ($rawRir !== '' && is_numeric($rawRir)) ? max(0, min(5, (int)$rawRir)) : null;

        $db->beginTransaction();

        // 1. Guardar o actualizar en sesion_series
        $stUpsert = $db->prepare("
            INSERT INTO sesion_series
                (cliente_id, ejercicio_id, rutina_id, ejercicio_nombre, numero_serie, reps_realizadas, rir_realizado, peso_usado, completado, fecha, tipo_serie, tipo_implemento, unidad_carga, peso_por_lado, kg_real)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                reps_realizadas = VALUES(reps_realizadas),
                rir_realizado   = VALUES(rir_realizado),
                peso_usado      = VALUES(peso_usado),
                completado      = 1,
                tipo_serie      = VALUES(tipo_serie),
                tipo_implemento = VALUES(tipo_implemento),
                unidad_carga    = VALUES(unidad_carga),
                peso_por_lado   = VALUES(peso_por_lado),
                kg_real         = VALUES(kg_real)
        ");
        $stUpsert->execute([
            $clienteId, $ejercicioId, (int)$ejInfo['rutina_id'], $ejInfo['nombre'],
            $numSerie, $reps, $rirRealizado, $pesoUsado, $fechaEntrenamiento,
            $tipoSerie, $tipoImplemento, $unidadCarga, $pesoPorLado, $kgReal
        ]);

        // 2. Sincronizar en sesiones
        $stSesion = $db->prepare("
            INSERT INTO sesiones (ejercicio_id, cliente_id, reps_realizadas, peso_usado, completado, fecha)
            VALUES (?, ?, ?, ?, 1, ?)
            ON DUPLICATE KEY UPDATE
                reps_realizadas = VALUES(reps_realizadas),
                peso_usado      = VALUES(peso_usado),
                completado      = 1
        ");
        $stSesion->execute([$ejercicioId, $clienteId, $reps, $pesoUsado, $fechaEntrenamiento]);

        // 3. Evaluar progreso total de la rutina en esta fecha: si el entrenador completa todas las series, pasa directo a completada + verificada=1
        $stPlan = $db->prepare("SELECT COALESCE(SUM(GREATEST(1, COALESCE(series, 1))), 0) FROM ejercicios WHERE rutina_id = ?");
        $stPlan->execute([$rutinaId]);
        $seriesPlanificadas = (int)$stPlan->fetchColumn();

        $stComp = $db->prepare("SELECT COUNT(*) FROM sesion_series ss JOIN ejercicios e ON ss.ejercicio_id = e.id WHERE ss.cliente_id = ? AND e.rutina_id = ? AND ss.fecha = ? AND ss.completado = 1");
        $stComp->execute([$clienteId, $rutinaId, $fechaEntrenamiento]);
        $seriesCompletadas = (int)$stComp->fetchColumn();

        $rutinaCompletadaPorEntrenador = ($seriesPlanificadas > 0 && $seriesCompletadas >= $seriesPlanificadas);
        $nuevoEstadoSesion = $rutinaCompletadaPorEntrenador ? 'completada' : 'iniciada';

        $stAsisChk = $db->prepare("SELECT id, estado FROM sesiones_asistencia WHERE cliente_id = ? AND rutina_id = ? AND (DATE(inicio_en) = ? OR DATE(fin_en) = ?) LIMIT 1");
        $stAsisChk->execute([$clienteId, $rutinaId, $fechaEntrenamiento, $fechaEntrenamiento]);
        $asisRow = $stAsisChk->fetch(PDO::FETCH_ASSOC);

        $fechaTs = ($fechaEntrenamiento === date('Y-m-d')) ? date('Y-m-d H:i:s') : ($fechaEntrenamiento . ' 12:00:00');
        if (!$asisRow) {
            $finTs   = $rutinaCompletadaPorEntrenador ? $fechaTs : null;
            $db->prepare("INSERT INTO sesiones_asistencia (rutina_id, cliente_id, entrenador_id, inicio_en, fin_en, estado, verificada) VALUES (?, ?, ?, ?, ?, ?, 1)")
               ->execute([$rutinaId, $clienteId, $entId, $fechaTs, $finTs, $nuevoEstadoSesion]);
        } else {
            if ($rutinaCompletadaPorEntrenador) {
                $db->prepare("UPDATE sesiones_asistencia SET estado = 'completada', fin_en = COALESCE(fin_en, ?), verificada = 1, entrenador_id = ? WHERE id = ?")
                   ->execute([$fechaTs, $entId, (int)$asisRow['id']]);
            } else {
                $db->prepare("UPDATE sesiones_asistencia SET verificada = 1, entrenador_id = ? WHERE id = ?")
                   ->execute([$entId, (int)$asisRow['id']]);
            }
        }

        $db->commit();
        jsonOut(true, $rutinaCompletadaPorEntrenador ? 'Rutina completada por el entrenador.' : 'Serie registrada correctamente.', [
            'completado'        => true,
            'rutina_completada' => $rutinaCompletadaPorEntrenador,
            'verificada'        => 1,
            'ejercicio_id'      => $ejercicioId,
            'numero_serie'      => $numSerie,
            'reps'              => $reps,
            'peso'              => $pesoUsado
        ]);
    } catch (\Throwable $e) {
        if (isset($db) && $db->inTransaction()) {
            $db->rollBack();
        }
        error_log('[entApiGuardarSerieAtleta] Error: ' . $e->getMessage());
        http_response_code(500);
        jsonOut(false, 'Error interno al guardar la serie.');
    }
}

/*─────────────────────────────────────────────────────────────
  API: ELIMINAR RUTINA COMPLETA (ENTRENADOR)
  POST /entrenador/api-eliminar-rutina
─────────────────────────────────────────────────────────────*/
function entApiEliminarRutina(): void {
    requireRole('entrenador');
    csrfCheck();
    header('Content-Type: application/json; charset=utf-8');

    $db    = getDB();
    $entId = (int)($_SESSION['user_id'] ?? 0);
    $raw   = file_get_contents('php://input');
    $data  = json_decode($raw, true) ?? [];
    if (empty($data)) {
        $data = $_POST;
    }

    $rutinaId  = (int)($data['rutina_id'] ?? 0);
    $clienteId = (int)($data['cliente_id'] ?? 0);

    if (!$rutinaId) {
        echo json_encode(['ok' => false, 'msg' => 'ID de rutina inválido.']);
        exit;
    }

    // Verificar que la rutina exista y pertenezca a un cliente del entrenador
    $chk = $db->prepare("
        SELECT r.id, r.cliente_id 
        FROM rutinas r
        JOIN clientes c ON c.id = r.cliente_id
        WHERE r.id = ? AND c.entrenador_id = ?
    ");
    $chk->execute([$rutinaId, $entId]);
    $rutinaRow = $chk->fetch(PDO::FETCH_ASSOC);

    if (!$rutinaRow) {
        echo json_encode(['ok' => false, 'msg' => 'Rutina no encontrada o sin permisos para eliminarla.']);
        exit;
    }

    try {
        $db->beginTransaction();

        // Eliminar rutina. La base de datos ejecutará CASCADE en:
        // ejercicios, rutina_dias, sesiones_asistencia, rutinas_aplazamientos
        // y SET NULL en peso_historial.
        $del = $db->prepare("DELETE FROM rutinas WHERE id = ?");
        $del->execute([$rutinaId]);

        $db->commit();
        echo json_encode([
            'ok'  => true,
            'msg' => 'Rutina eliminada correctamente.'
        ], JSON_UNESCAPED_UNICODE);

    } catch (\Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('[entApiEliminarRutina] Error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'ok'  => false,
            'msg' => 'Error al eliminar la rutina completa: ' . $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

/*─────────────────────────────────────────────────────────────
  ACTUALIZAR RUTINA COMPLETA (MODO EDICIÓN DEL ENTRENADOR)
─────────────────────────────────────────────────────────────*/
function entApiActualizarRutinaCompleta(): void {
    requireRole('entrenador');
    csrfCheck();
    header('Content-Type: application/json; charset=utf-8');

    $db    = getDB();
    $entId = (int)($_SESSION['user_id'] ?? 0);
    $payload = getJsonPayload();
    if (empty($payload)) {
        $payload = $_POST;
    }

    $rutinaId  = (int)($payload['rutina_id'] ?? 0);
    $clienteId = (int)($payload['cliente_id'] ?? 0);

    if (!$rutinaId) {
        jsonOut(false, 'Identificador de rutina requerido.', [], 400);
    }

    // Verificación defensiva de pertenencia y permisos del entrenador
    $chk = $db->prepare("
        SELECT r.id, r.cliente_id 
        FROM rutinas r
        JOIN clientes c ON c.id = r.cliente_id
        WHERE r.id = ? AND c.entrenador_id = ?
    ");
    $chk->execute([$rutinaId, $entId]);
    $rutinaRow = $chk->fetch(PDO::FETCH_ASSOC);

    if (!$rutinaRow) {
        jsonOut(false, 'Rutina no encontrada o sin permisos de edición.', [], 403);
    }

    // Datos de cardio
    $cardioActivo = !empty($payload['cardio_activo']) ? 1 : 0;
    $cardioTiempo = $cardioActivo && !empty($payload['cardio_tiempo']) ? max(1, min(300, (int)$payload['cardio_tiempo'])) : null;
    $cardioIndicaciones = $cardioActivo ? trim((string)($payload['cardio_indicaciones'] ?? '')) : '';

    $ejercicios = $payload['ejercicios'] ?? [];
    if (!is_array($ejercicios)) {
        $ejercicios = [];
    }
    $ejerciciosValidos = array_values(array_filter($ejercicios, static fn($e) => trim((string)($e['nombre'] ?? '')) !== ''));
    if (empty($ejerciciosValidos)) {
        jsonOut(false, 'La rutina debe contener al menos un ejercicio válido.', [], 422);
    }
    $ejercicios = $ejerciciosValidos;

    $hayNuevosEjs = false;
    foreach ($ejercicios as $ejItem) {
        if ((int)($ejItem['id'] ?? 0) === 0) {
            $hayNuevosEjs = true;
            break;
        }
    }
    if ($hayNuevosEjs) {
        CatalogoService::asegurarColumnasScope($db);
    }
    try {
        $db->beginTransaction();

        // 1. Actualizar configuración de cardio en la rutina
        $stRutina = $db->prepare("
            UPDATE rutinas 
            SET cardio_activo = ?, cardio_tiempo = ?, cardio_indicaciones = ?
            WHERE id = ?
        ");
        $stRutina->execute([$cardioActivo, $cardioTiempo, $cardioIndicaciones, $rutinaId]);

        // Asegurar que la rutina tenga una plantilla vinculada para preservar las series individuales (SSOT)
        $stRutInfo = $db->prepare("SELECT plantilla_id, titulo FROM rutinas WHERE id = ?");
        $stRutInfo->execute([$rutinaId]);
        $rutRow = $stRutInfo->fetch(PDO::FETCH_ASSOC);
        $plantillaId = (int)($rutRow['plantilla_id'] ?? 0);

        if ($plantillaId <= 0) {
            $stInsPl = $db->prepare("INSERT INTO plantillas_rutinas (entrenador_id, titulo, cardio_activo, cardio_tiempo, cardio_indicaciones) VALUES (?, ?, ?, ?, ?)");
            $stInsPl->execute([$entId, $rutRow['titulo'] ?: 'Entrenamiento', $cardioActivo, $cardioTiempo, $cardioIndicaciones]);
            $plantillaId = (int)$db->lastInsertId();
            $db->prepare("UPDATE rutinas SET plantilla_id = ? WHERE id = ?")->execute([$plantillaId, $rutinaId]);
        } else {
            $db->prepare("UPDATE plantillas_rutinas SET cardio_activo = ?, cardio_tiempo = ?, cardio_indicaciones = ? WHERE id = ?")->execute([$cardioActivo, $cardioTiempo, $cardioIndicaciones, $plantillaId]);
        }

        ensureRoutineRestAndRirSchema($db);
        // Limpiar series y ejercicios anteriores de la plantilla vinculada para reconstruirlos fielmente
        $db->prepare("DELETE FROM plantilla_series WHERE plantilla_ej_id IN (SELECT id FROM plantilla_ejercicios WHERE plantilla_id = ?)")->execute([$plantillaId]);
        $db->prepare("DELETE FROM plantilla_ejercicios WHERE plantilla_id = ?")->execute([$plantillaId]);

        $stInsPlEj = $db->prepare("
            INSERT INTO plantilla_ejercicios (plantilla_id, nombre_override, orden, descanso_segundos, tipo_implemento, unidad_carga)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stInsPlS = $db->prepare("
            INSERT INTO plantilla_series (plantilla_ej_id, numero_serie, tipo_serie, kg_objetivo, reps_objetivo, rir, descanso_segundos)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        // 2. Procesar ejercicios de la rutina
        $idsMantener = [];
        foreach ($ejercicios as $ej) {
            $eid = (int)($ej['id'] ?? 0);
            if ($eid > 0) {
                $idsMantener[] = $eid;
            }
        }

        // Eliminar los ejercicios que fueron quitados de la rutina
        if (!empty($idsMantener)) {
            $inClause = implode(',', array_fill(0, count($idsMantener), '?'));
            $stDel = $db->prepare("DELETE FROM ejercicios WHERE rutina_id = ? AND id NOT IN ($inClause)");
            $params = array_merge([$rutinaId], $idsMantener);
            $stDel->execute($params);
        } else if (!empty($ejercicios)) {
            $stDelAll = $db->prepare("DELETE FROM ejercicios WHERE rutina_id = ?");
            $stDelAll->execute([$rutinaId]);
        }

        // Preparar consultas para actualizar o insertar
        $stUp = $db->prepare("
            UPDATE ejercicios 
            SET nombre = ?, series = ?, repeticiones = ?, rir = ?, descansos_json = ?, orden = ?,
                tipo_implemento = ?, unidad_carga = ?, descripcion = ?, grupo_muscular = ?
            WHERE id = ? AND rutina_id = ?
        ");

        $stIns = $db->prepare("
            INSERT INTO ejercicios 
            (rutina_id, nombre, series, repeticiones, rir, descansos_json, orden, tipo_implemento, unidad_carga, descripcion, grupo_muscular, imagen_path, imagen_demo_path)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $orden = 1;
        foreach ($ejercicios as $ej) {
            $eid    = (int)($ej['id'] ?? 0);
            $nombre = trim((string)($ej['nombre'] ?? ''));
            if ($nombre === '') continue;

            $seriesRaw = $ej['series_detalle'] ?? $ej['series'] ?? [];
            if (!is_array($seriesRaw)) $seriesRaw = [];
            $series = max(1, min(30, count($seriesRaw) > 0 ? count($seriesRaw) : (int)($ej['series'] ?? 3)));
            $reps   = trim((string)($ej['repeticiones'] ?? '10'));
            if ($reps === '') $reps = '10';
            
            $rirOff = !empty($ej['rir_desmarcado']);
            $rirVal = (!$rirOff && isset($ej['rir']) && $ej['rir'] !== '' && $ej['rir'] !== null) ? max(0, min(5, (int)$ej['rir'])) : null;
            $imp    = trim((string)($ej['tipo_implemento'] ?? 'barra'));
            if (!in_array($imp, ['mancuerna', 'barra', 'polea_maquina', 'sin_peso'], true)) {
                $imp = 'barra';
            }
            $unidad = trim((string)($ej['unidad_carga'] ?? 'kg'));
            if (!in_array($unidad, ['kg', 'lbs', 'placas', 'ninguna'], true)) {
                $unidad = ($imp === 'sin_peso') ? 'ninguna' : 'kg';
            }

            // Reconstruir plantilla_ejercicios y plantilla_series con descansos por serie
            $descLegacy = isset($ej['descanso_segundos']) && is_numeric($ej['descanso_segundos'])
                ? min(3600, max(0, (int)$ej['descanso_segundos']))
                : (isset($ej['descanso']) && is_numeric($ej['descanso']) ? min(3600, max(0, (int)$ej['descanso'])) : null);
            $descMap    = xpNormalizarDescansosMap($ej['descansos'] ?? null, $descLegacy, $series);
            $descanso   = !empty($descMap) ? (int)reset($descMap) : ($descLegacy ?: null);
            $descJson   = xpSerializarDescansosJson($descMap);
            $stInsPlEj->execute([$plantillaId, $nombre, $orden, $descanso, $imp, $unidad]);
            $plEjId = (int)$db->lastInsertId();

            $pesosValores = [];
            if (!empty($seriesRaw)) {
                foreach ($seriesRaw as $sIdx => $sData) {
                    $sNum  = (int)($sData['numero_serie'] ?? ($sData['numero'] ?? ($sIdx + 1)));
                    $sTipo = strtolower(trim((string)($sData['tipo_serie'] ?? ($sData['tipo'] ?? 'normal'))));
                    if (!in_array($sTipo, ['normal', 'calentamiento', 'fallo', 'drop'], true)) {
                        $sTipo = 'normal';
                    }
                    $sKg   = isset($sData['peso']) && $sData['peso'] !== '' && $sData['peso'] !== null && is_numeric($sData['peso']) ? max(0.0, min(9999.0, (float)$sData['peso'])) : null;
                    if ($imp === 'sin_peso') $sKg = null;
                    $sRepSrc = (string)($sData['reps'] ?? $reps);
                    $sRepRaw = is_numeric($sRepSrc)
                        ? (int)$sRepSrc
                        : (preg_match('/\d+/', $sRepSrc, $mRep) ? (int)$mRep[0] : 10);
                    $sRep  = max(1, min(100, $sRepRaw));
                    $sRir  = $rirOff ? null : (isset($sData['rir']) && $sData['rir'] !== '' && $sData['rir'] !== null && is_numeric($sData['rir']) ? max(0, min(5, (int)$sData['rir'])) : $rirVal);
                    $sDesc = isset($descMap[$sNum]) ? (int)$descMap[$sNum] : null;
                    $stInsPlS->execute([$plEjId, $sNum, $sTipo, $sKg, $sRep, $sRir, $sDesc]);
                    if ($sKg !== null) {
                        $pesosValores[] = $sKg;
                    }
                }
            } else {
                $pesoVal = isset($ej['peso']) && $ej['peso'] !== '' && $ej['peso'] !== null ? (float)$ej['peso'] : null;
                if ($imp === 'sin_peso') $pesoVal = null;
                $repsInt = preg_match('/\d+/', $reps, $mRep) ? max(1, min(100, (int)$mRep[0])) : 10;
                for ($s = 1; $s <= $series; $s++) {
                    $sDesc = isset($descMap[$s]) ? (int)$descMap[$s] : null;
                    $stInsPlS->execute([$plEjId, $s, 'normal', $pesoVal, $repsInt, $rirVal, $sDesc]);
                    if ($pesoVal !== null) {
                        $pesosValores[] = $pesoVal;
                    }
                }
            }

            // Generar descripción fiel y precisa de las cargas de todas las series
            if ($imp === 'sin_peso' || $unidad === 'ninguna') {
                $desc = 'Sin peso';
            } else if (!empty($pesosValores)) {
                $unicos = array_unique($pesosValores);
                $uniSuffix = ($unidad === 'placas') ? 'placas' : ($unidad === 'lbs' ? 'lbs' : 'kg');
                if (count($unicos) === 1) {
                    $desc = "{$pesosValores[0]} {$uniSuffix}";
                } else {
                    $desc = implode('-', $pesosValores) . " {$uniSuffix}";
                }
            } else {
                $desc = !empty($ej['descripcion']) ? trim((string)$ej['descripcion']) : '';
            }

            if ($eid > 0) {
                $grupoUpd = inferirGrupoMuscularProgreso($nombre);
                $stUp->execute([$nombre, $series, $reps, $rirVal, $descJson, $orden, $imp, $unidad, $desc, $grupoUpd, $eid, $rutinaId]);
            } else {
                $cat = CatalogoService::obtenerMetaPorNombre($db, $nombre, (int)$entId);

                $grupo = $cat['grupo_muscular'] ?? inferirGrupoMuscularProgreso($nombre);
                $equip = $cat['equipamiento'] ?? inferirEquipamientoProgreso($nombre, $imp);
                $imgPath = $cat['imagen_path'] ?? null;
                $imgDemoPath = $cat['imagen_demo_path'] ?? null;

                if (!$cat) {
                    asegurarEjercicioEnCatalogo($db, $nombre, $grupo, $imp, $unidad, $equip, (int)$entId);
                }

                $stIns->execute([
                    $rutinaId, $nombre, $series, $reps, $rirVal, $descJson, $orden,
                    $imp, $unidad, $desc, $grupo, $imgPath, $imgDemoPath
                ]);
            }
            $orden++;
        }

        $db->commit();
        $fechaReq = trim((string)($payload['fecha'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaReq)) {
            $fechaReq = date('Y-m-d');
        }
        $detalleActualizado = obtenerDetalleDia($db, (int)$rutinaRow['cliente_id'], $fechaReq, 'entrenador', false, $rutinaId);
        $detalleActualizado['cliente_id'] = (int)$rutinaRow['cliente_id'];
        $detalleActualizado['dias_programados'] = entObtenerDiasProgramados($db, (int)$rutinaRow['cliente_id']);
        jsonOut(true, 'Rutina actualizada correctamente.', ['detalle' => $detalleActualizado]);
    } catch (\Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('[entApiActualizarRutinaCompleta] Error: ' . $e->getMessage());
        jsonOut(false, 'Error interno al actualizar la rutina.', [], 500);
    }
    }

/*─────────────────────────────────────────────────────────────
  API: IMPORTADOR HISTORIAL IA (delega en ImportadorService SSOT)
─────────────────────────────────────────────────────────────*/
function entApiImportarHistorialAnalizar(): void {
    $db    = getDB();
    $entId = (int)($_SESSION['user_id'] ?? 0);
    ImportadorService::analizar($db, $entId);
}

function entApiImportarHistorialGuardar(): void {
    $db    = getDB();
    $entId = (int)($_SESSION['user_id'] ?? 0);
    ImportadorService::guardar($db, $entId);
}

/*─────────────────────────────────────────────────────────────
  API / ACCIÓN: DESCARGAR COPIA DE SEGURIDAD (.SQL.GZ)
  POST /entrenador/descargar-respaldo-db
─────────────────────────────────────────────────────────────*/
function entDescargarRespaldoDb(): void {
    csrfCheck();

    $rol   = $_SESSION['rol'] ?? '';
    $entId = (int)($_SESSION['user_id'] ?? 0);
    if ($rol !== 'entrenador' || $entId <= 0) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'msg' => 'Acceso denegado.']);
        exit;
    }

    try {
        $db = getDB();
        $filename = 'atlas_fit_mis_atletas_' . date('Y-m-d_His') . '.sql.gz';
        BackupService::descargarRespaldoEntrenador($db, $entId, $filename);
    } catch (\Throwable $e) {
        error_log('[entDescargarRespaldoDb] ' . $e->getMessage());
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'  => false,
            'msg' => 'Error interno al generar la copia de seguridad.'
        ]);
        exit;
    }
}

/*─────────────────────────────────────────────────────────────
  EXPORTACIÓN DE ATLETA A EXCEL NATIVO (.XLSX)
  GET /entrenador/exportar-atleta-excel?cliente_id=X&tipo=Y
─────────────────────────────────────────────────────────────*/
function entExportarAtletaExcel(): void {
    $rol = $_SESSION['rol'] ?? '';
    if ($rol !== 'entrenador' && $rol !== 'admin') {
        http_response_code(403);
        exit('Acceso denegado. Se requieren permisos de entrenador.');
    }

    $db = getDB();
    $entId = (int)($_SESSION['user_id'] ?? 0);
    $clienteId = (int)($_GET['cliente_id'] ?? 0);

    if ($clienteId <= 0) {
        http_response_code(400);
        exit('ID de atleta no válido');
    }

    // Verificar que el atleta existe y pertenece a este entrenador
    $stAtl = $db->prepare("
        SELECT c.id, c.peso_kg, c.altura_cm, c.objetivo, u.nombre, u.email
        FROM clientes c
        JOIN usuarios u ON c.usuario_id = u.id
        WHERE c.id = ? AND c.entrenador_id = ?
    ");
    $stAtl->execute([$clienteId, $entId]);
    $atleta = $stAtl->fetch(PDO::FETCH_ASSOC);

    if (!$atleta) {
        http_response_code(404);
        exit('Atleta no encontrado');
    }

    // 1. Consultar historial de series
    $stSeries = $db->prepare("
        SELECT ss.fecha,
               COALESCE(ss.rutina_nombre, r.descripcion, 'Entrenamiento') AS rutina_nombre,
               COALESCE(ss.ejercicio_nombre, e.nombre, 'Ejercicio') AS ejercicio_nombre,
               ss.numero_serie,
               ss.reps_realizadas,
               ss.peso_usado,
               COALESCE(ss.unidad_carga, 'kg') AS unidad_carga,
               ss.tipo_implemento,
               ss.tipo_serie,
               COALESCE(e.rir, 2) AS rir,
               COALESCE(e.orden, 1) AS ejercicio_orden,
               COALESCE(e.nota_biomecanica, e.descripcion, '') AS notas
        FROM sesion_series ss
        LEFT JOIN rutinas r ON ss.rutina_id = r.id
        LEFT JOIN ejercicios e ON ss.ejercicio_id = e.id
        WHERE ss.cliente_id = ?
        ORDER BY ss.fecha ASC, ss.rutina_id ASC, COALESCE(e.orden, 1) ASC, ss.numero_serie ASC
    ");
    $stSeries->execute([$clienteId]);
    $seriesRows = $stSeries->fetchAll(PDO::FETCH_ASSOC);

    // Fallback a sesiones clásicas si sesion_series está vacía
    if (empty($seriesRows)) {
        $stClasicas = $db->prepare("
            SELECT s.fecha,
                   'Sesión Registrada' AS rutina_nombre,
                   e.nombre AS ejercicio_nombre,
                   1 AS numero_serie,
                   s.reps_realizadas,
                   s.peso_usado,
                   'kg' AS unidad_carga,
                   'barra' AS tipo_implemento,
                   'efectiva' AS tipo_serie,
                   COALESCE(e.rir, 2) AS rir,
                   COALESCE(e.orden, 1) AS ejercicio_orden,
                   COALESCE(e.nota_biomecanica, e.descripcion, '') AS notas
            FROM sesiones s
            JOIN ejercicios e ON s.ejercicio_id = e.id
            WHERE s.cliente_id = ? AND s.completado = 1
            ORDER BY s.fecha ASC, s.id ASC
        ");
        $stClasicas->execute([$clienteId]);
        $seriesRows = $stClasicas->fetchAll(PDO::FETCH_ASSOC);
    }

    // 2. Consultar historial de peso corporal
    $stPesos = $db->prepare("SELECT fecha, peso_kg, tipo FROM peso_historial WHERE cliente_id = ? ORDER BY fecha ASC, id ASC");
    $stPesos->execute([$clienteId]);
    $pesosRows = $stPesos->fetchAll(PDO::FETCH_ASSOC);

    $pesosPorFecha = [];
    foreach ($pesosRows as $pw) {
        $pesosPorFecha[$pw['fecha']] = (float)$pw['peso_kg'];
    }

    $diasMap = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

    // 3. Agrupar series en semanas lunes para la cuadrícula del Macrociclo
    $semanas = [];
    foreach ($seriesRows as $s) {
        $fecha = $s['fecha'];
        $dt = new DateTimeImmutable($fecha);
        $dow = (int)$dt->format('N');
        $monday = $dt->modify('-' . ($dow - 1) . ' days')->format('Y-m-d');

        if (!isset($semanas[$monday])) {
            $pesoSemana = null;
            for ($d = 0; $d <= 6; $d++) {
                $checkD = $dt->modify('-' . ($dow - 1) . ' days +' . $d . ' days')->format('Y-m-d');
                if (isset($pesosPorFecha[$checkD])) {
                    $pesoSemana = $pesosPorFecha[$checkD];
                    break;
                }
            }
            if ($pesoSemana === null && !empty($pesosPorFecha)) {
                foreach ($pesosPorFecha as $pF => $pV) {
                    if ($pF <= $monday) $pesoSemana = $pV;
                }
                if ($pesoSemana === null) $pesoSemana = reset($pesosPorFecha);
            }

            $semanas[$monday] = [
                'fecha_lunes' => $monday,
                'peso_corporal' => $pesoSemana,
                'sesiones' => []
            ];
        }

        $cleanRutina = trim(preg_replace('/^Rutina activa importada\s*\((.*?)\)$/i', '$1', $s['rutina_nombre']));
        $sesKey = $fecha . '_' . $cleanRutina;
        if (!isset($semanas[$monday]['sesiones'][$sesKey])) {
            $semanas[$monday]['sesiones'][$sesKey] = [
                'fecha' => $fecha,
                'dia_nombre' => $diasMap[$dow] ?? 'Día',
                'rutina_nombre' => $cleanRutina,
                'ejercicios' => []
            ];
        }

        $ejName = $s['ejercicio_nombre'];
        if (!isset($semanas[$monday]['sesiones'][$sesKey]['ejercicios'][$ejName])) {
            $semanas[$monday]['sesiones'][$sesKey]['ejercicios'][$ejName] = [
                'nombre' => $ejName,
                'tipo_implemento' => $s['tipo_implemento'],
                'unidad_carga' => $s['unidad_carga'],
                'rir' => $s['rir'],
                'series' => []
            ];
        }

        $semanas[$monday]['sesiones'][$sesKey]['ejercicios'][$ejName]['series'][] = [
            'num' => (int)$s['numero_serie'],
            'reps' => $s['reps_realizadas'],
            'peso' => $s['peso_usado']
        ];
    }

    // 4. Agregar la semana activa planificada al final para permitir anotación continua en Excel
    $stRutinas = $db->prepare("
        SELECT r.id, r.descripcion, r.dias_semana
        FROM rutinas r
        WHERE r.cliente_id = ?
          AND r.estado = 'en_progreso'
          AND (r.es_modificacion IS NULL OR r.es_modificacion = 0 OR r.estado_modificacion = 'aprobada')
        ORDER BY r.id ASC
    ");
    $stRutinas->execute([$clienteId]);
    $rutinasActivas = $stRutinas->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($rutinasActivas)) {
        $lastMonday = !empty($semanas) ? array_key_last($semanas) : date('Y-m-d', strtotime('monday this week'));
        $nextMondayDt = (new DateTimeImmutable($lastMonday))->modify('+7 days');
        $nextMonday = $nextMondayDt->format('Y-m-d');

        $semanaPlan = [
            'fecha_lunes' => $nextMonday,
            'peso_corporal' => !empty($atleta['peso_kg']) ? (float)$atleta['peso_kg'] : null,
            'sesiones' => []
        ];

        // Zero N+1: precargar todos los ejercicios de las rutinas activas en 1 sola consulta
        $raIds = array_values(array_unique(array_filter(array_map(static fn($r) => (int)$r['id'], $rutinasActivas))));
        $ejPorRutActiva = [];
        if (!empty($raIds)) {
            $phRa = implode(',', array_fill(0, count($raIds), '?'));
            $stEj = $db->prepare("
                SELECT e.rutina_id, e.nombre, e.series, e.repeticiones, e.rir, e.tipo_implemento, e.unidad_carga
                FROM ejercicios e
                WHERE e.rutina_id IN ($phRa)
                ORDER BY e.rutina_id ASC, e.orden ASC
            ");
            $stEj->execute($raIds);
            foreach ($stEj->fetchAll(PDO::FETCH_ASSOC) as $ejRow) {
                $ejPorRutActiva[(int)$ejRow['rutina_id']][] = $ejRow;
            }
        }

        foreach ($rutinasActivas as $ra) {
            $cleanDesc = trim(preg_replace('/^Rutina activa importada\s*\((.*?)\)$/i', '$1', $ra['descripcion']));
            $diasArr = array_values(array_filter(array_map('intval', explode(',', (string)$ra['dias_semana'])), static fn($d) => $d >= 1 && $d <= 7));
            if (empty($diasArr)) {
                $diasArr = [1];
            }
            $ejList = $ejPorRutActiva[(int)$ra['id']] ?? [];

            foreach ($diasArr as $diaNum) {
                $diaNom = $diasMap[$diaNum] ?? 'Lunes';
                $sesDate = $nextMondayDt->modify('+' . ($diaNum - 1) . ' days')->format('Y-m-d');
                $sesKey = $sesDate . '_' . $cleanDesc;
                $semanaPlan['sesiones'][$sesKey] = [
                    'fecha' => $sesDate,
                    'dia_nombre' => $diaNom,
                    'rutina_nombre' => $cleanDesc,
                    'ejercicios' => []
                ];

                foreach ($ejList as $ej) {
                    $eName = $ej['nombre'];
                    $semanaPlan['sesiones'][$sesKey]['ejercicios'][$eName] = [
                        'nombre' => $eName,
                        'tipo_implemento' => $ej['tipo_implemento'],
                        'unidad_carga' => $ej['unidad_carga'],
                        'rir' => $ej['rir'],
                        'series_plan' => (int)($ej['series'] ?: 3),
                        'reps_plan' => (string)($ej['repeticiones'] ?: '10'),
                        'series' => []
                    ];
                }
            }
        }

        $semanas[$nextMonday] = $semanaPlan;
    }

    // 5. Construir Hoja 1: Macrociclo (Cuadrícula Bento UI)
    $gridRows = [];
    $colWidths = [0 => 4];

    for ($day = 0; $day < 7; $day++) {
        $base = 1 + ($day * 14);
        $colWidths[$base] = 34;      // Ejercicios
        $colWidths[$base + 1] = 3;   // Spacer
        $colWidths[$base + 2] = 8;   // Series
        $colWidths[$base + 3] = 3;   // Spacer
        $colWidths[$base + 4] = 14;  // Repeticiones
        $colWidths[$base + 5] = 3;   // Spacer
        $colWidths[$base + 6] = 16;  // Peso
        $colWidths[$base + 7] = 3;   // Spacer
        $colWidths[$base + 8] = 8;   // RIR
        $colWidths[$base + 9] = 3;   // Spacer
        $colWidths[$base + 10] = 12; // Descanso
        $colWidths[$base + 11] = 3;  // Spacer
        $colWidths[$base + 12] = 3;  // Spacer
        $colWidths[$base + 13] = 3;  // Spacer
    }

    $curRow = 1;
    foreach ($semanas as $semKey => $semData) {
        $rowSemana = $curRow;
        $fechaLunesDt = new DateTimeImmutable($semData['fecha_lunes']);
        $semanaTitle = 'Semana ' . $fechaLunesDt->format('d/m/Y');
        $pesoTitle = 'Peso corporal: ' . ($semData['peso_corporal'] !== null ? $semData['peso_corporal'] . 'kg' : '-');

        // Fila 1: Semana y Peso corporal
        $gridRows[$rowSemana] = [
            'ht' => 24,
            'cells' => [
                1 => ['val' => $semanaTitle, 'style' => 3, 'type' => 's'],
                4 => ['val' => $pesoTitle, 'style' => 4, 'type' => 's'],
            ]
        ];

        // Fila 2: Cabeceras de Día / Rutina
        $rowDias = $curRow + 1;
        $gridRows[$rowDias] = ['ht' => 22, 'cells' => []];

        // Fila 3: Subcabeceras
        $rowSub = $curRow + 2;
        $gridRows[$rowSub] = ['ht' => 20, 'cells' => []];

        $sesiones = array_values($semData['sesiones']);
        $maxEjerciciosEnSemana = 0;

        foreach ($sesiones as $sIdx => $ses) {
            $cStart = 1 + ($sIdx * 14);
            $headerDia = $ses['rutina_nombre'] . ' (' . $ses['dia_nombre'] . ')';

            $gridRows[$rowDias]['cells'][$cStart] = ['val' => $headerDia, 'style' => 5, 'type' => 's'];

            $gridRows[$rowSub]['cells'][$cStart]      = ['val' => 'Ejercicios', 'style' => 6, 'type' => 's'];
            $gridRows[$rowSub]['cells'][$cStart + 2]  = ['val' => 'Series', 'style' => 6, 'type' => 's'];
            $gridRows[$rowSub]['cells'][$cStart + 4]  = ['val' => 'Repeticiones', 'style' => 6, 'type' => 's'];
            $gridRows[$rowSub]['cells'][$cStart + 6]  = ['val' => 'Peso', 'style' => 6, 'type' => 's'];
            $gridRows[$rowSub]['cells'][$cStart + 8]  = ['val' => 'RIR', 'style' => 6, 'type' => 's'];
            $gridRows[$rowSub]['cells'][$cStart + 10] = ['val' => 'Descanso', 'style' => 6, 'type' => 's'];

            $ejCount = count($ses['ejercicios']);
            if ($ejCount > $maxEjerciciosEnSemana) {
                $maxEjerciciosEnSemana = $ejCount;
            }
        }

        // Filas de ejercicios
        $startRowEj = $curRow + 3;
        for ($ejIdx = 0; $ejIdx < $maxEjerciciosEnSemana; $ejIdx++) {
            $rEj = $startRowEj + $ejIdx;
            if (!isset($gridRows[$rEj])) {
                $gridRows[$rEj] = ['ht' => 19, 'cells' => []];
            }

            foreach ($sesiones as $sIdx => $ses) {
                $cStart = 1 + ($sIdx * 14);
                $ejList = array_values($ses['ejercicios']);
                if (isset($ejList[$ejIdx])) {
                    $ej = $ejList[$ejIdx];
                    $numSeries = !empty($ej['series']) ? count($ej['series']) : ($ej['series_plan'] ?? 3);

                    // Reps
                    if (!empty($ej['series'])) {
                        $repsArr = array_map(fn($sr) => (string)$sr['reps'], $ej['series']);
                        $repsUniq = array_unique($repsArr);
                        $repsStr = (count($repsUniq) === 1) ? reset($repsUniq) : implode(', ', $repsArr);
                    } else {
                        $repsStr = $ej['reps_plan'] ?? '10';
                    }

                    // Carga / Peso
                    $unidad = $ej['unidad_carga'] ?? 'kg';
                    if ($unidad === 'ninguna' || ($ej['tipo_implemento'] ?? '') === 'sin_peso') {
                        $pesoStr = 'Sin peso';
                    } elseif (!empty($ej['series'])) {
                        $pesosArr = array_map(fn($sr) => (float)$sr['peso'], $ej['series']);
                        $pesosUniq = array_unique($pesosArr);
                        if (count($pesosUniq) === 1) {
                            $pesoStr = reset($pesosUniq) . $unidad;
                        } else {
                            $pesoStr = implode('-', $pesosArr) . $unidad;
                        }
                        if (($ej['tipo_implemento'] ?? '') === 'mancuerna') {
                            $pesoStr .= ' c/u';
                        }
                    } else {
                        $pesoStr = '';
                    }

                    $rirStr = isset($ej['rir']) && $ej['rir'] !== '' ? (string)$ej['rir'] : '2';
                    $descansoStr = '120s';

                    $gridRows[$rEj]['cells'][$cStart]      = ['val' => $ej['nombre'], 'style' => 7, 'type' => 's'];
                    $gridRows[$rEj]['cells'][$cStart + 2]  = ['val' => $numSeries, 'style' => 8, 'type' => 'n'];
                    $gridRows[$rEj]['cells'][$cStart + 4]  = ['val' => $repsStr, 'style' => 8, 'type' => 's'];
                    $gridRows[$rEj]['cells'][$cStart + 6]  = ['val' => $pesoStr, 'style' => 8, 'type' => 's'];
                    $gridRows[$rEj]['cells'][$cStart + 8]  = ['val' => $rirStr, 'style' => 8, 'type' => 's'];
                    $gridRows[$rEj]['cells'][$cStart + 10] = ['val' => $descansoStr, 'style' => 8, 'type' => 's'];
                }
            }
        }

        $curRow = $startRowEj + max(1, $maxEjerciciosEnSemana) + 1;
    }

    $sheets = [];

    // Hoja 1: Macrociclo
    $sheets['Macrociclo'] = [
        'type'       => 'grid',
        'grid'       => $gridRows,
        'col_widths' => $colWidths
    ];

    // Hoja 2: Historial de Pesos
    $formattedPesos = [];
    $pesoAnterior = null;
    foreach ($pesosRows as $p) {
        $pesoActual = (float)$p['peso_kg'];
        $diffTxt = '-';
        if ($pesoAnterior !== null) {
            $diff = round($pesoActual - $pesoAnterior, 2);
            $diffTxt = ($diff > 0 ? '+' : '') . $diff . ' kg';
        }
        $pesoAnterior = $pesoActual;

        $formattedPesos[] = [
            $p['fecha'] ?? '',
            $pesoActual,
            $diffTxt,
            ucfirst($p['tipo'] ?? 'manual')
        ];
    }
    if (empty($formattedPesos) && !empty($atleta['peso_kg'])) {
        $formattedPesos[] = [
            date('Y-m-d'),
            (float)$atleta['peso_kg'],
            '-',
            'Perfil Inicial'
        ];
    }
    $sheets['Historial de Pesos'] = [
        'headers' => ['Fecha', 'Peso Corporal (kg)', 'Variación vs Anterior', 'Origen Registro'],
        'rows'    => array_reverse($formattedPesos)
    ];

    // Hoja 3: Base de Datos Plana
    $headersSeries = ['Fecha', 'Sesión / Día', 'Ejercicio', 'Serie #', 'Reps Realizadas', 'Carga (kg/lb)', 'Unidad', 'Tipo Serie', 'RIR', 'Notas'];
    $formattedSeries = [];
    foreach ($seriesRows as $s) {
        $formattedSeries[] = [
            $s['fecha'] ?? '',
            $s['rutina_nombre'] ?? '',
            $s['ejercicio_nombre'] ?? '',
            (int)($s['numero_serie'] ?? 1),
            (int)($s['reps_realizadas'] ?? 0),
            (float)($s['peso_usado'] ?? 0),
            $s['unidad_carga'] ?? 'kg',
            $s['tipo_serie'] ?? 'efectiva',
            $s['rir'] ?? '',
            $s['notas'] ?? ''
        ];
    }
    $sheets['Base de Datos Plana'] = [
        'headers' => $headersSeries,
        'rows'    => array_reverse($formattedSeries)
    ];

    $sanitizedNombre = preg_replace('/[^a-zA-Z0-9_\-]/', '_', strtolower($atleta['nombre']));
    $filename = 'xprod_macrociclo_' . $sanitizedNombre . '_' . date('Y-m-d') . '.xlsx';

    ExcelExportService::descargarXlsx($filename, $sheets);
}

/*─────────────────────────────────────────────────────────────
  API: MEDIDAS ANATÓMICAS Y BIOMECÁNICAS DEL ATLETA
─────────────────────────────────────────────────────────────*/

/**
 * Obtiene el listado histórico de medidas corporales y datos del atleta
 * GET /entrenador/api-cliente-medidas?cliente_id=X
 */
function entApiClienteMedidas(): void {
    requireRole('entrenador');
    $db = getDB();
    $entId = (int)$_SESSION['user_id'];
    $clienteId = (int)($_GET['cliente_id'] ?? 0);

    if ($clienteId <= 0) {
        jsonOut(false, 'ID de atleta no válido.', [], 400);
    }

    $stAtl = $db->prepare("
        SELECT c.id, c.peso_kg, c.altura_cm, COALESCE(c.genero, 'masculino') AS genero, u.nombre
        FROM clientes c
        JOIN usuarios u ON c.usuario_id = u.id
        WHERE c.id = ? AND c.entrenador_id = ?
    ");
    $stAtl->execute([$clienteId, $entId]);
    $atleta = $stAtl->fetch(PDO::FETCH_ASSOC);

    if (!$atleta) {
        jsonOut(false, 'Atleta no encontrado.', [], 404);
    }

    $stM = $db->prepare("
        SELECT *
        FROM cliente_medidas
        WHERE cliente_id = ?
        ORDER BY fecha DESC, id DESC
    ");
    $stM->execute([$clienteId]);
    $medidas = $stM->fetchAll(PDO::FETCH_ASSOC);

    jsonOut(true, 'Medidas cargadas correctamente.', [
        'atleta'  => $atleta,
        'medidas' => $medidas
    ]);
}

/**
 * Guarda o actualiza un registro de medidas anatómicas para una fecha
 * POST /entrenador/api-guardar-cliente-medidas
 */
function entApiGuardarClienteMedidas(): void {
    requireRole('entrenador');
    csrfCheck();
    header('Content-Type: application/json; charset=utf-8');

    $db = getDB();
    $entId = (int)$_SESSION['user_id'];
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true) ?: $_POST;

    $clienteId = (int)($data['cliente_id'] ?? 0);
    $fecha = trim((string)($data['fecha'] ?? date('Y-m-d')));
    $etiqueta = trim((string)($data['etiqueta'] ?? ''));

    if ($clienteId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        jsonOut(false, 'Cliente o fecha inválidos.', [], 400);
    }

    $stChk = $db->prepare("SELECT id FROM clientes WHERE id = ? AND entrenador_id = ?");
    $stChk->execute([$clienteId, $entId]);
    if (!$stChk->fetch()) {
        jsonOut(false, 'No autorizado.', [], 403);
    }

    $toNum = function($val, float $maxVal = 400.0) {
        if ($val === null || $val === '') return null;
        $clean = str_replace(',', '.', trim((string)$val));
        if (!is_numeric($clean)) return null;
        $num = round((float)$clean, 1);
        return ($num > 0 && $num <= $maxVal) ? $num : null;
    };

    $bicepsDer   = $toNum($data['biceps_der'] ?? $data['biceps_der_cm'] ?? null);
    $bicepsIzq   = $toNum($data['biceps_izq'] ?? $data['biceps_izq_cm'] ?? null);
    $pecho       = $toNum($data['pecho'] ?? $data['pecho_cm'] ?? null);
    $hombros     = $toNum($data['hombros'] ?? $data['hombros_cm'] ?? null);
    $abdomen     = $toNum($data['abdomen'] ?? $data['abdomen_cm'] ?? null);
    $gluteo      = $toNum($data['gluteo'] ?? $data['gluteo_cm'] ?? null);
    $cuadDer     = $toNum($data['cuadriceps_der'] ?? $data['cuadriceps_der_cm'] ?? null);
    $cuadIzq     = $toNum($data['cuadriceps_izq'] ?? $data['cuadriceps_izq_cm'] ?? null);
    $pantDer     = $toNum($data['pantorrilla_der'] ?? $data['pantorrilla_der_cm'] ?? null);
    $pantIzq     = $toNum($data['pantorrilla_izq'] ?? $data['pantorrilla_izq_cm'] ?? null);

    $alturaCm    = $toNum($data['altura_cm'] ?? null);
    $cuello      = $toNum($data['longitud_cuello'] ?? null);
    $clavicula   = $toNum($data['anchura_clavicular'] ?? null);
    $tronco      = $toNum($data['longitud_tronco'] ?? null);
    $codoHombro  = $toNum($data['longitud_codo_hombro'] ?? null);
    $munecaCodo  = $toNum($data['longitud_muneca_codo'] ?? null);
    $alcance     = $toNum($data['longitud_alcance'] ?? null);
    $rodillaCad  = $toNum($data['longitud_rodilla_cadera'] ?? null);
    $tobilloRod  = $toNum($data['longitud_tobillo_rodilla'] ?? null);
    $notas       = trim((string)($data['notas'] ?? ''));

    try {
        $db->beginTransaction();
        $stUpsert = $db->prepare("
            INSERT INTO cliente_medidas
            (cliente_id, fecha, etiqueta, biceps_der, biceps_izq, pecho, hombros, abdomen, gluteo,
             cuadriceps_der, cuadriceps_izq, pantorrilla_der, pantorrilla_izq, altura_cm,
             longitud_cuello, anchura_clavicular, longitud_tronco, longitud_codo_hombro,
             longitud_muneca_codo, longitud_alcance, longitud_rodilla_cadera, longitud_tobillo_rodilla, notas)
            VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?,
             ?, ?, ?, ?, ?,
             ?, ?, ?, ?,
             ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
             etiqueta = VALUES(etiqueta),
             biceps_der = VALUES(biceps_der),
             biceps_izq = VALUES(biceps_izq),
             pecho = VALUES(pecho),
             hombros = VALUES(hombros),
             abdomen = VALUES(abdomen),
             gluteo = VALUES(gluteo),
             cuadriceps_der = VALUES(cuadriceps_der),
             cuadriceps_izq = VALUES(cuadriceps_izq),
             pantorrilla_der = VALUES(pantorrilla_der),
             pantorrilla_izq = VALUES(pantorrilla_izq),
             altura_cm = VALUES(altura_cm),
             longitud_cuello = VALUES(longitud_cuello),
             anchura_clavicular = VALUES(anchura_clavicular),
             longitud_tronco = VALUES(longitud_tronco),
             longitud_codo_hombro = VALUES(longitud_codo_hombro),
             longitud_muneca_codo = VALUES(longitud_muneca_codo),
             longitud_alcance = VALUES(longitud_alcance),
             longitud_rodilla_cadera = VALUES(longitud_rodilla_cadera),
             longitud_tobillo_rodilla = VALUES(longitud_tobillo_rodilla),
             notas = VALUES(notas)
        ");
        $stUpsert->execute([
            $clienteId, $fecha, $etiqueta ?: null, $bicepsDer, $bicepsIzq, $pecho, $hombros, $abdomen, $gluteo,
            $cuadDer, $cuadIzq, $pantDer, $pantIzq, $alturaCm,
            $cuello, $clavicula, $tronco, $codoHombro,
            $munecaCodo, $alcance, $rodillaCad, $tobilloRod, $notas ?: null
        ]);

        if ($alturaCm !== null && $alturaCm > 0) {
            $db->prepare("UPDATE clientes SET altura_cm = ? WHERE id = ?")->execute([$alturaCm, $clienteId]);
        }

        $db->commit();

        $stSaved = $db->prepare("SELECT * FROM cliente_medidas WHERE cliente_id = ? AND fecha = ? LIMIT 1");
        $stSaved->execute([$clienteId, $fecha]);
        $medidasGuardadas = $stSaved->fetch(PDO::FETCH_ASSOC) ?: null;

        jsonOut(true, 'Medidas corporales guardadas con éxito.', [
            'fecha'      => $fecha,
            'cliente_id' => $clienteId,
            'medidas'    => $medidasGuardadas
        ]);
    } catch (\Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('[entApiGuardarClienteMedidas] Error: ' . $e->getMessage());
        jsonOut(false, 'Error interno al guardar las medidas corporales.', [], 500);
    }
}

/**
 * Cambia el género del atleta (masculino/femenino) para alternar silueta anatómica
 * POST /entrenador/api-cambiar-genero-cliente
 */
function entApiCambiarGeneroCliente(): void {
    requireRole('entrenador');
    csrfCheck();
    header('Content-Type: application/json; charset=utf-8');

    $db = getDB();
    $entId = (int)$_SESSION['user_id'];
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true) ?: $_POST;

    $clienteId = (int)($data['cliente_id'] ?? 0);
    $genero = strtolower(trim((string)($data['genero'] ?? 'masculino')));

    if (!in_array($genero, ['masculino', 'femenino'], true)) {
        jsonOut(false, 'Género inválido.', [], 400);
    }

    $stChk = $db->prepare("SELECT id FROM clientes WHERE id = ? AND entrenador_id = ?");
    $stChk->execute([$clienteId, $entId]);
    if (!$stChk->fetch()) {
        jsonOut(false, 'No autorizado.', [], 403);
    }

    $db->prepare("UPDATE clientes SET genero = ? WHERE id = ?")->execute([$genero, $clienteId]);
    jsonOut(true, 'Género actualizado correctamente.', ['genero' => $genero]);
}
