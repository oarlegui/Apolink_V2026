<?php
// Verifica si se recibieron los datos del formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Obtener datos del formulario
    $nombreApoderado = htmlspecialchars($_POST['nombreApoderado']);
    $emailApoderado = htmlspecialchars($_POST['emailApoderado']);
    $descripcion = htmlspecialchars($_POST['descripcion']);

    // Validar que los datos no estén vacíos
    if (!empty($nombreApoderado) && !empty($emailApoderado) && !empty($descripcion)) {
        // Configuración del correo
        $asunto = "Recordatorio de Deuda Pendiente con el Curso - Sistema Apolink";
        $cabeceras = "From: no-reply@apolink.cl\r\n";
        $cabeceras .= "Reply-To: no-reply@apolink.clm\r\n";
        $cabeceras .= "Content-Type: text/plain; charset=UTF-8\r\n";

        // Enviar el correo
        $enviado = mail($emailApoderado, $asunto, $descripcion, $cabeceras);

        // Verificar si el correo se envió correctamente
        if ($enviado) {
            echo "<script>alert('El correo se ha enviado correctamente.'); window.location.href = '../dashboard_tesorero.php';</script>";
        } else {
            echo "<script>alert('Hubo un error al enviar el correo. Por favor, inténtelo nuevamente.'); window.history.back();</script>";
        }
    } else {
        // Si faltan datos, mostrar un mensaje de error
        echo "<script>alert('Faltan datos para enviar el correo. Por favor, complete todos los campos.'); window.history.back();</script>";
    }
} else {
    // Si no se accede por POST, redirigir a la página principal
    header('Location: ../dashboard_tesorero.php');
    exit();
}