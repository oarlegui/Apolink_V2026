<?php
//$alumno_id = $_SESSION['alumno_id'];
$apoderado_id = $_SESSION['usuario_id'];
$colegio_id = $_SESSION['colegio_id'];
$rol = $_SESSION['rol'];
$usuario_id = $_SESSION['usuario_id'];
$fecha_actual = date("Y-m-d");
$dia_mes_actual = date("m-d");

// Asegúrate de tener $alumno_id inicializado si lo usas
if (!empty($alumno_id)) {
    $query1 = "SELECT curso_id FROM students WHERE id = ?";
    $stmt1 = $conn->prepare($query1);
    $stmt1->bind_param("i", $alumno_id);
    $stmt1->execute();
    $stmt1->bind_result($curso_id);
    $stmt1->fetch();
    $stmt1->close();
}

// Detectar página actual para resaltar el link activo
$current_page = basename($_SERVER['PHP_SELF']);

// Define qué links son "activos"
function isActiveLink($pages, $current_page) {
    return in_array($current_page, $pages) ? 'active' : '';
}

// Para aria-expanded (fallback accesibilidad, pero el estado real lo maneja JS/LocalStorage)
function isExpanded($menu_id, $current_page) {
    $mapping = [
        'subirPagoMenu' => ['add_pago.php','pagos.php'],
        'subirGastoMenu' => ['add_gasto.php','gastos.php'],
        'aportesExtrasMenu' => ['subir_aporte.php','aportes_extras.php'],
        'calendarioMenu' => ['calendar.php','calendar_historial.php'],
        'serviciosMenu' => ['empresas.php','patrocinadas.php'],
    ];
    return in_array($current_page, $mapping[$menu_id]) ? 'true' : 'false';
}

// Rutas para resaltar
$pagos_pages = ['add_pago.php','pagos.php'];
$gastos_pages = ['add_gasto.php','gastos.php'];
$aportes_pages = ['subir_aporte.php','aportes_extras.php'];
$calendario_pages = ['calendar.php','calendar_historial.php'];
$servicios_pages = ['empresas.php','patrocinadas.php'];
?>
<div class="sidebar text-center bg-dark text-white py-4">
  <!-- Logo Apolink -->
  <img 
    src="include/img/logo_apolink_tejido1.png" 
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
  <a href="dashboard_apoderado_v2.php" class="btn btn-outline-primary w-100 mb-2 d-flex align-items-center justify-content-start <?= isActiveLink(['dashboard_apoderado_v2.php'], $current_page) ?>">
    <span>🏠</span> <span class="ms-2">Inicio</span>
  </a>
  
  <!-- Listado de Alumnos -->
  <a href="alumnos/alumnos_list.php?curso_id=<?php echo $curso_id; ?>" class="btn btn-outline-primary w-100 mb-2 d-flex align-items-center justify-content-start <?= isActiveLink(['alumnos_list.php'], $current_page) ?>">
    <span>🎓</span> <span class="ms-2">Lista Alumnos</span>
  </a>
  
  <!-- Subir Pago (Desplegable) -->
  <button class="btn btn-outline-success w-100 mb-2 d-flex align-items-center justify-content-start <?= isActiveLink($pagos_pages, $current_page) ?>" 
    data-bs-toggle="collapse" data-bs-target="#subirPagoMenu" aria-expanded="<?= isExpanded('subirPagoMenu', $current_page) ?>">
    <span>💳</span> <span class="ms-2">Pagos</span>
  </button>
  <div class="collapse" id="subirPagoMenu">
    <a href="pagos/add_pago.php?alumno_id=<?php echo $alumno_id ?>" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start <?= isActiveLink(['add_pago.php'], $current_page) ?>">
      <span>▶</span> <span class="ms-2">Subir Pago</span>
    </a>
    <a href="pagos/pagos.php?alumno_id=<?php echo $alumno_id ?>" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start <?= isActiveLink(['pagos.php'], $current_page) ?>">
      <span>▶</span> <span class="ms-2">Historial de Pagos</span>
    </a>
  </div>
  
  <!-- Subir Gastos (Desplegable) -->
  <?php if (in_array($rol, ['admin', 'tesorero'])): ?>
  <button class="btn btn-outline-success w-100 mb-2 d-flex align-items-center justify-content-start <?= isActiveLink($gastos_pages, $current_page) ?>"
    data-bs-toggle="collapse" data-bs-target="#subirGastoMenu" aria-expanded="<?= isExpanded('subirGastoMenu', $current_page) ?>">
    <span>💳</span> <span class="ms-2">Gastos</span>
  </button>
  <div class="collapse" id="subirGastoMenu">
    <a href="gastos/add_gasto.php" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start <?= isActiveLink(['add_gasto.php'], $current_page) ?>">
      <span>▶</span> <span class="ms-2">Subir Gasto</span>
    </a>
    <a href="gastos/gastos.php?curso_id=<?php echo $curso_id; ?>" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start <?= isActiveLink(['gastos.php'], $current_page) ?>">
      <span>▶</span> <span class="ms-2">Historial de Gastos</span>
    </a>
  </div>
  <?php endif; ?>
  
  <!-- Aportes Extras (Desplegable) -->
  <button class="btn btn-outline-warning w-100 mb-2 d-flex align-items-center justify-content-start <?= isActiveLink($aportes_pages, $current_page) ?>"
    data-bs-toggle="collapse" data-bs-target="#aportesExtrasMenu" aria-expanded="<?= isExpanded('aportesExtrasMenu', $current_page) ?>">
    <span>📅</span> <span class="ms-2">Aportes Extras</span>
  </button>
  <div class="collapse" id="aportesExtrasMenu">
    <a href="aportes_extras/subir_aporte.php?alumno_id=<?php echo $alumno_id ?>" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start <?= isActiveLink(['subir_aporte.php'], $current_page) ?>">
      <span>▶</span> <span class="ms-2">Subir Aporte Extra</span>
    </a>
    <a href="aportes_extras/aportes_extras.php?alumno_id=<?php echo $alumno_id ?>" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start <?= isActiveLink(['aportes_extras.php'], $current_page) ?>">
      <span>▶</span> <span class="ms-2">Ver Aportes Extras</span>
    </a>
  </div>

  <!-- Calendario (Desplegable) -->
  <button class="btn btn-outline-secondary w-100 mb-2 d-flex align-items-center justify-content-start <?= isActiveLink($calendario_pages, $current_page) ?>"
    data-bs-toggle="collapse" data-bs-target="#calendarioMenu" aria-expanded="<?= isExpanded('calendarioMenu', $current_page) ?>">
    <span>📅</span> <span class="ms-2">Calendario</span>
  </button>
  <div class="collapse" id="calendarioMenu">
    <a href="eventos/calendar.php?curso_id=<?php echo $curso_id; ?>" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start <?= isActiveLink(['calendar.php'], $current_page) ?>">
      <span>▶</span> <span class="ms-2">Vista Mensual</span>
    </a>
    <a href="eventos/calendar_historial.php?curso_id=<?php echo $curso_id; ?>" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start <?= isActiveLink(['calendar_historial.php'], $current_page) ?>">
      <span>▶</span> <span class="ms-2">Historial</span>
    </a>
  </div>

  <!-- Servicios (Desplegable) -->
  <button class="btn btn-outline-warning w-100 mb-2 d-flex align-items-center justify-content-start <?= isActiveLink($servicios_pages, $current_page) ?>"
    data-bs-toggle="collapse" data-bs-target="#serviciosMenu" aria-expanded="<?= isExpanded('serviciosMenu', $current_page) ?>">
    <span>🏪</span> <span class="ms-2">Servicios</span>
  </button>
  <div class="collapse" id="serviciosMenu">
    <a href="empresas/empresas.php" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start <?= isActiveLink(['empresas.php'], $current_page) ?>">
      <span>▶</span> <span class="ms-2">Empresas</span>
    </a>
    <!--
    <a href="empresas/patrocinadas.php" class="btn btn-outline-light w-100 mb-1 d-flex align-items-center justify-content-start <?= isActiveLink(['patrocinadas.php'], $current_page) ?>" disabled>
      <span>▶</span> <span class="ms-2">Patrocinadas</span>
    </a>
    -->
  </div>

  <!-- Cerrar Sesión -->
  <a href="logout.php" class="btn btn-outline-danger w-100 mt-4 d-flex align-items-center justify-content-start">
    <span>🚪</span> <span class="ms-2">Cerrar sesión</span>
  </a>
</div>

<script>
// --- LocalStorage para el estado de cada menú desplegable: SOLO UNO ABIERTO A LA VEZ ---
document.addEventListener('DOMContentLoaded', function () {
  const collapses = [
    'subirPagoMenu',
    'subirGastoMenu',
    'aportesExtrasMenu',
    'calendarioMenu',
    'serviciosMenu'
  ];

  // Función para cerrar todos los menús excepto el abierto
  function closeOthers(openId) {
    collapses.forEach(function(id) {
      if (id !== openId) {
        let el = document.getElementById(id);
        if (el) {
          // Oculta usando Bootstrap API (mejor que con classList)
          let bsCollapse = bootstrap.Collapse.getOrCreateInstance(el, {toggle: false});
          bsCollapse.hide();
          localStorage.setItem('sidebar_' + id, 'hide');
          let btn = document.querySelector('[data-bs-target="#'+id+'"]');
          if(btn) btn.setAttribute('aria-expanded', 'false');
        }
      }
    });
  }

  // Inicializar estado desde localStorage (solo uno abierto)
  let opened = null;
  collapses.forEach(function(id) {
    const collapse = document.getElementById(id);
    if (!collapse) return;
    let state = localStorage.getItem('sidebar_' + id);
    if(state === 'show') {
      // Usa Bootstrap Collapse API para abrir
      let bsCollapse = bootstrap.Collapse.getOrCreateInstance(collapse, {toggle: false});
      bsCollapse.show();
      let btn = document.querySelector('[data-bs-target="#'+id+'"]');
      if(btn) btn.setAttribute('aria-expanded', 'true');
      opened = id;
    } else {
      let bsCollapse = bootstrap.Collapse.getOrCreateInstance(collapse, {toggle: false});
      bsCollapse.hide();
      let btn = document.querySelector('[data-bs-target="#'+id+'"]');
      if(btn) btn.setAttribute('aria-expanded', 'false');
    }

    // Handler para guardar estado y cerrar otros al abrir/cerrar
    collapse.addEventListener('shown.bs.collapse', function () {
      localStorage.setItem('sidebar_' + id, 'show');
      closeOthers(id);
    });
    collapse.addEventListener('hidden.bs.collapse', function () {
      localStorage.setItem('sidebar_' + id, 'hide');
    });
  });

  // Abrir automáticamente el menú relacionado a la página activa la PRIMERA vez
  <?php
    $menu_map = [
      'add_pago.php' => 'subirPagoMenu',
      'pagos.php' => 'subirPagoMenu',
      'add_gasto.php' => 'subirGastoMenu',
      'gastos.php' => 'subirGastoMenu',
      'subir_aporte.php' => 'aportesExtrasMenu',
      'aportes_extras.php' => 'aportesExtrasMenu',
      'calendar.php' => 'calendarioMenu',
      'calendar_historial.php' => 'calendarioMenu',
      'empresas.php' => 'serviciosMenu',
      'patrocinadas.php' => 'serviciosMenu'
    ];
    $menu_for_page = isset($menu_map[$current_page]) ? $menu_map[$current_page] : '';
  ?>
  <?php if ($menu_for_page): ?>
  if(!localStorage.getItem('sidebar_<?= $menu_for_page ?>')) {
    let el = document.getElementById('<?= $menu_for_page ?>');
    if(el) {
      let bsCollapse = bootstrap.Collapse.getOrCreateInstance(el, {toggle: false});
      bsCollapse.show();
    }
    closeOthers('<?= $menu_for_page ?>');
  }
  <?php endif; ?>
});
</script>
<style>
/* Resalta el botón activo */
.sidebar .btn.active,
.sidebar .btn:focus.active {
  background: #fff !important;
  color: #212529 !important;
  border-color: #0d6efd !important;
  font-weight: bold;
}
.sidebar .btn.active span,
.sidebar .btn.active .ms-2 {
  color: #0d6efd !important;
}
</style>