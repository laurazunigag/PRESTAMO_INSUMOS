<?php
session_start();
require_once 'conexion.php';

if (!isset($_SESSION['codigo_usuario']) || !isset($_SESSION['perfil'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado - Sesión: ' . print_r($_SESSION, true)]);
    exit;
}

$codigo_usuario = $_SESSION['codigo_usuario'];

file_put_contents('debug_usuario.txt', print_r([
    'codigo_usuario' => $codigo_usuario,
    'session' => $_SESSION
], true));

try {
    $sql = "SELECT r.id_reserva, i.nombre as nombre_insumo, r.estado, 
            DATE_FORMAT(r.fecha_inicio, '%d/%m/%Y') as fecha_inicio,
            DATE_FORMAT(r.fecha_fin, '%d/%m/%Y') as fecha_fin,
            DATE_FORMAT(r.fecha_solicitud, '%d/%m/%Y') as fecha_solicitud
            FROM reserva r
            JOIN insumos i ON r.id_insumo = i.id_insumo
            WHERE r.codigo_usuario = ?
            ORDER BY r.fecha_solicitud DESC";
            
    $stmt = $conexion->prepare($sql);
    if (!$stmt) {
        throw new Exception("Error en prepare: " . $conexion->error);
    }
    
    $stmt->bind_param("s", $codigo_usuario);
    if (!$stmt->execute()) {
        throw new Exception("Error en execute: " . $stmt->error);
    }
    
    $result = $stmt->get_result();
    if (!$result) {
        throw new Exception("Error en get_result: " . $stmt->error);
    }
    
    $solicitudes = [];
    while ($row = $result->fetch_assoc()) {
        $solicitudes[] = $row;
    }
    
    echo json_encode($solicitudes);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Error al obtener las solicitudes: ' . $e->getMessage(),
        'sql' => $sql,
        'codigo_usuario' => $codigo_usuario
    ]);
}
?> 