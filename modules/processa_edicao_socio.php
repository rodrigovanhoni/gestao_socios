<?php
set_include_path(__DIR__ . '/../');
require_once 'includes/db.php';

$conn = db_connect();

$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $id = $_POST['id'];
        //$nome = $_POST['nome'];
        $id_cpf = $_POST['cpf'] ?? '';
        $email_pessoal = $_POST['email_pessoal'] ?? null;

        // Endereço
        $rua = $_POST['rua'];
        $numero = $_POST['numero'];
        $bairro = $_POST['bairro'];
        $cidade = $_POST['cidade'];
        $estado = $_POST['estado'];
        $cep = $_POST['cep'];
        $complemento = $_POST['complemento'] ?? null;

        $telefones_numeros = $_POST['telefones']['numero'] ?? [];
        $telefones_tipos = $_POST['telefones']['tipo'] ?? [];

        // Foto
        $foto = null;
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../images/'; // Ajuste se necessário
            $file_tmp = $_FILES['foto']['tmp_name'];
            $file_name = basename($_FILES['foto']['name']);
            $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array(strtolower($file_ext), $allowed_extensions)) {
                $new_file_name = uniqid('foto_', true) . '.' . $file_ext;
                $file_path = $upload_dir . $new_file_name;
                if (move_uploaded_file($file_tmp, $file_path)) {
                    $foto = $new_file_name;
                } else {
                    throw new Exception("Erro ao salvar a foto.");
                }
            } else {
                throw new Exception("Extensão de arquivo inválida.");
            }
        }

        $conn->begin_transaction();

        // Atualiza dados do sócio (só o que pode!)
        $sql = "UPDATE socios SET email_pessoal=?";
        $params = [$email_pessoal];
        $types = "s";

        if ($foto) {
            $sql .= ", foto=?";
            $types .= "s";
            $params[] = $foto;
        }
        $sql .= " WHERE id=?";
        $types .= "i";
        $params[] = $id;
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $stmt->close();

        // Atualiza endereço
        //echo $rua.$numero.$bairro.$cidade.$estado.$cep.$complemento.$id;
        $stmte = $conn->prepare("
            UPDATE enderecos
            SET rua = ?, numero = ?, bairro = ?, cidade = ?, estado = ?, cep = ?, complemento = ?
            WHERE socio_id = ?
        ");
        $stmte->bind_param(
            "sssssssi",
            $rua, $numero, $bairro, $cidade, $estado, $cep, $complemento, $id
        );
        $stmte->execute();

        // Se não atualizou nenhuma linha, faz o insert
        if ($stmte->affected_rows === 0) {
            $stmte->close();
            $stmt = $conn->prepare("
                INSERT INTO enderecos (socio_id, rua, numero, bairro, cidade, estado, cep, complemento)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "isssssss",
                $id, $rua, $numero, $bairro, $cidade, $estado, $cep, $complemento
            );
            $stmt->execute();
            $stmt->close();
        }

        $conn->commit();

        // Redireciona com mensagem de sucesso
         $msg = "Dados atualizados com sucesso!";
        $success = true;
    } catch (Exception $e) {
        $conn->rollback();
        $msg = "Erro: " . $e->getMessage();
    }
    $conn->close();
} else {
     $msg = "Erro: método inválido";

} 


if ($success) {
    header("Location: atualizar_dados.php?cpf=$id_cpf&msg=Dados Salvos com Sucesso&status=success&etapa=editar");
    exit;
} else {
    header("Location: atualizar_dados.php?cpf=$id_cpf&status=error&msg=" . urlencode($msg)."&etapa=editar");
    exit;
}
?>