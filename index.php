<?php
// index.php — Router simples com suporte a subpastas em modules/

declare(strict_types=1);

session_start();
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/helpers.php';

// Rotas públicas (não exigem login)
$public_routes = [
  'login',
  'logout',
  '404',
  // adicione outras rotas públicas aqui se necessário
];

// Helper para montar URLs de rota
function build_url(string $route, array $params = []): string {
  $params = array_merge(['route' => $route], $params);
  return 'index.php?'.http_build_query($params);
}

// Obtém e normaliza a rota
$route = isset($_GET['route']) ? trim((string)$_GET['route']) : 'home';
$route = str_replace('\\', '/', $route);   // normaliza separador
$route = preg_replace('#/+#', '/', $route); // evita barras duplicadas
$route = ltrim($route, '/');                // remove / inicial
$route = str_replace('..', '', $route);     // evita subir diretórios

// Regra: rota deve corresponder a modules/<rota>.php
$module_path = __DIR__.'/modules/'.$route.'.php';

// Verifica se a rota requer login
if (!in_array($route, $public_routes, true)) {
  if (!isset($_SESSION['user_id'])) {
    // Guarda a URL desejada para redirecionar após login (opcional)
    $_SESSION['after_login_redirect'] = $_SERVER['REQUEST_URI'] ?? build_url('home');
    header('Location: '.build_url('login'));
    exit;
  }
}

// Carrega o módulo se existir
if (is_file($module_path)) {
  include $module_path;
  exit;
}

// Caso o arquivo não exista, tenta fallback:
// 1) Se a rota for um diretório, procurar por index.php dentro dele
$as_dir_index = __DIR__.'/modules/'.$route.'/index.php';
if (is_file($as_dir_index)) {
  include $as_dir_index;
  exit;
}

// 2) Loga o erro de rota inválida para diagnóstico
error_log('[Router] Módulo não encontrado para a rota: '.$route.' — Path: '.$module_path);

// 3) Carrega 404
include __DIR__.'/modules/404.php';
exit;
