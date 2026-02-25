<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

try {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (($_SESSION['tipo_usuario'] ?? '') !== 'diretor') { http_response_code(403); exit('Acesso negado'); }

    $ano = isset($_GET['ano']) ? (int)$_GET['ano'] : (int)date('Y');
    $mes = isset($_GET['mes']) ? (int)$_GET['mes'] : (int)date('m');

    $conn = db_connect();

    // Busca reservas do mês
    $stmt = $conn->prepare("SELECT r.data_reserva, r.tipo_reserva, r.nome_locatario, r.tipo_locatario, r.status
                            FROM reservas_chacara r
                            WHERE YEAR(r.data_reserva)=? AND MONTH(r.data_reserva)=?
                            ORDER BY r.data_reserva ASC");
    $stmt->bind_param('ii', $ano, $mes);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $byDate = [];
    foreach ($rows as $r) {
        $byDate[$r['data_reserva']][] = $r; // pode haver múltiplas por evolução futura
    }

    // Cabeçalhos CSV
    $filename = sprintf("reservas_%04d_%02d.csv", $ano, $mes);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="'.$filename.'"');

    $out = fopen('php://output', 'w');

    // BOM para Excel reconhecer UTF-8
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

    // Cabeçalho
    fputcsv($out, [
        'DIA',
        'DIA SEMANA',
        'EVENTO',
        'REQUISITANTE',
        'DIA (das 12:00 até 18:00) - FAZER HORARIO ALMOÇO 08:00 AS 18:00',
        'NÓITE (18:00/ fim festa) - FAZER INTERVALO DAS 23:00 ÀS 00:00'
    ], ';');

    $diasNoMes = cal_days_in_month(CAL_GREGORIAN, $mes, $ano);
    for ($d=1; $d <= $diasNoMes; $d++) {
        $data = sprintf('%04d-%02d-%02d', $ano, $mes, $d);
        $dow = date('w', strtotime($data)); // 0=Dom ... 6=Sáb
        $dias = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];
        $diaSemana = $dias[$dow];

        if (!empty($byDate[$data])) {
            foreach ($byDate[$data] as $res) {
                $evento = $res['tipo_reserva'] ?? ''; // se não existir coluna, ficará em branco
                $req = $res['nome_locatario'].' ('.($res['tipo_locatario'] ?? '').'/'.($res['status'] ?? '').')';
                fputcsv($out, [
                    date('d/m/Y', strtotime($data)),
                    $diaSemana,
                    $evento,
                    $req,
                    '', // DIA
                    ''  // NOITE
                ], ';');
            }
        } else {
            // Linha vazia quando não há reserva
            fputcsv($out, [
                date('d/m/Y', strtotime($data)),
                $diaSemana,
                '',
                '',
                '',
                ''
            ], ';');
        }
    }
    fclose($out);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo 'Erro ao exportar: '.$e->getMessage();
}
