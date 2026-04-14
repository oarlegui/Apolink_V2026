<?php
// archivo: add_pago.php
// Formulario para registrar nuevos pagos. Solo accesible para admin, tesorero y apoderado.

//DEBE IR OBLIGATORIAMENTE EN TODOS LOS ARCHIVOS

session_start();
ini_set('display_errors', 1); 
error_reporting(E_ALL); 

require_once  '../include/conexion.php';
require_once  '../include/seguridad.php';
//require_once  '../include/get_assigned_courses.php';

$alumno_id = $_POST['alumno_id'] ?? null; // Usar el alumno seleccionado en la sesi贸n
$apoderado_id = $_SESSION['usuario_id'];
$colegio_id = $_SESSION['colegio_id'];
$rol = $_SESSION['rol'];
$usuario_id = $_SESSION['usuario_id'];
$tesorero_id = $_SESSION['usuario_id'];
// Obtener la fecha actual
$fecha_actual = date("Y-m-d");
// Obtener el día y mes actual
$dia_mes_actual = date("m-d");


header('Content-Type: text/html; charset=UTF-8');

//CIERRE DE DEBE IR OBLIGATORIAMENTE EN TODOS LOS ARCHIVOS

require_login();

if (!in_array($rol, ['admin', 'tesorero'])) {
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

// Verificar si el alumno está definido en la URL (para apoderados)
if ($rol === 'apoderado' && !isset($_GET['alumno_id'])) {
    die("No se ha especificado el alumno.");
}

// Obtener el alumno actual según el contexto
$alumno_id_actual = $_GET['alumno_id'] ?? null;
$alumnos1 = []; // Lista de alumnos (sólo usaremos uno para el apoderado)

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
        die("Acceso denegado: el alumno no está asociado a este apoderado.");
    }

    $alumnos1 = $result->fetch_all(MYSQLI_ASSOC); // Sólo un alumno
} else {
    // Para admin y tesorero, obtener todos los alumnos de los cursos asignados
    require '../include/get_assigned_courses.php';
    $cursos = get_assigned_courses($conn, $usuario_id, $rol);
    $curso_list = implode(",", $cursos);

    $query = "SELECT s.id, s.nombre, s.primer_apellido, s.segundo_apellido, c.nombre AS curso, col.nombre AS colegio
              FROM students s 
              JOIN cursos c ON s.curso_id = c.id 
              JOIN colegios col ON c.colegio_id = col.id
              WHERE s.curso_id IN ($curso_list) 
              ORDER BY s.nombre";
    $res = $conn->query($query);
    $alumnos1 = $res->fetch_all(MYSQLI_ASSOC);
}

// Procesar formulario (la modificación principal está aquí)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $alumno_id = $_POST['alumno_id'] ?? null;
    $monto = $_POST['monto'];
    $fecha = $_POST['fecha_pago'];
    $metodo = $_POST['metodo'];
    $observacion = $_POST['observacion'];
    $numero_comprobante = $_POST['numero_comprobante'];
    $archivo_comprobante = null;

if ($alumno_id == '-1') {
    // TODO EL CURSO: pago para todos los alumnos del curso
    $queryAll = "SELECT s.id FROM students s WHERE s.curso_id = ?";
    $stmtAll = $conn->prepare($queryAll);
    $stmtAll->bind_param("i", $curso_id_seleccionado);
    $stmtAll->execute();
    $resAll = $stmtAll->get_result();
    $alumnos_seleccionados = [];
    while ($row = $resAll->fetch_assoc()) {
        $alumnos_seleccionados[] = $row['id'];
    }
    $stmtAll->close();
} elseif ($alumno_id == '0') {
    // APORTE GENERAL
    $alumnos_seleccionados = [null];
} else {
    // Un solo alumno
    $alumnos_seleccionados = [$alumno_id];
}

    $monto = $_POST['monto'];
    $fecha = $_POST['fecha_pago'];
    $metodo = $_POST['metodo'];
    $observacion = $_POST['observacion'];
    $numero_comprobante = $_POST['numero_comprobante'];
    $archivo_comprobante = null;

   // Manejo del archivo subido
    if (isset($_FILES['archivo_comprobante']) && $_FILES['archivo_comprobante']['error'] === UPLOAD_ERR_OK) {
        $extension = pathinfo($_FILES['archivo_comprobante']['name'], PATHINFO_EXTENSION);
        $nuevo_nombre = sprintf("%s_%s_%s.%s", $numero_comprobante, $alumno_id, date("YmdHis"), $extension);
        $ruta_destino = "../uploads/comprobantes/" . $nuevo_nombre;
        if (move_uploaded_file($_FILES['archivo_comprobante']['tmp_name'], $ruta_destino)) {
            $archivo_comprobante = $nuevo_nombre;
        } else {
            die("Error al subir el comprobante.");
        }
    }

    $stmt = $conn->prepare("SELECT curso_id FROM students WHERE id = ?");
    $stmt_insert = $conn->prepare("INSERT INTO pagos (alumno_id, curso_id, monto, fecha_pago, metodo, observacion, numero_comprobante, archivo_comprobante) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($alumnos_seleccionados as $alumno_id_db) {
        if ($alumno_id_db === null) {
            // APORTE GENERAL: buscar curso_id del curso seleccionado
            $curso_id = $curso_id_seleccionado;
        } else {
            $stmt->bind_param("i", $alumno_id_db);
            $stmt->execute();
            $fetch = $stmt->get_result()->fetch_assoc();
            $curso_id = $fetch['curso_id'] ?? null;
        }
        if ($curso_id) {
            $stmt_insert->bind_param(
                "iidsssss",
                $alumno_id_db,
                $curso_id,
                $monto,
                $fecha,
                $metodo,
                $observacion,
                $numero_comprobante,
                $archivo_comprobante
            );
            $stmt_insert->execute();
        }
    }
    $stmt->close();
    $stmt_insert->close();

    if (function_exists('log_accion'))
        log_accion($conn, $usuario_id, 'crear', 'pagos', "Registró pago de $monto para IDs: ".implode(',',$alumnos_seleccionados)." comprobante $archivo_comprobante");

    header("Location: pagos.php?ok=1");
    exit;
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
            <?php include '../include/sidebar_dashboard_tesorero.php'; ?> 
<!-- CIERRA SIDEBAR -->

<div class="main">
    
<!-- TOPBAR -->  
    <?php 
    
// Obtener los cursos asignados al tesorero
$sql_courses = "
    SELECT 
        c.id AS course_id,
        c.nombre AS course_name,
        col.nombre AS school_name,
        col.logo_colegio AS school_logo
    FROM cursos c
    JOIN colegios col ON c.colegio_id = col.id
    JOIN tesorero_curso tc ON c.id = tc.curso_id
    WHERE tc.tesorero_id = ?
";

$stmt_courses = $conn->prepare($sql_courses);
if (!$stmt_courses) {
    die("Error en la preparación de la consulta: " . $conn->error);
}

$stmt_courses->bind_param("i", $tesorero_id);
$stmt_courses->execute();
$result_courses = $stmt_courses->get_result();

// Verificar si el tesorero tiene cursos asignados
$cursos = $result_courses->fetch_all(MYSQLI_ASSOC);

if (count($cursos) === 0) {
    // Si no hay cursos asignados, mostrar valores predeterminados
    $curso_actual = [
        'course_name' => 'No disponible',
        'school_name' => 'No disponible',
        'school_logo' => 'https://cdn-icons-png.flaticon.com/512/1930/1930026.png', // Logo genérico
    ];
} else {
    // Obtener el curso seleccionado actualmente (por defecto, el primero)
    $curso_id_seleccionado = $_POST['curso_seleccionado'] ?? $cursos[0]['course_id'];
    $curso_actual = array_filter($cursos, function($curso) use ($curso_id_seleccionado) {
        return $curso['course_id'] == $curso_id_seleccionado;
    });
    $curso_actual = reset($curso_actual); // Obtener el primer elemento del array filtrado
}

// 2. Totales pagos y gastos
$stmt2 = $conn->prepare("
SELECT
    (SELECT IFNULL(SUM(monto), 0) FROM pagos WHERE curso_id = ?) AS total_pagos,
    (SELECT IFNULL(SUM(monto), 0) FROM gastos WHERE curso_id = ?) AS total_gastos
");
$stmt2->bind_param("ii", $curso_id_seleccionado, $curso_id_seleccionado);
$stmt2->execute();
$totales = $stmt2->get_result()->fetch_assoc();
$total_pagos = $totales['total_pagos'];
$total_gastos = $totales['total_gastos'];
$saldo = $total_pagos - $total_gastos;


// Asignar valores a las variables
$curso_nombre = htmlspecialchars($curso_actual['course_name'], ENT_QUOTES, 'UTF-8');
$colegio_nombre = htmlspecialchars($curso_actual['school_name'], ENT_QUOTES, 'UTF-8');
$logo_colegio = htmlspecialchars($curso_actual['school_logo'], ENT_QUOTES, 'UTF-8');
$nombre_usuario = htmlspecialchars($_SESSION['nombre'] ?? 'Usuario', ENT_QUOTES, 'UTF-8');

// 3. Datos mensuales pagos para el curso seleccionado
$pagos_mes = array_fill(1, 12, 0); // Inicializar un array para todos los meses

// Consulta SQL para obtener los pagos mensuales del curso seleccionado
$stmt_pagos_curso = $conn->prepare("
    SELECT MONTH(fecha_pago) AS mes, SUM(monto) AS total
    FROM pagos
    WHERE curso_id = ? AND YEAR(fecha_pago) = YEAR(NOW())
    GROUP BY mes
");

// Pasar el curso seleccionado como parámetro
$stmt_pagos_curso->bind_param("i", $curso_id_seleccionado);
$stmt_pagos_curso->execute();
$result3 = $stmt_pagos_curso->get_result();

// Procesar los resultados de la consulta
while ($row = $result3->fetch_assoc()) {
    $pagos_mes[(int)$row['mes']] = (int)$row['total'];
}
$stmt_pagos_curso->close();

// 4. Datos mensuales gastos
$gastos_mes = array_fill(1, 12, 0);
// Consulta de gastos para el curso seleccionado
$stmt_gastos_curso = $conn->prepare("
    SELECT MONTH(fecha) AS mes, SUM(monto) AS total
    FROM gastos
    WHERE curso_id = ? AND YEAR(fecha) = YEAR(NOW())
    GROUP BY mes
");

// Pasar el curso seleccionado como parámetro
$stmt_gastos_curso->bind_param("i", $curso_id_seleccionado);
$stmt_gastos_curso->execute();
$result3 = $stmt_gastos_curso->get_result();

// Procesar los resultados de la consulta
while ($row = $result3->fetch_assoc()) {
    $gastos_mes[(int)$row['mes']] = (int)$row['total'];
}
$stmt_gastos_curso->close();

?>

<div class="card bg-light shadow-sm mb-4 p-3 d-flex flex-row">
    <div class="d-flex align-items-center">
        <!-- Logo del colegio -->
        <div class="me-3">
            <img 
                src="../<?= !empty($logo_colegio) ? $logo_colegio : 'https://cdn-icons-png.flaticon.com/512/1930/1930026.png' ?>" 
                alt="Logo Colegio" 
                class="rounded-circle" 
                style="width: 60px; height: 60px; object-fit: cover;">
        </div>
        <!-- Información del usuario -->
        <div>
            <h4 class="mb-1">👋 Bienvenido, <span class="text-primary"><?= $nombre_usuario ?></span></h4>
            <p class="text-muted mb-2">
                Colegio: <strong><?= $colegio_nombre ?></strong>
            </p>
            <p class="text-muted mb-2">
                Curso: <strong id="curso-actual-text"><?= $curso_nombre ?></strong>
                <button class="btn btn-link p-0 ms-2" data-bs-toggle="modal" data-bs-target="#cambiarCursoModal" style="font-size: 0.9rem;" hidden>Cambiar curso</button>
            </p>
        </div> 
    </div>
</div>

    <!-- Modal para cambiar curso -->
<div class="modal fade" id="cambiarCursoModal" tabindex="-1" aria-labelledby="cambiarCursoModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header" >
        <h5 class="modal-title" id="cambiarCursoModalLabel" >Cambiar Curso</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" id="cursoForm">
        <div class="modal-body">
          <div class="mb-3">
            <label for="curso_seleccionado" class="form-label">Selecciona un curso:</label>
            <select name="curso_seleccionado" id="curso_seleccionado" class="form-select">
                <?php foreach ($cursos as $curso): ?>
                    <option value="<?= $curso['course_id'] ?>" <?= $curso['course_id'] == $curso_id_seleccionado ? 'selected' : '' ?>>
                        <?= htmlspecialchars($curso['course_name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primary">Guardar cambios</button>
        </div>
      </form>
    </div>
  </div>
</div>
<!-- CIERRA TOPBAR -->


<div class="container mt-4">
  <h4>Registrar Pago</h4>
  <form method="POST" class="card p-4 shadow-sm" enctype="multipart/form-data">
    <div class="mb-3">
     <label class="form-label">Alumno (elige uno, TODO EL CURSO o APORTE GENERAL)</label>
        <select name="alumno_id" class="form-select select2-simple" required>
          <option value="-1" style="font-weight:bold;color:blue;">-- TODO EL CURSO --</option>
          <option value="0" style="font-weight:bold;color:green;">-- APORTE GENERAL AL CURSO --</option>
          <?php foreach ($alumnos1 as $a): ?>
            <option value="<?= $a['id'] ?>">
              <?= htmlspecialchars($a['nombre']) ?> <?= htmlspecialchars($a['primer_apellido']) ?> <?= htmlspecialchars($a['segundo_apellido']) ?> (<?= $a['curso'] ?> - <?= $a['colegio'] ?? '' ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <small class="form-text text-muted">
          Selecciona solo una opción: un alumno, "TODO EL CURSO" o "APORTE GENERAL AL CURSO".
        </small>
      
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
      <label class="form-label">Observación</label>
      <textarea name="observacion" class="form-control"></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">Comprobante</label>
      <input type="file" name="archivo_comprobante" class="form-control" accept=".pdf" required>
    </div>
    <button class="btn btn-success">Guardar Pago</button>
  </form>
</div>

<!-- Select2 CSS y JS (poner en <head> y justo antes de </body> respectivamente) -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
  $(document).ready(function() {
    $('.select2-multiple').select2({
      placeholder: "Selecciona alumnos",
      width: '100%'
    });
  });
</script>
<footer>
<?php include '../include/footer.php'; ?>
</footer>
</div>
</body>
</html>