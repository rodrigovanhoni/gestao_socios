<?php
// modules/upload_docs_dependente.php
ob_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../includes/db.php';
// Se houver controle de sessão/perfil para sócio:
session_start();
try {
  // Identifique o sócio logado; ajuste conforme seu sistema
  // Se você usa $_SESSION['socio_id'] para o painel do sócio:
  $socioId = $_SESSION['veic_socio_id'] ?? null;
  if (!$socioId) throw new Exception('Acesso negado.');

  // Entrada
  $depId = intval($_POST['dependente_id'] ?? 0);
  if ($depId <= 0) throw new Exception('ID do dependente inválido.');

  // Conexão
  $conn = db_connect();

  // Confirma propriedade e status pendente
  $st = $conn->prepare("SELECT socio_id, status FROM dependentes WHERE id=? LIMIT 1");
  $st->bind_param('i', $depId);
  $st->execute();
  $row = $st->get_result()->fetch_assoc();
  if (!$row) throw new Exception('Dependente não encontrado.');
  if ((int)$row['socio_id'] !== (int)$socioId) throw new Exception('Sem permissão para este dependente.');
  if (strtolower($row['status']) !== 'pendente') throw new Exception('Apenas dependentes pendentes permitem anexar documentos.');

  // Verifica arquivos enviados
  $temArquivos = false;
  foreach (['documentos', 'documentacao', 'dependentes'] as $k) {
    if (!empty($_FILES[$k]['name'])) { $temArquivos = true; break; }
  }
  if (!$temArquivos) throw new Exception('Nenhum arquivo enviado.');

  // Pasta destino: images/dependentes/docs/{id}
  $baseDir = realpath(__DIR__ . '/..');        // raiz do painel
  $docsDir = $baseDir . "/images/dependentes/docs/" . $depId;
  if (!is_dir($docsDir)) @mkdir($docsDir, 0777, true);

  $accept = ['pdf','jpg','jpeg','png','webp','gif'];
  $maxMB  = 5 * 1024 * 1024;
  $salvos = 0;

  // Helper para mover (aceita forma direta e nested)
  $mover = function($keyBase, $subKey = null) use ($accept, $maxMB, $docsDir, &$salvos) {
    if (!isset($_FILES[$keyBase])) return;

    if ($subKey === null) {
      $names = $_FILES[$keyBase]['name'] ?? null;
      $tmps  = $_FILES[$keyBase]['tmp_name'] ?? null;
      $errs  = $_FILES[$keyBase]['error'] ?? null;
      $sizes = $_FILES[$keyBase]['size'] ?? null;
    } else {
      $names = $_FILES[$keyBase]['name'][$subKey] ?? null;
      $tmps  = $_FILES[$keyBase]['tmp_name'][$subKey] ?? null;
      $errs  = $_FILES[$keyBase]['error'][$subKey] ?? null;
      $sizes = $_FILES[$keyBase]['size'][$subKey] ?? null;
    }

    if (!$names) return;

    $processOne = function($name, $tmp, $err, $size) use ($accept, $maxMB, $docsDir, &$salvos) {
      if (!$name) return;
      if (!empty($err) && $err !== UPLOAD_ERR_OK) return;
      if ($size > $maxMB) return;
      $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
      if (!in_array($ext, $accept, true)) return;
      if (!is_uploaded_file($tmp)) return;
      $safe = preg_replace('/[^a-zA-Z0-9_\-\.]+/', '_', $name);
      // Em caso de colisão de nome, renomeia
      $dest = $docsDir . '/' . $safe;
      if (file_exists($dest)) {
        $base = pathinfo($safe, PATHINFO_FILENAME);
        $ext2 = pathinfo($safe, PATHINFO_EXTENSION);
        $safe = $base . '_' . time() . '.' . $ext2;
        $dest = $docsDir . '/' . $safe;
      }
      if (move_uploaded_file($tmp, $dest)) $salvos++;
    };

    if (is_array($names)) {
      foreach ($names as $i => $n) {
        $processOne($n, $tmps[$i] ?? null, $errs[$i] ?? null, $sizes[$i] ?? 0);
      }
    } else {
      $processOne($names, $tmps, $errs, $sizes);
    }
  };

  // Aceita nomes diretos
  $mover('documentos', null);
  $mover('documentacao', null);
  // Aceita dentro de dependentes[..]
  $mover('dependentes', 'documentos');
  $mover('dependentes', 'documentacao');

  if ($salvos < 1) throw new Exception('Nenhum arquivo válido foi salvo.');

  ob_clean();
  echo json_encode(['success' => true, 'message' => 'Upload concluído', 'count' => $salvos]);
  exit;
} catch (Throwable $e) {
  ob_clean();
  echo json_encode(['success' => false, 'message' => $e->getMessage()]);
  exit;
}
