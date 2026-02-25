<?php
header('Content-Type: application/json');
require_once '../includes/db.php';

try {
    $id = intval($_POST['id'] ?? 0);
    if (!$id) throw new Exception('ID inválido.');

    $conn = db_connect();
    // Opcional: validar permissão/CSRF aqui

    // Tentar excluir
    $stmt = $conn->prepare("DELETE FROM dependentes WHERE id = ?");
    if (!$stmt) {
        throw new Exception('Falha ao preparar exclusão.');
    }
    $stmt->bind_param("i", $id);
    $ok = $stmt->execute();

    if (!$ok) {
        // Inspeciona erro do MySQL
        $errno = $conn->errno;              // 1451 em DELETE com FK
        $error = $conn->error ?? ($stmt->error ?? 'Erro desconhecido');

        if ($errno === 1451 || stripos($error, 'foreign key constraint fails') !== false) {
            // Mensagem padrão amigável
            $msg = 'Não foi possível excluir porque existem registros vinculados a este dependente. Remova ou transfira os vínculos antes de excluir.';

            // Especializa por tabela/constraint citada no texto
            if (stripos($error, 'agenda_veiculo') !== false) {
                $msg = 'Este dependente possui registros de uso de veículo. Remova ou transfira essas reservas antes de excluir.';
            } elseif (stripos($error, 'reservas_chacara') !== false || stripos($error, 'chacara') !== false) {
                $msg = 'Este dependente possui reservas de chácara vinculadas. Cancele ou transfira essas reservas antes de excluir.';
            } elseif (preg_match('/CONSTRAINT `([^`]+)`/i', $error, $m)) {
                // Mapeamento por nome da constraint (opcional)
                $map = [
                    'fk_agenda_veiculo_dependente' => 'Este dependente possui registros de uso de veículo. Remova ou transfira essas reservas antes de excluir.',
                    'fk_reserva_chacara_dependente' => 'Este dependente possui reservas de chácara vinculadas. Cancele ou transfira essas reservas antes de excluir.',
                ];
                if (isset($map[$m[1]])) {
                    $msg = $map[$m[1]];
                }
            }

            echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Outros erros
        throw new Exception($error);
    }

    echo json_encode(['success' => true, 'message' => 'Dependente excluído.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    $sqlState = $e->getCode();                 // '23000'
  $driverCode = (int)($e->errorInfo[1] ?? 0); // 1451 para FK no DELETE
  $raw = $e->getMessage();

  if ($sqlState ===  1451) {
    // Tenta identificar por constraint ou tabela citada
    $msg = 'Não foi possível excluir o dependente porque há registros vinculados.';
    if (strpos($raw, 'agenda_veiculo') !== false) {
      $msg = 'Este dependente possui registros de uso de veículo. Remova ou transfira essas reservas antes de excluir.';
    } elseif (strpos($raw, 'reservas_chacara') !== false || strpos($raw, 'chacara') !== false) {
      $msg = 'Este dependente possui reservas de chácara vinculadas. Cancele ou transfira essas reservas antes de excluir.';
    } elseif (preg_match('/CONSTRAINT `([^`]+)`/i', $raw, $m)) {
      // Mapeia por nome da constraint se desejar granularidade
      $c = $m[1];
      $map = [
        'fk_agenda_veiculo_dependente' => 'Este dependente possui registros de uso de veículo. Remova ou transfira essas reservas antes de excluir.',
        'fk_reserva_chacara_dependente' => 'Este dependente possui reservas de chácara vinculadas. Cancele ou transfira essas reservas antes de excluir.',
      ];
      if (isset($map[$c])) $msg = $map[$c];
    }
    echo json_encode(['success'=>false,'message'=>$msg]); exit;
  }

  // Outros erros
  echo json_encode(['success'=>false,'message'=>'Não foi possível excluir. Tente novamente mais tarde.'.$sqlState."-".$driverCode]); 
}
exit;
