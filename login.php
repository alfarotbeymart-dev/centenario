<?php
require_once 'conexion.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$usuario  = trim($_POST['usuario'] ?? '');
$password = trim($_POST['password'] ?? '');

if (!$usuario || !$password) {
    header('Location: index.php?error=credenciales');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE (usuario = ? OR email = ?) AND estado = 'activo' LIMIT 1");
$stmt->execute([$usuario, $usuario]);
$user = $stmt->fetch();

// Verificamos contraseña encriptada (o texto plano para tu admin antiguo '123')
if ($user && (password_verify($password, $user['password_hash']) || $user['password_hash'] === $password)) {
    $_SESSION['usuario_id'] = $user['id'];
    $_SESSION['nombre']     = $user['nombre_completo'];
    $_SESSION['cargo']      = $user['cargo'];
    $_SESSION['email']      = $user['email'];
    $_SESSION['foto']       = $user['foto_url'];

    $cargo = strtoupper(trim($user['cargo']));
    
    // ── ENRUTAMIENTO INTELIGENTE SEGÚN LA ETIQUETA ──
    if ($cargo === 'ADMINISTRATIVO') {
        header('Location: panel.php');
    } elseif ($cargo === 'ESTUDIANTE') {
        header('Location: panel_estudiante.php');
    } elseif ($cargo === 'DOCENTE') {
        header('Location: panel_docente.php');
    } else {
        header('Location: index.php?error=acceso');
    }
    exit;
} else {
    header('Location: index.php?error=credenciales');
    exit;
}
?>