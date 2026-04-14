<?php
//archivo: aportes_extras.php

session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require '../include/conexion.php';
require '../include/seguridad.php';
require '../include/get_assigned_courses.php';

$usuario_id = $_SESSION['usuario_id'];
$colegio_id = $_SESSION['colegio_id'];
$rol = $_SESSION['rol'];

// Seguridad: solo tesorero o apoderado
require_login();
require_rol(['tesorero', 'apoderado']);

// --- Selección de curso (para tesorero) ---
$cursos_asignados = get_assigned_courses($conn, $usuario_id, $rol);

// Si es tesorero, puede elegir el curso
if ($rol === 'tesorero') {
    // Selecciona curso por GET o por el primero disponible
    $curso_id = isset($_GET['curso_id']) ? intval($_GET['curso_id']) : ($cursos_asignados[0] ?? null);
} else {
    // Apoderado: curso del alumno seleccionado
    $alumno_id = isset($_GET['alumno_id']) ? intval($_GET['alumno_id']) : null;
    // Obtener curso del alumno
    $stmt = $conn->prepare("SELECT curso_id FROM students WHERE id = ?");
    $stmt->bind_param("i", $alumno_id);
    $stmt->execute();
    $curso_id = $stmt->get_result()->fetch_assoc()['curso_id'] ?? null;
}

// --- Filtros ---
$fecha_inicio = $_GET['fecha_inicio'] ?? null;
$fecha_fin = $_GET['fecha_fin'] ?? null;
$descripcion = $_GET['descripcion'] ?? null;

// --- Consulta base ---
$sql_base = "
    SELECT ae.*, a.nombre AS alumno_nombre, a.primer_apellido, a.segundo_apellido, c.nombre AS curso_nombre
    FROM aportes ae
    JOIN students a ON ae.alumno_id = a.id
    JOIN cursos c ON a.curso_id = c.id
    WHERE a.curso_id = ?
";

// --- Filtros adicionales ---
$params = [$curso_id];
$types = 'i';

if (!empty($fecha_inicio) && !empty($fecha_fin)) {
    $sql_base .= " AND ae.fecha BETWEEN ? AND ?";
    $params[] = $fecha_inicio;
    $params[] = $fecha_fin;
    $types .= 'ss';
}

if (!empty($descripcion)) {
    $sql_base .= " AND ae.motivo LIKE ?";
    $params[] = '%' . $descripcion . '%';
    $types .= 's';
}

// --- Paginación ---
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;
$offset = ($page - 1) * $limit;
$sql_base_count = $sql_base; // Para total registros

$sql_base .= " ORDER BY ae.fecha DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

// --- Total registros (sin LIMIT) ---
$stmt_total = $conn->prepare("SELECT COUNT(*) as total FROM aportes ae JOIN students a ON ae.alumno_id = a.id WHERE a.curso_id = ?");
$stmt_total->bind_param("i", $curso_id);
$stmt_total->execute();
$total_records = $stmt_total->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ($total_records > 0) ? ceil($total_records / $limit) : 1;

// --- Consulta de aportes extras ---
$stmt = $conn->prepare($sql_base);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// --- Calculo de totales para el curso ---
$current_month = date('Y-m');
$current_year = date('Y');

$stmt_month = $conn->prepare("
    SELECT SUM(ae.cantidad) AS total_mes 
    FROM aportes ae
    JOIN students s ON ae.alumno_id = s.id
    WHERE DATE_FORMAT(ae.fecha, '%Y-%m') = ? AND s.curso_id = ?
");
$stmt_month->bind_param("si", $current_month, $curso_id);
$stmt_month->execute();
$total_mes = $stmt_month->get_result()->fetch_assoc()['total_mes'] ?? 0;

$stmt_year = $conn->prepare("
    SELECT SUM(ae.cantidad) AS total_anual
    FROM aportes ae
    JOIN students s ON ae.alumno_id = s.id
    WHERE YEAR(ae.fecha) = ? AND s.curso_id = ?
");
$stmt_year->bind_param("si", $current_year, $curso_id);
$stmt_year->execute();
$total_anual = $stmt_year->get_result()->fetch_assoc()['total_anual'] ?? 0;

$stmt_pending = $conn->prepare("
    SELECT SUM(ae.cantidad) AS total_pendientes
    FROM aportes ae
    JOIN students s ON ae.alumno_id = s.id
    WHERE ae.estado = 'pendiente' AND s.curso_id = ?
");
$stmt_pending->bind_param("i", $curso_id);
$stmt_pending->execute();
$total_pendientes = $stmt_pending->get_result()->fetch_assoc()['total_pendientes'] ?? 0;

// Calcular aportes por mes para gráfico
$stmt_mensual = $conn->prepare("
    SELECT DATE_FORMAT(ae.fecha, '%Y-%m') AS mes, SUM(ae.cantidad) AS total
    FROM aportes ae
    JOIN students s ON ae.alumno_id = s.id
    WHERE s.curso_id = ?
    GROUP BY mes
    ORDER BY mes ASC
");
$stmt_mensual->bind_param("i", $curso_id);
$stmt_mensual->execute();
$result_mensual = $stmt_mensual->get_result();
$aportes_por_mes = [];
while ($row = $result_mensual->fetch_assoc()) {
    $aportes_por_mes[$row['mes']] = $row['total'];
}

// --- Cursos disponibles para tesorero (select) ---
$stmt_cursos = $conn->prepare("
    SELECT id, nombre FROM cursos WHERE id IN (" . implode(',', array_map('intval', $cursos_asignados)) . ")
");
$stmt_cursos->execute();
$cursos_result = $stmt_cursos->get_result();
$cursos_disponibles = $cursos_result->fetch_all(MYSQLI_ASSOC);

// --- Configurar idioma para fechas ---
setlocale(LC_TIME, 'es_ES.UTF-8');
$formatter = new IntlDateFormatter('es_ES', IntlDateFormatter::FULL, IntlDateFormatter::NONE);
$formatter->setPattern('d \'de\' MMMM \'de\' yyyy');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Aportes Extras - Tesorero</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../include/css/styles.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<body>
<?php include '../include/sidebar_dashboard_tesorero.php'; ?>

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


<div class="main container py-4">
    <h3>Aportes Extras del Curso</h3>
    
    <?php if ($rol === 'tesorero'): 
    
            // Después de obtener $curso_id
            $stmt_curso = $conn->prepare("SELECT nombre FROM cursos WHERE id = ?");
            $stmt_curso->bind_param("i", $curso_id);
            $stmt_curso->execute();
            $curso_nombre = $stmt_curso->get_result()->fetch_assoc()['nombre'] ?? '';

            ?>
        <form method="GET" class="row g-3 mb-3">
            <div class="col-md-3">
                <label for="curso_id" class="form-label">Curso</label>
                <label for="curso_nombre" class="form-label">Curso</label>
                <input type="text" id="curso_nombre" class="form-control" value="<?= htmlspecialchars($curso_nombre ?? '') ?>" readonly>
            </div>
            <div class="col-md-3">
                <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control" value="<?= htmlspecialchars($fecha_inicio ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label for="fecha_fin" class="form-label">Fecha Fin</label>
                <input type="date" id="fecha_fin" name="fecha_fin" class="form-control" value="<?= htmlspecialchars($fecha_fin ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label for="descripcion" class="form-label">Descripción</label>
                <input type="text" id="descripcion" name="descripcion" class="form-control" placeholder="Buscar descripción..." value="<?= htmlspecialchars($descripcion ?? '') ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary w-100">Filtrar</button>
                <button type="button" class="btn btn-secondary w-100" onclick="limpiarFiltros()">Limpiar</button>
            </div>
        </form>
    <?php endif; ?>

    <!-- Resumen -->
    <div class="row mb-3">
        <div class="col-md-4">
            <div class="card card-summary mes">
                <div class="card-body">
                    <span class="icon">📅</span>
                    Aporte extras mensual: $<?= number_format($total_mes, 0, ',', '.') ?>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-summary anual">
                <div class="card-body">
                    <span class="icon">📈</span>
                    Aporte extras anual: $<?= number_format($total_anual, 0, ',', '.') ?>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-summary pendientes">
                <div class="card-body">
                    <span class="icon">⏳</span>
                    Pendientes por aprobar: $<?= number_format($total_pendientes, 0, ',', '.') ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Gráfico -->
    <div class="chart-container mb-4">
        <canvas id="aportesChart"></canvas>
    </div>

    <!-- Tabla de aportes -->
    <table class="table table-bordered table-hover">
        <thead>
            <tr>
                <th>Alumno</th>
                <th>Cantidad</th>
                <th>Motivo</th>
                <th>Fecha</th>
                <th>Estado</th>
                <th>Comprobante</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['alumno_nombre'] . ' ' . $row['primer_apellido'] . ' ' . $row['segundo_apellido']) ?></td>
                    <td>$<?= number_format($row['cantidad'], 0, ',', '.') ?></td>
                    <td><?= htmlspecialchars($row['motivo']) ?></td>
                    <td><?= $formatter->format(new DateTime($row['fecha'])) ?></td>
                    <td>
                        <?php
                            if ($row['estado'] === 'aprobado') {
                                echo '<span class="badge bg-success">APROBADO</span>';
                            } elseif ($row['estado'] === 'pendiente') {
                                echo '<span class="badge bg-info">PENDIENTE</span>';
                            } elseif ($row['estado'] === 'rechazado') {
                                echo '<span class="badge bg-danger">RECHAZADO</span>';
                            }
                        ?>
                    </td>
                    <td class="text-center">
                        <?php if (!empty($row['archivo_comprobante'])): ?>
                            <a href="../uploads/<?= htmlspecialchars($row['archivo_comprobante']) ?>" target="_blank" title="Ver comprobante">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-file-earmark-pdf-fill" viewBox="0 0 16 16">
                                    <path d="M5.523 12.424q.21-.124.459-.238a8 8 0 0 1-.45.606c-.28.337-.498.516-.635.572l-.035.012a.3.3 0 0 1-.026-.044c-.056-.11-.054-.216.04-.36.106-.165.319-.354.647-.548m2.455-1.647q-.178.037-.356.078a21 21 0 0 0 .5-1.05 12 12 0 0 0 .51.858q-.326.048-.654.114m2.525.939a4 4 0 0 1-.435-.41q.344.007.612.054c.317.057.466.147.518.209a.1.1 0 0 1 .026.064.44.44 0 0 1-.06.2.3.3 0 0 1-.094.124.1.1 0 0 1-.069.015c-.09-.003-.258-.066-.498-.256M8.278 6.97c-.04.244-.108.524-.2.829a5 5 0 0 1-.089-.346c-.076-.353-.087-.63-.046-.822.038-.177.11-.248.196-.283a.5.5 0 0 1 .145-.04c.013.03.028.092.032.198q.008.183-.038.465z"/>
                                    <path fill-rule="evenodd" d="M4 0h5.293A1 1 0 0 1 10 .293L13.707 4a1 1 0 0 1 .293.707V14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V2a2 2 0 0 1 2-2m5.5 1.5v2a1 1 0 0 0 1 1h2zM4.165 13.668c.09.18.23.343.438.419.207.075.412.04.58-.03.318-.13.635-.436.926-.786.333-.401.683-.927 1.021-1.51a11.7 11.7 0 0 1 1.997-.406c.3.383.61.713.91.95.28.22.603.403.934.417a.86.86 0 0 0 .51-.138c.155-.101.27-.247.354-.416.09-.181.145-.37.138-.563a.84.84 0 0 0-.2-.518c-.226-.27-.596-.4-.96-.465a5.8 5.8 0 0 0-1.335-.05 11 11 0 0 1-.98-1.686c.25-.66.437-1.284.52-1.794.036-.218.055-.426.048-.614a1.24 1.24 0 0 0-.127-.538.7.7 0 0 0-.477-.365c-.202-.043-.41 0-.601.077-.377.15-.576.47-.651.823-.073.34-.04.736.046 1.136.088.406.238.848.43 1.295a20 20 0 0 1-1.062 2.227 7.7 7.7 0 0 0-1.482.645c-.37.22-.699.48-.897.787-.21.326-.275.714-.08 1.103"/>
                                </svg>
                            </a>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($row['estado'] === 'pendiente'): ?>
                            <a href="procesar_aportes.php?accion=aprobar&id=<?= $row['id'] ?>" class="btn btn-success btn-sm">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-check-circle" viewBox="0 0 16 16">
                                    <path d="M8 15A7 7 0 1 0 8 1a7 7 0 0 0 0 14zm0 1A8 8 0 1 1 8 0a8 8 0 0 1 0 16z"/>
                                    <path d="M10.97 6.97a.75.75 0 0 0-1.07-1.05L7.477 8.36 6.383 7.266a.75.75 0 1 0-1.06 1.06l1.5 1.5a.75.75 0 0 0 1.06 0l3-3z"/>
                                </svg>
                            </a>
                            <a href="procesar_aportes.php?accion=rechazar&id=<?= $row['id'] ?>" class="btn btn-danger btn-sm">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-x-circle" viewBox="0 0 16 16">
                                    <path d="M8 15A7 7 0 1 0 8 1a7 7 0 0 0 0 14zm0 1A8 8 0 1 1 8 0a8 8 0 0 1 0 16z"/>
                                    <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z"/>
                                </svg>
                            </a>
                        <?php elseif ($row['estado'] === 'aprobado'): ?>
                            <span class="badge bg-success">Aceptado</span>
                        <?php elseif ($row['estado'] === 'rechazado'): ?>
                            <span class="badge bg-danger">Rechazado</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center">No se encontraron aportes extras.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Paginación -->
    <nav>
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link" href="?curso_id=<?= $curso_id ?>&page=<?= $i ?>&limit=<?= $limit ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>

    <footer class="mt-5">
        <?php include '../include/footer.php'; ?>
    </footer>
</div>
</div>

<script>
function limpiarFiltros() {
    document.getElementById('fecha_inicio').value = '';
    document.getElementById('fecha_fin').value = '';
    document.getElementById('descripcion').value = '';
    document.getElementById('filtrosForm').submit(); // Si deseas limpiar y recargar la página
    // Si prefieres solo limpiar los campos sin recargar, comenta la línea de arriba.
}
</script>

<script>
const aportesPorMes = <?= json_encode($aportes_por_mes) ?>;
const labels = Object.keys(aportesPorMes);
const data = Object.values(aportesPorMes);

const ctx = document.getElementById('aportesChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: labels.map(label => {
            const [year, month] = label.split('-');
            return `${month}-${year}`;
        }),
        datasets: [{
            label: 'Aportes Mensuales',
            data: data,
            backgroundColor: 'rgba(40, 167, 69, 0.6)',
            borderColor: 'rgba(40, 167, 69, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                title: { display: true, text: 'Monto ($)' }
            },
            x: {
                title: { display: true, text: 'Mes' }
            }
        }
    }
});
</script>
</body>
</html>