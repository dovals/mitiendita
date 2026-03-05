<?php
session_start();
include 'config/db.php';
header('Content-Type: application/json');

if(!isset($_SESSION['vendedor_id'])){
    echo json_encode(['success'=>false,'error'=>'No autorizado']);
    exit;
}

$id = intval($_POST['id']);
$stmt = $conn->prepare("SELECT estatus FROM productos WHERE id=? AND vendedor_id=?");
$stmt->bind_param("ii",$id,$_SESSION['vendedor_id']);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$p){ echo json_encode(['success'=>false,'error'=>'Producto no encontrado']); exit; }

$nuevo = $p['estatus']=='activo'?'inactivo':'activo';
$upd = $conn->prepare("UPDATE productos SET estatus=? WHERE id=? AND vendedor_id=?");
$upd->bind_param("sii",$nuevo,$id,$_SESSION['vendedor_id']);
if($upd->execute()){
    echo json_encode(['success'=>true,'estatus'=>$nuevo]);
}else{
    echo json_encode(['success'=>false,'error'=>'No se pudo actualizar']);
}
$upd->close();
$conn->close();
