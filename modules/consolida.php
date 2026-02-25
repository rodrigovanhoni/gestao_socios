<?php

// Incluir o cabeçalho
require_once 'includes/header.php';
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
                $erros=0;
                if ($res->num_rows === 0) {
                    echo "<li>Alerta: Matrícula <b>$matricula</b> não encontrada na base.</li>";
                    $erros++;
                } else {
                    $rowDb = $res->fetch_assoc();
                    if ($rowDb['status_id'] != 1) {
                        $erros++;
                        $statusNome = htmlspecialchars($rowDb['status_nome'] ?? 'Desconhecido');
        echo "<li>Alerta: Matrícula <b>$matricula</b> tem status <b>$statusNome</b> (diferente de ativo).</li>";
                    }
                }
                $stmt->close();
                
            }
            if($erros === 0)
                    echo '<li>Nenhum erro encontrado.</li>';
            echo "</ul>";

        } else {
            echo '<div class="alert alert-danger">Erro ao processar SimpleXLSX: ' . SimpleXLSX::parseError() . '</div>';
        }
    } else {
        echo '<div class="alert alert-danger">Erro no upload do arquivo.</div>';
    }
} else {
    // Formulário para upload
    echo '<div class="container mt-4">';
    echo '<h3>Consolidar Sócios</h3>';
    echo '<form method="post" enctype="multipart/form-data">';
    echo '<div class="mb-3">';
    echo '<label class="form-label">Selecione o arquivo Excel (.xlsx)</label>';
    echo '<input type="file" name="file_excel" class="form-control" accept=".xlsx" required>';
    echo '</div>';
    echo '<button type="submit" class="btn btn-primary">Validar Matrículas</button>';
    echo '</form>';
    echo '</div>';
}

$conn->close();
require_once 'includes/footer.php';  // ✅ Fecha corretamente a página
?>