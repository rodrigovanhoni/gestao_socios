<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

try {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (($_SESSION['tipo_usuario'] ?? '') !== 'diretor') { http_response_code(403); exit('Acesso negado'); }

    $ano = isset($_GET['ano']) ? (int)$_GET['ano'] : (int)date('Y');
    $mes = isset($_GET['mes']) ? (int)$_GET['mes'] : (int)date('m');

    if ($mes < 1 || $mes > 12) { http_response_code(400); exit('Mês inválido'); }
    if ($ano < 1970 || $ano > 2100) { http_response_code(400); exit('Ano inválido'); }

    $conn = db_connect();

    $stmt = $conn->prepare("
      SELECT 
        av.data_viagem,
        SUM(1 + av.numero_acompanhantes) AS total_pessoas,
        DATE_FORMAT(SUBTIME(MIN(av.hora_consulta), '02:00:00'), '%H:%i') AS saida_prevista
      FROM agenda_veiculo av
      WHERE av.status IN ('pendente','aprovada')
        AND YEAR(av.data_viagem) = ?
        AND MONTH(av.data_viagem) = ?
      GROUP BY av.data_viagem
      ORDER BY av.data_viagem ASC
    ");
    $stmt->bind_param('ii', $ano, $mes);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $byDate = [];
    foreach ($rows as $r) { $byDate[$r['data_viagem']] = $r; }

    $filename = sprintf("veiculo_%04d_%02d.csv", $ano, $mes);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.$filename.'"');

    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM

    fputcsv($out, [
      'DIA',
      'DIA SEMANA',
      'TOTAL PESSOAS',
      'SAÍDA PREVISTA',
      'OBS'
    ], ';');

    $diasNoMes = cal_days_in_month(CAL_GREGORIAN, $mes, $ano);
    $dias = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];

    for ($d=1; $d <= $diasNoMes; $d++) {
        $data = sprintf('%04d-%02d-%02d', $ano, $mes, $d);
        $dow = date('w', strtotime($data));
        $diaSemana = $dias[$dow];

        $tot = '';
        $saida = '';
        if (!empty($byDate[$data])) {
            $tot = (string)($byDate[$data]['total_pessoas'] ?? '');
            $saida = (string)($byDate[$data]['saida_prevista'] ?? '');
        }
        fputcsv($out, [
          date('d/m/Y', strtotime($data)),
          $diaSemana,
          $tot,
          $saida,
          ''
        ], ';');
    }
    fclose($out);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo 'Erro ao exportar: '.$e->getMessage();
}
