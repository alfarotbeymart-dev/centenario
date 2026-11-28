<?php
// Datos de las carreras
$carreras = [
    'sistemas' => [
        'nombre' => 'Sistemas Informáticos',
        'icono' => '💻',
        'color' => '#0057b8',
        'descripcion' => 'Forma profesionales capaces de diseñar, desarrollar e implementar soluciones tecnológicas. Aprenderás programación, redes, bases de datos, programacion para android y desarrollo web.',
        'duracion' => '3 años',
        'modalidad' => 'Presencial',
        'campo' => 'Desarrollo de Software, Redes, Hardware, empresas publicas, privadas',
        'imagen_url' => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=800&q=80',
        'materias' => ['Desarrollo de Software, Redes, Hardware, programacion android, desarrollo web, base de datos'],
    ],
    'contaduria' => [
        'nombre' => 'Contaduría',
        'icono' => '📊',
        'color' => '#ff0000',
        'descripcion' => 'Prepara expertos en finanzas, contabilidad y administración empresarial. Dominarás la gestión fiscal, auditoría, costos y toma de decisiones financieras estratégicas.',
        'duracion' => '3 años',
        'modalidad' => 'Presencial',
        'campo' => 'Empresas, Gobierno, Consultoría Financiera, insituciones financieras',
        'imagen_url' => 'https://images.unsplash.com/photo-1554224155-6726b3ff858f?w=800&q=80',
        'materias' => ['Contabilidad', 'legislacion laboral', 'impuestos tributario', 'Fiscal', 'Costos', 'Administración'],
    ],
    'agropecuaria' => [
        'nombre' => 'Agropecuaria',
        'icono' => '🌾',
        'color' => '#2e8b57',
        'descripcion' => 'Desarrolla competencias en producción agrícola y pecuaria sostenible. Aprenderás sobre cultivos, ganadería, tecnología del campo y gestión de recursos naturales.',
        'duracion' => '4 años',
        'modalidad' => 'Presencial / Campo',
        'campo' => 'Agricultura, Ganadería, Gestión Ambiental',
        'imagen_url' => 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?w=800&q=80',
        'materias' => ['Quimica', 'Zootecnia', 'Suelos', 'Riego', 'Sanidad Vegetal', 'Gestión Ambiental'],
    ],
    'textiles' => [
        'nombre' => 'Textiles',
        'icono' => '🧵',
        'color' => '#9b1d6e',
        'descripcion' => 'Forma especialistas en la industria textil, desde el diseño hasta la producción. Aprenderás sobre fibras, tejidos, procesos industriales, moda y control de calidad.',
        'duracion' => '4 años',
        'modalidad' => 'Presencial',
        'campo' => 'Industria Textil, Moda, Diseño, Manufactura',
        'imagen_url' => 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=800&q=80',
        'materias' => ['Diseño Textil', 'Fibras', 'Tejeduría', 'Tintorería', 'Control de Calidad', 'Moda'],
    ],
];

$carrera_activa = isset($_GET['carrera']) && array_key_exists($_GET['carrera'], $carreras) ? $_GET['carrera'] : null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instituto Tecnológico Superior Centenario</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Barlow:wght@300;400;500;600;700;900&family=Barlow+Condensed:wght@700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --azul-oscuro: #002d6b;
            --azul-medio: #0057b8;
            --azul-claro: #1a87e8;
            --naranja: #ff6a00;
            --naranja-claro: #ff8c33;
            --dorado: #ffc107;
            --blanco: #ffffff;
            --gris-claro: #f4f7ff;
            --texto-oscuro: #0a1628;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        html { scroll-behavior: smooth; }

        body {
            font-family: 'Barlow', sans-serif;
            background: var(--gris-claro);
            color: var(--texto-oscuro);
            overflow-x: hidden;
        }

        /* ─── HERO ─── */
        .hero {
            min-height: 100vh;
            background: var(--azul-oscuro); /* Fondo de respaldo oscuro por si tarda en cargar */
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 60px 20px;
            overflow: hidden;
        }

        /* Nueva clase para tu imagen local */
        .hero-bg-img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 0;
            opacity: 0.4; /* Opacidad baja para que el texto blanco de encima resalte bien */
        }

        /* Fondo animado geométrico */
        .hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse at 20% 80%, rgba(255,106,0,0.18) 0%, transparent 50%),
                radial-gradient(ellipse at 80% 20%, rgba(26,135,232,0.25) 0%, transparent 50%);
            animation: pulseGrad 6s ease-in-out infinite alternate;
        }

        @keyframes pulseGrad {
            from { opacity: 0.6; }
            to   { opacity: 1; }
        }

        .geo-shapes {
            position: absolute;
            inset: 0;
            overflow: hidden;
            pointer-events: none;
        }

        .geo-shapes span {
            position: absolute;
            border: 2px solid rgba(255,255,255,0.06);
            border-radius: 50%;
            animation: floatGeo linear infinite;
        }

        .geo-shapes span:nth-child(1)  { width:300px; height:300px; top:-80px;  left:-80px;  animation-duration:18s; }
        .geo-shapes span:nth-child(2)  { width:180px; height:180px; top:60%;   left:80%;    animation-duration:22s; animation-delay:-5s; }
        .geo-shapes span:nth-child(3)  { width:500px; height:500px; top:50%;   left:40%;    animation-duration:30s; animation-delay:-10s; }
        .geo-shapes span:nth-child(4)  { width:100px; height:100px; top:20%;   left:60%;    animation-duration:14s; animation-delay:-3s; }

        @keyframes floatGeo {
            0%   { transform: rotate(0deg) scale(1); }
            50%  { transform: rotate(180deg) scale(1.05); }
            100% { transform: rotate(360deg) scale(1); }
        }

        /* Barra naranja top */
        .hero-topbar {
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--naranja), var(--dorado), var(--naranja));
            background-size: 200%;
            animation: shineBar 3s linear infinite;
        }
        @keyframes shineBar {
            0%   { background-position: 0% 50%; }
            100% { background-position: 200% 50%; }
        }

        .hero-content {
            position: relative;
            z-index: 2;
            text-align: center;
            max-width: 900px;
        }

        /* Badge */
        .badge {
            display: inline-block;
            background: rgba(255,106,0,0.2);
            border: 1px solid rgba(255,106,0,0.6);
            color: var(--naranja-claro);
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 3px;
            text-transform: uppercase;
            padding: 6px 20px;
            border-radius: 50px;
            margin-bottom: 28px;
            animation: fadeDown 0.7s ease both;
        }

        /* TÍTULO PRINCIPAL */
        .hero-title {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 900;
            font-size: clamp(2.8rem, 7vw, 6rem);
            line-height: 1.0;
            color: var(--blanco);
            text-transform: uppercase;
            letter-spacing: 2px;
            text-shadow: 0 4px 30px rgba(0,0,0,0.4);
            animation: fadeUp 0.9s ease 0.2s both;
        }

        .hero-title span {
            color: var(--naranja);
            display: inline-block;
            animation: glowPulse 3s ease-in-out infinite;
        }

        @keyframes glowPulse {
            0%, 100% { text-shadow: 0 0 20px rgba(255,106,0,0.5); }
            50%       { text-shadow: 0 0 40px rgba(255,106,0,0.9), 0 0 60px rgba(255,106,0,0.4); }
        }

        .hero-sub {
            font-size: clamp(0.95rem, 2vw, 1.15rem);
            color: rgba(255,255,255,0.75);
            font-weight: 300;
            letter-spacing: 1px;
            margin: 20px 0 42px;
            animation: fadeUp 0.9s ease 0.4s both;
        }

        /* BOTÓN INGRESAR */
        .btn-INSCRIBIRSE {
            display: inline-block;
            background: linear-gradient(135deg, var(--naranja), var(--naranja-claro));
            color: white;
            font-family: 'Barlow', sans-serif;
            font-weight: 700;
            font-size: 1.05rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            padding: 18px 54px;
            border-radius: 4px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(255,106,0,0.45);
            animation: fadeUp 0.9s ease 0.6s both;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .btn-INSCRIBIRSE::before {
            content: '';
            position: absolute;
            top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s;
        }

        .btn-INSCRIBIRSE:hover { transform: translateY(-3px); box-shadow: 0 12px 40px rgba(255,106,0,0.65); }
        .btn-INSCRIBIRSE:hover::before { left: 100%; }
        .btn-INSCRIBIRSE:active { transform: translateY(0); }

        /* CONOCENOS MÁS */
        .conocenos-link {
            display: flex;
            align-items: center;
            gap: 10px;
            color: rgba(255,255,255,0.65);
            font-size: 0.9rem;
            font-weight: 500;
            letter-spacing: 1px;
            text-decoration: none;
            margin-top: 28px;
            transition: color 0.3s;
            animation: fadeUp 0.9s ease 0.8s both;
        }

        .conocenos-link:hover { color: var(--naranja-claro); }

        .conocenos-link .arrow-down {
            width: 24px; height: 24px;
            border: 2px solid currentColor;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            animation: bounce 2s ease-in-out infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50%       { transform: translateY(5px); }
        }

        /* Stats */
        .hero-stats {
            display: flex;
            gap: 40px;
            margin-top: 52px;
            flex-wrap: wrap;
            justify-content: center;
            animation: fadeUp 0.9s ease 1s both;
        }

        .stat {
            text-align: center;
            padding: 0 20px;
            border-right: 1px solid rgba(255,255,255,0.15);
        }
        .stat:last-child { border-right: none; }
        .stat-num { font-family: 'Bebas Neue', cursive; font-size: 2.6rem; color: var(--naranja); line-height:1; }
        .stat-lbl { font-size: 0.72rem; color: rgba(255,255,255,0.55); letter-spacing: 2px; text-transform: uppercase; margin-top: 4px; }

        /* ─── SECCIÓN CONÓCENOS ─── */
        #conocenos {
            background: white;
            padding: 90px 20px;
        }

        .section-wrap { max-width: 1100px; margin: 0 auto; }

        .section-header {
            text-align: center;
            margin-bottom: 60px;
        }

        .section-badge {
            display: inline-block;
            background: linear-gradient(135deg, var(--naranja), var(--naranja-claro));
            color: white;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 3px;
            text-transform: uppercase;
            padding: 5px 18px;
            border-radius: 50px;
            margin-bottom: 16px;
        }

        .section-title {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 900;
            font-size: clamp(2rem, 4vw, 3rem);
            color: var(--azul-oscuro);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .section-title span { color: var(--naranja); }

        .section-line {
            width: 60px; height: 4px;
            background: linear-gradient(90deg, var(--naranja), var(--azul-claro));
            margin: 16px auto 0;
            border-radius: 2px;
        }

        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 28px;
        }

        .info-card {
            background: var(--gris-claro);
            border-radius: 12px;
            padding: 36px 28px;
            text-align: center;
            border-top: 4px solid var(--azul-medio);
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
            overflow: hidden;
        }

        .info-card::before {
            content: '';
            position: absolute;
            bottom: 0; left: 0; right: 0;
            height: 0;
            background: linear-gradient(135deg, var(--azul-oscuro), var(--azul-medio));
            transition: height 0.4s ease;
            z-index: 0;
        }

        .info-card:hover { transform: translateY(-6px); box-shadow: 0 16px 40px rgba(0,45,107,0.15); }
        .info-card:hover::before { height: 100%; }
        .info-card:hover .ic-icon,
        .info-card:hover .ic-title,
        .info-card:hover .ic-text { color: white; position: relative; z-index:1; }

        .ic-icon { font-size: 2.8rem; margin-bottom: 16px; display: block; position: relative; z-index:1; transition: color 0.4s; }
        .ic-title { font-family: 'Barlow Condensed', sans-serif; font-weight: 700; font-size: 1.25rem; color: var(--azul-oscuro); text-transform: uppercase; margin-bottom: 10px; position: relative; z-index:1; transition: color 0.4s; }
        .ic-text  { font-size: 0.9rem; color: #5a6a80; line-height: 1.6; position: relative; z-index:1; transition: color 0.4s; }

        /* ─── SECCIÓN CARRERAS ─── */
        #carreras {
            background: linear-gradient(180deg, #e8f0fe 0%, var(--gris-claro) 100%);
            padding: 90px 20px;
        }

        /* Filtro tabs */
        .carreras-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
            margin-bottom: 48px;
        }

        .tab-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            background: white;
            border: 2px solid #dde5f4;
            color: var(--azul-oscuro);
            font-family: 'Barlow', sans-serif;
            font-weight: 600;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
            padding: 12px 24px;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
        }

        .tab-btn:hover {
            background: var(--azul-medio);
            border-color: var(--azul-medio);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,87,184,0.3);
        }

        .tab-btn.active {
            background: linear-gradient(135deg, var(--azul-medio), var(--azul-claro));
            border-color: transparent;
            color: white;
            box-shadow: 0 6px 24px rgba(0,87,184,0.4);
        }

        .tab-btn.active.naranja {
            background: linear-gradient(135deg, var(--naranja), var(--naranja-claro));
            box-shadow: 0 6px 24px rgba(255,106,0,0.4);
        }

        .tab-icon { font-size: 1.1rem; }

        /* Carrera panel */
        .carrera-panel {
            display: none;
            animation: fadeIn 0.5s ease;
        }

        .carrera-panel.visible { display: block; }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .carrera-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 12px 50px rgba(0,45,107,0.12);
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 440px;
        }

        .carrera-img-wrap {
            position: relative;
            overflow: hidden;
        }

        .carrera-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
            min-height: 300px;
        }

        .carrera-card:hover .carrera-img { transform: scale(1.04); }

        .carrera-img-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(0,45,107,0.5), rgba(0,87,184,0.3));
        }

        .carrera-img-badge {
            position: absolute;
            bottom: 20px;
            left: 20px;
            background: var(--naranja);
            color: white;
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 700;
            font-size: 0.75rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            padding: 6px 14px;
            border-radius: 4px;
        }

        .carrera-info {
            padding: 44px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .carrera-icono { font-size: 2.8rem; margin-bottom: 14px; }

        .carrera-nombre {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 900;
            font-size: 2rem;
            color: var(--azul-oscuro);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 14px;
            line-height: 1.1;
        }

        .carrera-desc {
            font-size: 0.95rem;
            color: #4a5a72;
            line-height: 1.7;
            margin-bottom: 24px;
        }

        .carrera-meta {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }

        .meta-item {
            background: var(--gris-claro);
            border-radius: 6px;
            padding: 8px 14px;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--azul-oscuro);
        }

        .meta-item strong { color: var(--naranja); display: block; font-size: 0.7rem; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 2px; }

        .materias-title {
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--azul-medio);
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .materias-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .materia-tag {
            background: linear-gradient(135deg, var(--azul-oscuro), var(--azul-medio));
            color: white;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 50px;
        }

        /* ─── FOOTER ─── */
        footer {
            background: var(--azul-oscuro);
            color: rgba(255,255,255,0.6);
            text-align: center;
            padding: 30px 20px;
            font-size: 0.85rem;
            border-top: 3px solid var(--naranja);
        }
        footer strong { color: white; }

        /* ─── NAVBAR ─── */
        .navbar {
            position: fixed;
            top: 5px; left: 0; right: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 36px;
            transition: background 0.4s, padding 0.4s, box-shadow 0.4s;
        }

        .navbar.scrolled {
            background: rgba(0,30,70,0.97);
            backdrop-filter: blur(10px);
            padding: 10px 36px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }

        .nav-logo {
            font-family: 'Bebas Neue', cursive;
            font-size: 1.5rem;
            color: white;
            letter-spacing: 3px;
            text-decoration: none;
        }

        .nav-logo span { color: var(--naranja); }

        .nav-links {
            display: flex;
            gap: 28px;
            list-style: none;
        }

        .nav-links a {
            color: rgba(255,255,255,0.75);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: color 0.3s;
        }

        .nav-links a:hover { color: var(--naranja-claro); }
        /* ─── CONTACT DROPDOWN (ESTILO ENLACE) ─── */
        .nav-contact {
            position: relative;
            padding-bottom: 10px;
            margin-bottom: -10px;
        }

        .contact-dropdown {
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%) translateY(10px);
            background: white;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 230px; /* Un poco más ancho para que entren bien los cargos */
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 10;
        }

        .contact-dropdown::before {
            content: '';
            position: absolute;
            top: -6px;
            left: 50%;
            transform: translateX(-50%) rotate(45deg);
            width: 12px;
            height: 12px;
            background: white;
        }

        .nav-contact:hover .contact-dropdown {
            opacity: 1;
            visibility: visible;
            transform: translateX(-50%) translateY(0);
        }

        .nav-links .contact-dropdown a {
            color: var(--azul-oscuro);
            font-size: 0.90rem;
            font-weight: 600;
            text-transform: none;
            letter-spacing: normal;
            padding: 8px 12px;
            display: flex;
            align-items: center;
            border-radius: 4px;
        }

        .nav-links .contact-dropdown a:hover {
            background: var(--gris-claro);
            color: var(--naranja);
        }
        /* ─── BOTÓN LOGIN NAVBAR ─── */
        .btn-login {
            background: none;
            color: white;
            font-family: 'Barlow', sans-serif;
            font-weight: 600;
            font-size: 0.78rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            padding: 0;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: color 0.3s ease;
            display: inline-block;
        }
        .btn-login:hover {
            color: var(--naranja-claro);
        }

        /* ─── MODAL LOGIN ─── */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,20,60,0.65);
            backdrop-filter: blur(6px);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
            transition: all 0.35s ease;
        }
        .modal-overlay.open {
            opacity: 1;
            visibility: visible;
        }
        .modal-box {
            background: white;
            border-radius: 14px;
            padding: 44px 40px 36px;
            width: 100%;
            max-width: 400px;
            position: relative;
            box-shadow: 0 24px 60px rgba(0,20,80,0.35);
            transform: translateY(30px) scale(0.97);
            transition: transform 0.35s ease;
        }
        .modal-overlay.open .modal-box {
            transform: translateY(0) scale(1);
        }
        .modal-close {
            position: absolute;
            top: 14px; right: 18px;
            background: none;
            border: none;
            font-size: 1.4rem;
            color: #8899b0;
            cursor: pointer;
            transition: color 0.2s;
        }
        .modal-close:hover { color: var(--azul-oscuro); }
        .modal-logo {
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 900;
            font-size: 1.5rem;
            color: var(--azul-oscuro);
            text-transform: uppercase;
            letter-spacing: 2px;
            text-align: center;
            margin-bottom: 4px;
        }
        .modal-logo span { color: var(--naranja); }
        .modal-sub {
            text-align: center;
            font-size: 0.82rem;
            color: #7a8fa8;
            margin-bottom: 28px;
            letter-spacing: 0.5px;
        }
        .modal-label {
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--azul-oscuro);
            margin-bottom: 6px;
            display: block;
        }
        .modal-input {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid #dde5f4;
            border-radius: 6px;
            font-family: 'Barlow', sans-serif;
            font-size: 0.95rem;
            color: var(--texto-oscuro);
            margin-bottom: 18px;
            transition: border-color 0.25s, box-shadow 0.25s;
            outline: none;
        }
        .modal-input:focus {
            border-color: var(--azul-medio);
            box-shadow: 0 0 0 3px rgba(0,87,184,0.12);
        }
        /* reCAPTCHA falso */
        .recaptcha-box {
            display: flex;
            align-items: center;
            gap: 12px;
            border: 1.5px solid #dde5f4;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 22px;
            cursor: pointer;
            user-select: none;
            transition: border-color 0.25s;
        }
        .recaptcha-box:hover { border-color: var(--azul-medio); }
        .recaptcha-check {
            width: 22px; height: 22px;
            border: 2px solid #aab8cc;
            border-radius: 3px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
            transition: all 0.2s;
        }
        .recaptcha-box.checked .recaptcha-check {
            background: #4a90d9;
            border-color: #4a90d9;
            color: white;
        }
        .recaptcha-text {
            font-size: 0.85rem;
            color: #4a5568;
            font-weight: 500;
        }
        .recaptcha-logo {
            margin-left: auto;
            text-align: center;
            font-size: 0.6rem;
            color: #aab8cc;
            line-height: 1.3;
        }
        .recaptcha-logo strong { display: block; font-size: 0.85rem; color: #7a8fa8; }
        .btn-modal-login {
            width: 100%;
            background: linear-gradient(135deg, var(--azul-oscuro), var(--azul-medio));
            color: white;
            font-family: 'Barlow', sans-serif;
            font-weight: 700;
            font-size: 0.95rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            padding: 14px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 6px 20px rgba(0,45,107,0.3);
        }
        .btn-modal-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 28px rgba(0,45,107,0.45);
        }
        .modal-footer-links {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 18px;
        }
        .modal-footer-links a {
            font-size: 0.78rem;
            color: #7a8fa8;
            text-decoration: none;
            letter-spacing: 0.5px;
            transition: color 0.2s;
        }
        .modal-footer-links a:hover { color: var(--naranja); }

        /* ─── ANIMATIONS ─── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(28px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeDown {
            from { opacity: 0; transform: translateY(-20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ─── RESPONSIVO ─── */
        @media (max-width: 768px) {
            .nav-links { display: none; }
            .navbar { padding: 14px 20px; }

            .hero-stats { gap: 20px; }
            .stat { padding: 0 12px; }

            .carrera-card { grid-template-columns: 1fr; }
            .carrera-img { min-height: 220px; max-height: 260px; }
            .carrera-info { padding: 28px 24px; }
            .carrera-nombre { font-size: 1.6rem; }

            .cards-grid { grid-template-columns: 1fr 1fr; }

            .tab-btn { padding: 10px 16px; font-size: 0.8rem; }
        }

        @media (max-width: 480px) {
            .cards-grid { grid-template-columns: 1fr; }
            .hero-stats { flex-direction: column; gap: 10px; }
            .stat { border-right: none; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 10px; }
        }

        /* Scroll reveal */
        .reveal {
            opacity: 0;
            transform: translateY(30px);
            transition: opacity 0.7s ease, transform 0.7s ease;
        }
        .reveal.show {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>
<body>

<nav class="navbar" id="navbar">
        <a href="#" class="nav-logo">ITS<span>C</span></a>
        <ul class="nav-links">
            <li><a href="#conocenos">Conócenos</a></li>
            <li><a href="#carreras">Carreras</a></li>
            
            <li class="nav-contact">
                <a href="#">Contáctanos</a>
                <div class="contact-dropdown">
                    <a href="tel:+59177168262">Dir. Académica 📞 +591 77168262</a>
                    <a href="tel:+59172405911">Rector. ITSC 📞 +591 72405911</a>
                </div>
            </li>
        </ul>
        <button class="btn-login" onclick="abrirLogin()">Iniciar Sesión</button>
    </nav>

    <!-- MODAL LOGIN -->
    <div class="modal-overlay" id="modalLogin">
        <div class="modal-box">
            <button class="modal-close" onclick="cerrarLogin()">✕</button>
            <div class="modal-logo">ITS<span>C</span></div>
            <div class="modal-sub">Accede a tu cuenta institucional</div>

            <form action="panel.php" method="POST">
                
                <label class="modal-label">Usuario</label>
                <input class="modal-input" type="text" placeholder="Ej: apellido.nombre" id="loginUser" name="usuario" required>

                <label class="modal-label">Contraseña</label>
                <input class="modal-input" type="password" placeholder="••••••••" id="loginPass" name="password" required>

                <div class="recaptcha-box" id="recaptchaBox" onclick="toggleRecaptcha()">
                    <div class="recaptcha-check" id="recaptchaCheck"></div>
                    <span class="recaptcha-text">No soy un robot</span>
                    <div class="recaptcha-logo"><strong>reCAPTCHA</strong>Privacidad · Términos</div>
                </div>

                <button type="submit" class="btn-modal-login">Ingresar</button>
            </form>

            <div class="modal-footer-links">
                <a href="#">¿Olvidaste tu contraseña?</a>
                <a href="registro.php">Registrarse como estudiante</a>
            </div>
        </div>
    </div>

   <!-- HERO -->
    <section class="hero" id="inicio">
        <!-- Ruta web relativa a index.php -->
        <img src="imagenes/fondo.jpeg" alt="Fondo ITSC" class="hero-bg-img">
        
        <div class="hero-topbar"></div>
        <div class="geo-shapes">
            <span></span><span></span><span></span><span></span>
        </div>

        <div class="hero-content">
            <div class="badge">VILLAZÓN-POTOSI</div>

            <h1 class="hero-title">
                Instituto<br>
                Tecnológico<br>
                Superior<br>
                <span>Centenario</span>
            </h1>

            <p class="hero-sub">Formando profesionales del mañana con calidad, innovación y compromiso</p>

            <a href="#carreras" class="btn-INSCRIBIRSE"> INSCRIBIRSE</a>

            <a href="#conocenos" class="conocenos-link">
                <span>Conócenos más</span>
                <span class="arrow-down">↓</span>
            </a>

            <div class="hero-stats">
                <div class="stat">
                    <div class="stat-num">4</div>
                    <div class="stat-lbl">Carreras</div>
                </div>
                <div class="stat">
                    <div class="stat-num">+300</div>
                    <div class="stat-lbl">Estudiantes</div>
                </div>
                <div class="stat">
                    <div class="stat-num">20+</div>
                    <div class="stat-lbl">Años</div>
                </div>
                <div class="stat">
                    <div class="stat-num">90%</div>
                    <div class="stat-lbl">Empleabilidad</div>
                </div>
            </div>
        </div>
    </section>

    <!-- CONÓCENOS -->
    <section id="conocenos">
        <div class="section-wrap">
            <div class="section-header reveal">
                <div class="section-badge">Nuestra Institución</div>
                <h2 class="section-title">Quiénes <span>Somos</span></h2>
                <div class="section-line"></div>
            </div>

            <div class="cards-grid">
                <div class="info-card reveal">
                    <span class="ic-icon"></span>
                    <div class="ic-title">Misión</div>
                    <div class="ic-text">Formar profesionales técnicos competentes con valores éticos, capaces de contribuir al desarrollo productivo y social del país.</div>
                </div>
                <div class="info-card reveal">
                    <span class="ic-icon"></span>
                    <div class="ic-title">Visión</div>
                    <div class="ic-text">Ser el Instituto Tecnológico de referencia regional, reconocido por su calidad educativa, innovación e impacto en la comunidad.</div>
                </div>
                <div class="info-card reveal">
                    <span class="ic-icon"></span>
                    <div class="ic-title">Valores</div>
                    <div class="ic-text">Excelencia, honestidad, responsabilidad, trabajo en equipo e innovación como pilares de nuestra comunidad educativa.</div>
                </div>
                <div class="info-card reveal">
                    <span class="ic-icon"></span>
                    <div class="ic-title">Infraestructura</div>
                    <div class="ic-text">Laboratorios especializados para todas las carreras, aulas modernas, campos experimentales para una formación integral.</div>
                </div>
            </div>
        </div>
    </section>

    <!-- CARRERAS -->
    <section id="carreras">
        <div class="section-wrap">
            <div class="section-header reveal">
                <div class="section-badge">Oferta Académica</div>
                <h2 class="section-title">Nuestras <span>Carreras</span></h2>
                <div class="section-line"></div>
            </div>

            <!-- Tabs filtro -->
            <div class="carreras-tabs reveal">
                <?php foreach ($carreras as $key => $c): ?>
                <button
                    class="tab-btn <?= ($carrera_activa === $key) ? 'active' . ($key === 'contaduria' ? ' naranja' : '') : '' ?>"
                    data-carrera="<?= $key ?>"
                    onclick="mostrarCarrera('<?= $key ?>', this)">
                    <span class="tab-icon"><?= $c['icono'] ?></span>
                    <?= $c['nombre'] ?>
                </button>
                <?php endforeach; ?>
            </div>

            <!-- Paneles de carrera -->
            <?php foreach ($carreras as $key => $c): ?>
            <div class="carrera-panel <?= ($carrera_activa === $key) ? 'visible' : '' ?>" id="panel-<?= $key ?>">
                <div class="carrera-card">
                    <div class="carrera-img-wrap">
                        <img
                            src="<?= $c['imagen_url'] ?>"
                            alt="<?= $c['nombre'] ?>"
                            class="carrera-img"
                            onerror="this.src='https://via.placeholder.com/600x440/0057b8/ffffff?text=<?= urlencode($c['nombre']) ?>'"
                        >
                        <div class="carrera-img-overlay"></div>
                        <div class="carrera-img-badge">📋 Ver Pensum</div>
                    </div>
                    <div class="carrera-info">
                        <div class="carrera-icono"><?= $c['icono'] ?></div>
                        <div class="carrera-nombre"><?= $c['nombre'] ?></div>
                        <p class="carrera-desc"><?= $c['descripcion'] ?></p>
                        <div class="carrera-meta">
                            <div class="meta-item"><strong>Duración</strong><?= $c['duracion'] ?></div>
                            <div class="meta-item"><strong>Modalidad</strong><?= $c['modalidad'] ?></div>
                            <div class="meta-item"><strong>Campo Laboral</strong><?= $c['campo'] ?></div>
                        </div>
                        <div class="materias-title">Asignaturas principales</div>
                        <div class="materias-list">
                            <?php foreach ($c['materias'] as $m): ?>
                            <span class="materia-tag"><?= $m ?></span>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- NUEVO BOTÓN DE INSCRIPCIÓN -->
                        <div style="margin-top: 30px;">
                            <a href="formulario_inscripcion.php?carrera=<?= $key ?>" class="btn-INSCRIBIRSE" style="padding: 12px 24px; font-size: 0.95rem; display: inline-block;">
                                Inscribirse a carrera de <?= $c['nombre'] ?>
                            </a>
                        </div>
                        
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <!-- Estado vacío -->
            <div id="panel-vacio" class="carrera-panel <?= !$carrera_activa ? 'visible' : '' ?>" style="text-align:center; padding: 60px 20px;">
                <div style="font-size: 3.5rem; margin-bottom: 16px;">🎓</div>
                <div style="font-family: 'Barlow Condensed', sans-serif; font-size: 1.6rem; font-weight: 900; color: var(--azul-oscuro); text-transform: uppercase;">Selecciona una carrera</div>
                <div style="color: #6a7a90; margin-top: 10px; font-size: 0.95rem;">Elige una opción arriba para ver la información completa</div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer>
        <p><strong>Instituto Tecnológico Superior Centenario</strong></p>
        <p style="margin-top:6px;">Educación, Tecnología y Desarrollo &nbsp;|&nbsp; © <?= date('Y') ?> VILLAZÓN - BOLIVIA</p>
    </footer>

   <script>
        // Login modal
        function abrirLogin() {
            document.getElementById('modalLogin').classList.add('open');
            document.body.style.overflow = 'hidden';
        }
        function cerrarLogin() {
            document.getElementById('modalLogin').classList.remove('open');
            document.body.style.overflow = '';
        }
        document.getElementById('modalLogin').addEventListener('click', function(e) {
            if (e.target === this) cerrarLogin();
        });
        function toggleRecaptcha() {
            const box = document.getElementById('recaptchaBox');
            const check = document.getElementById('recaptchaCheck');
            box.classList.toggle('checked');
            check.textContent = box.classList.contains('checked') ? '✓' : '';
        }
        // Mostrar carrera
        function mostrarCarrera(key, btn) {
            // Ocultar todos los paneles
            document.querySelectorAll('.carrera-panel').forEach(p => p.classList.remove('visible'));
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active', 'naranja'));

            // Activar panel y tab
            const panel = document.getElementById('panel-' + key);
            if (panel) panel.classList.add('visible');
            btn.classList.add('active');
            if (key === 'contaduria') btn.classList.add('naranja');

            // Scroll suave al panel
            setTimeout(() => {
                panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }, 100);
        }

        // Navbar scroll
        const navbar = document.getElementById('navbar');
        window.addEventListener('scroll', () => {
            navbar.classList.toggle('scrolled', window.scrollY > 60);
        });

        // Scroll reveal
        const reveals = document.querySelectorAll('.reveal');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry, i) => {
                if (entry.isIntersecting) {
                    setTimeout(() => entry.target.classList.add('show'), i * 80);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });

        reveals.forEach(el => observer.observe(el));

        // Activar desde URL
        <?php if ($carrera_activa): ?>
        document.addEventListener('DOMContentLoaded', () => {
            const btn = document.querySelector('[data-carrera="<?= $carrera_activa ?>"]');
            if (btn) btn.classList.add('active');
        });
        <?php endif; ?>
    </script>
<?php if(isset($_GET['error'])): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        let errorMsg = 'Ocurrió un error al ingresar.';
        <?php if($_GET['error'] === 'credenciales'): ?>
            errorMsg = 'Usuario o contraseña incorrectos, o usuario inactivo.';
        <?php elseif($_GET['error'] === 'acceso'): ?>
            errorMsg = 'Acceso denegado: No tienes permisos de ADMINISTRATIVO.';
        <?php endif; ?>

        alert(errorMsg);
        abrirLogin();
    });
</script>
<?php endif; ?>
</body>
</html>