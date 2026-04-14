<?php
// archivo: add_pago.php
// Formulario para registrar nuevos pagos. Solo accesible para admin, tesorero y apoderado.

//DEBE IR OBLIGATORIAMENTE EN TODOS LOS ARCHIVOS

session_start();
ini_set('display_errors', 1); 
error_reporting(E_ALL); 

require '../include/conexion.php';
require '../include/seguridad.php';
require '../include/get_assigned_courses.php';
require '../include/log_auditoria.php';

$alumno_id = $_SESSION['alumno_id']; // Usar el alumno seleccionado en la sesión
$apoderado_id = $_SESSION['usuario_id'];
$colegio_id = $_SESSION['colegio_id'];
$rol = $_SESSION['rol'];
$usuario_id = $_SESSION['usuario_id'];
// Obtener la fecha actual
$fecha_actual = date("Y-m-d");
// Obtener el d��a y mes actual
$dia_mes_actual = date("m-d");


header('Content-Type: text/html; charset=UTF-8');

//CIERRE DE DEBE IR OBLIGATORIAMENTE EN TODOS LOS ARCHIVOS

require_login();

if (!in_array($rol, ['admin', 'tesorero', 'apoderado'])) {
    // Mostrar el mensaje con Bootstrap, un ícono de alarma, y el logo de Apolink
    echo '
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Acceso Denegado</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <script>
            // Redirigir al index después de 3 segundos
            setTimeout(function() {
                window.location.href = "../index.php";
            }, 3000);
        </script>
        <style>
            .alert-container {
                text-align: center;
                margin-top: 10%;
            }
           .apolink-logo {
                max-width: 150px;
                margin: 0 auto 20px;
                display: block;
            }
        </style>
    </head>
    <body>
        <div class="alert-container">
            <!-- Logo de Apolink -->
            <img src="https://www.arlegui-it.cl/sistema-gestion-curso/includes/assets/images/logo_white.png" alt="Apolink Logo" class="apolink-logo">
            
            <!-- Aviso de Alarma -->
            <div class="alert alert-danger d-inline-block" role="alert" style="max-width: 400px;">
                <h4 class="alert-heading">
                    <i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Acceso Denegado
                </h4>
                <p>No tienes permiso para acceder a esta página.</p>
                <hr>
                <p class="mb-0">Serás redirigido al inicio en 3 segundos...</p>
            </div>
        </div>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/js/all.min.js"></script>
    </body>
    </html>';
    exit;
}


// Verificar si el alumno est�� definido en la URL (para apoderados)
if ($rol === 'apoderado' && !isset($_GET['alumno_id'])) {
    die("No se ha especificado el alumno.");
}

// Obtener el alumno actual seg��n el contexto
$alumno_id_actual = $_GET['alumno_id'] ?? null;
$alumnos = []; // Lista de alumnos (solo usaremos uno para el apoderado)

if ($rol === 'apoderado') {
    // Verificar que el alumno pertenece al apoderado
    $query = "SELECT s.id, s.nombre, c.nombre AS curso, col.nombre AS colegio
              FROM students s
              JOIN cursos c ON s.curso_id = c.id
              JOIN colegios col ON c.colegio_id = col.id
              JOIN alumno_apoderado aa ON s.id = aa.alumno_id
              WHERE aa.apoderado_id = ? AND s.id = ?
              LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $usuario_id, $alumno_id_actual);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        die("Acceso denegado: el alumno no est�� asociado a este apoderado.");
    }

    $alumnos1 = $result->fetch_all(MYSQLI_ASSOC); // Solo un alumno
} else {
    // Para admin y tesorero, obtener todos los alumnos de los cursos asignados
    require '../include/get_assigned_courses.php';
    $cursos = get_assigned_courses($conn, $usuario_id, $rol);
    $curso_list = implode(",", $cursos);

    $query = "SELECT s.id, s.nombre, c.nombre AS curso 
              FROM students s 
              JOIN cursos c ON s.curso_id = c.id 
              WHERE s.curso_id IN ($curso_list) 
              ORDER BY s.nombre";
    $res = $conn->query($query);
    $alumnos1 = $res->fetch_all(MYSQLI_ASSOC);
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $alumno_id = $_POST['alumno_id'];
    $monto = $_POST['monto'];
    $fecha = $_POST['fecha_pago'];
    $metodo = $_POST['metodo'];
    $observacion = $_POST['observacion'];
    $numero_comprobante = $_POST['numero_comprobante'];
    $archivo_comprobante = null;

    // Manejo del archivo subido
    if (isset($_FILES['archivo_comprobante']) && $_FILES['archivo_comprobante']['error'] === UPLOAD_ERR_OK) {
        $extension = pathinfo($_FILES['archivo_comprobante']['name'], PATHINFO_EXTENSION); // Obtener extensi��n
        $nuevo_nombre = sprintf(
            "%s_%d_%s.%s",
            $numero_comprobante,
            $alumno_id,
            date("Ymd"), // Fecha en formato YYYYMMDD
            $extension
        );
        $ruta_destino = "../uploads/comprobantes/" . $nuevo_nombre;

        // Mover el archivo subido
        if (move_uploaded_file($_FILES['archivo_comprobante']['tmp_name'], $ruta_destino)) {
            $archivo_comprobante = $nuevo_nombre; // Guardar el nuevo nombre del archivo
        } else {
            die("Error al subir el comprobante.");
        }
    }

    // Obtener el curso del alumno
    $stmt = $conn->prepare("SELECT curso_id FROM students WHERE id = ?");
    $stmt->bind_param("i", $alumno_id);
    $stmt->execute();
    $curso_id = $stmt->get_result()->fetch_assoc()['curso_id'] ?? null;

    if ($curso_id) {
        // Registrar el pago
        $stmt = $conn->prepare("INSERT INTO pagos (alumno_id, curso_id, monto, fecha_pago, metodo, observacion, numero_comprobante, archivo_comprobante) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iidsssss", $alumno_id, $curso_id, $monto, $fecha, $metodo, $observacion, $numero_comprobante, $archivo_comprobante);
        $stmt->execute();

        log_accion($conn, $usuario_id, 'crear', 'pagos', "Registró pago de $monto para alumno ID $alumno_id con comprobante $archivo_comprobante");

        header("Location: pagos.php?ok=1");
        exit;
    }
}

// Consultar los datos del estudiante
$sql_student = "
    SELECT 
        s.id AS student_id, 
        s.nombre AS student_name, 
        c.nombre AS course, 
        col.nombre AS school_name, 
        col.logo_colegio AS school_logo
    FROM students s
    JOIN colegios col ON s.colegio_id = col.id
    JOIN cursos c ON s.curso_id = c.id
    JOIN alumno_apoderado aa ON s.id = aa.alumno_id
    WHERE aa.apoderado_id = ?
    LIMIT 1
";
$stmt_student = $conn->prepare($sql_student);
$stmt_student->bind_param("i", $usuario_id);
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
        'school_name' => 'No disponible',
        'school_logo' => 'https://cdn-icons-png.flaticon.com/512/1930/1930026.png', // Imagen por defecto
    ];
}


?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registrar Pago</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../include/css/styles.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    

   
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
            WHERE aa.apoderado_id = ?
            LIMIT 1
        ";
        $stmt_student = $conn->prepare($sql_student);
        $stmt_student->bind_param("i", $apoderado_id);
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
                      s.curso_id AS curso_id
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
                    <a href="#" class="text-primary ms-2" data-bs-toggle="modal" data-bs-target="#seleccionarAlumnoModal" hidden>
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
                    <form id="seleccionarAlumnoForm" method="POST" action="seleccionar_alumno.php">
                        <?php foreach ($alumnos as $alumno_item): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="alumno_id" id="alumno-<?= $alumno_item['alumno_id'] ?>" value="<?= $alumno_item['alumno_id'] ?>" <?= ($alumno_item['alumno_id'] == $alumno_id) ? 'checked' : '' ?> required>
                                <label class="form-check-label" for="alumno-<?= $alumno_item['alumno_id'] ?>">
                                    <?= htmlspecialchars($alumno_item['alumno']) ?>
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
          animation: scroll-left 15s linear infinite; /* Animaci贸n de desplazamiento */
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
        
        /* Animaci贸n: desplazamiento de derecha a izquierda */
        @keyframes scroll-left {
          from {
            transform: translateX(100%);
          }
          to {
            transform: translateX(-100%);
          }
        }
        
        /* Pausar animaci贸n al pasar el mouse */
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
          object-fit: cover; /* Recorta la imagen para que llene el espacio sin distorsi��n */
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
            // Consulta para obtener las evaluaciones con descripción corta y completa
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
            $curso_id = $alumno['course_id'] ?? null; // Validar si $curso_id está disponible
        
            if ($curso_id) {
                // Enlazar parámetros y ejecutar consulta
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
                  <span class="news-item">No hay evaluaciones programadas próximamente.</span>
                <?php endif;
        
            } else {
                // Manejar caso en que $curso_id no esté definido
                echo '<span class="news-item">Error: No se ha definido un curso válido.</span>';
            }
            ?>
          </div>
        </div>
        
        <!-- Modal para mostrar la descripci贸n completa -->
        <div class="modal fade" id="newsModal" tabindex="-1" aria-labelledby="newsModalLabel" aria-hidden="true">
          <div class="modal-dialog">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="newsModalLabel">T铆tulo</h5>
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
  <h4>Registrar Pago</h4>
  <form method="POST" class="card p-4 shadow-sm" enctype="multipart/form-data">
    <div class="mb-3">
      <label class="form-label">Alumno</label>
      <select name="alumno_id" class="form-select" required>
        <option value="">Seleccione alumno</option>
        <?php foreach ($alumnos1 as $a): ?>
          <option value="<?= $a['id'] ?>" <?= ($a['id'] == $alumno_id_actual) ? 'selected' : '' ?>>
            <?= htmlspecialchars($a['nombre']) ?> (<?= $a['curso'] ?> - <?= $a['colegio'] ?? '' ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Número de Comprobante</label>
      <input type="text" name="numero_comprobante" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Monto</label>
      <input type="number" name="monto" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Fecha</label>
      <input type="date" name="fecha_pago" class="form-control" value="<?= date('Y-m-d') ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Método</label>
      <select name="metodo" class="form-select" required>
        <option value="efectivo">Efectivo</option>
        <option value="transferencia">Transferencia</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Observació</label>
      <textarea name="observacion" class="form-control"></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">Comprobante</label>
      <input type="file" name="archivo_comprobante" class="form-control" accept=".pdf" required>
    </div>
    <button class="btn btn-success">Guardar Pago</button>
  </form>
</div>
<footer>
<?php include '../include/footer.php'; ?>
</footer>
</div>
</body>
</html>