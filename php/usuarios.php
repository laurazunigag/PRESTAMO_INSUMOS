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

function obtenerIdPerfil($conexion, $tipo) {
    $stmt = $conexion->prepare("SELECT id_perfil FROM perfiles WHERE nombre_perfil = ?");
    $stmt->bind_param("s", $tipo);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $fila = $resultado->fetch_assoc();
    $stmt->close();
    return $fila ? $fila['id_perfil'] : null;
}

// Funciones del modelo
function crearUsuario($conexion, $datos) {
    $codigo = $datos['codigo'];
    $nombre = $datos['nombre'];
    $password = password_hash($datos['password'], PASSWORD_DEFAULT);
    $tipo = $datos['tipo'];
    
    $id_perfil = obtenerIdPerfil($conexion, $tipo);
    if (!$id_perfil) {
        return '<div class="alert alert-danger">Perfil no encontrado.</div>';
    }

    $carrera = $datos['carrera'] ?? null;
    $semestre = $datos['semestre'] ?? null;
    $departamento = $datos['departamento'] ?? null;

    $stmt = $conexion->prepare("INSERT INTO usuarios (codigo_usuario, nombre, password, carrera, semestre, departamento, id_perfil) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssi", $codigo, $nombre, $password, $carrera, $semestre, $departamento, $id_perfil);
    $resultado = $stmt->execute();
    $stmt->close();
    
    return $resultado ? 
        '<div class="alert alert-success">Usuario creado exitosamente.</div>' : 
        '<div class="alert alert-danger">Error al crear usuario: ' . $stmt->error . '</div>';
}

function actualizarUsuario($conexion, $datos) {
    $codigo = $datos['codigo'];
    $nueva_password = password_hash($datos['password'], PASSWORD_DEFAULT);

    $stmt = $conexion->prepare("UPDATE usuarios SET password = ? WHERE codigo_usuario = ?");
    $stmt->bind_param("ss", $nueva_password, $codigo);
    $resultado = $stmt->execute();
    $stmt->close();
    
    return $resultado ? 
        '<div class="alert alert-success">Contraseña actualizada exitosamente.</div>' : 
        '<div class="alert alert-danger">Error al actualizar: ' . $stmt->error . '</div>';
}

function eliminarUsuario($conexion, $datos) {
    if (!isset($datos['codigo_usuario'])) {
        return '<div class="alert alert-danger">Falta el código de usuario para eliminar.</div>';
    }
    
    $stmt = $conexion->prepare("SELECT codigo_usuario FROM usuarios WHERE codigo_usuario = ?");
    $stmt->bind_param("s", $datos['codigo_usuario']);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows === 0) {
        $stmt->close();
        return '<div class="alert alert-danger">Error: El usuario con código ' . $datos['codigo_usuario'] . ' no existe en la base de datos.</div>';
    }
    
    // Eliminar usuario
    $stmt = $conexion->prepare("DELETE FROM usuarios WHERE codigo_usuario = ?");
    $stmt->bind_param("s", $datos['codigo_usuario']);
    $resultado = $stmt->execute();
    $stmt->close();
    
    return $resultado ? 
        '<div class="alert alert-success">Usuario eliminado exitosamente.</div>' : 
        '<div class="alert alert-danger">Error al eliminar usuario: ' . $stmt->error . '</div>';
}

function mostrarUsuarios($conexion) {
    $sql = "SELECT u.codigo_usuario, u.nombre, u.carrera, u.semestre, u.departamento, p.nombre_perfil
            FROM usuarios u
            INNER JOIN perfiles p ON u.id_perfil = p.id_perfil";
    $resultado = $conexion->query($sql);
    $columnas = ['codigo_usuario', 'nombre', 'carrera', 'semestre', 'departamento', 'nombre_perfil'];
    return generarTablaHTML($resultado, $columnas);
}

function buscarUsuarios($conexion, $criterio) {
    $criterio = "%" . $criterio . "%";
    $stmt = $conexion->prepare(
        "SELECT u.codigo_usuario, u.nombre, p.nombre_perfil 
         FROM usuarios u 
         INNER JOIN perfiles p ON u.id_perfil = p.id_perfil 
         WHERE u.codigo_usuario LIKE ? OR u.nombre LIKE ?"
    );
    $stmt->bind_param("ss", $criterio, $criterio);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $columnas = ['codigo_usuario', 'nombre', 'nombre_perfil'];
    $html = generarTablaHTML($resultado, $columnas);
    $stmt->close();
    return $html;
}

// Controlador 
switch ($accion) {
    case 'crear':
        echo crearUsuario($conexion, $_POST);
        break;

    case 'editar':
        echo actualizarUsuario($conexion, $_POST);
        break;

    case 'eliminar':
        echo eliminarUsuario($conexion, $_POST);
        break;

    case 'mostrar':
        echo mostrarUsuarios($conexion);
        break;

    case 'buscar':
        echo buscarUsuarios($conexion, $_POST['criterio']);
        break;

    default:
        echo '<div class="alert alert-warning">Acción no válida.</div>';
        break;
}
?>