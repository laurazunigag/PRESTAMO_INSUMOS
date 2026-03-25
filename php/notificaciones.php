<?php
session_start();
require 'conexion.php';

if (!isset($_SESSION['codigo_usuario'])) {
    echo json_encode(['error' => 'No hay sesión activa']);
    exit;
}

$accion = $_GET['accion'] ?? '';

switch ($accion) {
    case 'obtener':
        $sql = "SELECT id, mensaje, fecha, leida 
                FROM notificaciones 
                WHERE usuario_id = ? 
                ORDER BY fecha DESC 
                LIMIT 10";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("s", $_SESSION['codigo_usuario']);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        $notificaciones = [];
        while ($fila = $resultado->fetch_assoc()) {
            $notificaciones[] = $fila;
        }
        
        echo json_encode($notificaciones);
        break;

    case 'marcar':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $_POST['id'] ?? '';
            if ($id) {
                $sql = "UPDATE notificaciones SET leida = 1 WHERE id = ? AND usuario_id = ?";
                $stmt = $conexion->prepare($sql);
                $stmt->bind_param("is", $id, $_SESSION['codigo_usuario']);
                $stmt->execute();
                echo json_encode(['success' => true]);
            }
        }
        break;

    case 'marcar_todas':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $sql = "UPDATE notificaciones SET leida = 1 WHERE usuario_id = ?";
            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("s", $_SESSION['codigo_usuario']);
            $stmt->execute();
            echo json_encode(['success' => true]);
        }
        break;

    case 'crear':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $mensaje = $_POST['mensaje'] ?? '';
            $tipo = $_POST['tipo'] ?? '';
            
            if ($mensaje && $tipo) {
                if ($tipo === 'admin' || $tipo === 'supervisor') {
                    $sql = "SELECT codigo_usuario FROM usuarios WHERE perfil = ?";
                    $stmt = $conexion->prepare($sql);
                    $stmt->bind_param("s", $tipo);
                    $stmt->execute();
                    $resultado = $stmt->get_result();
                    
                    while ($usuario = $resultado->fetch_assoc()) {
                        $sql = "INSERT INTO notificaciones (usuario_id, mensaje, fecha) VALUES (?, ?, NOW())";
                        $stmt = $conexion->prepare($sql);
                        $stmt->bind_param("ss", $usuario['codigo_usuario'], $mensaje);
                        $stmt->execute();
                    }
                } else {
                    $usuario_id = $_POST['usuario_id'] ?? '';
                    if ($usuario_id) {
                        $sql = "INSERT INTO notificaciones (usuario_id, mensaje, fecha) VALUES (?, ?, NOW())";
                        $stmt = $conexion->prepare($sql);
                        $stmt->bind_param("ss", $usuario_id, $mensaje);
                        $stmt->execute();
                    }
                }
                echo json_encode(['success' => true]);
            }
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Acción no válida']);
        break;
}
?> 