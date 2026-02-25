<?php
// Configurações do banco de dados
$host = '127.0.0.1';
$user =  'root';
$password = '';
$dbname = 'sintra61_sistema';

// Conectar ao banco de dados
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro ao conectar ao banco de dados: " . $e->getMessage());
}

// Caminho do arquivo CSV
$arquivo_csv = 'dados2.csv';


// Abrir o arquivo CSV
if (!file_exists($arquivo_csv) || !is_readable($arquivo_csv)) {
    die("Arquivo CSV não encontrado ou não pode ser lido.");
}

$handle = fopen($arquivo_csv, 'r');
if ($handle === false) {
    die("Não foi possível abrir o arquivo CSV.");
}

// Lê os dados do CSV
$primeira_linha = true;
$total_atualizado = 0;

while (($linha = fgetcsv($handle, 1000, ';')) !== false) {
    // Ignorar a primeira linha (cabeçalho)
    if ($primeira_linha) {
        $primeira_linha = false;
        continue;
    }

    // Converter cada campo para UTF-8
    $linha = array_map(function ($campo) {
        return mb_convert_encoding($campo, 'UTF-8', 'UTF-8');
    }, $linha);
    //print_r($linha);
    // Obter os dados do CSV
    $matricula = $linha[0];
    $cpf = $linha[7];
    $data_nascimento_csv = $linha[6]; // Data no formato dd/MM/YYYY

    // Converter a data para YYYY-MM-dd
    $data_nascimento = DateTime::createFromFormat('d/m/Y', $data_nascimento_csv);
    if (!$data_nascimento) {
        echo "Data inválida para matrícula: $matricula, CPF: $cpf\n";
        continue;
    }
    $data_nascimento_formatada = $data_nascimento->format('Y-m-d');
    //print_r($data_nascimento);
    // Atualizar a tabela socios com base no CPF ou Matrícula
   
    $stmt = $pdo->prepare("
        UPDATE socios
        SET data_nascimento = :data_nascimento
        WHERE cpf = :cpf OR matricula = :matricula
    ");
    $stmt->execute([
        'data_nascimento' => $data_nascimento_formatada,
        'cpf' => $cpf,
        'matricula' => $matricula,
    ]);

    // Incrementar o contador de atualizações
    if ($stmt->rowCount() > 0) {
        $total_atualizado++;
    }
}

fclose($handle);

echo "Atualização concluída! Total de registros atualizados: $total_atualizado\n";
?>