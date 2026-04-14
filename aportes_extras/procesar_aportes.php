<?php
require '../include/conexion.php'; // Ajustar la ruta según la estructura
session_start();


ini_set('display_errors', 1);
error_reporting(E_ALL);


// Verificar si el usuario está autenticado
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php");
    exit;
}

$alumno_id = $_GET['alumno_id']; // Usar el alumno seleccionado en la sesión
$apoderado_id = $_SESSION['usuario_id'];
$colegio_id = $_SESSION['colegio_id'];

// Obtener datos generales
$usuario_id = $_SESSION['usuario_id'];
$rol = $_SESSION['rol'];

/* Consultar el alumno asociado al apoderado
$sql_student = "
    SELECT s.id AS student_id
    FROM students s
    JOIN alumno_apoderado aa ON s.id = aa.alumno_id
    WHERE aa.apoderado_id = ?
    LIMIT 1
";
$stmt_student = $conn->prepare($sql_student);
$stmt_student->bind_param("i", $usuario_id);
$stmt_student->execute();
$result_student = $stmt_student->get_result();

if ($result_student->num_rows === 0) {
    die("No se encontró un alumno asociado al apoderado.");
}
$alumno = $result_student->fetch_assoc();
$alumno_id = $alumno['student_id']; */

// Verificar tipo de acción
if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'GET') {
    $accion = isset($_POST['accion']) ? $_POST['accion'] : $_GET['accion'];

    if ($accion === 'subir' || $accion === 'editar') {
        // Datos comunes para subir o editar
        $cantidad = $_POST['cantidad'];
        $motivo = $_POST['motivo'];
        $fecha = $_POST['fecha'];
        $numero_comprobante = $_POST['numero_comprobante'];
        $archivo_comprobante = "";

        // Manejo de archivo (si se subió)
        if (isset($_FILES['archivo_comprobante']) && $_FILES['archivo_comprobante']['error'] === UPLOAD_ERR_OK) {
            $archivo_extension = pathinfo($_FILES['archivo_comprobante']['name'], PATHINFO_EXTENSION); // Obtener extensión
            $archivo_nombre = sprintf(
                "%s_%d_%s.%s",
                $numero_comprobante,
                $alumno_id,
                date("Ymd"), // Fecha en formato YYYYMMDD
                $archivo_extension
            );
            $archivo_ruta = "../uploads/" . $archivo_nombre;
        
            if (move_uploaded_file($_FILES['archivo_comprobante']['tmp_name'], $archivo_ruta)) {
                $archivo_comprobante = $archivo_nombre; // Guardar el nombre del archivo en la variable
            } else {
                die("Error al subir el archivo.");
            }
        }



        // Limpiar y convertir el valor de cantidad
            $cantidad = str_replace(['$', '.'], '', $_POST['cantidad']); // Eliminar formato CLP
            $cantidad = floatval($cantidad); // Convertir a número decimal

        if ($accion === 'subir') {
            // Subir nuevo aporte
            $stmt = $conn->prepare("
                INSERT INTO aportes (alumno_id, cantidad, motivo, fecha, numero_comprobante, archivo_comprobante, estado, creado_por) 
                VALUES (?, ?, ?, ?, ?, ?, 'pendiente', 'apoderado')
            ");
            $stmt->bind_param("idssss", $alumno_id, $cantidad, $motivo, $fecha, $numero_comprobante, $archivo_comprobante);
            if ($stmt->execute()) {
                header("Location: aportes_extras.php?alumno_id=$alumno_id&mensaje=Aporte subido exitosamente");
            } else {
                die("Error al subir el aporte.");
            }
        } elseif ($accion === 'editar') {
            // Editar aporte existente
            $aporte_id = $_POST['id'];

            // Verificar si el aporte existe y pertenece al alumno
            $stmt = $conn->prepare("SELECT * FROM aportes WHERE id = ? AND alumno_id = ? AND estado = 'pendiente'");
            $stmt->bind_param("ii", $aporte_id, $alumno_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows === 0) {
                die("No tienes permiso para editar este aporte o el aporte ya no está pendiente.");
            }

            // Actualizar el aporte
            $sql = "UPDATE aportes SET cantidad = ?, motivo = ?, fecha = ?, numero_comprobante = ?";
            if ($archivo_comprobante) {
                $sql .= ", archivo_comprobante = ?";
            }
            $sql .= " WHERE id = ?";
            $stmt = $conn->prepare($sql);
            if ($archivo_comprobante) {
                $stmt->bind_param("dsssii", $cantidad, $motivo, $fecha, $numero_comprobante, $archivo_comprobante, $aporte_id);
            } else {
                $stmt->bind_param("dsssi", $cantidad, $motivo, $fecha, $numero_comprobante, $aporte_id);
            }
            if ($stmt->execute()) {
                header("Location: aportes_extras.php?mensaje=Aporte actualizado exitosamente");
            } else {
                die("Error al actualizar el aporte.");
            }
        }
    } elseif ($accion === 'eliminar') {
        // Eliminar un aporte
        $aporte_id = $_GET['id'];

        // Verificar si el aporte pertenece al alumno y está pendiente
        $stmt = $conn->prepare("SELECT * FROM aportes WHERE id = ? AND alumno_id = ? AND estado = 'pendiente'");
        $stmt->bind_param("ii", $aporte_id, $alumno_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            die("No tienes permiso para eliminar este aporte o ya no está pendiente.");
        }

        // Eliminar el aporte
        $stmt = $conn->prepare("DELETE FROM aportes WHERE id = ?");
        $stmt->bind_param("i", $aporte_id);
        if ($stmt->execute()) {
            header("Location: index.php?mensaje=Aporte eliminado exitosamente");
        } else {
            die("Error al eliminar el aporte.");
        }
    } elseif ($accion === 'aprobar' || $accion === 'rechazar') {
        // Aprobar o rechazar un aporte (solo tesorero)
        if ($rol !== 'tesorero') {
            die("No tienes permiso para realizar esta acción.");
        }

        $aporte_id = $_GET['id'];
        $comentario_tesorero = isset($_POST['comentario_tesorero']) ? $_POST['comentario_tesorero'] : null;
        $nuevo_estado = $accion === 'aprobar' ? 'aprobado' : 'rechazado';

        // Verificar si el aporte existe
        $stmt = $conn->prepare("SELECT * FROM aportes WHERE id = ?");
        $stmt->bind_param("i", $aporte_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            die("El aporte no existe.");
        }

        // Actualizar el estado del aporte
        $stmt = $conn->prepare("UPDATE aportes SET estado = ?, comentario_tesorero = ? WHERE id = ?");
        $stmt->bind_param("ssi", $nuevo_estado, $comentario_tesorero, $aporte_id);
        if ($stmt->execute()) {
            header("Location: index.php?alumno_id=5&mensaje=Aporte " . ucfirst($nuevo_estado) . " exitosamente");
        } else {
            die("Error al actualizar el estado del aporte.");
        }
    } else {
        die("Acción no válida.");
    }
}
?>