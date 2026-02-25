<?php
session_start();
require_once '../includes/db.php';

ini_set('display_errors','1');
ini_set('display_startup_errors','1');
error_reporting(E_ALL);

function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function validarCPF($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf); // Remove caracteres não numéricos
    
    if (strlen($cpf) != 11 || preg_match('/(\d)\1{10}/', $cpf)) return false;

    for ($t = 9; $t < 11; $t++) {
        $d = 0;
        for ($c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) return false;
    }
    return true;
}


try {
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success'=>false,'message'=>'Método inválido']); exit;
  }

  
  // Sanitização básica
  $matricula = trim((string)($_POST['matricula'] ?? ''));
  $nome = trim((string)($_POST['nome'] ?? ''));
  $cpf = trim((string)($_POST['cpf'] ?? ''));
  $data_nascimento = trim((string)($_POST['data_nascimento'] ?? ''));
  $sexo = trim((string)($_POST['sexo'] ?? ''));
  $aposentado = isset($_POST['aposentado']) ? 1 : 0;
  $data_aposentadoria = $aposentado ? trim((string)($_POST['data_aposentadoria'] ?? '')) : null;
  $email_pessoal = filter_var($_POST['email_pessoal'] ?? '', FILTER_SANITIZE_EMAIL);
  $email_empresarial = filter_var($_POST['email_empresarial'] ?? '', FILTER_SANITIZE_EMAIL);
  $cargo_id = ($_POST['cargo_id'] ?? '') === '' ? null : (int)$_POST['cargo_id'];
  $data_associacao = trim((string)($_POST['data_associacao'] ?? ''));
  $status_id = (int)($_POST['status_id'] ?? 1);

  // Endereço
  $rua = trim((string)($_POST['rua'] ?? ''));
  $numero = trim((string)($_POST['numero'] ?? ''));
  $bairro = trim((string)($_POST['bairro'] ?? ''));
  $cidade = trim((string)($_POST['cidade'] ?? ''));
  $estado = trim((string)($_POST['estado'] ?? ''));
  $cep = trim((string)($_POST['cep'] ?? ''));
  $complemento = trim((string)($_POST['complemento'] ?? ''));

  // Telefones (arrays)
  $tels_num = $_POST['telefones']['numero'] ?? [];
  $tels_tipo = $_POST['telefones']['tipo'] ?? [];

  // Regras mínimas: matrícula e CPF obrigatórios
  if ($matricula === '' || $cpf === '') {
    echo json_encode(['success'=>false,'message'=>'Matrícula e CPF são obrigatórios.']); exit;
  }

  // Validar CPF se possuir função; se não, ao menos formato básico
  if (function_exists('validarCPF') && !validarCPF($cpf)) {
    echo json_encode(['success'=>false,'message'=>'CPF inválido.']); exit;
  }

  $conn = db_connect();
  $conn->begin_transaction();

  // Checar duplicidade por índices UNIQUE
  $chk = $conn->prepare('SELECT id FROM socios WHERE cpf = ? OR matricula = ? LIMIT 1');
  $chk->bind_param('ss', $cpf, $matricula);
  $chk->execute();
  $du = $chk->get_result()->fetch_assoc();
  if ($du) {
    echo json_encode(['success'=>false,'message'=>'CPF ou matrícula já cadastrados.']); 
    $conn->rollback();
    exit;
  }

  // Inserir sócio
  $sqlSoc = 'INSERT INTO socios (matricula, nome, cpf, data_nascimento, sexo, aposentado, data_aposentadoria, email_pessoal, email_empresarial, cargo_id, data_associacao, status_id)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)';
  $stSoc = $conn->prepare($sqlSoc);
  // Tipos: s s s s s i s s s i s i
  $cargoBind = $cargo_id === null ? null : $cargo_id;
  $dataAposBind = $data_aposentadoria ?: null;

  $stSoc->bind_param(
    'sssssisssisi',
    $matricula,
    $nome,
    $cpf,
    $data_nascimento,
    $sexo,
    $aposentado,
    $dataAposBind,
    $email_pessoal,
    $email_empresarial,
    $cargoBind,
    $data_associacao,
    $status_id
  );
  // Acima, espaços no formato são apenas para legibilidade; remova se seu PHP reclamar.

  if (!$stSoc->execute()) {
    $msg = $stSoc->error ?: 'Falha ao inserir sócio.';
    throw new Exception($msg);
  }
  $socio_id = (int)$conn->insert_id;

  // Upload de foto (opcional)
  $foto_path = null;
  if (!empty($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
    $f = $_FILES['foto'];
    if ($f['error'] !== UPLOAD_ERR_OK) {
      throw new Exception('Falha no upload da foto.');
    }
    if ($f['size'] > 5 * 1024 * 1024) {
      throw new Exception('Foto acima de 5 MB.');
    }
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    $allow = ['jpg','jpeg','png','gif','webp'];
    if (!in_array($ext, $allow, true)) {
      throw new Exception('Extensão de foto não permitida.');
    }
    // Caminho destino
    $baseDir = realpath(__DIR__ . '/../images');
    if ($baseDir === false) throw new Exception('Diretório de imagens inválido.');
    $nomeArq = 'socio_'.$socio_id.'_'.bin2hex(random_bytes(4)).'.'.$ext;
    $dest = $baseDir . DIRECTORY_SEPARATOR . $nomeArq;

    if (!move_uploaded_file($f['tmp_name'], $dest)) {
      throw new Exception('Não foi possível salvar a foto.');
    }
    // Caminho relativo para salvar na tabela (ex: images/arquivo.ext)
    $foto_path = $nomeArq;

    $upFoto = $conn->prepare('UPDATE socios SET foto = ? WHERE id = ?');
    $upFoto->bind_param('si', $foto_path, $socio_id);
    if (!$upFoto->execute()) {
      throw new Exception('Falha ao vincular a foto.');
    }
  }

  // Endereço (opcional: insere apenas se houver dados relevantes)
  $temEndereco = ($rua !== '' || $numero !== '' || $bairro !== '' || $cidade !== '' || $estado !== '' || $cep !== '' || $complemento !== '');
  if ($temEndereco) {
    $sqlEnd = 'INSERT INTO enderecos (socio_id, rua, numero, bairro, cidade, estado, cep, complemento)
               VALUES (?,?,?,?,?,?,?,?)';
    $stEnd = $conn->prepare($sqlEnd);
    $stEnd->bind_param('isssssss', $socio_id, $rua, $numero, $bairro, $cidade, $estado, $cep, $complemento);
    if (!$stEnd->execute()) {
      throw new Exception($stEnd->error ?: 'Falha ao salvar endereço.');
    }
  }

  // Telefones: filtra pares válidos
  if (is_array($tels_num) && is_array($tels_tipo)) {
    $sqlTel = 'INSERT INTO telefones (socio_id, numero, tipo) VALUES (?,?,?)';
    $stTel = $conn->prepare($sqlTel);
    $qt = max(count($tels_num), count($tels_tipo));
    for ($i=0; $i<$qt; $i++) {
      $n = trim((string)($tels_num[$i] ?? ''));
      $t = trim((string)($tels_tipo[$i] ?? ''));
      if ($n === '' || $t === '') continue;
      // Opcional: sanitizar número (somente dígitos)
      $n = preg_replace('/\D+/', '', $n);
      if ($n === '') continue;
      $stTel->bind_param('iss', $socio_id, $n, $t);
      if (!$stTel->execute()) {
        throw new Exception($stTel->error ?: 'Falha ao salvar telefone.');
      }
    }
  }

  $conn->commit();
  echo json_encode([
    'success'=>true,
    'message'=>'Sócio cadastrado com sucesso.',
    'socio_id'=>$socio_id,
    'foto'=>$foto_path
  ]);
} catch (Throwable $e) {
  if (isset($conn) && $conn instanceof mysqli) { $conn->rollback(); }
  // Log interno e retorno claro ao front
  error_log('process_add_socio erro: '.$e->getMessage());
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
