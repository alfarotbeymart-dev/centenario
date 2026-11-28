<?php
require_once 'conexion.php';

// Mapear la variable GET con los nombres reales de la BD
$carreras_map = [
    'sistemas' => 'Sistemas Informáticos',
    'contaduria' => 'Contaduría',
    'agropecuaria' => 'Agropecuaria',
    'textiles' => 'Textiles'
];

// Recuperar carrera (de GET al entrar, o de POST al enviar el formulario)
$key_carrera = $_POST['key_carrera'] ?? $_GET['carrera'] ?? '';
$nombre_carrera = $carreras_map[$key_carrera] ?? 'Carrera no especificada';
$mensaje = '';

if (isset($_GET['estado']) && $_GET['estado'] === 'pendiente' && isset($_GET['ci'])) {
    $mensaje = "<div class='alert warn' style='background:#fff3cd; color:#856404; border: 1px solid #ffeeba;'>⏳ Tu solicitud con C.I. " . htmlspecialchars($_GET['ci']) . " está en estado PENDIENTE. Tus datos están intactos esperando aprobación.</div>";
}

// Función maestra para procesar o Archivo Subido o Foto de Cámara (Base64)
function procesarArchivoOCamara($fileField, $ci, $sufijo) {
    $upload_dir = 'uploads/inscripciones/';
    if (!is_dir($upload_dir)) { 
        mkdir($upload_dir, 0777, true); 
    }

    $b64Field = 'b64_' . $fileField;
    
    // 1. Si viene una foto capturada con la cámara (Base64)
    if (!empty($_POST[$b64Field])) {
        $b64 = $_POST[$b64Field];
        // Quitar la cabecera (data:image/jpeg;base64,)
        if (preg_match('/^data:image\/(\w+);base64,/', $b64, $type)) {
            $b64 = substr($b64, strpos($b64, ',') + 1);
            $type = strtolower($type[1]); // jpeg, png, etc.
            $b64 = base64_decode($b64);
            if ($b64 !== false) {
                $nuevo_nombre = $ci . '_' . $sufijo . '_' . time() . '.' . $type;
                $ruta_destino = $upload_dir . $nuevo_nombre;
                file_put_contents($ruta_destino, $b64);
                return $ruta_destino;
            }
        }
    }

    // 2. Si viene un archivo tradicional de galería o disco duro
    if (isset($_FILES[$fileField]) && $_FILES[$fileField]['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES[$fileField]['name'], PATHINFO_EXTENSION);
        $nuevo_nombre = $ci . '_' . $sufijo . '_' . time() . '.' . $ext;
        $ruta_destino = $upload_dir . $nuevo_nombre;
        if (move_uploaded_file($_FILES[$fileField]['tmp_name'], $ruta_destino)) {
            return $ruta_destino;
        }
    }
    
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombres = trim($_POST['nombres'] ?? '');
    $apellidos = trim($_POST['apellidos'] ?? '');
    $ci = trim($_POST['ci'] ?? '');
    $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? '';
    $celular = trim($_POST['celular'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $domicilio = trim($_POST['domicilio'] ?? '');
    $gestion = date('Y'); 
    $fecha_solicitud = date('Y-m-d');

    // Buscar el ID de la carrera en la BD
    $stmtCarrera = $pdo->prepare("SELECT id FROM carreras WHERE nombre = ? LIMIT 1");
    $stmtCarrera->execute([$nombre_carrera]);
    $carrera_db = $stmtCarrera->fetch();

    if (!$carrera_db) {
        $mensaje = "<div class='alert error'>⚠️ Error crítico: La carrera '$nombre_carrera' no está registrada en la base de datos. Ejecuta el SQL de carreras en tu phpMyAdmin.</div>";
    } elseif ($nombres && $apellidos && $ci) {
        
        // Procesar archivos/fotos
        $ruta_foto_carnet = procesarArchivoOCamara('foto_url', $ci, 'perfil');
        $ruta_ci_anverso = procesarArchivoOCamara('foto_ci_anverso', $ci, 'anverso');
        $ruta_ci_reverso = procesarArchivoOCamara('foto_ci_reverso', $ci, 'reverso');
        $ruta_titulo = procesarArchivoOCamara('foto_titulo', $ci, 'titulo');
        $ruta_certificado = procesarArchivoOCamara('foto_certificado', $ci, 'certificado');

        // Validar que se hayan subido todos los documentos
        if (!$ruta_foto_carnet || !$ruta_ci_anverso || !$ruta_ci_reverso || !$ruta_titulo || !$ruta_certificado) {
            $mensaje = "<div class='alert error'>⚠️ Por favor adjunta archivo o toma una foto para TODOS los documentos requeridos.</div>";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO solicitudes (carrera_id, ci, nombre_completo, apellidos, fecha_nacimiento, email, celular, domicilio, gestion, fecha_solicitud, estado, foto_url, foto_ci_anverso, foto_ci_reverso, foto_titulo, foto_certificado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pendiente', ?, ?, ?, ?, ?)");
                $stmt->execute([$carrera_db['id'], $ci, $nombres, $apellidos, $fecha_nacimiento, $email, $celular, $domicilio, $gestion, $fecha_solicitud, $ruta_foto_carnet, $ruta_ci_anverso, $ruta_ci_reverso, $ruta_titulo, $ruta_certificado]);
                
                // Generar Link con estado pendiente
                $protocolo = isset($_SERVER['HTTPS']) ? "https://" : "http://";
                $link_estado = $protocolo . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] . "?carrera=" . urlencode($key_carrera) . "&ci=" . $ci . "&estado=pendiente";
                
                // Enviar Correo al estudiante
                $asunto = "Solicitud de Inscripción Pendiente - ITSC";
                $cuerpo = "Hola $nombres $apellidos,\n\nTu solicitud de inscripción está PENDIENTE de aprobación.\nPuedes revisar tu estado aquí: $link_estado\n\nSaludos,\nAdministración.";
                @mail($email, $asunto, $cuerpo, "From: inscripciones@itsc.edu.bo\r\n");
                
                // Preparar Link para enviar por WhatsApp
                $wa_msg = urlencode("Hola $nombres, tu solicitud está PENDIENTE de aprobación. Revisa el estado de tu registro aquí: $link_estado");
                $link_wa = "https://api.whatsapp.com/send?phone=591$celular&text=$wa_msg";

                $mensaje = "<div class='alert success'>
                    ✅ ¡Inscripción enviada con éxito!<br>
                    📧 Se envió un correo de confirmación a $email.<br><br>
                    <a href='$link_wa' target='_blank' style='display:inline-block; background:#25D366; color:white; padding:8px 16px; text-decoration:none; border-radius:6px; font-weight:bold;'>📱 Enviar mensaje de WhatsApp al estudiante</a>
                </div>";
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                     $mensaje = "<div class='alert error'>⚠️ Este número de carnet (CI) ya tiene una solicitud registrada.</div>";
                } else {
                     $mensaje = "<div class='alert error'>❌ Error al registrar: " . $e->getMessage() . "</div>";
                }
            }
        }
} else {
        $mensaje = "<div class='alert error'>⚠️ Por favor completa todos los campos de texto correctamente.</div>";
    }
}
?>
<!DOCTYPE html>

<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscripción - ITSC</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Barlow:wght@300;400;500;600;700;900&family=Barlow+Condensed:wght@700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --azul-oscuro: #002d6b;
            --azul-medio: #0057b8;
            --naranja: #ff6a00;
            --bg: #f4f7ff;
            --border: #dde5f4;
        }
        body {
            font-family: 'Barlow', sans-serif;
            background: linear-gradient(135deg, var(--bg) 0%, #e8f0fe 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 40px 20px;
        }
        .form-container {
            background: white;
            border-radius: 12px;
            padding: 40px;
            max-width: 650px;
            width: 100%;
            box-shadow: 0 16px 40px rgba(0,45,107,0.12);
            border-top: 5px solid var(--naranja);
        }
        .form-title {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 2.2rem;
            color: var(--azul-oscuro);
            text-transform: uppercase;
            text-align: center;
            margin-bottom: 8px;
        }
        .form-subtitle {
            text-align: center;
            color: #5a6a80;
            margin-bottom: 24px;
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--azul-medio);
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .form-group.full {
            grid-column: 1 / -1;
        }
        .form-label {
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--azul-oscuro);
        }
        .form-input {
            padding: 12px;
            border: 1.5px solid var(--border);
            border-radius: 6px;
            font-family: 'Barlow', sans-serif;
            font-size: 0.95rem;
            outline: none;
            transition: all 0.3s;
            background: white;
        }
        .form-input[type="file"] {
            padding: 9px 12px;
            font-size: 0.85rem;
            background: #f8fafc;
            cursor: pointer;
            width: 100%;
        }
        .form-input:focus {
            border-color: var(--azul-medio);
            box-shadow: 0 0 0 3px rgba(0,87,184,0.12);
        }
        .btn-camara {
            background: var(--azul-claro);
            color: white;
            border: none;
            border-radius: 6px;
            padding: 0 12px;
            font-weight: 700;
            font-family: 'Barlow', sans-serif;
            cursor: pointer;
            transition: background 0.2s;
            white-space: nowrap;
        }
        .btn-camara:hover { background: var(--azul-medio); }
        
        /* Estilos de Vista Previa */
        .preview-box {
            display: none;
            margin-top: 8px;
            padding: 10px;
            border: 1.5px dashed var(--border);
            border-radius: 6px;
            text-align: center;
            background: #fdfdfd;
        }
        .preview-img {
            max-width: 100%;
            max-height: 140px;
            border-radius: 4px;
            margin-bottom: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .btn-eliminar-foto {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #f87171;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 700;
            cursor: pointer;
            font-family: 'Barlow', sans-serif;
            text-transform: uppercase;
            transition: all 0.2s;
        }
        .btn-eliminar-foto:hover {
            background: #f87171;
            color: white;
        }
        .foto-status {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--naranja);
            margin-top: 4px;
        }

        .section-divider {
            grid-column: 1 / -1;
            margin: 15px 0 5px 0;
            padding-bottom: 5px;
            border-bottom: 2px solid var(--border);
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--naranja);
            text-transform: uppercase;
        }
        .btn-submit {
            grid-column: 1 / -1;
            background: linear-gradient(135deg, var(--naranja), #ff8c33);
            color: white;
            padding: 16px;
            border: none;
            border-radius: 6px;
            font-family: 'Barlow', sans-serif;
            font-size: 1.1rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            cursor: pointer;
            margin-top: 10px;
            box-shadow: 0 6px 20px rgba(255,106,0,0.3);
            transition: all 0.3s;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255,106,0,0.45);
        }
        .back-btn {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #7a8fa8;
            text-decoration: none;
            font-weight: 600;
        }
        .back-btn:hover { color: var(--azul-medio); }
        .alert { padding: 14px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-weight: 600; }
        .alert.success { background: #d1fae5; color: #065f46; border: 1px solid #34d399; }
        .alert.error { background: #fee2e2; color: #991b1b; border: 1px solid #f87171; }
        
        /* Modal de Cámara */
        .modal-camara-overlay {
            position: fixed; inset: 0; background: rgba(0,0,0,0.8); z-index: 9999;
            display: none; justify-content: center; align-items: center; flex-direction: column;
        }
        .modal-camara-overlay.open { display: flex; }
        #cam-video {
            width: 100%; max-width: 400px; border-radius: 8px; border: 3px solid var(--naranja);
            background: black;
        }
        .cam-controls { margin-top: 16px; display: flex; gap: 12px; }
        .btn-tomar { background: var(--naranja); color: white; border: none; padding: 12px 24px; font-weight: 700; border-radius: 6px; cursor: pointer; font-family: 'Barlow'; }
        .btn-cerrar { background: #7a8fa8; color: white; border: none; padding: 12px 24px; font-weight: 700; border-radius: 6px; cursor: pointer; font-family: 'Barlow'; }

        @media (max-width: 600px) {
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="form-container">
    <div class="form-title">Formulario de Inscripción</div>
    <div class="form-subtitle">Carrera: <?= htmlspecialchars($nombre_carrera) ?></div>

    <?= $mensaje ?>

    <form method="POST" action="" class="form-grid" enctype="multipart/form-data">
        <input type="hidden" name="key_carrera" value="<?= htmlspecialchars($key_carrera) ?>">
        
        <div class="section-divider">Datos Personales</div>

        <div class="form-group">
            <label class="form-label">Nombres Completos</label>
            <input type="text" name="nombres" class="form-input" placeholder="Ej: Carlos Daniel" required>
        </div>
        <div class="form-group">
            <label class="form-label">Apellidos</label>
            <input type="text" name="apellidos" class="form-input" placeholder="Ej: Mamani Flores" required>
        </div>
        
        <div class="form-group">
            <label class="form-label">Número de Carnet (CI)</label>
            <input type="text" name="ci" class="form-input" placeholder="Ej: 1234567" required>
        </div>
        <div class="form-group">
            <label class="form-label">Fecha de Nacimiento</label>
            <input type="date" name="fecha_nacimiento" class="form-input" required>
        </div>

        <div class="form-group">
            <label class="form-label">Número de Celular</label>
            <input type="tel" name="celular" class="form-input" placeholder="Ej: 77123456" required>
        </div>
        <div class="form-group">
            <label class="form-label">Correo Electrónico</label>
            <input type="email" name="email" class="form-input" placeholder="correo@ejemplo.com" required>
        </div>

        <div class="form-group full">
            <label class="form-label">Domicilio Exacto</label>
            <input type="text" name="domicilio" class="form-input" placeholder="Ej: Av. República, Zona Central #123" required>
        </div>

        <div class="section-divider">Documentación Requerida</div>

        <!-- FOTO ROSTRO (CARNET) -->
        <div class="form-group full">
            <label class="form-label">Foto del Rostro (Para Carnet Estudiantil)</label>
            <div id="controls_foto_url" style="display:flex; gap:8px;">
                <input type="file" name="foto_url" id="file_foto_url" class="form-input" accept="image/*" onchange="previewArchivo('foto_url')">
                <button type="button" class="btn-camara" onclick="abrirCamara('foto_url')">📷 Cam</button>
            </div>
            <input type="hidden" name="b64_foto_url" id="b64_foto_url">
            
            <div class="preview-box" id="preview_box_foto_url">
                <img id="img_preview_foto_url" class="preview-img">
                <div class="foto-status" id="status_foto_url" style="margin-bottom:8px;"></div>
                <button type="button" class="btn-eliminar-foto" onclick="removerFoto('foto_url')">🗑️ Eliminar / Cambiar</button>
            </div>
        </div>

        <!-- FOTO CI ANVERSO -->
        <div class="form-group">
            <label class="form-label">Foto Carnet (Anverso)</label>
            <div id="controls_foto_ci_anverso" style="display:flex; gap:8px;">
                <input type="file" name="foto_ci_anverso" id="file_foto_ci_anverso" class="form-input" accept="image/*,.pdf" onchange="previewArchivo('foto_ci_anverso')">
                <button type="button" class="btn-camara" onclick="abrirCamara('foto_ci_anverso')">📷 Cam</button>
            </div>
            <input type="hidden" name="b64_foto_ci_anverso" id="b64_foto_ci_anverso">
            
            <div class="preview-box" id="preview_box_foto_ci_anverso">
                <img id="img_preview_foto_ci_anverso" class="preview-img">
                <div class="foto-status" id="status_foto_ci_anverso" style="margin-bottom:8px;"></div>
                <button type="button" class="btn-eliminar-foto" onclick="removerFoto('foto_ci_anverso')">🗑️ Eliminar / Cambiar</button>
            </div>
        </div>

        <!-- FOTO CI REVERSO -->
        <div class="form-group">
            <label class="form-label">Foto Carnet (Reverso)</label>
            <div id="controls_foto_ci_reverso" style="display:flex; gap:8px;">
                <input type="file" name="foto_ci_reverso" id="file_foto_ci_reverso" class="form-input" accept="image/*,.pdf" onchange="previewArchivo('foto_ci_reverso')">
                <button type="button" class="btn-camara" onclick="abrirCamara('foto_ci_reverso')">📷 Cam</button>
            </div>
            <input type="hidden" name="b64_foto_ci_reverso" id="b64_foto_ci_reverso">
            
            <div class="preview-box" id="preview_box_foto_ci_reverso">
                <img id="img_preview_foto_ci_reverso" class="preview-img">
                <div class="foto-status" id="status_foto_ci_reverso" style="margin-bottom:8px;"></div>
                <button type="button" class="btn-eliminar-foto" onclick="removerFoto('foto_ci_reverso')">🗑️ Eliminar / Cambiar</button>
            </div>
        </div>

        <!-- FOTO TÍTULO -->
        <div class="form-group">
            <label class="form-label">Título de Bachiller Legalizado</label>
            <div id="controls_foto_titulo" style="display:flex; gap:8px;">
                <input type="file" name="foto_titulo" id="file_foto_titulo" class="form-input" accept="image/*,.pdf" onchange="previewArchivo('foto_titulo')">
                <button type="button" class="btn-camara" onclick="abrirCamara('foto_titulo')">📷 Cam</button>
            </div>
            <input type="hidden" name="b64_foto_titulo" id="b64_foto_titulo">
            
            <div class="preview-box" id="preview_box_foto_titulo">
                <img id="img_preview_foto_titulo" class="preview-img">
                <div class="foto-status" id="status_foto_titulo" style="margin-bottom:8px;"></div>
                <button type="button" class="btn-eliminar-foto" onclick="removerFoto('foto_titulo')">🗑️ Eliminar / Cambiar</button>
            </div>
        </div>

        <!-- FOTO CERTIFICADO -->
        <div class="form-group">
            <label class="form-label">Certificado de Nacimiento Act.</label>
            <div id="controls_foto_certificado" style="display:flex; gap:8px;">
                <input type="file" name="foto_certificado" id="file_foto_certificado" class="form-input" accept="image/*,.pdf" onchange="previewArchivo('foto_certificado')">
                <button type="button" class="btn-camara" onclick="abrirCamara('foto_certificado')">📷 Cam</button>
            </div>
            <input type="hidden" name="b64_foto_certificado" id="b64_foto_certificado">
            
            <div class="preview-box" id="preview_box_foto_certificado">
                <img id="img_preview_foto_certificado" class="preview-img">
                <div class="foto-status" id="status_foto_certificado" style="margin-bottom:8px;"></div>
                <button type="button" class="btn-eliminar-foto" onclick="removerFoto('foto_certificado')">🗑️ Eliminar / Cambiar</button>
            </div>
        </div>

        <button type="submit" class="btn-submit">Enviar Solicitud con Documentos</button>
    </form>

    <a href="index.php#carreras" class="back-btn">← Volver a las carreras</a>
</div>

<!-- Modal para la Cámara -->
<div class="modal-camara-overlay" id="modalCamara">
    <video id="cam-video" autoplay playsinline></video>
    <canvas id="cam-canvas" style="display:none;"></canvas>
    <div class="cam-controls">
        <button type="button" class="btn-cerrar" onclick="cerrarCamara()">Cancelar</button>
        <button type="button" class="btn-tomar" onclick="tomarFoto()">📸 Capturar</button>
    </div>
</div>

<script>
    let currentTarget = '';
    let stream = null;
    const video = document.getElementById('cam-video');
    const canvas = document.getElementById('cam-canvas');

    // Muestra la imagen, oculta los botones de subir e indica el estado
    function mostrarPreview(targetId, srcUrl, tipoMensaje) {
        document.getElementById('controls_' + targetId).style.display = 'none'; // Oculta inputs
        document.getElementById('preview_box_' + targetId).style.display = 'block'; // Muestra caja preview
        
        const imgEl = document.getElementById('img_preview_' + targetId);
        
        if (srcUrl === 'PDF') {
            imgEl.style.display = 'none';
            document.getElementById('status_' + targetId).textContent = '📄 Archivo PDF adjuntado: ' + tipoMensaje;
        } else {
            imgEl.style.display = 'inline-block';
            imgEl.src = srcUrl;
            document.getElementById('status_' + targetId).textContent = tipoMensaje;
        }
    }

    // Limpia la caja y vuelve a mostrar las opciones de subir/cámara
    function removerFoto(targetId) {
        document.getElementById('file_' + targetId).value = '';
        document.getElementById('b64_' + targetId).value = '';
        
        document.getElementById('preview_box_' + targetId).style.display = 'none';
        document.getElementById('controls_' + targetId).style.display = 'flex';
        
        document.getElementById('img_preview_' + targetId).src = '';
        document.getElementById('status_' + targetId).textContent = '';
    }

    // Se dispara cuando el usuario escoge un archivo de su galería o disco duro
    function previewArchivo(targetId) {
        const fileInput = document.getElementById('file_' + targetId);
        const file = fileInput.files[0];
        
        // Limpiamos el de cámara por si acaso
        document.getElementById('b64_' + targetId).value = '';
        
        if (file) {
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    mostrarPreview(targetId, e.target.result, '📎 Imagen de archivo adjuntada');
                };
                reader.readAsDataURL(file);
            } else if (file.type === 'application/pdf') {
                mostrarPreview(targetId, 'PDF', file.name);
            }
        }
    }

    // Lógica de Cámara
    async function abrirCamara(targetId) {
        currentTarget = targetId;
        document.getElementById('modalCamara').classList.add('open');
        try {
            stream = await navigator.mediaDevices.getUserMedia({ 
                video: { facingMode: 'environment' } 
            });
            video.srcObject = stream;
        } catch (err) {
            alert('No se pudo acceder a la cámara. Asegúrate de dar los permisos correspondientes.');
            cerrarCamara();
        }
    }

    function cerrarCamara() {
        document.getElementById('modalCamara').classList.remove('open');
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
            stream = null;
        }
    }

    function tomarFoto() {
        if (!stream) return;
        
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        
        const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
        
        // Guardar base64 y limpiar archivo físico
        document.getElementById('b64_' + currentTarget).value = dataUrl;
        document.getElementById('file_' + currentTarget).value = ''; 
        
        mostrarPreview(currentTarget, dataUrl, '📸 Foto capturada desde cámara');
        
        cerrarCamara();
    }
</script>

</body>
</html>