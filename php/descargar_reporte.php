<?php
session_start();
require_once 'conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de reporte no especificado']);
    exit;
}

$reporte_id = $_GET['id'];
$usuario_id = $_SESSION['usuario_id'];

try {
    $sql = "SELECT r.*, n.fecha as notificacion_fecha 
            FROM reportes r 
            JOIN notificaciones n ON r.id = n.reporte_id 
            WHERE r.id = ? AND n.usuario_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$reporte_id, $usuario_id]);
    $reporte = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reporte) {
        http_response_code(404);
        echo json_encode(['error' => 'Reporte no encontrado']);
        exit;
    }

    $sql = "UPDATE notificaciones SET leida = 1 WHERE reporte_id = ? AND usuario_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$reporte_id, $usuario_id]);

    header('Content-Type: text/plain');
    header('Content-Disposition: attachment; filename="reporte_' . $reporte['tipo'] . '_' . date('Y-m-d', strtotime($reporte['notificacion_fecha'])) . '.txt"');
    echo $reporte['contenido'];

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al descargar reporte: ' . $e->getMessage()]);
}
?> 