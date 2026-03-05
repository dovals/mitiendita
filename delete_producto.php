<?php
session_start();
include 'config/db.php';
header('Content-Type: application/json');

if(!isset($_SESSION['vendedor_id'])){
    echo json_encode(['success'=>false,'error'=>'No autorizado']);
    exit;
}

$id = intval($_POST['id']);

// Verificar que el producto existe
$stmt = $conn->prepare("SELECT * FROM productos WHERE id=? AND vendedor_id=? AND estatus='inactivo'");
$stmt->bind_param("ii",$id,$_SESSION['vendedor_id']);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$p){ echo json_encode(['success'=>false,'error'=>'Producto no encontrado o activo']); exit; }

// Eliminar imágenes
$imgStmt = $conn->prepare("SELECT ruta_imagen FROM producto_imagenes WHERE producto_id=?");
$imgStmt->bind_param("i",$id);
$imgStmt->execute();
$imgs = $imgStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$imgStmt->close();

foreach($imgs as $img){
    if(file_exists($img['ruta_imagen'])) unlink($img['ruta_imagen']);
}

// Borrar de DB
$conn->query("DELETE FROM producto_imagenes WHERE producto_id=$id");
$conn->query("DELETE FROM productos WHERE id=$id AND vendedor_id=".$_SESSION['vendedor_id']);

echo json_encode(['success'=>true]);
