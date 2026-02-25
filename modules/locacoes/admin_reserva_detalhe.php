<?php
// admin_reserva_detalhe.php
// Retorna JSON com detalhes de uma reserva da chácara para uso em toast/modal no calendário mensal

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../includes/db.php';
$conn = db_connect();

try {
    $id   = isset($_GET['id'])   ? (int)$_GET['id'] : 0;
    $data = isset($_GET['data']) ? trim($_GET['data']) : '';
    if ($id <= 0 && !$data) throw new Exception('Parâmetros inválidos.');

    if ($id > 0) {
        $sql = "SELECT id, socio_id, nome_locatario, tipo_locatario, contato, tipo_reserva,
                       responsavel_reserva, data_reserva, valor_total, valor_pago, valor_a_pagar,
                       observacoes, status, diretor_id, created_at, updated_at, ano_reserva,
                       desconto, motivo_desconto, motivo_cancelamento
                FROM reservas_chacara WHERE id = ? LIMIT 1";
        $stmt = $conn->prepare($sql); if (!$stmt) throw new Exception('Falha ao preparar consulta.');
        $stmt->bind_param('i', $id);
    } else {
        $sql = "SELECT id, socio_id, nome_locatario, tipo_locatario, contato, tipo_reserva,
                       responsavel_reserva, data_reserva, valor_total, valor_pago, valor_a_pagar,
                       observacoes, status, diretor_id, created_at, updated_at, ano_reserva,
                       desconto, motivo_desconto, motivo_cancelamento
                FROM reservas_chacara WHERE data_reserva = ? ORDER BY id DESC LIMIT 1";
        $stmt = $conn->prepare($sql); if (!$stmt) throw new Exception('Falha ao preparar consulta.');
        $stmt->bind_param('s', $data);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    if (!$res || !$res->num_rows) throw new Exception('Reserva não encontrada.');
    $r = $res->fetch_assoc();

    $statusMap = ['pendente'=>'Pendente','aprovada'=>'Aprovada','negada'=>'Negada','cancelada'=>'Cancelada'];
    $tipoMap   = ['socio'=>'Sócio','dependente'=>'Dependente','parente'=>'Parente','externo'=>'Externo'];
    $status = strtolower($r['status'] ?? '');
    $tipo   = strtolower($r['tipo_locatario'] ?? '');

    // Nome Locatário sempre presente como tal
    $nomeLoc = trim($r['nome_locatario'] ?? '');
    $obs     = (string)($r['observacoes'] ?? '');

    // Se dependente, tentar extrair nome do dependente do padrão nas observações
    $nomeExib = $nomeLoc !== '' ? $nomeLoc : '—';
    if ($tipo === 'dependente') {
        if (preg_match('/\(Reserva p\/ dependente:\s*(.*?)\)/i', $obs, $m)) {
            $dep = trim($m[1] ?? '');
            if ($dep !== '') $nomeExib = $dep;
        }
    }

    // Buscar nome do sócio quando tipo for sócio, dependente ou parente e houver socio_id
    $nomeSocio = '';
    if (($tipo === 'socio' || $tipo === 'dependente' || $tipo === 'parente') && !empty($r['socio_id'])) {
        $stS = $conn->prepare("SELECT nome FROM socios WHERE id = ? LIMIT 1");
        if ($stS) {
            $sid = (int)$r['socio_id'];
            $stS->bind_param('i', $sid);
            $stS->execute();
            $rsS = $stS->get_result();
            if ($rsS && $rowS = $rsS->fetch_assoc()) $nomeSocio = $rowS['nome'] ?? '';
        }
    }

    $dataReserva = $r['data_reserva'] ?? '';
    $criadoEm    = !empty($r['created_at']) ? date('d/m/Y H:i', strtotime($r['created_at'])) : '';
    $atualizadoEm= !empty($r['updated_at']) ? date('d/m/Y H:i', strtotime($r['updated_at'])) : '';
    $valorTotal  = isset($r['valor_total']) ? number_format((float)$r['valor_total'], 2, ',', '.') : '';
    $valorPago   = isset($r['valor_pago'])  ? number_format((float)$r['valor_pago'],  2, ',', '.') : '';
    $valorRest   = isset($r['valor_a_pagar']) ? number_format((float)$r['valor_a_pagar'], 2, ',', '.') : '';
    $desconto    = isset($r['desconto']) ? number_format((float)$r['desconto'], 2, ',', '.') : '';

    $out = [
        'id'                 => (int)$r['id'],
        'data_reserva'       => $dataReserva,
        'status'             => $status,
        'status_label'       => $statusMap[$status] ?? ucfirst($status),
        'tipo_locatario'     => $tipo,
        'tipo_label'         => $tipoMap[$tipo] ?? ucfirst($tipo),
        'nome_locatario'     => $nomeLoc,          // “NOME LOCATARIO”
        'nome_exibicao'      => $nomeExib,         // usado se desejar ressaltar dependente
        'nome_socio'         => $nomeSocio,        // nome do sócio quando aplicável
        'contato'            => $r['contato'] ?? '',
        'tipo_reserva'       => $r['tipo_reserva'] ?? '', // texto conforme tabela
        'responsavel'        => $r['responsavel_reserva'] ?? '',
        'socio_id'           => isset($r['socio_id']) ? (int)$r['socio_id'] : null,
        'valor_total'        => $valorTotal,
        'valor_pago'         => $valorPago,
        'valor_a_pagar'      => $valorRest,
        'desconto'           => $desconto,
        'motivo_desconto'    => $r['motivo_desconto'] ?? '',
        'observacoes'        => $obs,
        'motivo_cancelamento'=> $r['motivo_cancelamento'] ?? '',
        'diretor_id'         => isset($r['diretor_id']) ? (int)$r['diretor_id'] : null,
        'criado_em'          => $criadoEm,
        'atualizado_em'      => $atualizadoEm,
    ];

    echo json_encode(['ok'=>true, 'data'=>$out], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['ok'=>false, 'message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
