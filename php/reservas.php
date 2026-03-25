<?php
require 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo '<div class="alert alert-danger">Método no permitido</div>';
    exit;
}

$accion = $_POST['accion'] ?? '';


function generarTablaHTML($resultado, $columnas) {
    if ($resultado->num_rows === 0) {
        return '<div class="alert alert-info">No hay registros encontrados.</div>';
    }

    $html = '<div class="table-responsive">';
    $html .= '<table class="table table-striped table-bordered table-hover">';
    $html .= '<thead class="table-dark"><tr>';
    
    foreach ($columnas as $columna) {
        $html .= '<th>' . htmlspecialchars($columna) . '</th>';
    }
    
    $html .= '</tr></thead><tbody>';
    
    while ($fila = $resultado->fetch_assoc()) {
        $html .= '<tr>';
        foreach ($columnas as $columna) {
            $html .= '<td>' . htmlspecialchars($fila[$columna]) . '</td>';
        }
        $html .= '</tr>';
    }
    
    $html .= '</tbody></table></div>';
    return $html;
}

// Funciones
function mostrarReservas($conexion) {
    $sql = "SELECT r.id_reserva, r.fecha_inicio, r.fecha_fin, r.fecha_solicitud, r.estado, 
                   i.nombre as nombre_insumo, u.nombre as nombre_usuario
            FROM reserva r
            INNER JOIN insumos i ON r.id_insumo = i.id_insumo
            INNER JOIN usuarios u ON r.codigo_usuario = u.codigo_usuario";
    $resultado = $conexion->query($sql);
    $columnas = ['id_reserva', 'fecha_inicio', 'fecha_fin', 'fecha_solicitud', 'estado', 'nombre_insumo', 'nombre_usuario'];
    return generarTablaHTML($resultado, $columnas);
}

function buscarReservas($conexion, $criterio) {
    $criterio = "%" . $criterio . "%";
    $stmt = $conexion->prepare(
        "SELECT r.id_reserva, r.fecha_inicio, r.fecha_fin, r.fecha_solicitud, r.estado, 
                i.nombre as nombre_insumo, u.nombre as nombre_usuario
         FROM reserva r
         INNER JOIN insumos i ON r.id_insumo = i.id_insumo
         INNER JOIN usuarios u ON r.codigo_usuario = u.codigo_usuario
         WHERE r.codigo_usuario LIKE ? OR CAST(r.id_insumo AS CHAR) LIKE ?"
    );
    $stmt->bind_param("ss", $criterio, $criterio);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $columnas = ['id_reserva', 'fecha_inicio', 'fecha_fin', 'fecha_solicitud', 'estado', 'nombre_insumo', 'nombre_usuario'];
    $html = generarTablaHTML($resultado, $columnas);
    $stmt->close();
    return $html;
}

function cambiarEstadoReserva($conexion, $datos) {
    if (!isset($datos['id_reserva']) || !isset($datos['nuevo_estado'])) {
        return '<div class="alert alert-danger">Faltan datos para cambiar el estado de la reserva.</div>';
    }

    $estados_permitidos = ['APROBADA', 'DESAPROBADA', 'FINALIZADA'];
    if (!in_array($datos['nuevo_estado'], $estados_permitidos)) {
        return '<div class="alert alert-danger">Estado no válido.</div>';
    }

    $stmt = $conexion->prepare("SELECT id_reserva, codigo_usuario FROM reserva WHERE id_reserva = ?");
    if (!$stmt) {
        return '<div class="alert alert-danger">Error al preparar la consulta: ' . $conexion->error . '</div>';
    }
    
    $stmt->bind_param("i", $datos['id_reserva']);
    if (!$stmt->execute()) {
        return '<div class="alert alert-danger">Error al ejecutar la consulta: ' . $stmt->error . '</div>';
    }
    
    $resultado = $stmt->get_result();
    $reserva = $resultado->fetch_assoc();
    
    if (!$reserva) {
        return '<div class="alert alert-danger">No se encontró la reserva con ID ' . $datos['id_reserva'] . '.</div>';
    }
   
    $stmt = $conexion->prepare("UPDATE reserva SET estado = ? WHERE id_reserva = ?");
    if (!$stmt) {
        return '<div class="alert alert-danger">Error al preparar la actualización: ' . $conexion->error . '</div>';
    }
    
    $stmt->bind_param("si", $datos['nuevo_estado'], $datos['id_reserva']);
    $resultado = $stmt->execute();
    
    if ($resultado) {
        $mensaje = "Tu reserva ha sido " . strtolower($datos['nuevo_estado']);
        $fecha = date('Y-m-d H:i:s');
        
        $stmt = $conexion->prepare("INSERT INTO notificaciones (usuario_id, mensaje, fecha) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $reserva['codigo_usuario'], $mensaje, $fecha);
        $stmt->execute();
        
        return '<div class="alert alert-success">Estado de la reserva actualizado exitosamente.</div>';
    } else {
        return '<div class="alert alert-danger">Error al actualizar el estado de la reserva: ' . $stmt->error . '</div>';
    }
}
// Controlador 
switch ($accion) {
    case 'mostrar':
        echo mostrarReservas($conexion);
        break;

    case 'buscar':
        echo buscarReservas($conexion, $_POST['criterio']);
        break;

    case 'cambiar_estado':
        echo cambiarEstadoReserva($conexion, $_POST);
        break;

    default:
        echo '<div class="alert alert-warning">Acción no válida.</div>';
        break;
}
?> 