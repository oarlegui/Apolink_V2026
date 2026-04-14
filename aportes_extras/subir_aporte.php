<?php
//archivo: subir_aporte.php

//DEBE IR OBLIGATORIAMENTE EN TODOS LOS ARCHIVOS

session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require '../include/conexion.php';
require '../include/seguridad.php';
require '../include/get_assigned_courses.php';

$alumno_id = $_SESSION['alumno_id'] ?? null; // Usar el alumno seleccionado en la sesi贸n
$apoderado_id = $_SESSION['usuario_id'] ?? null;
$colegio_id = $_SESSION['colegio_id'] ?? null;
$rol = $_SESSION['rol'];
$usuario_id = $_SESSION['usuario_id'] ?? null;
// Obtener la fecha actual
$fecha_actual = date("Y-m-d");
// Obtener el día y mes actual
$dia_mes_actual = date("m-d");

//CIERRE DE DEBE IR OBLIGATORIAMENTE EN TODOS LOS ARCHIVOS

// Verificar si el usuario está autenticado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php");
    exit;
}

$alumno_id = $_GET['alumno_id']; // Usar el alumno seleccionado en la sesión


// Construir la consulta base para aportes extras
$sql_base = "
    SELECT ae.*, a.nombre AS alumno_nombre
    FROM aportes ae
    JOIN students a ON ae.alumno_id = $alumno_id
";


// Determinar el rol del usuario
$rol = $_SESSION['rol'];
$usuario_id = $_SESSION['usuario_id'];

// Consultar los datos del estudiante
$sql_student = "
    SELECT 
        s.id AS student_id, 
        s.nombre AS student_name, 
        c.nombre AS course,
         c.id AS id_curso,
        col.nombre AS school_name, 
        col.logo_colegio AS school_logo
    FROM students s
    JOIN colegios col ON s.colegio_id = col.id
    JOIN cursos c ON s.curso_id = c.id
    JOIN alumno_apoderado aa ON s.id = aa.alumno_id
    WHERE aa.alumno_id = ?
    LIMIT 1
";
$stmt_student = $conn->prepare($sql_student);
$stmt_student->bind_param("i", $alumno_id);
$stmt_student->execute();
$result_student = $stmt_student->get_result();

// Verificar y asignar los datos del alumno
if ($result_student->num_rows > 0) {
    $alumno = $result_student->fetch_assoc();
} else {
    $alumno = [
        'student_id' => 'N/A',
        'student_name' => 'No disponible',
        'course' => 'No disponible',
        'id_curso' => 'No disponible',
        'school_name' => 'No disponible',
        'school_logo' => 'https://cdn-icons-png.flaticon.com/512/1930/1930026.png', // Imagen por defecto
    ];
}

// Inicializar variables
$id = isset($_GET['id']) ? $_GET['id'] : null;
$cantidad = "";
$motivo = "";
$fecha = "";
$numero_comprobante = "";
$archivo_comprobante = "";

// Si se está editando un aporte, cargar los datos existentes basado en el alumno
if ($id) {
    $stmt = $conn->prepare("
        SELECT * 
        FROM aportes 
        WHERE id = ? AND alumno_id = ? AND estado = 'pendiente'
    ");
    $stmt->bind_param("ii", $id, $alumno['student_id']);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        die("No tienes permiso para editar este aporte o el aporte ya fue aprobado/rechazado.");
    }

    $aporte = $result->fetch_assoc();
    $cantidad = $aporte['cantidad'];
    $motivo = $aporte['motivo'];
    $fecha = $aporte['fecha'];
    $numero_comprobante = $aporte['numero_comprobante'];
    $archivo_comprobante = $aporte['archivo_comprobante'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $id ? 'Editar Aporte' : 'Nuevo Aporte' ?></title>
     <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
    <style>
    body { display: flex; }
    .sidebar {
      width: 250px;
      min-height: 100vh;
      background-color: #f8f9fa;
      padding: 20px;
      border-right: 1px solid #dee2e6;
    }
   
    .card-img-overlay {
      background: linear-gradient(0deg, rgba(0, 0, 0, 0.8), rgba(0, 0, 0, 0.2));
      color: white;
      display: flex;
      align-items: flex-end;
      justify-content: center;
    }
    .card_box {
      max-width: 300px;
      height: 300px;
    }
     /* Footer estilizado */
        footer {
            background-color: #f8f9fa;
            padding: 10px 20px;
            text-align: center;
        }
         /* El contenido ocupa todo el espacio disponible menos el footer */
        .main {
            flex: 1;
             padding: 30px;
        }
        
        .pagination li {
            margin: 0 5px;
        }
        .card-summary {
            max-width: 300px;
        }
        
        .card-summary {
            max-width: 240px; /* Reducir el tamaño de las tarjetas */
            margin-right: 15px; /* Añadir separación horizontal */
            border: 1px;
            border-radius: 0.75rem;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        .card-summary .card-body {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-size: 1rem; /* Reducir el tamaño del texto */
            font-weight: bold;
            padding: 15px; /* Reducir el padding */
        }
        .card-summary.mes .card-body {
            background-color: #d4edda;
            color: #155724;
        }
        .card-summary.anual .card-body {
            background-color: #cce5ff;
            color: #004085;
        }
        .card-summary.pendientes .card-body {
            background-color: #fff3cd;
            color: #856404;
        }
        .card-summary .icon {
            font-size: 2rem; /* Reducir el tamaño del ícono */
            margin-bottom: 10px;
        }
        .card-summary.mes .icon {
            color: #28a745;
        }
        .card-summary.anual .icon {
            color: #007bff;
        }
        .card-summary.pendientes .icon {
            color: #ffc107;
        }
        .cards-container {
            display: flex;
            justify-content: center; /* Centrar horizontalmente las tarjetas */
            gap: 15px; /* Espaciado entre tarjetas */
            flex-wrap: wrap; /* Permitir que las tarjetas salten de línea en pantallas pequeñas */
        }
       .chart-container {
            width: 100%;
            max-width: 100%; /* Ancho completo */
            height: 180px; /* Altura angosta */
            margin-top: 15px;
            margin-bottom: 30px; /* Espacio adicional debajo del gráfico */
            padding: 15px; /* Espaciado interno */
            border: 1px solid #dee2e6; /* Borde gris claro */
            border-radius: 0.25rem; /* Bordes redondeados */
            background-color: #f8f9fa; /* Fondo claro */
        }
         
    
  </style>
</head>
<body>
       

<!-- SIDERBAR -->    
            <?php include '../include/sidebar.php'; ?>
<!-- CIERRA SIDEBAR -->

 
    
<div class="main">
<!-- TOPBAR -->  
    <?php 
        // Consultar los datos del estudiante
        $sql_student = "
            SELECT 
                s.id AS student_id, 
                s.nombre AS student_name, 
                s.primer_apellido AS primero_apellido_alumno,
                s.segundo_apellido AS segundo_apellido_alumno,
                c.nombre AS course,
                s.curso_id AS course_id,
                col.nombre AS school_name, 
                col.logo_colegio AS school_logo
            FROM students s
            JOIN colegios col ON s.colegio_id = col.id
            JOIN cursos c ON s.curso_id = c.id
            JOIN alumno_apoderado aa ON s.id = aa.alumno_id
            WHERE aa.alumno_id = ?
            LIMIT 1
        ";
        $stmt_student = $conn->prepare($sql_student);
        $stmt_student->bind_param("i", $alumno_id);
        $stmt_student->execute();
        $result_student = $stmt_student->get_result();
        
        // Verificar y asignar los datos del alumno
        if ($result_student->num_rows > 0) {
            $alumno = $result_student->fetch_assoc();
        } else {
            $alumno = [
                'student_id' => 'N/A',
                'student_name' => 'No disponible',
                'primero_apellido_alumno' => 'No disponible',
                'segundo_apellido_alumno' => 'No disponible',
                'course' => 'No disponible',
                'course_id' => 'No disponible',
                'school_name' => 'No disponible',
                'school_logo' => 'https://cdn-icons-png.flaticon.com/512/1930/1930026.png', // Imagen por defecto
            ];
        }
        
        $cursos = get_assigned_courses($conn, $apoderado_id, $rol);
        $curso_list = implode(",", $cursos);
    
    ?>
<div class="card bg-light shadow-sm mb-4 p-3 d-flex flex-row">
        <div class="d-flex align-items-center">
            <div class="me-3">
              <img 
                src="../<?= !empty($alumno['school_logo']) ? $alumno['school_logo'] : 'https://cdn-icons-png.flaticon.com/512/1930/1930026.png' ?>" 
                alt="Logo Colegio" 
                class="rounded-circle" 
                style="width: 60px; height: 60px; object-fit: cover;">
            </div>
            <div>
                
                <?php
                // Obtener lista de alumnos asociados al apoderado
                $stmt_alumnos = $conn->prepare("
                  SELECT 
                      s.id AS alumno_id,
                      s.nombre AS alumno,
                      s.curso_id AS curso_id,
                      s.primer_apellido AS alumno_apellido1,
                      s.segundo_apellido AS alumno_apellido2
                  FROM students s
                  JOIN alumno_apoderado aa ON aa.alumno_id = s.id
                  WHERE aa.apoderado_id = ?
                ");
                $stmt_alumnos->bind_param("i", $apoderado_id);
                $stmt_alumnos->execute();
                $alumnos = $stmt_alumnos->get_result()->fetch_all(MYSQLI_ASSOC);
                
                ?>
              <h4 class="mb-1">👋 Bienvenido, <span class="text-primary"><?= htmlspecialchars($_SESSION['nombre'] ?? 'Usuario') ?></span></h4>
              
                
            
            
              <?php
            // Verificar y asignar valores predeterminados
            $alumno_nombre = isset($alumno['student_name']) ? htmlspecialchars($alumno['student_name'], ENT_QUOTES, 'UTF-8') : 'No disponible';
            $alumno_apellido1 = isset($alumno['primero_apellido_alumno']) ? htmlspecialchars($alumno['primero_apellido_alumno'], ENT_QUOTES, 'UTF-8') : 'No disponible';
            $alumno_apellido2 = isset($alumno['segundo_apellido_alumno']) ? htmlspecialchars($alumno['segundo_apellido_alumno'], ENT_QUOTES, 'UTF-8') : 'No disponible';
            $curso_nombre = isset($alumno['course']) ? htmlspecialchars($alumno['course'], ENT_QUOTES, 'UTF-8') : 'No asignado';
            $colegio_nombre = isset($alumno['school_name']) ? htmlspecialchars($alumno['school_name'], ENT_QUOTES, 'UTF-8') : 'No especificado';
            ?>
            
            <p class="text-muted mb-0">
                Alumno: <strong><?= $alumno_nombre.' '.$alumno_apellido1.' '.$alumno_apellido2 ?></strong>
                <?php if (count($alumnos) > 1): ?>
                    <a href="#" class="text-primary ms-2" data-bs-toggle="modal" data-bs-target="#seleccionarAlumnoModal">
                        Cambiar Alumno
                    </a>
                <?php endif; ?>
                <br>
                Curso: <strong><?= $curso_nombre ?></strong> | 
                Colegio: <strong><?= $colegio_nombre ?></strong>
            </p>
            </div> 
      </div>
                
         
            <!-- Modal para cambiar de alumno -->
    <div class="modal fade" id="seleccionarAlumnoModal" tabindex="-1" aria-labelledby="seleccionarAlumnoModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="seleccionarAlumnoModalLabel">Seleccionar Alumno</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="seleccionarAlumnoForm" method="POST" action="../seleccionar_alumno.php">
                        <?php foreach ($alumnos as $alumno_item): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="alumno_id" id="alumno-<?= $alumno_item['alumno_id'] ?>" value="<?= $alumno_item['alumno_id'] ?>" <?= ($alumno_item['alumno_id'] == $alumno_id) ? 'checked' : '' ?> required>
                                <label class="form-check-label" for="alumno-<?= $alumno_item['alumno_id'] ?>">
                                    <?= htmlspecialchars($alumno_item['alumno']) ?> <?= htmlspecialchars($alumno_item['alumno_apellido1']) ?> <?= htmlspecialchars($alumno_item['alumno_apellido2']) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                        <button type="submit" class="btn btn-primary mt-3">Continuar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    </div>
    
    
    <!-- SLIDER DE NOTICIAS --> 
    
    <style>
          /* Contenedor principal de la barra de noticias */
        .news-bar-container {
          width: 100%;
          overflow: hidden;
          background-color: #f8f9fa;
          border: 1px solid #dee2e6;
          padding: 10px 0;
          position: relative;
          box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        /* Barra de noticias que se desplaza */
        .news-bar {
          display: flex;
          gap: 50px; /* Espaciado entre noticias */
          animation: scroll-left 15s linear infinite; /* Animaci璐竛 de desplazamiento */
          white-space: nowrap;
        }
        
        /* Estilo de cada noticia */
        .news-item {
          display: inline-block;
          font-size: 1rem;
          color: #212529;
          font-weight: bold;
          cursor: pointer;
        }
        
        /* Animaci璐竛: desplazamiento de derecha a izquierda */
        @keyframes scroll-left {
          from {
            transform: translateX(100%);
          }
          to {
            transform: translateX(-100%);
          }
        }
        
        /* Pausar animaci璐竛 al pasar el mouse */
        .news-bar:hover {
          animation-play-state: paused;
        }
        
        .empresa-card {
          display: flex;
          flex-direction: row;
          align-items: center;
          gap: 20px;
          border: 1px solid #e0e0e0;
          margin-bottom: 20px;
          height: 150px; /* Altura fija para las tarjetas */
        }
        
        .empresa-image {
          flex: 1; /* Ocupa la mitad del contenedor */
          height: 100%; /* Asegura que el contenedor de la imagen llene la tarjeta */
          overflow: hidden; /* Oculta cualquier parte de la imagen que sobresalga */
        }
        
        .empresa-image img {
          width: 100%; /* La imagen llena el ancho del contenedor */
          height: 100%; /* La imagen llena el alto del contenedor */
          object-fit: cover; /* Recorta la imagen para que llene el espacio sin distorsión */
        }
        
        .empresa-info {
          flex: 1; /* Ocupa la mitad del contenedor */
          display: flex;
          flex-direction: column;
          justify-content: center; /* Centra verticalmente el texto */
        }
        
    </style>
        <div class="news-bar-container">
          <div class="news-bar">
            <?php 
            // Consulta para obtener las evaluaciones con descripci贸n corta y completa
            $sql_evaluaciones = "
                SELECT titulo, tipo, fecha, descip_corta, descripcion 
                FROM eventos 
                WHERE tipo = ? AND curso_id = ? AND fecha >= CURDATE()
                ORDER BY fecha ASC 
                LIMIT 5
            ";
        
            // Preparar la consulta
            $stmt = $conn->prepare($sql_evaluaciones);
            $tipo = 'evaluacion';
            $curso_id = $alumno['course_id'] ?? null; // Validar si $curso_id est谩 disponible
        
            if ($curso_id) {
                // Enlazar par谩metros y ejecutar consulta
                $stmt->bind_param("si", $tipo, $curso_id);
                $stmt->execute();
                $result_evaluaciones = $stmt->get_result();
        
                // Mostrar resultados si los hay
                if ($result_evaluaciones && $result_evaluaciones->num_rows > 0):
                    while ($evaluacion = $result_evaluaciones->fetch_assoc()): ?>
                      <span 
                        class="news-item" 
                        data-titulo="<?= htmlspecialchars($evaluacion['titulo']) ?>" 
                        data-descip_corta="<?= htmlspecialchars($evaluacion['descip_corta']) ?>" 
                        data-fecha="<?= date('d-m-Y', strtotime($evaluacion['fecha'])) ?>" 
                        data-descripcion="<?= htmlspecialchars($evaluacion['descripcion']) ?>">
                        <strong><?= htmlspecialchars($evaluacion['titulo']) ?></strong>: 
                        <?= htmlspecialchars($evaluacion['descip_corta']) ?>
                      </span> ||
                    <?php endwhile;
                else: ?>
                  <span class="news-item">No hay evaluaciones programadas pr贸ximamente.</span>
                <?php endif;
        
            } else {
                // Manejar caso en que $curso_id no est茅 definido
                echo '<span class="news-item">Error: No se ha definido un curso v谩lido.</span>';
            }
            ?>
          </div>
        </div>
        
        <!-- Modal para mostrar la descripci璐竛 completa -->
        <div class="modal fade" id="newsModal" tabindex="-1" aria-labelledby="newsModalLabel" aria-hidden="true">
          <div class="modal-dialog">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="newsModalLabel">T閾唗ulo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                    <h5><strong><span id="newsModaldescip_corta"></span></strong></h5>
                    <p><strong>Fecha:</strong> <span id="newsModalFecha"></span></p>
                    <p id="newsModalDescripcion"></p>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
              </div>
            </div>
          </div>
        </div>
        
       
        
        <script>
        // Manejar clic en una noticia
        document.querySelectorAll('.news-item').forEach(item => {
          item.addEventListener('click', function() {
            const titulo = this.getAttribute('data-titulo');
            const descip_corta = this.getAttribute('data-descip_corta');
            const fecha = this.getAttribute('data-fecha');
            const descripcion = this.getAttribute('data-descripcion');
        
            // Rellenar el modal con los datos de la noticia
            document.getElementById('newsModalLabel').innerText = titulo;
            document.getElementById('newsModaldescip_corta').innerText = descip_corta;
            document.getElementById('newsModalFecha').innerText = fecha;
            document.getElementById('newsModalDescripcion').innerText = descripcion;
        
            // Mostrar el modal
            const modal = new bootstrap.Modal(document.getElementById('newsModal'));
            modal.show();
          });
        });
        </script>
<!-- CIERRA TOPBAR -->

        
        <div class="container mt-4">   
            <h1 class="mb-4"><?= $id ? 'Editar Aporte' : 'Nuevo Aporte' ?></h1>
            <form action="procesar_aportes.php?alumno_id=<?php echo htmlspecialchars($alumno_id, ENT_QUOTES, 'UTF-8'); ?>" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="<?= $id ? 'editar' : 'subir' ?>">
                <?php if ($id): ?>
                    <input type="hidden" name="id" value="<?= $id ?>">
                <?php endif; ?>
                <div class="mb-3">
                    <label for="cantidad" class="form-label">Cantidad:</label>
                    <input type="text" class="form-control" id="cantidad" name="cantidad"  value="<?= $cantidad ?>" required>
                    
                </div>
                
<!-- Da el formato de catindad CLP -->                
                <script>
                    document.getElementById("cantidad").addEventListener("input", function (e) {
                        let input = e.target.value.replace(/\D/g, ""); // Eliminar cualquier carácter que no sea un número
                        input = new Intl.NumberFormat("es-CL", {
                            style: "currency",
                            currency: "CLP",
                            minimumFractionDigits: 0
                        }).format(input); // Aplicar formato CLP
                        e.target.value = input;
                    });
                </script>
                <div class="mb-3">
                    <label for="motivo" class="form-label">Motivo:</label>
                    <input type="text" class="form-control" id="motivo" name="motivo" value="<?= $motivo ?>" required>
                </div>
                <div class="mb-3">
                    <label for="fecha" class="form-label">Fecha:</label>
                    <input type="date" class="form-control" id="fecha" name="fecha" value="<?= $fecha ?>" required>
                </div>
                <div class="mb-3">
                    <label for="numero_comprobante" class="form-label">Número de Comprobante:</label>
                    <input type="text" class="form-control" id="numero_comprobante" name="numero_comprobante" value="<?= $numero_comprobante ?>" required>
                </div>
                <div class="mb-3">
                    <label for="archivo_comprobante" class="form-label">Archivo Comprobante:</label>
                    <?php if ($archivo_comprobante): ?>
                        <p>Archivo actual: <a href="../uploads/<?= $archivo_comprobante ?>" target="_blank"><?= $archivo_comprobante ?></a></p>
                    <?php endif; ?>
                    <input type="file" class="form-control" id="archivo_comprobante" name="archivo_comprobante" accept=".pdf,.jpg,.png" <?= $id ? '' : 'required' ?>>
                </div>
                <button type="submit" class="btn btn-primary"><?= $id ? 'Guardar Cambios' : 'Subir Aporte' ?></button>
            </form>
        </div>
        <footer>
            <?php include '../include/footer.php'; ?>
        </footer>
</div>
</body>
</html>