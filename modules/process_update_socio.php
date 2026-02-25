<?php
set_include_path(__DIR__ . '/../');
require_once 'includes/db.php';

// Conexão com o banco de dados
$conn = db_connect();

$msg = '';
$foto_atual = null;


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Obtém os dados do formulário
    $id = $_POST['id'];
    
    $nome = $_POST['nome'];

    //não pode fazer update de matrícula e cpf
    //$matricula = $_POST['matricula'];
    //$cpf = $_POST['cpf'];

    $data_nascimento = $_POST['data_nascimento'];
    $aposentado = isset($_POST['aposentado']) ? 1 : 0;
    $data_aposentadoria = $_POST['data_aposentadoria'] ?? null;
    $data_associacao = $_POST['data_associacao'];
    $email_pessoal = $_POST['email_pessoal'] ?? null;
    $email_empresarial = $_POST['email_empresarial'] ?? null;
    $cargo_id = $_POST['cargo_id'] ?? null;
    $status = $_POST['status_id'];

    //Pega foto atual
     $stmt = $conn->prepare("SELECT foto FROM socios WHERE id = ?");
     $stmt->bind_param("i", $id);
     $stmt->execute();
     $stmt->bind_result($foto_atual);
     $stmt->fetch();
    $stmt->close();

    // Validação do status_id
    if (!empty($status)) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM status WHERE id = ?");
        $stmt->bind_param("i", $status);
        $stmt->execute();
        $stmt->bind_result($status_exists);
        $stmt->fetch();
        $stmt->close();

        if ($status_exists == 0) {
            throw new Exception("O status selecionado é inválido.");
        }
    } else {
        throw new Exception("O campo status é obrigatório.");
    }

    $sexo = $_POST['sexo'];

    $rua = $_POST['rua'];
    $numero = $_POST['numero'];
    $bairro = $_POST['bairro'];
    $cidade = $_POST['cidade'];
    $estado = $_POST['estado'];
    $cep = $_POST['cep'];
    $complemento = $_POST['complemento'] ?? null;

       // Variável para o nome do arquivo da foto
    $foto = null;

    // Verifica se um arquivo foi enviado
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../images/'; // Diretório onde as fotos serão salvas
        $file_tmp = $_FILES['foto']['tmp_name'];
        $file_name = basename($_FILES['foto']['name']);
        $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        $max_file_size = 5 * 1024 * 1024; // 5 MB

        // Verifica se o tamanho do arquivo é permitido
        if ($_FILES['foto']['size'] > $max_file_size) {
            throw new Exception("O tamanho da imagem deve ser no máximo 5 MB.");
        }
        
        // Se já existe uma foto, exclui-a
        if (!empty($foto_atual) && file_exists($upload_dir . $foto_atual)) {
            unlink($upload_dir . $foto_atual);
        }   

        // Verifica se a extensão do arquivo é permitida
        if (in_array(strtolower($file_ext), $allowed_extensions)) {
            // Gera um nome único para o arquivo
            $new_file_name = uniqid('foto_', true) . '.' . $file_ext;
            $file_path = $upload_dir . $new_file_name;

            // Move o arquivo para o diretório de upload
            if (move_uploaded_file($file_tmp, $file_path)) {
                $foto = $new_file_name;
            } else {
                throw new Exception("Erro ao salvar a foto. Tente novamente.");
            }

            
        } else {
            throw new Exception("Extensão de arquivo inválida. Apenas JPG, JPEG, PNG e GIF são permitidos.");
        }
    }

    try {
        // Inicia a transação
        $conn->begin_transaction();

        // Atualiza os dados do sócio
        $stmt = $conn->prepare("
            UPDATE socios
            SET nome = ?, data_nascimento = ?, aposentado = ?, data_aposentadoria = ?, 
                data_associacao = ?, email_pessoal = ?, email_empresarial = ?, cargo_id = ?, sexo = ?, foto = IFNULL(?, foto), status_id = ?
            WHERE id = ?
        ");
        $stmt->bind_param(
            "ssissssissii",
            $nome, $data_nascimento, $aposentado, $data_aposentadoria,
            $data_associacao, $email_pessoal, $email_empresarial, $cargo_id, $sexo, $foto, $status,$id
        );
        
        $stmt->execute();
        $stmt->close();
        
            $msg = "erro5";

        // Atualiza ou insere endereço
        $stmt = $conn->prepare("
            UPDATE enderecos
            SET rua = ?, numero = ?, bairro = ?, cidade = ?, estado = ?, cep = ?, complemento = ?
            WHERE socio_id = ?
        ");
        $stmt->bind_param(
            "sssssssi",
            $rua, $numero, $bairro, $cidade, $estado, $cep, $complemento, $id
        );
        $stmt->execute();

        if ($stmt->affected_rows == 0) {
            // Não tinha endereço, faz INSERT
            $stmt->close();
            $stmt = $conn->prepare("
                INSERT INTO enderecos (socio_id, rua, numero, bairro, cidade, estado, cep, complemento, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ");
            $stmt->bind_param(
                "isssssss",
                $id, $rua, $numero, $bairro, $cidade, $estado, $cep, $complemento
            );
            $stmt->execute();
        }
        $stmt->close();
        
        // 2. Registra no histórico de alteração (opcional, mas recomendado)
        /*$socio_id = isset($_POST['socio_id']) ? intval($_POST['socio_id']) : 0;
        $novo_status_id = isset($_POST['novo_status_id']) ? intval($_POST['novo_status_id']) : 0;
        $data_status = isset($_POST['data_status']) ? $_POST['data_status'] : '';
        $motivo = isset($_POST['motivo']) ? trim($_POST['motivo']) : '';
        $tela = isset($_POST['tela']) ? trim($_POST['tela']) : '';
        $stmt2 = $conn->prepare("
            INSERT INTO log_status_socio 
                (socio_id, status_id, data_status, motivo, usuario_id) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt2->bind_param("iissi", $id, $novo_status_id, $data_status, $motivo, $_SESSION['user_id']);
        $ok2 = $stmt2->execute();*/
                
        // Confirma a transação
        $conn->commit();

        // Redireciona com sucesso
        $base_url = '/gestao_socios';
        header("Location: $base_url/index.php?route=lista_socios4&status=success&message=Sócio alterado com sucesso!");
    } catch (Exception $e) {
        $conn->rollback();
        $base_url = '/gestao_socios';
        header("Location: $base_url/index.php?route=lista_socios4&status=error&message=".urlencode($e->getMessage()).$msg);
    }

    $conn->close();
} else {
    header("Location: ../index.php?msg=Método inválido.");
}