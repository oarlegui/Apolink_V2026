<?php
//archivo: aportes_extras.php


//DEBE IR OBLIGATORIAMENTE EN TODOS LOS ARCHIVOS

session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require '../include/conexion.php';
require '../include/seguridad.php';
require '../include/get_assigned_courses.php';


$apoderado_id = $_SESSION['usuario_id'];
$colegio_id = $_SESSION['colegio_id'];
$rol = $_SESSION['rol'];
$usuario_id = $_SESSION['usuario_id'];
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

$alumno_id = isset($_GET['alumno_id']) ? intval($_GET['alumno_id']) : null; // Usar el alumno seleccionado en la sesión

// Construir la consulta base para aportes extras
$sql_base = "
    SELECT ae.*, a.nombre AS alumno_nombre
    FROM aportes ae
    JOIN students a ON ae.alumno_id = a.id
";


// Configurar el idioma para que los meses aparezcan en español
setlocale(LC_TIME, 'es_ES.UTF-8');

// Crear una instancia de IntlDateFormatter para manejar los meses en español
$formatter = new IntlDateFormatter('es_ES', IntlDateFormatter::FULL, IntlDateFormatter::NONE);
$formatter->setPattern('d \'de\' MMMM \'de\' yyyy');


// Configurar el idioma para fechas en español
$formatter = new IntlDateFormatter('es_ES', IntlDateFormatter::FULL, IntlDateFormatter::NONE);
$formatter->setPattern('MMMM'); // Solo mostrar el nombre del mes

// Obtener el mes actual
$mesActual = $formatter->format(new DateTime());

// Obtener el año actual
$anioActual = date("Y");

// Leer los valores de los filtros del formulario
$fecha_inicio = $_GET['fecha_inicio'] ?? null; // Fecha inicial del rango
$fecha_fin = $_GET['fecha_fin'] ?? null; // Fecha final del rango
$descripcion = $_GET['descripcion'] ?? null; // Descripción para filtrar


// Consulta SQL para obtener los aportes

$query = "
    SELECT 
        s.id AS alumno_id,
        s.nombre AS alumno,
        IFNULL(SUM(CASE WHEN MONTH(a.fecha) = MONTH(CURDATE()) AND YEAR(a.fecha) = YEAR(CURDATE()) THEN a.cantidad ELSE 0 END), 0) AS aporte_mensual,
        IFNULL(SUM(CASE WHEN YEAR(a.fecha) = YEAR(CURDATE()) THEN a.cantidad ELSE 0 END), 0) AS aporte_anual
    FROM students s
    LEFT JOIN aportes a ON s.id = a.alumno_id AND a.estado = 'aprobado'
    WHERE s.id = ?
    GROUP BY s.id
";


$stmt = $conn->prepare($query);
if (!$stmt) {
    die("Error en la preparación de la consulta: " . $conn->error);
}

$stmt->bind_param("i", $alumno_id);
$stmt->execute();
$result = $stmt->get_result();

$data = $result->fetch_all(MYSQLI_ASSOC); // Obtener los resultados como un arreglo asociativo

// Validar si hay datos
if (empty($data)) {
    echo "Estimado Usuario, aún no tiene un alumno asignado a tu ID: " . $apoderado_id;
    exit;
}


// Agregar filtros de fecha y descripción
$conditions = [];
$parameters = [];
$types = '';

// Condición para apoderado
if ($rol === 'apoderado') {
    $parameters[] = $usuario_id;
    $types .= 'i';
}

// Condición para rango de fechas
if (!empty($fecha_inicio) && !empty($fecha_fin)) {
    $conditions[] = "ae.fecha BETWEEN ? AND ?";
    $parameters[] = $fecha_inicio;
    $parameters[] = $fecha_fin;
    
    $types .= 'ss'; // Dos strings para las fechas
}

// Condición para descripción
if (!empty($descripcion)) {
    $conditions[] = "ae.motivo LIKE ?";
    $parameters[] = '%' . $descripcion . '%';
    $types .= 's'; // Un string para la descripción
}

// Unir las condiciones a la consulta base
if (!empty($conditions)) {
    $sql_base .= " WHERE " . implode(' AND ', $conditions);
}



// Obtener la página actual y el límite de registros por página
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1; // Página actual
$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 10; // Resultados por página
$offset = ($page - 1) * $limit; // Calcular el desplazamiento

// Agregar paginación
$sql_base .= " LIMIT ? OFFSET ?";
$parameters[] = $limit;
$parameters[] = $offset;
$types .= 'ii'; // Dos enteros para paginación



// Total de registros para la paginación
if ($rol === 'apoderado') {
    $stmt_total = $conn->prepare("
       SELECT COUNT(*) AS total 
    FROM aportes ae
    JOIN students a ON ae.alumno_id = a.id
    WHERE ae.alumno_id = ?
    ");
    $stmt_total->bind_param("i", $alumno_id);
} else {
    $stmt_total = $conn->prepare("SELECT COUNT(*) AS total FROM aportes");
}


// Ejecutar la consulta para obtener el total de registros
$stmt_total->execute();
$result_total = $stmt_total->get_result();
$total_records = $result_total->fetch_assoc()['total'] ?? 0; // Aseguramos que sea 0 si no hay registros

// Validar que $limit tenga un valor válido
$limit = isset($limit) && $limit > 0 ? $limit : 10; // Por defecto, 10 registros por página

// Calcular el número total de páginas
$total_pages = ($total_records > 0) ? ceil($total_records / $limit) : 1; // Al menos una página

// Consultar los aportes extras con paginación
if ($rol === 'apoderado') {
    $sql_aportes = "
        SELECT ae.id, ae.cantidad, ae.motivo, ae.fecha, ae.estado, a.nombre AS alumno_nombre 
        FROM aportes ae
        JOIN students a ON ae.alumno_id = a.id
        WHERE ae.alumno_id = ?
        GROUP BY ae.id, ae.cantidad, ae.motivo, ae.fecha, ae.estado, a.nombre
        LIMIT ? OFFSET ?
    ";
    $stmt_aportes = $conn->prepare($sql_aportes);
    // Vincular los parámetros para apoderado
    $stmt_aportes->bind_param("iii", $alumno_id, $limit, $offset);
    
} else {
    $sql_aportes = "
        SELECT ae.*, a.nombre AS alumno_nombre 
        FROM aportes ae
        JOIN students a ON ae.alumno_id = $alumno_id
        LIMIT ? OFFSET ?
    ";
    $stmt_aportes = $conn->prepare($sql_aportes);
    // Vincular los parámetros para otros roles
    $stmt_aportes->bind_param("ii", $limit, $offset);
}

// Ejecutar la consulta de aportes extras
if ($stmt_aportes->execute()) {
    $result = $stmt_aportes->get_result();
} else {
    $result = null; // Si falla, inicializamos $result como null
    echo '<p>Error al ejecutar la consulta de aportes extras: ' . $stmt_aportes->error . '</p>';
}
// Calcular totales (mensual, anual y pendientes)
$current_month = date('Y-m');
$current_year = date('Y');

$stmt_month = $conn->prepare("
    SELECT SUM(cantidad) AS total_mes 
    FROM aportes 
    WHERE DATE_FORMAT(fecha, '%Y-%m') = ?
");
$stmt_month->bind_param("s", $current_month);
$stmt_month->execute();
$total_mes = $stmt_month->get_result()->fetch_assoc()['total_mes'] ?? 0;

$stmt_year = $conn->prepare("
    SELECT SUM(cantidad) AS total_anual 
    FROM aportes 
    WHERE YEAR(fecha) = ?
");
$stmt_year->bind_param("s", $current_year);
$stmt_year->execute();
$total_anual = $stmt_year->get_result()->fetch_assoc()['total_anual'] ?? 0;

$stmt_pending = $conn->prepare("
    SELECT SUM(cantidad) AS total_pendientes 
    FROM aportes 
    WHERE estado = 'pendiente'
");
$stmt_pending->execute();
$total_pendientes = $stmt_pending->get_result()->fetch_assoc()['total_pendientes'] ?? 0;

// Calcular los aportes mensuales del alumno
if ($rol === 'apoderado') {
    $stmt_mensual = $conn->prepare("
        SELECT DATE_FORMAT(fecha, '%Y-%m') AS mes, SUM(cantidad) AS total
        FROM aportes
        JOIN alumno_apoderado aa ON aportes.alumno_id = $alumno_id
        WHERE aa.alumno_id = ?
        GROUP BY mes
        ORDER BY mes ASC
    ");
    $stmt_mensual->bind_param("i", $usuario_id);
} else {
    $stmt_mensual = $conn->prepare("
        SELECT DATE_FORMAT(fecha, '%Y-%m') AS mes, SUM(cantidad) AS total
        FROM aportes
        GROUP BY mes
        ORDER BY mes ASC
    ");
}

$stmt_mensual->execute();
$result_mensual = $stmt_mensual->get_result();

$aportes_por_mes = [];
while ($row_mensual = $result_mensual->fetch_assoc()) {
    $aportes_por_mes[$row_mensual['mes']] = $row_mensual['total'];
}


?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aportes Extras - Apolink</title>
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

       <!-- Gráfico -->
    <div class="chart-container">
        <canvas id="aportesChart"></canvas>
    </div>

    <!-- </div>-->

        
        <?php if ($rol === 'apoderado'): ?>
            <a href="subir_aporte.php?alumno_id=<?php echo $alumno_id ?>" class="btn btn-primary mb-3">Subir Nuevo Aporte</a>
        <?php endif; ?>
        
        <!-- Formulario de Filtros -->
    <form method="GET" class="row g-3 mb-4">
        <div class="col-md-3">
            <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
            <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control" value="<?= htmlspecialchars($fecha_inicio ?? '') ?>">
        </div>
        <div class="col-md-3">
            <label for="fecha_fin" class="form-label">Fecha Fin</label>
            <input type="date" id="fecha_fin" name="fecha_fin" class="form-control" value="<?= htmlspecialchars($fecha_fin ?? '') ?>">
        </div>
        <div class="col-md-4">
            <label for="descripcion" class="form-label">Descripción</label>
            <input type="text" id="descripcion" name="descripcion" class="form-control" placeholder="Buscar descripción..." value="<?= htmlspecialchars($descripcion ?? '') ?>">
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
        </div>
        
    </form> 
        <table class="table table-bordered">
            <thead>
                <tr>
                  <!-- <th>#</th >-->
                    <th>Cantidad</th>
                    <th>Motivo</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                    <th>Ver</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                 <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                       <!--  <td><?= $row['id'] ?></td> -->
                        <td>$<?=  number_format($row['cantidad'], 0, ',', '.')?>.-</td>
                        
                         <?php if ($rol === 'apoderado' && $row['estado'] === 'aprobado'): 
                            
                            $estado = '<span class="badge bg-success">APROBADO</span>';
                           
                        elseif ($row['estado'] === 'pendiente'):
                             
                             $estado = '<span class="badge bg-info">PENDIENTE (Acción Tesorero)</span>';
                             
                        elseif ($row['estado'] === 'rechazado'):
                                
                             $estado='   <span class="badge bg-danger">RECHAZADO </span>' ?>

                             
                             <?php endif; ?>
                       
                        <td><?= $row['motivo'] ?></td>
                       <td><?= $formatter->format(new DateTime($row['fecha'])) ?></td> <!-- Fecha con el mes en español -->
                        <td style="width: 50px;"><?= $estado; ?></td>
                        <td align="center">
                            <?php if (!empty($row['archivo_comprobante'])): ?>
                            <a href="../uploads/<?= htmlspecialchars($row['archivo_comprobante']) ?>" target="_blank" title="Comprobante de Deposito para Descargar">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-file-earmark-pdf-fill" viewBox="0 0 16 16">
                                    <path d="M5.523 12.424q.21-.124.459-.238a8 8 0 0 1-.45.606c-.28.337-.498.516-.635.572l-.035.012a.3.3 0 0 1-.026-.044c-.056-.11-.054-.216.04-.36.106-.165.319-.354.647-.548m2.455-1.647q-.178.037-.356.078a21 21 0 0 0 .5-1.05 12 12 0 0 0 .51.858q-.326.048-.654.114m2.525.939a4 4 0 0 1-.435-.41q.344.007.612.054c.317.057.466.147.518.209a.1.1 0 0 1 .026.064.44.44 0 0 1-.06.2.3.3 0 0 1-.094.124.1.1 0 0 1-.069.015c-.09-.003-.258-.066-.498-.256M8.278 6.97c-.04.244-.108.524-.2.829a5 5 0 0 1-.089-.346c-.076-.353-.087-.63-.046-.822.038-.177.11-.248.196-.283a.5.5 0 0 1 .145-.04c.013.03.028.092.032.198q.008.183-.038.465z"/>
                                    <path fill-rule="evenodd" d="M4 0h5.293A1 1 0 0 1 10 .293L13.707 4a1 1 0 0 1 .293.707V14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V2a2 2 0 0 1 2-2m5.5 1.5v2a1 1 0 0 0 1 1h2zM4.165 13.668c.09.18.23.343.438.419.207.075.412.04.58-.03.318-.13.635-.436.926-.786.333-.401.683-.927 1.021-1.51a11.7 11.7 0 0 1 1.997-.406c.3.383.61.713.91.95.28.22.603.403.934.417a.86.86 0 0 0 .51-.138c.155-.101.27-.247.354-.416.09-.181.145-.37.138-.563a.84.84 0 0 0-.2-.518c-.226-.27-.596-.4-.96-.465a5.8 5.8 0 0 0-1.335-.05 11 11 0 0 1-.98-1.686c.25-.66.437-1.284.52-1.794.036-.218.055-.426.048-.614a1.24 1.24 0 0 0-.127-.538.7.7 0 0 0-.477-.365c-.202-.043-.41 0-.601.077-.377.15-.576.47-.651.823-.073.34-.04.736.046 1.136.088.406.238.848.43 1.295a20 20 0 0 1-1.062 2.227 7.7 7.7 0 0 0-1.482.645c-.37.22-.699.48-.897.787-.21.326-.275.714-.08 1.103"/>
                                </svg>
                            </a>
                        <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($rol === 'apoderado' && $row['estado'] === 'pendiente'): ?>
                                <a href="subir_aporte.php?id=<?= $row['id']; ?>&alumno_id=<? echo $alumno_id; ?>" class="btn btn-warning btn-sm">Editar</a>
                                <a href="procesar_aporte.php?accion=eliminar&id=<?= $row['id'] ?>&alumno_id=<? echo  $alumno_id; ?>" class="btn btn-danger btn-sm" onclick="return confirm('¿Estás seguro de eliminar este aporte?');">Eliminar</a>
                            <?php elseif ($rol === 'tesorero'): ?>
                                <a href="procesar_aporte.php?accion=aprobar&id=<?= $row['id'] ?>&alumno_id=<? echo $alumno_id; ?>" class="btn btn-success btn-sm">Aprobar</a>
                                <a href="procesar_aporte.php?accion=rechazar&id=<?= $row['id'] ?>&alumno_id=<? echo $alumno_id; ?>" class="btn btn-danger btn-sm">Rechazar</a>
                                
                                <?php elseif ($row['estado'] === 'aprobado'): ?>
                                <span class="badge bg-success">PAGO ACEPTADO 🔒</span>
                                
                                <?php elseif ($row['estado'] === 'rechazado'): ?>
                                
                                <span class="badge bg-danger"> ⛔</span>
                            <?php endif; ?>
                            
                        </td>
                    </tr>
                <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7">No se encontraron aportes extras.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        <!-- Paginación -->
            <nav>
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&limit=<?= $limit ?>&alumno_id=<?= $alumno_id ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
   

<footer>
<?php include '../include/footer.php'; ?>
</footer>
</div>
<script>
    // Datos para el gráfico desde PHP </div>
    const aportesPorMes = <?= json_encode($aportes_por_mes) ?>;

    // Extraer etiquetas (meses) y datos (totales)
    const labels = Object.keys(aportesPorMes); // Ejemplo: ["01-2025", "02-2025", "03-2025"]
    const data = Object.values(aportesPorMes); // Ejemplo: [1000, 1500, 2000]

    // Configuración del gráfico
    const ctx = document.getElementById('aportesChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels.map(label => {
                // Convertir formato YYYY-MM a MM-YYYY
                const [year, month] = label.split('-');
                return `${month}-${year}`;
            }),
            datasets: [{
                label: 'Aportes Mensuales',
                data: data,
                backgroundColor: 'rgba(40, 167, 69, 0.6)', // Verde
                borderColor: 'rgba(40, 167, 69, 1)', // Verde oscuro
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false, // Permitir que sea angosto
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Monto ($)'
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Mes'
                    }
                }
            }
        }
    });
</script>

</body>
</html>