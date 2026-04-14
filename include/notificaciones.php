<?php
require 'conexion.php'; // Ajustar la ruta según la estructura

// Función para registrar notificaciones internas
function registrarNotificacion($conn, $usuario_id, $mensaje) {
    $stmt = $conn->prepare("INSERT INTO notificaciones (usuario_id, mensaje) VALUES (?, ?)");
    $stmt->bind_param("is", $usuario_id, $mensaje);
    $stmt->execute();
}

// Función para enviar notificaciones por correo
function enviarCorreo($destinatario, $asunto, $mensaje) {
    $cabeceras = "From: no-reply@apolink.com\r\n";
    $cabeceras .= "Content-Type: text/html; charset=UTF-8\r\n";

    // Usar mail() para enviar el correo
    if (!mail($destinatario, $asunto, $mensaje, $cabeceras)) {
        error_log("Error al enviar correo a: $destinatario");
    }
}

// Función para notificar al apoderado cuando un recibo es aprobado/rechazado
function notificarEstadoAporte($conn, $usuario_id, $estado, $comentario, $correo) {
    // Crear mensaje para la notificación interna
    $mensaje_interno = "Tu aporte ha sido <strong>" . ucfirst($estado) . "</strong>.";
    if ($comentario) {
        $mensaje_interno .= " Comentario del tesorero: \"$comentario\".";
    }
    registrarNotificacion($conn, $usuario_id, $mensaje_interno);

    // Crear mensaje para el correo electrónico
    $asunto = "Estado de tu aporte: " . ucfirst($estado);
    $mensaje_correo = "<p>Hola,</p>";
    $mensaje_correo .= "<p>El estado de tu aporte ha cambiado a <strong>" . ucfirst($estado) . "</strong>.</p>";
    if ($comentario) {
        $mensaje_correo .= "<p>Comentario del tesorero: \"$comentario\".</p>";
    }
    $mensaje_correo .= "<p>Gracias por tu colaboración.</p>";
    enviarCorreo($correo, $asunto, $mensaje_correo);
}

// Función para obtener todas las notificaciones internas de un usuario
function obtenerNotificaciones($conn, $usuario_id) {
    $stmt = $conn->prepare("SELECT id, mensaje, leido, fecha_creacion FROM notificaciones WHERE usuario_id = ? ORDER BY fecha_creacion DESC");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    return $stmt->get_result();
}
?>