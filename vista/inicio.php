<?php
session_start();
if (!isset($_SESSION['nombre_usuario'])) {
    header('Location: ../index.php');
    exit();
}

// Ruta de la carpeta con imágenes del carrusel
$carpeta = __DIR__ . "/images/Carrusel";

// Extensiones permitidas
$extensiones = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

// Leer imágenes disponibles
$imagenes = [];
if (is_dir($carpeta)) {
    foreach (scandir($carpeta) as $archivo) {
        $ext = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));
        if (in_array($ext, $extensiones)) {
            $imagenes[] = "images/Carrusel/" . $archivo;
        }
    }
}
$usuario = isset($_SESSION['nombre_usuario']) ? $_SESSION['nombre_usuario'] : '';
?>
<!DOCTYPE HTML>
<html>
<head>
    <link rel="icon" href="images/favicon.ico" type="image/x-icon">
    <title>Inicio</title>
    <meta charset="utf-8" />
    
    <style>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            background: #fff !important;
            font-family: sans-serif;
            overflow-x: hidden;
        }
        .ciepe-img {
            width: 65vw;
            max-width: 520px;
            min-width: 220px;
            height: auto;
            margin: 1.2em auto 0.5em auto;
            display: block;
            box-sizing: border-box;
        }
        .slider-cuadrados {
            overflow: hidden;
            width: 100vw;
            background: #fff;
            padding: 10px 0;
            flex-shrink: 0;
            border-top: 2px solid #e0e0e0;
            margin: 0;
        }
        .slider-track {
            display: flex;
            width: max-content;
            animation: scroll 60s linear infinite;
        }
        .slider-track img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            margin-right: 10px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(180,180,180,0.10);
        }
        @keyframes scroll {
            from { transform: translateX(0); }
            to { transform: translateX(-50%); }
        }
        @media (max-width: 900px) {
            .ciepe-img {
                width: 90vw;
                max-width: 320px;
            }
        }
        @media (max-width: 768px) {
            .banner-content h2 {
                font-size: 2em;
            }
            .banner-content p {
                font-size: 1em;
            }
            .ciepe-img {
                width: 95vw;
                max-width: 220px;
            }
            .slider-track img {
                width: 80px;
                height: 80px;
            }
            .bienvenida-usuario {
                font-size: 1em !important;
                padding: 7px 10px !important;
            }
            .bienvenida-usuario .icono-usuario {
                font-size: 1.5em !important;
                margin-right: 7px !important;
            }
        }
        /* Estilos para la bienvenida de usuario */
        .bienvenida-usuario {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            background: linear-gradient(90deg, #b6e2b6 60%, #7bb77b 100%);
            color: #222;
            font-size: 1.18em;
            font-family: 'Open Sans', Arial, sans-serif;
            font-weight: 600;
            border-radius: 0 0 0 22px;
            box-shadow: 0 2px 12px 0 rgba(0,0,0,0.07);
            padding: 10px 32px 10px 18px;
            margin: 0;
            /* position: absolute;  Eliminado para que no se superponga al menú */
            /* top: 0; */
            /* right: 0; */
            z-index: 100;
            min-width: 220px;
            max-width: 98vw;
            letter-spacing: 0.02em;
            transition: background 0.2s;
        }
        .bienvenida-usuario .icono-usuario {
            font-size: 2em;
            color: #27ae60;
            background: #fff;
            border-radius: 50%;
            padding: 6px;
            box-shadow: 0 2px 8px 0 rgba(0,0,0,0.08);
            margin-right: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .bienvenida-usuario .texto-bienvenida {
            color: #222;
            font-weight: 600;
            text-shadow: 0 1px 4px rgba(0,0,0,0.04);
        }
        /* Nuevo estilo para resaltar el nombre del usuario */
        .nombre-usuario-resaltado {
            color: #d35400 !important; /* Naranja fuerte, muy visible */
            font-weight: bold;
            text-shadow: 0 1px 6px #fff, 0 0px 2px #b6e2b6;
            letter-spacing: 0.02em;
        }
        @media (max-width: 600px) {
            .bienvenida-usuario {
                font-size: 0.98em;
                padding: 7px 7vw 7px 10px;
                min-width: 0;
                border-radius: 0 0 0 12px;
            }
            .bienvenida-usuario .icono-usuario {
                font-size: 1.3em;
                margin-right: 5px;
                padding: 3px;
            }
        }
        body {
            overflow-x: hidden;
        }
    </style>
</head>
<body class="homepage is-preload" style="background: #fff !important; position: relative;">
    <?php require 'menu.php'; ?>
    <!-- Bienvenida de usuario elegante (ahora debajo del menú) -->
    <div class="bienvenida-usuario" style="margin-top: 18px;">
        <span class="icono-usuario" title="Usuario">
            <!-- SVG de usuario, visualmente elegante -->
            <svg width="32" height="32" viewBox="0 0 32 32" fill="none" style="display:block;" xmlns="http://www.w3.org/2000/svg">
                <circle cx="16" cy="16" r="16" fill="#b6e2b6"/>
                <ellipse cx="16" cy="13" rx="6" ry="6" fill="#fff"/>
                <ellipse cx="16" cy="25" rx="9" ry="6" fill="#fff"/>
                <ellipse cx="16" cy="13" rx="4.2" ry="4.2" fill="#7bb77b"/>
            </svg>
        </span>
        <span class="texto-bienvenida">
            ¡Bienvenido Usuario <span class="nombre-usuario-resaltado"><?php echo htmlspecialchars($usuario); ?></span>!
        </span>
    </div>
    <!-- Se eliminó la sección blanca con línea gris entre el menú y la imagen del CIEPE -->
    <img class="ciepe-img" src="images/CIEPE.png" alt="CIEPE">
    <h2 style="color:rgb(0, 0, 0); text-align: center; font-family: 'Open Sans Condensed', 'Open Sans', Arial, sans-serif; font-size: 2.8em; letter-spacing: 0.08em; font-weight: 700; margin-top: 0.5em; margin-bottom: 0.2em; text-shadow: 0 2px 8px rgba(0,0,0,0.07);">
        CTPA
    </h2>
    <p style="color:rgb(0, 0, 0); text-align: center; font-family: 'Open Sans', Arial, sans-serif; font-size: 1.35em; font-weight: 400; margin-bottom: 1.5em; letter-spacing: 0.03em; text-shadow: 0 1px 4px rgba(0,0,0,0.04);">
        Sistema Informático para el Control de los Mantenimientos a Equipos
    </p>
    <!-- Carrusel de imágenes justo debajo del menú -->
    <div class="slider-cuadrados">
        <div class="slider-track">
            <?php
            // Imágenes originales
            if (count($imagenes) > 0) {
                foreach ($imagenes as $img) {
                    echo "<img src='$img' alt='Imagen'>";
                }
                // Copia para el loop infinito
                foreach ($imagenes as $img) {
                    echo "<img src='$img' alt='Imagen'>";
                }
            } else {
                echo "<span style='color: #888; font-size: 1.2em;'>No hay imágenes en el carrusel.</span>";
            }
            ?>
        </div>
    </div>
    <!-- Fin del carrusel -->

<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/jquery.dropotron.min.js"></script>
<script src="assets/js/jquery.scrolly.min.js"></script>
<script src="assets/js/browser.min.js"></script>
<script src="assets/js/breakpoints.min.js"></script>
<script src="assets/js/util.js"></script>
<script src="assets/js/main.js"></script>

</body>
</html>
