<?php

//print_r($_FILES);

set_include_path(__DIR__ . '/../');
require_once 'includes/db.php';
$conn = db_connect();


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $socio_id = $_POST['socio_id'];

    // Diretório para salvar as fotos
    $uploadDir = __DIR__ . '/../uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true); // Cria o diretório, se não existir
    }

    // Reformata o array de arquivos
    function reformatFilesArray($filePost) {
        $fileArray = [];
        foreach ($filePost as $key => $values) {
            foreach ($values as $id => $value) {
                $fileArray[$id][$key] = $value;
            }
        }
        return $fileArray;
    }


    // Verifica e normaliza o array $_FILES
    if (
        isset($_FILES['dependentes']['name']['foto']) &&
        !empty($_FILES['dependentes']['name']['foto'])
    ) {
        // Cria um array de arquivos com as chaves corretas
        $fotoFiles = [
            'name' => $_FILES['dependentes']['name']['foto'],
            'type' => $_FILES['dependentes']['type']['foto'],
            'tmp_name' => $_FILES['dependentes']['tmp_name']['foto'],
            'error' => $_FILES['dependentes']['error']['foto'],
            'size' => $_FILES['dependentes']['size']['foto'],
        ];
        // Reformata corretamente o array de arquivos
        $dependentesFotos = reformatFilesArray($fotoFiles);
    } else {
        $dependentesFotos = [];
    }

    // Loop pelos dependentes enviados
    $dependentes_ids = $_POST['dependentes']['id'] ?? [];
    $dependentes_nomes = $_POST['dependentes']['nome'] ?? [];
    $dependentes_datas = $_POST['dependentes']['data_nascimento'] ?? [];
    $dependentes_documentos = $_POST['dependentes']['documento'] ?? [];
    $dependentes_parentescos = $_POST['dependentes']['parentesco'] ?? [];

    foreach ($dependentes_ids as $index => $dependente_id) {
        $nome = $dependentes_nomes[$index];
        $data_nascimento = $dependentes_datas[$index];
        $documento = $dependentes_documentos[$index];
        $parentesco = $dependentes_parentescos[$index];

        // Verifica se há uma foto enviada (e sem erros)
        $foto = null;
        if (!empty($dependentesFotos[$dependente_id]['name']) && $dependentesFotos[$dependente_id]['error'] === 0) {
            echo 'tem foto';
            $fileName = basename($dependentesFotos[$dependente_id]['name']);
            $targetFile = $uploadDir . uniqid() . '_' . $fileName;
            

            if (move_uploaded_file($dependentesFotos[$dependente_id]['tmp_name'], $targetFile)) {
                $foto = basename($targetFile);
            }
        }

        if ($dependente_id) {
            if (!empty($foto)) {
                // Atualiza todos os campos, incluindo a nova foto
                $stmt = $conn->prepare("
                    UPDATE dependentes
                    SET nome = ?, data_nascimento = ?, documento = ?, parentesco = ?, foto = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->bind_param("sssssi", $nome, $data_nascimento, $documento, $parentesco, $foto, $dependente_id);
            } else {
                // Atualiza os campos, mas mantém a foto existente
                $stmt = $conn->prepare("
                    UPDATE dependentes
                    SET nome = ?, data_nascimento = ?, documento = ?, parentesco = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                $stmt->bind_param("ssssi", $nome, $data_nascimento, $documento, $parentesco, $dependente_id);
            }
            $stmt->execute();
            $stmt->close();
        }
    }

    exit;
}