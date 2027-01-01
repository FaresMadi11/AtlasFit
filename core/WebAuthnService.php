<?php
// core/WebAuthnService.php — Motor WebAuthn / Passkeys en PHP puro (sin dependencias externas)
declare(strict_types=1);

class WebAuthnService {

    /** Crea la tabla usuario_webauthn de forma idempotente (cacheada en disco). */
    public static function ensureTable(PDO $db): void {
        if (function_exists('xpSchemaCacheCheck') && xpSchemaCacheCheck('webauthn_v1')) {
            return;
        }
        $db->exec(
            "CREATE TABLE IF NOT EXISTS usuario_webauthn (
                id INT AUTO_INCREMENT PRIMARY KEY,
                usuario_id INT NOT NULL,
                credential_hash CHAR(64) NOT NULL,
                credential_id VARCHAR(512) NOT NULL,
                public_key_pem TEXT NOT NULL,
                sign_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
                alg INT NOT NULL DEFAULT -7,
                dispositivo VARCHAR(120) NOT NULL DEFAULT 'Este dispositivo',
                creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                ultimo_uso DATETIME NULL DEFAULT NULL,
                UNIQUE KEY uq_webauthn_hash (credential_hash),
                KEY idx_webauthn_user (usuario_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        if (function_exists('xpSchemaCacheMark')) {
            xpSchemaCacheMark('webauthn_v1');
        }
    }

    public static function b64uEncode(string $bin): string {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    public static function b64uDecode(string $str): string {
        $str = trim($str);
        if ($str === '') {
            return '';
        }
        $norm = strtr($str, '-_', '+/');
        $pad = strlen($norm) % 4;
        if ($pad > 0) {
            $norm .= str_repeat('=', 4 - $pad);
        }
        $bin = base64_decode($norm, true);
        if ($bin === false) {
            throw new \RuntimeException('Codificación Base64URL inválida.');
        }
        return $bin;
    }

    /** Hostname sin puerto usado como Relying Party ID. */
    public static function getRpId(): string {
        $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
        if ($host === '' && defined('APP_URL')) {
            $host = (string)(parse_url(APP_URL, PHP_URL_HOST) ?? 'localhost');
        }
        // Quitar puerto (compatible IPv4, hostname e IPv6 entre corchetes)
        if (str_starts_with($host, '[')) {
            $end = strpos($host, ']');
            $host = $end !== false ? substr($host, 0, $end + 1) : $host;
        } else {
            $parts = explode(':', $host);
            $host = $parts[0] ?? 'localhost';
        }
        $host = strtolower(trim($host));
        return $host !== '' ? $host : 'localhost';
    }

    /** Orígenes válidos derivados dinámicamente de APP_URL y de la petición actual. */
    public static function getAllowedOrigins(): array {
        $origins = [];

        $normalize = static function (string $scheme, string $host, $port = null): string {
            $scheme = strtolower($scheme);
            $host = strtolower(trim($host));
            if ($host === '') return '';
            $p = $port !== null ? (int)$port : null;
            $portSuffix = ($p && !(($scheme === 'https' && $p === 443) || ($scheme === 'http' && $p === 80)))
                ? (':' . $p)
                : '';
            return $scheme . '://' . $host . $portSuffix;
        };

        if (defined('APP_URL') && APP_URL !== '') {
            $pu = parse_url(APP_URL);
            if (is_array($pu) && !empty($pu['scheme']) && !empty($pu['host'])) {
                $o = $normalize((string)$pu['scheme'], (string)$pu['host'], $pu['port'] ?? null);
                if ($o !== '') $origins[] = $o;
            }
        }

        $isHttps = (
            (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ||
            (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') ||
            ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443)
        );
        $rawHost = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
        if ($rawHost !== '') {
            $parsed = parse_url(($isHttps ? 'https://' : 'http://') . $rawHost);
            if (is_array($parsed) && !empty($parsed['host'])) {
                $o = $normalize($isHttps ? 'https' : 'http', (string)$parsed['host'], $parsed['port'] ?? null);
                if ($o !== '') $origins[] = $o;
            }
        }

        return array_values(array_unique($origins));
    }

    /** Decodificador CBOR estricto (RFC 8949) para attestationObject y claves COSE. */
    public static function cborDecode(string $data, int &$offset = 0) {
        $len = strlen($data);
        if ($offset >= $len) {
            throw new \RuntimeException('Datos CBOR truncados.');
        }

        $initial = ord($data[$offset++]);
        $major = $initial >> 5;
        $addInfo = $initial & 0x1F;

        $readLen = static function () use ($data, $len, &$offset, $addInfo): int {
            if ($addInfo < 24) {
                return $addInfo;
            }
            if ($addInfo === 24) {
                if ($offset + 1 > $len) throw new \RuntimeException('CBOR uint8 truncado.');
                return ord($data[$offset++]);
            }
            if ($addInfo === 25) {
                if ($offset + 2 > $len) throw new \RuntimeException('CBOR uint16 truncado.');
                $v = unpack('n', substr($data, $offset, 2))[1];
                $offset += 2;
                return (int)$v;
            }
            if ($addInfo === 26) {
                if ($offset + 4 > $len) throw new \RuntimeException('CBOR uint32 truncado.');
                $v = unpack('N', substr($data, $offset, 4))[1];
                $offset += 4;
                return (int)$v;
            }
            if ($addInfo === 27) {
                if ($offset + 8 > $len) throw new \RuntimeException('CBOR uint64 truncado.');
                $v = unpack('J', substr($data, $offset, 8))[1];
                $offset += 8;
                return (int)$v;
            }
            throw new \RuntimeException('Longitud CBOR no soportada.');
        };

        switch ($major) {
            case 0: // Unsigned int
                return $readLen();

            case 1: // Negative int
                return -1 - $readLen();

            case 2: // Byte string
                $size = $readLen();
                if ($offset + $size > $len) throw new \RuntimeException('CBOR bstr truncado.');
                $out = substr($data, $offset, $size);
                $offset += $size;
                return $out;

            case 3: // Text string
                $size = $readLen();
                if ($offset + $size > $len) throw new \RuntimeException('CBOR tstr truncado.');
                $out = substr($data, $offset, $size);
                $offset += $size;
                return $out;

            case 4: // Array
                $count = $readLen();
                $arr = [];
                for ($i = 0; $i < $count; $i++) {
                    $arr[] = self::cborDecode($data, $offset);
                }
                return $arr;

            case 5: // Map
                $count = $readLen();
                $map = [];
                for ($i = 0; $i < $count; $i++) {
                    $k = self::cborDecode($data, $offset);
                    if (!is_int($k) && !is_string($k)) {
                        throw new \RuntimeException('Clave CBOR inválida en mapa.');
                    }
                    $map[$k] = self::cborDecode($data, $offset);
                }
                return $map;

            case 7: // Primitivos simples
                if ($addInfo === 20) return false;
                if ($addInfo === 21) return true;
                if ($addInfo === 22) return null;
                throw new \RuntimeException('Valor simple CBOR no soportado.');

            default:
                throw new \RuntimeException('Tipo mayor CBOR no soportado.');
        }
    }

    private static function derLen(int $length): string {
        if ($length < 128) {
            return chr($length);
        }
        $bytes = '';
        while ($length > 0) {
            $bytes = chr($length & 0xFF) . $bytes;
            $length >>= 8;
        }
        return chr(0x80 | strlen($bytes)) . $bytes;
    }

    private static function derWrap(int $tag, string $content): string {
        return chr($tag) . self::derLen(strlen($content)) . $content;
    }

    private static function derInt(string $bytes): string {
        $bytes = ltrim($bytes, "\x00");
        if ($bytes === '') {
            $bytes = "\x00";
        }
        if ((ord($bytes[0]) & 0x80) !== 0) {
            $bytes = "\x00" . $bytes;
        }
        return self::derWrap(0x02, $bytes);
    }

    private static function derToPem(string $der): string {
        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    /** Convierte clave pública COSE (ES256 P-256 o RS256) a formato PEM estándar. */
    public static function coseKeyToPem(array $cose): array {
        $kty = $cose[1] ?? null;
        $alg = isset($cose[3]) ? (int)$cose[3] : null;

        // ES256 (EC2 / P-256)
        if ($kty === 2 && ($alg === null || $alg === -7)) {
            $crv = $cose[-1] ?? null;
            $x = $cose[-2] ?? null;
            $y = $cose[-3] ?? null;
            if ($crv !== 1 || !is_string($x) || !is_string($y)) {
                throw new \RuntimeException('Curva o coordenadas ES256 inválidas.');
            }
            $x = str_pad($x, 32, "\x00", STR_PAD_LEFT);
            $y = str_pad($y, 32, "\x00", STR_PAD_LEFT);
            if (strlen($x) !== 32 || strlen($y) !== 32) {
                throw new \RuntimeException('Longitud inválida de punto P-256.');
            }
            $derPrefix = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200');
            $der = $derPrefix . "\x04" . $x . $y;
            return ['pem' => self::derToPem($der), 'alg' => -7];
        }

        // RS256 (RSA)
        if ($kty === 3 && ($alg === null || $alg === -257)) {
            $n = $cose[-1] ?? null;
            $e = $cose[-2] ?? null;
            if (!is_string($n) || !is_string($e) || $n === '' || $e === '') {
                throw new \RuntimeException('Parámetros RSA inválidos.');
            }
            $rsaPubKey = self::derWrap(0x30, self::derInt($n) . self::derInt($e));
            $algId = hex2bin('300d06092a864886f70d0101010500');
            $bitStr = self::derWrap(0x03, "\x00" . $rsaPubKey);
            $spki = self::derWrap(0x30, $algId . $bitStr);
            return ['pem' => self::derToPem($spki), 'alg' => -257];
        }

        throw new \RuntimeException('Algoritmo de clave biométrica no soportado.');
    }

    private static function validateClientData(string $rawClientData, string $expectedType, string $expectedChallengeB64, array $allowedOrigins): array {
        $cd = json_decode($rawClientData, true);
        if (!is_array($cd)) {
            throw new \RuntimeException('clientDataJSON inválido.');
        }
        if (($cd['type'] ?? '') !== $expectedType) {
            throw new \RuntimeException('Tipo de ceremonia WebAuthn inválido.');
        }
        $gotChallenge = (string)($cd['challenge'] ?? '');
        if ($expectedChallengeB64 === '' || !hash_equals($expectedChallengeB64, $gotChallenge)) {
            throw new \RuntimeException('Challenge de seguridad inválido o expirado.');
        }
        $origin = strtolower(rtrim((string)($cd['origin'] ?? ''), '/'));
        $allowedNorm = array_map(static fn(string $o): string => strtolower(rtrim($o, '/')), $allowedOrigins);
        if ($origin === '' || !in_array($origin, $allowedNorm, true)) {
            throw new \RuntimeException('Origen no autorizado para WebAuthn.');
        }
        return $cd;
    }

    /** Verifica la ceremonia de registro (navigator.credentials.create). */
    public static function verifyRegistration(
        string $clientDataB64,
        string $attestationObjB64,
        string $expectedChallengeB64,
        string $rpId,
        array $allowedOrigins
    ): array {
        $rawClientData = self::b64uDecode($clientDataB64);
        self::validateClientData($rawClientData, 'webauthn.create', $expectedChallengeB64, $allowedOrigins);

        $rawAtt = self::b64uDecode($attestationObjB64);
        $attOffset = 0;
        $attObj = self::cborDecode($rawAtt, $attOffset);
        if (!is_array($attObj) || !isset($attObj['authData']) || !is_string($attObj['authData'])) {
            throw new \RuntimeException('attestationObject inválido.');
        }

        $authData = $attObj['authData'];
        if (strlen($authData) < 55) {
            throw new \RuntimeException('authData de registro demasiado corto.');
        }

        $expectedRpHash = hash('sha256', $rpId, true);
        if (!hash_equals($expectedRpHash, substr($authData, 0, 32))) {
            throw new \RuntimeException('rpIdHash no coincide.');
        }

        $flags = ord($authData[32]);
        $flagUP = ($flags & 0x01) !== 0;
        $flagUV = ($flags & 0x04) !== 0;
        $flagAT = ($flags & 0x40) !== 0;
        if (!$flagUP || !$flagUV || !$flagAT) {
            throw new \RuntimeException('La verificación biométrica o de PIN es obligatoria.');
        }

        $signCount = (int)unpack('N', substr($authData, 33, 4))[1];
        $credIdLen = (int)unpack('n', substr($authData, 53, 2))[1];
        if ($credIdLen <= 0 || strlen($authData) < 55 + $credIdLen) {
            throw new \RuntimeException('ID de credencial inválido.');
        }

        $rawCredId = substr($authData, 55, $credIdLen);
        $coseOffset = 55 + $credIdLen;
        $cose = self::cborDecode($authData, $coseOffset);
        if (!is_array($cose)) {
            throw new \RuntimeException('Clave pública COSE inválida.');
        }

        $keyInfo = self::coseKeyToPem($cose);
        $pkey = openssl_pkey_get_public($keyInfo['pem']);
        if ($pkey === false) {
            throw new \RuntimeException('La clave pública generada no es válida.');
        }

        return [
            'credential_id'  => self::b64uEncode($rawCredId),
            'public_key_pem' => $keyInfo['pem'],
            'sign_count'     => $signCount,
            'alg'            => $keyInfo['alg'],
        ];
    }

    /** Verifica la ceremonia de autenticación (navigator.credentials.get) y devuelve el nuevo sign_count. */
    public static function verifyAssertion(
        string $clientDataB64,
        string $authDataB64,
        string $signatureB64,
        string $expectedChallengeB64,
        string $rpId,
        array $allowedOrigins,
        string $publicKeyPem,
        int $storedSignCount
    ): int {
        $rawClientData = self::b64uDecode($clientDataB64);
        self::validateClientData($rawClientData, 'webauthn.get', $expectedChallengeB64, $allowedOrigins);

        $authData = self::b64uDecode($authDataB64);
        if (strlen($authData) < 37) {
            throw new \RuntimeException('authData de acceso inválido.');
        }

        $expectedRpHash = hash('sha256', $rpId, true);
        if (!hash_equals($expectedRpHash, substr($authData, 0, 32))) {
            throw new \RuntimeException('rpIdHash no coincide.');
        }

        $flags = ord($authData[32]);
        $flagUP = ($flags & 0x01) !== 0;
        $flagUV = ($flags & 0x04) !== 0;
        if (!$flagUP || !$flagUV) {
            throw new \RuntimeException('Verificación biométrica o de PIN no completada.');
        }

        $newSignCount = (int)unpack('N', substr($authData, 33, 4))[1];
        if (($storedSignCount > 0 || $newSignCount > 0) && $newSignCount <= $storedSignCount) {
            throw new \RuntimeException('Posible credencial clonada detectada (contador inválido).');
        }

        $rawSignature = self::b64uDecode($signatureB64);
        $signedPayload = $authData . hash('sha256', $rawClientData, true);
        $verified = openssl_verify($signedPayload, $rawSignature, $publicKeyPem, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            throw new \RuntimeException('Firma biométrica inválida.');
        }

        return $newSignCount;
    }

    // ── Métodos PDO (Sentencias preparadas estrictas) ──

    public static function listByUser(PDO $db, int $userId): array {
        self::ensureTable($db);
        $st = $db->prepare(
            "SELECT id, credential_id, dispositivo, creado_en, ultimo_uso
             FROM usuario_webauthn
             WHERE usuario_id = ?
             ORDER BY COALESCE(ultimo_uso, creado_en) DESC, id DESC"
        );
        $st->execute([$userId]);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function findCredentialsByUserId(PDO $db, int $userId): array {
        self::ensureTable($db);
        $st = $db->prepare(
            "SELECT credential_id FROM usuario_webauthn WHERE usuario_id = ? ORDER BY id DESC"
        );
        $st->execute([$userId]);
        return $st->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    public static function findByCredentialId(PDO $db, string $credentialId): ?array {
        self::ensureTable($db);
        $hash = hash('sha256', $credentialId);
        $st = $db->prepare(
            "SELECT id, usuario_id, credential_id, public_key_pem, sign_count, alg, dispositivo
             FROM usuario_webauthn
             WHERE credential_hash = ? AND credential_id = ?
             LIMIT 1"
        );
        $st->execute([$hash, $credentialId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function saveCredential(
        PDO $db,
        int $userId,
        string $credentialId,
        string $publicKeyPem,
        int $signCount,
        int $alg,
        string $dispositivo
    ): int {
        self::ensureTable($db);
        $hash = hash('sha256', $credentialId);
        // Impide secuestrar/sobrescribir una credencial perteneciente a otro usuario
        $stChk = $db->prepare("SELECT id, usuario_id FROM usuario_webauthn WHERE credential_hash = ? LIMIT 1");
        $stChk->execute([$hash]);
        $existing = $stChk->fetch(PDO::FETCH_ASSOC);
        if ($existing && (int)$existing['usuario_id'] !== $userId) {
            throw new \RuntimeException('Esta llave de acceso ya está vinculada a otra cuenta.');
        }

        $cleanDevice = mb_substr(trim($dispositivo) !== '' ? trim($dispositivo) : 'Este dispositivo', 0, 120, 'UTF-8');
        $st = $db->prepare(
            "INSERT INTO usuario_webauthn (usuario_id, credential_hash, credential_id, public_key_pem, sign_count, alg, dispositivo, ultimo_uso)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
                public_key_pem = VALUES(public_key_pem),
                sign_count = VALUES(sign_count),
                alg = VALUES(alg),
                dispositivo = VALUES(dispositivo),
                ultimo_uso = NOW()"
        );
        $st->execute([$userId, $hash, $credentialId, $publicKeyPem, max(0, $signCount), $alg, $cleanDevice]);
        return (int)$db->lastInsertId();
    }

    public static function deleteCredential(PDO $db, int $id, int $userId): bool {
        self::ensureTable($db);
        $st = $db->prepare("DELETE FROM usuario_webauthn WHERE id = ? AND usuario_id = ?");
        $st->execute([$id, $userId]);
        return $st->rowCount() > 0;
    }

    public static function touchUsage(PDO $db, int $id, int $newSignCount): void {
        self::ensureTable($db);
        $st = $db->prepare(
            "UPDATE usuario_webauthn SET sign_count = ?, ultimo_uso = NOW() WHERE id = ?"
        );
        $st->execute([max(0, $newSignCount), $id]);
    }

    public static function detectDeviceLabel(string $ua): string {
        $ua = trim($ua);
        $os = 'Dispositivo';
        if (stripos($ua, 'iPhone') !== false) $os = 'iPhone';
        elseif (stripos($ua, 'iPad') !== false) $os = 'iPad';
        elseif (stripos($ua, 'Android') !== false) $os = 'Android';
        elseif (stripos($ua, 'Windows') !== false) $os = 'Windows';
        elseif (stripos($ua, 'Macintosh') !== false || stripos($ua, 'Mac OS') !== false) $os = 'Mac';
        elseif (stripos($ua, 'Linux') !== false) $os = 'Linux';

        $browser = '';
        if (stripos($ua, 'Edg/') !== false || stripos($ua, 'EdgA/') !== false) $browser = 'Edge';
        elseif (stripos($ua, 'SamsungBrowser') !== false) $browser = 'Samsung Internet';
        elseif (stripos($ua, 'Chrome/') !== false || stripos($ua, 'CriOS/') !== false) $browser = 'Chrome';
        elseif (stripos($ua, 'Firefox/') !== false || stripos($ua, 'FxiOS/') !== false) $browser = 'Firefox';
        elseif (stripos($ua, 'Safari/') !== false) $browser = 'Safari';

        return $browser !== '' ? ($os . ' · ' . $browser) : $os;
    }

    // ── PIN de Acceso Rápido (4 dígitos hasheado + bloqueo tras 5 fallos) ──

    public static function ensurePinTable(PDO $db): void {
        if (function_exists('xpSchemaCacheCheck') && xpSchemaCacheCheck('acceso_rapido_v1')) {
            return;
        }
        $db->exec(
            "CREATE TABLE IF NOT EXISTS usuario_acceso_rapido (
                usuario_id INT PRIMARY KEY,
                pin_hash VARCHAR(255) NOT NULL,
                intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
                bloqueado_hasta DATETIME NULL DEFAULT NULL,
                actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        if (function_exists('xpSchemaCacheMark')) {
            xpSchemaCacheMark('acceso_rapido_v1');
        }
    }

    public static function hasPin(PDO $db, int $userId): bool {
        self::ensurePinTable($db);
        $st = $db->prepare("SELECT 1 FROM usuario_acceso_rapido WHERE usuario_id = ? LIMIT 1");
        $st->execute([$userId]);
        return (bool)$st->fetchColumn();
    }

    public static function getQuickAccessState(PDO $db, int $userId): array {
        self::ensureTable($db);
        self::ensurePinTable($db);
        $hasPin = self::hasPin($db, $userId);
        $st = $db->prepare("SELECT COUNT(*) FROM usuario_webauthn WHERE usuario_id = ?");
        $st->execute([$userId]);
        $bioCount = (int)$st->fetchColumn();
        return [
            'has_pin'        => $hasPin,
            'has_webauthn'   => $bioCount > 0,
            'webauthn_count' => $bioCount,
        ];
    }

    public static function setPin(PDO $db, int $userId, string $pin): void {
        if (!preg_match('/^\d{4}$/', $pin)) {
            throw new \InvalidArgumentException('El PIN debe tener exactamente 4 dígitos.');
        }
        self::ensurePinTable($db);
        $hash = password_hash($pin, PASSWORD_BCRYPT, ['cost' => 11]);
        $st = $db->prepare(
            "INSERT INTO usuario_acceso_rapido (usuario_id, pin_hash, intentos_fallidos, bloqueado_hasta)
             VALUES (?, ?, 0, NULL)
             ON DUPLICATE KEY UPDATE
                pin_hash = VALUES(pin_hash),
                intentos_fallidos = 0,
                bloqueado_hasta = NULL"
        );
        $st->execute([$userId, $hash]);
    }

    public static function deletePin(PDO $db, int $userId): void {
        self::ensurePinTable($db);
        $st = $db->prepare("DELETE FROM usuario_acceso_rapido WHERE usuario_id = ?");
        $st->execute([$userId]);
    }

    public static function verifyPin(PDO $db, int $userId, string $pin): array {
        self::ensurePinTable($db);
        $st = $db->prepare(
            "SELECT pin_hash, intentos_fallidos,
                    GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), bloqueado_hasta)) AS lock_secs
             FROM usuario_acceso_rapido
             WHERE usuario_id = ?
             LIMIT 1"
        );
        $st->execute([$userId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'msg' => 'No tienes un PIN configurado.', 'locked' => false];
        }

        $lockSecs = (int)($row['lock_secs'] ?? 0);
        if ($lockSecs > 0) {
            return [
                'ok'     => false,
                'msg'    => "Demasiados intentos. Espera {$lockSecs}s o usa tu huella / credenciales.",
                'locked' => true,
            ];
        }

        if (!preg_match('/^\d{4}$/', $pin) || !password_verify($pin, (string)$row['pin_hash'])) {
            $next = (int)$row['intentos_fallidos'] + 1;
            if ($next >= 5) {
                $upd = $db->prepare(
                    "UPDATE usuario_acceso_rapido
                     SET intentos_fallidos = 0, bloqueado_hasta = DATE_ADD(NOW(), INTERVAL 2 MINUTE)
                     WHERE usuario_id = ?"
                );
                $upd->execute([$userId]);
                return [
                    'ok'     => false,
                    'msg'    => 'Bloqueado 2 minutos por intentos fallidos. Usa tu huella o "¿Olvidaste tu PIN?".',
                    'locked' => true,
                ];
            }
            $upd = $db->prepare("UPDATE usuario_acceso_rapido SET intentos_fallidos = ?, bloqueado_hasta = NULL WHERE usuario_id = ?");
            $upd->execute([$next, $userId]);
            $left = 5 - $next;
            return [
                'ok'     => false,
                'msg'    => "PIN incorrecto. Te quedan {$left} intentos.",
                'locked' => false,
            ];
        }

        $upd = $db->prepare("UPDATE usuario_acceso_rapido SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE usuario_id = ?");
        $upd->execute([$userId]);
        return ['ok' => true, 'locked' => false];
    }
}
