<?php
include 'config/db.php';
session_start();

if(!isset($_SESSION['vendedor_id'])){
    echo json_encode(['success'=>false,'error'=>'No autorizado']); exit;
}

if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['id'])){
    $id = intval($_POST['id']);
    $vendedor_id = $_SESSION['vendedor_id'];

    // Validar que la imagen pertenezca a un producto del vendedor
    $sql = "SELECT pi.ruta_imagen FROM producto_imagenes pi 
            JOIN productos p ON pi.producto_id=p.id 
            WHERE pi.id=? AND p.vendedor_id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii",$id,$vendedor_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if(!$res){ echo json_encode(['success'=>false,'error'=>'Imagen no encontrada']); exit; }

    // Eliminar de la BD
    $conn->query("DELETE FROM producto_imagenes WHERE id=$id");

    // Eliminar archivo físico
    if(file_exists($res['ruta_imagen'])) unlink($res['ruta_imagen']);

    echo json_encode(['success'=>true]); exit;
}

echo json_encode(['success'=>false,'error'=>'Solicitud inválida']);
