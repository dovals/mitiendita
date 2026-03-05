<?php
include 'config/db.php';

$id = intval($_GET['id']);
$sql = "SELECT p.*, v.nombre AS vendedor, v.telefono 
        FROM productos p 
        JOIN vendedores v ON p.vendedor_id = v.id 
        WHERE p.id = $id";
$res = $conn->query($sql);
$data = $res->fetch_assoc();

$imagenes = [];
$imgRes = $conn->query("SELECT ruta_imagen FROM producto_imagenes WHERE producto_id = $id");
while($img = $imgRes->fetch_assoc()){
    $imagenes[] = $img['ruta_imagen'];
}

echo json_encode([
    "nombre" => $data['nombre'],
    "descripcion" => $data['descripcion'],
    "precio" => $data['precio'],
    "vendedor" => $data['vendedor'],
    "telefono" => $data['telefono'],
    "imagenes" => $imagenes
]);
?>
