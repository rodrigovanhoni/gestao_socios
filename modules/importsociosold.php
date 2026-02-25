<?php
// Configurações e caminhos
$baseDir = '/home2/sintra61/public_html/gestao_socios/';
$csvPath = $baseDir . "modules/Cad20032009PORTUARIOSv2.csv";
$imagesDir = $baseDir . 'images/';


require_once '../includes/db.php';

$statusInativo = 2;
$defaultDate = "1900-01-01";
$defaultSexo = "M";

// Verifica arquivo CSV
if (!is_file($csvPath)) {
    echo "Por favor, exporte a planilha para CSV: " . basename($csvPath) . "\n";
    exit;
}

function normalizeName($name) {
    $name = trim($name);
    $name = strtoupper($name);
    $name = iconv('UTF-8', 'ASCII//TRANSLIT', $name);
    $name = preg_replace('/[^A-Z0-9]/', '', $name);
    return $name;
}

$files = scandir($imagesDir);
$imageFiles = [];
foreach ($files as $file) {
    if (preg_match('/\.(jpg|jpeg)$/i', $file)) {
        $basename = pathinfo($file, PATHINFO_FILENAME);
        $normName = normalizeName($basename);
        $imageFiles[$normName] = $file;
    }
}

function todater($s, $fallback) {
    $s = trim($s);
    if (!$s) return $fallback;
    if (preg_match('/^(\\d{2})\\/(\\d{2})\\/(\\d{4})$/', $s, $m)) {
        return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
    }
    if (preg_match('/^(\\d{4})-(\\d{2})-(\\d{2})$/', $s)) return $s;
    return $fallback;
}
function onlydigits($str) { return preg_replace('/\\D/', '', $str); }

$sep = ";";


// Carrega CSV, remove BOM e garante UTF-8
$raw = file_get_contents($csvPath);
$utf8 = mb_convert_encoding($raw, 'UTF-8', 'UTF-8, Windows-1252, ISO-8859-1');
$fp = fopen('php://memory','r+'); fwrite($fp, $utf8); rewind($fp);

// Cabeçalhos
$headers = fgetcsv($fp, 0, $sep);
if (!$headers) { echo "Sem cabeçalho no CSV."; exit; }
if (isset($headers[0])) $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);

$map = [];
foreach ($headers as $i => $k) {
    $map[$k] = $i;
}

$requiredFields = ["MATRICULA","N O M E","DATA DE NASCIMENTO","DATA DE ADMISSAO","DATA DE DEMISSAO","C A R G O","ENDEREÇO","BAIRRO","CIDADE","C E P","M A E","P A I","C P F"];
foreach ($requiredFields as $field) {
  if (!isset($map[$field])) {
      echo "Campo obrigatório não encontrado: $field\n";
      exit;
  }
}

$conn = db_connect();
if ($conn->connect_errno) {
    echo "Erro conexão BD: " . $conn->connect_error . "\n";
    exit;
}

// Prepared statements
$stmtCheckSocio = $conn->prepare("SELECT id FROM socios WHERE matricula = ? LIMIT 1");
$stmtCheckCargo = $conn->prepare("SELECT id FROM cargos WHERE nome = ? LIMIT 1");
$stmtInsertCargo = $conn->prepare("INSERT INTO cargos (nome) VALUES (?)");
$stmtInsertSocio = $conn->prepare("INSERT INTO socios (matricula, nome, cpf, data_nascimento, sexo, data_aposentadoria, foto, cargo_id, data_associacao, status_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmtInsertEndereco = $conn->prepare("INSERT INTO enderecos (socio_id, rua, bairro, cidade, cep) VALUES (?, ?, ?, ?, ?)");
$stmtInsertDependente = $conn->prepare("INSERT INTO dependentes (socio_id, nome, data_nascimento, documento, foto, parentesco, status) VALUES (?, ?, ?, ?, ?, ?, ?)");

if (!$stmtCheckSocio || !$stmtCheckCargo || !$stmtInsertCargo || !$stmtInsertSocio || !$stmtInsertEndereco || !$stmtInsertDependente) {
    echo "Erro preparando statements: " . $conn->error . "\n";
    exit;
}

$lineNumber = 2;
while (($row = fgetcsv($fp, 0, $sep)) !== false) {
    try {
        $matricula = trim($row[$map["MATRICULA"]] ?? '');
        $nome = trim($row[$map["N O M E"]] ?? '');
        $dtnasc = todater($row[$map["DATA DE NASCIMENTO"]] ?? '', $defaultDate);
        $dtadm = todater($row[$map["DATA DE ADMISSAO"]] ?? '', $defaultDate);
        $dtdem = todater($row[$map["DATA DE DEMISSAO"]] ?? '', null);
        $cargoNome = trim($row[$map["C A R G O"]] ?? '');
        $endereco = trim($row[$map["ENDEREÇO"]] ?? '');
        $bairro = trim($row[$map["BAIRRO"]] ?? '');
        $cidade = trim($row[$map["CIDADE"]] ?? '');
        $cep = onlydigits($row[$map["C E P"]] ?? '');
        $mae = trim($row[$map["M A E"]] ?? '');
        $pai = trim($row[$map["P A I"]] ?? '');
        $cpfRaw = trim($row[$map["C P F"]] ?? '');


        // Ajusta CPF: somente dígitos obrigatórios, 11 dígitos, senão NULL
        $cpfRaw = preg_replace('/\D/', '', $cpfRaw);
        if (strlen($cpfRaw) != 11) {
            $cpfRaw = null;
        }

        // Valida mínimos necessários
        if (!$matricula || !$nome || !$cpfRaw) {
            echo "Linha $lineNumber: matrícula ou nome ou cpf vazios\n";
            $lineNumber++;
            continue;
        }

        // Foto por nome
        $normNome = normalizeName($nome);
        if (isset($imageFiles[$normNome])) {
            $foto = $imageFiles[$normNome]; // se existe, atribui o nome do arquivo
        } else {
            $foto = null; // ou '' se preferir
        }
       
         // Verifica ou insere cargo
        $cargoId = null;
        if ($cargoNome) {
            $stmtCheckCargo->bind_param("s", $cargoNome);
            $stmtCheckCargo->execute();
            $resCargo = $stmtCheckCargo->get_result();
            if ($resCargo && $resCargo->num_rows > 0) {
                $rowCargo = $resCargo->fetch_assoc();
                $cargoId = intval($rowCargo['id']);
            } else {
                $stmtInsertCargo->bind_param("s", $cargoNome);
                if (!$stmtInsertCargo->execute()) {
                    throw new Exception("Erro inserindo cargo: " . $stmtInsertCargo->error);
                }
                $cargoId = $conn->insert_id;
            }
            if ($resCargo) $resCargo->free();
        }

        // Verifica existência sócio por matricula
        $stmtCheckSocio->bind_param("s", $matricula);
        $stmtCheckSocio->execute();
        $resSocio = $stmtCheckSocio->get_result();
        $existeSocio = $resSocio && $resSocio->num_rows > 0;
        
        if ($existeSocio) {
            $rowSocio = $resSocio->fetch_assoc();
            $socioId = intval($rowSocio['id']);
            echo "Sócio já existe com ID $socioId, atualizar endereço e dependentes\n";
            if ($resSocio) $resSocio->free();
        }
        else
        {
              // Insere sócio
            // Colunas: matricula, nome, cpf, data_nascimento, sexo, data_aposentadoria, foto, cargo_id, data_associacao, status_id
            // Aposentadoria e data_aposentadoria: não informado na importação, assumidos defaults
            $sexo = $defaultSexo;
            $dataAposentadoria = null;
            $statusId = $statusInativo;
            $dataAssociacao = $dtadm ?: $defaultDate;

            $stmtInsertSocio->bind_param(
                "sssssssisi",
                $matricula,
                $nome,
                $cpfRaw,
                $dtnasc,
                $sexo,
                $dataAposentadoria,
                $foto,
                $cargoId,
                $dataAssociacao,
                $statusId
            );
            if (!$stmtInsertSocio->execute()) {
                throw new Exception("Erro inserindo sócio: " . $stmtInsertSocio->error);
            }
            $socioId = $conn->insert_id;
        }

       
        

        // Insere endereço
        if ($endereco && $bairro && $cidade && $cep) {
            $stmtInsertEndereco->bind_param("issss", $socioId, $endereco, $bairro, $cidade, $cep);
            if (!$stmtInsertEndereco->execute()) {
                throw new Exception("Erro inserindo endereço: " . $stmtInsertEndereco->error);
            }
        }

        // Insere dependentes
        $dependenteParentesco = 4;
        $dependenteStatus = "homologado";
        $nullDate = $defaultDate;
        $fotoDep = null;

        $qmax = $conn->query("SELECT MAX(CAST(documento AS UNSIGNED)) AS mx FROM dependentes");
        $mx = ($qmax && ($r = $qmax->fetch_assoc()) && $r['mx'] !== null) ? (int)$r['mx'] : 0;
        $nextDoc = max($mx + 1, 100000);

        if ($mae !== '') {
            $docMae = (string)$nextDoc++;
            $stmtInsertDependente->bind_param('issssis', $socioId, $mae, $nullDate, $docMae, $fotoDep, $dependenteParentesco, $dependenteStatus);
            if (!$stmtInsertDependente->execute()) throw new Exception('Falha ao inserir dependente (mãe): ' . $stmtInsertDependente->error);
        }
        if ($pai !== '') {
            $docPai = (string)$nextDoc++;
            $stmtInsertDependente->bind_param('issssis', $socioId, $pai, $nullDate, $docPai, $fotoDep, $dependenteParentesco, $dependenteStatus);
            if (!$stmtInsertDependente->execute()) throw new Exception('Falha ao inserir dependente (pai): ' . $stmtInsertDependente->error);
        }

        echo "Linha $lineNumber importada com sucesso: Sócio $nome\n";
    } catch (Throwable $e) {
        echo "Erro na linha $lineNumber: " . $e->getMessage() . "\n";
    }
    $lineNumber++;
}

// Fecha stmts e conexão, arquivo
$stmtCheckSocio->close();
$stmtCheckCargo->close();
$stmtInsertCargo->close();
$stmtInsertSocio->close();
$stmtInsertEndereco->close();
$stmtInsertDependente->close();
$conn->close();
fclose($fp);
?>
