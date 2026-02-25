<?php
// modules/carteirinha/gerar_token.php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');


  require_once __DIR__ . '/../includes/db.php';
  require_once __DIR__ . '/../includes/helpers.php';



try {
  if (session_status() === PHP_SESSION_NONE) session_start();

  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    throw new Exception('Método inválido.');
  }

  $conn = db_connect();

  $cpf =  $_POST['cpf'] ?? '';
 
  if ($cpf === '' || strlen($cpf) < 11) throw new Exception('CPF inválido.');

  // Busca sócio por CPF
  $s = $conn->prepare("SELECT id, email_empresarial FROM socios WHERE cpf = ? LIMIT 1");
  if (!$s) throw new Exception('Falha ao preparar busca do sócio.');
  $s->bind_param('s', $cpf);
  $s->execute();
  $soc = $s->get_result()->fetch_assoc();
  if (!$soc) throw new Exception('Sócio não encontrado com esse CPF.');


  $socio_id = (int)$soc['id'];
  $email = trim((string)($soc['email_empresarial'] ?? ''));
 

  // Guarda contexto para tela de confirmação
  $_SESSION['carteirinha_pendente'] = [
    'socio_id' => $socio_id,
    'cpf'      => $cpf
  ];

  // Redireciona para confirmação
  header('Location: confirmar.php');
  exit;

} catch (Throwable $e) {
  // Feedback simples em HTML (ajuste para sua view/layout padrão)
  echo '<div style="padding:1rem; font-family:sans-serif">';
  echo '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
  echo '<p><a href="carteirinha.php">Voltar</a></p>';
  echo '</div>';
}
