<?php
// Incluir el archivo de conexión
require 'conexion.php'; // Asegúrate de que la ruta sea correcta


$alumno_id = $_SESSION['alumno_id']; // Usar el alumno seleccionado en la sesi贸n
$apoderado_id = $_SESSION['usuario_id'];
$colegio_id = $_SESSION['colegio_id'];
$rol = $_SESSION['rol'];
$usuario_id = $_SESSION['usuario_id'];
// Obtener la fecha actual
$fecha_actual = date("Y-m-d");
// Obtener el día y mes actual
$dia_mes_actual = date("m-d");

// Obtener el curso_id del alumno
// $alumno_id = $_GET['alumno_id'] ?? null; // Asegúrate de que el ID del alumno esté disponible
            $curso_id = null;
        
    if ($alumno_id) {
        $query_curso = "SELECT curso_id FROM students WHERE id = ?";
        $stmt_curso = $conn->prepare($query_curso);
        $stmt_curso->bind_param("i", $alumno_id);
        $stmt_curso->execute();
        $result_curso = $stmt_curso->get_result();
        $curso_id = $result_curso->fetch_assoc()['curso_id'] ?? null;
        }



// Consulta para obtener todos los módulos y su estado
$sql = "SELECT modulo, activo FROM curso_modulo WHERE curso_id = ? AND colegio_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $curso_id, $colegio_id);
$stmt->execute();
$result = $stmt->get_result();




// Almacenar los módulos en un array asociativo
$modulos = [];
while ($row = $result->fetch_assoc()) {
    $modulos[$row['modulo']] = $row['activo'];
}

$stmt->close();
//$conn->close();
?>