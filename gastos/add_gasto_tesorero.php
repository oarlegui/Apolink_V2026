<?php
session_start();
require '../include/conexion.php';
require '../include/seguridad.php';
require '../include/log_auditoria.php';

ini_set('display_errors', 1); 
error_reporting(E_ALL); 

require_login();
$usuario_id = $_SESSION['usuario_id'];
$rol = $_SESSION['rol'];

// Solo admin y tesorero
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

// Obtener curso_id por GET
if (!isset($_GET['curso_id']) || !is_numeric($_GET['curso_id'])) {
    die("Curso no válido");
}
$curso_id = intval($_GET['curso_id']);

// Obtener nombre del curso
$stmt_curso = $conn->prepare("SELECT nombre FROM cursos WHERE id = ?");
$stmt_curso->bind_param("i", $curso_id);
$stmt_curso->execute();
$curso_nombre = $stmt_curso->get_result()->fetch_assoc()['nombre'] ?? 'Curso no encontrado';

// Obtener categorías existentes
$res_categorias = $conn->query("SELECT DISTINCT categoria FROM gastos WHERE curso_id = $curso_id ORDER BY categoria");
$categorias = [];
while($cat = $res_categorias->fetch_assoc()) {
    if (!empty($cat['categoria'])) $categorias[] = $cat['categoria'];
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoria = trim($_POST['categoria_nueva']) !== "" ? trim($_POST['categoria_nueva']) : $_POST['categoria'];
    $monto = floatval($_POST['monto']);
    $fecha = $_POST['fecha'];
    $descripcion = $_POST['descripcion'];
    $quien_hizo = trim($_POST['quien_hizo']);
    $numero_comprobante = trim($_POST['numero_comprobante']);
    $metodo = $_POST['metodo'];
    $estado = $_POST['estado'];
    
    
if (empty($archivo_comprobante)) {
    $archivo_comprobante = "Sin Comprobante"; // o puedes usar "Sin comprobante" si prefieres
}
    // Subida de archivo
    $archivo_comprobante = null;
    if (!empty($_FILES['archivo_comprobante']['name'])) {
        $target_dir = "../uploads/gastos/";
        if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $ext = pathinfo($_FILES['archivo_comprobante']['name'], PATHINFO_EXTENSION);
        $nombre_archivo = "gasto_" . $curso_id . "_" . time() . "_" . rand(100,999) . "." . $ext;
        $target_file = $target_dir . $nombre_archivo;

        $allowed = ['pdf','jpg','jpeg','png','doc','docx'];
        if(in_array(strtolower($ext), $allowed)) {
            if(move_uploaded_file($_FILES['archivo_comprobante']['tmp_name'], $target_file)) {
                $archivo_comprobante = "uploads/gastos/" . $nombre_archivo;
            } else {
                $error = "No se pudo subir el archivo comprobante.";
            }
        } else {
            $error = "Tipo de archivo no permitido.";
        }
    }

    // Solo insertar si no hay error de archivo
    if (!$error) {
        $stmt = $conn->prepare("INSERT INTO gastos (curso_id, categoria, monto, fecha, descripcion, quien_hizo, registrado_por, archivo_comprobante, numero_comprobante, metodo, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isdssssssss", $curso_id, $categoria, $monto, $fecha, $descripcion, $quien_hizo, $usuario_id, $archivo_comprobante, $numero_comprobante, $metodo, $estado);
        $stmt->execute();

        log_accion($conn, $usuario_id, 'crear', 'gastos', "Registró gasto de $monto en $categoria ($descripcion) para el curso $curso_id");

        $success = "Gasto guardado correctamente";
        // Puedes redirigir si quieres:
        // header("Location: gastos.php?curso_id=$curso_id&ok=1"); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Registrar Gasto</title>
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
    
    
<div class="container py-4">
  <h4 class="mb-4">Registrar Gasto para el curso: <span class="text-primary"><?= htmlspecialchars($curso_nombre) ?></span></h4>
  <?php if($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
  <?php if($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
  <form method="POST" class="card p-4 shadow-sm" enctype="multipart/form-data">
    <input type="hidden" name="curso_id" value="<?= htmlspecialchars($curso_id) ?>">
    <div class="mb-3">
      <label class="form-label">Categoría</label>
      <select name="categoria" class="form-select mb-2">
        <option value="">Seleccione una categoría</option>
        <?php foreach ($categorias as $cat): ?>
          <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" name="categoria_nueva" class="form-control" placeholder="O ingrese nueva categoría (opcional)">
    </div>
    <div class="mb-3">
      <label class="form-label">Monto</label>
      <input type="number" name="monto" step="0.01" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Fecha</label>
      <input type="date" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Descripción</label>
      <textarea name="descripcion" class="form-control"></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">¿Quién hizo el gasto?</label>
      <input type="text" name="quien_hizo" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Número de Comprobante</label>
      <input type="text" name="numero_comprobante" class="form-control">
    </div>
    <div class="mb-3">
      <label class="form-label">Método de Pago</label>
      <select name="metodo" class="form-select" required>
        <option value="">Seleccione método</option>
        <option value="efectivo">Efectivo</option>
        <option value="transferencia">Transferencia</option>
        <option value="cheque">Cheque</option>
        <option value="tarjeta">Tarjeta</option>
        <option value="otro">Otro</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Archivo Comprobante</label>
      <input type="file" name="archivo_comprobante" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
    </div>
    <div class="mb-3">
      <label class="form-label">Estado</label>
      <select name="estado" class="form-select" required>
        <option value="pendiente">Pendiente</option>
        <option value="aprobado">Aprobado</option>
        <option value="rechazado">Rechazado</option>
      </select>
    </div>
    <button class="btn btn-success">Guardar Gasto</button>
  </form>
  <div class="small mt-3 text-muted">
    ¿No aparece la categoría que buscas? Agrégala en el campo de nueva categoría.<br>
    Puedes adjuntar archivos PDF, imagen o documento como comprobante.
  </div>
</div>
<footer>
<?php include '../include/footer.php'; ?>
</footer>
</div>
</body>
</html>