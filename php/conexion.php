<?php
$host = 'localhost';
$usuario = 'root';
$contrasena = '';
$base_de_datos = 'prestamo_insumos';

$conexion = new mysqli($host, $usuario, $contrasena, $base_de_datos);

if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}
?>
