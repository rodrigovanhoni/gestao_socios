<?php

set_include_path(__DIR__ . '/../');
require_once 'includes/db.php';
require_once 'includes/db.php';
require_once 'includes/SimpleXLSX.php';
use Shuchkin\SimpleXLSX;
$conn = db_connect();



// Upload e leitura do arquivo via formulário
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file_excel'])) {
    if ($_FILES['file_excel']['error'] == UPLOAD_ERR_OK) {
        $tmpName = $_FILES['file_excel']['tmp_name'];

        if ( $xlsx = SimpleXLSX::parse($tmpName) ) {
            $rows = $xlsx->rows();

            // Supondo que a matrícula esteja na 2ª coluna (index 1)
            // Ajuste conforme seu arquivo realmente
            $header = array_shift($rows); // Remove cabeçalho

            echo '<div class="container mt-4">';
            echo '<h3>Resultado da Validação</h3>';
            echo '<ul class="list-group">';

            foreach ($rows as $row) {
                $rubrica = trim($row[2] ?? ''); // Ajuste o índice conforme a coluna correta da rúbrica
                if ($rubrica !== '5001') continue; // ignora linhas com outra rúbrica

                $matricula = trim($row[0] ?? ''); // matrícula na 2ª coluna, ajuste se precisar

                if ($matricula === '') continue;

                // Consulta sócio
                $stmt = $conn->prepare('SELECT s.status_id, 
                                                st.nome AS status_nome
                                            FROM socios s
                                            LEFT JOIN status st ON s.status_id = st.id
                                            WHERE s.matricula = ?
                                            LIMIT 1
                                            ');
                $stmt->bind_param('s', $matricula);
                $stmt->execute();
                $res = $stmt->get_result();

                if ($res->num_rows === 0) {
                    echo "<li>Alerta: Matrícula <b>$matricula</b> não encontrada na base.</li>";
                } else {
                    $rowDb = $res->fetch_assoc();
                    if ($rowDb['status_id'] != 1) {
                        $statusNome = htmlspecialchars($rowDb['status_nome'] ?? 'Desconhecido');
        echo "<li>Alerta: Matrícula <b>$matricula</b> tem status <b>$statusNome</b> (diferente de ativo).</li>";
                    }
                }
                $stmt->close();
            }
            echo "</ul>";

        } else {
            echo '<div class="alert alert-danger">Erro ao processar SimpleXLSX: ' . SimpleXLSX::parseError() . '</div>';
        }
    } else {
        echo '<div class="alert alert-danger">Erro no upload do arquivo.</div>';
    }
} else {
    echo "erro(".isset($_FILES['file_excel']);
}

$conn->close();
?>