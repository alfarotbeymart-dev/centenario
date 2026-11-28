<?php
session_start();
require_once 'conexion.php';

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre  = trim($_POST['nombre'] ?? '');
    $usuario = trim($_POST['usuario'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $pass    = $_POST['password'] ?? '';

    if ($nombre && $usuario && $email && $pass) {
        // Encriptar la contraseña (Vital para la seguridad y para que el login funcione)
        $passHash = password_hash($pass, PASSWORD_DEFAULT);
        
        // Etiqueta automática
        $rol = 'estudiante'; 
        
        // ── PROCESAR FOTO DE ROSTRO ──
        $foto_url = null;
        if (isset($_FILES['foto_rostro']) && $_FILES['foto_rostro']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/perfiles/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $ext = pathinfo($_FILES['foto_rostro']['name'], PATHINFO_EXTENSION);
            $nuevo_nombre = 'rostro_' . time() . '_' . rand(100,999) . '.' . $ext;
            if (move_uploaded_file($_FILES['foto_rostro']['tmp_name'], $upload_dir . $nuevo_nombre)) {
                $foto_url = $upload_dir . $nuevo_nombre;
            }
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre_completo, rol, usuario, email, password_hash, foto_url) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nombre, $rol, $usuario, $email, $passHash, $foto_url]);
            
            // ── AUTO-LOGIN AL REGISTRARSE ──
            $_SESSION['usuario_id'] = $pdo->lastInsertId();
            $_SESSION['nombre']     = $nombre;
            $_SESSION['cargo']      = $cargo;
            $_SESSION['usuario']    = $usuario;
            $_SESSION['email']      = $email;
            $_SESSION['foto']       = null;
            
            // Redirección inmediata al panel
            header('Location: panel_estudiante.php');
            exit;
            
        } catch (PDOException $e) {
            // El código 23000 de SQL significa que hay datos duplicados (correo o usuario ya existen)
            if ($e->getCode() == 23000) {
                 $mensaje = "<div class='alert error'>⚠️ El nombre de usuario o correo electrónico ya están registrados.</div>";
            } else {
                 $mensaje = "<div class='alert error'>❌ Error de base de datos: " . $e->getMessage() . "</div>";
            }
        }
    } else {
        $mensaje = "<div class='alert error'>⚠️ Por favor, completa todos los campos.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Estudiante - ITSC</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Barlow:wght@400;500;600;700;900&family=Barlow+Condensed:wght@700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --azul-oscuro: #002d6b;
            --azul-medio: #0057b8;
            --naranja: #ff6a00;
            --texto-oscuro: #0a1628;
            --bg: #f4f7ff;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Barlow', sans-serif;
            background: linear-gradient(135deg, var(--bg) 0%, #e8f0fe 100%);
            color: var(--texto-oscuro);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .registro-box {
            background: white;
            border-radius: 14px;
            padding: 40px 36px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 16px 40px rgba(0,45,107,0.12);
        }
        .logo-box { text-align: center; margin-bottom: 24px; }
        .logo-box .itsc {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 900;
            font-size: 2rem;
            color: var(--azul-oscuro);
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .logo-box .itsc span { color: var(--naranja); }
        .logo-box p { font-size: 0.85rem; color: #7a8fa8; margin-top: 4px; }
        
        .form-label {
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--azul-oscuro);
            margin-bottom: 6px;
            display: block;
        }
        .form-input {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid #dde5f4;
            border-radius: 6px;
            font-family: 'Barlow', sans-serif;
            font-size: 0.95rem;
            margin-bottom: 18px;
            transition: all 0.3s;
            outline: none;
        }
        .form-input:focus {
            border-color: var(--azul-medio);
            box-shadow: 0 0 0 3px rgba(0,87,184,0.12);
        }
        .btn-submit {
            width: 100%;
            background: linear-gradient(135deg, var(--naranja), #ff8c33);
            color: white;
            font-family: 'Barlow', sans-serif;
            font-weight: 700;
            font-size: 1rem;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 14px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 6px 20px rgba(255,106,0,0.3);
            margin-top: 10px;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255,106,0,0.45);
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            font-size: 0.85rem;
            color: #7a8fa8;
            text-decoration: none;
            font-weight: 600;
        }
        .back-link:hover { color: var(--azul-medio); }
        
        /* Alertas */
        .alert { padding: 14px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; font-weight: 500; text-align: center; }
        .alert.error { background: #fee2e2; color: #991b1b; border: 1px solid #f87171; }
        .alert.success { background: #d1fae5; color: #065f46; border: 1px solid #34d399; }
        .alert a { color: #065f46; font-weight: 700; }
    </style>
</head>
<body>

    <div class="registro-box">
        <div class="logo-box">
            <div class="itsc">ITS<span>C</span></div>
            <p>Registro de nuevo estudiante</p>
        </div>

        <?= $mensaje ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <label class="form-label">Foto del Rostro (Para el Carnet)</label>
            <input type="file" class="form-input" name="foto_rostro" accept="image/*" required style="padding: 9px 12px; background: #f8fafc; cursor: pointer;">

            <label class="form-label">Nombre Completo</label>
            <input type="text" class="form-input" name="nombre" placeholder="Ej: Juan Pérez" required>

            <label class="form-label">Nombre de Usuario</label>
            <input type="text" class="form-input" name="usuario" placeholder="Ej: juan.perez" required>

            <label class="form-label">Correo Electrónico</label>
            <input type="email" class="form-input" name="email" placeholder="Ej: juan@mail.com" required>

            <label class="form-label">Contraseña</label>
            <input type="password" class="form-input" name="password" placeholder="Crea una contraseña segura" required>

            <button type="submit" class="btn-submit">Crear Cuenta</button>
        </form>

        <a href="index.php" class="back-link">← Volver al Inicio</a>
    </div>

</body>
</html>