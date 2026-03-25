<?php
session_start();

if (!isset($_SESSION['codigo_usuario'])) {
    echo json_encode(['error' => 'No hay sesión activa']);
    exit;
}

require_once 'conexion.php';

try {
    $stmt = $conexion->prepare("SELECT u.nombre, p.nombre_perfil as perfil 
                               FROM usuarios u 
                               JOIN perfiles p ON u.id_perfil = p.id_perfil 
                               WHERE u.codigo_usuario = ?");
    $stmt->bind_param("s", $_SESSION['codigo_usuario']);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $usuario = $resultado->fetch_assoc();

    if ($usuario) {
        echo json_encode([
            'nombre' => $usuario['nombre'],
            'perfil' => $usuario['perfil']
        ]);
    } else {
        echo json_encode(['error' => 'Usuario no encontrado']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => 'Error al obtener datos del usuario']);
}
?>
