<?php
session_start();
require_once 'conexion.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['codigo_usuario'])) {
    echo json_encode(["success" => false, "mensaje" => "No hay sesión activa"]);
    exit;
}

if (!isset($_POST['id_insumo']) || !isset($_POST['fecha_fin'])) {
    echo json_encode(["success" => false, "mensaje" => "Faltan datos requeridos"]);
    exit;
}

$id_insumo = $_POST['id_insumo'];
$fecha_fin = $_POST['fecha_fin'];
$fecha_inicio = date('Y-m-d'); 
$fecha_solicitud = date('Y-m-d H:i:s'); 
$codigo_usuario = $_SESSION['codigo_usuario'];

try {
    $stmt = $conexion->prepare("SELECT cantidad_disponible FROM insumos WHERE id_insumo = ?");
    if (!$stmt) {
        throw new Exception("Error al preparar la consulta de disponibilidad: " . $conexion->error);
    }
    
    $stmt->bind_param("i", $id_insumo);
    if (!$stmt->execute()) {
        throw new Exception("Error al ejecutar la consulta de disponibilidad: " . $stmt->error);
    }
    
    $resultado = $stmt->get_result();
    $row = $resultado->fetch_assoc();

    if (!$row || $row['cantidad_disponible'] < 1) {
        echo json_encode(["success" => false, "mensaje" => "No hay insumos disponibles"]);
        exit;
    }

    $stmt = $conexion->prepare("INSERT INTO reserva (fecha_inicio, fecha_fin, fecha_solicitud, estado, id_insumo, codigo_usuario) VALUES (?, ?, ?, 'pendiente', ?, ?)");
    if (!$stmt) {
        throw new Exception("Error al preparar la inserción de reserva: " . $conexion->error);
    }

    $stmt->bind_param("sssss", $fecha_inicio, $fecha_fin, $fecha_solicitud, $id_insumo, $codigo_usuario);
    if (!$stmt->execute()) {
        throw new Exception("Error al ejecutar la inserción de reserva: " . $stmt->error);
    }

    $stmt = $conexion->prepare("UPDATE insumos SET cantidad_disponible = GREATEST(0, cantidad_disponible - 1) WHERE id_insumo = ?");
    if (!$stmt) {
        throw new Exception("Error al preparar la actualización de cantidad: " . $conexion->error);
    }

    $stmt->bind_param("i", $id_insumo);
    if (!$stmt->execute()) {
        throw new Exception("Error al ejecutar la actualización de cantidad: " . $stmt->error);
    }

    echo json_encode(["success" => true, "mensaje" => "Reserva realizada con éxito"]);
} catch (Exception $e) {
    error_log("Error en reservar_insumo.php: " . $e->getMessage());
    echo json_encode([
        "success" => false, 
        "mensaje" => "Error al procesar la reserva: " . $e->getMessage()
    ]);
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($conexion)) {
        $conexion->close();
    }
}
?> 