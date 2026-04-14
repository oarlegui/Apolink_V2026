<!-- file: sidebar_dashboard_tesorero.php -->

<?php
$alumno_id = $_POST['alumno_id'] ?? null; // Usar el alumno seleccionado en la sesi贸n
$apoderado_id = $_SESSION['usuario_id'];
$colegio_id = $_SESSION['colegio_id'];
$rol = $_SESSION['rol'];
$usuario_id = $_SESSION['usuario_id'];
// Obtener la fecha actual
$fecha_actual = date("Y-m-d");
// Obtener el día y mes actual
$dia_mes_actual = date("m-d");
$tesorero_id = $_SESSION['usuario_id'];


// Coloca esto antes de cualquier HTML
if (!isset($base_url)) {
    // Cambia esto por la URL base de tu sistema:
    $base_url = '/apolink/apolink_v2/ApolinkV2'; // SIN slash al final
}


    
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


$curso_id_seleccionado = $_POST['curso_seleccionado'] ?? $cursos[0]['course_id'];

 // Consulta para obtener el ID del curso asignado al alumno
 if (!empty($alumno_id)) {
    $query1 = "SELECT curso_id FROM students WHERE id = ?";
    $stmt1 = $conn->prepare($query1);
    $stmt1->bind_param("i", $alumno_id);
    $stmt1->execute();
    $stmt1->bind_result($curso_id);
    $stmt1->fetch();
    $stmt1->close();
   
    }
?>


<div class="sidebar text-center bg-dark text-white py-4">
  <!-- Logo Apolink -->
  <img 
    src="<?= $base_url ?>/include/img/logo_apolink_tejido1.png" 
    alt="Apolink Logo" 
    class="img-fluid mb-4" 
    style="max-height: 150px; transition: filter 0.5s;" 
    onmouseover="this.style.filter='brightness(1.5)'" 
    onmouseout="this.style.filter='brightness(1)'">
  
  <!-- Perfil del Usuario -->
  <p class="text mb-3">
    Perfil: <strong><?= ucfirst($_SESSION['rol'] ?? 'Invitado') ?></strong>
  </p>

 <!-- Navegación -->
        <a href="<?= $base_url ?>/dashboard_tesorero.php" class="btn btn-outline-primary w-100 mb-2 d-flex align-items-center justify-content-start">
          <span>🏠</span> <span class="ms-2">Inicio</span>
        </a>
        
<!-- Listado de Alumnos -->
        <a href="<?= $base_url ?>/alumnos/alumnos_list_tesorero.php?curso_id=<?= $curso_id_seleccionado ?>" class="btn btn-outline-danger w-100 mb-2 d-flex align-items-center justify-content-start">
          <span>🎓</span> <span class="ms-2">Lista Alumnos</span>
        </a>
        
<!-- Subir Pago (Desplegable) -->
        <button class="btn btn-outline-success w-100 mb-2 d-flex align-items-center justify-content-start" data-bs-toggle="collapse" data-bs-target="#subirPagoMenu" aria-expanded="false">
          <span>💰</span> <span class="ms-2">Pagos</span>
        </button>
        <div class="collapse" id="subirPagoMenu">
          <a href="<?= $base_url ?>/pagos/add_pago_tesorero.php" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start">
            <span>▶</span> <span class="ms-2">Subir Pago</span>
          </a>
          <a href="<?= $base_url ?>/pagos/pagos_tesorero.php" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start">
            <span>▶</span> <span class="ms-2">Historial de Pagos</span>
          </a>
        </div>
        
<!-- Subir Gastos (Desplegable) -->
        <?php if (in_array($rol, ['admin', 'tesorero'])): ?>
        <button class="btn btn-outline-info w-100 mb-2 d-flex align-items-center justify-content-start" data-bs-toggle="collapse" data-bs-target="#subirGastoMenu" aria-expanded="false">
          <span>💸</span> <span class="ms-2">Gastos</span>
        </button>
        <div class="collapse" id="subirGastoMenu">
          <a href="<?= $base_url ?>/gastos/add_gasto_tesorero.php?curso_id=<? echo $curso_id_seleccionado; ?>" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start">
            <span>▶</span> <span class="ms-2">Subir Gasto</span>
          </a>
          <a href="<?= $base_url ?>/gastos/gastos.php?curso_id=<? echo $curso_id_seleccionado; ?>" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start">
            <span>▶</span> <span class="ms-2">Historial de Gastos</span>
          </a>
        </div>
        <?php endif; ?>
        
<!-- Manejo de Apoderados (Desplegable) -->
        <?php if (in_array($rol, ['admin', 'admin_curso', 'tesorero'])): ?>
        <button class="btn btn-outline-secondary w-100 mb-2 d-flex align-items-center justify-content-start" data-bs-toggle="collapse" data-bs-target="#apoderados" aria-expanded="false">
          <span>🦸‍♀️</span> <span class="ms-2">Apoderados</span>
        </button>
        <div class="collapse" id="apoderados">
          <a href="<?= $base_url ?>/apoderados/admin_apoderados/apoderado_create.php" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start">
            <span>▶</span> <span class="ms-2">Ingreso Apoderados</span>
          </a>
         <!-- <a href="<?= $base_url ?>/gastos/gastos.php?curso_id=<? echo $curso_id_seleccionado; ?>" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start">
            <span>▶</span> <span class="ms-2">Historial de Gastos</span>
          </a>-->
        </div>
        <?php endif; ?>        
        
<!-- Aportes Extras (Desplegable) -->
        <button class="btn btn-outline-warning w-100 mb-2 d-flex align-items-center justify-content-start" data-bs-toggle="collapse" data-bs-target="#aportesExtrasMenu" aria-expanded="false">
          <span>📅</span> <span class="ms-2">Aportes Extras</span>
        </button>
        <div class="collapse" id="aportesExtrasMenu">
          <a href="<?= $base_url ?>/aportes_extras/aportes_extras_tesorero.php?curso_id=<? echo $curso_id_seleccionado; ?>" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start">
            <span>▶</span> <span class="ms-2">Ver Aportes Extras</span>
          </a>
          <a href="<?= $base_url ?>/aportes_extras/subir_aporte.php?alumno_id=<?= $alumno_id ?>" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start">
            <span>▶</span> <span class="ms-2">Subir Aporte Extra</span>
          </a>
        </div>
        
<!-- Calendario (Desplegable) -->
        <button class="btn btn-outline-secondary w-100 mb-2 d-flex align-items-center justify-content-start" data-bs-toggle="collapse" data-bs-target="#calendarioMenu" aria-expanded="false">
          <span>📅</span> <span class="ms-2">Calendario</span>
        </button>
        <div class="collapse" id="calendarioMenu">
          <a href="<?= $base_url ?>/eventos/calendar.php" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start">
            <span>▶</span> <span class="ms-2">Vista Mensual</span>
          </a>
        </div>
        
<!-- Servicios (Desplegable) -->
        <button class="btn btn-outline-warning w-100 mb-2 d-flex align-items-center justify-content-start" data-bs-toggle="collapse" data-bs-target="#serviciosMenu" aria-expanded="false">
          <span>🏪</span> <span class="ms-2">Servicios</span>
        </button>
        <div class="collapse" id="serviciosMenu">
          <a href="<?= $base_url ?>/empresas/empresas_tesorero.php" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start">
            <span>▶</span> <span class="ms-2">Empresas</span>
          </a>
        </div>
        
<!-- Cerrar Sesión -->
        <a href="<?= $base_url ?>/logout.php" class="btn btn-outline-danger w-100 mt-4 d-flex align-items-center justify-content-start">
          <span>🚪</span> <span class="ms-2">Cerrar sesión</span>
        </a>
</div>