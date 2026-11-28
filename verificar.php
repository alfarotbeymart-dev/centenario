<?php
session_start();
require_once 'conexion.php';

// Si no hay un inicio de sesión temporal pendiente, lo regresamos
if (!isset($_SESSION['temp_id'])) {
    header('Location: index.php');
    exit;
}

$temp_id = $_SESSION['temp_id'];
$error = '';
$mensaje_exito = '';

// Obtener los datos actuales del usuario de la BD
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ? LIMIT 1");
$stmt->execute([$temp_id]);
$usuario_db = $stmt->fetch(PDO::FETCH_ASSOC);

// ── LÓGICA DE ENVÍO DE CÓDIGO (Solo una vez por inicio de sesión) ──
if (!isset($_SESSION['codigo_enviado'])) {
    $codigo = $_SESSION['temp_code'];
    $email_destino = $_SESSION['temp_email'];
    $cel_destino = $_SESSION['temp_cel'];
    
    // AQUÍ ES DONDE LLAMARÍAS A TUS FUNCIONES (Las que te mostré antes):
    // enviarCorreoVerificacion($email_destino, $codigo);
    // enviarWhatsAppVerificacion($cel_destino, $codigo);
    
    $_SESSION['codigo_enviado'] = true;
    $mensaje_exito = "Hemos enviado un código a tu correo y WhatsApp.";
}

// ── LÓGICA DE VALIDACIÓN DEL CÓDIGO ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['codigo_ingresado'])) {
    $codigo_ingresado = trim($_POST['codigo_ingresado']);
    date_default_timezone_set('America/La_Paz');
    $ahora = date("Y-m-d H:i:s");

    // Comparamos el código y verificamos que no haya expirado
    if ($codigo_ingresado == $usuario_db['codigo_verificacion'] && $ahora <= $usuario_db['expiracion_codigo']) {
        
        // ¡CÓDIGO CORRECTO! Iniciamos sesión real
        $_SESSION['usuario_id']  = $usuario_db['id'];
        $_SESSION['nombre']      = $usuario_db['nombre_completo'] ?? $usuario_db['usuario'] ?? 'Administrador';
        $_SESSION['cargo']       = strtoupper($usuario_db['rol']);
        $_SESSION['email']       = $usuario_db['email'] ?? '';
        $_SESSION['foto']        = $usuario_db['foto_url'] ?? '';

        // Limpiamos variables de seguridad y la BD
        unset($_SESSION['temp_id'], $_SESSION['temp_email'], $_SESSION['temp_cel'], $_SESSION['temp_code'], $_SESSION['codigo_enviado']);
        $pdo->prepare("UPDATE usuarios SET codigo_verificacion = NULL, expiracion_codigo = NULL WHERE id = ?")->execute([$temp_id]);

        // Entrar al panel final
        header('Location: panel.php');
        exit;
    } else {
        $error = "El código es incorrecto o ha expirado (válido por 10 min).";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Verificación de Seguridad — ITSC</title>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Barlow', sans-serif; background: #f0f4ff; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 24px rgba(0,45,107,0.1); width: 100%; max-width: 400px; text-align: center; }
        h2 { color: #002d6b; margin-bottom: 10px; font-weight: 900; text-transform: uppercase; }
        p { color: #5a6a80; font-size: 0.9rem; margin-bottom: 20px; line-height: 1.5; }
        .form-input { width: 100%; padding: 14px; margin-bottom: 20px; border: 1.5px solid #dde5f4; border-radius: 7px; font-size: 1.2rem; text-align: center; letter-spacing: 4px; font-weight: 700; box-sizing: border-box;}
        .form-input:focus { outline: none; border-color: #0057b8; }
        .btn-primary { width: 100%; padding: 14px; background: linear-gradient(135deg, #ff6a00, #ff8c33); color: white; border: none; border-radius: 7px; font-weight: 700; font-size: 1rem; cursor: pointer; text-transform: uppercase; letter-spacing: 1px; }
        .error { color: #e74c3c; background: #fee2e2; padding: 10px; border-radius: 6px; font-size: 0.85rem; margin-bottom: 15px; font-weight: 600;}
        .exito { color: #065f46; background: #d1fae5; padding: 10px; border-radius: 6px; font-size: 0.85rem; margin-bottom: 15px; font-weight: 600;}
    </style>
</head>
<body>
    <div class="card">
        <h2>Verificación 2FA</h2>
        <p>Por seguridad, ingresa el código de 6 dígitos que ha sido enviado a tu correo o WhatsApp.</p>
        
        <?php if($error): ?><div class="error">⚠️ <?= $error ?></div><?php endif; ?>
        <?php if($mensaje_exito): ?><div class="exito">✅ <?= $mensaje_exito ?></div><?php endif; ?>

        <form method="POST" action="verificar.php">
            <input type="text" name="codigo_ingresado" class="form-input" placeholder="000000" maxlength="6" autocomplete="off" required autofocus>
            <button type="submit" class="btn-primary">Verificar e Ingresar</button>
        </form>
    </div>
</body>
</html>