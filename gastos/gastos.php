<?php
// archivo: gastos.php
// Muestra un listado de gastos con filtros por categoría y fecha. Solo accesible por admin, admin_curso y tesorero.

//DEBE IR OBLIGATORIAMENTE EN TODOS LOS ARCHIVOS
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require '../include/conexion.php';
require '../include/seguridad.php';
require '../include/get_assigned_courses.php';

$alumno_id = $_SESSION['alumno_id'] ?? null; // Usar el alumno seleccionado en la sesión
$apoderado_id = $_SESSION['usuario_id'] ?? null;
$colegio_id = $_SESSION['colegio_id'] ?? null;
$rol = $_SESSION['rol'];
$usuario_id = $_SESSION['usuario_id'] ?? null;
$fecha_actual = date("Y-m-d"); // Fecha actual
$curso_id = $_GET['curso_id'];
$tesorero_id = $_SESSION['usuario_id'] ?? null;

//CIERRE DE DEBE IR OBLIGATORIAMENTE EN TODOS LOS ARCHIVOS
require_login();



if (!in_array($rol, ['admin', 'admin_curso', 'tesorero', 'apoderado'])) {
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

// Variables para filtros
$condiciones = [];
$parametros = [];
$tipos = '';

// Paginación - Configuración
$registros_por_pagina = 10;
$pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$offset = ($pagina_actual - 1) * $registros_por_pagina;

// Filtrar por cursos asignados
if (in_array($rol, ['admin_curso', 'tesorero'])) {
    $cursos = get_assigned_courses($conn, $usuario_id, $rol);
    $condiciones[] = "g.curso_id = " . intval($curso_id);
}

// Filtros
$categoria = $_GET['categoria'] ?? '';
if ($categoria) {
    $condiciones[] = "g.categoria = ?";
    $parametros[] = $categoria;
    $tipos .= "s";
}

$fecha_ini = $_GET['fecha_ini'] ?? '';
$fecha_fin = $_GET['fecha_fin'] ?? '';
if ($fecha_ini && $fecha_fin) {
    $condiciones[] = "g.fecha BETWEEN ? AND ?";
    $parametros[] = $fecha_ini;
    $parametros[] = $fecha_fin;
    $tipos .= "ss";
}

$where = $condiciones ? "WHERE " . implode(" AND ", $condiciones) : "";

// Contar el total de registros para la paginación
$query_total = "SELECT COUNT(*) AS total FROM gastos g $where";
$stmt_total = $conn->prepare($query_total);
if (!empty($parametros)) {
    $stmt_total->bind_param($tipos, ...$parametros);
}
$stmt_total->execute();
$total_result = $stmt_total->get_result()->fetch_assoc();
$total_registros = $total_result['total'];
$total_paginas = ceil($total_registros / $registros_por_pagina);

// Consulta principal con paginación
$query = "SELECT g.*, c.nombre AS curso, u.nombre AS responsable
          FROM gastos g
          JOIN cursos c ON g.curso_id = c.id
          JOIN users u ON g.registrado_por = u.id
          $where
          ORDER BY g.fecha DESC
          LIMIT ?, ?";
$tipos .= "ii";
$parametros[] = $offset;
$parametros[] = $registros_por_pagina;

$stmt = $conn->prepare($query);
$stmt->bind_param($tipos, ...$parametros);
$stmt->execute();
$gastos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Gastos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../include/css/styles.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>
    
<!-- SIDEBAR -->
<?php include '../include/sidebar.php'; ?>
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

<hr/>
    
  <h4>Listado de Gastos</h4>
  <form method="GET" class="row g-2 mb-4">
    <div class="col-md-3">
      <input type="text" name="categoria" class="form-control" placeholder="Categoría" value="<?= htmlspecialchars($categoria) ?>">
    </div>
    <div class="col-md-3">
      <input type="date" name="fecha_ini" class="form-control" value="<?= htmlspecialchars($fecha_ini) ?>">
    </div>
    <div class="col-md-3">
      <input type="date" name="fecha_fin" class="form-control" value="<?= htmlspecialchars($fecha_fin) ?>">
    </div>
    <div class="col-md-3">
      <button class="btn btn-primary w-100">Filtrar</button>
    </div>
  </form>

  <table class="table table-bordered table-hover">
    <thead class="table-light">
      <tr>
        <th>Categoría</th>
        <th>Curso</th>
        <th>Monto</th>
        <th>Fecha</th>
        <th>Descripción</th>
        <th>Responsable</th>
        <?php if (in_array($rol, ['admin', 'tesorero'])): ?>
        <th>Acciones</th>
        <?php endif; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($gastos as $g): ?>
        <tr>
          <td><?= htmlspecialchars($g['categoria']) ?></td>
          <td><?= htmlspecialchars($g['curso']) ?></td>
          <td>$<?= number_format($g['monto'], 0, ',', '.') ?></td>
          <td><?= date('d-m-Y', strtotime($g['fecha'])) ?></td>
          <td><?= htmlspecialchars($g['descripcion']) ?></td>
          <td><?= htmlspecialchars($g['responsable']) ?></td>
          <?php if (in_array($rol, ['admin', 'tesorero'])): ?>
          <td>
            <a href="edit_gasto.php?id=<?= $g['id'] ?>" class="btn btn-sm btn-primary">Editar</a>
          </td> 
            <?php endif; ?>
          
        </tr>
      <?php endforeach; ?>
      <?php if (empty($gastos)): ?>
        <tr>
          <td colspan="7" class="text-center text-muted">No se encontraron gastos.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>

  <!-- Paginación -->
  <nav>
    <ul class="pagination justify-content-center">
      <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
        <li class="page-item <?= $pagina_actual == $i ? 'active' : '' ?>">
          <a class="page-link" href="?pagina=<?= $i ?>&categoria=<?= htmlspecialchars($categoria) ?>&fecha_ini=<?= htmlspecialchars($fecha_ini) ?>&fecha_fin=<?= htmlspecialchars($fecha_fin) ?>">
            <?= $i ?>
          </a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>

<?php include '../include/footer.php'; ?>

</div>
</body>
</html>