<?php
require_once __DIR__ . '/../../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

function csrf_token_validate(?string $token, int $ttlSeconds = 900): bool {
    if (!$token || empty($_SESSION['csrf_token'])) return false;
    if (!hash_equals($_SESSION['csrf_token'], $token)) return false;
    if (!isset($_SESSION['csrf_token_time'])) return false;
    //if ((time() - $_SESSION['csrf_token_time']) > $ttlSeconds) return false;
    //unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
    return true;
}

try {
    if (session_status() === PHP_SESSION_NONE) session_start();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Método inválido');

    if (!csrf_token_validate($_POST['csrf_token'] ?? null)) throw new Exception('Problema no Token de validacao CSRF');

    if (empty($_SESSION['veic_socio_verificado']) || empty($_SESSION['veic_socio_id'])) {
        throw new Exception('Sócio não verificado');
    }
    $socio_id = (int)$_SESSION['veic_socio_id'];

    $data_viagem = trim($_POST['data_viagem'] ?? '');
    $hora_consulta = trim($_POST['hora_consulta'] ?? '');
    $numero_acompanhantes = isset($_POST['numero_acompanhantes']) ? (int)$_POST['numero_acompanhantes'] : 0;
    $destino = trim($_POST['destino'] ?? '');
    $observacoes = trim($_POST['observacoes'] ?? '');

    $tipo_pessoa = ($_POST['tipo_pessoa'] ?? 'socio') === 'dependente' ? 'dependente' : 'socio';
    $dependente_id = isset($_POST['dependente_id']) && $_POST['dependente_id'] !== '' ? (int)$_POST['dependente_id'] : null;
    $telefone_contato = trim($_POST['telefone_contato'] ?? '');

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data_viagem) || !strtotime($data_viagem)) {
        throw new Exception('Data inválida');
    }
    if (!preg_match('/^\d{2}:\d{2}$/', $hora_consulta)) {
        throw new Exception('Hora da consulta inválida');
    }
    if (!in_array($numero_acompanhantes, [0,1], true)) {
        throw new Exception('Quantidade de acompanhantes inválida');
    }
    if (mb_strlen($telefone_contato) < 8 || mb_strlen($telefone_contato) > 30) {
        throw new Exception('Telefone de contato inválido');
    }

    $conn = db_connect();

    if ($tipo_pessoa === 'dependente') {
        if (empty($dependente_id)) throw new Exception('Selecione o dependente');
        $sqlDep = "SELECT 1 FROM dependentes WHERE id=? AND socio_id=? AND status='homologado' LIMIT 1";
        $stmtDep = $conn->prepare($sqlDep);
        $stmtDep->bind_param('ii', $dependente_id, $socio_id);
        $stmtDep->execute();
        if (!$stmtDep->get_result()->fetch_row()) throw new Exception('Dependente inválido');
    } else {
        $dependente_id = null;
    }

    $sqlTot = "SELECT COALESCE(SUM(1 + numero_acompanhantes),0) AS tot
               FROM agenda_veiculo
               WHERE data_viagem = ? AND status IN ('pendente','aprovada')";
    $stmt = $conn->prepare($sqlTot);
    $stmt->bind_param('s', $data_viagem);
    $stmt->execute();
    $totAtual = (int)($stmt->get_result()->fetch_assoc()['tot'] ?? 0);
    $nova = 1 + $numero_acompanhantes;
    $totalApos = $totAtual + $nova;

    if ($totalApos > 6) {
        http_response_code(409);
        throw new Exception('Lotado para esta data (capacidade máxima atingida)');
    }

    $status = 'aprovada';
    
    
    $stmt = $conn->prepare("
        INSERT INTO agenda_veiculo
        (socio_id, passageiro_tipo, dependente_id, numero_acompanhantes, destino, telefone_contato, data_viagem, hora_consulta, motivo_viagem, observacoes, status, diretor_id, created_at, updated_at)
        VALUES
        (?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, NULL, NOW(), NOW())
    ");
    $stmt->bind_param(
        'isiissssss',
        $socio_id,            // i
        $tipo_pessoa,         // s
        $dependente_id,       // i (pode ser null com ->bind_param? Se for null, use $stmt->bind_param com null e MYSQLI_TYPE_NULL ou defina como NULL via set_null; alternativa simples: se null, usar $dependente_id = null e ->bind_param aceita null para i)
        $numero_acompanhantes,// i
        $destino,             // s
        $telefone_contato,    // s
        $data_viagem,         // s (YYYY-MM-DD)
        $hora_consulta,       // s (HH:MM)
        $observacoes,         // s
        $status               // s
    );


    if (!$stmt->execute()) throw new Exception('Falha ao salvar solicitação');

    $mensagem = 'Solicitação registrada.';
    if ($totalApos > 5) $mensagem .= ' Atenção: capacidade alvo (5) ultrapassada; poderá ficar apertado.';

    echo json_encode(['ok'=>true, 'message'=>$mensagem]);
} catch (Exception $e) {
    echo json_encode(['ok'=>false, 'message'=>$e->getMessage()]);
}
