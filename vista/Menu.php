<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$permisos = isset($_SESSION['permisos']) ? $_SESSION['permisos'] : [];
?>

<!DOCTYPE HTML>
<html>
<head>
    <title>Tipo</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no" />
    <link rel="stylesheet" href="assets/css/main.css" />
    <link rel="stylesheet" href="assets/css/style.css" />
    <style>
        /* Estilos para el modal elegante de confirmación */
        .modal-salir {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0; top: 0;
            width: 100vw; height: 100vh;
            background: rgba(0,0,0,0.25);
            justify-content: center;
            align-items: center;
        }
        .modal-salir.mostrar {
            display: flex;
            animation: fadeInModal 0.2s;
        }
        @keyframes fadeInModal {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .modal-contenido {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 8px 32px 0 rgba(0,0,0,0.18);
            padding: 36px 32px 28px 32px;
            min-width: 320px;
            max-width: 90vw;
            text-align: center;
            position: relative;
        }
        .modal-contenido .icono {
            font-size: 2.6em;
            color: #e74c3c;
            margin-bottom: 12px;
            display: block;
        }
        .modal-contenido .mensaje {
            font-size: 1.18em;
            color: #222;
            margin-bottom: 28px;
            font-weight: 500;
        }
        .modal-contenido .botones {
            display: flex;
            justify-content: center;
            gap: 18px;
        }
        .modal-contenido .btn-modal {
            padding: 10px 28px;
            border: none;
            border-radius: 6px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.18s, color 0.18s;
        }
        .modal-contenido .btn-si {
            background: linear-gradient(90deg, #e74c3c 60%, #c0392b 100%);
            color: #fff;
        }
        .modal-contenido .btn-si:hover {
            background: linear-gradient(90deg, #c0392b 60%, #e74c3c 100%);
        }
        .modal-contenido .btn-no {
            background: #b6e2b6;
            color: #222;
        }
        .modal-contenido .btn-no:hover {
            background: #7bb77b;
            color: #fff;
        }
        @media (max-width: 500px) {
            .modal-contenido {
                min-width: 0;
                padding: 22px 8vw 18px 8vw;
            }
        }
    </style>
</head>
<body class="is-preload">
<!-- Modal de confirmación para salir -->
<div class="modal-salir" id="modalSalir">
    <div class="modal-contenido">
        <span class="icono">❓</span>
        <div class="mensaje">¿Estás seguro que deseas salir?</div>
        <div class="botones">
            <button class="btn-modal btn-si" id="btnSalirSi">Sí</button>
            <button class="btn-modal btn-no" id="btnSalirNo">No</button>
        </div>
    </div>
</div>
<div id="page-wrapper">
    <header id="header">
        <div class="logo container">
        </div>
    </header>
  <nav id="nav">
				<nav id="nav">
  <ul>
    <li class="current"><a href="inicio.php">Inicio</a></li>
    <li>
      <a href="#">Gestionar</a>
      <ul>

        <!-- Inventario -->
         <?php if (in_array('Inventario', $permisos)): ?>
        <li><a href="#">Inventario</a>
         <?php endif; ?>
          <ul>
            <?php if (in_array('Equipo', $permisos)): ?>
              <li><a href="Equipo.php">Equipo</a></li>
            <?php endif; ?>
            <?php if (in_array('Componente', $permisos)): ?>
              <li><a href="Componente_Fisico.php">Componente</a></li>
            <?php endif; ?>
            <?php if (in_array('Repuesto', $permisos)): ?>
              <li><a href="Repuesto.php">Repuesto</a></li>
            <?php endif; ?>
            <?php if (in_array('Consumible', $permisos)): ?>
              <li><a href="Consumible.php">Consumible</a></li>
            <?php endif; ?>
          </ul>
        </li>

        <!-- Operaciones -->
         <?php if (in_array('Operaciones', $permisos)): ?>
        <li><a href="#">Operaciones</a>
         <?php endif; ?>
          <ul>
            <?php if (in_array('Mantenimiento', $permisos)): ?>
              <li><a href="Mantenimientos.php">Mantenimiento</a></li>
            <?php endif; ?>
            <?php if (in_array('Encendido', $permisos)): ?>
              <li><a href="Encendido.php">Encendido</a></li>
            <?php endif; ?>
            <?php if (in_array('Solicitud de Compra', $permisos)): ?>
              <li><a href="Solicitudes.php">Solicitud de Compra</a></li>
            <?php endif; ?>
           
          </ul>
        </li>

        <!-- Catálogos -->
          <?php if (in_array('Catálogos', $permisos)): ?>
        <li><a href="#">Catálogos</a>
        <?php endif; ?>
          <ul>
            <?php if (in_array('Marca', $permisos)): ?>
              <li><a href="Marcas.php">Marca</a></li>
            <?php endif; ?>
            <?php if (in_array('Modelo', $permisos)): ?>
              <li><a href="Modelo.php">Modelo</a></li>
            <?php endif; ?>
            <?php if (in_array('Tipo', $permisos)): ?>
              <li><a href="Tipo.php">Tipo</a></li>
            <?php endif; ?>
            <?php if (in_array('Cargo', $permisos)): ?>
              <li><a href="Cargos.php">Cargo</a></li>
            <?php endif; ?>
            <?php if (in_array('Grado de instruccion', $permisos)): ?>
              <li><a href="GradoInstruccion.php">Grado de Instrucción</a></li>
            <?php endif; ?>
          </ul>
        </li>

        <!-- Usuarios y permisos -->
          <?php if (in_array('Usuarios y permisos', $permisos)): ?>
        <li><a href="#">Usuarios y permisos</a>
        <?php endif; ?>
          <ul>

            <?php if (in_array('Usuario', $permisos)): ?>
              <li><a href="Usuario.php">Usuario</a></li>
            <?php endif; ?>
            <?php if (in_array('Permisos', $permisos)): ?>
              <li><a href="Funcion.php">Permisos</a></li>
            <?php endif; ?>
              <?php if (in_array('Tareas', $permisos)): ?>
            <li><a href="Tareas.php">Tareas</a></li>
                 <?php endif; ?>
          </ul>
        </li>

      </ul>
    </li>

    <li><a href="#">Calendarios</a>
      <ul>
        <li><a href="Proc_orden_serv.html">Orden de Servicio</a></li>
        <li><a href="Proc_mantenimientos.html">Mantenimiento</a></li>
      </ul>
    </li>
<?php if (in_array('Reportes', $permisos)): ?>
   <li><a href="#">Reportes</a>
    
      <ul>
         <?php if (in_array('PDF', $permisos)): ?>
        <li><a href="Reporte.php">PDF</a></li>
       <?php endif; ?>
         <?php if (in_array('Graficos', $permisos)): ?>
        <li><a href="Graficos.php">Graficos</a></li>
        <?php endif; ?>
      </ul>
    </li>
    <?php endif; ?>
    <li><a href="#" id="btnAbrirModalSalir">Salir</a></li>
  </ul>
</nav>
</div>
<script>
    // Modal elegante para confirmar salida
    document.addEventListener('DOMContentLoaded', function() {
        const btnAbrir = document.getElementById('btnAbrirModalSalir');
        const modal = document.getElementById('modalSalir');
        const btnSi = document.getElementById('btnSalirSi');
        const btnNo = document.getElementById('btnSalirNo');

        btnAbrir.addEventListener('click', function(e) {
            e.preventDefault();
            modal.classList.add('mostrar');
        });

        btnNo.addEventListener('click', function() {
            modal.classList.remove('mostrar');
        });

        btnSi.addEventListener('click', function() {
            // Redirigir a login.php (cerrar sesión)
            window.location.href = "../login.php";
        });

        // Cerrar modal si se hace click fuera del contenido
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.classList.remove('mostrar');
            }
        });

        // Cerrar con ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === "Escape" && modal.classList.contains('mostrar')) {
                modal.classList.remove('mostrar');
            }
        });
    });
</script>
</body>
</html>