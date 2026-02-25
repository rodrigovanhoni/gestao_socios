<?php

ob_start();
// Retorna JSON
header('Content-Type: application/json');
require_once '../includes/db.php';
require_once '../includes/envia_email.php';



function upload_foto_dependente_custom(array $file, int $dependente_id = 0): ?string {
  if (!empty($file['error']) && $file['error'] !== UPLOAD_ERR_OK) return null;

  $max_file_size = 5 * 1024 * 1024; // 5MB
  if ($file['size'] > $max_file_size) {
    throw new Exception("O tamanho da imagem do dependente deve ser no máximo 5 MB.");
  }

  $extensao = pathinfo($file['name'], PATHINFO_EXTENSION);
  $extensao = preg_replace('/[^a-z0-9]/i', '', $extensao) ?: 'jpg';

  $nome_arquivo = 'dep_' . ($dependente_id ?: uniqid()) . '_' . time() . '.' . strtolower($extensao);
  $dir = __DIR__ . '/../images/dependentes';
  if (!is_dir($dir)) mkdir($dir, 0777, true);
  $destino = $dir . '/' . $nome_arquivo;

  if (!is_uploaded_file($file['tmp_name'])) return null;
  if (move_uploaded_file($file['tmp_name'], $destino)) {
    return $nome_arquivo;
  }
  return null;
}

function upload_doc_dependente_custom(array $file, int $dependente_id = 0): ?string {
  if (!empty($file['error']) && $file['error'] !== UPLOAD_ERR_OK) return null;

  $max_file_size = 5 * 1024 * 1024; // 5MB
  if ($file['size'] > $max_file_size) {
    throw new Exception("O tamanho da imagem do dependente deve ser no máximo 5 MB.");
  }

  $extensao = pathinfo($file['name'], PATHINFO_EXTENSION);
  $extensao = preg_replace('/[^a-z0-9]/i', '', $extensao) ?: 'jpg';

  $nome_arquivo = 'dep_' . ($dependente_id ?: uniqid()) . '_' . time() . '.' . strtolower($extensao);
  $dir = __DIR__ . '/../docs/dependentes';
  if (!is_dir($dir)) mkdir($dir, 0777, true);
  $destino = $dir . '/' . $nome_arquivo;

  if (!is_uploaded_file($file['tmp_name'])) return null;
  if (move_uploaded_file($file['tmp_name'], $destino)) {
    return $nome_arquivo;
  }
  return null;
}

// Normaliza arquivo de foto: aceita 'foto' direto ou 'dependentes[foto][]'
function get_uploaded_foto(): ?array {
  if (!empty($_FILES['foto']['name'])) {
    return [
      'name' => $_FILES['foto']['name'],
      'type' => $_FILES['foto']['type'],
      'tmp_name' => $_FILES['foto']['tmp_name'],
      'error' => $_FILES['foto']['error'],
      'size' => $_FILES['foto']['size'],
      '_key' => 'foto'
    ];
  }
  if (!empty($_FILES['dependentes']['name']['foto'][0])) {
    return [
      'name' => $_FILES['dependentes']['name']['foto'][0],
      'type' => $_FILES['dependentes']['type']['foto'][0],
      'tmp_name' => $_FILES['dependentes']['tmp_name']['foto'][0],
      'error' => $_FILES['dependentes']['error']['foto'][0],
      'size' => $_FILES['dependentes']['size']['foto'][0],
      '_key' => 'dependentes.foto.0'
    ];
  }
  return null;
}


function get_uploaded_doc(): ?array {
  if (!empty($_FILES['documentos']['name'])) {
    return [
      'name' => $_FILES['documentos']['name'],
      'type' => $_FILES['documentos']['type'],
      'tmp_name' => $_FILES['documentos']['tmp_name'],
      'error' => $_FILES['documentos']['error'],
      'size' => $_FILES['documentos']['size'],
      '_key' => 'documentos'
    ];
  }
  if (!empty($_FILES['documentacao']['name'])) {
    return [
      'name' => $_FILES['documentacao']['name'],
      'type' => $_FILES['documentacao']['type'],
      'tmp_name' => $_FILES['documentacao']['tmp_name'],
      'error' => $_FILES['documentacao']['error'],
      'size' => $_FILES['documentacao']['size'],
      '_key' => 'documentacao'
    ];
  }
  if (!empty($_FILES['dependentes']['name']['documentos'][0])) {
    return [
      'name' => $_FILES['dependentes']['name']['documentos'][0],
      'type' => $_FILES['dependentes']['type']['documentos'][0],
      'tmp_name' => $_FILES['dependentes']['tmp_name']['documentos'][0],
      'error' => $_FILES['dependentes']['error']['documentos'][0],
      'size' => $_FILES['dependentes']['size']['documentos'][0],
      '_key' => 'dependentes.documentos.0'
    ];
  }
  if (!empty($_FILES['dependentes']['name']['documentacao'][0])) {
    return [
      'name' => $_FILES['dependentes']['name']['documentacao'][0],
      'type' => $_FILES['dependentes']['type']['documentacao'][0],
      'tmp_name' => $_FILES['dependentes']['tmp_name']['documentacao'][0],
      'error' => $_FILES['dependentes']['error']['documentacao'][0],
      'size' => $_FILES['dependentes']['size']['documentacao'][0],
      '_key' => 'dependentes.documentacao.0'
    ];
  }
  return null;
}

try {
  

$conn = db_connect();

// Parentescos
$parentescos = [];
  $st3 = $conn->prepare("SELECT id,nome FROM parentescos ORDER BY nome ASC");
  $st3->execute(); 
  $parentescos = $st3->get_result()->fetch_all(MYSQLI_ASSOC); 
  $st3->close();

// Helpers do backend para mapear parentescos no front
function par_nome($parentescos, $id) {
  foreach ($parentescos as $p) 
  if ((int)$p['id'] === (int)$id) 
    return $p['nome'];
  return '';
}

$id = isset($_POST['dependentes_id']) ? intval($_POST['dependentes_id']) : (isset($_POST['dependentes']['id'][0]) ? intval($_POST['dependentes']['id'][0]) : 0);
$socio_id = intval($_POST['socio_id'] ?? 0);
 
$nome           = $_POST['dependentes']['nome'][0] ?? '';
$data_nascimento= $_POST['dependentes']['data_nascimento'][0] ?? '';
$documento      = $_POST['dependentes']['documento'][0] ?? '';
$parentesco     = $_POST['dependentes']['parentesco'][0] ?? '';
$foto_atual     = $_POST['dependentes']['foto_atual'][0] ?? '';

$isNovo = ($id <= 0);


if (!$socio_id || !$nome || !$parentesco) {
    ob_clean();
    echo json_encode(['success'=>false, 'message'=>'Dados obrigatórios ausentes.']);
    exit;
}

if (!$data_nascimento) { echo json_encode(['success'=>false,'message'=>'Data de nascimento obrigatória.']); exit; }
if (!$documento) { echo json_encode(['success'=>false,'message'=>'CPF obrigatório.']); exit; }


// Checagem de obrigatoriedade apenas para novos
if ($isNovo) {
    $temFoto = !empty($_FILES['foto']['name']) || !empty($_FILES['dependentes']['name']['foto'][0]);
    $temDocs = false;

    if (!empty($_FILES['documentos']['name'])) {
        $temDocs = is_array($_FILES['documentos']['name'])
            ? count(array_filter($_FILES['documentos']['name'])) > 0
            : true;
    } elseif (!empty($_FILES['dependentes']['name']['documentos'])) {
        $names = $_FILES['dependentes']['name']['documentos'];
        $temDocs = is_array($names) ? count(array_filter($names)) > 0 : !empty($names);
    } elseif (!empty($_FILES['documentacao']['name'])) {
        $temDocs = is_array($_FILES['documentacao']['name'])
            ? count(array_filter($_FILES['documentacao']['name'])) > 0
            : true;
    } elseif (!empty($_FILES['dependentes']['name']['documentacao'])) {
        $names = $_FILES['dependentes']['name']['documentacao'];
        $temDocs = is_array($names) ? count(array_filter($names)) > 0 : !empty($names);
    }

    if (!$temFoto) { throw new Exception('Foto obrigatória.'); }
    if (!$temDocs) { throw new Exception('Envie pelo menos um documento.'); }
}




$stmt = $conn->prepare("SELECT id FROM dependentes WHERE documento = ? and id != ?");
$stmt->bind_param("si", $documento,$id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    ob_clean();
    echo json_encode(['success'=>false, 'message'=>'CPF já cadastrado']);
    exit;
}

$arquivo_foto = get_uploaded_foto();

$arquivo_doc = get_uploaded_doc();

// Foto
$foto = $foto_atual;
if ($arquivo_foto) {
  // Adapta upload_foto_dependente para aceitar o array diretamente
  $foto = upload_foto_dependente_custom($arquivo_foto, $id); 

}

session_start();
$tipo=0;

if ($id > 0) 
{
    $st = $conn->prepare("SELECT status FROM dependentes WHERE id=? LIMIT 1");
        $st->bind_param('i', $id);
        $st->execute();
        $status = $st->get_result()->fetch_assoc()['status'] ?? 'pendente';
    // Atualiza dependente existente
    if($status !== 'pendente')
    {
       $stmt = $conn->prepare("UPDATE dependentes SET nome=?, foto=? WHERE id=?");
       $stmt->bind_param("ssi", $nome, $foto, $id);
       $tipo=1;
    }
    else{
       $stmt = $conn->prepare("UPDATE dependentes SET nome=?, foto=?, data_nascimento=?, documento=?, parentesco=?
         WHERE id=?");
       $stmt->bind_param("sssssi", $nome, $foto, $data_nascimento, $documento, $parentesco,$id);
       $tipo=2;
    }
    $ok = $stmt->execute();
    $foto_url = $foto ? 'images/dependentes/'.$foto : null;
    ob_clean();
    echo json_encode([
        'success' => $ok,
        'dependente_id' => $id,
        'foto_url' => $foto_url,
        'nome' => $nome,
        'data_nascimento' => $data_nascimento,
        'documento' => $documento,
        'parentesco' => $parentesco,
        'foto' => $foto,
        'tipo' => $tipo
    ]);
} 
else 
{

    $stmt = $conn->prepare("INSERT INTO dependentes (socio_id, nome, data_nascimento, documento, parentesco, foto) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $socio_id, $nome, $data_nascimento, $documento, $parentesco, $foto);
    $ok = $stmt->execute();
    if (!$ok) {
        file_put_contents('log_sql.txt', "Erro MySQL: " . $stmt->error . PHP_EOL, FILE_APPEND);
    }
    $novo_id = $stmt->insert_id;
    $foto_url = $foto ? 'images/dependentes/'.$foto : null;

    // E-mails para diretores apenas em novo cadastro
    
        $s = $conn->prepare("SELECT nome FROM socios WHERE id=? LIMIT 1");
        $s->bind_param('i', $socio_id);
        $s->execute();
        $sNome = $s->get_result()->fetch_assoc()['nome'] ?? 'Sócio';

        // Ajuste o critério conforme seu schema de usuários
        $rs = $conn->query("SELECT a.nome, a.email_pessoal, b.username FROM socios a inner join usuarios b on a.id = b.socio_id WHERE tipo_usuario='diretor' AND a.email_pessoal <> ''");
        if ($rs) {
            $assunto = 'Novo dependente cadastrado para homologação';
            // Ajuste a URL abaixo para o seu sistema
            while ($u = $rs->fetch_assoc()) {
                $nomP = htmlspecialchars(par_nome($parentescos, $parentesco));
                $corpo = "Foi cadastrado um novo dependente para {$sNome}.\nDependente: {$nome} ({$nomP}).\nAcesse o sistema para homologar";
                // Usa helper existente
                
                enviaEmail($u['email_pessoal'], $u['username'], $assunto, nl2br($corpo));
            }
        }
   

    ob_clean();
    echo json_encode([
        'success' => $ok,
        'dependente_id' => $novo_id,
        'foto_url' => $foto_url,
        'nome' => $nome,
        'data_nascimento' => $data_nascimento,
        'documento' => $documento,
        'parentesco' => $parentesco,
        'foto' => $foto
    ]);
}

// Upload de documentos múltiplos
$baseDir = realpath(__DIR__ . '/..');
$dep_id = $novo_id ?? $id;

// Sugestão: manter em images/dependentes/docs/{id}
$docsBase = $baseDir . "/images/dependentes/docs/{$dep_id}";
if (!is_dir($docsBase)) @mkdir($docsBase, 0777, true);


    $docsNovos = 0;
    $acceptDocs = ['pdf','jpg','jpeg','png','webp'];

$moveDocs = function($keyBase, $subKey = null) use ($docsBase, &$docsNovos) {
  $accept = ['pdf','jpg','jpeg','png','webp'];
  if ($subKey === null) {
    if (empty($_FILES[$keyBase]['name'])) return;
    $names = $_FILES[$keyBase]['name'];
    $tmps  = $_FILES[$keyBase]['tmp_name'];
  } else {
    if (empty($_FILES[$keyBase]['name'][$subKey])) return;
    $names = $_FILES[$keyBase]['name'][$subKey];
    $tmps  = $_FILES[$keyBase]['tmp_name'][$subKey];
  }
  if (is_array($names)) {
    foreach ($names as $i => $n) {
      if (!$n) continue;
      $ext = strtolower(pathinfo($n, PATHINFO_EXTENSION));
      if (!in_array($ext, $accept, true)) continue;
      $safe = preg_replace('/[^a-zA-Z0-9_\-\.]+/', '_', $n);
      if (is_uploaded_file($tmps[$i])) {
        move_uploaded_file($tmps[$i], $docsBase . '/' . $safe);
        $docsNovos++;
      }
    }
  } else if ($names) {
    $ext = strtolower(pathinfo($names, PATHINFO_EXTENSION));
    if (in_array($ext, $accept, true) && is_uploaded_file($tmps)) {
      $safe = preg_replace('/[^a-zA-Z0-9_\-\.]+/', '_', $names);
      move_uploaded_file($tmps, $docsBase . '/' . $safe);
      $docsNovos++;
    }
  }
};

// documentos diretos
$docsNovos = 0;
$moveDocs('documentos', null);
$moveDocs('documentacao', null);
// documentos dentro de dependentes[..]
$moveDocs('dependentes', 'documentos');
$moveDocs('dependentes', 'documentacao');

exit;
} catch (Throwable $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => $id.$e->getMessage()]);
    exit;
}