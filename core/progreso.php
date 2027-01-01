<?php
// core/progreso.php – Consultas y consolidación unificada de progreso y récords

/**
 * Normaliza texto a minúsculas sin tildes para comparaciones deterministas.
 */
function normalizarTextoProgreso(string $texto): string {
    return strtr(
        mb_strtolower(trim($texto), 'UTF-8'),
        ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u',
         'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u']
    );
}

/**
 * Evalúa si un ejercicio pertenece al grupo muscular consultado (por grupo_muscular en BD o por nombre).
 */
function coincideGrupoMuscularProgreso(string $nombreEjercicio, ?string $grupoMuscularBD, string $grupoBuscado): bool {
    $normGrupo = normalizarTextoProgreso($grupoBuscado);
    $normNom   = normalizarTextoProgreso($nombreEjercicio);
    $normBD    = normalizarTextoProgreso((string)$grupoMuscularBD);

    if ($normBD !== '' && $normBD === $normGrupo) {
        return true;
    }

    // Evitar falsos positivos: "curl femoral" o "curl acostado" es femoral/isquio, no bíceps
    if ($normGrupo === 'biceps' && (str_contains($normNom, 'femoral') || str_contains($normNom, 'isquio') || str_contains($normNom, 'tumbado') || str_contains($normNom, 'acostado'))) {
        return false;
    }

    $keywords = match($normGrupo) {
        'pecho'                   => ['pecho', 'pectoral', 'banca', 'apertura', 'cruce', 'pullover', 'flexion', 'lagartija', 'push up', 'pushup', 'press plano', 'press inclinado', 'press declinado', 'pec deck'],
        'hombro', 'hombros'       => ['hombro', 'deltoid', 'militar', 'elevacion lateral', 'elevaciones laterales', 'elevacion frontal', 'pajaro', 'face pull', 'arnold', 'encogimiento', 'posterior', 'vuelo', 'press hombro'],
        'biceps'                  => ['bicep', 'curl', 'martillo', 'predicador', 'concentrado'],
        'triceps'                 => ['tricep', 'frances', 'fondo', 'patada de tricep', 'kickback', 'copa', 'pushdown', 'extension en polea', 'extensiones en polea', 'extension de tricep', 'press cerrado'],
        'antebrazos', 'antebrazo' => ['antebrazo', 'muneca', 'braquial', 'braquiorradial', 'prono', 'supino', 'pinza', 'farmer'],
        'espalda'                 => ['espalda', 'dorsal', 'remo', 'jalon', 'dominada', 'pulldown', 'pull down', 'lumbar', 'hiperextension', 'romboid', 'serrucho', 't-bar'],
        'abdomen'                 => ['abdomen', 'abdominal', 'crunch', 'plancha', 'core', 'oblicuo', 'rueda', 'leg raise', 'elevacion de piernas'],
        'cuadriceps'              => ['cuadric', 'sentadilla', 'prensa', 'extension de pierna', 'extension de rodilla', 'extension de cuadriceps', 'zancada', 'estocada', 'hack', 'bulgara', 'sissy'],
        'femoral'                 => ['femoral', 'isquio', 'curl tumbado', 'curl sentado', 'curl acostado', 'buenos dias', 'peso muerto', 'rumano', 'romanian', 'deadlift'],
        'gluteos', 'gluteo'       => ['glute', 'hip thrust', 'puente', 'patada de gluteo', 'patada gluteo', 'abduccion'],
        'isquiotibiales'          => ['isquio', 'femoral', 'peso muerto', 'rumano', 'romanian', 'deadlift', 'nordic', 'curl tumbado', 'curl sentado'],
        'gemelos', 'gemelo'       => ['gemelo', 'pantorrilla', 'soleo', 'gastrocnemio', 'talon', 'calf'],
        'abductores', 'abductor'  => ['abductor', 'aductor', 'aduccion', 'abduccion', 'copenhagen'],
        default                   => [$normGrupo]
    };

    foreach ($keywords as $kw) {
        if ($kw !== '' && (str_contains($normBD, $kw) || str_contains($normNom, $kw))) {
            return true;
        }
    }

    return false;
}

/**
 * Obtiene los ejercicios con series completadas para un cliente filtrados por grupo muscular.
 * Compatible con ONLY_FULL_GROUP_BY (TiDB Cloud / MySQL 8) y libre de colisiones de colación.
 */
function obtenerProgresoEjercicios(PDO $db, int $clienteId, string $grupo): array {
    $st = $db->prepare(
        "SELECT 
            MAX(COALESCE(e.id, ss.ejercicio_id)) AS id,
            COALESCE(ss.ejercicio_nombre, e.nombre) AS nombre,
            MAX(COALESCE(NULLIF(TRIM(e.grupo_muscular), ''), ec.grupo_muscular, ce.grupo_muscular)) AS grupo_muscular,
            COUNT(ss.id) AS total_series_registradas,
            MAX(ss.fecha) AS ultima_fecha
         FROM sesion_series ss
         LEFT JOIN ejercicios e ON ss.ejercicio_id = e.id
         LEFT JOIN (
             SELECT LOWER(TRIM(nombre)) AS nom_key, MAX(grupo_muscular) AS grupo_muscular
             FROM ejercicios_catalogo GROUP BY LOWER(TRIM(nombre))
         ) ec ON ec.nom_key = LOWER(TRIM(COALESCE(ss.ejercicio_nombre, e.nombre)))
         LEFT JOIN (
             SELECT LOWER(TRIM(nombre)) AS nom_key, MAX(grupo_muscular) AS grupo_muscular
             FROM catalogo_ejercicios WHERE COALESCE(oculto, 0) = 0 GROUP BY LOWER(TRIM(nombre))
         ) ce ON ce.nom_key = LOWER(TRIM(COALESCE(ss.ejercicio_nombre, e.nombre)))
         WHERE ss.cliente_id = ? 
           AND ss.completado = 1
         GROUP BY COALESCE(ss.ejercicio_nombre, e.nombre)
         ORDER BY total_series_registradas DESC, nombre ASC"
    );
    $st->execute([$clienteId]);
    $todos = $st->fetchAll(PDO::FETCH_ASSOC);

    $filtrados = [];
    foreach ($todos as $row) {
        $nom = (string)($row['nombre'] ?? '');
        if ($nom === '') continue;
        if (coincideGrupoMuscularProgreso($nom, $row['grupo_muscular'] ?? null, $grupo)) {
            $filtrados[] = [
                'id'                       => (int)($row['id'] ?? 0),
                'nombre'                   => $nom,
                'total_series_registradas' => (int)($row['total_series_registradas'] ?? 0),
                'ultima_fecha'             => $row['ultima_fecha'],
            ];
        }
    }

    return $filtrados;
}

/**
 * Obtiene el historial de marcas, récords máximos y podio top 3 de un ejercicio para un cliente.
 */
function obtenerProgresoHistorial(PDO $db, int $clienteId, string $nombreEj, int $ejId = 0): array {
    if (!empty($nombreEj)) {
        $st = $db->prepare(
            "SELECT 
                ss.id, ss.fecha,
                DATE_FORMAT(ss.fecha, '%d %b') AS fecha_formateada,
                DATE_FORMAT(ss.fecha, '%d %b %Y') AS fecha_completa,
                ss.numero_serie, ss.reps_realizadas, ss.peso_usado, ss.unidad_carga, ss.kg_real, ss.tipo_serie
             FROM sesion_series ss
             LEFT JOIN ejercicios e ON ss.ejercicio_id = e.id
             WHERE ss.cliente_id = ?
               AND ss.completado = 1
               AND (ss.ejercicio_nombre = ? OR e.nombre = ?)
             ORDER BY ss.fecha ASC, ss.numero_serie ASC, ss.id ASC"
        );
        $st->execute([$clienteId, $nombreEj, $nombreEj]);
    } else {
        $st = $db->prepare(
            "SELECT 
                ss.id, ss.fecha,
                DATE_FORMAT(ss.fecha, '%d %b') AS fecha_formateada,
                DATE_FORMAT(ss.fecha, '%d %b %Y') AS fecha_completa,
                ss.numero_serie, ss.reps_realizadas, ss.peso_usado, ss.unidad_carga, ss.kg_real, ss.tipo_serie
             FROM sesion_series ss
             WHERE ss.cliente_id = ?
               AND ss.completado = 1
               AND ss.ejercicio_id = ?
             ORDER BY ss.fecha ASC, ss.numero_serie ASC, ss.id ASC"
        );
        $st->execute([$clienteId, $ejId]);
    }

    $todasSeries = $st->fetchAll(PDO::FETCH_ASSOC);

    if (empty($todasSeries)) {
        return [
            'ok'              => true,
            'ejercicio'       => $nombreEj,
            'resumen_records' => null,
            'barras_pesos'    => [],
            'top3_sesiones'   => [],
            'historial'       => []
        ];
    }

    // 1. Agrupar por sesión (fecha) para aislar la Carga Máxima de Trabajo (Top Set) de cada día
    $porSesion = [];
    $recordMaxPeso = null;
    $recordMayorReps = null;

    foreach ($todasSeries as $s) {
        $f      = $s['fecha'];
        $pFloat = (float)($s['peso_usado'] ?? 0);
        $reps   = (int)($s['reps_realizadas'] ?? 0);

        $uSerie = trim((string)($s['unidad_carga'] ?? 'kg')) ?: 'kg';
        $kgComp = (isset($s['kg_real']) && $s['kg_real'] !== null && (float)$s['kg_real'] > 0)
            ? (float)$s['kg_real']
            : (strtolower($uSerie) === 'lbs' ? round($pFloat / 2.20462, 2) : $pFloat);

        if (!isset($porSesion[$f])) {
            $porSesion[$f] = [
                'fecha'            => $f,
                'fecha_formateada' => $s['fecha_formateada'],
                'fecha_completa'   => $s['fecha_completa'],
                'peso_max'         => $pFloat,
                'kg_real_max'      => $kgComp,
                'reps_en_max'      => $reps,
                'unidad_carga'     => $uSerie,
                'series_count'     => 1,
                'series'           => [$s]
            ];
        } else {
            $porSesion[$f]['series_count']++;
            $porSesion[$f]['series'][] = $s;
            if ($kgComp > $porSesion[$f]['kg_real_max']) {
                $porSesion[$f]['peso_max']     = $pFloat;
                $porSesion[$f]['kg_real_max']  = $kgComp;
                $porSesion[$f]['reps_en_max']  = $reps;
                $porSesion[$f]['unidad_carga'] = $uSerie;
            } elseif ($kgComp === $porSesion[$f]['kg_real_max'] && $reps > $porSesion[$f]['reps_en_max']) {
                $porSesion[$f]['reps_en_max']  = $reps;
                $porSesion[$f]['unidad_carga'] = $uSerie;
            }
        }

        // Récord de peso máximo absoluto de todos los tiempos (comparación normalizada a kg_real)
        if ($recordMaxPeso === null || $kgComp > (float)$recordMaxPeso['kg_real'] || ($kgComp === (float)$recordMaxPeso['kg_real'] && $reps > (int)$recordMaxPeso['reps'])) {
            $recordMaxPeso = [
                'peso'      => $pFloat,
                'kg_real'   => $kgComp,
                'reps'      => $reps,
                'unidad'    => $uSerie,
                'fecha'     => $s['fecha'],
                'fecha_fmt' => $s['fecha_formateada']
            ];
        }

        // Récord de mayor repeticiones en cualquier serie
        if ($recordMayorReps === null || $reps > (int)$recordMayorReps['reps'] || ($reps === (int)$recordMayorReps['reps'] && $kgComp > (float)$recordMayorReps['kg_real'])) {
            $recordMayorReps = [
                'peso'      => $pFloat,
                'kg_real'   => $kgComp,
                'reps'      => $reps,
                'unidad'    => $uSerie,
                'fecha'     => $s['fecha'],
                'fecha_fmt' => $s['fecha_formateada']
            ];
        }
    }

    // 2. Consolidar las barras de cargas máximas alcanzadas globalmente
    $barrasPorPeso = [];
    foreach ($todasSeries as $s) {
        if (($s['tipo_serie'] ?? '') === 'calentamiento') continue;
        $p = (float)($s['peso_usado'] ?? 0);
        $r = (int)($s['reps_realizadas'] ?? 0);
        $u = strtolower(trim((string)($s['unidad_carga'] ?? 'kg'))) ?: 'kg';
        $k = $p . '_' . $u;

        $uLabel = match(strtolower($u)) {
            'lbs', 'lb' => 'lbs',
            'placas', 'placa' => ($p == 1 ? 'placa' : 'placas'),
            'ninguna' => '',
            default => 'kg'
        };
        $pesoLabel = $p > 0 ? (rtrim(rtrim(number_format($p, 1, '.', ''), '0'), '.') . ($uLabel ? ' ' . $uLabel : '')) : ($u === 'ninguna' ? 'Sin peso' : 'Corporal');

        if (!isset($barrasPorPeso[$k])) {
            $barrasPorPeso[$k] = [
                'peso'           => $p,
                'unidad'         => $u,
                'peso_label'     => $pesoLabel,
                'reps_max'       => $r,
                'sesiones_count' => 1,
                'fecha_label'    => $s['fecha_formateada'],
                'fecha_iso'      => $s['fecha']
            ];
        } else {
            if ($r > $barrasPorPeso[$k]['reps_max']) {
                $barrasPorPeso[$k]['reps_max']    = $r;
                $barrasPorPeso[$k]['fecha_label'] = $s['fecha_formateada'];
                $barrasPorPeso[$k]['fecha_iso']   = $s['fecha'];
                $barrasPorPeso[$k]['peso_label']  = $pesoLabel;
                $barrasPorPeso[$k]['unidad']      = $u;
            }
            $barrasPorPeso[$k]['sesiones_count']++;
        }
    }
    ksort($barrasPorPeso, SORT_NUMERIC);
    $barrasPesos = array_values($barrasPorPeso);

    // 3. Top 3 mejores sesiones históricas (Orden: mayor carga real, mayores reps, fecha más reciente)
    $sesionesArray = array_values($porSesion);
    usort($sesionesArray, function($a, $b) {
        $ka = (float)($a['kg_real_max'] ?? $a['peso_max']);
        $kb = (float)($b['kg_real_max'] ?? $b['peso_max']);
        if ($kb != $ka) {
            return ($kb > $ka) ? 1 : -1;
        }
        if ($b['reps_en_max'] != $a['reps_en_max']) {
            return ($b['reps_en_max'] > $a['reps_en_max']) ? 1 : -1;
        }
        return strcmp($b['fecha'], $a['fecha']);
    });
    $top3Sesiones = array_slice($sesionesArray, 0, 3);

    // Estructurar barras por cada una de las 3 versiones de sesión
    foreach ($top3Sesiones as &$ses) {
        $pMax = (float)$ses['peso_max'];
        $uSes = trim((string)($ses['unidad_carga'] ?? 'kg')) ?: 'kg';
        $umbral = $pMax > 0 ? ($pMax * 0.75) : 0;
        $barrasSes = [];
        foreach ($ses['series'] as $s) {
            $p = (float)($s['peso_usado'] ?? 0);
            $r = (int)($s['reps_realizadas'] ?? 0);
            $uS = trim((string)($s['unidad_carga'] ?? $uSes)) ?: $uSes;
            if (($s['tipo_serie'] ?? '') === 'calentamiento') continue;
            if ($pMax > 0 && $p < $umbral) continue;

            $k = $p . '_' . strtolower($uS);
            $unitSuffix = ($uS === 'lbs') ? ' lbs' : (($uS === 'placas') ? ($p == 1 ? ' placa' : ' placas') : (($uS === 'ninguna') ? '' : ' kg'));
            $pLbl = $p > 0 ? (rtrim(rtrim(number_format($p, 1, '.', ''), '0'), '.') . $unitSuffix) : ($uS === 'ninguna' ? 'Sin peso' : 'Corporal');

            if (!isset($barrasSes[$k])) {
                $barrasSes[$k] = [
                    'peso'        => $p,
                    'unidad'      => $uS,
                    'peso_label'  => $pLbl,
                    'reps_max'    => $r,
                    'fecha_label' => $s['fecha_formateada'] ?? $ses['fecha_formateada'],
                    'fecha_iso'   => $s['fecha'] ?? $ses['fecha']
                ];
            } else {
                if ($r > $barrasSes[$k]['reps_max']) {
                    $barrasSes[$k]['reps_max']    = $r;
                    $barrasSes[$k]['fecha_label'] = $s['fecha_formateada'] ?? $ses['fecha_formateada'];
                    $barrasSes[$k]['fecha_iso']   = $s['fecha'] ?? $ses['fecha'];
                }
            }
        }
        if (empty($barrasSes)) {
            $unitSuffixMax = ($uSes === 'lbs') ? ' lbs' : (($uSes === 'placas') ? ($pMax == 1 ? ' placa' : ' placas') : (($uSes === 'ninguna') ? '' : ' kg'));
            $pLblMax = $pMax > 0 ? (rtrim(rtrim(number_format($pMax, 1, '.', ''), '0'), '.') . $unitSuffixMax) : ($uSes === 'ninguna' ? 'Sin peso' : 'Corporal');
            $barrasSes[] = [
                'peso'        => $pMax,
                'unidad'      => $uSes,
                'peso_label'  => $pLblMax,
                'reps_max'    => $ses['reps_en_max'],
                'fecha_label' => $ses['fecha_formateada'],
                'fecha_iso'   => $ses['fecha']
            ];
        }
        ksort($barrasSes, SORT_NUMERIC);
        $ses['barras'] = array_values($barrasSes);
        unset($ses['series']);
    }
    unset($ses);

    return [
        'ok'              => true,
        'ejercicio'       => $nombreEj,
        'resumen_records' => [
            'peso_maximo' => $recordMaxPeso,
            'mayor_reps'  => $recordMayorReps,
        ],
        'barras_pesos'    => $barrasPesos,
        'top3_sesiones'   => $top3Sesiones,
        'historial'       => []
    ];
}

/**
 * Obtiene las fechas con al menos 1 serie completada para un cliente en un mes (±7 días ventana).
 */
function obtenerFechasEntrenadasMes(PDO $db, int $clienteId, int $ano, int $mes): array {
    $fechaIniMes = sprintf('%04d-%02d-01', $ano, $mes);
    $fechaFinMes = date('Y-m-t', strtotime($fechaIniMes));

    $st = $db->prepare(
        "SELECT DISTINCT fecha FROM sesion_series
          WHERE cliente_id = ? AND completado = 1 AND fecha BETWEEN ? AND ?"
    );
    $st->execute([
        $clienteId,
        date('Y-m-d', strtotime($fechaIniMes . ' -7 days')),
        date('Y-m-d', strtotime($fechaFinMes . ' +7 days')),
    ]);
    return $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
}

/**
 * Obtiene las fechas donde la rutina quedó incompleta en el mes (±7 días ventana).
 */
function obtenerFechasIncompletasMes(PDO $db, int $clienteId, int $ano, int $mes): array {
    $fechaIniMes = sprintf('%04d-%02d-01', $ano, $mes);
    $fechaFinMes = date('Y-m-t', strtotime($fechaIniMes));
    $dIni = date('Y-m-d', strtotime($fechaIniMes . ' -7 days'));
    $dFin = date('Y-m-d', strtotime($fechaFinMes . ' +7 days'));
    $hoy = date('Y-m-d');

    // 1. Sesiones de asistencia marcadas 'incompleta' o 'iniciada' en el pasado
    $stAsis = $db->prepare(
        "SELECT DISTINCT DATE(COALESCE(inicio_en, fin_en)) AS f
         FROM sesiones_asistencia
         WHERE cliente_id = ? 
           AND ((estado = 'incompleta') OR (estado = 'iniciada' AND DATE(inicio_en) < ?))
           AND (DATE(inicio_en) BETWEEN ? AND ? OR DATE(fin_en) BETWEEN ? AND ?)"
    );
    $stAsis->execute([$clienteId, $hoy, $dIni, $dFin, $dIni, $dFin]);
    $fechasInc = $stAsis->fetchAll(PDO::FETCH_COLUMN) ?: [];

    // 2. Fechas con series guardadas en el pasado donde las series hechas son menores a las planificadas
    $stSeries = $db->prepare(
        "SELECT ss.fecha, ss.rutina_id, COUNT(*) as series_hechas,
                COALESCE((SELECT SUM(e.series) FROM ejercicios e WHERE e.rutina_id = ss.rutina_id), 0) as series_plan
         FROM sesion_series ss
         WHERE ss.cliente_id = ? AND ss.completado = 1 AND ss.fecha < ? AND ss.fecha BETWEEN ? AND ?
         GROUP BY ss.fecha, ss.rutina_id"
    );
    $stSeries->execute([$clienteId, $hoy, $dIni, $dFin]);
    foreach ($stSeries->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $f = (string)$row['fecha'];
        $hechas = (int)$row['series_hechas'];
        $plan = (int)$row['series_plan'];
        if ($plan > 0 && $hechas < $plan) {
            $fechasInc[] = $f;
        }
    }

    return array_values(array_unique($fechasInc));
}

/**
 * Mapa día ISO (1=Lun…7=Dom) → rutina programada vigente del atleta.
 */
function obtenerRutinasProgramadasPorDia(PDO $db, int $clienteId): array {
    $st = $db->prepare(
        "SELECT r.id, r.dias_semana, 
                COALESCE(NULLIF(TRIM(r.titulo), ''), NULLIF(TRIM(r.zona_muscular), ''), 
                         NULLIF(LEFT(TRIM(r.descripcion), 60), ''), CONCAT('Rutina #', r.id)) AS nombre
           FROM rutinas r
          WHERE r.cliente_id = ? AND r.estado = 'en_progreso'
            AND (r.es_modificacion IS NULL OR r.es_modificacion = 0 OR r.estado_modificacion = 'aprobada')
          ORDER BY r.creado_en DESC, r.id DESC"
    );
    $st->execute([$clienteId]);

    $mapa = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        foreach (explode(',', (string)$r['dias_semana']) as $d) {
            $d = (int)trim($d);
            if ($d >= 1 && $d <= 7 && !isset($mapa[$d])) {
                $mapa[$d] = ['id' => (int)$r['id'], 'nombre' => (string)$r['nombre']];
            }
        }
    }
    return $mapa;
}

/**
 * Retorna el estado semanal (1=Lunes .. 7=Domingo) para un atleta individual.
 */
function obtenerEstadoDiasSemanaAtleta(PDO $db, int $clienteId): array {
    $batch = obtenerEstadoDiasSemanaAtletasBatch($db, [$clienteId]);
    return $batch[$clienteId] ?? [];
}

/**
 * Retorna el estado semanal para múltiples atletas en un único lote (Zero N+1).
 * 
 * Lógica de color:
 * - 'verde': día con rutina activa asignada.
 * - 'azul': día de descanso (por defecto 6 y 7, o según clientes.dias_entrenamiento).
 * - 'rojo': día de entrenamiento que aún no tiene rutina asignada (falta programar).
 */
function obtenerEstadoDiasSemanaAtletasBatch(PDO $db, array $clienteIds): array {
    $clienteIds = array_values(array_filter(array_unique(array_map('intval', $clienteIds))));
    if (empty($clienteIds)) return [];

    $inPlaceholders = implode(',', array_fill(0, count($clienteIds), '?'));

    // 1. Todas las rutinas activas de estos clientes
    $stRut = $db->prepare(
        "SELECT r.id, r.cliente_id, r.dias_semana,
                COALESCE(NULLIF(TRIM(r.titulo), ''), NULLIF(TRIM(r.zona_muscular), ''), 
                         NULLIF(LEFT(TRIM(r.descripcion), 60), ''), CONCAT('Rutina #', r.id)) AS nombre
         FROM rutinas r
         WHERE r.cliente_id IN ($inPlaceholders)
           AND r.estado IN ('en_progreso', 'pendiente')
           AND (r.es_modificacion IS NULL OR r.es_modificacion = 0 OR r.estado_modificacion = 'aprobada')
         ORDER BY r.creado_en DESC, r.id DESC"
    );
    $stRut->execute($clienteIds);
    $rutinas = $stRut->fetchAll(PDO::FETCH_ASSOC);

    $mapasRutinas = [];
    foreach ($rutinas as $r) {
        $cid = (int)$r['cliente_id'];
        $diasArr = explode(',', (string)$r['dias_semana']);
        foreach ($diasArr as $dStr) {
            $d = (int)trim($dStr);
            if ($d >= 1 && $d <= 7 && !isset($mapasRutinas[$cid][$d])) {
                $mapasRutinas[$cid][$d] = [
                    'id'     => (int)$r['id'],
                    'nombre' => (string)$r['nombre']
                ];
            }
        }
    }

    // 2. Configuración de clientes (dias_entrenamiento)
    $stCli = $db->prepare("SELECT id, dias_entrenamiento FROM clientes WHERE id IN ($inPlaceholders)");
    $stCli->execute($clienteIds);
    $configs = [];
    foreach ($stCli->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $cid = (int)$row['id'];
        $val = $row['dias_entrenamiento'];
        if ($val !== false && $val !== null && trim((string)$val) !== '') {
            $configs[$cid] = array_filter(array_map('intval', explode(',', (string)$val)));
        } else {
            $configs[$cid] = null;
        }
    }

    $diasMeta = [
        1 => ['letra' => 'L', 'nombre' => 'Lunes'],
        2 => ['letra' => 'M', 'nombre' => 'Martes'],
        3 => ['letra' => 'X', 'nombre' => 'Miércoles'],
        4 => ['letra' => 'J', 'nombre' => 'Jueves'],
        5 => ['letra' => 'V', 'nombre' => 'Viernes'],
        6 => ['letra' => 'S', 'nombre' => 'Sábado'],
        7 => ['letra' => 'D', 'nombre' => 'Domingo'],
    ];

    $resultadoFinal = [];
    foreach ($clienteIds as $cid) {
        $mapaRut = $mapasRutinas[$cid] ?? [];
        $diasConfig = $configs[$cid] ?? null;

        $semana = [];
        for ($d = 1; $d <= 7; $d++) {
            $tieneRutina = isset($mapaRut[$d]);

            if ($diasConfig !== null) {
                $esDescanso = !in_array($d, $diasConfig, true);
            } else {
                $esDescanso = ($d === 6 || $d === 7);
            }

            if ($tieneRutina) {
                $color = 'verde';
                $estado = 'asignada';
                $rutId = $mapaRut[$d]['id'];
                $rutNom = $mapaRut[$d]['nombre'];
            } elseif ($esDescanso) {
                $color = 'azul';
                $estado = 'descanso';
                $rutId = null;
                $rutNom = null;
            } else {
                $color = 'rojo';
                $estado = 'falta';
                $rutId = null;
                $rutNom = null;
            }

            $semana[$d] = [
                'dia'           => $d,
                'letra'         => $diasMeta[$d]['letra'],
                'nombre'        => $diasMeta[$d]['nombre'],
                'color'         => $color,
                'estado'        => $estado,
                'rutina_id'     => $rutId,
                'rutina_nombre' => $rutNom,
            ];
        }
        $resultadoFinal[$cid] = $semana;
    }

    return $resultadoFinal;
}


/**
 * Deduce o normaliza el grupo muscular si no está asignado o viene vacío.
 */
function inferirGrupoMuscularProgreso(string $nombre, ?string $grupoActual = null): string {
    if ($grupoActual !== null && trim($grupoActual) !== '') {
        return trim($grupoActual);
    }
    $n = strtr(mb_strtolower($nombre, 'UTF-8'), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
    if (str_contains($n, 'militar') || str_contains($n, 'hombro') || str_contains($n, 'vuelo') || str_contains($n, 'pajaro') || str_contains($n, 'lateral') || str_contains($n, 'arnold') || str_contains($n, 'frontal') || str_contains($n, 'posterior') || str_contains($n, 'deltoid')) {
        return 'Hombros';
    }
    if (str_contains($n, 'pecho') || str_contains($n, 'banca') || str_contains($n, 'pectoral') || str_contains($n, 'apertura') || str_contains($n, 'cruce de polea') || str_contains($n, 'pullover') || str_contains($n, 'flexion') || str_contains($n, 'flexiones') || str_contains($n, 'lagartija') || str_contains($n, 'push up') || str_contains($n, 'pushup')) {
        return 'Pecho';
    }
    if (str_contains($n, 'espalda') || str_contains($n, 'remo') || str_contains($n, 'jalon') || str_contains($n, 'dominada') || str_contains($n, 'dorsal') || str_contains($n, 'pulldown') || str_contains($n, 't-bar') || str_contains($n, 'serrucho')) {
        return 'Espalda';
    }
    if (str_contains($n, 'cuadric') || str_contains($n, 'sentadilla') || str_contains($n, 'prensa') || str_contains($n, 'hack') || str_contains($n, 'zancada') || str_contains($n, 'estocada') || str_contains($n, 'bulgara') || str_contains($n, 'extension de rodilla') || str_contains($n, 'sissy')) {
        return 'Cuádriceps';
    }
    if (str_contains($n, 'femoral') || str_contains($n, 'isquio') || str_contains($n, 'peso muerto') || str_contains($n, 'rumano') || str_contains($n, 'hip thrust') || str_contains($n, 'gluteo') || str_contains($n, 'patada de gluteo')) {
        return 'Femoral / Glúteos';
    }
    if (str_contains($n, 'bicep') || str_contains($n, 'curl') || str_contains($n, 'martillo') || str_contains($n, 'predicador') || str_contains($n, 'concentrado')) {
        return 'Bíceps';
    }
    if (str_contains($n, 'tricep') || str_contains($n, 'frances') || str_contains($n, 'copa') || str_contains($n, 'fondos') || str_contains($n, 'extension en polea') || str_contains($n, 'extensiones en polea') || str_contains($n, 'pushdown') || str_contains($n, 'patada de tricep')) {
        return 'Tríceps';
    }
    if (str_contains($n, 'abdomen') || str_contains($n, 'crunch') || str_contains($n, 'plancha') || str_contains($n, 'core') || str_contains($n, 'elevacion de piernas') || str_contains($n, 'rueda')) {
        return 'Abdominales';
    }
    if (str_contains($n, 'gemelo') || str_contains($n, 'pantorrilla') || str_contains($n, 'soleo') || str_contains($n, 'talones')) {
        return 'Pantorrillas';
    }
    if (str_contains($n, 'antebrazo') || str_contains($n, 'muneca') || str_contains($n, 'braquial') || str_contains($n, 'braquiorradial')) {
        return 'Antebrazos';
    }
    return 'General';
}

/**
 * Deduce equipamiento si no está presente en el catálogo o viene con default.
 */
function inferirEquipamientoProgreso(string $nombre, ?string $equipActual = null): ?string {
    $n = strtr(mb_strtolower($nombre, 'UTF-8'), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
    // Prioridad por nombre explícito sobre default
    if (str_contains($n, 'mancuerna')) return 'Mancuernas';
    if (str_contains($n, 'polea'))      return 'Polea';
    if (str_contains($n, 'maquina'))    return 'Máquina';
    if (str_contains($n, 'peso corporal') || str_contains($n, 'sin peso') || str_contains($n, 'calistenia') || str_contains($n, 'flexion') || str_contains($n, 'flexiones') || str_contains($n, 'dominada') || str_contains($n, 'fondos') || str_contains($n, 'plancha') || str_contains($n, 'crunch')) {
        return 'Peso Corporal';
    }

    if ($equipActual !== null && trim($equipActual) !== '') {
        $eqLower = strtolower(trim($equipActual));
        if ($eqLower === 'mancuerna' || $eqLower === 'mancuernas') return 'Mancuernas';
        if ($eqLower === 'polea' || $eqLower === 'polea_maquina') return 'Polea';
        if ($eqLower === 'sin_peso' || $eqLower === 'peso_corporal') return 'Peso Corporal';
        if ($eqLower === 'barra') return 'Barra';
        return ucfirst(trim($equipActual));
    }

    if (str_contains($n, 'press militar') || str_contains($n, 'press banca') || str_contains($n, 'press inclinado') || str_contains($n, 'sentadilla') || str_contains($n, 'peso muerto')) return 'Barra';
    if (str_contains($n, 'vuelos') || str_contains($n, 'aperturas') || str_contains($n, 'pajaros')) return 'Mancuernas';
    if (str_contains($n, 'prensa') || str_contains($n, 'hack') || str_contains($n, 'extension de rodilla') || str_contains($n, 'femoral') || str_contains($n, 'abductor')) return 'Máquina';
    return 'Barra';
}

/**
 * Auto-registro limpio y seguro de ejercicios en catalogo_ejercicios.
 * Si se indica $entrenadorId > 0, crea el ejercicio en el catálogo privado de ese entrenador.
 */
function asegurarEjercicioEnCatalogo(PDO $db, string $nombre, ?string $grupo = null, ?string $imp = null, ?string $uni = null, ?string $equip = null, ?int $entrenadorId = null): int {
    CatalogoService::asegurarColumnasScope($db);
    $cleanNom = trim($nombre);
    if ($cleanNom === '') return 0;

    $cleanNom = preg_replace('/^paerturas\b/iu', 'Aperturas', $cleanNom);
    $cleanNom = preg_replace('/\s*\(m\s*=\s*con\s*mancuernas\)/iu', ' con Mancuernas', $cleanNom);
    $cleanNom = preg_replace('/\s+/', ' ', $cleanNom);
    $cleanNom = mb_convert_case($cleanNom, MB_CASE_TITLE, 'UTF-8');

    $entScope = ($entrenadorId !== null && $entrenadorId > 0) ? $entrenadorId : null;
    $existente = CatalogoService::obtenerMetaPorNombre($db, $cleanNom, $entScope);
    if ($existente) {
        return (int)$existente['id'];
    }

    if (!$grupo || $grupo === '' || $grupo === 'General' || $grupo === 'Sin grupo') {
        $n = mb_strtolower($cleanNom, 'UTF-8');
        if (str_contains($n, 'gluteo') || str_contains($n, 'glúteo') || str_contains($n, 'hip thrust') || str_contains($n, 'hip trust') || str_contains($n, 'patada de gluteo')) {
            $grupo = 'glúteos';
        } elseif (str_contains($n, 'femoral') || str_contains($n, 'isquio') || str_contains($n, 'deadlift') || str_contains($n, 'sldl') || str_contains($n, 'peso muerto') || str_contains($n, 'rumano') || str_contains($n, 'romanian')) {
            $grupo = 'femoral';
        } elseif (str_contains($n, 'sentadilla') || str_contains($n, 'squat') || str_contains($n, 'prensa') || str_contains($n, 'hack') || str_contains($n, 'cuadriceps') || str_contains($n, 'cuádriceps') || str_contains($n, 'zancada') || str_contains($n, 'búlgara') || str_contains($n, 'bulgara') || str_contains($n, 'tijera')) {
            $grupo = 'cuádriceps';
        } elseif (str_contains($n, 'gemelo') || str_contains($n, 'pantorrilla') || str_contains($n, 'talon') || str_contains($n, 'talón')) {
            $grupo = 'gemelos';
        } elseif (str_contains($n, 'abductor') || str_contains($n, 'abduccion') || str_contains($n, 'abducción') || str_contains($n, 'aductor') || str_contains($n, 'aduccion') || str_contains($n, 'cadera')) {
            $grupo = 'abductores';
        } elseif (str_contains($n, 'abdomen') || str_contains($n, 'oblicuo') || str_contains($n, 'crunch') || str_contains($n, 'plancha') || str_contains($n, 'core')) {
            $grupo = 'abdomen';
        } elseif (str_contains($n, 'espalda') || str_contains($n, 'remo') || str_contains($n, 'jalon') || str_contains($n, 'jalón') || str_contains($n, 'dominada') || str_contains($n, 'pulldown') || str_contains($n, 'dorsal')) {
            $grupo = 'espalda';
        } elseif (str_contains($n, 'pecho') || str_contains($n, 'banca') || str_contains($n, 'peck deck') || str_contains($n, 'apertura') || str_contains($n, 'paertura') || str_contains($n, 'cruce')) {
            $grupo = 'pecho';
        } elseif (str_contains($n, 'hombro') || str_contains($n, 'militar') || str_contains($n, 'lateral') || str_contains($n, 'posterior') || str_contains($n, 'pájaro') || str_contains($n, 'pajaro') || str_contains($n, 'press francés mancuernas')) {
            $grupo = 'hombros';
        } elseif (str_contains($n, 'triceps') || str_contains($n, 'tríceps') || str_contains($n, 'francés') || str_contains($n, 'frances') || str_contains($n, 'fondos') || str_contains($n, 'copa')) {
            $grupo = 'tríceps';
        } elseif (str_contains($n, 'biceps') || str_contains($n, 'bíceps') || str_contains($n, 'curl') || str_contains($n, 'predicador') || str_contains($n, 'bayesian')) {
            $grupo = 'bíceps';
        } elseif (str_contains($n, 'antebrazo') || str_contains($n, 'muñeca') || str_contains($n, 'wrist')) {
            $grupo = 'antebrazos';
        } else {
            $grupo = 'pecho';
        }
    }

    if (!$imp || !in_array($imp, ['mancuerna', 'barra', 'polea_maquina', 'sin_peso'], true)) {
        $n = mb_strtolower($cleanNom, 'UTF-8');
        if (str_contains($n, 'mancuerna') || str_contains($n, 'db')) $imp = 'mancuerna';
        elseif (str_contains($n, 'barra') || str_contains($n, 'libre') || str_contains($n, 'peso muerto') || str_contains($n, 'press banca')) $imp = 'barra';
        elseif (str_contains($n, 'corporal') || str_contains($n, 'calistenia') || str_contains($n, 'plancha') || str_contains($n, 'dominada')) $imp = 'sin_peso';
        else $imp = 'polea_maquina';
    }

    if (!$uni || !in_array($uni, ['kg', 'lbs', 'placas', 'ninguna'], true)) {
        $uni = ($imp === 'sin_peso') ? 'ninguna' : 'kg';
    }

    if (!$equip || $equip === '') {
        $equip = inferirEquipamientoProgreso($cleanNom, $imp);
    }

    static $catMapCache = null;
    if ($catMapCache === null) {
        $stCats = $db->query("SELECT id, grupo, nombre FROM categorias_musculares");
        $catMapCache = [];
        while ($cr = $stCats->fetch(PDO::FETCH_ASSOC)) {
            $catMapCache[mb_strtolower($cr['nombre'], 'UTF-8')] = (int)$cr['id'];
            $catMapCache[mb_strtolower($cr['grupo'], 'UTF-8')] = (int)$cr['id'];
        }
    }
    $catId = $catMapCache[mb_strtolower($grupo, 'UTF-8')] ?? 9;

    $esPublico = ($entScope === null) ? 1 : 0;
    $stIns = $db->prepare(
        "INSERT INTO catalogo_ejercicios 
         (nombre, grupo_muscular, categoria_id, tipo_implemento, unidad_carga, equipamiento, nota_default, es_publico, entrenador_id, origen_global_id, oculto)
         VALUES (?, ?, ?, ?, ?, ?, '', ?, ?, NULL, 0)"
    );
    $stIns->execute([$cleanNom, $grupo, $catId, $imp, $uni, $equip, $esPublico, $entScope]);
    return (int)$db->lastInsertId();
}

/**
 * Series completadas REALES de un día, agrupadas por ejercicio.
 */
function obtenerHistorialDia(PDO $db, int $clienteId, string $fecha): array {
    ensureRoutineRestAndRirSchema($db);
    $st = $db->prepare(
        "SELECT ss.ejercicio_id, ss.numero_serie, ss.tipo_serie, ss.reps_realizadas, ss.rir_realizado, ss.peso_usado,
                ss.unidad_carga, ss.tipo_implemento, ss.kg_real, ss.peso_por_lado,
                e.series AS ej_series_total, e.rir AS ej_rir, e.descansos_json AS ej_descansos_json,
                COALESCE(ss.ejercicio_nombre, e.nombre) AS ejercicio_nombre,
                COALESCE(
                    NULLIF(TRIM(e.grupo_muscular), ''),
                    (SELECT COALESCE(cm.nombre, c.grupo_muscular) 
                       FROM catalogo_ejercicios c 
                       LEFT JOIN categorias_musculares cm ON cm.id = c.categoria_id 
                      WHERE LOWER(TRIM(c.nombre)) = LOWER(TRIM(COALESCE(ss.ejercicio_nombre, e.nombre))) 
                        AND COALESCE(c.oculto, 0) = 0
                        AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL)
                        AND (c.grupo_muscular IS NOT NULL OR cm.nombre IS NOT NULL) 
                      ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC
                      LIMIT 1)
                ) AS grupo_muscular,
                COALESCE(ss.rutina_id, e.rutina_id) AS rutina_id,
                COALESCE(ss.rutina_nombre, r.descripcion, CONCAT('Rutina #', r.id)) AS rutina_nombre,
                COALESCE(ss.equipamiento,
                         (SELECT c.equipamiento FROM catalogo_ejercicios c
                           WHERE LOWER(TRIM(c.nombre)) = LOWER(TRIM(COALESCE(ss.ejercicio_nombre, e.nombre)))
                             AND COALESCE(c.oculto, 0) = 0
                             AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL)
                             AND c.equipamiento IS NOT NULL
                           ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC
                           LIMIT 1)) AS equipamiento,
                COALESCE(e.imagen_path,
                         (SELECT c.imagen_path FROM catalogo_ejercicios c
                           WHERE LOWER(TRIM(c.nombre)) = LOWER(TRIM(COALESCE(ss.ejercicio_nombre, e.nombre)))
                             AND COALESCE(c.oculto, 0) = 0
                             AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL)
                           ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC LIMIT 1)) AS imagen_path,
                COALESCE(e.imagen_demo_path,
                         (SELECT c.imagen_demo_path FROM catalogo_ejercicios c
                           WHERE LOWER(TRIM(c.nombre)) = LOWER(TRIM(COALESCE(ss.ejercicio_nombre, e.nombre)))
                             AND COALESCE(c.oculto, 0) = 0
                             AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL)
                           ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC LIMIT 1)) AS imagen_demo_path,
                COALESCE(e.video_url,
                         (SELECT c.video_url FROM catalogo_ejercicios c
                           WHERE LOWER(TRIM(c.nombre)) = LOWER(TRIM(COALESCE(ss.ejercicio_nombre, e.nombre)))
                             AND COALESCE(c.oculto, 0) = 0
                             AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL)
                           ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC LIMIT 1)) AS video_url,
                COALESCE(e.nota_biomecanica,
                         (SELECT c.indicaciones FROM catalogo_ejercicios c
                           WHERE LOWER(TRIM(c.nombre)) = LOWER(TRIM(COALESCE(ss.ejercicio_nombre, e.nombre)))
                             AND COALESCE(c.oculto, 0) = 0
                             AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL)
                           ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC LIMIT 1)) AS indicaciones,
                COALESCE(e.configuracion_maquina,
                         (SELECT c.configuracion_maquina FROM catalogo_ejercicios c
                           WHERE LOWER(TRIM(c.nombre)) = LOWER(TRIM(COALESCE(ss.ejercicio_nombre, e.nombre)))
                             AND COALESCE(c.oculto, 0) = 0
                             AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL)
                           ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC LIMIT 1)) AS configuracion_maquina
           FROM sesion_series ss
           LEFT JOIN ejercicios e ON e.id = ss.ejercicio_id
           LEFT JOIN rutinas    r ON r.id = COALESCE(ss.rutina_id, e.rutina_id)
          WHERE ss.cliente_id = ? AND ss.fecha = ? AND ss.completado = 1
          ORDER BY COALESCE(e.orden, 255), ss.ejercicio_id, ss.numero_serie, ss.id"
    );
    $st->execute([$clienteId, $fecha]);

    $ejercicios  = [];
    $rutinas     = [];
    $totalSeries = 0;
    $volumen     = 0.0;

    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $nombre = (string)($row['ejercicio_nombre'] ?? 'Ejercicio');
        $key    = $row['ejercicio_id'] !== null ? 'id' . $row['ejercicio_id'] : 'n' . $nombre;

        if (!isset($ejercicios[$key])) {
            $ejSeriesTot = max(1, (int)($row['ej_series_total'] ?? 3));
            $descMapHist = xpNormalizarDescansosMap($row['ej_descansos_json'] ?? null, null, $ejSeriesTot);
            $ejRirRaw    = $row['ej_rir'] ?? null;
            $ejercicios[$key] = [
                'id'                    => (int)($row['ejercicio_id'] ?? 0),
                'nombre'                => $nombre,
                'grupo_muscular'        => inferirGrupoMuscularProgreso($nombre, $row['grupo_muscular']),
                'equipamiento'          => $row['equipamiento'] ?: inferirEquipamientoProgreso($nombre),
                'tipo_implemento'       => (string)($row['tipo_implemento'] ?: 'barra'),
                'unidad_carga'          => (string)($row['unidad_carga'] ?: 'kg'),
                'rir'                   => ($ejRirRaw !== null && $ejRirRaw !== '') ? (int)$ejRirRaw : null,
                'rir_desmarcado'        => ($ejRirRaw === null),
                'descanso_segundos'     => !empty($descMapHist) ? (int)reset($descMapHist) : null,
                'descansos'             => (object)$descMapHist,
                'imagen_path'           => $row['imagen_path'] ?? null,
                'imagen_demo_path'      => $row['imagen_demo_path'] ?? null,
                'video_url'             => $row['video_url'] ?? null,
                'indicaciones'          => $row['indicaciones'] ?? null,
                'configuracion_maquina' => $row['configuracion_maquina'] ?? null,
                'series'                => [],
                'series_detalle'        => [],
            ];
        }

        $reps = $row['reps_realizadas'] !== null ? (int)$row['reps_realizadas'] : null;
        $peso = $row['peso_usado']      !== null ? (float)$row['peso_usado']    : null;
        $unidad = (string)($row['unidad_carga'] ?: 'kg');

        $sItem = [
            'numero'        => (int)$row['numero_serie'],
            'tipo'          => (string)$row['tipo_serie'],
            'reps'          => $reps,
            'peso'          => $peso,
            'rir'           => ($row['rir_realizado'] !== null ? (int)$row['rir_realizado'] : ($ejercicios[$key]['rir'] ?? null)),
            'rir_realizado' => $row['rir_realizado'] !== null ? (int)$row['rir_realizado'] : null,
            'unidad'        => $unidad,
            'kg_real'       => $row['kg_real'] !== null ? (float)$row['kg_real'] : null,
            'peso_por_lado' => $row['peso_por_lado'] !== null ? (float)$row['peso_por_lado'] : null,
            'completado'    => true,
        ];

        $ejercicios[$key]['series'][] = $sItem;
        $ejercicios[$key]['series_detalle'][] = $sItem;
        $totalSeries++;

        if ($row['tipo_serie'] !== 'calentamiento' && $reps !== null) {
            $kgVol = $row['kg_real'] !== null ? (float)$row['kg_real'] : ($peso ?? 0.0);
            $volumen += $reps * $kgVol;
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

/**
 * Ejercicios asignados por el entrenador a una rutina (vista previa/planificación).
 */
function obtenerEjerciciosProgramados(PDO $db, int $rutinaId, ?int $clienteId = null, ?string $fecha = null): array {
    ensureRoutineRestAndRirSchema($db);
    $stRut = $db->prepare("SELECT plantilla_id FROM rutinas WHERE id = ?");
    $stRut->execute([$rutinaId]);
    $plantillaId = $stRut->fetchColumn();

    $seriesPorOrden = [];
    $descansoPorOrden = [];
    $descansosSeriePorOrden = [];
    if (!empty($plantillaId)) {
        $stPl = $db->prepare(
            "SELECT pe.orden, pe.descanso_segundos, ps.numero_serie, ps.tipo_serie, ps.kg_objetivo, ps.reps_objetivo, ps.rir,
                    ps.descanso_segundos AS serie_descanso_segundos
               FROM plantilla_ejercicios pe
               LEFT JOIN plantilla_series ps ON ps.plantilla_ej_id = pe.id
              WHERE pe.plantilla_id = ?
              ORDER BY pe.orden, ps.numero_serie"
        );
        $stPl->execute([(int)$plantillaId]);
        foreach ($stPl->fetchAll(PDO::FETCH_ASSOC) as $ps) {
            $ord = (int)$ps['orden'];
            if (!array_key_exists($ord, $descansoPorOrden) && $ps['descanso_segundos'] !== null) {
                $descansoPorOrden[$ord] = (int)$ps['descanso_segundos'];
            }
            if ($ps['numero_serie'] !== null) {
                $seriesPorOrden[$ord][] = $ps;
                if ($ps['serie_descanso_segundos'] !== null && (int)$ps['serie_descanso_segundos'] > 0) {
                    $descansosSeriePorOrden[$ord][(int)$ps['numero_serie']] = min(3600, (int)$ps['serie_descanso_segundos']);
                }
            }
        }
    }

    $st = $db->prepare(
        "SELECT e.id, e.rutina_id, e.nombre, e.descripcion, e.nota_biomecanica,
                COALESCE(
                    NULLIF(TRIM(e.grupo_muscular), ''),
                    (SELECT COALESCE(cm.nombre, c.grupo_muscular) 
                       FROM catalogo_ejercicios c 
                       LEFT JOIN categorias_musculares cm ON cm.id = c.categoria_id 
                      WHERE LOWER(TRIM(c.nombre)) = LOWER(TRIM(e.nombre)) 
                        AND COALESCE(c.oculto, 0) = 0
                        AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL)
                        AND (c.grupo_muscular IS NOT NULL OR cm.nombre IS NOT NULL)
                      ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC
                      LIMIT 1)
                ) AS grupo_muscular,
                e.series, e.repeticiones, e.rir, e.descansos_json, e.orden,
                e.tipo_implemento, e.unidad_carga,
                COALESCE(
                    (SELECT c.equipamiento FROM catalogo_ejercicios c
                      WHERE LOWER(TRIM(c.nombre)) = LOWER(TRIM(e.nombre))
                        AND COALESCE(c.oculto, 0) = 0
                        AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL)
                        AND c.equipamiento IS NOT NULL
                      ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC
                      LIMIT 1),
                    e.tipo_implemento
                ) AS equipamiento,
                COALESCE(e.imagen_path, (SELECT c.imagen_path FROM catalogo_ejercicios c WHERE LOWER(TRIM(c.nombre)) = LOWER(TRIM(e.nombre)) AND COALESCE(c.oculto, 0) = 0 AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL) AND c.imagen_path IS NOT NULL ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC LIMIT 1)) AS imagen_path,
                COALESCE(e.imagen_demo_path, (SELECT c.imagen_demo_path FROM catalogo_ejercicios c WHERE LOWER(TRIM(c.nombre)) = LOWER(TRIM(e.nombre)) AND COALESCE(c.oculto, 0) = 0 AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL) AND c.imagen_demo_path IS NOT NULL ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC LIMIT 1)) AS imagen_demo_path,
                COALESCE(e.video_url, (SELECT c.video_url FROM catalogo_ejercicios c WHERE LOWER(TRIM(c.nombre)) = LOWER(TRIM(e.nombre)) AND COALESCE(c.oculto, 0) = 0 AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL) AND c.video_url IS NOT NULL ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC LIMIT 1)) AS video_url,
                COALESCE(e.nota_biomecanica, (SELECT c.indicaciones FROM catalogo_ejercicios c WHERE LOWER(TRIM(c.nombre)) = LOWER(TRIM(e.nombre)) AND COALESCE(c.oculto, 0) = 0 AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL) AND c.indicaciones IS NOT NULL ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC LIMIT 1)) AS indicaciones,
                COALESCE(e.configuracion_maquina, (SELECT c.configuracion_maquina FROM catalogo_ejercicios c WHERE LOWER(TRIM(c.nombre)) = LOWER(TRIM(e.nombre)) AND COALESCE(c.oculto, 0) = 0 AND (c.entrenador_id = r.entrenador_id OR c.entrenador_id IS NULL) AND c.configuracion_maquina IS NOT NULL ORDER BY (c.entrenador_id = r.entrenador_id) DESC, c.id DESC LIMIT 1)) AS configuracion_maquina
           FROM ejercicios e
           JOIN rutinas r ON r.id = e.rutina_id
          WHERE e.rutina_id = ?
          ORDER BY e.orden, e.id"
    );
    $st->execute([$rutinaId]);

    $ejerciciosRows = $st->fetchAll(PDO::FETCH_ASSOC);

    // Pre-cargar todas las series completadas hoy en 1 sola consulta (Zero N+1)
    $completadasPorEj = [];
    if ($clienteId !== null && $fecha !== null && !empty($ejerciciosRows)) {
        $ejIds = array_values(array_unique(array_filter(array_map(static fn($r) => (int)$r['id'], $ejerciciosRows))));
        if (!empty($ejIds)) {
            $phEj = implode(',', array_fill(0, count($ejIds), '?'));
            $stSeriesHoy = $db->prepare(
                "SELECT ejercicio_id, numero_serie, reps_realizadas, rir_realizado, peso_usado, completado, tipo_serie, unidad_carga
                 FROM sesion_series
                 WHERE cliente_id = ? AND fecha = ? AND completado = 1 AND ejercicio_id IN ($phEj)"
            );
            $stSeriesHoy->execute(array_merge([$clienteId, $fecha], $ejIds));
            foreach ($stSeriesHoy->fetchAll(PDO::FETCH_ASSOC) as $sHoy) {
                $completadasPorEj[(int)$sHoy['ejercicio_id']][(int)$sHoy['numero_serie']] = $sHoy;
            }
        }
    }

    $ejercicios = [];
    foreach ($ejerciciosRows as $e) {
        $orden          = (int)($e['orden'] ?? 1);
        $numSeries      = max(1, (int)$e['series']);
        $repsBase       = !empty($e['repeticiones']) ? (string)$e['repeticiones'] : '10';
        $rirDesmarcado  = ($e['rir'] === null);
        $rirBase        = $rirDesmarcado ? null : (int)$e['rir'];

        $pesosExtra = [];
        if (!empty($e['descripcion']) && preg_match_all('/(\d+(?:\.\d+)?)/', $e['descripcion'], $allM)) {
            $pesosExtra = array_map('floatval', $allM[1]);
        }
        $pesoExtra = !empty($pesosExtra) ? $pesosExtra[0] : null;

        $seriesDetalle = [];
        $uniBase = (string)($e['unidad_carga'] ?: 'kg');
        if (!empty($seriesPorOrden[$orden])) {
            foreach ($seriesPorOrden[$orden] as $psIdx => $ps) {
                $pFromDesc = isset($pesosExtra[$psIdx]) ? $pesosExtra[$psIdx] : $pesoExtra;
                $pesoObj   = $ps['kg_objetivo'] !== null ? (float)$ps['kg_objetivo'] : $pFromDesc;
                $repsObj   = !empty($ps['reps_objetivo']) ? (string)$ps['reps_objetivo'] : $repsBase;
                $rirObj    = $rirDesmarcado ? null : ($ps['rir'] !== null ? (int)$ps['rir'] : $rirBase);
                $seriesDetalle[] = [
                    'numero'        => (int)$ps['numero_serie'],
                    'tipo'          => (string)($ps['tipo_serie'] ?: 'normal'),
                    'reps'          => $repsObj,
                    'reps_objetivo' => $repsObj,
                    'peso'          => $pesoObj,
                    'peso_objetivo' => $pesoObj,
                    'rir'           => $rirObj,
                    'rir_objetivo'  => $rirObj,
                    'rir_realizado' => null,
                    'unidad'        => $uniBase,
                ];
            }
        }

        if (empty($seriesDetalle)) {
            for ($s = 1; $s <= $numSeries; $s++) {
                $sPeso = isset($pesosExtra[$s - 1]) ? $pesosExtra[$s - 1] : (!empty($pesosExtra) ? end($pesosExtra) : null);
                $seriesDetalle[] = [
                    'numero'        => $s,
                    'tipo'          => 'normal',
                    'reps'          => $repsBase,
                    'reps_objetivo' => $repsBase,
                    'peso'          => $sPeso,
                    'peso_objetivo' => $sPeso,
                    'rir'           => $rirBase,
                    'rir_objetivo'  => $rirBase,
                    'rir_realizado' => null,
                    'unidad'        => $uniBase,
                ];
            }
        }

        // Mapear desde el lote precargado si alguna serie ya fue completada hoy
        if ($clienteId !== null && $fecha !== null) {
            $completadasHoy = $completadasPorEj[(int)$e['id']] ?? [];

            foreach ($seriesDetalle as &$sRow) {
                $sNum = (int)$sRow['numero'];
                if (isset($completadasHoy[$sNum])) {
                    $sRow['completado'] = true;
                    if ($completadasHoy[$sNum]['reps_realizadas'] !== null) {
                        $sRow['reps'] = (string)$completadasHoy[$sNum]['reps_realizadas'];
                    }
                    if ($completadasHoy[$sNum]['peso_usado'] !== null) {
                        $sRow['peso'] = (float)$completadasHoy[$sNum]['peso_usado'];
                    }
                    if (array_key_exists('rir_realizado', $completadasHoy[$sNum]) && $completadasHoy[$sNum]['rir_realizado'] !== null) {
                        $sRow['rir_realizado'] = (int)$completadasHoy[$sNum]['rir_realizado'];
                        if (!$rirDesmarcado) {
                            $sRow['rir'] = (int)$completadasHoy[$sNum]['rir_realizado'];
                        }
                    }
                    if (!empty($completadasHoy[$sNum]['unidad_carga'])) {
                        $sRow['unidad'] = $completadasHoy[$sNum]['unidad_carga'];
                    }
                } else {
                    $sRow['completado'] = false;
                }
            }
            unset($sRow);
        }

        // Resolver mapa de descansos por serie (prioridad: ejercicios.descansos_json -> plantilla_series.descanso_segundos -> legacy plantilla_ejercicios.descanso_segundos)
        $descRaw = !empty($e['descansos_json'])
            ? $e['descansos_json']
            : (!empty($descansosSeriePorOrden[$orden]) ? $descansosSeriePorOrden[$orden] : null);
        $descLegacy = $descansoPorOrden[$orden] ?? null;
        $descMap = xpNormalizarDescansosMap($descRaw, $descLegacy, count($seriesDetalle));

        $ejercicios[] = [
            'id'                    => (int)$e['id'],
            'rutina_id'             => (int)$e['rutina_id'],
            'nombre'                => (string)$e['nombre'],
            'grupo_muscular'        => inferirGrupoMuscularProgreso((string)$e['nombre'], $e['grupo_muscular']),
            'equipamiento'          => inferirEquipamientoProgreso((string)$e['nombre'], $e['equipamiento']),
            'tipo_implemento'       => (string)($e['tipo_implemento'] ?: 'barra'),
            'unidad_carga'          => (string)($e['unidad_carga'] ?: 'kg'),
            'series_total'          => count($seriesDetalle),
            'repeticiones'          => $repsBase,
            'rir'                   => $rirBase,
            'rir_desmarcado'        => $rirDesmarcado,
            'descanso_segundos'     => !empty($descMap) ? (int)reset($descMap) : $descLegacy,
            'descansos'             => (object)$descMap,
            'imagen_path'           => $e['imagen_path'] ?? null,
            'imagen_demo_path'      => $e['imagen_demo_path'] ?? null,
            'video_url'             => $e['video_url'] ?? null,
            'indicaciones'          => $e['indicaciones'] ?? null,
            'configuracion_maquina' => $e['configuracion_maquina'] ?? null,
            'series_detalle'        => $seriesDetalle,
        ];
    }

    return $ejercicios;
}

/**
 * Genera la respuesta completa estructurada para el detalle de un día específico.
 */
function obtenerInfoCardioRutina(PDO $db, ?int $rutinaId): array {
    if (!$rutinaId) return ['cardio_activo' => 0, 'cardio_tiempo' => null, 'cardio_indicaciones' => '', 'dias_semana' => ''];
    $st = $db->prepare("SELECT cardio_activo, cardio_tiempo, cardio_indicaciones, dias_semana FROM rutinas WHERE id = ?");
    $st->execute([$rutinaId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return [
        'cardio_activo'       => (int)($row['cardio_activo'] ?? 0),
        'cardio_tiempo'       => $row['cardio_tiempo'] !== null ? (int)$row['cardio_tiempo'] : null,
        'cardio_indicaciones' => (string)($row['cardio_indicaciones'] ?? ''),
        'dias_semana'         => (string)($row['dias_semana'] ?? ''),
    ];
}

function obtenerDetalleDia(PDO $db, int $clienteId, string $fecha, string $role = 'cliente', bool $soloProgramada = false, int $rutinaIdForzada = 0): array {
    // 1. Validación estricta de fecha
    $dt   = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
    $errs = DateTimeImmutable::getLastErrors();
    if (!$dt || ($errs && ($errs['warning_count'] > 0 || $errs['error_count'] > 0)) || $dt->format('Y-m-d') !== $fecha) {
        return ['ok' => false, 'status' => 400, 'msg' => 'Fecha inválida.'];
    }
    $hoy = date('Y-m-d');
    if ($fecha < '2020-01-01' || $fecha > date('Y-m-d', strtotime($hoy . ' +62 days'))) {
        return ['ok' => false, 'status' => 422, 'msg' => 'Fecha fuera de rango.'];
    }

    $modo = $fecha < $hoy ? 'historial' : ($fecha === $hoy ? 'hoy' : 'planificacion');
    $dow  = (int)$dt->format('N');

    // Buscar posibles notas de la sesión de asistencia
    $stNota = $db->prepare(
        "SELECT notas FROM sesiones_asistencia 
         WHERE cliente_id = ? AND (DATE(fin_en) = ? OR DATE(inicio_en) = ?) AND notas IS NOT NULL AND notas != ''
         ORDER BY id DESC LIMIT 1"
    );
    $stNota->execute([$clienteId, $fecha, $fecha]);
    $notasSesion = $stNota->fetchColumn() ?: null;

    $base = [
        'ok'         => true,
        'cliente_id' => $clienteId,
        'fecha'      => $fecha,
        'fecha_hoy'  => $hoy,
        'modo'       => $modo,
        'accion'     => null,
        'notas'      => $notasSesion,
    ];

    // 2. Historial y Hoy: datos reales registrados (se omite si se pide explícitamente la rutina programada completa para editar)
    if ($modo !== 'planificacion' && !$soloProgramada) {
        $hist = obtenerHistorialDia($db, $clienteId, $fecha);

        if ($hist['series'] > 0) {
            $estado       = 'completado';
            $accion       = null;
            $planificadas = 0;

            // Calcular total de series planificadas para las rutinas entrenadas en este día
            $rutinasIds = array_filter(array_column($hist['rutinas'], 'id'));
            if (!empty($rutinasIds)) {
                $inPlaceholders = implode(',', array_fill(0, count($rutinasIds), '?'));
                $stPlan = $db->prepare("SELECT COALESCE(SUM(series), 0) FROM ejercicios WHERE rutina_id IN ($inPlaceholders)");
                $stPlan->execute(array_values($rutinasIds));
                $planificadas = (int)$stPlan->fetchColumn();
            }

            // Consultar estado de sesión en sesiones_asistencia
            $stAsis = $db->prepare("
                SELECT estado FROM sesiones_asistencia 
                WHERE cliente_id = ? AND (DATE(inicio_en) = ? OR DATE(fin_en) = ?) 
                ORDER BY id DESC LIMIT 1
            ");
            $stAsis->execute([$clienteId, $fecha, $fecha]);
            $estadoAsis = (string)($stAsis->fetchColumn() ?: '');

            if ($modo === 'hoy') {
                $prog = obtenerRutinasProgramadasPorDia($db, $clienteId)[$dow] ?? null;
                if ($prog) {
                    if ($planificadas === 0) {
                        $stPlan = $db->prepare('SELECT COALESCE(SUM(series), 0) FROM ejercicios WHERE rutina_id = ?');
                        $stPlan->execute([$prog['id']]);
                        $planificadas = (int)$stPlan->fetchColumn();
                    }
                    if ($planificadas > $hist['series'] && $estadoAsis !== 'completada') {
                        $estado = 'parcial';
                        if ($role === 'cliente') {
                            $accion = [
                                'label' => 'Continuar entrenando',
                                'url'   => APP_URL . '/cliente/rutina-dia?rutina=' . $prog['id'],
                            ];
                        }
                    }
                }
            } else {
                // Modo HISTORIAL: Si quedaron series pendientes o la sesión no se completó / se marcó incompleta
                if (($planificadas > 0 && $hist['series'] < $planificadas) || $estadoAsis === 'incompleta' || ($estadoAsis !== 'completada' && $hist['series'] > 0)) {
                    $estado = 'incompleta';
                }
            }

            $rId = !empty($rutinasIds) ? (int)reset($rutinasIds) : (($modo === 'hoy' && !empty($prog['id'])) ? (int)$prog['id'] : null);
            $cardioInfo = obtenerInfoCardioRutina($db, $rId);

            // En modo HOY mantener siempre la rutina programada completa con las series ya marcadas superpuestas,
            // evitando que al marcar la 1.a serie desaparezcan los demás ejercicios/series en otros dispositivos.
            $ejerciciosOut = $hist['ejercicios'];
            if ($modo === 'hoy' && $rId) {
                $ejsProg = obtenerEjerciciosProgramados($db, $rId, $clienteId, $fecha);
                if (!empty($ejsProg)) {
                    $idsProg = [];
                    foreach ($ejsProg as $ep) {
                        if (!empty($ep['id'])) $idsProg[(int)$ep['id']] = true;
                    }
                    foreach ($hist['ejercicios'] as $he) {
                        $heId = (int)($he['id'] ?? 0);
                        if ($heId <= 0 || !isset($idsProg[$heId])) {
                            $ejsProg[] = $he;
                        }
                    }
                    $ejerciciosOut = $ejsProg;
                    $planificadas = array_sum(array_map(static fn($e) => (int)($e['series_total'] ?? count($e['series_detalle'] ?? [])), $ejsProg));
                }
            }

            return array_merge($base, [
                'accion'  => $accion,
                'estado'  => $estado,
                'rutina'  => [
                    'id'                  => $rId,
                    'nombre'              => implode(' · ', array_column($hist['rutinas'], 'nombre')),
                    'dias_semana'         => $cardioInfo['dias_semana'],
                    'cardio_activo'       => $cardioInfo['cardio_activo'],
                    'cardio_tiempo'       => $cardioInfo['cardio_tiempo'],
                    'cardio_indicaciones' => $cardioInfo['cardio_indicaciones'],
                ],
                'resumen' => [
                    'ejercicios'          => count($ejerciciosOut),
                    'series'              => $hist['series'],
                    'series_planificadas' => $planificadas,
                    'volumen_kg'          => $hist['volumen'],
                ],
                'ejercicios' => $ejerciciosOut,
            ]);
        }

        if ($modo === 'historial') {
            // Fallback: verificar si hay sesión registrada en sesiones_asistencia
            $stAsist = $db->prepare(
                "SELECT sa.rutina_id, sa.estado, r.descripcion, sa.notas 
                 FROM sesiones_asistencia sa 
                 JOIN rutinas r ON r.id = sa.rutina_id 
                 WHERE sa.cliente_id = ? AND (DATE(sa.fin_en) = ? OR DATE(sa.inicio_en) = ?)
                 ORDER BY sa.id DESC LIMIT 1"
            );
            $stAsist->execute([$clienteId, $fecha, $fecha]);
            $asistRow = $stAsist->fetch(PDO::FETCH_ASSOC);
            if ($asistRow && !empty($asistRow['rutina_id'])) {
                $ejs = obtenerEjerciciosProgramados($db, (int)$asistRow['rutina_id'], $clienteId, $fecha);
                $planificadas = array_sum(array_column($ejs, 'series_total'));
                $isInc = ($asistRow['estado'] === 'incompleta' || $asistRow['estado'] === 'iniciada');
                if ($isInc || $asistRow['estado'] === 'completada') {
                    $cardioInfo = obtenerInfoCardioRutina($db, (int)$asistRow['rutina_id']);
                    return array_merge($base, [
                        'estado'     => $isInc ? 'incompleta' : 'completado',
                        'rutina'     => [
                            'id'                  => (int)$asistRow['rutina_id'], 
                            'nombre'              => $asistRow['descripcion'] ?: 'Rutina',
                            'dias_semana'         => $cardioInfo['dias_semana'],
                            'cardio_activo'       => $cardioInfo['cardio_activo'],
                            'cardio_tiempo'       => $cardioInfo['cardio_tiempo'],
                            'cardio_indicaciones' => $cardioInfo['cardio_indicaciones'],
                        ],
                        'resumen'    => ['ejercicios' => count($ejs), 'series' => 0, 'series_planificadas' => $planificadas, 'volumen_kg' => 0],
                        'ejercicios' => $ejs,
                        'notas'      => $asistRow['notas'] ?: $notasSesion,
                    ]);
                }
            }

            // Si hay una rutina asignada para ese día de la semana, exponerla (SSOT)
            // Esto permite que el entrenador vea y edite la rutina asignada para ese día,
            // marcando el estado como 'sin_registro' en lugar de un falso 'sin_rutina'
            $progHist = obtenerRutinasProgramadasPorDia($db, $clienteId)[$dow] ?? null;
            if ($progHist) {
                $ejs = obtenerEjerciciosProgramados($db, (int)$progHist['id'], $clienteId, $fecha);
                $cardioInfo = obtenerInfoCardioRutina($db, (int)$progHist['id']);
                return array_merge($base, [
                    'estado'     => ($role === 'entrenador') ? 'sin_registro' : 'sin_actividad',
                    'rutina'     => [
                        'id'                  => (int)$progHist['id'],
                        'nombre'              => $progHist['nombre'],
                        'dias_semana'         => $cardioInfo['dias_semana'],
                        'cardio_activo'       => $cardioInfo['cardio_activo'],
                        'cardio_tiempo'       => $cardioInfo['cardio_tiempo'],
                        'cardio_indicaciones' => $cardioInfo['cardio_indicaciones'],
                    ],
                    'resumen'    => ['ejercicios' => count($ejs), 'series' => 0, 'series_planificadas' => array_sum(array_column($ejs, 'series_total')), 'volumen_kg' => 0],
                    'ejercicios' => $ejs,
                    'notas'      => $notasSesion,
                ]);
            }

            return array_merge($base, ['estado' => 'sin_actividad', 'rutina' => null, 'resumen' => null, 'ejercicios' => []]);
        }
    }

    // 3. Hoy pendiente y Planificación futura (o modo edición de rutina programada completa)
    $prog = null;
    if ($soloProgramada && $rutinaIdForzada > 0) {
        $stForz = $db->prepare("SELECT id, COALESCE(NULLIF(TRIM(titulo), ''), NULLIF(TRIM(zona_muscular), ''), NULLIF(LEFT(TRIM(descripcion), 60), ''), CONCAT('Rutina #', id)) AS nombre FROM rutinas WHERE id = ? AND cliente_id = ? LIMIT 1");
        $stForz->execute([$rutinaIdForzada, $clienteId]);
        $forzRow = $stForz->fetch(PDO::FETCH_ASSOC);
        if ($forzRow) {
            $prog = ['id' => (int)$forzRow['id'], 'nombre' => (string)$forzRow['nombre']];
        }
    }
    if (!$prog) {
        $prog = obtenerRutinasProgramadasPorDia($db, $clienteId)[$dow] ?? null;
    }
    if (!$prog) {
        // Fallback: verificar si hay sesión registrada para esta fecha en sesiones_asistencia
        $stHoyAsist = $db->prepare(
            "SELECT sa.rutina_id, r.descripcion 
             FROM sesiones_asistencia sa 
             JOIN rutinas r ON r.id = sa.rutina_id 
             WHERE sa.cliente_id = ? AND (DATE(sa.inicio_en) = ? OR DATE(sa.fin_en) = ?)
             ORDER BY sa.id DESC LIMIT 1"
        );
        $stHoyAsist->execute([$clienteId, $fecha, $fecha]);
        $hoyAsistRow = $stHoyAsist->fetch(PDO::FETCH_ASSOC);
        if ($hoyAsistRow && !empty($hoyAsistRow['rutina_id'])) {
            $prog = ['id' => (int)$hoyAsistRow['rutina_id'], 'nombre' => $hoyAsistRow['descripcion'] ?: 'Rutina asignada'];
        }
    }

    if (!$prog) {
        return array_merge($base, ['estado' => 'sin_rutina', 'rutina' => null, 'resumen' => null, 'ejercicios' => []]);
    }

    $ejs = obtenerEjerciciosProgramados($db, $prog['id'], $soloProgramada ? null : $clienteId, $soloProgramada ? null : $fecha);
    $cardioInfo = obtenerInfoCardioRutina($db, (int)$prog['id']);
    return array_merge($base, [
        'estado'  => $modo === 'hoy' ? 'pendiente' : 'programado',
        'rutina'  => [
            'id'                  => $prog['id'], 
            'nombre'              => $prog['nombre'],
            'dias_semana'         => $cardioInfo['dias_semana'],
            'cardio_activo'       => $cardioInfo['cardio_activo'],
            'cardio_tiempo'       => $cardioInfo['cardio_tiempo'],
            'cardio_indicaciones' => $cardioInfo['cardio_indicaciones'],
        ],
        'resumen' => ['ejercicios' => count($ejs), 'series' => array_sum(array_column($ejs, 'series_total'))],
        'ejercicios' => $ejs,
        'accion'  => ($modo === 'hoy' && $role === 'cliente')
            ? ['label' => 'Ir a entrenar hoy', 'url' => (defined('APP_URL') ? APP_URL : '') . '/cliente/rutina-dia?rutina=' . $prog['id']]
            : null,
    ]);
}

/**
 * Construye un snapshot integral en lote (3 consultas SQL totales, cero N+1) con:
 * - Historial completo del calendario (todas las fechas entrenadas y sesiones registradas)
 * - Planificación semanal por día (1..7)
 * - Ejercicios completados por cada grupo muscular
 * - Historial de marcas, récords y Top 3 sesiones de cada ejercicio
 * Permite que el calendario y las gráficas funcionen en 0ms y 100% sin conexión a internet.
 */
function construirSnapshotEstadisticasOffline(PDO $db, int $clienteId, string $role = 'cliente'): array {
    ensureRoutineRestAndRirSchema($db);
    $hoy = date('Y-m-d');

    // 1. Todas las rutinas y ejercicios del cliente (para planificación y cálculo de series planificadas)
    $stRut = $db->prepare(
        "SELECT r.id AS rutina_id, r.dias_semana, r.estado, r.es_modificacion, r.estado_modificacion,
                r.cardio_activo, r.cardio_tiempo, r.cardio_indicaciones,
                COALESCE(NULLIF(TRIM(r.titulo), ''), NULLIF(TRIM(r.zona_muscular), ''),
                         NULLIF(LEFT(TRIM(r.descripcion), 60), ''), CONCAT('Rutina #', r.id)) AS rutina_nombre,
                e.id AS ej_id, e.nombre AS ej_nombre, e.descripcion AS ej_desc,
                COALESCE(NULLIF(TRIM(e.grupo_muscular), ''), ce.grupo_muscular) AS ej_grupo,
                e.series AS ej_series, e.repeticiones AS ej_reps, e.rir AS ej_rir,
                e.descansos_json AS ej_descansos_json,
                e.orden AS ej_orden, e.tipo_implemento AS ej_implemento, e.unidad_carga AS ej_unidad,
                COALESCE(ce.equipamiento, e.tipo_implemento) AS ej_equipamiento
         FROM rutinas r
         LEFT JOIN ejercicios e ON e.rutina_id = r.id
         LEFT JOIN (
             SELECT LOWER(TRIM(nombre)) AS nom_key, MAX(grupo_muscular) AS grupo_muscular, MAX(equipamiento) AS equipamiento
             FROM catalogo_ejercicios WHERE COALESCE(oculto, 0) = 0 GROUP BY LOWER(TRIM(nombre))
         ) ce ON ce.nom_key = LOWER(TRIM(e.nombre))
         WHERE r.cliente_id = ?
         ORDER BY r.creado_en DESC, r.id DESC, e.orden ASC, e.id ASC"
    );
    $stRut->execute([$clienteId]);

    $rutinasInfo = [];
    foreach ($stRut->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $rid = (int)$row['rutina_id'];
        if (!isset($rutinasInfo[$rid])) {
            $rutinasInfo[$rid] = [
                'id'                  => $rid,
                'nombre'              => (string)$row['rutina_nombre'],
                'dias_semana'         => (string)($row['dias_semana'] ?? ''),
                'estado'              => (string)($row['estado'] ?? ''),
                'es_modificacion'     => (int)($row['es_modificacion'] ?? 0),
                'estado_modificacion' => (string)($row['estado_modificacion'] ?? ''),
                'cardio_activo'       => (int)($row['cardio_activo'] ?? 0),
                'cardio_tiempo'       => $row['cardio_tiempo'] !== null ? (int)$row['cardio_tiempo'] : null,
                'cardio_indicaciones' => $row['cardio_indicaciones'] ?? null,
                'series_planificadas' => 0,
                'ejercicios'          => [],
            ];
        }
        if (!empty($row['ej_id'])) {
            $numSeries = max(1, (int)$row['ej_series']);
            $repsBase  = !empty($row['ej_reps']) ? (string)$row['ej_reps'] : '10';
            $rirBase   = ($row['ej_rir'] !== null && $row['ej_rir'] !== '') ? (int)$row['ej_rir'] : null;
            $pesosExtra = [];
            if (!empty($row['ej_desc']) && preg_match_all('/(\d+(?:\.\d+)?)/', (string)$row['ej_desc'], $mP)) {
                $pesosExtra = array_map('floatval', $mP[1]);
            }
            $uniEj = (string)($row['ej_unidad'] ?: 'kg');
            $seriesDetalle = [];
            for ($s = 1; $s <= $numSeries; $s++) {
                $pesoExtra = isset($pesosExtra[$s - 1]) ? $pesosExtra[$s - 1] : (!empty($pesosExtra) ? end($pesosExtra) : null);
                $seriesDetalle[] = [
                    'numero' => $s,
                    'tipo'   => 'normal',
                    'reps'   => $repsBase,
                    'peso'   => $pesoExtra,
                    'rir'    => $rirBase,
                    'unidad' => $uniEj,
                ];
            }
            $descMap = xpNormalizarDescansosMap($row['ej_descansos_json'] ?? null, null, $numSeries);
            $rutinasInfo[$rid]['series_planificadas'] += $numSeries;
            $rutinasInfo[$rid]['ejercicios'][] = [
                'id'              => (int)$row['ej_id'],
                'rutina_id'       => $rid,
                'nombre'          => (string)$row['ej_nombre'],
                'grupo_muscular'  => inferirGrupoMuscularProgreso((string)$row['ej_nombre'], $row['ej_grupo']),
                'equipamiento'    => inferirEquipamientoProgreso((string)$row['ej_nombre'], $row['ej_equipamiento']),
                'tipo_implemento' => (string)($row['ej_implemento'] ?: 'barra'),
                'unidad_carga'    => $uniEj,
                'series_total'    => $numSeries,
                'repeticiones'    => $repsBase,
                'rir'             => $rirBase,
                'rir_desmarcado'  => ($rirBase === null),
                'descansos'       => $descMap,
                'series_detalle'  => $seriesDetalle,
            ];
        }
    }

    // Mapa día ISO (1..7) -> rutina programada activa (merge de rutinas.dias_semana y tabla rutina_dias)
    $planPorDow = [];
    $activasRutinaIds = [];
    foreach ($rutinasInfo as $r) {
        $activa = in_array($r['estado'], ['en_progreso', 'pendiente'], true)
            && ($r['es_modificacion'] === 0 || $r['estado_modificacion'] === 'aprobada');
        if ($activa) {
            $activasRutinaIds[] = (int)$r['id'];
        }
    }
    $rutinaDiasMap = [];
    if (!empty($activasRutinaIds)) {
        try {
            $phRd = implode(',', array_fill(0, count($activasRutinaIds), '?'));
            $stRd = $db->prepare("SELECT rutina_id, dia_semana FROM rutina_dias WHERE rutina_id IN ($phRd)");
            $stRd->execute($activasRutinaIds);
            foreach ($stRd->fetchAll(PDO::FETCH_ASSOC) as $rdRow) {
                $ridRd = (int)($rdRow['rutina_id'] ?? 0);
                $diaRd = (int)($rdRow['dia_semana'] ?? 0);
                if ($ridRd > 0 && $diaRd >= 1 && $diaRd <= 7) {
                    $rutinaDiasMap[$ridRd][] = $diaRd;
                }
            }
        } catch (\Throwable $ignoredRd) {}
    }

    foreach ($rutinasInfo as $r) {
        $activa = in_array($r['estado'], ['en_progreso', 'pendiente'], true)
            && ($r['es_modificacion'] === 0 || $r['estado_modificacion'] === 'aprobada');
        if (!$activa) continue;
        $diasRutina = [];
        if (preg_match_all('/[1-7]/', (string)$r['dias_semana'], $mDias)) {
            foreach ($mDias[0] as $dStr) {
                $diasRutina[] = (int)$dStr;
            }
        }
        if (!empty($rutinaDiasMap[(int)$r['id']])) {
            foreach ($rutinaDiasMap[(int)$r['id']] as $dRd) {
                $diasRutina[] = $dRd;
            }
        }
        foreach (array_unique($diasRutina) as $d) {
            if ($d >= 1 && $d <= 7 && !isset($planPorDow[$d])) {
                $planPorDow[$d] = [
                    'id'                  => $r['id'],
                    'nombre'              => $r['nombre'],
                    'cardio_activo'       => $r['cardio_activo'],
                    'cardio_tiempo'       => $r['cardio_tiempo'],
                    'cardio_indicaciones' => $r['cardio_indicaciones'],
                    'resumen'             => [
                        'ejercicios' => count($r['ejercicios']),
                        'series'     => $r['series_planificadas'],
                    ],
                    'ejercicios'          => $r['ejercicios'],
                ];
            }
        }
    }

    // 2. Todas las sesiones de asistencia del cliente
    $stAsis = $db->prepare(
        "SELECT sa.id, sa.rutina_id, sa.estado, sa.notas,
                DATE(COALESCE(sa.inicio_en, sa.fin_en)) AS fecha_ini,
                DATE(COALESCE(sa.fin_en, sa.inicio_en)) AS fecha_fin
         FROM sesiones_asistencia sa
         WHERE sa.cliente_id = ?
         ORDER BY sa.id DESC"
    );
    $stAsis->execute([$clienteId]);
    $asistPorFecha = [];
    $sesionesCompletadasCount = 0;
    foreach ($stAsis->fetchAll(PDO::FETCH_ASSOC) as $a) {
        if ($a['estado'] === 'completada') {
            $sesionesCompletadasCount++;
        }
        foreach (array_unique(array_filter([$a['fecha_ini'], $a['fecha_fin']])) as $f) {
            if (!isset($asistPorFecha[$f])) {
                $asistPorFecha[$f] = $a;
            }
        }
    }

    // 3. Todas las series completadas del cliente en un único lote
    $stSeries = $db->prepare(
        "SELECT ss.id, ss.fecha,
                DATE_FORMAT(ss.fecha, '%d %b') AS fecha_formateada,
                DATE_FORMAT(ss.fecha, '%d %b %Y') AS fecha_completa,
                ss.ejercicio_id, ss.numero_serie, ss.tipo_serie,
                ss.reps_realizadas, ss.peso_usado, ss.unidad_carga, ss.kg_real,
                COALESCE(ss.ejercicio_nombre, e.nombre) AS ejercicio_nombre,
                COALESCE(NULLIF(TRIM(e.grupo_muscular), ''), ec.grupo_muscular, ce.grupo_muscular) AS grupo_muscular,
                COALESCE(ss.rutina_id, e.rutina_id) AS rutina_id,
                COALESCE(ss.rutina_nombre, r.descripcion, CONCAT('Rutina #', r.id)) AS rutina_nombre,
                COALESCE(ss.equipamiento, ce.equipamiento, e.tipo_implemento) AS equipamiento
         FROM sesion_series ss
         LEFT JOIN ejercicios e ON e.id = ss.ejercicio_id
         LEFT JOIN rutinas r ON r.id = COALESCE(ss.rutina_id, e.rutina_id)
         LEFT JOIN (
             SELECT LOWER(TRIM(nombre)) AS nom_key, MAX(grupo_muscular) AS grupo_muscular
             FROM ejercicios_catalogo GROUP BY LOWER(TRIM(nombre))
         ) ec ON ec.nom_key = LOWER(TRIM(COALESCE(ss.ejercicio_nombre, e.nombre)))
         LEFT JOIN (
             SELECT LOWER(TRIM(nombre)) AS nom_key, MAX(grupo_muscular) AS grupo_muscular, MAX(equipamiento) AS equipamiento
             FROM catalogo_ejercicios WHERE COALESCE(oculto, 0) = 0 GROUP BY LOWER(TRIM(nombre))
         ) ce ON ce.nom_key = LOWER(TRIM(COALESCE(ss.ejercicio_nombre, e.nombre)))
         WHERE ss.cliente_id = ? AND ss.completado = 1
         ORDER BY ss.fecha ASC, COALESCE(e.orden, 255) ASC, ss.ejercicio_id ASC, ss.numero_serie ASC, ss.id ASC"
    );
    $stSeries->execute([$clienteId]);
    $allSeries = $stSeries->fetchAll(PDO::FETCH_ASSOC);

    // Agrupar series por fecha (para el calendario) y por nombre de ejercicio (para gráficas de progreso)
    $seriesPorFecha = [];
    $seriesPorEjercicio = [];
    $metaPorEjercicio = [];

    foreach ($allSeries as $row) {
        $f = (string)$row['fecha'];
        $seriesPorFecha[$f][] = $row;

        $nomEj = trim((string)($row['ejercicio_nombre'] ?? ''));
        if ($nomEj !== '') {
            $seriesPorEjercicio[$nomEj][] = $row;
            if (!isset($metaPorEjercicio[$nomEj])) {
                $metaPorEjercicio[$nomEj] = [
                    'id'                       => (int)($row['ejercicio_id'] ?? 0),
                    'nombre'                   => $nomEj,
                    'grupo_muscular'           => $row['grupo_muscular'],
                    'total_series_registradas' => 0,
                    'ultima_fecha'             => $f,
                ];
            }
            $metaPorEjercicio[$nomEj]['total_series_registradas']++;
            if ($f > $metaPorEjercicio[$nomEj]['ultima_fecha']) {
                $metaPorEjercicio[$nomEj]['ultima_fecha'] = $f;
            }
            if (!empty($row['ejercicio_id'])) {
                $metaPorEjercicio[$nomEj]['id'] = (int)$row['ejercicio_id'];
            }
            if (empty($metaPorEjercicio[$nomEj]['grupo_muscular']) && !empty($row['grupo_muscular'])) {
                $metaPorEjercicio[$nomEj]['grupo_muscular'] = $row['grupo_muscular'];
            }
        }
    }

    $fechasEntrenadas = array_keys($seriesPorFecha);
    $fechasIncompletas = [];
    $diasHistorial = [];
    $cutoff90Dias = date('Y-m-d', strtotime('-90 days'));

    // Construir el detalle de cada día con series completadas (inline JSON limitado a 90 días; días anteriores se consultan bajo demanda)
    foreach ($seriesPorFecha as $fecha => $rowsDia) {
        $incluirInline = ($fecha >= $cutoff90Dias);
        $modo = $fecha < $hoy ? 'historial' : ($fecha === $hoy ? 'hoy' : 'planificacion');
        $dow  = (int)(new DateTimeImmutable($fecha))->format('N');

        $ejerciciosDia = [];
        $rutinasDia    = [];
        $totalSeries   = 0;
        $volumen       = 0.0;

        foreach ($rowsDia as $row) {
            $nombre = (string)($row['ejercicio_nombre'] ?: 'Ejercicio');
            $key    = $row['ejercicio_id'] !== null ? 'id' . $row['ejercicio_id'] : 'n' . $nombre;

            if (!isset($ejerciciosDia[$key])) {
                $ejerciciosDia[$key] = [
                    'nombre'         => $nombre,
                    'grupo_muscular' => inferirGrupoMuscularProgreso($nombre, $row['grupo_muscular']),
                    'equipamiento'   => inferirEquipamientoProgreso($nombre, $row['equipamiento']),
                    'series'         => [],
                ];
            }

            $uRow   = strtolower(trim((string)($row['unidad_carga'] ?? 'kg'))) ?: 'kg';
            $reps   = $row['reps_realizadas'] !== null ? (int)$row['reps_realizadas'] : null;
            $peso   = $row['peso_usado']      !== null ? (float)$row['peso_usado']    : null;
            $kgReal = $row['kg_real']         !== null ? (float)$row['kg_real']       : $peso;

            $ejerciciosDia[$key]['unidad_carga'] = $uRow;
            $ejerciciosDia[$key]['series'][] = [
                'numero'  => (int)$row['numero_serie'],
                'tipo'    => (string)$row['tipo_serie'],
                'reps'    => $reps,
                'peso'    => $peso,
                'unidad'  => $uRow,
                'kg_real' => $kgReal,
            ];
            $totalSeries++;

            if ($row['tipo_serie'] !== 'calentamiento' && $reps !== null && $kgReal !== null && $uRow !== 'placas' && $uRow !== 'ninguna') {
                $volumen += $reps * $kgReal;
            }

            $rid = $row['rutina_id'] !== null ? (int)$row['rutina_id'] : 0;
            if (!isset($rutinasDia[$rid])) {
                $rutinasDia[$rid] = ['id' => $rid ?: null, 'nombre' => (string)($row['rutina_nombre'] ?: 'Rutina')];
            }
        }

        $planificadas = 0;
        $firstRutId = 0;
        foreach ($rutinasDia as $rDia) {
            $ridTmp = (int)($rDia['id'] ?? 0);
            if ($ridTmp > 0 && isset($rutinasInfo[$ridTmp])) {
                if ($firstRutId === 0) $firstRutId = $ridTmp;
                $planificadas += $rutinasInfo[$ridTmp]['series_planificadas'];
            }
        }
        $firstRutCardio = ($firstRutId > 0 && isset($rutinasInfo[$firstRutId])) ? $rutinasInfo[$firstRutId] : null;

        $asistRow   = $asistPorFecha[$fecha] ?? null;
        $estadoAsis = (string)($asistRow['estado'] ?? '');
        $notas      = !empty($asistRow['notas']) ? (string)$asistRow['notas'] : null;
        $estado     = 'completado';
        $accion     = null;

        if ($modo === 'hoy') {
            $progHoy = $planPorDow[$dow] ?? null;
            if ($progHoy) {
                if ($planificadas === 0) {
                    $planificadas = (int)($progHoy['resumen']['series'] ?? 0);
                }
                if ($planificadas > $totalSeries && $estadoAsis !== 'completada') {
                    $estado = 'parcial';
                    if ($role === 'cliente') {
                        $accion = [
                            'label' => 'Continuar entrenando',
                            'url'   => APP_URL . '/cliente/rutina-dia?rutina=' . $progHoy['id'],
                        ];
                    }
                }
            }
        } else {
            if (($planificadas > 0 && $totalSeries < $planificadas) || $estadoAsis === 'incompleta' || ($estadoAsis !== 'completada' && $totalSeries > 0)) {
                $estado = 'incompleta';
                $fechasIncompletas[] = $fecha;
            }
        }

        if (!$incluirInline) {
            continue;
        }

        $diasHistorial[$fecha] = [
            'ok'         => true,
            'cliente_id' => $clienteId,
            'fecha'      => $fecha,
            'fecha_hoy'  => $hoy,
            'modo'       => $modo,
            'estado'     => $estado,
            'accion'     => $accion,
            'notas'      => $notas,
            'rutina'     => [
                'id'                  => $firstRutId ?: null,
                'nombre'              => implode(' · ', array_column($rutinasDia, 'nombre')),
                'cardio_activo'       => $firstRutCardio ? $firstRutCardio['cardio_activo'] : 0,
                'cardio_tiempo'       => $firstRutCardio ? $firstRutCardio['cardio_tiempo'] : null,
                'cardio_indicaciones' => $firstRutCardio ? $firstRutCardio['cardio_indicaciones'] : null,
            ],
            'resumen'    => [
                'ejercicios'          => count($ejerciciosDia),
                'series'              => $totalSeries,
                'series_planificadas' => $planificadas,
                'volumen_kg'          => round($volumen, 1),
            ],
            'ejercicios' => array_values($ejerciciosDia),
        ];
    }

    // Agregar días con sesión de asistencia pero sin series registradas
    foreach ($asistPorFecha as $fecha => $asistRow) {
        if (isset($diasHistorial[$fecha]) || empty($asistRow['rutina_id'])) continue;
        $rid = (int)$asistRow['rutina_id'];
        if (!isset($rutinasInfo[$rid])) continue;
        $rInfo = $rutinasInfo[$rid];
        $modo  = $fecha < $hoy ? 'historial' : ($fecha === $hoy ? 'hoy' : 'planificacion');
        if ($modo !== 'historial') continue;
        $isInc = in_array($asistRow['estado'], ['incompleta', 'iniciada'], true);
        if (!$isInc && $asistRow['estado'] !== 'completada') continue;
        if ($isInc) {
            $fechasIncompletas[] = $fecha;
        } else {
            $fechasEntrenadas[] = $fecha;
        }
        if ($fecha < $cutoff90Dias) {
            continue;
        }

        $diasHistorial[$fecha] = [
            'ok'         => true,
            'cliente_id' => $clienteId,
            'fecha'      => $fecha,
            'fecha_hoy'  => $hoy,
            'modo'       => 'historial',
            'estado'     => $isInc ? 'incompleta' : 'completado',
            'accion'     => null,
            'notas'      => !empty($asistRow['notas']) ? (string)$asistRow['notas'] : null,
            'rutina'     => [
                'id'                  => $rid,
                'nombre'              => $rInfo['nombre'],
                'cardio_activo'       => $rInfo['cardio_activo'],
                'cardio_tiempo'       => $rInfo['cardio_tiempo'],
                'cardio_indicaciones' => $rInfo['cardio_indicaciones'],
            ],
            'resumen'    => [
                'ejercicios'          => count($rInfo['ejercicios']),
                'series'              => 0,
                'series_planificadas' => $rInfo['series_planificadas'],
                'volumen_kg'          => 0,
            ],
            'ejercicios' => $rInfo['ejercicios'],
        ];
    }

    // 4. Construir listas de ejercicios por grupo muscular
    $listaMetas = array_values($metaPorEjercicio);
    usort($listaMetas, static function(array $a, array $b): int {
        if ($b['total_series_registradas'] !== $a['total_series_registradas']) {
            return $b['total_series_registradas'] <=> $a['total_series_registradas'];
        }
        return strcmp($a['nombre'], $b['nombre']);
    });

    $gruposCatalogo = [
        'pecho', 'hombro', 'hombros', 'biceps', 'triceps', 'antebrazos', 'espalda', 'abdomen',
        'cuadriceps', 'femoral', 'gluteos', 'isquiotibiales', 'gemelos', 'abductores'
    ];
    $gruposEjercicios = [];
    foreach ($gruposCatalogo as $gKey) {
        $ejsGrupo = [];
        foreach ($listaMetas as $m) {
            if (coincideGrupoMuscularProgreso($m['nombre'], $m['grupo_muscular'], $gKey)) {
                $ejsGrupo[] = [
                    'id'                       => $m['id'],
                    'nombre'                   => $m['nombre'],
                    'total_series_registradas' => $m['total_series_registradas'],
                    'ultima_fecha'             => $m['ultima_fecha'],
                ];
            }
        }
        $gruposEjercicios[$gKey] = [
            'ok'         => true,
            'grupo'      => $gKey,
            'ejercicios' => $ejsGrupo,
        ];
    }

    // 5. Construir historial de marcas y Top 3 por cada ejercicio registrado
    $ejerciciosHistorial = [];
    foreach ($seriesPorEjercicio as $nombreEj => $todasSeries) {
        $porSesion       = [];
        $recordMaxPeso   = null;
        $recordMayorReps = null;
        $barrasPorPeso   = [];

        foreach ($todasSeries as $s) {
            $f      = $s['fecha'];
            $pFloat = (float)($s['peso_usado'] ?? 0);
            $reps   = (int)($s['reps_realizadas'] ?? 0);

            $uSerie = trim((string)($s['unidad_carga'] ?? 'kg')) ?: 'kg';
            $kgComp = (isset($s['kg_real']) && $s['kg_real'] !== null && (float)$s['kg_real'] > 0)
                ? (float)$s['kg_real']
                : (strtolower($uSerie) === 'lbs' ? round($pFloat / 2.20462, 2) : $pFloat);

            if (!isset($porSesion[$f])) {
                $porSesion[$f] = [
                    'fecha'            => $f,
                    'fecha_formateada' => $s['fecha_formateada'],
                    'fecha_completa'   => $s['fecha_completa'],
                    'peso_max'         => $pFloat,
                    'kg_real_max'      => $kgComp,
                    'reps_en_max'      => $reps,
                    'unidad_carga'     => $uSerie,
                    'series_count'     => 1,
                    'series'           => [$s],
                ];
            } else {
                $porSesion[$f]['series_count']++;
                $porSesion[$f]['series'][] = $s;
                if ($kgComp > $porSesion[$f]['kg_real_max']) {
                    $porSesion[$f]['peso_max']     = $pFloat;
                    $porSesion[$f]['kg_real_max']  = $kgComp;
                    $porSesion[$f]['reps_en_max']  = $reps;
                    $porSesion[$f]['unidad_carga'] = $uSerie;
                } elseif ($kgComp === $porSesion[$f]['kg_real_max'] && $reps > $porSesion[$f]['reps_en_max']) {
                    $porSesion[$f]['reps_en_max']  = $reps;
                    $porSesion[$f]['unidad_carga'] = $uSerie;
                }
            }

            if ($recordMaxPeso === null || $kgComp > (float)$recordMaxPeso['kg_real'] || ($kgComp === (float)$recordMaxPeso['kg_real'] && $reps > (int)$recordMaxPeso['reps'])) {
                $recordMaxPeso = [
                    'peso'      => $pFloat,
                    'kg_real'   => $kgComp,
                    'reps'      => $reps,
                    'unidad'    => $uSerie,
                    'fecha'     => $s['fecha'],
                    'fecha_fmt' => $s['fecha_formateada'],
                ];
            }

            if ($recordMayorReps === null || $reps > (int)$recordMayorReps['reps'] || ($reps === (int)$recordMayorReps['reps'] && $kgComp > (float)$recordMayorReps['kg_real'])) {
                $recordMayorReps = [
                    'peso'      => $pFloat,
                    'kg_real'   => $kgComp,
                    'reps'      => $reps,
                    'unidad'    => $uSerie,
                    'fecha'     => $s['fecha'],
                    'fecha_fmt' => $s['fecha_formateada'],
                ];
            }

            if (($s['tipo_serie'] ?? '') !== 'calentamiento') {
                $k = $pFloat . '_' . strtolower($uSerie);
                $uLabel = match(strtolower($uSerie)) {
                    'lbs', 'lb' => 'lbs',
                    'placas', 'placa' => ($pFloat == 1 ? 'placa' : 'placas'),
                    'ninguna' => '',
                    default => 'kg'
                };
                $pesoLabel = $pFloat > 0 ? (rtrim(rtrim(number_format($pFloat, 1, '.', ''), '0'), '.') . ($uLabel ? ' ' . $uLabel : '')) : ($uSerie === 'ninguna' ? 'Sin peso' : 'Corporal');

                if (!isset($barrasPorPeso[$k])) {
                    $barrasPorPeso[$k] = [
                        'peso'           => $pFloat,
                        'unidad'         => $uSerie,
                        'peso_label'     => $pesoLabel,
                        'reps_max'       => $reps,
                        'sesiones_count' => 1,
                        'fecha_label'    => $s['fecha_formateada'],
                        'fecha_iso'      => $s['fecha'],
                    ];
                } else {
                    if ($reps > $barrasPorPeso[$k]['reps_max']) {
                        $barrasPorPeso[$k]['reps_max']    = $reps;
                        $barrasPorPeso[$k]['fecha_label'] = $s['fecha_formateada'];
                        $barrasPorPeso[$k]['fecha_iso']   = $s['fecha'];
                        $barrasPorPeso[$k]['peso_label']  = $pesoLabel;
                        $barrasPorPeso[$k]['unidad']      = $uSerie;
                    }
                    $barrasPorPeso[$k]['sesiones_count']++;
                }
            }
        }

        ksort($barrasPorPeso, SORT_NUMERIC);
        $barrasPesos = array_values($barrasPorPeso);

        $sesionesArray = array_values($porSesion);
        usort($sesionesArray, static function(array $a, array $b): int {
            $ka = (float)($a['kg_real_max'] ?? $a['peso_max']);
            $kb = (float)($b['kg_real_max'] ?? $b['peso_max']);
            if ($kb != $ka) return ($kb > $ka) ? 1 : -1;
            if ($b['reps_en_max'] != $a['reps_en_max']) return ($b['reps_en_max'] > $a['reps_en_max']) ? 1 : -1;
            return strcmp($b['fecha'], $a['fecha']);
        });
        $top3Sesiones = array_slice($sesionesArray, 0, 3);

        foreach ($top3Sesiones as &$ses) {
            $pMax      = (float)$ses['peso_max'];
            $uSes      = trim((string)($ses['unidad_carga'] ?? 'kg')) ?: 'kg';
            $umbral    = $pMax > 0 ? ($pMax * 0.75) : 0;
            $barrasSes = [];
            foreach ($ses['series'] as $s) {
                $p = (float)($s['peso_usado'] ?? 0);
                $r = (int)($s['reps_realizadas'] ?? 0);
                $uS = trim((string)($s['unidad_carga'] ?? $uSes)) ?: $uSes;
                if (($s['tipo_serie'] ?? '') === 'calentamiento') continue;
                if ($pMax > 0 && $p < $umbral) continue;
                $k = $p . '_' . strtolower($uS);
                $unitSuffix = ($uS === 'lbs') ? ' lbs' : (($uS === 'placas') ? ($p == 1 ? ' placa' : ' placas') : (($uS === 'ninguna') ? '' : ' kg'));
                $pLbl = $p > 0 ? (rtrim(rtrim(number_format($p, 1, '.', ''), '0'), '.') . $unitSuffix) : ($uS === 'ninguna' ? 'Sin peso' : 'Corporal');

                if (!isset($barrasSes[$k])) {
                    $barrasSes[$k] = [
                        'peso'        => $p,
                        'unidad'      => $uS,
                        'peso_label'  => $pLbl,
                        'reps_max'    => $r,
                        'fecha_label' => $s['fecha_formateada'] ?? $ses['fecha_formateada'],
                        'fecha_iso'   => $s['fecha'] ?? $ses['fecha'],
                    ];
                } elseif ($r > $barrasSes[$k]['reps_max']) {
                    $barrasSes[$k]['reps_max']    = $r;
                    $barrasSes[$k]['fecha_label'] = $s['fecha_formateada'] ?? $ses['fecha_formateada'];
                    $barrasSes[$k]['fecha_iso']   = $s['fecha'] ?? $ses['fecha'];
                }
            }
            if (empty($barrasSes)) {
                $unitSuffixMax = ($uSes === 'lbs') ? ' lbs' : (($uSes === 'placas') ? ($pMax == 1 ? ' placa' : ' placas') : (($uSes === 'ninguna') ? '' : ' kg'));
                $pLblMax = $pMax > 0 ? (rtrim(rtrim(number_format($pMax, 1, '.', ''), '0'), '.') . $unitSuffixMax) : ($uSes === 'ninguna' ? 'Sin peso' : 'Corporal');
                $barrasSes[] = [
                    'peso'        => $pMax,
                    'unidad'      => $uSes,
                    'peso_label'  => $pLblMax,
                    'reps_max'    => $ses['reps_en_max'],
                    'fecha_label' => $ses['fecha_formateada'],
                    'fecha_iso'   => $ses['fecha'],
                ];
            }
            ksort($barrasSes, SORT_NUMERIC);
            $ses['barras'] = array_values($barrasSes);
            unset($ses['series']);
        }
        unset($ses);

        $ejerciciosHistorial[$nombreEj] = [
            'ok'              => true,
            'ejercicio'       => $nombreEj,
            'resumen_records' => [
                'peso_maximo' => $recordMaxPeso,
                'mayor_reps'  => $recordMayorReps,
            ],
            'barras_pesos'    => $barrasPesos,
            'top3_sesiones'   => $top3Sesiones,
            'historial'       => [],
        ];
    }

    return [
        'cliente_id'                => $clienteId,
        'fecha_hoy'                 => $hoy,
        'generado_en'               => time(),
        'rutinas_completadas_count' => max(count($fechasEntrenadas), $sesionesCompletadasCount),
        'fechas_entrenadas'         => array_values(array_unique($fechasEntrenadas)),
        'fechas_incompletas'        => array_values(array_unique($fechasIncompletas)),
        'dias_programados'          => array_keys($planPorDow),
        'plan_por_dow'              => $planPorDow,
        'dias_historial'            => $diasHistorial,
        'grupos_ejercicios'         => $gruposEjercicios,
        'ejercicios_historial'      => $ejerciciosHistorial,
    ];
}


