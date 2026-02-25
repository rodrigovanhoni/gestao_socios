<?php

require_once '../includes/envia_email.php'; // ajuste o caminho conforme sua pasta

$ok = enviaEmail(
    "rodrigovanhoni@gmail.com", // destinatário
    "Rodrigo Vanhoni",          // nome do destinatário
    "Assunto do e-mail",
    "<h3>Conteúdo em HTML</h3><p>Mensagem de teste.</p>"
);

if ($ok) {
    echo "Mensagem enviada com sucesso!";
} else {
    echo "Falha ao enviar o e-mail.";
}

?>