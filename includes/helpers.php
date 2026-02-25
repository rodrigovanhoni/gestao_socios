<?php


if (session_status() === PHP_SESSION_NONE) { session_start(); } // garante sessão

function csrf_token_generate(): string {
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $token;
    $_SESSION['csrf_token_time'] = time();
    return $token;
}

function csrf_token_validate(?string $token, int $ttlSeconds = 900): bool {
    if (!$token || empty($_SESSION['csrf_token'])) return false;
    if (!hash_equals($_SESSION['csrf_token'], $token)) return false;
    if (!isset($_SESSION['csrf_token_time'])) return false;
    if ((time() - $_SESSION['csrf_token_time']) > $ttlSeconds) return false;
    //unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
    return true;
}

$feriados = ['2025-01-01','2025-02-25'];

function sanitize_output(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rate_limit_check(string $key, int $limit, int $windowSeconds): bool {
    // Usa sessão para simplicidade; pode usar DB se preferir
    $now = time();
    if (!isset($_SESSION['rate'][$key])) {
        $_SESSION['rate'][$key] = ['count'=>1, 'start'=>$now];
        return true;
    }
    $bucket = &$_SESSION['rate'][$key];
    if (($now - $bucket['start']) > $windowSeconds) {
        $bucket = ['count'=>1, 'start'=>$now];
        return true;
    }
    if ($bucket['count'] >= $limit) return false;
    $bucket['count']++;
    return true;
}

// Função para formatar datas
function format_date($date, $format = 'd/m/Y') {
    return date($format, strtotime($date));
}

function format_date2($date, $format = 'Y-m-d') {
    return date($format, strtotime($date));
}
// Função para escapar dados (prevenção de XSS)
function escape($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// Função para verificar se o usuário está logado
function is_logged_in() {
    return isset($_SESSION['user_id']); // Supondo que o ID do usuário está na sessão
}

// Função para redirecionar com cabeçalho
function redirect($url) {
    header("Location: $url");
    exit;
}

// Função de debug (opcional, apenas para desenvolvimento)
function debug($data) {
    echo '<pre>';
    print_r($data);
    echo '</pre>';
}
