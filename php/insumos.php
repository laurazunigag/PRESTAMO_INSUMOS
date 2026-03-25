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
function crearInsumo($conexion, $datos) {
    $nombre = $datos['nombre'];
    $marca = $datos['marca'];
    $estado = $datos['estado'];
    $cantidad_total = $datos['cantidad_total'];
    $cantidad_disponible = $datos['cantidad_disponible'];
    $descripcion = $datos['descripcion'] ?? '';

    $stmt = $conexion->prepare("INSERT INTO insumos (nombre, marca, estado, cantidad_total, cantidad_disponible, descripcion) VALUES (?, ?,?, ?, ?, ?)");
    $stmt->bind_param("ssiiis", $nombre,$marca, $estado, $cantidad_total, $cantidad_disponible, $descripcion);
    $resultado = $stmt->execute();
    $stmt->close();
    
    return $resultado ? 
        '<div class="alert alert-success">Insumo creado exitosamente.</div>' : 
        '<div class="alert alert-danger">Error al crear insumo: ' . $stmt->error . '</div>';
}

function actualizarInsumo($conexion, $datos) {
    $id_insumo = $datos['id_insumo'];
    $estado = $datos['estado'];
    $cantidad_total = $datos['cantidad_total'] ?? null;
    $cantidad_disponible = $datos['cantidad_disponible'] ?? null;
    $descripcion = $datos['descripcion'] ?? null;

    $sql = "UPDATE insumos SET estado = ?";
    $params = [$estado];
    $types = "i";

    if ($cantidad_total !== null) {
        $sql .= ", cantidad_total = ?";
        $params[] = $cantidad_total;
        $types .= "i";
    }
    if ($cantidad_disponible !== null) {
        $sql .= ", cantidad_disponible = ?";
        $params[] = $cantidad_disponible;
        $types .= "i";
    }
    if ($descripcion !== null) {
        $sql .= ", descripcion = ?";
        $params[] = $descripcion;
        $types .= "s";
    }

    $sql .= " WHERE id_insumo = ?";
    $params[] = $id_insumo;
    $types .= "i";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $resultado = $stmt->execute();
    $stmt->close();
    
    return $resultado ? 
        '<div class="alert alert-success">Insumo actualizado exitosamente.</div>' : 
        '<div class="alert alert-danger">Error al actualizar insumo: ' . $stmt->error . '</div>';
}

function eliminarInsumo($conexion, $datos) {
    if (!isset($datos['id_insumo'])) {
        return '<div class="alert alert-danger">Falta el ID del insumo para eliminar.</div>';
    }

    $stmt = $conexion->prepare("DELETE FROM insumos WHERE id_insumo = ?");
    $stmt->bind_param("i", $datos['id_insumo']);
    $resultado = $stmt->execute();
    $stmt->close();
    
    return $resultado ? 
        '<div class="alert alert-success">Insumo eliminado exitosamente.</div>' : 
        '<div class="alert alert-danger">Error al eliminar insumo: ' . $stmt->error . '</div>';
}

function mostrarInsumos($conexion) {
    $sql = "SELECT id_insumo, nombre, estado, cantidad_total, cantidad_disponible, descripcion FROM insumos";
    $resultado = $conexion->query($sql);
    $columnas = ['id_insumo', 'nombre', 'estado', 'cantidad_total', 'cantidad_disponible', 'descripcion'];
    return generarTablaHTML($resultado, $columnas);
}

function buscarInsumos($conexion, $criterio) {
    $criterio = "%" . $criterio . "%";
    $stmt = $conexion->prepare(
        "SELECT id_insumo, nombre, estado, cantidad_total, cantidad_disponible, descripcion 
         FROM insumos 
         WHERE nombre LIKE ? OR descripcion LIKE ?"
    );
    $stmt->bind_param("ss", $criterio, $criterio);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $columnas = ['id_insumo', 'nombre', 'estado', 'cantidad_total', 'cantidad_disponible', 'descripcion'];
    $html = generarTablaHTML($resultado, $columnas);
    $stmt->close();
    return $html;
}

// Controlador
switch ($accion) {
    case 'crear':
        echo crearInsumo($conexion, $_POST);
        break;

    case 'actualizar':
        echo actualizarInsumo($conexion, $_POST);
        break;

    case 'eliminar':
        echo eliminarInsumo($conexion, $_POST);
        break;

    case 'mostrar':
        echo mostrarInsumos($conexion);
        break;

    case 'buscar':
        echo buscarInsumos($conexion, $_POST['criterio']);
        break;

    default:
        echo '<div class="alert alert-warning">Acción no válida.</div>';
        break;
}
?>
