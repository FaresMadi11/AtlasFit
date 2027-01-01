<?php
// core/csrf.php

function csrfGenerate(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfValidate(): bool {
    $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
    if ($sessionToken === '') {
        return false;
    }
    $rawPost = $_POST['csrf_token'] ?? null;
    $rawHdr  = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    $token = is_scalar($rawPost) && (string)$rawPost !== ''
        ? (string)$rawPost
        : (is_scalar($rawHdr) && (string)$rawHdr !== '' ? (string)$rawHdr : '');
    if ($token === '') {
        $raw = file_get_contents('php://input');
        if ($raw) {
            $data = json_decode($raw, true);
            if (is_array($data) && isset($data['csrf_token']) && is_scalar($data['csrf_token'])) {
                $token = (string)$data['csrf_token'];
            }
        }
    }
    if ($token === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

function csrfCheck(): void {
    if (!csrfValidate()) {
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
               || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))
               || (!empty($_SERVER['CONTENT_TYPE']) && str_contains($_SERVER['CONTENT_TYPE'], 'application/json'));

        if (!$isAjax && !empty($_POST)) {
            if (function_exists('setFlash') && function_exists('redirect')) {
                setFlash('error', 'Sesión o token expirado. Por favor, intenta de nuevo.');
                redirect('auth/login');
            }
        }
        jsonOut(false, 'Token CSRF inválido.', [], 403);
    }
}

/** Alias para compatibilidad con controladores */
function requireCSRF(): void {
    csrfCheck();
}

