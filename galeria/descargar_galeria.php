<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require '../include/conexion.php';
require '../include/seguridad.php';

$galeria_id = $_GET['galeria_id'] ?? null;

if (!$galeria_id) {
    die("ID de galería no especificado.");
}

// Obtener imágenes de la galería
$stmt = $conn->prepare("SELECT ruta_imagen FROM imagenes_galeria WHERE galeria_id = ?");
$stmt->bind_param("i", $galeria_id);
$stmt->execute();
$imagenes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

if (empty($imagenes)) {
    die("No hay imágenes para descargar.");
}

// Crear un archivo ZIP
$zip = new ZipArchive();
$zip_nombre = "Apolink_Galeria_$galeria_id.zip";

if ($zip->open($zip_nombre, ZipArchive::CREATE) !== TRUE) {
    die("No se pudo crear el archivo ZIP.");
}

foreach ($imagenes as $img) {
    $ruta = '../' . $img['ruta_imagen'];
    if (file_exists($ruta)) {
        $zip->addFile($ruta, basename($ruta));
    }
}

$zip->close();

// Forzar descarga del archivo ZIP
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $zip_nombre . '"');
header('Content-Length: ' . filesize($zip_nombre));
readfile($zip_nombre);

// Eliminar el archivo ZIP después de la descarga
unlink($zip_nombre);
exit;
?>