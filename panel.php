<?php
session_start();
// 1. Mostrar errores temporalmente para depurar
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once 'conexion.php'; 
try {
    // ── AUTH REAL CON BASE DE DATOS Y VERIFICACIÓN 2FA ──
    if (!isset($_SESSION['usuario_id'])) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['usuario'], $_POST['password'])) {
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = ? AND estado = 'activo' LIMIT 1");
            $stmt->execute([$_POST['usuario']]);
            $usuario_db = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($usuario_db && (password_verify($_POST['password'], $usuario_db['password_hash']) || $usuario_db['password_hash'] === $_POST['password'])) {
                
                // ACCESO DIRECTO SIN VERIFICACIÓN 2FA
                $_SESSION['usuario_id'] = $usuario_db['id'];
                $_SESSION['nombre']     = $usuario_db['nombre_completo'];
                $_SESSION['email']      = $usuario_db['email'];
                $_SESSION['foto']       = $usuario_db['foto_url'];
                
                // Se asigna 'cargo' utilizando la columna 'rol' de la base de datos para asegurar el enrutamiento
                $_SESSION['cargo']      = $usuario_db['rol']; 
                
                // Recargar para aplicar el enrutamiento por roles inferior
                header('Location: panel.php');
                exit;

            } else {
                header('Location: index.php?error=credenciales');
                exit;
            }
        } else {
            header('Location: index.php');
            exit;
        }
    }

    // ── ENRUTAMIENTO POR ROLES ──
    $cargo_usuario = strtoupper(trim($_SESSION['cargo'] ?? ''));
    
    // Si es estudiante, lo mandamos a su panel
    if ($cargo_usuario === 'ESTUDIANTE') {
        header('Location: panel_estudiante.php');
        exit;
    }
    // Si es docente, lo mandamos al panel de docentes
    elseif ($cargo_usuario === 'DOCENTE') {
        header('Location: panel_docente.php');
        exit;
    }
    // Si no es estudiante, ni docente, y TAMPOCO es administrativo, lo botamos
    elseif ($cargo_usuario !== 'ADMINISTRATIVO') {
        session_destroy();
        header('Location: index.php?error=acceso');
        exit;
    }
    // Si el código llega hasta aquí, significa que es ADMINISTRATIVO y cargará este panel con normalidad.
    // Datos del admin desde la sesión
    $admin = [
        'nombre'   => $_SESSION['nombre'] ?? 'Administrador',
        'cargo'    => $_SESSION['cargo'] ?? 'ADMINISTRATIVO',
        'usuario'  => $_SESSION['usuario_id'] ?? 1,
        'email'    => $_SESSION['email'] ?? '',
        'foto'     => $_SESSION['foto'] ?? '',
    ];
    // Traer solicitudes
    $querySol = $pdo->query("
        SELECT s.*, c.nombre AS carrera
        FROM solicitudes s
        JOIN carreras c ON s.carrera_id = c.id
        ORDER BY s.fecha_solicitud DESC
    ");
    $solicitudes = $querySol ? $querySol->fetchAll(PDO::FETCH_ASSOC) : [];
    
    // Traer usuarios estudiantes (para gestión y carnet)
    $queryEst = $pdo->query("SELECT * FROM usuarios WHERE rol = 'estudiante' ORDER BY id DESC");
    $estudiantes_reg = $queryEst ? $queryEst->fetchAll(PDO::FETCH_ASSOC) : [];

    // Traer anuncios
    $queryAnu = $pdo->query("SELECT * FROM anuncios ORDER BY fecha_publicacion DESC LIMIT 20");
    $anuncios = $queryAnu ? $queryAnu->fetchAll(PDO::FETCH_ASSOC) : [];

    // --- LÓGICA DE APROBACIÓN VÍA AJAX ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'aprobar') {
        $id_sol = $_POST['id'];
        $stmtS = $pdo->prepare("SELECT * FROM solicitudes WHERE id = ?");
        $stmtS->execute([$id_sol]);
        $sol = $stmtS->fetch(PDO::FETCH_ASSOC);

        if ($sol && $sol['estado'] === 'pendiente') {
            // Tomamos los datos actualizados si vienen en el POST, sino conservamos los originales
            $email_final = !empty($_POST['email']) ? trim($_POST['email']) : $sol['email'];
            $celular_final = !empty($_POST['celular']) ? trim($_POST['celular']) : $sol['celular'];
            
            // Actualizar la solicitud si se cambió el correo o celular desde el modal
            if ($email_final !== $sol['email'] || $celular_final !== $sol['celular']) {
                $stmtUpdData = $pdo->prepare("UPDATE solicitudes SET email = ?, celular = ? WHERE id = ?");
                $stmtUpdData->execute([$email_final, $celular_final, $id_sol]);
            }

            $pass_plana = '123';
            $pass_hash = password_hash($pass_plana, PASSWORD_DEFAULT);
            $usuario = strtolower(explode(' ', trim($sol['nombre_completo']))[0]); // Primer nombre

            // Crear Usuario Estudiante (usando el correo potencialmente modificado)
            $stmtU = $pdo->prepare("INSERT INTO usuarios (usuario, password_hash, nombre_completo, email, rol, foto_url, estado) VALUES (?, ?, ?, ?, 'estudiante', ?, 'activo')");
            $stmtU->execute([$usuario, $pass_hash, trim($sol['nombre_completo'] . ' ' . $sol['apellidos']), $email_final, $sol['foto_url']]);

            // Actualizar Estado
            $stmtUpd = $pdo->prepare("UPDATE solicitudes SET estado = 'aprobado' WHERE id = ?");
            $stmtUpd->execute([$id_sol]);

            // Mensaje de Aprobación
            $cuerpo = "¡Felicidades " . $sol['nombre_completo'] . "!\nTu solicitud ha sido APROBADA. Tu carnet está en proceso.\n\nDatos de Ingreso al Sistema:\nUsuario: $usuario\nContraseña: $pass_plana\n\nSaludos.";
            @mail($email_final, "Solicitud Aprobada - ITSC", $cuerpo, "From: admin@itsc.edu.bo\r\n");

            echo json_encode(['status'=>'ok', 'celular'=>$celular_final, 'msg_wa'=>$cuerpo]);
            exit;
        }
    }

    // --- LÓGICA DE GESTIÓN DE ESTUDIANTES VÍA AJAX ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        if ($_POST['action'] === 'eliminar_estudiante') {
            $id_estudiante = $_POST['id'];

            // 1. Obtener el email y foto del usuario
            $stmt = $pdo->prepare("SELECT email, foto_url FROM usuarios WHERE id = ? AND rol = 'estudiante'");
            $stmt->execute([$id_estudiante]);
            $estudiante = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($estudiante) {
                // 2. Eliminar la foto de perfil principal
                if (!empty($estudiante['foto_url']) && file_exists($estudiante['foto_url'])) {
                    @unlink($estudiante['foto_url']);
                }

                // 3. Buscar y eliminar los archivos adjuntos de todas sus solicitudes
                $stmtSol = $pdo->prepare("SELECT * FROM solicitudes WHERE email = ?");
                $stmtSol->execute([$estudiante['email']]);
                $solicitudes = $stmtSol->fetchAll(PDO::FETCH_ASSOC);

                foreach ($solicitudes as $sol) {
                    $archivos = ['foto_url', 'foto_ci_anverso', 'foto_ci_reverso', 'foto_titulo', 'foto_certificado'];
                    foreach ($archivos as $campo) {
                        if (!empty($sol[$campo]) && file_exists($sol[$campo])) {
                            @unlink($sol[$campo]);
                        }
                    }
                }

                // 4. Eliminar el registro en solicitudes
                $stmtDelSol = $pdo->prepare("DELETE FROM solicitudes WHERE email = ?");
                $stmtDelSol->execute([$estudiante['email']]);

                // 5. Eliminar el usuario de la base de datos
                $stmtDelUsu = $pdo->prepare("DELETE FROM usuarios WHERE id = ? AND rol = 'estudiante'");
                $stmtDelUsu->execute([$id_estudiante]);

                echo json_encode(['status'=>'ok']);
            } else {
                echo json_encode(['status'=>'error', 'msg'=>'Estudiante no encontrado']);
            }
            exit;
        }
        if ($_POST['action'] === 'estado_estudiante') {
            $nuevo_estado = $_POST['estado'] === 'activo' ? 'inactivo' : 'activo';
            $stmt = $pdo->prepare("UPDATE usuarios SET estado = ? WHERE id = ? AND rol = 'estudiante'");
            $stmt->execute([$nuevo_estado, $_POST['id']]);
            echo json_encode(['status'=>'ok', 'nuevo_estado'=>$nuevo_estado]);
            exit;
        }
        if ($_POST['action'] === 'editar_estudiante') {
            $stmt = $pdo->prepare("UPDATE usuarios SET nombre_completo = ?, email = ? WHERE id = ? AND rol = 'estudiante'");
            $stmt->execute([$_POST['nombre'], $_POST['email'], $_POST['id']]);
            echo json_encode(['status'=>'ok']);
            exit;
        }
        // ACCIÓN: LIMPIAR TODAS LAS SOLICITUDES Y SUS ARCHIVOS
        if ($_POST['action'] === 'limpiar_solicitudes') {
            $stmtSolAll = $pdo->query("SELECT foto_url, foto_ci_anverso, foto_ci_reverso, foto_titulo, foto_certificado FROM solicitudes");
            if ($stmtSolAll) {
                $archivos_all = $stmtSolAll->fetchAll(PDO::FETCH_ASSOC);
                foreach ($archivos_all as $s_arch) {
                    foreach ($s_arch as $ruta) {
                        if (!empty($ruta) && file_exists($ruta)) {
                            @unlink($ruta);
                        }
                    }
                }
            }
            $pdo->exec("DELETE FROM solicitudes");
            echo json_encode(['status'=>'ok']);
            exit;
        }
        // ACCIÓN: CREAR USUARIO DOCENTE O ADMINISTRATIVO
        if ($_POST['action'] === 'crear_personal') {
            $nom = trim($_POST['nombre']);
            $usr = trim($_POST['usuario']);
            $ema = trim($_POST['email']);
            $rol = trim($_POST['rol']);
            $pas = password_hash($_POST['password'], PASSWORD_DEFAULT);

            $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = ? OR email = ?");
            $stmtCheck->execute([$usr, $ema]);
            if ($stmtCheck->fetch()) {
                echo json_encode(['status'=>'error', 'msg'=>'El usuario o correo ya existe']);
                exit;
            }

            $stmtNew = $pdo->prepare("INSERT INTO usuarios (usuario, password_hash, nombre_completo, email, rol, estado) VALUES (?, ?, ?, ?, ?, 'activo')");
            $stmtNew->execute([$usr, $pas, $nom, $ema, $rol]);
            echo json_encode(['status'=>'ok']);
            exit;
        }
    }

    // Contar estados de forma segura
    $pendientes = 0; $aprobados = 0; $rechazados = 0;
    foreach($solicitudes as $s) {
        if(isset($s['estado'])) {
            if($s['estado'] === 'pendiente') $pendientes++;
            if($s['estado'] === 'aprobado') $aprobados++;
            if($s['estado'] === 'rechazado') $rechazados++;
        }
    }

    $distribucion = static function (string $sql) use ($pdo): array {
        $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        return [
            'labels' => array_column($filas, 'etiqueta'),
            'data' => array_map('floatval', array_column($filas, 'total')),
        ];
    };
    $estadisticas = [
        'solicitudes_estado' => $distribucion("SELECT CASE estado WHEN 'pendiente' THEN 'Pendientes' WHEN 'aprobado' THEN 'Aprobadas' WHEN 'rechazado' THEN 'Rechazadas' ELSE 'Sin estado' END AS etiqueta, COUNT(*) AS total FROM solicitudes GROUP BY estado ORDER BY estado"),
        'solicitudes_carrera' => $distribucion("SELECT c.nombre AS etiqueta, COUNT(s.id) AS total FROM carreras c LEFT JOIN solicitudes s ON s.carrera_id = c.id GROUP BY c.id, c.nombre ORDER BY c.nombre"),
        'usuarios_rol' => $distribucion("SELECT CASE rol WHEN 'administrativo' THEN 'Administrativos' WHEN 'docente' THEN 'Docentes' WHEN 'estudiante' THEN 'Estudiantes' ELSE rol END AS etiqueta, COUNT(*) AS total FROM usuarios GROUP BY rol ORDER BY rol"),
        'usuarios_estado' => $distribucion("SELECT CASE estado WHEN 'activo' THEN 'Activos' WHEN 'inactivo' THEN 'Inactivos' ELSE 'Sin estado' END AS etiqueta, COUNT(*) AS total FROM usuarios GROUP BY estado ORDER BY estado"),
        'estudiantes_carrera' => $distribucion("SELECT c.nombre AS etiqueta, COUNT(DISTINCT u.id) AS total FROM carreras c LEFT JOIN solicitudes s ON s.carrera_id = c.id AND s.estado = 'aprobado' LEFT JOIN usuarios u ON u.email = s.email AND u.rol = 'estudiante' GROUP BY c.id, c.nombre ORDER BY c.nombre"),
        'academica_totales' => $distribucion("SELECT 'Materias' AS etiqueta, COUNT(*) AS total FROM materias UNION ALL SELECT 'Documentos', COUNT(*) FROM documentos_academicos UNION ALL SELECT 'Calificaciones', COUNT(*) FROM notas UNION ALL SELECT 'Carreras', COUNT(*) FROM carreras"),
        'materias_carrera' => $distribucion("SELECT c.nombre AS etiqueta, COUNT(m.id) AS total FROM carreras c LEFT JOIN materias m ON m.carrera_id = c.id GROUP BY c.id, c.nombre ORDER BY c.nombre"),
        'promedio_carrera' => $distribucion("SELECT c.nombre AS etiqueta, COALESCE(ROUND(AVG(n.calificacion), 2), 0) AS total FROM carreras c LEFT JOIN materias m ON m.carrera_id = c.id LEFT JOIN notas n ON n.materia_id = m.id GROUP BY c.id, c.nombre ORDER BY c.nombre"),
        'actividades_estado' => $distribucion("SELECT CASE estado WHEN 'programada' THEN 'Programadas' WHEN 'en_curso' THEN 'En curso' WHEN 'finalizada' THEN 'Finalizadas' WHEN 'cancelada' THEN 'Canceladas' ELSE 'Sin estado' END AS etiqueta, COUNT(*) AS total FROM actividades GROUP BY estado ORDER BY estado"),
        'actividades_categoria' => $distribucion("SELECT categoria AS etiqueta, COUNT(*) AS total FROM actividades GROUP BY categoria ORDER BY categoria"),
        'anuncios_tipo' => $distribucion("SELECT CASE tipo WHEN 'info' THEN 'Informativos' WHEN 'evento' THEN 'Eventos' WHEN 'urgente' THEN 'Urgentes' ELSE tipo END AS etiqueta, COUNT(*) AS total FROM anuncios GROUP BY tipo ORDER BY tipo"),
        'anuncios_mes' => $distribucion("SELECT DATE_FORMAT(fecha_publicacion, '%Y-%m') AS etiqueta, COUNT(*) AS total FROM anuncios GROUP BY DATE_FORMAT(fecha_publicacion, '%Y-%m') ORDER BY etiqueta"),
        'totales' => [
            'solicitudes' => (int) $pdo->query('SELECT COUNT(*) FROM solicitudes')->fetchColumn(),
            'anuncios' => (int) $pdo->query('SELECT COUNT(*) FROM anuncios')->fetchColumn(),
        ],
    ];

    if (($_GET['action'] ?? '') === 'estadisticas') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($estadisticas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

} catch (PDOException $e) {
    // Muestra el error exacto de SQL en pantalla
    die("<div style='padding:20px; font-family:sans-serif; background:#fee2e2; color:#991b1b; border:1px solid #f87171; border-radius:8px; margin:20px;'>
            <h3>🚨 Error de Base de Datos</h3>
            <p>" . $e->getMessage() . "</p>
            <p><small>Verifica que las tablas y sus columnas estén creadas correctamente en phpMyAdmin.</small></p>
         </div>");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Panel Administrativo — ITSC</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow:wght@300;400;500;600;700;900&family=Barlow+Condensed:wght@700;900&family=Bebas+Neue&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
.sidebar-logo {
    padding: 28px 24px 20px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
}
.sidebar-logo .itsc {
    font-family:'Barlow Condensed',sans-serif;
    font-weight:900;
    font-size:1.8rem;
    color:white;
    letter-spacing:3px;
    text-transform:uppercase;
}
.sidebar-logo .itsc span { color:var(--naranja); }
.sidebar-logo .tagline {
    font-size:0.65rem;
    color:rgba(255,255,255,0.4);
    letter-spacing:2px;
    text-transform:uppercase;
    margin-top:2px;
}

/* Admin profile mini */
.sidebar-profile {
    padding: 20px 24px;
    display:flex;
    align-items:center;
    gap:12px;
    border-bottom:1px solid rgba(255,255,255,0.08);
}
.sp-avatar {
    width:44px; height:44px;
    border-radius:50%;
    background:linear-gradient(135deg,var(--naranja),var(--dorado));
    display:flex; align-items:center; justify-content:center;
    font-size:1.2rem;
    font-weight:900;
    color:white;
    flex-shrink:0;
    overflow:hidden;
}
.sp-avatar img { width:100%; height:100%; object-fit:cover; }
.sp-name { font-size:0.82rem; font-weight:700; color:white; line-height:1.2; }
.sp-role { font-size:0.68rem; color:rgba(255,255,255,0.45); letter-spacing:1px; text-transform:uppercase; }

/* Nav */
.sidebar-nav { padding: 18px 14px; flex:1; }
.nav-group-title {
    font-size:0.62rem;
    font-weight:700;
    letter-spacing:2.5px;
    text-transform:uppercase;
    color:rgba(255,255,255,0.28);
    padding: 14px 10px 8px;
}
.nav-item {
    display:flex;
    align-items:center;
    gap:12px;
    padding:11px 14px;
    border-radius:8px;
    cursor:pointer;
    color:rgba(255,255,255,0.6);
    font-size:0.875rem;
    font-weight:500;
    letter-spacing:0.3px;
    transition:all 0.2s ease;
    margin-bottom:2px;
    position:relative;
    text-decoration:none;
}
.nav-item .icon { font-size:1.1rem; width:22px; text-align:center; }
.nav-item:hover { background:rgba(255,255,255,0.08); color:white; }
.nav-item.active {
    background:linear-gradient(135deg,var(--naranja) 0%,var(--naranja-cl) 100%);
    color:white;
    box-shadow:0 4px 14px rgba(255,106,0,0.4);
}
.nav-badge {
    margin-left:auto;
    background:var(--naranja);
    color:white;
    font-size:0.65rem;
    font-weight:700;
    padding:2px 7px;
    border-radius:50px;
    min-width:20px;
    text-align:center;
}
.nav-item.active .nav-badge { background:rgba(255,255,255,0.3); }

/* Logout */
.sidebar-footer {
    padding:16px 14px;
    border-top:1px solid rgba(255,255,255,0.08);
}
.btn-logout {
    display:flex;
    align-items:center;
    gap:10px;
    width:100%;
    padding:11px 14px;
    background:rgba(231,76,60,0.12);
    border:1px solid rgba(231,76,60,0.25);
    border-radius:8px;
    color:#ff8080;
    font-family:'Barlow',sans-serif;
    font-size:0.875rem;
    font-weight:600;
    cursor:pointer;
    transition:all 0.2s;
    letter-spacing:0.5px;
    text-transform:uppercase;
}
.btn-logout:hover { background:rgba(231,76,60,0.25); color:white; }

/* ── MAIN ── */
.main {
    margin-left: var(--sidebar-w);
    flex:1;
    display:flex;
    flex-direction:column;
    min-height:100vh;
}

/* Topbar */
.topbar {
    background:white;
    border-bottom:1px solid var(--border);
    padding:0 32px;
    height:64px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    position:sticky;
    top:0;
    z-index:100;
    box-shadow:0 2px 12px rgba(0,45,107,0.06);
}
.topbar-title {
    font-family:'Barlow Condensed',sans-serif;
    font-weight:900;
    font-size:1.35rem;
    color:var(--azul-oscuro);
    text-transform:uppercase;
    letter-spacing:1px;
}
.topbar-right { display:flex; align-items:center; gap:16px; }
.topbar-date { font-size:0.8rem; color:var(--txt-soft); letter-spacing:0.5px; }
.topbar-avatar {
    width:38px; height:38px;
    border-radius:50%;
    background:linear-gradient(135deg,var(--azul-medio),var(--azul-claro));
    display:flex; align-items:center; justify-content:center;
    font-weight:700; color:white; font-size:0.9rem;
    cursor:pointer;
    overflow:hidden;
    border:2px solid var(--border);
    transition:border-color 0.2s;
}
.topbar-avatar:hover { border-color:var(--naranja); }
.topbar-avatar img { width:100%; height:100%; object-fit:cover; }

/* ── CONTENT ── */
.content { padding:32px; flex:1; }

/* Panels */
.panel { display:none; }
.panel.active { display:block; animation:fadePanel 0.3s ease; }
@keyframes fadePanel { from{opacity:0;transform:translateY(10px)} to{opacity:1;transform:translateY(0)} }

/* Section header */
.sec-head {
    margin-bottom:28px;
}
.sec-head h2 {
    font-family:'Barlow Condensed',sans-serif;
    font-weight:900;
    font-size:1.8rem;
    color:var(--azul-oscuro);
    text-transform:uppercase;
    letter-spacing:1px;
}
.sec-head p { font-size:0.9rem; color:var(--txt-soft); margin-top:4px; }

/* Stats cards */
.stats-row {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
    gap:20px;
    margin-bottom:32px;
}
.stat-card {
    background:white;
    border-radius:12px;
    padding:24px 22px;
    box-shadow:var(--shadow);
    border-top:4px solid var(--azul-medio);
    position:relative;
    overflow:hidden;
    transition:transform 0.2s;
}
.stat-card:hover { transform:translateY(-3px); }
.stat-card.naranja { border-top-color:var(--naranja); }
.stat-card.verde   { border-top-color:var(--verde); }
.stat-card.rojo    { border-top-color:var(--rojo); }
.stat-card.amarillo{ border-top-color:var(--amarillo); }
.sc-icon { font-size:2rem; margin-bottom:8px; }
.sc-num {
    font-family:'Bebas Neue',cursive;
    font-size:2.8rem;
    color:var(--azul-oscuro);
    line-height:1;
}
.sc-lbl { font-size:0.78rem; color:var(--txt-soft); letter-spacing:1.5px; text-transform:uppercase; margin-top:4px; }
.sc-bg {
    position:absolute;
    right:-10px; bottom:-10px;
    font-size:5rem;
    opacity:0.05;
}

/* Cards */
.card {
    background:white;
    border-radius:12px;
    box-shadow:var(--shadow);
    padding:28px;
    margin-bottom:24px;
}
.card-head {
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:20px;
    flex-wrap:wrap;
    gap:10px;
}
.card-title {
    font-family:'Barlow Condensed',sans-serif;
    font-weight:900;
    font-size:1.1rem;
    color:var(--azul-oscuro);
    text-transform:uppercase;
    letter-spacing:1px;
}

/* Table */
.tbl-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; font-size:0.875rem; }
thead th {
    background:var(--bg);
    padding:10px 14px;
    text-align:left;
    font-size:0.7rem;
    font-weight:700;
    letter-spacing:1.5px;
    text-transform:uppercase;
    color:var(--txt-soft);
    border-bottom:2px solid var(--border);
}
tbody tr {
    border-bottom:1px solid var(--border);
    transition:background 0.15s;
}
tbody tr:hover { background:#f7f9ff; }
tbody td { padding:12px 14px; vertical-align:middle; }
.td-name { font-weight:600; color:var(--txt); }
.td-sub  { font-size:0.75rem; color:var(--txt-soft); }

/* Badges */
.badge {
    display:inline-flex;
    align-items:center;
    gap:5px;
    padding:4px 10px;
    border-radius:50px;
    font-size:0.7rem;
    font-weight:700;
    letter-spacing:1px;
    text-transform:uppercase;
}
.badge.pendiente { background:#fff3cd; color:#856404; }
.badge.aprobado  { background:#d1fae5; color:#065f46; }
.badge.rechazado { background:#fee2e2; color:#991b1b; }
.badge.info      { background:#dbeafe; color:#1e40af; }
.badge.evento    { background:#ede9fe; color:#5b21b6; }

/* Action buttons */
.btn-sm {
    padding:6px 12px;
    border-radius:6px;
    font-size:0.72rem;
    font-weight:700;
    letter-spacing:0.5px;
    text-transform:uppercase;
    border:none;
    cursor:pointer;
    transition:all 0.2s;
    display:inline-flex;
    align-items:center;
    gap:5px;
}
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

/* Btn primary */
.btn-primary {
    padding:10px 22px;
    background:linear-gradient(135deg,var(--azul-oscuro),var(--azul-medio));
    color:white;
    border:none;
    border-radius:7px;
    font-family:'Barlow',sans-serif;
    font-weight:700;
    font-size:0.82rem;
    letter-spacing:1.5px;
    text-transform:uppercase;
    cursor:pointer;
    transition:all 0.25s;
    box-shadow:0 4px 14px rgba(0,45,107,0.25);
    display:inline-flex;
    align-items:center;
    gap:7px;
}
.btn-primary:hover { transform:translateY(-2px); box-shadow:0 8px 22px rgba(0,45,107,0.35); }
.btn-naranja {
    background:linear-gradient(135deg,var(--naranja),var(--naranja-cl));
    box-shadow:0 4px 14px rgba(255,106,0,0.3);
}
.btn-naranja:hover { box-shadow:0 8px 22px rgba(255,106,0,0.45); }

/* Upload zone */
.upload-zone {
    border:2px dashed var(--border);
    border-radius:10px;
    padding:40px;
    text-align:center;
    cursor:pointer;
    transition:all 0.25s;
    background:#f7f9ff;
}
.upload-zone:hover { border-color:var(--azul-medio); background:#eef3ff; }
.upload-zone .icon { font-size:2.5rem; margin-bottom:10px; display:block; }
.upload-zone p { font-size:0.88rem; color:var(--txt-soft); }
.upload-zone strong { color:var(--azul-medio); }

/* Anuncios */
.anuncio-item {
    display:flex;
    gap:16px;
    align-items:flex-start;
    padding:16px;
    border-radius:10px;
    background:var(--bg);
    margin-bottom:12px;
    transition:transform 0.2s;
}
.anuncio-item:hover { transform:translateX(4px); }
.anuncio-dot {
    width:10px; height:10px;
    border-radius:50%;
    margin-top:5px;
    flex-shrink:0;
}
.anuncio-dot.info  { background:var(--azul-claro); }
.anuncio-dot.evento{ background:#8b5cf6; }
.anuncio-title { font-weight:700; font-size:0.9rem; }
.anuncio-desc  { font-size:0.82rem; color:var(--txt-soft); margin-top:2px; }
.anuncio-fecha { font-size:0.72rem; color:var(--txt-soft); margin-top:4px; }

/* Form grid */
.form-grid {
    display:grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap:18px;
    align-items: start;
}
.form-group { display:flex; flex-direction:column; gap:6px; }
.form-group.full { grid-column:1/-1; }
.form-label {
    font-size:0.72rem;
    font-weight:700;
    letter-spacing:1.5px;
    text-transform:uppercase;
    color:var(--azul-oscuro);
}
.form-input, .form-select, .form-textarea {
    padding:11px 14px;
    border:1.5px solid var(--border);
    border-radius:7px;
    font-family:'Barlow',sans-serif;
    font-size:0.92rem;
    color:var(--txt);
    outline:none;
    transition:all 0.2s;
    background:white;
}
.form-input:focus, .form-select:focus, .form-textarea:focus {
    border-color:var(--azul-medio);
    box-shadow:0 0 0 3px rgba(0,87,184,0.1);
}
.form-textarea { min-height:90px; resize:vertical; }

/* ── CARNET ── */
.carnet-wrap {
    display:flex; gap:32px; flex-wrap:wrap; align-items:flex-start;
}
.carnet-form { flex:1; min-width:320px; }
.carnet-preview { flex:1; min-width:340px; display: flex; flex-direction: column; gap: 20px; }
.carnet-preview-title {
    font-size:0.72rem; font-weight:700; letter-spacing:2px; text-transform:uppercase; color:var(--txt-soft); margin-bottom:14px;
}

/* Tarjetas Carnet (Anverso y Reverso) 8.5cm x 5.5cm */
.carnet-card {
    width: 8.5cm; height: 5.5cm; border-radius: 8px; overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15); font-family: 'Barlow', sans-serif;
    background: #ffffff; position: relative; box-sizing: border-box;
    display: flex; flex-direction: column; border: 1px solid #d1d8e0;
}

/* Marca de Agua (Logo Centro) */
.carnet-watermark {
    position: absolute; top: 50%; left: 50%; transform: translate(-50%, -45%);
    width: 140px; height: 140px; object-fit: contain;
    opacity: 0.05; pointer-events: none; z-index: 1;
}

/* Textura superpuesta para el membretado */
.carnet-texture {
    position: absolute; top: 0; left: 0; right: 0; bottom: 0;
    background-image: url("data:image/svg+xml,%3Csvg width='12' height='12' viewBox='0 0 12 12' xmlns='http://www.w3.org/2000/svg'%3E%3Ccircle cx='2' cy='2' r='1' fill='%23ffffff' fill-opacity='0.08'/%3E%3C/svg%3E");
    z-index: 1; pointer-events: none;
}

/* ANVERSO */
.carnet-header {
    padding: 8px 15px; display: flex; align-items: center; justify-content: space-between;
    position: relative; overflow: hidden; color: white; box-shadow: 0 3px 10px rgba(0,0,0,0.2);
}
.carnet-header-content { position: relative; z-index: 2; display: flex; align-items: center; gap: 10px; width: 100%; justify-content: space-between;}
.carnet-header-left { display: flex; align-items: center; gap: 10px; }
.carnet-inst-logo {
    font-family: 'Barlow Condensed', sans-serif; font-size: 1.5rem; font-weight: 900; letter-spacing: 1px;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.4);
}
.carnet-inst-logo span { color: var(--dorado); }
.carnet-inst-name {
    font-size: 0.5rem; text-transform: uppercase; letter-spacing: 0.5px; line-height: 1.15;
    text-shadow: 1px 1px 2px rgba(0,0,0,0.4); font-weight: 600; border-left: 1px solid rgba(255,255,255,0.4); padding-left: 8px;
}
.carnet-logo-tr {
    width: 32px; height: 32px; object-fit: contain; filter: drop-shadow(1px 1px 2px rgba(0,0,0,0.4));
}

.carnet-stripe { height: 4px; position: relative; z-index: 2; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
.carnet-body {
    padding: 10px 15px; display: flex; gap: 14px; flex: 1; position: relative; z-index: 2;
    background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(240,244,250,0.85) 100%);
}
.carnet-foto {
    width: 2.2cm; height: 2.8cm; border-radius: 6px; background: #f1f2f6;
    display: flex; align-items: center; justify-content: center; font-size: 2rem; overflow: hidden;
    border: 2px solid #ccc; box-shadow: 3px 3px 12px rgba(0,0,0,0.15); position: relative; z-index: 3;
}
.carnet-foto img { width: 100%; height: 100%; object-fit: cover; }
.carnet-datos { flex: 1; display: flex; flex-direction: column; justify-content: center; position: relative; z-index: 3; }
.carnet-nombre {
    font-family: 'Barlow Condensed', sans-serif; font-weight: 900; font-size: 1rem;
    text-transform: uppercase; line-height: 1.1; margin-bottom: 3px; letter-spacing: 0.5px;
}
.carnet-carrera-text { font-size: 0.65rem; font-weight: 900; text-transform: uppercase; margin-bottom: 6px; letter-spacing: 0.5px; }
.carnet-row { font-size: 0.55rem; color: #333; margin-bottom: 2px; line-height: 1.2; display: flex; }
.carnet-row strong { color: #111; font-weight: 700; width: 48px; flex-shrink: 0; }

/* REVERSO */
.carnet-reverso-bg {
    flex: 1; padding: 10px 15px 25px; display: flex; flex-direction: column; justify-content: space-between; text-align: center;
    background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(240,244,250,0.85) 100%); position: relative; z-index: 2;
}
.carnet-certificacion {
    font-size: 0.6rem; color: #222; line-height: 1.3; font-weight: 600; margin-bottom: 10px; padding: 0 10px;
}
.carnet-firmas { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 5px; padding: 0 5px; }
.firma-box { text-align: center; width: 30%; }
.firma-line { border-top: 1.5px solid #2f3542; margin-bottom: 3px; width: 100%; opacity: 0.6; }
.firma-rol { font-size: 0.45rem; font-weight: 800; text-transform: uppercase; color: #2f3542; letter-spacing: 0.5px; }
.firma-center { width: 35%; margin: 2px auto 0; }
.carnet-footer-rev { height: 18px; width: 100%; position: absolute; bottom: 0; left: 0; overflow: hidden; z-index: 3;}

/* ── PERFIL ── */
.perfil-wrap {
    display:grid;
    grid-template-columns:280px 1fr;
    gap:24px;
    align-items:start;
}
.perfil-card {
    background:white;
    border-radius:14px;
    box-shadow:var(--shadow);
    padding:32px 24px;
    text-align:center;
}
.perfil-avatar-wrap {
    position:relative;
    display:inline-block;
    margin-bottom:16px;
}
.perfil-avatar {
    width:100px; height:100px;
    border-radius:50%;
    background:linear-gradient(135deg,var(--azul-medio),var(--azul-claro));
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:2.5rem;
    font-weight:900;
    color:white;
    overflow:hidden;
    border:4px solid var(--border);
}
.perfil-avatar img { width:100%; height:100%; object-fit:cover; }
.perfil-cam {
    position:absolute;
    bottom:0; right:0;
    width:30px; height:30px;
    border-radius:50%;
    background:var(--naranja);
    border:2px solid white;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:0.8rem;
    cursor:pointer;
    transition:transform 0.2s;
}
.perfil-cam:hover { transform:scale(1.1); }
.perfil-name {
    font-family:'Barlow Condensed',sans-serif;
    font-weight:900;
    font-size:1.3rem;
    color:var(--azul-oscuro);
    text-transform:uppercase;
}
.perfil-rol { font-size:0.75rem; color:var(--txt-soft); letter-spacing:1px; text-transform:uppercase; margin-top:2px; }
.perfil-divider { height:1px; background:var(--border); margin:20px 0; }
.perfil-stat-row { display:flex; justify-content:space-around; }
.ps-item { text-align:center; }
.ps-num { font-family:'Bebas Neue',cursive; font-size:1.8rem; color:var(--azul-oscuro); }
.ps-lbl { font-size:0.68rem; color:var(--txt-soft); letter-spacing:1px; text-transform:uppercase; }

/* Tabs */
.tab-row { display:flex; flex-wrap:wrap; gap:4px; margin-bottom:24px; border-bottom:2px solid var(--border); padding-bottom:0; }
.tab-btn2 {
    padding:10px 18px;
    font-family:'Barlow',sans-serif;
    font-weight:600;
    font-size:0.82rem;
    letter-spacing:0.5px;
    text-transform:uppercase;
    border:none;
    background:none;
    color:var(--txt-soft);
    cursor:pointer;
    border-bottom:3px solid transparent;
    margin-bottom:-2px;
    transition:all 0.2s;
}
.tab-btn2.active { color:var(--azul-medio); border-bottom-color:var(--azul-medio); }
.tab-btn2:hover:not(.active) { color:var(--txt); }
.tab-content { display:none; }
.tab-content.active { display:block; animation:fadePanel 0.25s ease; }

/* Password strength */
.pw-strength {
    height:4px;
    border-radius:2px;
    background:#eee;
    margin-top:6px;
    overflow:hidden;
}
.pw-bar {
    height:100%;
    border-radius:2px;
    width:0%;
    transition:width 0.3s, background 0.3s;
}

/* Modal overlay */
.modal-ov {
    position:fixed;
    inset:0;
    background:rgba(0,20,60,0.55);
    backdrop-filter:blur(4px);
    z-index:9000;
    display:flex;
    align-items:center;
    justify-content:center;
    opacity:0;
    visibility:hidden;
    transition:all 0.3s;
}
.modal-ov.open { opacity:1; visibility:visible; }
.modal-box2 {
    background:white;
    border-radius:14px;
    padding:36px 32px;
    max-width:480px;
    width:90%;
    position:relative;
    box-shadow:0 20px 60px rgba(0,20,80,0.3);
    transform:translateY(20px);
    transition:transform 0.3s;
}
.modal-ov.open .modal-box2 { transform:translateY(0); }
.modal-x {
    position:absolute; top:14px; right:18px;
    background:none; border:none;
    font-size:1.3rem; color:#8899b0;
    cursor:pointer; transition:color 0.2s;
}
.modal-x:hover { color:var(--rojo); }

/* Responsive */
@media(max-width:900px) {
    .sidebar { transform:translateX(-100%); }
    .sidebar.open { transform:translateX(0); }
    .main { margin-left:0; }
    .perfil-wrap { grid-template-columns:1fr; }
    .form-grid { grid-template-columns:1fr; }
    .carnet-wrap { flex-direction:column; }
}

    .stats-updated { margin:-12px 0 22px; color:var(--txt-soft); font-size:0.78rem; text-align:right; }
    .stats-area { margin-bottom:30px; }
    .stats-area > h3 {
        margin-bottom:14px;
        color:var(--azul-oscuro);
        font-family:'Barlow Condensed',sans-serif;
        font-size:1.3rem;
        font-weight:900;
        letter-spacing:0.5px;
        text-transform:uppercase;
    }
    .stats-charts { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr)); gap:18px; }
    .chart-card { min-width:0; margin-bottom:0; padding:22px; }
    .chart-box { position:relative; height:230px; }

/* Toasts */
.toast-wrap {
    position:fixed; top:20px; right:20px;
    z-index:9999;
    display:flex; flex-direction:column; gap:8px;
}
.toast {
    background:white;
    border-left:4px solid var(--verde);
    border-radius:8px;
    padding:12px 18px;
    box-shadow:0 6px 24px rgba(0,0,0,0.12);
    font-size:0.85rem;
    font-weight:600;
    color:var(--txt);
    display:flex;
    align-items:center;
    gap:8px;
    animation:toastIn 0.3s ease;
    max-width:320px;
}
.toast.error { border-left-color:var(--rojo); }
.toast.warn  { border-left-color:var(--amarillo); }
@keyframes toastIn { from{opacity:0;transform:translateX(30px)} to{opacity:1;transform:translateX(0)} }
</style>
</head>
<body>

<!-- TOASTS -->
<div class="toast-wrap" id="toastWrap"></div>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="itsc">ITS<span>C</span></div>
        <div class="tagline">Panel Administrativo</div>
    </div>
    <div class="sidebar-profile">
        <div class="sp-avatar" id="sidebarAvatar">
            <?= strtoupper(substr($admin['nombre'],0,1)) ?>
        </div>
        <div>
            <div class="sp-name"><?= htmlspecialchars($admin['nombre']) ?></div>
            <div class="sp-role"><?= htmlspecialchars($admin['cargo']) ?></div>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-group-title">Principal</div>
        <a class="nav-item active" onclick="showPanel('dashboard',this)">
            <span class="icon">📊</span> Estadísticas
        </a>
        <a class="nav-item" onclick="showPanel('solicitudes',this)">
            <span class="icon">📋</span> Solicitudes
            <?php if($pendientes>0): ?>
            <span class="nav-badge"><?= $pendientes ?></span>
            <?php endif; ?>
        </a>
        <a class="nav-item" onclick="showPanel('estudiantes',this)">
            <span class="icon">👥</span> Estudiantes
        </a>
        <div class="nav-group-title">Académico</div>
        <a class="nav-item" onclick="showPanel('horarios',this)">
            <span class="icon">🗓️</span> Horarios
        </a>
        <a class="nav-item" onclick="showPanel('carnet',this)">
            <span class="icon">🪪</span> Carnet Estudiantil
        </a>
        <div class="nav-group-title">Comunicación</div>
        <a class="nav-item" onclick="showPanel('anuncios',this)">
            <span class="icon">📢</span> Anuncios
        </a>
        <a class="nav-item" onclick="showPanel('actividades',this)">
            <span class="icon">🎯</span> Actividades
        </a>
        <div class="nav-group-title">Cuenta</div>
        <a class="nav-item" onclick="showPanel('perfil',this)">
            <span class="icon">⚙️</span> Mi Perfil
        </a>
    </nav>
    <div class="sidebar-footer">
        <a href="logout.php" class="btn-logout" style="text-decoration:none;">
            <span>🚪</span> Cerrar Sesión
        </a>
    </div>
</aside>

<!-- MAIN -->
<div class="main">
    <!-- TOPBAR -->
    <div class="topbar">
        <div style="display:flex;align-items:center;gap:14px;">
            <button onclick="toggleSidebar()" style="display:none;background:none;border:none;font-size:1.4rem;cursor:pointer;" id="menuBtn">☰</button>
            <div class="topbar-title" id="topbarTitle">Dashboard</div>
        </div>
        <div class="topbar-right">
            <div class="topbar-date" id="fechaHoy"></div>
            <div class="topbar-avatar" onclick="showPanel('perfil',null)" title="Mi perfil" id="topbarAvatar">
                <?= strtoupper(substr($admin['nombre'],0,1)) ?>
            </div>
        </div>
    </div>

    <!-- CONTENT -->
    <div class="content">

        <!-- ══ ESTADÍSTICAS ══ -->
        <div class="panel active" id="panel-dashboard">
            <div class="sec-head">
                <h2>Estadísticas Generales</h2>
                <p>Métricas consolidadas, distribución académica y estado de inscripciones</p>
            </div>
            
            <div class="stats-updated">Datos actualizados: <span id="stats-updated-at">al cargar</span></div>
            <section class="stats-area">
                <h3>Inscripciones</h3>
                <div class="stats-charts">
                    <div class="card chart-card"><div class="card-head"><span class="card-title">Solicitudes por estado</span></div><div class="chart-box"><canvas id="chartSolicitudesEstado"></canvas></div></div>
                    <div class="card chart-card"><div class="card-head"><span class="card-title">Solicitudes por carrera</span></div><div class="chart-box"><canvas id="chartSolicitudesCarrera"></canvas></div></div>
                    <div class="card chart-card"><div class="card-head"><span class="card-title">Distribución de solicitudes</span></div><div class="chart-box"><canvas id="chartSolicitudesTorta"></canvas></div></div>
                </div>
            </section>
            <section class="stats-area">
                <h3>Usuarios y estudiantes</h3>
                <div class="stats-charts">
                    <div class="card chart-card"><div class="card-head"><span class="card-title">Usuarios por rol</span></div><div class="chart-box"><canvas id="chartUsuariosRol"></canvas></div></div>
                    <div class="card chart-card"><div class="card-head"><span class="card-title">Usuarios por estado</span></div><div class="chart-box"><canvas id="chartUsuariosEstado"></canvas></div></div>
                    <div class="card chart-card"><div class="card-head"><span class="card-title">Estudiantes por carrera</span></div><div class="chart-box"><canvas id="chartEstudiantesCarrera"></canvas></div></div>
                </div>
            </section>
            <section class="stats-area">
                <h3>Área académica</h3>
                <div class="stats-charts">
                    <div class="card chart-card"><div class="card-head"><span class="card-title">Recursos académicos</span></div><div class="chart-box"><canvas id="chartAcademicaTotales"></canvas></div></div>
                    <div class="card chart-card"><div class="card-head"><span class="card-title">Materias por carrera</span></div><div class="chart-box"><canvas id="chartMateriasCarrera"></canvas></div></div>
                    <div class="card chart-card"><div class="card-head"><span class="card-title">Promedio de calificaciones</span></div><div class="chart-box"><canvas id="chartPromedioCarrera"></canvas></div></div>
                </div>
            </section>
            <section class="stats-area">
                <h3>Actividades institucionales</h3>
                <div class="stats-charts">
                    <div class="card chart-card"><div class="card-head"><span class="card-title">Actividades por estado</span></div><div class="chart-box"><canvas id="chartActividadesEstado"></canvas></div></div>
                    <div class="card chart-card"><div class="card-head"><span class="card-title">Actividades por categoría</span></div><div class="chart-box"><canvas id="chartActividadesCategoria"></canvas></div></div>
                </div>
            </section>
            <section class="stats-area">
                <h3>Comunicación institucional</h3>
                <div class="stats-charts">
                    <div class="card chart-card"><div class="card-head"><span class="card-title">Anuncios por tipo</span></div><div class="chart-box"><canvas id="chartAnunciosTipo"></canvas></div></div>
                    <div class="card chart-card"><div class="card-head"><span class="card-title">Anuncios por mes</span></div><div class="chart-box"><canvas id="chartAnunciosMes"></canvas></div></div>
                </div>
            </section>
        </div>

        <!-- ══ SOLICITUDES ══ -->
        <div class="panel" id="panel-solicitudes">
            <div class="sec-head">
                <h2>📋 Solicitudes de Inscripción</h2>
                <p>Gestiona las solicitudes de los estudiantes — aprueba o rechaza según corresponda</p>
            </div>
            <!-- Filtros y Acciones -->
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:20px;">
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <button class="btn-sm azul filtro-btn active-filtro" onclick="filtrar('todos',this)">Todos (<?= count($solicitudes) ?>)</button>
                    <button class="btn-sm naranja filtro-btn" onclick="filtrar('pendiente',this)">Pendientes (<?= $pendientes ?>)</button>
                    <button class="btn-sm verde filtro-btn"  onclick="filtrar('aprobado',this)">Aprobados (<?= $aprobados ?>)</button>
                    <button class="btn-sm rojo filtro-btn"   onclick="filtrar('rechazado',this)">Rechazados (<?= $rechazados ?>)</button>
                </div>
                <button class="btn-sm rojo" style="padding:8px 16px; font-weight:800;" onclick="limpiarTodasSolicitudes()">
                    🗑️ Limpiar Solicitudes
                </button>
            </div>
            <div class="card" style="padding:0;overflow:hidden;">
                <div class="tbl-wrap">
                <table>
                    <thead><tr>
                        <th>#</th><th>Estudiante</th><th>C.I.</th><th>Carrera</th><th>Fecha</th><th>Estado</th><th>Acciones</th>
                    </tr></thead>
                    <tbody id="tbodySolicitudes">
                    <?php foreach($solicitudes as $s): ?>
                    <tr data-estado="<?= $s['estado'] ?? 'pendiente' ?>">
                        <td style="color:var(--txt-soft);font-size:0.8rem;"><?= htmlspecialchars($s['id'] ?? '') ?></td>
                        <td>
                            <div class="td-name"><?= htmlspecialchars(trim(($s['nombre_completo'] ?? '') . ' ' . ($s['apellidos'] ?? ''))) ?: 'Sin nombre' ?></div>
                            <div class="td-sub"><?= htmlspecialchars($s['email'] ?? '') ?> · <?= htmlspecialchars($s['celular'] ?? '') ?></div>
                        </td>
                        <td><?= htmlspecialchars($s['ci'] ?? '') ?></td>
                        <td><?= htmlspecialchars($s['carrera'] ?? '') ?></td>
                        <td><?= htmlspecialchars($s['fecha_solicitud'] ?? '') ?></td>
                        <td><span class="badge <?= $s['estado'] ?? 'pendiente' ?>" id="badge-<?= $s['id'] ?? '' ?>"><?= ucfirst($s['estado'] ?? 'pendiente') ?></span></td>
                        <td style="display:flex;gap:6px;flex-wrap:wrap;" id="acc-<?= $s['id'] ?>">
                            <?php if($s['estado']==='pendiente'): ?>
                            <button class="btn-sm verde" onclick="accion(<?= $s['id'] ?>,'aprobar')">✓ Aprobar</button>
                            <button class="btn-sm rojo"  onclick="accion(<?= $s['id'] ?>,'rechazar')">✕ Rechazar</button>
                            <?php endif; ?>
                            <button class="btn-sm azul"   onclick="verDetalle(<?= $s['id'] ?>)">🔍 Ver</button>
                            <button class="btn-sm naranja" onclick="generarCarnetDesde(<?= $s['id'] ?>)">🪪 Carnet</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
<!-- ══ ESTUDIANTES ══ -->
        <div class="panel" id="panel-estudiantes">
            <div class="sec-head" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px;">
                <div>
                    <h2>👥 Gestión de Estudiantes y Accesos</h2>
                    <p>Filtra por nombre o C.I., carrera o gestión, y monitorea sesiones.</p>
                </div>
                <button class="btn-primary btn-naranja" onclick="abrirModalCrearUsuario()">
                    ➕ Crear Usuario Personal
                </button>
            </div>

            <!-- Barra de Filtros y Búsqueda -->
            <div class="card" style="padding:16px 20px; margin-bottom:16px;">
                <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
                    <div>
                        <label class="form-label">Buscar Nombre o C.I.</label>
                        <input type="text" id="busquedaEstudiante" class="form-input" style="width:100%;" placeholder="Ej: Juan Perez o 892341..." oninput="filtrarTablaEstudiantes()">
                    </div>
                    <div>
                        <label class="form-label">Filtrar por Carrera</label>
                        <select id="filtroCarreraEst" class="form-select" style="width:100%;" onchange="filtrarTablaEstudiantes()">
                            <option value="">Todas las Carreras</option>
                            <option value="sistemas">Sistemas Informáticos</option>
                            <option value="contaduria">Contaduría</option>
                            <option value="agropecuaria">Agropecuaria</option>
                            <option value="textil">Textil</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Año / Gestión</label>
                        <select id="filtroAnioEst" class="form-select" style="width:100%;" onchange="filtrarTablaEstudiantes()">
                            <option value="">Todas las Gestiones</option>
                            <option value="2026">2026</option>
                            <option value="2025">2025</option>
                            <option value="2024">2024</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="card" style="padding:0;overflow:hidden;">
                <div class="tbl-wrap">
                <table>
                    <thead><tr>
                        <th>#</th><th>Estudiante</th><th>Usuario / Email</th><th>Estado</th><th>Sesión</th><th>Acciones</th>
                    </tr></thead>
                    <tbody id="tbodyEstudiantes">
                    <?php foreach($estudiantes_reg as $e): 
                        // Simulación de detección de sesión activa
                        $esta_online = !empty($e['ultima_conexion']) && (strtotime($e['ultima_conexion']) > (time() - 300));
                    ?>
                    <tr id="tr-est-<?= $e['id'] ?>" class="fila-estudiante"
                        data-nombre="<?= strtolower(htmlspecialchars($e['nombre_completo'])) ?>"
                        data-ci="<?= htmlspecialchars($e['ci'] ?? '') ?>"
                        data-carrera="<?= strtolower(htmlspecialchars($e['carrera'] ?? '')) ?>"
                        data-gestion="<?= htmlspecialchars($e['gestion'] ?? '') ?>">
                        <td style="color:var(--txt-soft);font-size:0.8rem;"><?= htmlspecialchars($e['id']) ?></td>
                        <td>
                            <div class="td-name" id="est-nom-<?= $e['id'] ?>"><?= htmlspecialchars($e['nombre_completo']) ?></div>
                            <div class="td-sub">C.I.: <?= htmlspecialchars($e['ci'] ?? 'N/D') ?></div>
                        </td>
                        <td>
                            <div class="td-name"><?= htmlspecialchars($e['usuario']) ?></div>
                            <div class="td-sub" id="est-ema-<?= $e['id'] ?>"><?= htmlspecialchars($e['email']) ?></div>
                        </td>
                        <td>
                            <span class="badge <?= ($e['estado'] ?? 'activo') === 'activo' ? 'aprobado' : 'rechazado' ?>" id="est-badge-<?= $e['id'] ?>">
                                <?= ucfirst($e['estado'] ?? 'activo') ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?= $esta_online ? 'aprobado' : 'rechazado' ?>">
                                <?= $esta_online ? '🟢 En línea' : '⚪ Desconectado' ?>
                            </span>
                        </td>
                        <td style="display:flex;gap:6px;flex-wrap:wrap;">
                            <button class="btn-sm azul" onclick="verEstudiante(<?= $e['id'] ?>)">🔍 Ver</button>
                            <button class="btn-sm naranja" onclick="editarEstudiante(<?= $e['id'] ?>)">✏️ Editar</button>
                            <button class="btn-sm gris" onclick="toggleEstadoEstudiante(<?= $e['id'] ?>, '<?= $e['estado'] ?? 'activo' ?>')" id="est-btn-est-<?= $e['id'] ?>">
                                🔄 <?= ($e['estado'] ?? 'activo') === 'activo' ? 'Inactivar' : 'Activar' ?>
                            </button>
                            <button class="btn-sm rojo" onclick="eliminarEstudiante(<?= $e['id'] ?>)">🗑 Eliminar</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <!-- ══ HORARIOS ══ -->
        <div class="panel" id="panel-horarios">
            <div class="sec-head">
                <h2>🗓️ Horarios</h2>
                <p>Sube los horarios por carrera y gestión</p>
            </div>
            <div class="card">
                <div class="card-head">
                    <span class="card-title">Subir nuevo horario</span>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Carrera</label>
                        <select class="form-select">
                            <option>Sistemas Informáticos</option>
                            <option>Contaduría</option>
                            <option>Agropecuaria</option>
                            <option>Textiles</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gestión / Semestre</label>
                        <select class="form-select">
                            <option>2025 - Primer Semestre</option>
                            <option>2025 - Segundo Semestre</option>
                        </select>
                    </div>
                    <div class="form-group full">
                        <label class="form-label">Archivo (PDF / Excel)</label>
                        <div class="upload-zone" onclick="simUpload('horario')">
                            <span class="icon">📅</span>
                            <p><strong>Subir horario</strong> — PDF o Excel aceptados</p>
                        </div>
                    </div>
                </div>
                <div style="margin-top:18px;">
                    <button class="btn-primary" onclick="toast('Horario publicado correctamente','✅')">💾 Guardar y Publicar</button>
                </div>
            </div>
            <!-- Lista horarios -->
            <div class="card">
                <div class="card-head"><span class="card-title">Horarios Publicados</span></div>
                <div class="tbl-wrap">
                <table>
                    <thead><tr><th>Carrera</th><th>Gestión</th><th>Fecha subida</th><th>Acciones</th></tr></thead>
                    <tbody>
                        <tr><td>Sistemas Informáticos</td><td>2025 - I Sem.</td><td>2025-05-10</td><td><button class="btn-sm azul">📥 Descargar</button> <button class="btn-sm rojo">🗑</button></td></tr>
                        <tr><td>Contaduría</td><td>2025 - I Sem.</td><td>2025-05-11</td><td><button class="btn-sm azul">📥 Descargar</button> <button class="btn-sm rojo">🗑</button></td></tr>
                        <tr><td>Agropecuaria</td><td>2025 - I Sem.</td><td>2025-05-12</td><td><button class="btn-sm azul">📥 Descargar</button> <button class="btn-sm rojo">🗑</button></td></tr>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <!-- ══ CARNET ══ -->
        <div class="panel" id="panel-carnet">
            <div class="sec-head">
                <h2>🪪 Carnet Estudiantil</h2>
                <p>Genera carnets universitarios (Anverso y Reverso)</p>
            </div>
            <div class="carnet-wrap">
                <!-- Formulario -->
                <div class="carnet-form">
                    <div class="card">
                        <div class="card-head"><span class="card-title">Datos del Estudiante</span></div>
                        <div style="display:flex;flex-direction:column;gap:14px;">
                            <div class="form-group">
                                <label class="form-label">Nombre Completo</label>
                                <input class="form-input" id="c_nombre" placeholder="Ingresa nombre completo..." oninput="actualizarCarnet()">
                            </div>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Carnet de Identidad</label>
                                    <input class="form-input" id="c_ci" placeholder="Ej: 8234567" oninput="actualizarCarnet()">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Fecha Nacimiento</label>
                                    <input class="form-input" type="date" id="c_nac" onchange="actualizarCarnet()">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Dirección de Vivienda</label>
                                <input class="form-input" id="c_dir" placeholder="Ej: Av. Panamericana #123" oninput="actualizarCarnet()">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Carrera</label>
                                <select class="form-select" id="c_carrera" onchange="actualizarCarnet()">
                                    <option value="">Seleccionar...</option>
                                    <option value="Sistemas Informáticos">Sistemas Informáticos</option>
                                    <option value="Contaduría General">Contaduría General</option>
                                    <option value="Agropecuaria">Agropecuaria</option>
                                    <option value="Industria Textil">Industria Textil</option>
                                </select>
                            </div>
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Fecha de Emisión</label>
                                    <input class="form-input" type="date" id="c_emision" onchange="actualizarCarnet()">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Foto del estudiante</label>
                                <div class="upload-zone" style="padding:20px;" onclick="document.getElementById('fotoInput').click()">
                                    <span class="icon">📷</span>
                                    <p><strong>Subir foto</strong> (JPG/PNG)</p>
                                </div>
                                <input type="file" id="fotoInput" accept="image/*" style="display:none" onchange="cargarFoto(this)">
                            </div>
                            <button class="btn-primary btn-naranja" style="width:100%;justify-content:center;" onclick="imprimirCarnet()">
                                🖨️ Generar e Imprimir Carnet
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Preview -->
                <div class="carnet-preview" id="carnetPrintArea">
                    <div class="carnet-preview-title">Vista previa (8.5cm x 5.5cm)</div>
                    
                    <!-- ANVERSO -->
                    <div class="carnet-card" id="carnetAnverso">
                        <!-- Marca de Agua Centro -->
                        <img src="img/logo_itsc.png" id="logoAnvCentro" class="carnet-watermark" alt="">
                        
                        <div class="carnet-header" id="carnetHeaderAnv">
                            <div class="carnet-texture"></div>
                            <div class="carnet-header-content">
                                <div class="carnet-header-left">
                                    <div class="carnet-inst-logo">ITS<span>C</span></div>
                                    <div class="carnet-inst-name">Instituto Tecnológico<br>Superior Centenario</div>
                                </div>
                                <!-- Logo superior derecho -->
                                <img src="img/logo_itsc.png" id="logoAnvTr" class="carnet-logo-tr" alt="Logo">
                            </div>
                        </div>
                        <div class="carnet-stripe" id="carnetStripeAnv"></div>
                        <div class="carnet-body" id="carnetBodyAnv">
                            <div class="carnet-foto" id="carnetFoto">👤</div>
                            <div class="carnet-datos">
                                <div class="carnet-nombre" id="carnetNombre">NOMBRE APELLIDO</div>
                                <div class="carnet-carrera-text" id="carnetCarrera">— — —</div>
                                <div class="carnet-row"><strong>C.I.:</strong> <span id="carnetCI">— — —</span></div>
                                <div class="carnet-row"><strong>F. Nac:</strong> <span id="carnetNac">— — —</span></div>
                                <div class="carnet-row"><strong>Direcc:</strong> <span id="carnetDir">— — —</span></div>
                                <div class="carnet-row"><strong>Emisión:</strong> <span id="carnetFecEmision">— — —</span></div>
                                <div class="carnet-row"><strong>Válido al:</strong> <span id="carnetFecValido" style="color: #d32f2f; font-weight: bold;">— — —</span></div>
                            </div>
                        </div>
                    </div>

                    <!-- REVERSO -->
                    <div class="carnet-card" id="carnetReverso">
                        <!-- Marca de Agua Centro -->
                        <img src="img/logo_itsc.png" id="logoRevCentro" class="carnet-watermark" alt="">
                        
                        <div class="carnet-stripe" id="carnetStripeRevTop"></div>
                        <div class="carnet-reverso-bg" id="carnetBodyRev">
                            <div class="carnet-certificacion">
                                Las autoridades académicas certifican que el titular del presente carnet universitario está matriculado en el Instituto Tecnológico Superior Centenario.
                            </div>
                            
                            <div class="carnet-firmas">
                                <div class="firma-box">
                                    <div class="firma-line"></div>
                                    <div class="firma-rol">Rector(a)</div>
                                </div>
                                <div class="firma-box">
                                    <div class="firma-line"></div>
                                    <div class="firma-rol">Dir. Académica</div>
                                </div>
                            </div>
                            <div class="firma-box firma-center">
                                <div class="firma-line"></div>
                                <div class="firma-rol">Secretaría y Admin.</div>
                            </div>
                        </div>
                        <div class="carnet-footer-rev" id="carnetHeaderRev">
                            <div class="carnet-texture"></div>
                        </div>
                    </div>

                    <div style="margin-top:16px;display:flex;gap:10px;">
                        <button class="btn-sm azul" onclick="imprimirCarnet()">🖨️ Imprimir</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ ANUNCIOS ══ -->
        <div class="panel" id="panel-anuncios">
            <div class="sec-head">
                <h2>📢 Anuncios</h2>
                <p>Publica avisos, noticias y comunicados institucionales</p>
            </div>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:24px; align-items:start;">
                <div class="card">
                    <div class="card-head"><span class="card-title">Nuevo Anuncio</span></div>
                    <div style="display:flex;flex-direction:column;gap:14px;">
                        <div class="form-group">
                            <label class="form-label">Título</label>
                            <input class="form-input" placeholder="Título del anuncio">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tipo</label>
                            <select class="form-select">
                                <option value="info">ℹ️ Información</option>
                                <option value="evento">📅 Evento</option>
                                <option value="urgente">🚨 Urgente</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Descripción</label>
                            <textarea class="form-textarea" placeholder="Contenido del anuncio..."></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Fecha</label>
                            <input class="form-input" type="date">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Imagen adjunta (opcional)</label>
                            <div class="upload-zone" style="padding:16px;" onclick="simUpload('imagen')">
                                <span class="icon" style="font-size:1.5rem;">🖼️</span>
                                <p><strong>Subir imagen</strong></p>
                            </div>
                        </div>
                        <button class="btn-primary btn-naranja" onclick="toast('Anuncio publicado','📢')">📢 Publicar Anuncio</button>
                    </div>
                </div>
                <div class="card">
                    <div class="card-head"><span class="card-title">Anuncios Activos</span></div>
                    <?php foreach($anuncios as $a): ?>
                    <div class="anuncio-item">
                        <div class="anuncio-dot <?= $a['tipo'] ?>"></div>
                        <div style="flex:1;">
                            <div class="anuncio-title"><?= htmlspecialchars($a['titulo']) ?></div>
                            <div class="anuncio-desc"><?= htmlspecialchars($a['desc']) ?></div>
                            <div class="anuncio-fecha">📅 <?= $a['fecha'] ?></div>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:4px;">
                            <button class="btn-sm azul" onclick="toast('Editando...')">✏️</button>
                            <button class="btn-sm rojo" onclick="toast('Anuncio eliminado','🗑','error')">🗑</button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- ══ ACTIVIDADES ══ -->
        <div class="panel" id="panel-actividades">
            <div class="sec-head">
                <h2>🎯 Actividades</h2>
                <p>Programa y gestiona las actividades institucionales</p>
            </div>
            <div class="card">
                <div class="card-head"><span class="card-title">Nueva Actividad</span></div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Nombre de la actividad</label>
                        <input class="form-input" placeholder="Ej: Feria Tecnológica 2025">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Responsable</label>
                        <input class="form-input" placeholder="Docente / Área responsable">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Fecha inicio</label>
                        <input class="form-input" type="date">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Fecha fin</label>
                        <input class="form-input" type="date">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Lugar</label>
                        <input class="form-input" placeholder="Ej: Aula Magna / Campo deportivo">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Categoría</label>
                        <select class="form-select">
                            <option>Académica</option><option>Deportiva</option>
                            <option>Cultural</option><option>Cívica</option><option>Social</option>
                        </select>
                    </div>
                    <div class="form-group full">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-textarea" placeholder="Descripción de la actividad..."></textarea>
                    </div>
                </div>
                <div style="margin-top:18px; display:flex; flex-wrap:wrap; gap:10px;">
                    <button class="btn-primary" onclick="toast('Actividad guardada','✅')">💾 Guardar Actividad</button>
                    <button class="btn-primary btn-naranja" onclick="toast('Actividad publicada','🎯')">📤 Publicar</button>
                </div>
            </div>
            <!-- Tabla actividades -->
            <div class="card">
                <div class="card-head"><span class="card-title">Actividades Programadas</span></div>
                <div class="tbl-wrap">
                <table>
                    <thead><tr><th>Actividad</th><th>Fecha</th><th>Lugar</th><th>Categoría</th><th>Estado</th><th>Acciones</th></tr></thead>
                    <tbody>
                        <tr><td><div class="td-name">Feria Tecnológica</div></td><td>2025-07-20</td><td>Aula Magna</td><td>Académica</td><td><span class="badge info">Programada</span></td><td><button class="btn-sm azul">✏️ Editar</button> <button class="btn-sm rojo">🗑</button></td></tr>
                        <tr><td><div class="td-name">Acto 6 de Agosto</div></td><td>2025-08-06</td><td>Patio Central</td><td>Cívica</td><td><span class="badge info">Programada</span></td><td><button class="btn-sm azul">✏️ Editar</button> <button class="btn-sm rojo">🗑</button></td></tr>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <!-- ══ PERFIL ══ -->
        <div class="panel" id="panel-perfil">
            <div class="sec-head">
                <h2>⚙️ Mi Perfil</h2>
                <p>Configura tu cuenta de administrador</p>
            </div>
            <div class="perfil-wrap">
                <!-- Tarjeta izquierda -->
                <div class="perfil-card">
                    <div class="perfil-avatar-wrap">
                        <div class="perfil-avatar" id="perfilAvatar">
                            <?= strtoupper(substr($admin['nombre'],0,1)) ?>
                        </div>
                        <div class="perfil-cam" onclick="document.getElementById('avatarInput').click()">📷</div>
                        <input type="file" id="avatarInput" accept="image/*" style="display:none" onchange="cambiarAvatar(this)">
                    </div>
                    <div class="perfil-name" id="perfilName"><?= htmlspecialchars($admin['nombre']) ?></div>
                    <div class="perfil-rol"><?= htmlspecialchars($admin['cargo']) ?></div>
                    <div class="perfil-divider"></div>
                    <div class="perfil-stat-row">
                        <div class="ps-item"><div class="ps-num"><?= count($solicitudes) ?></div><div class="ps-lbl">Solicitudes</div></div>
                        <div class="ps-item"><div class="ps-num"><?= count($anuncios) ?></div><div class="ps-lbl">Anuncios</div></div>
                        <div class="ps-item"><div class="ps-num">4</div><div class="ps-lbl">Carreras</div></div>
                    </div>
                    <div class="perfil-divider"></div>
                    <button class="btn-logout" style="width:100%;" onclick="confirmarLogout()">🚪 Cerrar Sesión</button>
                </div>

                <!-- Formulario derecho -->
                <div>
                    <div class="card">
                        <div class="tab-row">
                            <button class="tab-btn2 active" onclick="switchTab('tab-datos',this)">👤 Datos personales</button>
                            <button class="tab-btn2" onclick="switchTab('tab-cuenta',this)">🔑 Cuenta</button>
                            <button class="tab-btn2" onclick="switchTab('tab-seguridad',this)">🔒 Seguridad</button>
                        </div>

                        <!-- Tab Datos -->
                        <div class="tab-content active" id="tab-datos">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Nombre completo</label>
                                    <input class="form-input" id="pf_nombre" value="<?= htmlspecialchars($admin['nombre']) ?>" oninput="document.getElementById('perfilName').textContent=this.value">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Cargo / Rol</label>
                                    <input class="form-input" value="<?= htmlspecialchars($admin['cargo']) ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Correo electrónico</label>
                                    <input class="form-input" type="email" value="<?= htmlspecialchars($admin['email']) ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Teléfono</label>
                                    <input class="form-input" placeholder="+591 7XXXXXXX">
                                </div>
                                <div class="form-group full">
                                    <label class="form-label">Descripción / Bio</label>
                                    <textarea class="form-textarea" placeholder="Breve descripción del administrador..."></textarea>
                                </div>
                            </div>
                            <div style="margin-top:18px;">
                                <button class="btn-primary" onclick="toast('Datos guardados correctamente','✅')">💾 Guardar Cambios</button>
                            </div>
                        </div>

                        <!-- Tab Cuenta -->
                        <div class="tab-content" id="tab-cuenta">
                            <div style="display:flex;flex-direction:column;gap:14px;">
                                <div class="form-group">
                                    <label class="form-label">Nombre de usuario</label>
                                    <input class="form-input" value="<?= htmlspecialchars($admin['usuario']) ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Correo electrónico</label>
                                    <input class="form-input" type="email" value="<?= htmlspecialchars($admin['email']) ?>">
                                </div>
                                <div style="padding:14px;background:#f0f4ff;border-radius:8px;font-size:0.85rem;color:var(--txt-soft);">
                                    ℹ️ El nombre de usuario se usa para ingresar al panel. Asegúrate de recordarlo antes de cambiar.
                                </div>
                                <button class="btn-primary" onclick="toast('Cuenta actualizada','✅')">💾 Actualizar Cuenta</button>
                            </div>
                        </div>

                        <!-- Tab Seguridad -->
                        <div class="tab-content" id="tab-seguridad">
                            <div style="display:flex;flex-direction:column;gap:14px;">
                                <div class="form-group">
                                    <label class="form-label">Contraseña actual</label>
                                    <input class="form-input" type="password" placeholder="••••••••">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Nueva contraseña</label>
                                    <input class="form-input" type="password" placeholder="••••••••" id="newPass" oninput="checkPw(this.value)">
                                    <div class="pw-strength"><div class="pw-bar" id="pwBar"></div></div>
                                    <div style="font-size:0.72rem;color:var(--txt-soft);margin-top:4px;" id="pwTip">Escribe tu nueva contraseña</div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Confirmar contraseña</label>
                                    <input class="form-input" type="password" placeholder="••••••••">
                                </div>
                                <div style="padding:14px;background:#fff3cd;border-radius:8px;font-size:0.85rem;color:#856404;">
                                    ⚠️ Al cambiar la contraseña, se cerrará la sesión en todos los dispositivos.
                                </div>
                                <button class="btn-primary" onclick="toast('Contraseña actualizada. Vuelve a iniciar sesión.','🔒','warn')">🔒 Cambiar Contraseña</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /content -->
</div><!-- /main -->

<!-- ══ MODAL DETALLE SOLICITUD ══ -->
<div class="modal-ov" id="modalDetalle">
    <div class="modal-box2">
        <button class="modal-x" onclick="cerrarModal('modalDetalle')">✕</button>
        <div id="modalDetalleBody"></div>
    </div>
</div>
<!-- ══ MODAL CREAR USUARIO ══ -->
<div class="modal-ov" id="modalCrearUsuario">
    <div class="modal-box2">
        <button class="modal-x" onclick="cerrarModal('modalCrearUsuario')">✕</button>
        <div style="font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:1.4rem;color:var(--azul-oscuro);text-transform:uppercase;margin-bottom:15px;">
            Crear Usuario Administrativo / Docente
        </div>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div class="form-group">
                <label class="form-label">Nombre Completo</label>
                <input class="form-input" id="new_user_nombre" placeholder="Ej: Lic. Marco Antonio">
            </div>
            <div class="form-group">
                <label class="form-label">Nombre de Usuario</label>
                <input class="form-input" id="new_user_login" placeholder="Ej: marco.antonio">
            </div>
            <div class="form-group">
                <label class="form-label">Correo Electrónico</label>
                <input class="form-input" type="email" id="new_user_email" placeholder="correo@itsc.edu.bo">
            </div>
            <div class="form-group">
                <label class="form-label">Rol del Usuario</label>
                <select class="form-select" id="new_user_rol">
                    <option value="docente">Docente</option>
                    <option value="administrativo">Administrativo</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Contraseña</label>
                <input class="form-input" type="password" id="new_user_pass" placeholder="••••••••">
            </div>
            <div style="display:flex; gap:10px; margin-top:10px;">
                <button class="btn-primary" style="background:var(--verde);" onclick="guardarNuevoUsuario()">💾 Crear Cuenta</button>
                <button class="btn-sm gris" style="padding:10px 16px;" onclick="cerrarModal('modalCrearUsuario')">Cancelar</button>
            </div>
        </div>
    </div>
</div>
<!-- ══ MODAL LOGOUT ══ -->
<div class="modal-ov" id="modalLogout">
    <div class="modal-box2" style="max-width:360px;text-align:center;">
        <button class="modal-x" onclick="cerrarModal('modalLogout')">✕</button>
        <div style="font-size:3rem;margin-bottom:12px;">🚪</div>
        <div style="font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:1.4rem;color:var(--azul-oscuro);text-transform:uppercase;margin-bottom:8px;">¿Cerrar sesión?</div>
        <p style="font-size:0.88rem;color:var(--txt-soft);margin-bottom:24px;">Se cerrará tu sesión de administrador.</p>
        <div style="display:flex;gap:10px;justify-content:center;">
            <button class="btn-primary" style="background:linear-gradient(135deg,var(--rojo),#c0392b);box-shadow:0 4px 14px rgba(231,76,60,0.3);" onclick="logout()">Sí, cerrar sesión</button>
            <button class="btn-sm gris" style="padding:10px 18px;" onclick="cerrarModal('modalLogout')">Cancelar</button>
        </div>
    </div>
</div>

<script>
// ──────────────────────────────────────────────
// DATOS PHP → JS
// ──────────────────────────────────────────────
const solicitudes = <?= json_encode($solicitudes) ?>;

// ──────────────────────────────────────────────
// NAV PANELS
// ──────────────────────────────────────────────
const panelTitles = {
    dashboard:'Estadísticas', solicitudes:'Solicitudes de Inscripción',
    estudiantes:'Gestión de Estudiantes',
    maya:'Malla Curricular', horarios:'Horarios',
    carnet:'Carnet Estudiantil', anuncios:'Anuncios',
    actividades:'Actividades', perfil:'Mi Perfil'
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

// ──────────────────────────────────────────────
// FECHA
// ──────────────────────────────────────────────
const dias = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
const meses = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
const hoy = new Date();
document.getElementById('fechaHoy').textContent =
    `${dias[hoy.getDay()]} ${hoy.getDate()} de ${meses[hoy.getMonth()]} ${hoy.getFullYear()}`;

// ──────────────────────────────────────────────
// TOASTS
// ──────────────────────────────────────────────
function toast(msg, icon='✅', tipo='') {
    const t = document.createElement('div');
    t.className = 'toast ' + tipo;
    t.innerHTML = `<span>${icon}</span><span>${msg}</span>`;
    document.getElementById('toastWrap').appendChild(t);
    setTimeout(() => t.remove(), 3500);
}
// ──────────────────────────────────────────────
// GESTIÓN DE ESTUDIANTES
// ──────────────────────────────────────────────
const estudiantesData = <?= json_encode($estudiantes_reg) ?>;

function verEstudiante(id) {
    const e = estudiantesData.find(x => x.id === id);
    if(!e) return;
    document.getElementById('modalDetalleBody').innerHTML = `
        <div style="font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:1.4rem;color:var(--azul-oscuro);text-transform:uppercase;margin-bottom:4px;">Detalle de Estudiante</div>
        <div style="text-align:center; margin-bottom:15px;">
            ${e.foto_url ? `<img src="${e.foto_url}" style="width:80px;height:80px;border-radius:50%;object-fit:cover;">` : '<div style="font-size:4rem;">👤</div>'}
        </div>
        <div style="display:grid;gap:10px;">
            <div><strong>ID:</strong> ${e.id}</div>
            <div><strong>Nombre:</strong> ${e.nombre_completo}</div>
            <div><strong>Usuario:</strong> ${e.usuario}</div>
            <div><strong>Email:</strong> ${e.email}</div>
            <div><strong>Estado:</strong> <span class="badge ${e.estado==='activo'?'aprobado':'rechazado'}">${e.estado}</span></div>
        </div>
        <div style="display:flex;gap:10px;margin-top:20px;">
            <button class="btn-sm gris" style="padding:10px 16px;" onclick="cerrarModal('modalDetalle')">Cerrar</button>
        </div>
    `;
    document.getElementById('modalDetalle').classList.add('open');
}

function editarEstudiante(id) {
    const e = estudiantesData.find(x => x.id === id);
    if(!e) return;
    document.getElementById('modalDetalleBody').innerHTML = `
        <div style="font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:1.4rem;color:var(--azul-oscuro);text-transform:uppercase;margin-bottom:15px;">Editar Estudiante</div>
        <div class="form-group" style="margin-bottom:10px;">
            <label class="form-label">Nombre Completo</label>
            <input type="text" class="form-input" id="edit_est_nombre" value="${e.nombre_completo}">
        </div>
        <div class="form-group" style="margin-bottom:15px;">
            <label class="form-label">Email</label>
            <input type="email" class="form-input" id="edit_est_email" value="${e.email}">
        </div>
        <div style="display:flex;gap:10px;margin-top:20px;">
            <button class="btn-primary" style="background:var(--verde)" onclick="guardarEdicionEstudiante(${e.id})">💾 Guardar</button>
            <button class="btn-sm gris" style="padding:10px 16px;" onclick="cerrarModal('modalDetalle')">Cancelar</button>
        </div>
    `;
    document.getElementById('modalDetalle').classList.add('open');
}

async function guardarEdicionEstudiante(id) {
    const nombre = document.getElementById('edit_est_nombre').value;
    const email = document.getElementById('edit_est_email').value;
    let formData = new FormData();
    formData.append('action', 'editar_estudiante');
    formData.append('id', id);
    formData.append('nombre', nombre);
    formData.append('email', email);
    
    try {
        let req = await fetch(window.location.href, { method: 'POST', body: formData });
        let res = await req.json();
        if(res.status === 'ok') {
            toast('Estudiante actualizado', '✅');
            document.getElementById('est-nom-'+id).textContent = nombre;
            document.getElementById('est-ema-'+id).textContent = email;
            let e = estudiantesData.find(x => x.id === id);
            e.nombre_completo = nombre; e.email = email;
            cerrarModal('modalDetalle');
        }
    } catch(err) { toast('Error al actualizar', '❌', 'error'); }
}

async function toggleEstadoEstudiante(id, estadoActual) {
    if(!confirm('¿Estás seguro de cambiar el estado de este estudiante?')) return;
    let formData = new FormData();
    formData.append('action', 'estado_estudiante');
    formData.append('id', id);
    formData.append('estado', estadoActual);
    
    try {
        let req = await fetch(window.location.href, { method: 'POST', body: formData });
        let res = await req.json();
        if(res.status === 'ok') {
            toast('Estado actualizado', '🔄');
            let btn = document.getElementById('est-btn-est-'+id);
            let badge = document.getElementById('est-badge-'+id);
            let e = estudiantesData.find(x => x.id === id);
            
            e.estado = res.nuevo_estado;
            if(res.nuevo_estado === 'activo') {
                badge.className = 'badge aprobado';
                badge.textContent = 'Activo';
                btn.innerHTML = '🔄 Inactivar';
            } else {
                badge.className = 'badge rechazado';
                badge.textContent = 'Inactivo';
                btn.innerHTML = '🔄 Activar';
            }
            btn.setAttribute('onclick', `toggleEstadoEstudiante(${id}, '${res.nuevo_estado}')`);
        }
    } catch(err) { toast('Error al cambiar estado', '❌', 'error'); }
}

async function eliminarEstudiante(id) {
    if(!confirm('🚨 ADVERTENCIA: ¿Estás seguro de eliminar a este estudiante DEFINITIVAMENTE del sistema?')) return;
    let formData = new FormData();
    formData.append('action', 'eliminar_estudiante');
    formData.append('id', id);
    
    try {
        let req = await fetch(window.location.href, { method: 'POST', body: formData });
        let res = await req.json();
        if(res.status === 'ok') {
            toast('Estudiante eliminado', '🗑️');
            document.getElementById('tr-est-'+id).remove();
        }
    } catch(err) { toast('Error al eliminar', '❌', 'error'); }
}
// ──────────────────────────────────────────────
// SOLICITUDES
// ──────────────────────────────────────────────
async function accion(id, tipo, emailEditado = null, celularEditado = null) {
    const badge = document.getElementById('badge-'+id);
    const acc   = document.getElementById('acc-'+id);
    
    if (tipo === 'aprobar') {
        try {
            toast('Creando usuario y aprobando...', '⏳', 'info');
            let formData = new FormData();
            formData.append('action', 'aprobar');
            formData.append('id', id);
            
            // Adjuntar datos actualizados si fueron editados en el perfil de solicitud
            if (emailEditado) formData.append('email', emailEditado);
            if (celularEditado) formData.append('celular', celularEditado);
            
            let req = await fetch(window.location.href, { method: 'POST', body: formData });
            let res = await req.json();
            
            if (res.status === 'ok') {
                badge.className = 'badge aprobado';
                badge.textContent = 'Aprobado';
                toast('¡Aprobado! Usuario creado y mensaje enviado.', '✅');
                
                // Redirige o abre WhatsApp automáticamente con las credenciales al nuevo número
                let wa_text = encodeURIComponent(res.msg_wa);
                window.open(`https://api.whatsapp.com/send?phone=591${res.celular}&text=${wa_text}`, '_blank');
                
                const btns = acc.querySelectorAll('.verde,.rojo:not(.azul)');
                btns.forEach(b => b.remove());
            }
        } catch (e) {
            toast('Error al comunicar con el servidor', '❌', 'error');
        }
    } else {
        badge.className = 'badge rechazado';
        badge.textContent = 'Rechazado';
        toast('Solicitud #'+id+' rechazada', '❌', 'error');
        const btns = acc.querySelectorAll('.verde,.rojo:not(.azul)');
        btns.forEach(b => b.remove());
    }
}

function filtrar(estado, btn) {
    document.querySelectorAll('.filtro-btn').forEach(b => b.classList.remove('active-filtro'));
    btn.classList.add('active-filtro');
    document.querySelectorAll('#tbodySolicitudes tr').forEach(tr => {
        tr.style.display = (estado === 'todos' || tr.dataset.estado === estado) ? '' : 'none';
    });
}

function verDetalle(id) {
    const s = solicitudes.find(x => x.id === id);
    if (!s) return;
    
    const nombreCompleto = ((s.nombre_completo || '') + ' ' + (s.apellidos || '')).trim() || 'Sin nombre';
    
    document.getElementById('modalDetalleBody').innerHTML = `
        <div style="font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:1.4rem;color:var(--azul-oscuro);text-transform:uppercase;margin-bottom:4px;">Detalle de Solicitud</div>
        <div style="font-size:0.78rem;color:var(--txt-soft);margin-bottom:20px;">ID #${s.id}</div>
        <div style="display:grid;gap:10px;">
            <div><strong>Nombre:</strong> ${nombreCompleto}</div>
            <div><strong>C.I.:</strong> ${s.ci || ''}</div>
            <div><strong>Carrera:</strong> ${s.carrera || ''}</div>
            
            <div class="form-group" style="margin-top:10px;">
                <label class="form-label">Correo Electrónico (Editable)</label>
                <input type="email" id="det_email_${s.id}" class="form-input" value="${s.email || ''}">
            </div>
            <div class="form-group">
                <label class="form-label">Nro. Celular (Editable para WhatsApp)</label>
                <input type="tel" id="det_celular_${s.id}" class="form-input" value="${s.celular || ''}">
            </div>

            <div style="margin-top:10px;"><strong>Fecha:</strong> ${s.fecha_solicitud || ''}</div>
            <div><strong>Estado:</strong> <span class="badge ${s.estado}">${s.estado}</span></div>
        </div>
        <div style="display:flex;gap:10px;margin-top:20px;flex-wrap:wrap;">
            ${s.estado === 'pendiente' ? `<button class="btn-sm verde" onclick="aprobarDesdeModal(${s.id})">✓ Aprobar (Usando nuevos datos)</button>` : ''}
            <button class="btn-sm verde" style="background:#25D366;color:white;border:none;" onclick="abrirWhatsAppModal(${s.id})">📱 Enviar WhatsApp</button>
            <button class="btn-primary btn-naranja" onclick="generarCarnetDesde(${s.id});cerrarModal('modalDetalle')">🪪 Generar Carnet</button>
            <button class="btn-sm gris" style="padding:10px 16px;" onclick="cerrarModal('modalDetalle')">Cerrar</button>
        </div>
    `;
    document.getElementById('modalDetalle').classList.add('open');
}

function abrirWhatsAppModal(id) {
    const celular = document.getElementById('det_celular_'+id).value;
    const wa_msg = encodeURIComponent("Hola, nos comunicamos del Instituto Tecnológico Superior Centenario respecto a tu solicitud de inscripción.");
    window.open(`https://api.whatsapp.com/send?phone=591${celular}&text=${wa_msg}`, '_blank');
}

async function aprobarDesdeModal(id) {
    const email = document.getElementById('det_email_'+id).value;
    const celular = document.getElementById('det_celular_'+id).value;
    cerrarModal('modalDetalle');
    await accion(id, 'aprobar', email, celular);
}

function generarCarnetDesde(id) {
    const s = solicitudes.find(x => x.id === id);
    if (!s) return;
    
    const nombreCompleto = ((s.nombre_completo || '') + ' ' + (s.apellidos || '')).trim();
    document.getElementById('c_nombre').value  = nombreCompleto;
    document.getElementById('c_ci').value      = s.ci || '';
    document.getElementById('c_carrera').value = s.carrera || '';
    actualizarCarnet();
    showPanel('carnet', null);
    
    // Resalta el menú de carnet
    document.querySelectorAll('.nav-item').forEach(n => {
        n.classList.remove('active');
        if (n.textContent.includes('Carnet')) n.classList.add('active');
    });
    toast('Datos cargados en el generador de carnet', '🪪');
}

// ──────────────────────────────────────────────
// LIMPIAR SOLICITUDES
// ──────────────────────────────────────────────
async function limpiarTodasSolicitudes() {
    if (!confirm('🚨 ATENCIÓN: Esta acción borrará PERMANENTEMENTE todas las solicitudes y sus archivos adjuntos de la base de datos.\n¿Deseas continuar?')) return;
    
    let formData = new FormData();
    formData.append('action', 'limpiar_solicitudes');
    try {
        let req = await fetch(window.location.href, { method: 'POST', body: formData });
        let res = await req.json();
        if (res.status === 'ok') {
            toast('Todas las solicitudes fueron eliminadas', '🗑️');
            const tbody = document.getElementById('tbodySolicitudes');
            if (tbody) tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:20px;color:var(--txt-soft);">No hay solicitudes registradas.</td></tr>';
        }
    } catch(e) {
        toast('Error al limpiar solicitudes', '❌', 'error');
    }
}

// ──────────────────────────────────────────────
// FILTRAR ESTUDIANTES POR NOMBRE, C.I., CARRERA Y AÑO
// ──────────────────────────────────────────────
function filtrarTablaEstudiantes() {
    const texto = (document.getElementById('busquedaEstudiante')?.value || '').toLowerCase().trim();
    const carrera = (document.getElementById('filtroCarreraEst')?.value || '').toLowerCase();
    const anio = (document.getElementById('filtroAnioEst')?.value || '').trim();

    document.querySelectorAll('.fila-estudiante').forEach(row => {
        const nom = row.dataset.nombre || '';
        const ci = row.dataset.ci || '';
        const rowCarrera = row.dataset.carrera || '';
        const rowGestion = row.dataset.gestion || '';

        const coincideTexto = !texto || nom.includes(texto) || ci.includes(texto);
        const coincideCarrera = !carrera || rowCarrera.includes(carrera);
        const coincideAnio = !anio || rowGestion.includes(anio);

        row.style.display = (coincideTexto && coincideCarrera && coincideAnio) ? '' : 'none';
    });
}

// ──────────────────────────────────────────────
// GESTIÓN DE USUARIOS ADMINISTRATIVOS / DOCENTES
// ──────────────────────────────────────────────
function abrirModalCrearUsuario() {
    document.getElementById('modalCrearUsuario').classList.add('open');
}

async function guardarNuevoUsuario() {
    const nom = document.getElementById('new_user_nombre').value.trim();
    const usr = document.getElementById('new_user_login').value.trim();
    const ema = document.getElementById('new_user_email').value.trim();
    const rol = document.getElementById('new_user_rol').value;
    const pas = document.getElementById('new_user_pass').value;

    if (!nom || !usr || !ema || !pas) {
        toast('Por favor completa todos los campos', '⚠️', 'warn');
        return;
    }

    let formData = new FormData();
    formData.append('action', 'crear_personal');
    formData.append('nombre', nom);
    formData.append('usuario', usr);
    formData.append('email', ema);
    formData.append('rol', rol);
    formData.append('password', pas);

    try {
        let req = await fetch(window.location.href, { method: 'POST', body: formData });
        let res = await req.json();
        if (res.status === 'ok') {
            toast(`Usuario ${rol.toUpperCase()} creado con éxito`, '✅');
            cerrarModal('modalCrearUsuario');
        } else {
            toast(res.msg || 'Error al crear', '❌', 'error');
        }
    } catch(e) {
        toast('Error en el servidor', '❌', 'error');
    }
}

// ──────────────────────────────────────────────
// CARNET: DINÁMICA DE COLORES Y LOGOS POR CARRERA
// ──────────────────────────────────────────────
const configCarreras = {
    'sistemas': { grad1: '#001a4d', grad2: '#0057b8', linea: '#1a87e8', texto: '#002d6b', bgClaro: 'rgba(0,87,184,0.06)', logo: 'img/logo_sistemas.png' }, 
    'contaduria': { grad1: '#660000', grad2: '#d32f2f', linea: '#ff5252', texto: '#8b0000', bgClaro: 'rgba(211,47,47,0.06)', logo: 'img/logo_contaduria.png' }, 
    'agropecuaria': { grad1: '#003311', grad2: '#008a38', linea: '#00e676', texto: '#004d1a', bgClaro: 'rgba(0,138,56,0.06)', logo: 'img/logo_agropecuaria.png' }, 
    'textil': { grad1: '#1e272e', grad2: '#485460', linea: '#808e9b', texto: '#1e272e', bgClaro: 'rgba(72,84,96,0.06)', logo: 'img/logo_textil.png' }  
};

function actualizarCarnet() {
    const nombre  = document.getElementById('c_nombre').value.trim()  || 'NOMBRE APELLIDO';
    const ci      = document.getElementById('c_ci').value.trim()      || '— — —';
    const carrera = document.getElementById('c_carrera').value || '— — —';
    
    const nac = document.getElementById('c_nac') ? document.getElementById('c_nac').value : '— — —';
    const dir = document.getElementById('c_dir') ? document.getElementById('c_dir').value : '— — —';
    const emision = document.getElementById('c_emision') ? document.getElementById('c_emision').value : null;
    
    let validez = '— — —';
    let fechaEmisionFmt = '— — —';
    if (emision) {
        const parts = emision.split('-');
        fechaEmisionFmt = `${parts[2]}/${parts[1]}/${parts[0]}`;
        validez = `${parts[2]}/${parts[1]}/${parseInt(parts[0]) + 1}`;
    }

    if(document.getElementById('carnetNombre')) document.getElementById('carnetNombre').textContent   = nombre.toUpperCase();
    if(document.getElementById('carnetCI')) document.getElementById('carnetCI').textContent       = ci;
    if(document.getElementById('carnetCarrera')) document.getElementById('carnetCarrera').textContent  = carrera;
    if(document.getElementById('carnetNac')) document.getElementById('carnetNac').textContent      = nac;
    if(document.getElementById('carnetDir')) document.getElementById('carnetDir').textContent      = dir;
    if(document.getElementById('carnetFecEmision')) document.getElementById('carnetFecEmision').textContent = fechaEmisionFmt;
    if(document.getElementById('carnetFecValido')) document.getElementById('carnetFecValido').textContent  = validez;

    // Asignación de colores y logo dinámico
    let config = configCarreras['sistemas'];
    let logoSeleccionado = 'img/logo_itsc.png'; // <- Ruta por defecto si no elige carrera
    
    const carLower = carrera.toLowerCase();
    if (carLower.includes('sistema')) { config = configCarreras['sistemas']; logoSeleccionado = config.logo; } 
    else if (carLower.includes('contad')) { config = configCarreras['contaduria']; logoSeleccionado = config.logo; } 
    else if (carLower.includes('agro')) { config = configCarreras['agropecuaria']; logoSeleccionado = config.logo; } 
    else if (carLower.includes('textil')) { config = configCarreras['textil']; logoSeleccionado = config.logo; }

    const fondoGradiente = `linear-gradient(135deg, ${config.grad1} 0%, ${config.grad2} 100%)`;
    const fondoCuerpo = `linear-gradient(135deg, rgba(255,255,255,0.95) 0%, ${config.bgClaro} 100%)`;

    // Aplicar los degradados al membretado y fondos
    if(document.getElementById('carnetHeaderAnv')) document.getElementById('carnetHeaderAnv').style.background = fondoGradiente;
    if(document.getElementById('carnetHeaderRev')) document.getElementById('carnetHeaderRev').style.background = fondoGradiente;
    if(document.getElementById('carnetBodyAnv')) document.getElementById('carnetBodyAnv').style.background = fondoCuerpo;
    if(document.getElementById('carnetBodyRev')) document.getElementById('carnetBodyRev').style.background = fondoCuerpo;
    
    // Aplicar las líneas de acento vivas y sombras
    if(document.getElementById('carnetStripeAnv')) document.getElementById('carnetStripeAnv').style.background = config.linea;
    if(document.getElementById('carnetStripeRevTop')) document.getElementById('carnetStripeRevTop').style.background = config.linea;
    
    // Aplicar color de texto y detalles a la foto
    if(document.getElementById('carnetNombre')) document.getElementById('carnetNombre').style.color = config.texto;
    if(document.getElementById('carnetCarrera')) document.getElementById('carnetCarrera').style.color = config.grad2;
    if(document.getElementById('carnetFoto')) {
        document.getElementById('carnetFoto').style.borderColor = config.grad1;
        document.getElementById('carnetFoto').style.boxShadow = `3px 3px 12px ${config.grad1}40`;
    }
    
    // Cambiar las rutas de las imágenes (logos)
    if(document.getElementById('logoAnvCentro')) document.getElementById('logoAnvCentro').src = logoSeleccionado;
    if(document.getElementById('logoAnvTr')) document.getElementById('logoAnvTr').src = logoSeleccionado;
    if(document.getElementById('logoRevCentro')) document.getElementById('logoRevCentro').src = logoSeleccionado;
}

function imprimirCarnet() {
    const nombre = document.getElementById('c_nombre') ? document.getElementById('c_nombre').value : '';
    if (!nombre.trim()) { toast('Ingresa el nombre del estudiante','⚠️','warn'); return; }
    
    const carnetAnv = document.getElementById('carnetAnverso') ? document.getElementById('carnetAnverso').outerHTML : '';
    const carnetRev = document.getElementById('carnetReverso') ? document.getElementById('carnetReverso').outerHTML : '';
    
    const win = window.open('','_blank','width=800,height=600');
    win.document.write(`<!DOCTYPE html><html><head>
        <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;600;700;900&family=Barlow+Condensed:wght@900&display=swap" rel="stylesheet">
        <style>
        body { margin: 20px; font-family: 'Barlow', sans-serif; background: #fff; display: flex; flex-direction: column; gap: 20px; align-items: center; }
        @page { size: auto; margin: 10mm; }
        
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        
        .carnet-card {
            width: 8.5cm; height: 5.5cm; border-radius: 8px; overflow: hidden; font-family: 'Barlow', sans-serif;
            background: #ffffff; position: relative; box-sizing: border-box; display: flex; flex-direction: column;
            border: 1px solid #aaa; page-break-inside: avoid;
        }
        
        .carnet-watermark {
            position: absolute; top: 50%; left: 50%; transform: translate(-50%, -45%);
            width: 140px; height: 140px; object-fit: contain;
            opacity: 0.05; pointer-events: none; z-index: 1;
        }

        .carnet-texture {
            position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background-image: url("data:image/svg+xml,%3Csvg width='12' height='12' viewBox='0 0 12 12' xmlns='http://www.w3.org/2000/svg'%3E%3Ccircle cx='2' cy='2' r='1' fill='%23ffffff' fill-opacity='0.08'/%3E%3C/svg%3E");
            z-index: 1;
        }

        .carnet-header { padding: 8px 15px; display: flex; align-items: center; justify-content: space-between; color: white; position: relative; }
        .carnet-header-content { position: relative; z-index: 2; display: flex; align-items: center; gap: 10px; width: 100%; justify-content: space-between;}
        .carnet-header-left { display: flex; align-items: center; gap: 10px; }
        .carnet-inst-logo { font-family: 'Barlow Condensed', sans-serif; font-size: 1.5rem; font-weight: 900; letter-spacing: 1px; }
        .carnet-inst-logo span { color: #ffc107; }
        .carnet-inst-name { font-size: 0.5rem; text-transform: uppercase; font-weight: 600; line-height: 1.15; border-left: 1px solid rgba(255,255,255,0.4); padding-left: 8px; }
        .carnet-logo-tr { width: 32px; height: 32px; object-fit: contain; }
        
        .carnet-stripe { height: 4px; position: relative; z-index: 2; }
        .carnet-body { padding: 10px 15px; display: flex; gap: 14px; flex: 1; position: relative; z-index: 2; }
        .carnet-foto { width: 2.2cm; height: 2.8cm; border-radius: 6px; background: #f1f2f6; display: flex; align-items: center; justify-content: center; font-size: 2rem; overflow: hidden; border: 2px solid; position: relative; z-index: 3;}
        .carnet-foto img { width: 100%; height: 100%; object-fit: cover; }
        .carnet-datos { flex: 1; display: flex; flex-direction: column; justify-content: center; position: relative; z-index: 3;}
        .carnet-nombre { font-family: 'Barlow Condensed', sans-serif; font-weight: 900; font-size: 1rem; text-transform: uppercase; line-height: 1.1; margin-bottom: 3px; }
        .carnet-carrera-text { font-size: 0.65rem; font-weight: 900; text-transform: uppercase; margin-bottom: 6px; letter-spacing: 0.5px; }
        .carnet-row { font-size: 0.55rem; color: #333; margin-bottom: 2px; line-height: 1.2; display: flex;}
        .carnet-row strong { color: #000; font-weight: 700; width: 48px; flex-shrink:0; }
        
        .carnet-reverso-bg { flex: 1; padding: 10px 15px 25px; display: flex; flex-direction: column; justify-content: space-between; text-align: center; position: relative; z-index: 2;}
        .carnet-certificacion { font-size: 0.6rem; color: #222; line-height: 1.3; font-weight: 600; margin-bottom: 10px; padding: 0 10px; }
        .carnet-firmas { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 5px; padding: 0 5px; }
        .firma-box { text-align: center; width: 30%; }
        .firma-line { border-top: 1.5px solid #2f3542; margin-bottom: 3px; width: 100%; opacity: 0.6;}
        .firma-rol { font-size: 0.45rem; font-weight: 800; text-transform: uppercase; color: #2f3542; }
        .firma-center { width: 35%; margin: 2px auto 0; }
        .carnet-footer-rev { height: 18px; width: 100%; position: absolute; bottom: 0; left: 0; overflow: hidden; z-index: 3;}
        </style>
        </head><body>
        <!-- Se imprimen ambos, anverso y reverso -->
        ${carnetAnv}
        <div style="height:20px;"></div>
        ${carnetRev}
        <script>setTimeout(()=>window.print(), 500);<\/script></body></html>`);
    win.document.close();
    toast('Abriendo vista de impresión...','🖨️');
}

// ──────────────────────────────────────────────
// GRÁFICAS Y ACTUALIZACIÓN PERIÓDICA DE ESTADÍSTICAS
// ──────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    const colores = ['#0057b8', '#ff6a00', '#00a884', '#e74c3c', '#ffc107', '#526477', '#1a87e8'];
    const graficas = {};
    const definiciones = [
        ['chartSolicitudesEstado', 'solicitudes_estado', 'bar', 'Solicitudes', 'y'],
        ['chartSolicitudesCarrera', 'solicitudes_carrera', 'bar', 'Solicitudes', 'x'],
        ['chartSolicitudesTorta', 'solicitudes_estado', 'pie', 'Solicitudes'],
        ['chartUsuariosRol', 'usuarios_rol', 'doughnut', 'Usuarios'],
        ['chartUsuariosEstado', 'usuarios_estado', 'bar', 'Usuarios', 'y'],
        ['chartEstudiantesCarrera', 'estudiantes_carrera', 'bar', 'Estudiantes', 'x'],
        ['chartAcademicaTotales', 'academica_totales', 'bar', 'Registros', 'x'],
        ['chartMateriasCarrera', 'materias_carrera', 'bar', 'Materias', 'y'],
        ['chartPromedioCarrera', 'promedio_carrera', 'bar', 'Promedio', 'x'],
        ['chartActividadesEstado', 'actividades_estado', 'doughnut', 'Actividades'],
        ['chartActividadesCategoria', 'actividades_categoria', 'bar', 'Actividades', 'y'],
        ['chartAnunciosTipo', 'anuncios_tipo', 'pie', 'Anuncios'],
        ['chartAnunciosMes', 'anuncios_mes', 'bar', 'Anuncios', 'x']
    ];

    definiciones.forEach(([id, clave, tipo, etiqueta, eje]) => {
        const canvas = document.getElementById(id);
        if (!canvas) return;
        const esCircular = tipo === 'pie' || tipo === 'doughnut';
        graficas[clave + ':' + id] = {
            clave,
            grafica: new Chart(canvas, {
                type: tipo,
                data: { labels: [], datasets: [{ label: etiqueta, data: [], backgroundColor: colores, borderColor: '#ffffff', borderWidth: esCircular ? 2 : 1, borderRadius: esCircular ? 0 : 5 }] },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: eje === 'y' ? 'y' : 'x',
                    plugins: { legend: { display: esCircular, position: 'bottom' } },
                    scales: esCircular ? {} : { [eje === 'y' ? 'x' : 'y']: { beginAtZero: true } }
                }
            })
        };
    });

    function aplicarEstadisticas(datos) {
        Object.values(graficas).forEach(({ clave, grafica }) => {
            const serie = datos[clave];
            if (!serie) return;
            grafica.data.labels = serie.labels;
            grafica.data.datasets[0].data = serie.data;
            grafica.update('none');
        });

        const estados = Object.fromEntries((datos.solicitudes_estado?.labels || []).map((label, indice) => [label, datos.solicitudes_estado.data[indice]]));
        
        // Evitamos errores JS al haber eliminado las tarjetas de arriba
        if(document.getElementById('stat-pendientes')) document.getElementById('stat-pendientes').textContent = estados.Pendientes || 0;
        if(document.getElementById('stat-aprobados')) document.getElementById('stat-aprobados').textContent = estados.Aprobadas || 0;
        if(document.getElementById('stat-rechazados')) document.getElementById('stat-rechazados').textContent = estados.Rechazadas || 0;
        if(document.getElementById('stat-solicitudes')) document.getElementById('stat-solicitudes').textContent = datos.totales.solicitudes;
        if(document.getElementById('stat-anuncios')) document.getElementById('stat-anuncios').textContent = datos.totales.anuncios;
        
        if(document.getElementById('stats-updated-at')) document.getElementById('stats-updated-at').textContent = new Date().toLocaleTimeString('es-BO', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }

    aplicarEstadisticas(<?= json_encode($estadisticas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);

    let actualizandoEstadisticas = false;
    const actualizarEstadisticas = async () => {
        if (actualizandoEstadisticas) return;
        actualizandoEstadisticas = true;
        try {
            const respuesta = await fetch(`${window.location.pathname}?action=estadisticas`, { cache: 'no-store', headers: { Accept: 'application/json' } });
            if (!respuesta.ok) throw new Error('No se pudieron actualizar las estadísticas');
            aplicarEstadisticas(await respuesta.json());
        } catch (error) {
            console.error('Error al actualizar estadísticas:', error);
        } finally {
            actualizandoEstadisticas = false;
        }
    };
    window.setInterval(actualizarEstadisticas, 30000);
});

function cargarFoto(input) {
    if (!input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('carnetFoto').innerHTML = `<img src="${e.target.result}" alt="foto">`;
    };
    reader.readAsDataURL(input.files[0]);
}

// ──────────────────────────────────────────────
// UPLOAD SIM
// ──────────────────────────────────────────────
function simUpload(nombre) {
    const inp = document.createElement('input');
    inp.type = 'file';
    inp.onchange = () => toast(`Archivo "${inp.files[0]?.name}" subido`, '📁');
    inp.click();
}

// ──────────────────────────────────────────────
// PERFIL AVATAR
// ──────────────────────────────────────────────
function cambiarAvatar(input) {
    if (!input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        const img = `<img src="${e.target.result}" alt="avatar">`;
        document.getElementById('perfilAvatar').innerHTML  = img;
        document.getElementById('sidebarAvatar').innerHTML = img;
        document.getElementById('topbarAvatar').innerHTML  = img;
        toast('Foto de perfil actualizada','📷');
    };
    reader.readAsDataURL(input.files[0]);
}

// ──────────────────────────────────────────────
// TABS PERFIL
// ──────────────────────────────────────────────
function switchTab(id, btn) {
    document.querySelectorAll('.tab-btn2').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById(id).classList.add('active');
}

// ──────────────────────────────────────────────
// PASSWORD STRENGTH
// ──────────────────────────────────────────────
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
    tip.textContent = score > 0 ? `Contraseña ${labels[score]}` : 'Escribe tu nueva contraseña';
}

// ──────────────────────────────────────────────
// MODALS
// ──────────────────────────────────────────────
function cerrarModal(id) {
    document.getElementById(id).classList.remove('open');
}
document.querySelectorAll('.modal-ov').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
});

// ──────────────────────────────────────────────
// LOGOUT
// ──────────────────────────────────────────────
function confirmarLogout() {
    document.getElementById('modalLogout').classList.add('open');
}
function logout() {
    toast('Cerrando sesión...','🚪');
    setTimeout(() => window.location.href = 'index.php', 1200);
}
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
}
if (window.innerWidth <= 900) {
    document.getElementById('menuBtn').style.display = 'block';
}
window.addEventListener('resize', () => {
    document.getElementById('menuBtn').style.display = window.innerWidth <= 900 ? 'block' : 'none';
});
</script>
</body>
</html>