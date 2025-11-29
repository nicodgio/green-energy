<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Configuración
$emailDestino = 'nicolasdgioc15@gmail.com';
$telegramBotToken = '8364343262:AAFVXXAO0gjBdYXe4En7jvE5SIdzKZvosfM';
$telegramChatId = '-4764722441';

// Validar que sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Obtener datos del formulario
$data = json_decode(file_get_contents('php://input'), true);

// Validar datos requeridos
if (empty($data['name']) || empty($data['email']) || empty($data['phone']) || empty($data['service'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Faltan datos requeridos']);
    exit;
}

// Sanitizar datos
$nombre = htmlspecialchars(strip_tags($data['name']));
$email = filter_var($data['email'], FILTER_SANITIZE_EMAIL);
$telefono = htmlspecialchars(strip_tags($data['phone']));
$servicio = htmlspecialchars(strip_tags($data['service']));
$mensaje = htmlspecialchars(strip_tags($data['message'] ?? 'Sin mensaje adicional'));

// Validar email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Email inválido']);
    exit;
}

// ===== ENVIAR EMAIL =====
$asunto = '🌟 Nueva Solicitud de Cotización - Green Energy';

// Crear el cuerpo del email en HTML
$cuerpoHTML = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f9f9f9;
        }
        .header {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 30px;
            text-align: center;
            border-radius: 10px 10px 0 0;
        }
        .content {
            background: white;
            padding: 30px;
            border-radius: 0 0 10px 10px;
        }
        .field {
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f3f4f6;
            border-left: 4px solid #10b981;
            border-radius: 5px;
        }
        .field-label {
            font-weight: bold;
            color: #059669;
            margin-bottom: 5px;
        }
        .field-value {
            color: #333;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            padding: 20px;
            color: #666;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1 style='margin: 0;'>🌟 Nueva Solicitud de Cotización</h1>
            <p style='margin: 10px 0 0 0;'>Green Energy - Energía Solar</p>
        </div>
        <div class='content'>
            <div class='field'>
                <div class='field-label'>👤 Nombre Completo:</div>
                <div class='field-value'>{$nombre}</div>
            </div>
            
            <div class='field'>
                <div class='field-label'>📧 Correo Electrónico:</div>
                <div class='field-value'>{$email}</div>
            </div>
            
            <div class='field'>
                <div class='field-label'>📱 Teléfono:</div>
                <div class='field-value'>{$telefono}</div>
            </div>
            
            <div class='field'>
                <div class='field-label'>🔧 Tipo de Servicio:</div>
                <div class='field-value'>{$servicio}</div>
            </div>
            
            <div class='field'>
                <div class='field-label'>💬 Mensaje:</div>
                <div class='field-value'>{$mensaje}</div>
            </div>
        </div>
        <div class='footer'>
            <p>Este correo fue enviado automáticamente desde el formulario de contacto de Green Energy.</p>
            <p>Fecha: " . date('d/m/Y H:i:s') . "</p>
        </div>
    </div>
</body>
</html>
";

// Crear versión de texto plano
$cuerpoTexto = "
Nueva Solicitud de Cotización - Green Energy
=============================================

Nombre: {$nombre}
Email: {$email}
Teléfono: {$telefono}
Servicio: {$servicio}

Mensaje:
{$mensaje}

---
Fecha: " . date('d/m/Y H:i:s') . "
";

// Headers del email
$headers = "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/html; charset=UTF-8\r\n";
$headers .= "From: Green Energy <noreply@greenenergy.com>\r\n";
$headers .= "Reply-To: {$email}\r\n";
$headers .= "X-Mailer: PHP/" . phpversion();

// Enviar email
$emailEnviado = mail($emailDestino, $asunto, $cuerpoHTML, $headers);

// ===== ENVIAR A TELEGRAM (solo si hay token configurado) =====
$telegramEnviado = false;

if (!empty($telegramBotToken) && !empty($telegramChatId)) {
    // Construir mensaje para Telegram
    $telegramMessage = "🌟 *Nueva Solicitud de Cotización - Green Energy*\n\n";
    $telegramMessage .= "👤 *Nombre:* {$nombre}\n";
    $telegramMessage .= "📧 *Email:* {$email}\n";
    $telegramMessage .= "📱 *Teléfono:* {$telefono}\n";
    $telegramMessage .= "🔧 *Servicio:* {$servicio}\n\n";
    $telegramMessage .= "💬 *Mensaje:*\n{$mensaje}\n\n";
    $telegramMessage .= "📅 *Fecha:* " . date('d/m/Y H:i:s');

    // Datos para enviar a Telegram
    $telegramData = [
        'chat_id' => $telegramChatId,
        'text' => $telegramMessage,
        'parse_mode' => 'Markdown'
    ];

    // Enviar a Telegram usando cURL
    $ch = curl_init("https://api.telegram.org/bot{$telegramBotToken}/sendMessage");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($telegramData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    $telegramResponse = curl_exec($ch);
    $telegramHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $telegramEnviado = ($telegramHttpCode === 200);
}

// Respuesta
if ($emailEnviado) {
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => '¡Gracias por tu solicitud! Nos pondremos en contacto contigo pronto.',
        'email_sent' => true,
        'telegram_sent' => $telegramEnviado
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Hubo un error al enviar tu solicitud. Por favor, intenta nuevamente o contáctanos por teléfono.',
        'email_sent' => false,
        'telegram_sent' => $telegramEnviado
    ]);
}
?>