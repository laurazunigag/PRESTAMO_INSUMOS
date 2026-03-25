<?php
session_start();
require_once 'conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

try {
    $usuario_id = $_SESSION['usuario_id'];

    $sql = "UPDATE notificaciones 
            SET leida = 1 
            WHERE usuario_id = ? AND leida = 0";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$usuario_id]);

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al marcar notificaciones: ' . $e->getMessage()]);
}
?> 