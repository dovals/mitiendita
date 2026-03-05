<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['vendedor_id'])) {
    echo json_encode(['success'=>false,'error'=>'No estás autorizado.']);
    exit;
}

include 'config/db.php';

// Validar campos
$nombre = $_POST['nombre'] ?? '';
$descripcion = $_POST['descripcion'] ?? '';
$precio = $_POST['precio'] ?? 0;
$cantidad = $_POST['cantidad'] ?? 0;
$categoria_id = $_POST['categoria_id'] ?? 0;

if (!$nombre || !$descripcion || !$precio || !$cantidad || !$categoria_id) {
    echo json_encode(['success'=>false,'error'=>'Todos los campos son obligatorios.']);
    exit;
}

// Insertar producto
$stmt = $conn->prepare("INSERT INTO productos (vendedor_id,nombre,descripcion,precio,cantidad,categoria_id,estatus,creado_en) VALUES (?,?,?,?,?,?, 'activo', NOW())");
$stmt->bind_param("issdii", $_SESSION['vendedor_id'],$nombre,$descripcion,$precio,$cantidad,$categoria_id);

if($stmt->execute()){
    $producto_id = $stmt->insert_id;
    $stmt->close();

    // Subir imágenes (máx 5)
    if(isset($_FILES['imagenes'])){
        $uploads_dir = 'uploads/productos/'.$producto_id;
        if(!is_dir($uploads_dir)) mkdir($uploads_dir, 0777, true);
        $count = 0;
        foreach($_FILES['imagenes']['tmp_name'] as $k=>$tmp_name){
            if($count>=5) break;
            $name = basename($_FILES['imagenes']['name'][$k]);
            $target = $uploads_dir.'/'.$name;
            if(move_uploaded_file($tmp_name,$target)){
                $stmtImg = $conn->prepare("INSERT INTO producto_imagenes (producto_id,ruta_imagen) VALUES (?,?)");
                $stmtImg->bind_param("is",$producto_id,$target);
                $stmtImg->execute();
                $stmtImg->close();
                $count++;
            }
        }
    }

    echo json_encode(['success'=>true]);
}else{
    echo json_encode(['success'=>false,'error'=>'Error al guardar el producto.']);
}
?>
