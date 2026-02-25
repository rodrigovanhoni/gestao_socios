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

// Forçar a leitura como UTF-8 (mesmo que o arquivo esteja em outra codificação)
stream_filter_append($handle, 'convert.iconv.ISO-8859-1/UTF-8');

// Lê os dados do CSV
// Lê os dados do CSV
$cargos = [];
$status = [];
$socios = [];
$primeira_linha = true;

while (($linha = fgetcsv($handle, 1000, ';')) !== false) {
    // Ignorar a primeira linha (cabeçalho)
    if ($primeira_linha) {
        $primeira_linha = false;
        continue;
    }
   // print_r($linha);
    // Obter os dados do CSV

    $linha = array_map(function ($campo) {
        return mb_convert_encoding($campo, 'UTF-8', 'UTF-8');
    }, $linha);

    $matricula = $linha[0];
    $nome = $linha[1];
    $data_admissao = $linha[2];
    $situacao = $linha[3];
    $cargo = $linha[4];
    $sexo = $linha[5];
    $data_nascimento = $linha[6];
    $cpf = $linha[7];
    //$foto = file_exists('images/funcionario_'.$matricula . '.jpg') ? 'funcionario_'.$matricula . '.jpg' : $matricula.'.jpg';
    $foto = file_exists('../images/funcionario_'.$matricula . '.jpg') 
    ? 'funcionario_'.$matricula . '.jpg' 
    : $matricula.'.jpg';

    // Adicionar o cargo à lista (para evitar duplicados)
    if (!in_array($cargo, $cargos)) {
        $cargos[] = $cargo;
    }

    // Adicionar o status à lista (para evitar duplicados)
    if (!in_array($situacao, $status)) {
        $status[] = $situacao;
    }

    // Adicionar o sócio à lista
    if(strlen($matricula)>1)
    {
    $socios[] = [
        'matricula' => $matricula,
        'nome' => $nome,
        'data_admissao' => $data_admissao,
        'situacao' => $situacao,
        'cargo' => $cargo,
        'sexo' => $sexo,
        'data_nascimento' => $data_nascimento,
        'cpf' => $cpf,
        'foto' => $foto,
        'sexo' => $sexo,
    ];
    }

}

fclose($handle);


print_r($socios);
/*

//Inserir os cargos no banco de dados
foreach ($cargos as $cargo) {
    $stmt = $pdo->prepare("INSERT IGNORE INTO cargos (nome) VALUES (:nome)");
    $stmt->execute(['nome' => $cargo]);
}

// Inserir os status no banco de dados
foreach ($status as $st) {
    $stmt = $pdo->prepare("INSERT IGNORE INTO status (nome) VALUES (:nome)");
    $stmt->execute(['nome' => $st]);
}

// Inserir os sócios no banco de dados
foreach ($socios as $socio) {
    // Obter o ID do cargo
    $stmt = $pdo->prepare("SELECT id FROM cargos WHERE nome = :nome");
    $stmt->execute(['nome' => $socio['cargo']]);
    $cargo_id = $stmt->fetchColumn();

    // Obter o ID do status
    $stmt = $pdo->prepare("SELECT id FROM status WHERE nome = :nome");
    $stmt->execute(['nome' => $socio['situacao']]);
    $status_id = $stmt->fetchColumn();

    // Inserir o sócio
    $stmt = $pdo->prepare("
        INSERT INTO socios (
            matricula, nome, cpf, data_nascimento, aposentado, data_aposentadoria, 
            cargo_id, data_associacao, status_id, sexo, foto
        ) VALUES (
            :matricula, :nome, :cpf, :data_nascimento, 0, NULL, 
            :cargo_id, :data_associacao, :status_id, :sexo, :foto
        )
    ");
    $stmt->execute([
        'matricula' => $socio['matricula'],
        'nome' => $socio['nome'],
        'cpf' => $socio['cpf'],
        'data_nascimento' => $socio['data_nascimento'],
        'cargo_id' => $cargo_id,
        'data_associacao' => $socio['data_admissao'],
        'status_id' => $status_id,
        'sexo' => $socio['sexo'],
        'foto' => $socio['foto'],

    ]);
}*/

echo "Importação concluída com sucesso!";
?>