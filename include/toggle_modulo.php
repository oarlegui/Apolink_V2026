<?php

require 'conexion.php';
require 'seguridad.php';
require 'get_assigned_courses.php';
require 'get_modulos.php';

// Verificar si el contenido de la solicitud es JSON
if ($_SERVER['CONTENT_TYPE'] === 'application/json') {
    // Leer el cuerpo de la solicitud
    $input = json_decode(file_get_contents('php://input'), true);

    if (isset($input['id'], $input['activo'])) {
        $modulo_id = (int) $input['id'];
        $activo = (int) $input['activo'];

        

        if ($conn->connect_error) {
            echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos.']);
            exit;
        }

        // Actualizar el estado del módulo
        $sql = "UPDATE curso_modulo SET activo = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $activo, $modulo_id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No se pudo actualizar el módulo.']);
        }

        $stmt->close();
        $conn->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Parámetros inválidos.']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Solicitud inválida.']);
}
?>