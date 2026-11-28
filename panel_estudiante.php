<?php
session_start();
require_once 'conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}
if (strtoupper(trim($_SESSION['cargo'])) !== 'ESTUDIANTE') {
    header('Location: panel.php');
    exit;
}

$nombre = $_SESSION['nombre'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Panel Estudiante — ITSC</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;600;700&family=Barlow+Condensed:wght@700;900&family=Bebas+Neue&display=swap" rel="stylesheet">
<style>
:root { --azul-oscuro:#002d6b; --azul-medio:#0057b8; --naranja:#ff6a00; --naranja-claro:#ff8c33; --bg:#f0f4ff; }
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'Barlow',sans-serif; background:var(--bg); min-height:100vh; }
header { background:linear-gradient(135deg,var(--azul-oscuro),var(--azul-medio)); padding:18px 36px; display:flex; align-items:center; justify-content:space-between; }
.logo { font-family:'Barlow Condensed',sans-serif; font-weight:900; font-size:1.6rem; color:white; letter-spacing:3px; text-transform:uppercase; }
.logo span { color:var(--naranja); }
.user-info { color:rgba(255,255,255,0.85); font-size:0.88rem; display:flex; align-items:center; gap:16px; }
.btn-logout { background:rgba(231,76,60,0.2); border:1px solid rgba(231,76,60,0.4); color:#ff8080; font-family:'Barlow',sans-serif; font-size:0.8rem; font-weight:600; letter-spacing:1px; text-transform:uppercase; padding:8px 18px; border-radius:6px; cursor:pointer; text-decoration:none; transition:background 0.2s; }
.btn-logout:hover { background:rgba(231,76,60,0.4); color:white; }
.content { max-width:900px; margin:0 auto; padding:48px 20px; }
.welcome-card { background:white; border-radius:12px; padding:36px 32px; box-shadow:0 4px 24px rgba(0,45,107,0.10); margin-bottom:28px; border-left:5px solid var(--naranja); }
.welcome-title { font-family:'Barlow Condensed',sans-serif; font-weight:900; font-size:1.8rem; color:var(--azul-oscuro); text-transform:uppercase; letter-spacing:1px; }
.welcome-title span { color:var(--naranja); }
.welcome-sub { color:#5a6a80; margin-top:8px; font-size:0.95rem; }
.info-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:20px; }
.info-tile { background:white; border-radius:10px; padding:28px 24px; text-align:center; box-shadow:0 4px 16px rgba(0,45,107,0.08); }
.tile-icon { font-size:2.5rem; margin-bottom:10px; }
.tile-title { font-family:'Barlow Condensed',sans-serif; font-weight:700; font-size:1.1rem; color:var(--azul-oscuro); text-transform:uppercase; margin-bottom:6px; }
.tile-text { font-size:0.85rem; color:#7a8fa8; line-height:1.5; }
</style>
</head>
<body>
<header>
    <div class="logo">ITS<span>C</span></div>
    <div class="user-info">
        <span>👤 <?= htmlspecialchars($nombre) ?></span>
        <a href="logout.php" class="btn-logout">Cerrar sesión</a>
    </div>
</header>

<div class="content">
    <div class="welcome-card">
        <div class="welcome-title">Bienvenido, <span><?= htmlspecialchars(explode(' ', $nombre)[0]) ?></span></div>
        <div class="welcome-sub">Este es tu portal estudiantil del Instituto Tecnológico Superior Centenario.</div>
    </div>

    <div class="info-grid">
        <div class="info-tile">
            <div class="tile-icon">📋</div>
            <div class="tile-title">Mi inscripción</div>
            <div class="tile-text">Consulta el estado de tu solicitud de inscripción.</div>
        </div>
        <div class="info-tile">
            <div class="tile-icon">📅</div>
            <div class="tile-title">Horarios</div>
            <div class="tile-text">Descarga los horarios de tu carrera por semestre.</div>
        </div>
        <div class="info-tile">
            <div class="tile-icon">📣</div>
            <div class="tile-title">Anuncios</div>
            <div class="tile-text">Revisa las últimas noticias y eventos institucionales.</div>
        </div>
        <div class="info-tile">
            <div class="tile-icon">🎓</div>
            <div class="tile-title">Malla curricular</div>
            <div class="tile-text">Consulta las materias de tu carrera por gestión.</div>
        </div>
    </div>
</div>
</body>
</html>