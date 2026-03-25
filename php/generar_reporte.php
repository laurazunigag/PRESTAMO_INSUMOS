<?php
session_start();
require_once 'conexion.php';

if (!isset($_SESSION['codigo_usuario'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

if (!isset($_GET['tipo'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Tipo de reporte no especificado']);
    exit;
}

$tipo = $_GET['tipo'];
$codigo_usuario = $_SESSION['codigo_usuario'];
$perfil = $_SESSION['perfil'];

try {
    $contenido = '';
    $fecha = date('Y-m-d H:i:s');

    switch ($tipo) {
        case 'insumos':
            $sql = "SELECT * FROM insumos WHERE estado = 1";
            $stmt = $conexion->prepare($sql);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $insumos = $resultado->fetch_all(MYSQLI_ASSOC);

            $contenido = "REPORTE DE INSUMOS EN BODEGA\n";
            $contenido .= "Fecha: " . date('d/m/Y H:i') . "\n\n";
            
            if (empty($insumos)) {
                $contenido .= "No hay insumos disponibles en este momento.\n";
            } else {
                foreach ($insumos as $insumo) {
                    $contenido .= "ID: {$insumo['id_insumo']}\n";
                    $contenido .= "Nombre: {$insumo['nombre']}\n";
                    $contenido .= "Cantidad Total: {$insumo['cantidad_total']}\n";
                    $contenido .= "Cantidad Disponible: {$insumo['cantidad_disponible']}\n";
                    $contenido .= "Estado: " . ($insumo['estado'] == 1 ? 'Disponible' : 'No disponible') . "\n";
                    if (!empty($insumo['descripcion'])) {
                        $contenido .= "Descripción: {$insumo['descripcion']}\n";
                    }
                    $contenido .= "------------------------\n";
                }
            }
            break;

        case 'prestamos':
            $sql = "SELECT r.*, i.nombre as insumo_nombre, u.nombre as usuario_nombre 
                    FROM reserva r 
                    JOIN insumos i ON r.id_insumo = i.id_insumo 
                    JOIN usuarios u ON r.codigo_usuario = u.codigo_usuario";
            $stmt = $conexion->prepare($sql);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $prestamos = $resultado->fetch_all(MYSQLI_ASSOC);

            $contenido = "REPORTE DE INSUMOS PRESTADOS\n";
            $contenido .= "Fecha: " . date('d/m/Y H:i') . "\n\n";
            
            if (empty($prestamos)) {
                $contenido .= "No hay insumos prestados en este momento.\n";
            } else {
                foreach ($prestamos as $prestamo) {
                    $contenido .= "ID Reserva: {$prestamo['id_reserva']}\n";
                    $contenido .= "Insumo: {$prestamo['insumo_nombre']}\n";
                    $contenido .= "Usuario: {$prestamo['usuario_nombre']}\n";
                    $contenido .= "Estado: {$prestamo['estado']}\n";
                    $contenido .= "Fecha Inicio: " . date('d/m/Y', strtotime($prestamo['fecha_inicio'])) . "\n";
                    $contenido .= "Fecha Fin: " . date('d/m/Y', strtotime($prestamo['fecha_fin'])) . "\n";
                    $contenido .= "Fecha Solicitud: " . date('d/m/Y', strtotime($prestamo['fecha_solicitud'])) . "\n";
                    $contenido .= "------------------------\n";
                }
            }
            break;

        case 'reservas':
            $sql = "SELECT r.*, i.nombre as insumo_nombre, u.nombre as usuario_nombre 
                    FROM reserva r 
                    JOIN insumos i ON r.id_insumo = i.id_insumo 
                    JOIN usuarios u ON r.codigo_usuario = u.codigo_usuario 
                    WHERE r.estado = 'APROBADA'";
            $stmt = $conexion->prepare($sql);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $reservas = $resultado->fetch_all(MYSQLI_ASSOC);

            $contenido = "REPORTE DE RESERVAS ACTIVAS\n";
            $contenido .= "Fecha: " . date('d/m/Y H:i') . "\n\n";
            
            if (empty($reservas)) {
                $contenido .= "No hay reservas activas en este momento.\n";
            } else {
                foreach ($reservas as $reserva) {
                    $contenido .= "ID Reserva: {$reserva['id_reserva']}\n";
                    $contenido .= "Insumo: {$reserva['insumo_nombre']}\n";
                    $contenido .= "Usuario: {$reserva['usuario_nombre']}\n";
                    $contenido .= "Estado: {$reserva['estado']}\n";
                    $contenido .= "Fecha Inicio: " . date('d/m/Y', strtotime($reserva['fecha_inicio'])) . "\n";
                    $contenido .= "Fecha Fin: " . date('d/m/Y', strtotime($reserva['fecha_fin'])) . "\n";
                    $contenido .= "Fecha Solicitud: " . date('d/m/Y', strtotime($reserva['fecha_solicitud'])) . "\n";
                    $contenido .= "------------------------\n";
                }
            }
            break;

        case 'usuarios':
            if ($perfil !== 'administrador') {
                http_response_code(403);
                echo json_encode(['error' => 'No autorizado para este reporte']);
                exit;
            }

            $sql = "SELECT u.codigo_usuario, u.nombre, p.nombre_perfil 
                    FROM usuarios u 
                    JOIN perfiles p ON u.id_perfil = p.id_perfil";
            $stmt = $conexion->prepare($sql);
            $stmt->execute();
            $resultado = $stmt->get_result();
            $usuarios = $resultado->fetch_all(MYSQLI_ASSOC);

            $contenido = "REPORTE DE USUARIOS\n";
            $contenido .= "Fecha: " . date('d/m/Y H:i') . "\n\n";
            
            if (empty($usuarios)) {
                $contenido .= "No hay usuarios registrados en este momento.\n";
            } else {
                foreach ($usuarios as $usuario) {
                    $contenido .= "Código: {$usuario['codigo_usuario']}\n";
                    $contenido .= "Nombre: {$usuario['nombre']}\n";
                    $contenido .= "Perfil: {$usuario['nombre_perfil']}\n";
                    $contenido .= "------------------------\n";
                }
            }
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Tipo de reporte no válido']);
            exit;
    }

    $sql = "INSERT INTO reportes (tipo, contenido, fecha, usuario_id) VALUES (?, ?, ?, ?)";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ssss", $tipo, $contenido, $fecha, $codigo_usuario);
    $stmt->execute();
    $reporte_id = $conexion->insert_id;

    $mensaje = "Se ha generado un nuevo reporte de " . ucfirst($tipo);
    $sql = "INSERT INTO notificaciones (usuario_id, mensaje, fecha, reporte_id) VALUES (?, ?, ?, ?)";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("sssi", $codigo_usuario, $mensaje, $fecha, $reporte_id);
    $stmt->execute();

    $sql = "SELECT codigo_usuario FROM usuarios WHERE id_perfil = (SELECT id_perfil FROM perfiles WHERE nombre_perfil = 'supervisor')";
    $resultado = $conexion->query($sql);
    if ($supervisor = $resultado->fetch_assoc()) {
        $mensaje = "Se ha generado un nuevo reporte de " . ucfirst($tipo) . " por " . $_SESSION['nombre'];
        $sql = "INSERT INTO notificaciones (usuario_id, mensaje, fecha, reporte_id) VALUES (?, ?, ?, ?)";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("sssi", $supervisor['codigo_usuario'], $mensaje, $fecha, $reporte_id);
        $stmt->execute();
    }

    header('Content-Type: text/plain');
    header('Content-Disposition: attachment; filename="reporte_' . $tipo . '_' . date('Y-m-d') . '.txt"');
    echo $contenido;

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al generar reporte: ' . $e->getMessage()]);
}
?> 