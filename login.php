<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" href="vista/images/favicon.ico" type="image/x-icon">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio de Sesión</title>
    <style>
        :root {
            --verde-pastel: #b6e2b6;
            --verde-pastel-oscuro: #7bb77b;
            --negro: #181818;
            --blanco: #fff;
            --rojo-elegante: #e74c3c;
            --verde-exito: #27ae60;
            --sombra-suave: 0 4px 24px 0 rgba(0,0,0,0.13);
        }
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Arial, sans-serif;
            background: var(--blanco);
        }
        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(120deg, var(--verde-pastel) 0%, var(--blanco) 100%);
        }
        .main-wrapper {
            display: flex;
            flex-direction: row;
            box-shadow: 0 0 32px 0 rgba(0,0,0,0.13);
            border-radius: 18px;
            overflow: hidden;
            background: var(--blanco);
            max-width: 900px;
            width: 95vw;
            min-height: 520px;
        }
        .login-container {
            background: var(--blanco);
            padding: 48px 38px 38px 38px;
            width: 370px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            border-right: 2px solid var(--verde-pastel);
        }
        .login-logo-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 18px;
        }
        .login-logo {
            max-width: 120px;
            max-height: 120px;
            width: 90px;
            height: auto;
            display: block;
        }
        .login-title {
            text-align: left;
            color: var(--negro);
            font-size: 2.1em;
            font-weight: 700;
            margin-bottom: 32px;
            letter-spacing: 1px;
        }
        .form-group {
            margin-bottom: 22px;
        }
        .form-group label {
            display: block;
            color: var(--negro);
            margin-bottom: 7px;
            font-weight: 500;
            font-size: 1.05em;
        }
        .form-group input {
            width: 100%;
            padding: 11px 12px;
            border: 2px solid var(--verde-pastel-oscuro);
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 1em;
            background: var(--blanco);
            color: var(--negro);
            transition: border-color 0.2s;
        }
        .form-group input:focus {
            border-color: var(--negro);
            outline: none;
        }
        .error {
            color: #dc3545;
            font-size: 14px;
            margin-top: 5px;
            display: none;
        }
        .btn-login {
            width: 100%;
            padding: 13px;
            background: linear-gradient(90deg, var(--verde-pastel-oscuro) 60%, var(--negro) 100%);
            color: var(--blanco);
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: 600;
            margin-top: 10px;
            box-shadow: 0 2px 8px 0 rgba(0,0,0,0.07);
            transition: background 0.3s, color 0.3s;
        }
        .btn-login:hover {
            background: linear-gradient(90deg, var(--negro) 60%, var(--verde-pastel-oscuro) 100%);
            color: var(--verde-pastel);
        }
        .auth-option {
            text-align: center;
            margin-top: 18px;
        }
        .text-link {
            color: var(--verde-pastel-oscuro);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }
        .text-link:hover {
            color: var(--negro);
            text-decoration: underline;
        }
        /* Carrusel de imágenes */
        .carousel-section {
            flex: 1;
            background: var(--verde-pastel);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            min-width: 0;
        }
        .carousel-container {
            width: 100%;
            max-width: 100%;
            height: 100%;
            min-height: 400px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        .carousel-slide {
            width: 100%;
            height: 100%;
            min-height: 400px;
            min-width: 100%;
            object-fit: cover;
            border-radius: 0;
            box-shadow: 0 4px 18px 0 rgba(0,0,0,0.10);
            opacity: 0;
            position: absolute;
            left: 0;
            top: 0;
            transition: opacity 0.7s;
        }
        .carousel-slide.active {
            opacity: 1;
            z-index: 2;
        }
        .carousel-indicators {
            position: absolute;
            bottom: 18px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 8px;
        }
        .carousel-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--negro);
            opacity: 0.25;
            cursor: pointer;
            transition: opacity 0.2s, background 0.2s;
        }
        .carousel-indicator.active {
            opacity: 0.85;
            background: var(--verde-pastel-oscuro);
        }
        /* Estilos para los mensajes sofisticados */
        .mensaje-flotante {
            position: fixed;
            top: 32px;
            left: 50%;
            transform: translateX(-50%);
            min-width: 320px;
            max-width: 90vw;
            padding: 22px 32px;
            border-radius: 14px;
            font-size: 1.15em;
            font-weight: 500;
            box-shadow: var(--sombra-suave);
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 16px;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.4s, top 0.4s;
        }
        .mensaje-flotante.exito {
            background: linear-gradient(90deg, var(--verde-exito) 80%, var(--verde-pastel-oscuro) 100%);
            color: var(--blanco);
            border: 2px solid var(--verde-exito);
        }
        .mensaje-flotante.error {
            background: linear-gradient(90deg, var(--rojo-elegante) 80%, #c0392b 100%);
            color: var(--blanco);
            border: 2px solid var(--rojo-elegante);
        }
        .mensaje-flotante.mostrar {
            opacity: 1;
            pointer-events: auto;
            top: 48px;
        }
        .mensaje-flotante .icono {
            font-size: 1.7em;
            display: flex;
            align-items: center;
        }
        @media (max-width: 900px) {
            .main-wrapper {
                flex-direction: column;
                min-width: 320px;
                max-width: 98vw;
            }
            .login-container {
                width: 100%;
                border-right: none;
                border-bottom: 2px solid var(--verde-pastel);
            }
            .carousel-section {
                min-height: 220px;
            }
            .carousel-container {
                min-height: 180px;
            }
            .carousel-slide {
                min-height: 180px;
            }
        }
        @media (max-width: 600px) {
            .main-wrapper {
                min-width: 0;
                border-radius: 0;
                box-shadow: none;
            }
            .login-container {
                padding: 28px 10px 18px 10px;
            }
            .carousel-container {
                max-width: 98vw;
            }
            .carousel-slide {
                min-height: 120px;
            }
            .mensaje-flotante {
                min-width: 0;
                padding: 14px 10px;
                font-size: 1em;
            }
            .login-logo {
                max-width: 80px;
            }
        }
    </style>
</head>
<body>
    <!-- Mensaje flotante para login -->
    <div id="mensajeLogin" class="mensaje-flotante" style="display:none;">
        <span class="icono" id="iconoMensaje"></span>
        <span id="textoMensaje"></span>
    </div>
    <div class="main-wrapper">
        <!-- Lado izquierdo: Login -->
        <div class="login-container">
            <div class="login-logo-wrapper">
                <img src="vista/images/logo_sistema.png" alt="Logo del sistema" class="login-logo">
            </div>
            <h2 class="login-title">Iniciar Sesión</h2>
            <!-- FORMULARIO DE LOGIN -->
            <form id="formLogin" action="controlador/login.php" method="POST" name="f1" class="login-form">
                <div class="form-group">
                    <label for="username">Usuario:</label>
                    <input type="text" id="username" name="usuario" placeholder="Ingrese su nombre de usuario" required />
                    <div class="error" id="usernameError">Por favor ingrese su usuario</div>
                </div>
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="clave" name="clave" placeholder="Ingrese su contraseña" required />
                    <div class="error" id="passwordError">Por favor ingrese su contraseña</div>
                </div>
                <button type="submit" class="btn-login">Iniciar Sesión</button>
            </form>
            <div class="auth-option text-center pt-5">
                <a class="text-link" href="vista/Nusuario.php">Registrar nuevo usuario</a>
            </div>
        </div>
        <!-- Lado derecho: Carrusel de imágenes -->
        <div class="carousel-section">
            <div class="carousel-container">
                <img src="fachada.jpg" alt="Fachada CIEPE Yaracuy" class="carousel-slide active">
                <img src="vista/images/carrusel/img1.jpg" alt="CIEPE Laboratorio" class="carousel-slide">
                <img src="vista/images/carrusel/img2.jpeg" alt="CIEPE Equipo" class="carousel-slide">
                <img src="vista/images/carrusel/img5.jpg" alt="CIEPE Estado Yaracuy" class="carousel-slide">
                <div class="carousel-indicators">
                    <div class="carousel-indicator active"></div>
                    <div class="carousel-indicator"></div>
                    <div class="carousel-indicator"></div>
                    <div class="carousel-indicator"></div>
                </div>
            </div>
        </div>
    </div>
    <script>
        // Carrusel automático
        const slides = document.querySelectorAll('.carousel-slide');
        const indicators = document.querySelectorAll('.carousel-indicator');
        let current = 0;
        let interval = null;

        function showSlide(idx) {
            slides.forEach((slide, i) => {
                slide.classList.toggle('active', i === idx);
                indicators[i].classList.toggle('active', i === idx);
            });
            current = idx;
        }

        function nextSlide() {
            let next = (current + 1) % slides.length;
            showSlide(next);
        }

        function startCarousel() {
            interval = setInterval(nextSlide, 3500);
        }

        function stopCarousel() {
            clearInterval(interval);
        }

        indicators.forEach((ind, idx) => {
            ind.addEventListener('click', () => {
                showSlide(idx);
                stopCarousel();
                startCarousel();
            });
        });

        startCarousel();

        // Función para mostrar mensajes sofisticados
        function mostrarMensajeLogin(tipo, mensaje) {
            const div = document.getElementById('mensajeLogin');
            const texto = document.getElementById('textoMensaje');
            const icono = document.getElementById('iconoMensaje');
            div.classList.remove('exito', 'error', 'mostrar');
            div.style.display = 'flex';
            if (tipo === 'exito') {
                div.classList.add('exito');
                icono.innerHTML = '✔️';
            } else {
                div.classList.add('error');
                icono.innerHTML = '❌';
            }
            texto.textContent = mensaje;
            setTimeout(() => {
                div.classList.add('mostrar');
            }, 50);
            setTimeout(() => {
                div.classList.remove('mostrar');
                setTimeout(() => { div.style.display = 'none'; }, 400);
            }, 3200);
        }

        // Validación y envío AJAX del login
        document.getElementById('formLogin').addEventListener('submit', async function(e) {
            e.preventDefault();
            // Validación simple
            const usuario = document.getElementById('username').value.trim();
            const clave = document.getElementById('clave').value.trim();
            if (!usuario) {
                mostrarMensajeLogin('error', 'Por favor ingrese su usuario.');
                document.getElementById('username').focus();
                return false;
            }
            if (!clave) {
                mostrarMensajeLogin('error', 'Por favor ingrese su contraseña.');
                document.getElementById('clave').focus();
                return false;
            }

            // Enviar por AJAX
            try {
                const formData = new FormData(this);
                const res = await fetch('controlador/login.php', {
                    method: 'POST',
                    body: formData
                });

                // Intentar leer como JSON, pero si falla, mostrar error de conexión
                let data = null;
                let textoPlano = await res.text();
                try {
                    data = JSON.parse(textoPlano);
                } catch (err) {
                    mostrarMensajeLogin('error', 'Error de conexión con el servidor. Respuesta inesperada.');
                    return false;
                }

                if (data && typeof data === 'object') {
                    if (data.success) {
                        mostrarMensajeLogin('exito', '¡Su inicio de sesión ha sido exitoso!');
                        setTimeout(() => {
                            window.location.href = data.redirect || 'login.php';
                        }, 1800);
                    } else {
                        // Si el backend envía un mensaje, mostrarlo, si no, mensaje genérico
                        mostrarMensajeLogin('error', data.message || 'Usuario o contraseña incorrectos.');
                    }
                } else {
                    mostrarMensajeLogin('error', 'Respuesta inesperada del servidor.');
                }
            } catch (error) {
                mostrarMensajeLogin('error', 'No se pudo conectar con el servidor. Intente de nuevo.');
            }
            return false;
        });
    </script>
</body>
</html>
