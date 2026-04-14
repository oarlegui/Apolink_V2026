<?php

//file name :ver_gastos.php 
//DEBE IR OBLIGATORIAMENTE EN TODOS LOS ARCHIVOS

session_start();

ini_set('display_errors', 1);
error_reporting(E_ALL);

require '../include/conexion.php';
require '../include/seguridad.php';
require '../include/get_assigned_courses.php';
//require 'include/get_modulos.php';

$alumno_id = '0'; // Usar el alumno seleccionado en la sesi贸n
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
         /* PAGINACION GASTOS */
        .pagination {
            justify-content: center;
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
                <button class="btn btn-link p-0 ms-2" data-bs-toggle="modal" data-bs-target="#cambiarCursoModal" style="font-size: 0.9rem;">Cambiar curso</button>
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

  <!-- Tarjetas resumen -->
  <div class="row my-4">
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
        <!-- Tarjeta 5 -->
        <div class="col-md-2">
            <div class="card text-white bg-secondary mb-4"  style="opacity: 0.15;" style="max-width: 18rem;">
                <div class="card-header">Pronto</div>
                <div class="card-body">
                    <h5 class="card-title">Pronto...</h5>
                    <p class="card-text">$<?= number_format(0, 0, ',', '.') ?>.-</p>
                </div>
            </div>
        </div>
        <!-- Tarjeta 5 -->
        <div class="col-md-2">
            <div class="card text-white bg-secondary mb-4"  style="opacity: 0.15;" style="max-width: 18rem;">
                <div class="card-header">Pronto</div>
                <div class="card-body">
                    <h5 class="card-title">Pronto...</h5>
                    <p class="card-text">$<?= number_format(0, 0, ',', '.') ?>.-</p>
                </div>
            </div>
        </div>
    </div>
</div>
  
</div>


<!-- GESTIÓN DE GASTOS PAGINADA -->
<?php
// PAGINACIÓN
$gastos_por_pagina = 10;
$page = isset($_GET['page']) ? max(intval($_GET['page']), 1) : 1;
$offset = ($page - 1) * $gastos_por_pagina;

// Contar total de gastos
$stmt_count = $conn->prepare("SELECT COUNT(*) as total FROM gastos WHERE curso_id = ?");
$stmt_count->bind_param("i", $curso_id_seleccionado);
$stmt_count->execute();
$res_count = $stmt_count->get_result();
$total_gastos_reg = $res_count->fetch_assoc()['total'];
$stmt_count->close();

$total_paginas = ceil($total_gastos_reg / $gastos_por_pagina);

// Obtener gastos paginados
$stmt_g = $conn->prepare("
    SELECT g.id, g.curso_id, g.estado, g.metodo, g.registrado_por, g.monto, g.fecha, g.categoria, g.descripcion, g.numero_comprobante, g.archivo_comprobante, 
           c.nombre AS curso_nombre
    FROM gastos g
    LEFT JOIN cursos c ON g.curso_id = c.id
    WHERE g.curso_id = ?
    ORDER BY g.fecha DESC
    LIMIT ? OFFSET ?
");
$stmt_g->bind_param("iii", $curso_id_seleccionado, $gastos_por_pagina, $offset);
$stmt_g->execute();
$result = $stmt_g->get_result();
$gastos = $result->fetch_all(MYSQLI_ASSOC);
$stmt_g->close();
?>

<div class="card shadow-sm p-4 mb-5">
    <h4>💼 Gestión de Gastos</h4> 
    <p>Se muestran los gastos paginados.</p>
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead class="table-light">
                <tr>
                    <th hidden>ID</th>
                    <th style="text-align: center;">Curso</th>
                    <th style="text-align: center;">Monto</th>
                    <th style="text-align: center;">Fecha de Gasto</th>
                    <th style="text-align: center;">Método</th>
                    <th style="text-align: center;">Categoría</th>
                    <th>Descripción</th>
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
                <?php foreach ($gastos as $gasto): ?>
                    <tr>
                        <td hidden><?= $gasto['id'] ?></td>
                        <td style="width: 130px;"><?= !empty($gasto['curso_nombre']) ? htmlspecialchars($gasto['curso_nombre']) : 'No disponible' ?></td>
                        <td>$<?= !empty($gasto['monto']) ? number_format($gasto['monto'], 0, ',', '.') : '0' ?></td>
                        <td><?= !empty($gasto['fecha']) ? htmlspecialchars(date('d-m-Y', strtotime($gasto['fecha']))) : 'No disponible' ?></td>
                        <td><?= !empty($gasto['metodo']) ? htmlspecialchars(ucfirst($gasto['metodo'])) : 'No disponible' ?></td>
                        <td><?= !empty($gasto['categoria']) ? htmlspecialchars($gasto['categoria']) : 'No disponible' ?></td>
                        <td><?= !empty($gasto['descripcion']) ? htmlspecialchars($gasto['descripcion']) : 'No disponible' ?></td>
                        <td style="width: 130px;">
                            <?php if (!empty($gasto['archivo_comprobante'])): ?>
                              <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalComprobante<?= $gasto['id'] ?>">
                                Ver
                            </button>
                            
                              <!-- Modal -->
                            <div class="modal fade" id="modalComprobante<?= $gasto['id'] ?>" tabindex="-1" aria-labelledby="modalComprobanteLabel<?= $gasto['id'] ?>" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="modalComprobanteLabel<?= $gasto['id'] ?>">Comprobante de Gasto #<?= $gasto['id'] ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                        </div>
                                        <div class="modal-body text-center">
                                            <?php 
                                                $archivo = htmlspecialchars($gasto['archivo_comprobante']);
                                                $extension = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));
                                                $ruta = "../" . $archivo;
                                                if(in_array($extension, ["jpg", "jpeg", "png", "gif"])) {
                                                    echo "<img src=\"$ruta\" alt=\"Comprobante\" class=\"img-fluid\" style=\"max-height:60vh;\">";
                                                } elseif($extension === "pdf") {
                                                    echo "<embed src=\"$ruta\" type=\"application/pdf\" width=\"100%\" height=\"500px\">";
                                                } else {
                                                    echo "<p>No se puede mostrar una vista previa de este comprobante.</p>";
                                                }
                                            ?>
                                        </div>
                                        <div class="modal-footer">
                                            <a href="<?= $ruta ?>" download class="btn btn-success">
                                                Descargar
                                            </a>
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <?php else: ?>
                                Comprobante no disponible
                            <?php endif; ?>
                        </td>
                        <td style="width: 90px;">
                            <?php if ($gasto['estado'] === 'por pagar'): ?>
                                <span class="badge bg-warning text-dark">Por pagar</span>
                            <?php elseif ($gasto['estado'] === 'pagado'): ?>
                                <span class="badge bg-success">Pagado</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Rechazado</span>
                            <?php endif; ?>
                        </td>
                        <td style="width: 180px;">
                            <?php if ($gasto['estado'] === 'por pagar'): ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="gasto_id" value="<?= $gasto['id'] ?>">
                                    <button type="submit" name="accion" value="pagado" class="btn btn-success btn-sm">Pagado</button>
                                </form>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="gasto_id" value="<?= $gasto['id'] ?>">
                                    <button type="submit" name="accion" value="rechazado" class="btn btn-danger btn-sm">Rechazar</button>
                                </form>
                             <?php else: ?>
                                No hay acciones pendientes.
                            <?php endif; ?> 
                        </td>    
                        <td>
                            <!-- Botón para editar, eliminar, etc (como en tu código) -->
                            <!-- ... -->
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <!-- PAGINACIÓN -->
        <?php if ($total_paginas > 1): ?>
        <nav aria-label="Gastos paginados">
            <ul class="pagination">
                <?php for($i = 1; $i <= $total_paginas; $i++): ?>
                    <li class="page-item<?= $i == $page ? ' active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>" tabindex="-1"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
    
     <?php include '../include/footer.php'; ?>
</div>

<!-- CIERRA GESTIÓN DE GASTOS -->


</div>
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
