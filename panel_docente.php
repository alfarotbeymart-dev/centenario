<?php
session_start();
require_once 'conexion.php';

// ── AUTH: solo DOCENTE ──
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}
if (strtoupper(trim($_SESSION['cargo'])) !== 'DOCENTE') {
    if (strtoupper(trim($_SESSION['cargo'])) === 'ADMINISTRATIVO') {
        header('Location: panel.php');
    } elseif (strtoupper(trim($_SESSION['cargo'])) === 'ESTUDIANTE') {
        header('Location: panel_estudiante.php');
    } else {
        session_destroy();
        header('Location: index.php?error=acceso');
    }
    exit;
}

$docente = [
    'nombre' => $_SESSION['nombre'],
    'cargo'  => $_SESSION['cargo'],
    'email'  => $_SESSION['email'],
    'foto'   => $_SESSION['foto'] ?? '',
    'id'     => $_SESSION['usuario_id'],
];

// ── Cargar carreras para selects ──
$carreras = $pdo->query("SELECT id, nombre FROM carreras ORDER BY nombre")->fetchAll();

// ── Cargar materias ──
$materias = $pdo->query("SELECT m.id, m.nombre, c.nombre AS carrera FROM materias m JOIN carreras c ON m.carrera_id = c.id ORDER BY c.nombre, m.nombre")->fetchAll();

// ── Horarios subidos por este docente ──
$horarios = $pdo->prepare("
    SELECT d.*, c.nombre AS carrera_nombre
    FROM documentos_academicos d
    JOIN carreras c ON d.carrera_id = c.id
    WHERE d.tipo = 'horario' AND d.creado_por = ?
    ORDER BY d.fecha_subida DESC
");
$horarios->execute([$docente['id']]);
$horarios = $horarios->fetchAll();

// ── Anuncios recientes (solo lectura) ──
$anuncios = $pdo->query("SELECT * FROM anuncios ORDER BY fecha_publicacion DESC LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Panel Docente — ITSC</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@300;400;500;600;700;900&family=Barlow+Condensed:wght@700;900&family=Bebas+Neue&display=swap" rel="stylesheet">
<style>
:root {
    --azul-oscuro:  #002d6b;
    --azul-medio:   #0057b8;
    --azul-claro:   #1a87e8;
    --naranja:      #ff6a00;
    --naranja-cl:   #ff8c33;
    --dorado:       #ffc107;
    --verde:        #00b894;
    --rojo:         #e74c3c;
    --amarillo:     #f39c12;
    --morado:       #6c5ce7;
    --blanco:       #ffffff;
    --sidebar-w:    260px;
    --bg:           #f0f4ff;
    --card:         #ffffff;
    --txt:          #0a1628;
    --txt-soft:     #5a6a80;
    --border:       #dde5f4;
    --shadow:       0 4px 24px rgba(0,45,107,0.10);
}

* { margin:0; padding:0; box-sizing:border-box; }
html { scroll-behavior:smooth; }
body { font-family:'Barlow',sans-serif; background:var(--bg); color:var(--txt); display:flex; min-height:100vh; overflow-x:hidden; }

/* ── SIDEBAR ── */
.sidebar {
    width: var(--sidebar-w);
    background: linear-gradient(180deg, var(--azul-oscuro) 0%, #001e4d 100%);
    display: flex;
    flex-direction: column;
    position: fixed;
    top:0; left:0; bottom:0;
    z-index: 200;
    transition: transform 0.3s ease;
    overflow-y: auto;
}
.sidebar-logo { padding: 28px 24px 20px; border-bottom: 1px solid rgba(255,255,255,0.08); }
.sidebar-logo .itsc { font-family:'Barlow Condensed',sans-serif; font-weight:900; font-size:1.8rem; color:white; letter-spacing:3px; text-transform:uppercase; }
.sidebar-logo .itsc span { color:var(--naranja); }
.sidebar-logo .tagline { font-size:0.65rem; color:rgba(255,255,255,0.4); letter-spacing:2px; text-transform:uppercase; margin-top:2px; }

.sidebar-profile { padding: 20px 24px; display:flex; align-items:center; gap:12px; border-bottom:1px solid rgba(255,255,255,0.08); }
.sp-avatar { width:44px; height:44px; border-radius:50%; background:linear-gradient(135deg,var(--morado),var(--azul-claro)); display:flex; align-items:center; justify-content:center; font-size:1.2rem; font-weight:900; color:white; flex-shrink:0; overflow:hidden; }
.sp-avatar img { width:100%; height:100%; object-fit:cover; }
.sp-name { font-size:0.82rem; font-weight:700; color:white; line-height:1.2; }
.sp-role { font-size:0.68rem; color:rgba(255,255,255,0.45); letter-spacing:1px; text-transform:uppercase; }

.sidebar-nav { padding: 18px 14px; flex:1; }
.nav-group-title { font-size:0.62rem; font-weight:700; letter-spacing:2.5px; text-transform:uppercase; color:rgba(255,255,255,0.28); padding: 14px 10px 8px; }
.nav-item { display:flex; align-items:center; gap:12px; padding:11px 14px; border-radius:8px; cursor:pointer; color:rgba(255,255,255,0.6); font-size:0.875rem; font-weight:500; letter-spacing:0.3px; transition:all 0.2s ease; margin-bottom:2px; position:relative; text-decoration:none; }
.nav-item .icon { font-size:1.1rem; width:22px; text-align:center; }
.nav-item:hover { background:rgba(255,255,255,0.08); color:white; }
.nav-item.active { background:linear-gradient(135deg,var(--morado) 0%,var(--azul-claro) 100%); color:white; box-shadow:0 4px 14px rgba(108,92,231,0.4); }
.nav-badge { margin-left:auto; background:var(--naranja); color:white; font-size:0.65rem; font-weight:700; padding:2px 7px; border-radius:50px; min-width:20px; text-align:center; }

.sidebar-footer { padding:16px 14px; border-top:1px solid rgba(255,255,255,0.08); }
.btn-logout { display:flex; align-items:center; gap:10px; width:100%; padding:11px 14px; background:rgba(231,76,60,0.12); border:1px solid rgba(231,76,60,0.25); border-radius:8px; color:#ff8080; font-family:'Barlow',sans-serif; font-size:0.875rem; font-weight:600; cursor:pointer; transition:all 0.2s; letter-spacing:0.5px; text-transform:uppercase; }
.btn-logout:hover { background:rgba(231,76,60,0.25); color:white; }

/* ── MAIN ── */
.main { margin-left: var(--sidebar-w); flex:1; display:flex; flex-direction:column; min-height:100vh; }

.topbar { background:white; border-bottom:1px solid var(--border); padding:0 32px; height:64px; display:flex; align-items:center; justify-content:space-between; position:sticky; top:0; z-index:100; box-shadow:0 2px 12px rgba(0,45,107,0.06); }
.topbar-title { font-family:'Barlow Condensed',sans-serif; font-weight:900; font-size:1.35rem; color:var(--azul-oscuro); text-transform:uppercase; letter-spacing:1px; }
.topbar-right { display:flex; align-items:center; gap:16px; }
.topbar-date { font-size:0.8rem; color:var(--txt-soft); letter-spacing:0.5px; }
.topbar-avatar { width:38px; height:38px; border-radius:50%; background:linear-gradient(135deg,var(--morado),var(--azul-claro)); display:flex; align-items:center; justify-content:center; font-weight:700; color:white; font-size:0.9rem; cursor:pointer; overflow:hidden; border:2px solid var(--border); transition:border-color 0.2s; }
.topbar-avatar:hover { border-color:var(--morado); }
.topbar-avatar img { width:100%; height:100%; object-fit:cover; }

/* ── CONTENT ── */
.content { padding:32px; flex:1; }
.panel { display:none; }
.panel.active { display:block; animation:fadePanel 0.3s ease; }
@keyframes fadePanel { from{opacity:0;transform:translateY(10px)} to{opacity:1;transform:translateY(0)} }

.sec-head { margin-bottom:28px; }
.sec-head h2 { font-family:'Barlow Condensed',sans-serif; font-weight:900; font-size:1.8rem; color:var(--azul-oscuro); text-transform:uppercase; letter-spacing:1px; }
.sec-head p { font-size:0.9rem; color:var(--txt-soft); margin-top:4px; }

/* Stats */
.stats-row { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:20px; margin-bottom:32px; }
.stat-card { background:white; border-radius:12px; padding:24px 22px; box-shadow:var(--shadow); border-top:4px solid var(--azul-medio); position:relative; overflow:hidden; transition:transform 0.2s; }
.stat-card:hover { transform:translateY(-3px); }
.stat-card.morado  { border-top-color:var(--morado); }
.stat-card.naranja { border-top-color:var(--naranja); }
.stat-card.verde   { border-top-color:var(--verde); }
.stat-card.amarillo{ border-top-color:var(--amarillo); }
.sc-icon { font-size:2rem; margin-bottom:8px; }
.sc-num { font-family:'Bebas Neue',cursive; font-size:2.8rem; color:var(--azul-oscuro); line-height:1; }
.sc-lbl { font-size:0.78rem; color:var(--txt-soft); letter-spacing:1.5px; text-transform:uppercase; margin-top:4px; }
.sc-bg { position:absolute; right:-10px; bottom:-10px; font-size:5rem; opacity:0.05; }

/* Cards */
.card { background:white; border-radius:12px; box-shadow:var(--shadow); padding:28px; margin-bottom:24px; }
.card-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; flex-wrap:wrap; gap:10px; }
.card-title { font-family:'Barlow Condensed',sans-serif; font-weight:900; font-size:1.1rem; color:var(--azul-oscuro); text-transform:uppercase; letter-spacing:1px; }

/* Tabla */
.tbl-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; font-size:0.875rem; }
thead th { background:var(--bg); padding:10px 14px; text-align:left; font-size:0.7rem; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:var(--txt-soft); border-bottom:2px solid var(--border); }
tbody tr { border-bottom:1px solid var(--border); transition:background 0.15s; }
tbody tr:hover { background:#f7f9ff; }
tbody td { padding:12px 14px; vertical-align:middle; }
.td-name { font-weight:600; color:var(--txt); }
.td-sub  { font-size:0.75rem; color:var(--txt-soft); }

/* Badges */
.badge { display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:50px; font-size:0.7rem; font-weight:700; letter-spacing:1px; text-transform:uppercase; }
.badge.pendiente { background:#fff3cd; color:#856404; }
.badge.aprobado  { background:#d1fae5; color:#065f46; }
.badge.rechazado { background:#fee2e2; color:#991b1b; }
.badge.info      { background:#dbeafe; color:#1e40af; }
.badge.evento    { background:#ede9fe; color:#5b21b6; }
.badge.parcial1  { background:#ede9fe; color:#5b21b6; }
.badge.parcial2  { background:#fce7f3; color:#9d174d; }
.badge.final     { background:#d1fae5; color:#065f46; }
.badge.horario   { background:#dbeafe; color:#1e40af; }

/* Botones */
.btn-sm { padding:6px 12px; border-radius:6px; font-size:0.72rem; font-weight:700; letter-spacing:0.5px; text-transform:uppercase; border:none; cursor:pointer; transition:all 0.2s; display:inline-flex; align-items:center; gap:5px; }
.btn-sm.verde  { background:#d1fae5; color:#065f46; }
.btn-sm.verde:hover  { background:var(--verde); color:white; }
.btn-sm.rojo   { background:#fee2e2; color:#991b1b; }
.btn-sm.rojo:hover   { background:var(--rojo);  color:white; }
.btn-sm.azul   { background:#dbeafe; color:#1e40af; }
.btn-sm.azul:hover   { background:var(--azul-medio); color:white; }
.btn-sm.naranja{ background:#ffedd5; color:#9a3412; }
.btn-sm.naranja:hover{ background:var(--naranja); color:white; }
.btn-sm.gris   { background:#f1f5f9; color:#475569; }
.btn-sm.gris:hover   { background:#94a3b8; color:white; }
.btn-sm.morado { background:#ede9fe; color:#5b21b6; }
.btn-sm.morado:hover { background:var(--morado); color:white; }

.btn-primary { padding:10px 22px; background:linear-gradient(135deg,var(--azul-oscuro),var(--azul-medio)); color:white; border:none; border-radius:7px; font-family:'Barlow',sans-serif; font-weight:700; font-size:0.82rem; letter-spacing:1.5px; text-transform:uppercase; cursor:pointer; transition:all 0.25s; box-shadow:0 4px 14px rgba(0,45,107,0.25); display:inline-flex; align-items:center; gap:7px; }
.btn-primary:hover { transform:translateY(-2px); box-shadow:0 8px 22px rgba(0,45,107,0.35); }
.btn-morado { background:linear-gradient(135deg,var(--morado),var(--azul-claro)); box-shadow:0 4px 14px rgba(108,92,231,0.3); }
.btn-morado:hover { box-shadow:0 8px 22px rgba(108,92,231,0.45); }
.btn-naranja { background:linear-gradient(135deg,var(--naranja),var(--naranja-cl)); box-shadow:0 4px 14px rgba(255,106,0,0.3); }
.btn-naranja:hover { box-shadow:0 8px 22px rgba(255,106,0,0.45); }
.btn-verde { background:linear-gradient(135deg,var(--verde),#00cba8); box-shadow:0 4px 14px rgba(0,184,148,0.3); }
.btn-verde:hover { box-shadow:0 8px 22px rgba(0,184,148,0.45); }

/* Upload zone */
.upload-zone { border:2px dashed var(--border); border-radius:10px; padding:32px; text-align:center; cursor:pointer; transition:all 0.25s; background:#f7f9ff; }
.upload-zone:hover { border-color:var(--morado); background:#f3f0ff; }
.upload-zone .icon { font-size:2.2rem; margin-bottom:8px; display:block; }
.upload-zone p { font-size:0.88rem; color:var(--txt-soft); }
.upload-zone strong { color:var(--morado); }

/* Form */
.form-grid { display:grid; grid-template-columns:1fr 1fr; gap:18px; }
.form-group { display:flex; flex-direction:column; gap:6px; }
.form-group.full { grid-column:1/-1; }
.form-label { font-size:0.72rem; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:var(--azul-oscuro); }
.form-input, .form-select, .form-textarea { padding:11px 14px; border:1.5px solid var(--border); border-radius:7px; font-family:'Barlow',sans-serif; font-size:0.92rem; color:var(--txt); outline:none; transition:all 0.2s; background:white; }
.form-input:focus, .form-select:focus, .form-textarea:focus { border-color:var(--morado); box-shadow:0 0 0 3px rgba(108,92,231,0.1); }
.form-textarea { min-height:90px; resize:vertical; }

/* Notas tabla especial */
.notas-table input[type=number] { width:72px; padding:6px 8px; border:1.5px solid var(--border); border-radius:6px; font-family:'Barlow',sans-serif; font-size:0.88rem; text-align:center; outline:none; transition:border-color 0.2s; }
.notas-table input[type=number]:focus { border-color:var(--morado); }
.nota-prom { font-family:'Bebas Neue',cursive; font-size:1.3rem; }
.nota-prom.aprobado { color:var(--verde); }
.nota-prom.reprobado { color:var(--rojo); }

/* Anuncios */
.anuncio-item { display:flex; gap:16px; align-items:flex-start; padding:14px; border-radius:10px; background:var(--bg); margin-bottom:10px; }
.anuncio-dot { width:10px; height:10px; border-radius:50%; margin-top:5px; flex-shrink:0; }
.anuncio-dot.info  { background:var(--azul-claro); }
.anuncio-dot.evento{ background:#8b5cf6; }
.anuncio-dot.urgente{ background:var(--rojo); }
.anuncio-title { font-weight:700; font-size:0.9rem; }
.anuncio-desc  { font-size:0.82rem; color:var(--txt-soft); margin-top:2px; }
.anuncio-fecha { font-size:0.72rem; color:var(--txt-soft); margin-top:4px; }

/* Perfil */
.perfil-wrap { display:grid; grid-template-columns:280px 1fr; gap:24px; align-items:start; }
.perfil-card { background:white; border-radius:14px; box-shadow:var(--shadow); padding:32px 24px; text-align:center; }
.perfil-avatar-wrap { position:relative; display:inline-block; margin-bottom:16px; }
.perfil-avatar { width:100px; height:100px; border-radius:50%; background:linear-gradient(135deg,var(--morado),var(--azul-claro)); display:flex; align-items:center; justify-content:center; font-size:2.5rem; font-weight:900; color:white; overflow:hidden; border:4px solid var(--border); }
.perfil-avatar img { width:100%; height:100%; object-fit:cover; }
.perfil-cam { position:absolute; bottom:0; right:0; width:30px; height:30px; border-radius:50%; background:var(--morado); border:2px solid white; display:flex; align-items:center; justify-content:center; font-size:0.8rem; cursor:pointer; transition:transform 0.2s; }
.perfil-cam:hover { transform:scale(1.1); }
.perfil-name { font-family:'Barlow Condensed',sans-serif; font-weight:900; font-size:1.3rem; color:var(--azul-oscuro); text-transform:uppercase; }
.perfil-rol { font-size:0.75rem; color:var(--txt-soft); letter-spacing:1px; text-transform:uppercase; margin-top:2px; }
.perfil-divider { height:1px; background:var(--border); margin:20px 0; }
.perfil-stat-row { display:flex; justify-content:space-around; }
.ps-item { text-align:center; }
.ps-num { font-family:'Bebas Neue',cursive; font-size:1.8rem; color:var(--azul-oscuro); }
.ps-lbl { font-size:0.68rem; color:var(--txt-soft); letter-spacing:1px; text-transform:uppercase; }

/* Tabs */
.tab-row { display:flex; gap:4px; margin-bottom:24px; border-bottom:2px solid var(--border); }
.tab-btn2 { padding:10px 18px; font-family:'Barlow',sans-serif; font-weight:600; font-size:0.82rem; letter-spacing:0.5px; text-transform:uppercase; border:none; background:none; color:var(--txt-soft); cursor:pointer; border-bottom:3px solid transparent; margin-bottom:-2px; transition:all 0.2s; }
.tab-btn2.active { color:var(--morado); border-bottom-color:var(--morado); }
.tab-btn2:hover:not(.active) { color:var(--txt); }
.tab-content { display:none; }
.tab-content.active { display:block; animation:fadePanel 0.25s ease; }

/* Modal */
.modal-ov { position:fixed; inset:0; background:rgba(0,20,60,0.55); backdrop-filter:blur(4px); z-index:9000; display:flex; align-items:center; justify-content:center; opacity:0; visibility:hidden; transition:all 0.3s; }
.modal-ov.open { opacity:1; visibility:visible; }
.modal-box2 { background:white; border-radius:14px; padding:36px 32px; max-width:520px; width:90%; position:relative; box-shadow:0 20px 60px rgba(0,20,80,0.3); transform:translateY(20px); transition:transform 0.3s; }
.modal-ov.open .modal-box2 { transform:translateY(0); }
.modal-x { position:absolute; top:14px; right:18px; background:none; border:none; font-size:1.3rem; color:#8899b0; cursor:pointer; transition:color 0.2s; }
.modal-x:hover { color:var(--rojo); }

/* Toasts */
.toast-wrap { position:fixed; top:20px; right:20px; z-index:9999; display:flex; flex-direction:column; gap:8px; }
.toast { background:white; border-left:4px solid var(--verde); border-radius:8px; padding:12px 18px; box-shadow:0 6px 24px rgba(0,0,0,0.12); font-size:0.85rem; font-weight:600; color:var(--txt); display:flex; align-items:center; gap:8px; animation:toastIn 0.3s ease; max-width:320px; }
.toast.error { border-left-color:var(--rojo); }
.toast.warn  { border-left-color:var(--amarillo); }
@keyframes toastIn { from{opacity:0;transform:translateX(30px)} to{opacity:1;transform:translateX(0)} }

/* Password strength */
.pw-strength { height:4px; border-radius:2px; background:#eee; margin-top:6px; overflow:hidden; }
.pw-bar { height:100%; border-radius:2px; width:0%; transition:width 0.3s, background 0.3s; }

/* Responsive */
@media(max-width:900px) {
    .sidebar { transform:translateX(-100%); }
    .sidebar.open { transform:translateX(0); }
    .main { margin-left:0; }
    .perfil-wrap { grid-template-columns:1fr; }
    .form-grid { grid-template-columns:1fr; }
}
</style>
</head>
<body>

<div class="toast-wrap" id="toastWrap"></div>

<!-- ══ SIDEBAR ══ -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="itsc">ITS<span>C</span></div>
        <div class="tagline">Panel Docente</div>
    </div>
    <div class="sidebar-profile">
        <div class="sp-avatar" id="sidebarAvatar">
            <?= strtoupper(substr($docente['nombre'], 0, 1)) ?>
        </div>
        <div>
            <div class="sp-name"><?= htmlspecialchars($docente['nombre']) ?></div>
            <div class="sp-role">Docente</div>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-group-title">Principal</div>
        <a class="nav-item active" onclick="showPanel('dashboard',this)">
            <span class="icon">📊</span> Dashboard
        </a>

        <div class="nav-group-title">Académico</div>
        <a class="nav-item" onclick="showPanel('notas',this)">
            <span class="icon">📝</span> Registrar Notas
        </a>
        <a class="nav-item" onclick="showPanel('parciales',this)">
            <span class="icon">📄</span> Parciales
        </a>
        <a class="nav-item" onclick="showPanel('horarios',this)">
            <span class="icon">🗓️</span> Mis Horarios
        </a>

        <div class="nav-group-title">Información</div>
        <a class="nav-item" onclick="showPanel('anuncios',this)">
            <span class="icon">📢</span> Anuncios
        </a>

        <div class="nav-group-title">Cuenta</div>
        <a class="nav-item" onclick="showPanel('perfil',this)">
            <span class="icon">⚙️</span> Mi Perfil
        </a>
    </nav>
    <div class="sidebar-footer">
        <button class="btn-logout" onclick="confirmarLogout()">
            <span>🚪</span> Cerrar Sesión
        </button>
    </div>
</aside>

<!-- ══ MAIN ══ -->
<div class="main">
    <div class="topbar">
        <div style="display:flex;align-items:center;gap:14px;">
            <button onclick="toggleSidebar()" style="display:none;background:none;border:none;font-size:1.4rem;cursor:pointer;" id="menuBtn">☰</button>
            <div class="topbar-title" id="topbarTitle">Dashboard</div>
        </div>
        <div class="topbar-right">
            <div class="topbar-date" id="fechaHoy"></div>
            <div class="topbar-avatar" onclick="showPanel('perfil',null)" id="topbarAvatar">
                <?= strtoupper(substr($docente['nombre'], 0, 1)) ?>
            </div>
        </div>
    </div>

    <div class="content">

        <!-- ══ DASHBOARD ══ -->
        <div class="panel active" id="panel-dashboard">
            <div class="sec-head">
                <h2>Bienvenido, <?= explode(' ', $docente['nombre'])[0] ?? 'Docente' ?> 👋</h2>
                <p>Panel docente — Instituto Tecnológico Superior Centenario</p>
            </div>
            <div class="stats-row">
                <div class="stat-card morado">
                    <div class="sc-icon">📚</div>
                    <div class="sc-num"><?= count($materias) ?></div>
                    <div class="sc-lbl">Materias</div>
                    <div class="sc-bg">📚</div>
                </div>
                <div class="stat-card naranja">
                    <div class="sc-icon">🗓️</div>
                    <div class="sc-num"><?= count($horarios) ?></div>
                    <div class="sc-lbl">Horarios subidos</div>
                    <div class="sc-bg">🗓️</div>
                </div>
                <div class="stat-card verde">
                    <div class="sc-icon">📢</div>
                    <div class="sc-num"><?= count($anuncios) ?></div>
                    <div class="sc-lbl">Anuncios activos</div>
                    <div class="sc-bg">📢</div>
                </div>
                <div class="stat-card amarillo">
                    <div class="sc-icon">📄</div>
                    <div class="sc-num">3</div>
                    <div class="sc-lbl">Tipos de parcial</div>
                    <div class="sc-bg">📄</div>
                </div>
            </div>

            <!-- Accesos rápidos -->
            <div class="card">
                <div class="card-head"><span class="card-title">⚡ Accesos Rápidos</span></div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;">
                    <button class="btn-primary btn-morado" style="justify-content:center;padding:18px;" onclick="showPanel('notas',null)">
                        📝 Registrar Notas
                    </button>
                    <button class="btn-primary btn-naranja" style="justify-content:center;padding:18px;" onclick="showPanel('parciales',null)">
                        📄 Subir Parcial
                    </button>
                    <button class="btn-primary" style="justify-content:center;padding:18px;" onclick="showPanel('horarios',null)">
                        🗓️ Subir Horario
                    </button>
                    <button class="btn-primary btn-verde" style="justify-content:center;padding:18px;" onclick="showPanel('anuncios',null)">
                        📢 Ver Anuncios
                    </button>
                </div>
            </div>

            <!-- Anuncios recientes -->
            <div class="card">
                <div class="card-head">
                    <span class="card-title">📢 Últimos Anuncios</span>
                    <button class="btn-primary btn-morado" onclick="showPanel('anuncios',null)">Ver todos →</button>
                </div>
                <?php foreach(array_slice($anuncios, 0, 3) as $a): ?>
                <div class="anuncio-item">
                    <div class="anuncio-dot <?= $a['tipo'] ?>"></div>
                    <div>
                        <div class="anuncio-title"><?= htmlspecialchars($a['titulo']) ?></div>
                        <div class="anuncio-desc"><?= htmlspecialchars($a['descripcion']) ?></div>
                        <div class="anuncio-fecha">📅 <?= $a['fecha_publicacion'] ?></div>
                    </div>
                    <span class="badge <?= $a['tipo'] ?>" style="margin-left:auto;align-self:flex-start;"><?= ucfirst($a['tipo']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ══ NOTAS ══ -->
        <div class="panel" id="panel-notas">
            <div class="sec-head">
                <h2>📝 Registrar Notas</h2>
                <p>Ingresa y gestiona las calificaciones de tus estudiantes por materia y parcial</p>
            </div>

            <!-- Selector materia/parcial -->
            <div class="card">
                <div class="card-head"><span class="card-title">Seleccionar Materia y Parcial</span></div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Carrera</label>
                        <select class="form-select" id="notaCarrera" onchange="filtrarMaterias()">
                            <option value="">— Seleccionar carrera —</option>
                            <?php foreach($carreras as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Materia</label>
                        <select class="form-select" id="notaMateria">
                            <option value="">— Primero selecciona carrera —</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Parcial</label>
                        <select class="form-select" id="notaParcial">
                            <option value="parcial1">1er Parcial</option>
                            <option value="parcial2">2do Parcial</option>
                            <option value="final">Examen Final</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gestión / Semestre</label>
                        <select class="form-select" id="notaGestion">
                            <option>2025 - Primer Semestre</option>
                            <option>2025 - Segundo Semestre</option>
                            <option>2026 - Primer Semestre</option>
                        </select>
                    </div>
                </div>
                <div style="margin-top:18px;">
                    <button class="btn-primary btn-morado" onclick="cargarTablaNotas()">
                        📋 Cargar Lista de Estudiantes
                    </button>
                </div>
            </div>

            <!-- Tabla de notas -->
            <div class="card" id="tablaNotasCard" style="display:none;">
                <div class="card-head">
                    <span class="card-title" id="tablaNotasTitle">Notas — Materia</span>
                    <div style="display:flex;gap:8px;">
                        <button class="btn-sm morado" onclick="exportarNotas()">📥 Exportar</button>
                        <button class="btn-primary btn-morado" onclick="guardarNotas()">💾 Guardar Notas</button>
                    </div>
                </div>
                <div class="tbl-wrap">
                <table class="notas-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Estudiante</th>
                            <th>C.I.</th>
                            <th>Nota (0–100)</th>
                            <th>Promedio</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyNotas">
                        <!-- Se genera con JS -->
                    </tbody>
                </table>
                </div>
                <div style="margin-top:16px;font-size:0.8rem;color:var(--txt-soft);">
                    ℹ️ Nota mínima de aprobación: <strong>51</strong>. Los campos en blanco no se guardarán.
                </div>
            </div>
        </div>

        <!-- ══ PARCIALES ══ -->
        <div class="panel" id="panel-parciales">
            <div class="sec-head">
                <h2>📄 Parciales</h2>
                <p>Sube los exámenes parciales en PDF para que los estudiantes puedan consultarlos</p>
            </div>

            <!-- Subir parcial -->
            <div class="card">
                <div class="card-head"><span class="card-title">Subir Nuevo Parcial</span></div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Carrera</label>
                        <select class="form-select" id="parCarrera">
                            <option value="">— Seleccionar —</option>
                            <?php foreach($carreras as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Materia</label>
                        <input class="form-input" id="parMateria" placeholder="Ej: Programación I">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tipo de Parcial</label>
                        <select class="form-select" id="parTipo">
                            <option value="parcial1">1er Parcial</option>
                            <option value="parcial2">2do Parcial</option>
                            <option value="final">Examen Final</option>
                            <option value="recuperatorio">Recuperatorio</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gestión / Semestre</label>
                        <select class="form-select" id="parGestion">
                            <option>2025 - Primer Semestre</option>
                            <option>2025 - Segundo Semestre</option>
                            <option>2026 - Primer Semestre</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Fecha del parcial</label>
                        <input class="form-input" type="date" id="parFecha" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Observaciones</label>
                        <input class="form-input" id="parObs" placeholder="Ej: Temas 1-3, cap. 1 al 5">
                    </div>
                    <div class="form-group full">
                        <label class="form-label">Archivo del parcial (PDF)</label>
                        <div class="upload-zone" onclick="document.getElementById('parArchivo').click()">
                            <span class="icon">📄</span>
                            <p><strong>Arrastra o haz clic</strong> para subir el PDF del examen parcial</p>
                            <p id="parArchivoNombre" style="margin-top:8px;color:var(--morado);font-weight:600;"></p>
                        </div>
                        <input type="file" id="parArchivo" accept=".pdf,.doc,.docx" style="display:none"
                               onchange="document.getElementById('parArchivoNombre').textContent = this.files[0]?.name ?? ''">
                    </div>
                </div>
                <div style="margin-top:18px;display:flex;gap:10px;flex-wrap:wrap;">
                    <button class="btn-primary btn-naranja" onclick="subirParcial()">
                        📤 Subir Parcial
                    </button>
                    <button class="btn-sm gris" style="padding:10px 16px;" onclick="limpiarFormParcial()">
                        🔄 Limpiar
                    </button>
                </div>
            </div>

            <!-- Parciales subidos -->
            <div class="card">
                <div class="card-head">
                    <span class="card-title">Parciales Subidos</span>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <button class="btn-sm morado filtro-par active-filtro" onclick="filtrarParciales('todos',this)">Todos</button>
                        <button class="btn-sm morado filtro-par" onclick="filtrarParciales('parcial1',this)">1er Parcial</button>
                        <button class="btn-sm morado filtro-par" onclick="filtrarParciales('parcial2',this)">2do Parcial</button>
                        <button class="btn-sm verde filtro-par"  onclick="filtrarParciales('final',this)">Final</button>
                    </div>
                </div>
                <div class="tbl-wrap">
                <table>
                    <thead>
                        <tr><th>Materia</th><th>Carrera</th><th>Tipo</th><th>Gestión</th><th>Fecha</th><th>Observaciones</th><th>Acciones</th></tr>
                    </thead>
                    <tbody id="tbodyParciales">
                        <tr>
                            <td colspan="7" style="text-align:center;padding:40px;color:var(--txt-soft);">
                                <div style="font-size:2rem;margin-bottom:8px;">📄</div>
                                Aún no has subido parciales. Usa el formulario de arriba.
                            </td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <!-- ══ HORARIOS ══ -->
        <div class="panel" id="panel-horarios">
            <div class="sec-head">
                <h2>🗓️ Mis Horarios</h2>
                <p>Sube y gestiona los horarios de tus materias</p>
            </div>

            <!-- Subir horario -->
            <div class="card">
                <div class="card-head"><span class="card-title">Subir Nuevo Horario</span></div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Carrera</label>
                        <select class="form-select" id="horCarrera">
                            <option value="">— Seleccionar —</option>
                            <?php foreach($carreras as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gestión / Semestre</label>
                        <select class="form-select" id="horGestion">
                            <option>2025 - Primer Semestre</option>
                            <option>2025 - Segundo Semestre</option>
                            <option>2026 - Primer Semestre</option>
                        </select>
                    </div>
                    <div class="form-group full">
                        <label class="form-label">Archivo del horario (PDF / Excel)</label>
                        <div class="upload-zone" onclick="document.getElementById('horArchivo').click()">
                            <span class="icon">🗓️</span>
                            <p><strong>Arrastra o haz clic</strong> para subir tu horario</p>
                            <p id="horArchivoNombre" style="margin-top:8px;color:var(--azul-medio);font-weight:600;"></p>
                        </div>
                        <input type="file" id="horArchivo" accept=".pdf,.xlsx,.xls" style="display:none"
                               onchange="document.getElementById('horArchivoNombre').textContent = this.files[0]?.name ?? ''">
                    </div>
                </div>
                <div style="margin-top:18px;">
                    <button class="btn-primary" onclick="subirHorario()">💾 Guardar y Publicar Horario</button>
                </div>
            </div>

            <!-- Horarios publicados -->
            <div class="card">
                <div class="card-head"><span class="card-title">Horarios Publicados</span></div>
                <div class="tbl-wrap">
                <table>
                    <thead><tr><th>Carrera</th><th>Gestión</th><th>Fecha subida</th><th>Tipo</th><th>Acciones</th></tr></thead>
                    <tbody>
                    <?php if(empty($horarios)): ?>
                        <tr>
                            <td colspan="5" style="text-align:center;padding:40px;color:var(--txt-soft);">
                                <div style="font-size:2rem;margin-bottom:8px;">🗓️</div>
                                Aún no has subido horarios.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach($horarios as $h): ?>
                        <tr>
                            <td><?= htmlspecialchars($h['carrera_nombre']) ?></td>
                            <td><?= htmlspecialchars($h['gestion_semestre']) ?></td>
                            <td><?= $h['fecha_subida'] ?></td>
                            <td><span class="badge horario">Horario</span></td>
                            <td style="display:flex;gap:6px;">
                                <button class="btn-sm azul" onclick="toast('Descargando...','📥')">📥 Descargar</button>
                                <button class="btn-sm rojo" onclick="toast('Archivo eliminado','🗑','error')">🗑</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <!-- ══ ANUNCIOS ══ -->
        <div class="panel" id="panel-anuncios">
            <div class="sec-head">
                <h2>📢 Anuncios Institucionales</h2>
                <p>Mantente informado con las novedades del ITSC</p>
            </div>
            <div class="card">
                <?php if(empty($anuncios)): ?>
                <div style="text-align:center;padding:40px;color:var(--txt-soft);">
                    <div style="font-size:2.5rem;margin-bottom:10px;">📭</div>
                    No hay anuncios activos por el momento.
                </div>
                <?php else: ?>
                <?php foreach($anuncios as $a): ?>
                <div class="anuncio-item">
                    <div class="anuncio-dot <?= $a['tipo'] ?>"></div>
                    <div style="flex:1;">
                        <div class="anuncio-title"><?= htmlspecialchars($a['titulo']) ?></div>
                        <div class="anuncio-desc"><?= htmlspecialchars($a['descripcion']) ?></div>
                        <div class="anuncio-fecha">📅 <?= $a['fecha_publicacion'] ?></div>
                    </div>
                    <span class="badge <?= $a['tipo'] ?>" style="align-self:flex-start;"><?= ucfirst($a['tipo']) ?></span>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- ══ PERFIL ══ -->
        <div class="panel" id="panel-perfil">
            <div class="sec-head">
                <h2>⚙️ Mi Perfil</h2>
                <p>Configura tu cuenta docente</p>
            </div>
            <div class="perfil-wrap">
                <div class="perfil-card">
                    <div class="perfil-avatar-wrap">
                        <div class="perfil-avatar" id="perfilAvatar">
                            <?= strtoupper(substr($docente['nombre'], 0, 1)) ?>
                        </div>
                        <div class="perfil-cam" onclick="document.getElementById('avatarInput').click()">📷</div>
                        <input type="file" id="avatarInput" accept="image/*" style="display:none" onchange="cambiarAvatar(this)">
                    </div>
                    <div class="perfil-name" id="perfilName"><?= htmlspecialchars($docente['nombre']) ?></div>
                    <div class="perfil-rol">Docente</div>
                    <div class="perfil-divider"></div>
                    <div class="perfil-stat-row">
                        <div class="ps-item"><div class="ps-num"><?= count($materias) ?></div><div class="ps-lbl">Materias</div></div>
                        <div class="ps-item"><div class="ps-num"><?= count($horarios) ?></div><div class="ps-lbl">Horarios</div></div>
                        <div class="ps-item"><div class="ps-num" id="totalParciales">0</div><div class="ps-lbl">Parciales</div></div>
                    </div>
                    <div class="perfil-divider"></div>
                    <button class="btn-logout" style="width:100%;" onclick="confirmarLogout()">🚪 Cerrar Sesión</button>
                </div>

                <div class="card">
                    <div class="tab-row">
                        <button class="tab-btn2 active" onclick="switchTab('tab-datos',this)">👤 Datos personales</button>
                        <button class="tab-btn2" onclick="switchTab('tab-seguridad',this)">🔒 Seguridad</button>
                    </div>

                    <div class="tab-content active" id="tab-datos">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Nombre completo</label>
                                <input class="form-input" value="<?= htmlspecialchars($docente['nombre']) ?>" oninput="document.getElementById('perfilName').textContent=this.value">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Cargo</label>
                                <input class="form-input" value="Docente" readonly style="background:#f7f9ff;color:var(--txt-soft);">
                            </div>
                            <div class="form-group full">
                                <label class="form-label">Correo electrónico</label>
                                <input class="form-input" type="email" value="<?= htmlspecialchars($docente['email']) ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Teléfono</label>
                                <input class="form-input" placeholder="+591 7XXXXXXX">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Especialidad</label>
                                <input class="form-input" placeholder="Ej: Programación, Matemáticas">
                            </div>
                        </div>
                        <div style="margin-top:18px;">
                            <button class="btn-primary btn-morado" onclick="toast('Datos guardados','✅')">💾 Guardar Cambios</button>
                        </div>
                    </div>

                    <div class="tab-content" id="tab-seguridad">
                        <div style="display:flex;flex-direction:column;gap:14px;">
                            <div class="form-group">
                                <label class="form-label">Contraseña actual</label>
                                <input class="form-input" type="password" placeholder="••••••••">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Nueva contraseña</label>
                                <input class="form-input" type="password" placeholder="••••••••" oninput="checkPw(this.value)">
                                <div class="pw-strength"><div class="pw-bar" id="pwBar"></div></div>
                                <div style="font-size:0.72rem;color:var(--txt-soft);margin-top:4px;" id="pwTip">Escribe tu nueva contraseña</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Confirmar contraseña</label>
                                <input class="form-input" type="password" placeholder="••••••••">
                            </div>
                            <button class="btn-primary btn-morado" onclick="toast('Contraseña actualizada','🔒')">🔒 Cambiar Contraseña</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /content -->
</div><!-- /main -->

<!-- ══ MODAL LOGOUT ══ -->
<div class="modal-ov" id="modalLogout">
    <div class="modal-box2" style="max-width:360px;text-align:center;">
        <button class="modal-x" onclick="cerrarModal('modalLogout')">✕</button>
        <div style="font-size:3rem;margin-bottom:12px;">🚪</div>
        <div style="font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:1.4rem;color:var(--azul-oscuro);text-transform:uppercase;margin-bottom:8px;">¿Cerrar sesión?</div>
        <p style="font-size:0.88rem;color:var(--txt-soft);margin-bottom:24px;">Se cerrará tu sesión docente.</p>
        <div style="display:flex;gap:10px;justify-content:center;">
            <button class="btn-primary" style="background:linear-gradient(135deg,var(--rojo),#c0392b);box-shadow:0 4px 14px rgba(231,76,60,0.3);" onclick="logout()">Sí, cerrar sesión</button>
            <button class="btn-sm gris" style="padding:10px 18px;" onclick="cerrarModal('modalLogout')">Cancelar</button>
        </div>
    </div>
</div>

<script>
// ── Datos PHP → JS ──
const materiasPHP = <?= json_encode($materias) ?>;

// Estudiantes ficticios de ejemplo (se reemplazaría con fetch a BD)
const estudiantesEjemplo = [
    { nombre:'Ana Flores Quispe',   ci:'8234567' },
    { nombre:'Luis Mamani Condori', ci:'7654321' },
    { nombre:'María Cruz Tarqui',   ci:'9876543' },
    { nombre:'Pedro Villca Laime',  ci:'6543210' },
    { nombre:'Sofía Apaza Huanca',  ci:'5432109' },
];

// Parciales en memoria (sesión del usuario)
const parcialesSubidos = [];

// ── NAVEGACIÓN ──
const panelTitles = {
    dashboard:'Dashboard', notas:'Registrar Notas',
    parciales:'Parciales', horarios:'Mis Horarios',
    anuncios:'Anuncios', perfil:'Mi Perfil'
};

function showPanel(id, clickedEl) {
    document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    document.getElementById('panel-'+id).classList.add('active');
    document.getElementById('topbarTitle').textContent = panelTitles[id] || id;
    if (clickedEl) clickedEl.classList.add('active');
    else {
        document.querySelectorAll('.nav-item').forEach(n => {
            if (n.textContent.toLowerCase().includes(id.toLowerCase())) n.classList.add('active');
        });
    }
}

// ── FECHA ──
const dias = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
const meses = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
const hoy = new Date();
document.getElementById('fechaHoy').textContent =
    `${dias[hoy.getDay()]} ${hoy.getDate()} de ${meses[hoy.getMonth()]} ${hoy.getFullYear()}`;

// ── TOASTS ──
function toast(msg, icon='✅', tipo='') {
    const t = document.createElement('div');
    t.className = 'toast ' + tipo;
    t.innerHTML = `<span>${icon}</span><span>${msg}</span>`;
    document.getElementById('toastWrap').appendChild(t);
    setTimeout(() => t.remove(), 3500);
}

// ── NOTAS: filtrar materias por carrera ──
function filtrarMaterias() {
    const carreraId = document.getElementById('notaCarrera').value;
    const select = document.getElementById('notaMateria');
    select.innerHTML = '<option value="">— Seleccionar materia —</option>';
    materiasPHP
        .filter(m => !carreraId || String(m.carrera_id ?? '') === carreraId ||
                     materiasPHP.some(x => x.carrera === m.carrera))
        .forEach(m => {
            const opt = document.createElement('option');
            opt.value = m.id;
            opt.textContent = m.nombre;
            select.appendChild(opt);
        });
}

function cargarTablaNotas() {
    const materiaSel = document.getElementById('notaMateria');
    const parcialSel = document.getElementById('notaParcial');
    const titulo = `${materiaSel.options[materiaSel.selectedIndex]?.text || 'Materia'} — ${parcialSel.options[parcialSel.selectedIndex]?.text}`;
    document.getElementById('tablaNotasTitle').textContent = '📝 ' + titulo;

    const tbody = document.getElementById('tbodyNotas');
    tbody.innerHTML = '';
    estudiantesEjemplo.forEach((est, i) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td style="color:var(--txt-soft);font-size:0.8rem;">${i+1}</td>
            <td><div class="td-name">${est.nombre}</div></td>
            <td>${est.ci}</td>
            <td><input type="number" min="0" max="100" placeholder="—" id="nota_${i}" onchange="calcularProm(${i})" class="nota-input"></td>
            <td><span class="nota-prom" id="prom_${i}">—</span></td>
            <td><span class="badge pendiente" id="estado_${i}">Sin nota</span></td>
        `;
        tbody.appendChild(tr);
    });

    document.getElementById('tablaNotasCard').style.display = 'block';
    toast('Lista cargada. Ingresa las notas.', '📋');
}

function calcularProm(i) {
    const val = parseFloat(document.getElementById('nota_'+i).value);
    const promEl   = document.getElementById('prom_'+i);
    const estadoEl = document.getElementById('estado_'+i);
    if (isNaN(val)) { promEl.textContent = '—'; promEl.className = 'nota-prom'; estadoEl.className = 'badge pendiente'; estadoEl.textContent = 'Sin nota'; return; }
    promEl.textContent = val.toFixed(1);
    if (val >= 51) {
        promEl.className = 'nota-prom aprobado';
        estadoEl.className = 'badge aprobado';
        estadoEl.textContent = 'Aprobado';
    } else {
        promEl.className = 'nota-prom reprobado';
        estadoEl.className = 'badge rechazado';
        estadoEl.textContent = 'Reprobado';
    }
}

function guardarNotas() {
    const materia = document.getElementById('notaMateria').value;
    if (!materia) { toast('Selecciona una materia primero','⚠️','warn'); return; }
    toast('Notas guardadas correctamente', '✅');
}

function exportarNotas() {
    toast('Exportando notas a Excel...', '📥');
}

// ── PARCIALES ──
function subirParcial() {
    const carrera = document.getElementById('parCarrera');
    const materia = document.getElementById('parMateria').value.trim();
    const tipo    = document.getElementById('parTipo');
    const gestion = document.getElementById('parGestion').value;
    const fecha   = document.getElementById('parFecha').value;
    const obs     = document.getElementById('parObs').value.trim();
    const archivo = document.getElementById('parArchivo').files[0];

    if (!carrera.value || !materia) { toast('Completa carrera y materia', '⚠️', 'warn'); return; }
    if (!archivo) { toast('Adjunta el archivo del parcial', '⚠️', 'warn'); return; }

    const p = {
        carrera: carrera.options[carrera.selectedIndex].text,
        materia, tipo: tipo.value, tipoLabel: tipo.options[tipo.selectedIndex].text,
        gestion, fecha, obs, archivo: archivo.name
    };
    parcialesSubidos.push(p);
    renderParciales();
    limpiarFormParcial();
    document.getElementById('totalParciales').textContent = parcialesSubidos.length;
    toast(`Parcial "${materia}" subido correctamente`, '📄');
}

function renderParciales() {
    const tbody = document.getElementById('tbodyParciales');
    if (parcialesSubidos.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;padding:40px;color:var(--txt-soft);"><div style="font-size:2rem;margin-bottom:8px;">📄</div>Aún no has subido parciales.</td></tr>`;
        return;
    }
    tbody.innerHTML = parcialesSubidos.map((p, i) => `
        <tr data-tipo="${p.tipo}">
            <td><div class="td-name">${p.materia}</div><div class="td-sub">📎 ${p.archivo}</div></td>
            <td>${p.carrera}</td>
            <td><span class="badge ${p.tipo}">${p.tipoLabel}</span></td>
            <td>${p.gestion}</td>
            <td>${p.fecha || '—'}</td>
            <td>${p.obs || '—'}</td>
            <td style="display:flex;gap:6px;">
                <button class="btn-sm azul" onclick="toast('Descargando...','📥')">📥</button>
                <button class="btn-sm rojo" onclick="eliminarParcial(${i})">🗑</button>
            </td>
        </tr>
    `).join('');
}

function eliminarParcial(i) {
    parcialesSubidos.splice(i, 1);
    renderParciales();
    document.getElementById('totalParciales').textContent = parcialesSubidos.length;
    toast('Parcial eliminado', '🗑', 'error');
}

function filtrarParciales(tipo, btn) {
    document.querySelectorAll('.filtro-par').forEach(b => b.classList.remove('active-filtro'));
    btn.classList.add('active-filtro');
    document.querySelectorAll('#tbodyParciales tr[data-tipo]').forEach(tr => {
        tr.style.display = (tipo === 'todos' || tr.dataset.tipo === tipo) ? '' : 'none';
    });
}

function limpiarFormParcial() {
    document.getElementById('parCarrera').value = '';
    document.getElementById('parMateria').value = '';
    document.getElementById('parTipo').value = 'parcial1';
    document.getElementById('parFecha').value = '<?= date('Y-m-d') ?>';
    document.getElementById('parObs').value = '';
    document.getElementById('parArchivo').value = '';
    document.getElementById('parArchivoNombre').textContent = '';
}

// ── HORARIOS ──
function subirHorario() {
    const carrera = document.getElementById('horCarrera');
    const archivo = document.getElementById('horArchivo').files[0];
    if (!carrera.value) { toast('Selecciona una carrera', '⚠️', 'warn'); return; }
    if (!archivo)       { toast('Adjunta el archivo del horario', '⚠️', 'warn'); return; }
    toast(`Horario de "${carrera.options[carrera.selectedIndex].text}" publicado`, '🗓️');
    document.getElementById('horArchivo').value = '';
    document.getElementById('horArchivoNombre').textContent = '';
}

// ── PERFIL ──
function cambiarAvatar(input) {
    if (!input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        const img = `<img src="${e.target.result}" alt="avatar">`;
        document.getElementById('perfilAvatar').innerHTML  = img;
        document.getElementById('sidebarAvatar').innerHTML = img;
        document.getElementById('topbarAvatar').innerHTML  = img;
        toast('Foto actualizada', '📷');
    };
    reader.readAsDataURL(input.files[0]);
}

function switchTab(id, btn) {
    document.querySelectorAll('.tab-btn2').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById(id).classList.add('active');
}

function checkPw(val) {
    const bar = document.getElementById('pwBar');
    const tip = document.getElementById('pwTip');
    let score = 0;
    if (val.length >= 8) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const colors = ['','#e74c3c','#f39c12','#f1c40f','#00b894'];
    const labels = ['','Muy débil','Débil','Regular','Segura'];
    bar.style.width  = (score * 25) + '%';
    bar.style.background = colors[score] || '#eee';
    tip.textContent  = score > 0 ? `Contraseña ${labels[score]}` : 'Escribe tu nueva contraseña';
}

// ── MODALS ──
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-ov').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
});

function confirmarLogout() { document.getElementById('modalLogout').classList.add('open'); }
function logout() {
    toast('Cerrando sesión...', '🚪');
    setTimeout(() => window.location.href = 'logout.php', 1200);
}

// ── SIDEBAR RESPONSIVO ──
function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); }
if (window.innerWidth <= 900) document.getElementById('menuBtn').style.display = 'block';
window.addEventListener('resize', () => {
    document.getElementById('menuBtn').style.display = window.innerWidth <= 900 ? 'block' : 'none';
});
</script>
</body>
</html>