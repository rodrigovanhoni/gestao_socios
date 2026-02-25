<?php

$imagesDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'images';

function normalizeName($name) {
    $name = trim($name);
    $name = strtoupper($name);
    $name = iconv('UTF-8', 'ASCII//TRANSLIT', $name);
    $name = preg_replace('/[^A-Z0-9]/', '', $name); // remove tudo que não for letra ou número
    return $name;
}

// Carrega arquivos e indexa normalizado
$files = scandir($imagesDir);
$imageFiles = [];

foreach ($files as $file) {
    if (preg_match('/\.(jpg|jpeg|JPG|JPEG)$/i', $file)) {
        $name = pathinfo($file, PATHINFO_FILENAME);
        $name = normalizeName($name); // normaliza o nome para índice
        $imageFiles[$name] = $file;
    }
}

// No momento de buscar a imagem para um sócio:
$socioName = "ABEDENEGO LOPES";
$normName = normalizeName($socioName);

if (isset($imageFiles[$normName])) {
    echo "Imagem encontrada: " . $imageFiles[$normName] . "\n";
} else {
    echo "Imagem não encontrada para sócio: $socioName\n";
}

?>