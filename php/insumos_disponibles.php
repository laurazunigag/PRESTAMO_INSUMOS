<?php
$conexion = new mysqli("localhost", "root", "", "prestamo_insumos");
if ($conexion->connect_error) {
    die("Conexión fallida: " . $conexion->connect_error);
}
$sql = "SELECT id_insumo, nombre, estado, cantidad_disponible, descripcion FROM insumos WHERE cantidad_disponible > 0";
$result = $conexion->query($sql);
$insumos = [];
while ($row = $result->fetch_assoc()) {
    $insumos[] = $row;
}
echo json_encode($insumos);
$conexion->close();
?>
