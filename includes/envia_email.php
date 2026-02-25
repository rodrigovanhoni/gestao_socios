<?php
// includes/envia_email.php

// Caminhos absolutos para o PHPMailer baseado na raiz do projeto
$phpmailerBase = realpath(__DIR__ . '/../PHPMailer-master/src');
if ($phpmailerBase === false) {
    throw new RuntimeException('PHPMailer não encontrado em ../PHPMailer-master/src');
}

require_once $phpmailerBase . '/PHPMailer.php';
require_once $phpmailerBase . '/SMTP.php';
require_once $phpmailerBase . '/Exception.php';


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function enviaEmail($destino, $nomeDestino, $assunto, $mensagemHtml) {
    $mail = new PHPMailer(true);
    
    try {
        $mail->IsSMTP();
        $mail->SMTPAuth   = true;
        $mail->SMTPSecure = 'ssl'; // ou 'tls' se usar porta 587
        $mail->Host       = 'smtp.titan.email';
        $mail->Port       = 465;
        $mail->IsHTML(true);
        $mail->Username   = 'contato@sintraport.com.br';
        $mail->Password   = '>lgWGSH>r|vxabc';
        $mail->SetFrom('contato@sintraport.com.br', 'SINTRAPORT');
        $mail->Subject    = $assunto;
        $mail->Body       = $mensagemHtml;
        $mail->AddAddress($destino, $nomeDestino);
        $mail->CharSet    = 'UTF-8';
        // Opcional: $mail->SMTPDebug = 2; $mail->Debugoutput = 'html';
        
        if(!$mail->Send()) {
            // Opcional: error_log("Erro PHPMailer: ".$mail->ErrorInfo);
            return false;
        } else {
            return true;
        }
    } catch (Exception $e) {
        // Opcional: error_log("Erro PHPMailer: ".$mail->ErrorInfo);
        return false;
    }
}

