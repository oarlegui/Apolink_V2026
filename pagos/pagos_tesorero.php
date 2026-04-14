<?php
//DEBE IR OBLIGATORIAMENTE EN TODOS LOS ARCHIVOS

session_start();

ini_set('display_errors', 1);
error_reporting(E_ALL);

require '../include/conexion.php';
require '../include/seguridad.php';
require '../include/get_assigned_courses.php';
//require 'include/get_modulos.php';

$alumno_id = $_POST['alumno_id'] ?? null; // Usar el alumno seleccionado en la sesi贸n
$apoderado_id = $_SESSION['usuario_id'];
$colegio_id = $_SESSION['colegio_id'];
$rol = $_SESSION['rol'];
$tesorero_id = $_SESSION['usuario_id'];
// Obtener la fecha actual
$fecha_actual = date("Y-m-d");
// Obtener el día y mes actual
$dia_mes_actual = date("m-d");

//CIERRE DE DEBE IR OBLIGATORIAMENTE EN TODOS LOS ARCHIVOS

require_login();
require_rol(['tesorero']);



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
if ($result_courses->num_rows === 0) {
    die("No tiene cursos asignados");
}

// Convertir el resultado de la consulta a un array asociativo
$cursos = $result_courses->fetch_all(MYSQLI_ASSOC);

// Extraer los IDs de los cursos asignados al tesorero
$curso_ids = array_column($cursos, 'course_id');

// Convertir los IDs en una cadena separada por comas para usar en las consultas SQL
$curso_list = implode(',', $curso_ids);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Tesorero - Apolink</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="../include/css/styles.css">
    <script>
        // Recargar la página después de ciertos segundos tras guardar o eliminar
       /* setTimeout(() => {
            const alert = document.querySelector('.alert');
            if (alert) {
                alert.remove();
                location.reload();
            }
        }, 1000);*/
    </script>
    <style>
        /* Efecto de desvanecimiento */
        .fade-out {
            opacity: 1;
            transition: opacity 1s ease-out; /* Cambia la opacidad en 1 segundo */
        }

        .fade-out.hidden {
            opacity: 0;
        }
    </style>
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
      <div class="modal-header">
        <h5 class="modal-title" id="cambiarCursoModalLabel">Cambiar Curso</h5>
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



<div class="card shadow-sm p-3 mb-4">
    <h5>📊 Pagos y Gastos del Año en Curso</h5>
    <div style="width: 100%; height: 200px;">
    <canvas id="graficoPagosGastos"></canvas>
    </div>
</div>

<script>
    const ctx = document.getElementById('graficoPagosGastos').getContext('2d');

    // Datos de pagos y gastos por mes (Enero a Diciembre)
    const pagosData = <?= json_encode(array_values($pagos_mes)) ?>;
    const gastosData = <?= json_encode(array_values($gastos_mes)) ?>;

    new Chart(ctx, {
        type: 'line', // Puedes cambiar esto a 'bar' si prefieres un gráfico de barras
        data: {
            labels: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'],
            datasets: [
                {
                    label: 'Pagos',
                    data: pagosData,
                    borderColor: '#198754',
                    backgroundColor: 'rgba(25, 135, 84, 0.2)',
                    borderWidth: 2,
                    tension: 0.3,
                    fill: true
                },
                {
                    label: 'Gastos',
                    data: gastosData,
                    borderColor: '#DC3545',
                    backgroundColor: 'rgba(220, 53, 69, 0.2)',
                    borderWidth: 2,
                    tension: 0.3,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false, // Permite controlar la altura manualmente
            plugins: {
                legend: {
                    position: 'top' // Cambiar a 'bottom' si lo prefieres
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    }
                },
                y: {
                    grid: {
                        display: true
                    },
                    beginAtZero: true
                }
            }
        }
    });
</script>

<div class="card shadow-sm p-3 mb-4">
  <h4>💼 Panel del Tesorero</h4>
<hr/>
  <!-- Tarjetas resumen -->
    <div class="row g-4"> <!-- Clase g-4 agrega un espacio uniforme entre columnas -->
        <!-- Tarjeta Pagos Registrados -->
        <div class="col-md-2">
            <div class="card text-white bg-success mb-3" style="max-width: 18rem;">
                <div class="card-header">Pagos Registrados</div>
                <div class="card-body">
                    <h5 class="card-title">Total Disponible</h5>
                    <p class="card-text">$<?= number_format($total_pagos, 0, ',', '.') ?>.-</p>
                </div>
            </div>
        </div>

        <!-- Tarjeta Gastos Registrados -->
        <div class="col-md-2">
            <div class="card text-white bg-danger mb-4" style="max-width: 18rem;">
                <div class="card-header">Gastos Registrados</div>
                <div class="card-body">
                    <h5 class="card-title">Gastos Realizados</h5>
                    <p class="card-text">$<?= number_format($total_gastos, 0, ',', '.') ?>.-</p>
                </div>
            </div>
        </div>

        <!-- Tarjeta Saldo Disponible -->
        <div class="col-md-2">
            <div class="card text-white bg-success mb-4" style="max-width: 18rem;">
                <div class="card-header">Saldo Disponible</div>
                <div class="card-body">
                    <h5 class="card-title">Total Disponible</h5>
                    <p class="card-text">$<?= number_format($saldo, 0, ',', '.') ?>.-</p>
                </div>
            </div>
        </div>
    

    
         <!-- Tarjeta de Pagos Pendientes -->
         
         <?php
            $query = "
                SELECT s.nombre, s.primer_apellido, s.segundo_apellido, s.cuota_total, c.nombre AS curso,
                       IFNULL(SUM(p.monto), 0) AS pagado
                FROM students s
                JOIN cursos c ON s.curso_id = c.id
                LEFT JOIN pagos p ON p.alumno_id = s.id
                WHERE s.curso_id = $curso_id_seleccionado AND s.activo = 1
                GROUP BY s.id
                HAVING (s.cuota_total - pagado) > 0
                ORDER BY s.nombre
            ";
            
            $resultado = $conn->query($query);
            
            $total_pendiente_acumulado = 0; // Variable para acumular el total pendiente
            
            while ($fila = $resultado->fetch_assoc()):
                $pendiente = $fila['cuota_total'] - $fila['pagado'];
                $total_pendiente_acumulado += $pendiente; // Acumular el pendiente
            endwhile;
    
        ?> 
        <div class="col-md-2">
            <div class="card text-white bg-warning mb-3" style="max-width: 18rem;">
                <div class="card-header">Pagos Cuotas Pendientes</div>
                <div class="card-body">
                    <h5 class="card-title">Total Pendiente</h5>
                    <p class="card-text">$<?= number_format($total_pendiente_acumulado, 0, ',', '.') ?>.-</p>
                </div>
            </div>
        </div>
         <!-- Primer select de categoría -->
            <div class="col-md-2">
                <div class="card text-white bg-primary mb-4" style="max-width: 18rem;">
                    <div class="card-header">Total por Categoría</div>
                    <div class="card-body text-center">
                      <!--  <label for="select-categoria1" class="form-label">Categoría:</label>-->
                        <select id="select-categoria1" class="form-select form-select-sm" style="width:auto;display:inline-block;">
                            <?php foreach ($categorias_unicas as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="card-text mt-2" id="total-categoria1">$0.-</p>
                    </div>
                </div>
            </div>
            <!-- Segundo select de categoría (Donde decía Pronto...) -->
            <div class="col-md-2">
                <div class="card text-white bg-info mb-4" style="max-width: 18rem;">
                    <div class="card-header">Otra Categoría</div>
                    <div class="card-body text-center">
                      <!--  <label for="select-categoria2" class="form-label">Categoría:</label>-->
                        <select id="select-categoria2" class="form-select form-select-sm" style="width:auto;display:inline-block;">
                            <?php foreach ($categorias_unicas as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="card-text mt-2" id="total-categoria2">$0.-</p>
                    </div>
                </div>
            </div>
    </div>
</div>
 




<!-- GESTIÓN DE PAGOS -->

<?php

// Preparar la consulta SQL
$stmt = $conn->prepare("
    SELECT p.id, p.monto, p.es_cuota_curso, p.fecha_pago, p.metodo, p.observacion, p.numero_comprobante, p.archivo_comprobante, 
           p.estado, c.nombre AS curso_nombre, s.primer_apellido, s.segundo_apellido, s.nombre AS alumno_nombre
    FROM pagos p
    LEFT JOIN cursos c ON p.curso_id = c.id
    LEFT JOIN students s ON p.alumno_id = s.id
    WHERE p.curso_id = ?  AND s.activo = 1
    ORDER BY p.fecha_pago DESC
    
");

// Vincular el ID del curso seleccionado como parámetro
$stmt->bind_param("i", $curso_id_seleccionado);

// Ejecutar la consulta
$stmt->execute();
$result = $stmt->get_result();

// Procesar los resultados
$pagos = $result->fetch_all(MYSQLI_ASSOC);

// Cerrar la consulta
$stmt->close();


//VER ESTADOS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pago_id = isset($_POST['pago_id']) ? intval($_POST['pago_id']) : null;
    $accion = isset($_POST['accion']) ? $_POST['accion'] : null;

 // Verificar si los valores necesarios están presentes
    if ($pago_id !== null && $accion !== null) {
        $nuevo_estado = ($accion === 'aprobar') ? 'aprobado' : 'rechazado';

        $stmt = $conn->prepare("UPDATE pagos SET estado = ? WHERE id = ?");
        $stmt->bind_param("si", $nuevo_estado, $pago_id);
        $stmt->execute();
        $stmt->close();

        // Redirigir para evitar reenvíos de formulario
        header("Location: ../dashboard_tesorero.php");
        exit;
    } else {
        echo "<p class='text-danger'>Error: No se recibió la información necesaria para procesar la solicitud.</p>";
    }
}

    // Manejar la edición de pagos
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar'])) {
        $pago_id = $_POST['pago_id'];
        $monto = $_POST['monto'];
        $fecha_pago = $_POST['fecha_pago'];
        $metodo = $_POST['metodo'];
        $observacion = $_POST['observacion'];
        $es_cuota_curso = isset($_POST['es_cuota_curso']) ? 1 : 0; // Checkbox boolean
    
        // Manejo del archivo de comprobante
        if (isset($_FILES['comprobante']) && $_FILES['comprobante']['error'] === UPLOAD_ERR_OK) {
            $comprobante = $_FILES['comprobante'];
            $nombreArchivo = $comprobante['name'];
            $rutaTemporal = $comprobante['tmp_name'];
    
            // Define la carpeta de destino
            $rutaDestino = "uploads/comprobantes/" . basename($nombreArchivo);
    
            // Mueve el archivo al servidor
            if (move_uploaded_file($rutaTemporal, $rutaDestino)) {
                // Archivo subido con éxito, guarda la ruta en la base de datos
                $query = "UPDATE pagos SET monto = ?, fecha_pago = ?, metodo = ?, observacion = ?, es_cuota_curso = ?, comprobante = ? WHERE id = ?";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("ssssisi", $monto, $fecha_pago, $metodo, $observacion, $es_cuota_curso, $rutaDestino, $pago_id);
            } else {
                echo "Error al subir el archivo.";
            }
        } else {
            // No se subió archivo, actualiza sin el comprobante
            $query = "UPDATE pagos SET monto = ?, fecha_pago = ?, metodo = ?, observacion = ?, es_cuota_curso = ? WHERE id = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ssssii", $monto, $fecha_pago, $metodo, $observacion, $es_cuota_curso, $pago_id);
        }
    
        // Ejecutar la consulta
        if ($stmt->execute()) {
            $_SESSION['mensaje'] = '<div id="mensaje" class="alert alert-success" role="alert"><strong>¡Éxito!</strong> Pago actualizado correctamente.</div>';
        } else {
            $_SESSION['mensaje'] = '<div id="mensaje" class="alert alert-danger" role="alert"><strong>¡Error!</strong> No se pudo actualizar el pago. Inténtalo de nuevo.</div>';
        }
        
        $stmt->close();
    }
    
    // Manejar la eliminación de pagos
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar'])) {
        $pago_id = intval($_POST['pago_id']);
    
        $stmt = $conn->prepare("DELETE FROM pagos WHERE id = ?");
        $stmt->bind_param("i", $pago_id);
    
        if ($stmt->execute()) {
            $_SESSION['mensaje'] = '<div id="mensaje" class="alert alert-success fade-out" role="alert"><strong>¡Éxito!</strong> La operación se realizó correctamente.</div>';
        } else {
            $_SESSION['mensaje'] = '<div id="mensaje" class="alert alert-danger fade-out" role="alert"><strong>¡Error!</strong> No se pudo eliminar el pago. Inténtalo de nuevo.</div>';
        }
    
        $stmt->close();
    }
    
    // Mostrar el mensaje si existe
    if (isset($_SESSION['mensaje'])) {
        echo $_SESSION['mensaje'];
        unset($_SESSION['mensaje']); // Eliminar el mensaje después de mostrarlo
    }
    ?>
<?php
        // Parámetros de paginación
        $registros_por_pagina = 10; // Número de registros por página
        $pagina_actual = isset($_GET['pagina']) ? intval($_GET['pagina']) : 1; // Página actual
        $offset = ($pagina_actual - 1) * $registros_por_pagina; // Cálculo del desplazamiento
        
        // Consulta SQL con paginación
        $stmt = $conn->prepare("
            SELECT p.id, p.monto, p.es_cuota_curso, p.fecha_pago, p.metodo, p.observacion, p.numero_comprobante, p.archivo_comprobante, 
                   p.estado, c.nombre AS curso_nombre, s.primer_apellido, s.segundo_apellido, s.nombre AS alumno_nombre
            FROM pagos p
            LEFT JOIN cursos c ON p.curso_id = c.id
            LEFT JOIN students s ON p.alumno_id = s.id
            WHERE p.curso_id = ? AND s.activo = 1
            ORDER BY p.fecha_pago DESC
            LIMIT ?, ?
        ");
        $stmt->bind_param("iii", $curso_id_seleccionado, $offset, $registros_por_pagina);
        $stmt->execute();
        $result = $stmt->get_result();
        $pagos = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        // Obtener el total de registros para calcular el número de páginas
        $stmt_total = $conn->prepare("
            SELECT COUNT(*) as total
            FROM pagos p
            LEFT JOIN students s ON p.alumno_id = s.id
            WHERE p.curso_id = ? AND s.activo = 1
        ");
        $stmt_total->bind_param("i", $curso_id_seleccionado);
        $stmt_total->execute();
        $total_resultado = $stmt_total->get_result()->fetch_assoc();
        $total_registros = $total_resultado['total'];
        $stmt_total->close();
        
        // Total de páginas
        $total_paginas = ceil($total_registros / $registros_por_pagina);
        ?>
<div class="card shadow-sm p-4 mb-5">
    <h4>💼 Gestión de Pagos</h4> 
    <p>Se muestran todos los pagos realizados.</p>
    
    <!-- Mostrar mensaje -->
    <?php if (!empty($mensaje)): ?>
        <div class="alert alert-<?= $tipo_mensaje ?> alert-dismissible fade show" role="alert">
            <?= $mensaje ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead class="table-light">
                <tr>
                    <th hidden>ID</th>
                    <th>Alumno</th>
                    <th style="text-align: center;">Curso</th>
                    <th style="text-align: center;">Monto</th>
                    <th style="text-align: center;">Fecha de Pago</th>
                    <th style="text-align: center;">Método</th>
                    <th>Observación</th>
                    <th>Comprobante</th>
                    <th style="text-align: center;">Estado</th>
                    <th style="text-align: center;">Acciones</th>
                    <th style="text-align: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-sliders" viewBox="0 0 16 16">
                            <path fill-rule="evenodd" d="M11.5 2a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3M9.05 3a2.5 2.5 0 0 1 4.9 0H16v1h-2.05a2.5 2.5 0 0 1-4.9 0H0V3zM4.5 7a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3M2.05 8a2.5 2.5 0 0 1 4.9 0H16v1H6.95a2.5 2.5 0 0 1-4.9 0H0V8zm9.45 4a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3m-2.45 1a2.5 2.5 0 0 1 4.9 0H16v1h-2.05a2.5 2.5 0 0 1-4.9 0H0v-1z"/>
                        </svg> 
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pagos as $pago): ?>
                    <tr>
                        <td hidden><?= $pago['id'] ?></td>
                        <td style="width: 340px;"><?= !empty($pago['alumno_nombre']) ? htmlspecialchars($pago['alumno_nombre']) : 'No disponible' ?> <?=  !empty($pago['primer_apellido']) ? htmlspecialchars($pago['primer_apellido']) : '' ?> <?=  !empty($pago['segundo_apellido']) ? htmlspecialchars($pago['segundo_apellido']) : '' ?></td>
                        <td style="width: 130px;"><?= !empty($pago['curso_nombre']) ? htmlspecialchars($pago['curso_nombre']) : 'No disponible' ?></td>
                        <td>$<?= !empty($pago['monto']) ? number_format($pago['monto'], 0, ',', '.') : '0' ?></td>
                        <td> <?= !empty($pago['fecha_pago']) ? htmlspecialchars(date('d-m-Y', strtotime($pago['fecha_pago']))) : 'No disponible' ?></td>
                        <td><?= !empty($pago['metodo']) ? htmlspecialchars(ucfirst($pago['metodo'])) : 'No disponible' ?></td>
                        <td><?= !empty($pago['observacion']) ? htmlspecialchars($pago['observacion']) : 'No disponible' ?></td>
                        <td style="width: 130px;">
                            <?php if (!empty($pago['archivo_comprobante'])): ?>
                                <a href="uploads/<?= htmlspecialchars($pago['archivo_comprobante']) ?>" target="_blank">Ver</a>
                            <?php else: ?>
                                Comprobante no disponible
                            <?php endif; ?>
                        </td>
                        <td style="width: 90px;">
                            <?php if ($pago['estado'] === 'pendiente'): ?>
                                <span class="badge bg-warning text-dark">Pendiente</span>
                            <?php elseif ($pago['estado'] === 'aprobado'): ?>
                                <span class="badge bg-success">Aprobado</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Rechazado</span>
                            <?php endif; ?>
                        </td>
                        <td style="width: 180px;">
                            <?php if ($pago['estado'] === 'pendiente'): ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="pago_id" value="<?= $pago['id'] ?>">
                                    <button type="submit" name="accion" value="aprobar" class="btn btn-success btn-sm">Aprobar</button>
                                </form>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="pago_id" value="<?= $pago['id'] ?>">
                                    <button type="submit" name="accion" value="rechazar" class="btn btn-danger btn-sm">Rechazar</button>
                                </form>
                             <?php else: ?>
                                No hay acciones pendientes.
                            <?php endif; ?> 
                        </td>    
                        <td>    
                            <!-- Botón para editar -->
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editarModal<?= $pago['id'] ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-pencil-square" viewBox="0 0 16 16">
                                    <path d="M15.502 1.94a.5.5 0 0 1 0 .706L14.459 3.69l-2-2L13.502.646a.5.5 0 0 1 .707 0l1.293 1.293zm-1.75 2.456-2-2L4.939 9.21a.5.5 0 0 0-.121.196l-.805 2.414a.25.25 0 0 0 .316.316l2.414-.805a.5.5 0 0 0 .196-.12l6.813-6.814z"/>
                                    <path fill-rule="evenodd" d="M1 13.5A1.5 1.5 0 0 0 2.5 15h11a1.5 1.5 0 0 0 1.5-1.5v-6a.5.5 0 0 0-1 0v6a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-11a.5.5 0 0 1 .5-.5H9a.5.5 0 0 0 0-1H2.5A1.5 1.5 0 0 0 1 2.5z"/>
                                </svg>
                            </button>

                            <!-- Botón para eliminar -->
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="pago_id" value="<?= $pago['id'] ?>">
                                <button type="submit" name="eliminar" class="btn btn-secondary btn-sm" onclick="return confirm('¿Estás seguro de eliminar este pago?')">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-trash" viewBox="0 0 16 16">
                                        <path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0z"/>
                                        <path d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4zM2.5 3h11V2h-11z"/>
                                    </svg>
                                </button>
                            </form>
                        </td>
                    </tr>
               
                
                <!-- Modal para editar -->
                <div class="modal fade" id="editarModal<?= $pago['id'] ?>" tabindex="-1" aria-labelledby="editarModalLabel<?= $pago['id'] ?>" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="pago_id" value="<?= $pago['id'] ?>">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="editarModalLabel<?= $pago['id'] ?>">Editar Pago</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="es_cuota_curso" name="es_cuota_curso" value="1" <?= $pago['es_cuota_curso'] ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="es_cuota_curso">¿Es cuota de curso?</label>
                                    </div>
                                
                                    <div class="mb-3">
                                        <label for="monto" class="form-label">Monto</label>
                                        <input type="number" class="form-control" id="monto" name="monto" value="<?= $pago['monto'] ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="fecha_pago" class="form-label">Fecha de Pago</label>
                                        <input type="date" class="form-control" id="fecha_pago" name="fecha_pago" value="<?= $pago['fecha_pago'] ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="metodo" class="form-label">Método</label>
                                        <select class="form-select" id="metodo" name="metodo" required>
                                            <option value="efectivo" <?= $pago['metodo'] === 'efectivo' ? 'selected' : '' ?>>Efectivo</option>
                                            <option value="transferencia" <?= $pago['metodo'] === 'transferencia' ? 'selected' : '' ?>>Transferencia</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="observacion" class="form-label">Observación</label>
                                        <textarea class="form-control" id="observacion" name="observacion" rows="3"><?= $pago['observacion'] ?></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="comprobante" class="form-label">Subir Comprobante</label>
                                        <input type="file" class="form-control" id="comprobante" name="comprobante" accept=".jpg,.jpeg,.png,.pdf">
                                    </div>
                                    
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                    <button type="submit" name="editar" class="btn btn-primary">Guardar Cambios</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </tbody>
            </table>
        
        
        <!-- Renderizar la paginación -->
        <nav aria-label="Paginación">
            <ul class="pagination justify-content-center">
                <!-- Botón de "Anterior" -->
                <li class="page-item <?= $pagina_actual <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?pagina=<?= $pagina_actual - 1 ?>" aria-label="Anterior">
                        <span aria-hidden="true">&laquo;</span>
                    </a>
                </li>
        
                <!-- Números de página -->
                <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                    <li class="page-item <?= $pagina_actual === $i ? 'active' : '' ?>">
                        <a class="page-link" href="?pagina=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
        
                <!-- Botón de "Siguiente" -->
                <li class="page-item <?= $pagina_actual >= $total_paginas ? 'disabled' : '' ?>">
                    <a class="page-link" href="?pagina=<?= $pagina_actual + 1 ?>" aria-label="Siguiente">
                        <span aria-hidden="true">&raquo;</span>
                    </a>
                </li>
            </ul>
        </nav>
        
    </div>
</div>


  <!-- Tabla cuotas pendientes -->
  <div class="card shadow-sm p-4 mb-5">
    <h6>👨‍🎓 Alumnos con cuotas de curso pendiente</h6>
    <p>Se muestran los alumnos con deudas de cuotas de curso, <strong>que no tienen pagos por autorizar.</strong></p>
    <div class="table-responsive">
      <table class="table table-bordered table-hover mt-3">
        <thead class="table-light">
          <tr>
            <th>Alumno</th>
            <th>Apoderado</th>
            <th style="text-align: center;">Curso</th>
            <th style="text-align: center;">Total Cuota</th>
            <th style="text-align: center;">Pagado</th>
            <th style="text-align: center;">Pendiente</th>
            <th style="text-align: center;">Acciones</th>
          
          </tr>
        </thead>
        <tbody>
        <?php
        
        // Definir la página actual y el número de resultados por página
        $pagina_actual2 = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
        $resultados_por_pagina2 = 15; // Número de filas por página
        $offset2 = ($pagina_actual2 - 1) * $resultados_por_pagina2;
        
        // Contar el total de alumnos con saldo pendiente para establecer el número de páginas
        $count_query2 = "
            SELECT COUNT(*) AS total
            FROM (
                SELECT 
                    s.id,
                    s.cuota_total
                FROM 
                    students s
                JOIN 
                    cursos c ON s.curso_id = c.id
                LEFT JOIN 
                    pagos p ON p.alumno_id = s.id
                WHERE 
                    s.curso_id = $curso_id_seleccionado AND s.activo = 1
                GROUP BY 
                    s.id
                HAVING 
                    (s.cuota_total - IFNULL(SUM(CASE 
                        WHEN p.estado IN ('pendiente', 'rechazado') THEN 0
                        ELSE p.monto 
                    END), 0)) > 0
            ) AS subquery;
        ";
        $total_resultado2 = $conn->query($count_query2);
        $total_filas2 = $total_resultado2->fetch_assoc()['total'];
        $total_paginas2 = ceil($total_filas2 / $resultados_por_pagina2);

        
        
        
       $query = "
            SELECT 
                s.nombre AS alumno_nombre, 
                s.primer_apellido AS primer_apellido, 
                s.segundo_apellido AS segundo_apellido, 
                s.cuota_total, 
                c.nombre AS curso,
                p.es_cuota_curso,
                u.nombre AS apoderado_nombre,
                u.email AS apoderado_email,
                IFNULL(SUM(CASE 
                    WHEN p.estado = 'aprobado' AND p.es_cuota_curso = 1 THEN p.monto
                    ELSE 0 
                END), 0) AS pagado_aprobado, -- Suma solo los pagos aprobados que cuentan para la cuota del curso
                IFNULL(SUM(CASE 
                    WHEN p.estado IN ('pendiente', 'rechazado') AND p.es_cuota_curso = 1 THEN p.monto
                    ELSE 0 
                END), 0) AS pagos_pendientes, -- Suma los pagos pendientes o rechazados que cuentan para la cuota del curso
                IFNULL(SUM(CASE 
                    WHEN p.es_cuota_curso = 1 THEN p.monto
                    ELSE 0 
                END), 0) AS total_pagos -- Suma todos los pagos que cuentan para la cuota del curso
            FROM 
                students s
            JOIN 
                cursos c ON s.curso_id = c.id
            LEFT JOIN 
                pagos p ON p.alumno_id = s.id
            LEFT JOIN 
                (
                    SELECT 
                        aa.alumno_id, 
                        MIN(u.id) AS primer_apoderado_id -- Obtiene el ID del primer apoderado por alumno
                    FROM 
                        alumno_apoderado aa
                    JOIN 
                        users u ON aa.apoderado_id = u.id
                    GROUP BY 
                        aa.alumno_id
                ) AS primer_apoderado ON s.id = primer_apoderado.alumno_id
            LEFT JOIN 
                users u ON primer_apoderado.primer_apoderado_id = u.id -- Une para obtener el nombre y email del primer apoderado
            WHERE 
                s.curso_id = $curso_id_seleccionado AND s.activo = 1
            GROUP BY 
                s.id, u.nombre, u.email    
            HAVING 
                (s.cuota_total - pagado_aprobado) > 0
            ORDER BY 
                s.primer_apellido
            LIMIT $resultados_por_pagina2 OFFSET $offset2;
        ";
        
        $resultado = $conn->query($query);
        
        if ($resultado->num_rows > 0): 
            while ($fila = $resultado->fetch_assoc()):
              $pendiente = $fila['cuota_total'] - $fila['pagado_aprobado'];
        ?>
       
        <tr>
            <td style="width: 340px;"><?= htmlspecialchars($fila['alumno_nombre']) ?> <?= htmlspecialchars($fila['primer_apellido']) ?> <?= htmlspecialchars($fila['segundo_apellido']) ?></td>
            <td style="width: 340px;"><?= !empty($fila['apoderado_nombre']) ? htmlspecialchars($fila['apoderado_nombre']) : 'Sin asignar' ?></td>
            <td style="width: 130px;"><?= htmlspecialchars($fila['curso']) ?></td>
            <td style="width: 130px;">$<?= number_format($fila['cuota_total'], 0, ',', '.') ?></td>
            <td style="width: 130px;">$<?= number_format($fila['pagado_aprobado'], 0, ',', '.') ?></td>
            <td style="width: 130px;"><strong class="text-danger">$<?= number_format($pendiente, 0, ',', '.') ?></strong></td>
            <td>
                <?php if (!empty($fila['apoderado_email'])): ?>
                <button 
                    class="btn btn-primary btn-sm" 
                    data-bs-toggle="modal" 
                    data-bs-target="#emailModal" 
                    data-nombre-alumno="<?= htmlspecialchars($fila['alumno_nombre'] . ' ' . $fila['primer_apellido'] . ' ' . $fila['segundo_apellido']) ?>" 
                    data-nombre-apoderado="<?= htmlspecialchars($fila['apoderado_nombre']) ?>"
                    data-curso="<?= htmlspecialchars($fila['curso']) ?>" 
                    data-pendiente="<?= number_format($pendiente, 0, ',', '.') ?>" 
                    data-email="<?= htmlspecialchars($fila['apoderado_email']) ?>"
                    data-nombre-colegio="<?= htmlspecialchars($colegio_nombre) ?>" 
                >
                Enviar Email
                </button>
                <?php else: ?>
                    <span class="text-muted">Sin email registrado</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; 
        else: ?>
        <tr>
            <td colspan="7" class="text-center text-muted">No hay alumnos con cuotas de curso pendientes</td>
        </tr>
        <?php endif; ?>
        </tbody>
      </table>
   
    </div>
    
    <!-- Modal para enviar email -->
        <div class="modal fade" id="emailModal" tabindex="-1" aria-labelledby="emailModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="emailModalLabel">Enviar Recordatorio de Deuda</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <form action="include/enviar_email_apoderado_cobro.php" method="POST">
                        <div class="modal-body">
                            <div class="mb-3">
                                <label for="nombreApoderado" class="form-label">Nombre del Apoderado</label>
                                <input type="text" class="form-control" id="nombreApoderado" name="nombreApoderado" readonly>
                            </div>
                            <div class="mb-3">
                                <label for="emailApoderado" class="form-label">Email</label>
                                <input type="email" class="form-control" id="emailApoderado" name="emailApoderado" readonly>
                            </div>
                            <div class="mb-3">
                                <label for="descripcion" class="form-label">Descripción</label>
                                <textarea class="form-control" id="descripcion" name="descripcion" rows="5" readonly></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Enviar Email</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <script>
            const emailModal = document.getElementById('emailModal');
            emailModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const nombreApoderado = button.getAttribute('data-nombre-apoderado');
                const nombreAlumno = button.getAttribute('data-nombre-alumno');
                const curso = button.getAttribute('data-curso');
                const pendiente = button.getAttribute('data-pendiente');
                const email = button.getAttribute('data-email');
                 const colegioNombre = button.getAttribute('data-nombre-colegio');
        
                const modalNombre = emailModal.querySelector('#nombreApoderado');
                const modalEmail = emailModal.querySelector('#emailApoderado');
                const modalDescripcion = emailModal.querySelector('#descripcion');
        
                modalNombre.value = nombreApoderado;
                modalEmail.value = email;
                modalDescripcion.value = `Estimado/a ${nombreApoderado},\n\nLe recordamos que mantiene una deuda pendiente para el alumno/a ${nombreAlumno}, que pertenece al curso ${curso} del ${colegioNombre}. El monto de la deuda es de $${pendiente}.- \nPor favor regularizar por los canales habilitados. \n\nSin otro particular, se despide \nDelegados del curso \n${curso}.`;
            });
        </script>
    
     <!-- Paginación -->
    <nav>
        <ul class="pagination justify-content-center">
            <?php if ($pagina_actual2 > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?pagina=<?= $pagina_actual2 - 1 ?>" aria-label="Anterior">
                        <span aria-hidden="true">&laquo;</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_paginas2; $i++): ?>
                <li class="page-item <?= $i === $pagina_actual2 ? 'active' : '' ?>">
                    <a class="page-link" href="?pagina=<?= $i ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>

            <?php if ($pagina_actual2 < $total_paginas2): ?>
                <li class="page-item">
                    <a class="page-link" href="?pagina=<?= $pagina_actual + 1 ?>" aria-label="Siguiente">
                        <span aria-hidden="true">&raquo;</span>
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>

  </div>
   <?php include '../include/footer.php'; ?>
</div>

<script>
const ctx = document.getElementById('graficoMensual').getContext('2d');
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'],
    datasets: [
      {
        label: 'Pagos',
        data: <?= json_encode(array_values($pagos_mes)) ?>,
        backgroundColor: '#198754'
      },
      {
        label: 'Gastos',
        data: <?= json_encode(array_values($gastos_mes)) ?>,
        backgroundColor: '#DC3545'
      }
    ]
  },
  options: {
    responsive: true,
    plugins: {
      legend: { position: 'bottom' }
    }
  }
});
</script>
<script>
    // Espera 5 segundos, luego aplica la clase 'hidden' para iniciar la animación
    setTimeout(function() {
        var mensajeDiv = document.getElementById('mensaje');
        if (mensajeDiv) {
            mensajeDiv.classList.add('hidden'); // Agrega la clase para desvanecer
            setTimeout(function() {
                mensajeDiv.style.display = 'none'; // Oculta completamente después de la animación
            }, 1000); // Espera 1 segundo adicional para completar la animación
        }
    }, 5000); // Tiempo en milisegundos (5000 ms = 5 segundos)
</script>

<script>
    // Mostrar el select al hacer clic en "Cambiar curso"
    document.getElementById('btn-cambiar-curso').addEventListener('click', function(event) {
        event.preventDefault(); // Evitar el comportamiento por defecto del botón
        document.getElementById('curso-actual-text').style.display = 'none'; // Ocultar el texto del curso actual
        document.getElementById('btn-cambiar-curso').style.display = 'none'; // Ocultar el botón de cambiar curso
        document.getElementById('cursoForm').style.display = 'block'; // Mostrar el formulario de selección de curso
    });
</script>
</body>
</html>
