<?php
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/envia_email.php';
session_start();

header('Content-Type: application/json; charset=utf-8');

try {
    $conn = db_connect();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $dep_id   = intval($_POST['dependentes_id'] ?? ($_POST['dependentes']['id'][0] ?? 0));
    $socio_id = intval($_POST['socio_id'] ?? 0);

    // Compat: aceita tanto POST plano quanto dependentes[campos][0]
    $nome   = trim($_POST['nome'] ?? ($_POST['dependentes']['nome'][0] ?? ''));
    $nasc   = trim($_POST['data_nascimento'] ?? ($_POST['dependentes']['data_nascimento'][0] ?? ''));
    $doc    = trim($_POST['documento'] ?? ($_POST['dependentes']['documento'][0] ?? ''));
    $parent = strtolower(trim($_POST['parentesco'] ?? ($_POST['dependentes']['parentesco'][0] ?? '')));
    $foto_atual = $_POST['dependentes']['foto_atual'][0] ?? '';

    if (!$socio_id || $nome === '' || $parent === '') {
        throw new Exception('Dados obrigatórios ausentes: sócio, nome e parentesco.');
    }

    // Parentescos permitidos
    $permitidos = ['filho','conjuge','pai','mae','neto'];
    if (!in_array($parent, $permitidos, true)) {
        throw new Exception('Parentesco inválido. Use: filho, conjuge, pai, mae ou neto.');
    }

    if ($nasc !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $nasc)) {
        throw new Exception('Data de nascimento inválida (use YYYY-MM-DD).');
    }

    // Unicidade de documento (CPF) entre dependentes, exceto o próprio em edição
    if ($doc !== '') {
        $st = $conn->prepare("SELECT id FROM dependentes WHERE documento = ? AND id <> ?");
        $st->bind_param('si', $doc, $dep_id);
        $st->execute();
        if ($st->get_result()->num_rows > 0) {
            throw new Exception('CPF já cadastrado para outro dependente.');
        }
    }

    $isNovo = ($dep_id <= 0);

    // Estado atual (para obrigatoriedade na edição)
    $jaTemFoto = false;
    $docsExist = 0;

    if (!$isNovo) {
        $q = $conn->prepare("SELECT foto FROM dependentes WHERE id=? AND socio_id=? LIMIT 1");
        $q->bind_param('ii', $dep_id, $socio_id);
        $q->execute();
        $cur = $q->get_result()->fetch_assoc();
        if (!$cur) throw new Exception('Dependente não encontrado.');
        $jaTemFoto = !empty($cur['foto']);

        $docsDir = __DIR__ . "/../images/dependentes/docs/{$dep_id}";
        if (is_dir($docsDir)) {
            $files = array_values(array_filter(scandir($docsDir), fn($f)=>$f!=='.' && $f!=='..'));
            $docsExist = count($files);
        }
    }

    // Flags de upload na requisição
    $temFotoUpload = !empty($_FILES['foto']['name']) || (!empty($_FILES['dependentes']['name']['foto'][0]));
    // Normaliza múltiplos documentos (documentos[] ou dependentes[documentos][] opcional)
    $temDocsUpload = false;
    if (!empty($_FILES['documentos']['name'])) {
        $temDocsUpload = is_array($_FILES['documentos']['name'])
            ? count(array_filter($_FILES['documentos']['name'])) > 0
            : true;
    } elseif (!empty($_FILES['dependentes']['name']['documentos'])) {
        // Caso tenha sido enviado como matriz dentro de dependentes (menos comum)
        $names = $_FILES['dependentes']['name']['documentos'];
        if (is_array($names)) {
            $temDocsUpload = count(array_filter($names)) > 0;
        } else {
            $temDocsUpload = !empty($names);
        }
    }

    // Regras: novo exige foto e ao menos 1 documento; edição exige se ainda não existir
    if ($isNovo) {
        if (!$temFotoUpload)   throw new Exception('Foto obrigatória para novo dependente.');
        if (!$temDocsUpload)   throw new Exception('Anexe ao menos um documento para novo dependente.');
    } else {
        if (!$jaTemFoto && !$temFotoUpload)     throw new Exception('Envie a foto do dependente.');
        if ($docsExist <= 0 && !$temDocsUpload) throw new Exception('Anexe ao menos um documento.');
    }

    // Inserção/atualização registro base
    if ($isNovo) {
        $st = $conn->prepare("INSERT INTO dependentes (socio_id, nome, data_nascimento, 
            documento, parentesco, status) VALUES (?,?,?,?,?, 'pendente')");
        $st->bind_param('issss', $socio_id, $nome, $nasc, $doc, $parent);
        $st->execute();
        $dep_id = $st->insert_id;
    } else {
        $st = $conn->prepare("UPDATE dependentes SET nome=?, data_nascimento=?, documento=?, parentesco=? WHERE id=? AND socio_id=?");
        $st->bind_param('ssssii', $nome, $nasc, $doc, $parent, $dep_id, $socio_id);
        $st->execute();
    }

    // Caminhos: foto continua em images/dependentes; docs em images/dependentes/docs/{id}
    $fotoFinal = null;
    $imgDir = __DIR__ . '/../images/dependentes';
    if (!is_dir($imgDir)) @mkdir($imgDir, 0777, true);

    // Upload da foto (compatível com input simples ou dependentes[foto][] primeiro índice)
    $fotoFile = null;
    if (!empty($_FILES['foto']['name'])) {
        $fotoFile = [
            'name' => $_FILES['foto']['name'],
            'tmp_name' => $_FILES['foto']['tmp_name'],
            'error' => $_FILES['foto']['error'],
            'size' => $_FILES['foto']['size'],
        ];
    } elseif (!empty($_FILES['dependentes']['name']['foto'][0])) {
        $fotoFile = [
            'name' => $_FILES['dependentes']['name']['foto'][0],
            'tmp_name' => $_FILES['dependentes']['tmp_name']['foto'][0],
            'error' => $_FILES['dependentes']['error']['foto'][0],
            'size' => $_FILES['dependentes']['size']['foto'][0],
        ];
    }

    if ($fotoFile && $fotoFile['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($fotoFile['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','gif','webp'], true)) {
            throw new Exception('Extensão de foto inválida.');
        }
        $max = 5 * 1024 * 1024;
        if ($fotoFile['size'] > $max) throw new Exception('Foto até 5MB.');

        $safeExt = $ext === 'jpeg' ? 'jpg' : $ext;
        $nomeArq = 'dep_' . $dep_id . '_' . time() . '.' . $safeExt;
        $dest = $imgDir . '/' . $nomeArq;

        if (!is_uploaded_file($fotoFile['tmp_name']) || !move_uploaded_file($fotoFile['tmp_name'], $dest)) {
            throw new Exception('Falha ao salvar a foto do dependente.');
        }

        // Grava nome no campo existente (compatível com seu bkp)
        $u = $conn->prepare("UPDATE dependentes SET foto=? WHERE id=?");
        $u->bind_param('si', $nomeArq, $dep_id);
        $u->execute();

        $fotoFinal = 'images/dependentes/' . $nomeArq;
    } else {
        // Mantém foto existente
        $s = $conn->prepare("SELECT foto FROM dependentes WHERE id=?");
        $s->bind_param('i', $dep_id);
        $s->execute();
        $fotoNome = $s->get_result()->fetch_assoc()['foto'] ?? '';
        $fotoFinal = $fotoNome ? 'images/dependentes/' . $fotoNome : null;
    }

    // Upload de documentos múltiplos
    $docsBase = __DIR__ . "/../images/dependentes/docs/{$dep_id}";
    if (!is_dir($docsBase)) @mkdir($docsBase, 0777, true);

    $docsNovos = 0;
    $acceptDocs = ['pdf','jpg','jpeg','png','webp'];

    $processDoc = function($name, $tmp) use ($docsBase, $acceptDocs, &$docsNovos) {
        if (!$name) return;
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, $acceptDocs, true)) return;
        $safe = preg_replace('/[^a-zA-Z0-9_\-\.]+/', '_', $name);
        $dest = $docsBase . '/' . $safe;
        if (is_uploaded_file($tmp) && move_uploaded_file($tmp, $dest)) $docsNovos++;
    };

    if (!empty($_FILES['documentos']['name'])) {
        if (is_array($_FILES['documentos']['name'])) {
            $n = count($_FILES['documentos']['name']);
            for ($i=0; $i<$n; $i++) {
                if (!$_FILES['documentos']['name'][$i]) continue;
                $processDoc($_FILES['documentos']['name'][$i], $_FILES['documentos']['tmp_name'][$i]);
            }
        } else {
            $processDoc($_FILES['documentos']['name'], $_FILES['documentos']['tmp_name']);
        }
    } elseif (!empty($_FILES['dependentes']['name']['documentos'])) {
        $names = $_FILES['dependentes']['name']['documentos'];
        $tmps  = $_FILES['dependentes']['tmp_name']['documentos'];
        if (is_array($names)) {
            $n = count($names);
            for ($i=0; $i<$n; $i++) {
                if (!$names[$i]) continue;
                $processDoc($names[$i], $tmps[$i]);
            }
        } else {
            $processDoc($names, $tmps);
        }
    }

    // Conta total de docs atuais
    $docsTotal = 0;
    if (is_dir($docsBase)) {
        $files = array_values(array_filter(scandir($docsBase), fn($f)=>$f!=='.' && $f!=='..'));
        $docsTotal = count($files);
    }

    // E-mails para diretores apenas em novo cadastro
    if ($isNovo) {
        $s = $conn->prepare("SELECT nome FROM socios WHERE id=? LIMIT 1");
        $s->bind_param('i', $socio_id);
        $s->execute();
        $sNome = $s->get_result()->fetch_assoc()['nome'] ?? 'Sócio';

        // Ajuste o critério conforme seu schema de usuários
        $rs = $conn->query("SELECT nome, email FROM usuarios WHERE tipo='diretor' AND email <> ''");
        if ($rs) {
            $assunto = 'Novo dependente cadastrado para homologação';
            // Ajuste a URL abaixo para o seu sistema
            $link = "https://seusite.org/index.php?route=socios/editar&id={$socio_id}&tab=dependentes";
            while ($u = $rs->fetch_assoc()) {
                $corpo = "Foi cadastrado um novo dependente para {$sNome}.\nDependente: {$nome} ({$parent}).\nAcesse para homologar: {$link}";
                // Usa helper existente
                @envia_email($u['email'], $assunto, nl2br($corpo), $corpo);
            }
        }
    }

    echo json_encode([
        'success'       => true,
        'message'       => $isNovo ? 'Dependente cadastrado. Aguarde homologação.' : 'Dependente atualizado.',
        'dependente_id' => $dep_id,
        'nome'          => $nome,
        'parentesco'    => $parent,
        'foto_url'      => $fotoFinal,
        'docs_total'    => $docsTotal
    ], JSON_UNESCAPED_UNICODE);
    exit;

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}
