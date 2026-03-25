<?php
session_start();
require_once 'conexion.php';

$codigo = $_POST['codigo'] ?? '';
$clave = $_POST['clave'] ?? '';

if (empty($codigo) || empty($clave)) {
    echo json_encode(["success" => false, "error" => "Datos incompletos."]);
    exit;
}

$sql = "SELECT u.codigo_usuario, u.nombre, u.password, LOWER(p.nombre_perfil) AS nombre_perfil
        FROM usuarios u
        JOIN perfiles p ON u.id_perfil = p.id_perfil
        WHERE u.codigo_usuario = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("s", $codigo);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows > 0) {
    $usuario = $resultado->fetch_assoc();

    if (password_verify($clave, $usuario['password'])) {
        $_SESSION['codigo_usuario'] = $usuario['codigo_usuario'];
        $_SESSION['nombre'] = $usuario['nombre'];
        $_SESSION['perfil'] = $usuario['nombre_perfil'];

        echo json_encode([
            "success" => true,
            "perfil" => $usuario['nombre_perfil'],
            "nombre" => $usuario['nombre']
        ]);
    } else {
        echo json_encode(["success" => false, "error" => "Contraseña incorrecta."]);
    }
} else {
    echo json_encode(["success" => false, "error" => "Usuario no encontrado."]);
}

$stmt->close();
$conexion->close();
?>
