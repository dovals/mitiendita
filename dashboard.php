<?php
error_reporting(E_ALL);
ini_set('display_errors',1);

include 'config/db.php';
session_start();
if(!isset($_SESSION['vendedor_id'])){
    header("Location: login.php");
    exit;
}

// Traer datos del vendedor
$stmtV = $conn->prepare("SELECT * FROM vendedores WHERE id=?");
$stmtV->bind_param("i", $_SESSION['vendedor_id']);
$stmtV->execute();
$vendedor = $stmtV->get_result()->fetch_assoc();
$stmtV->close();

// Traer categorías
$categorias = $conn->query("SELECT * FROM categorias ORDER BY nombre ASC")->fetch_all(MYSQLI_ASSOC);

// Traer productos del vendedor
function obtenerProductos($conn, $vendedor_id){
    $stmt = $conn->prepare("SELECT * FROM productos WHERE vendedor_id=? ORDER BY creado_en DESC");
    $stmt->bind_param("i", $vendedor_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $productos = [];
    while($row = $res->fetch_assoc()){
        // Traer categoria
        $stmtCat = $conn->prepare("SELECT nombre FROM categorias WHERE id=?");
        $stmtCat->bind_param("i",$row['categoria_id']);
        $stmtCat->execute();
        $cat = $stmtCat->get_result()->fetch_assoc();
        $row['categoria_nombre'] = $cat ? $cat['nombre'] : '';
        $stmtCat->close();

        // Traer imagen
        $stmtImg = $conn->prepare("SELECT ruta_imagen FROM producto_imagenes WHERE producto_id=? LIMIT 1");
        $stmtImg->bind_param("i",$row['id']);
        $stmtImg->execute();
        $img = $stmtImg->get_result()->fetch_assoc();
        $row['imagen'] = $img ? $img['ruta_imagen'] : 'https://via.placeholder.com/180';
        $stmtImg->close();

        $productos[] = $row;
    }
    $stmt->close();
    return $productos;
}

$productos = obtenerProductos($conn,$_SESSION['vendedor_id']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="../includes/css/formulario.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<style>
body {background:#ffffff; color:#333;}
h1,h2,h3,h4 {color:#007bff; font-weight:600;}
.card-hover {transition: transform .3s, box-shadow .3s;}
.card-hover:hover {transform: translateY(-5px); box-shadow: 0 12px 20px rgba(0,0,0,0.25);}
.producto-inactivo {opacity:0.7;}
.modal-content {border-radius:12px;}
.modal-header {background:#007bff; color:white;}
.btn-success {background:#25d366 !important; border:none;}
.btn-success:hover {background:#1ebe57 !important;}
.btn-warning, .btn-naranja {background:#ff6600 !important; border:none; color:white !important;}
.btn-warning:hover, .btn-naranja:hover {background:#e65500 !important;}
a {color:#007bff; text-decoration:none;}
a:hover {text-decoration:underline;}
@media(max-width:768px){.card-body h6{font-size:.95rem;}.card-body p{font-size:.8rem;}}
@media(max-width:576px){.card-body h6{font-size:.9rem;}.card-body p{font-size:.75rem;}}
</style>
</head>
<body class="bg-light">

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h2>👋 Bienvenido, <?= htmlspecialchars($vendedor['nombre']); ?></h2>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-outline-info btn-sm">🌍 Ver catálogo</a>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Cerrar sesión</a>
        </div>
    </div>

    <div class="alert alert-success d-flex align-items-center gap-2">
    🌍 Tu catálogo público: 
    <input type="text" id="linkCatalogo" class="form-control form-control-sm" 
           value="<?= $_SERVER['HTTP_HOST'] . "/vendedor.php?slug=" . $vendedor['slug']; ?>" 
           readonly style="max-width:400px;">
    <button class="btn btn-sm btn-primary" id="copiarLink">📋 Copiar</button>
    </div>

    <h3>📦 Mis Productos</h3>
    <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#agregarModal">➕ Agregar producto</button>

    <div class="row" id="productos-container">
        <?php foreach($productos as $p): ?>
        <div class="col-12 col-sm-6 col-md-4 col-lg-3 mb-4 producto-card" id="producto-<?= $p['id']; ?>">
            <div class="card card-hover shadow-sm h-100 d-flex flex-column <?= $p['estatus']=='inactivo'?'producto-inactivo':''; ?>">
                <img src="<?= htmlspecialchars($p['imagen']); ?>" class="card-img-top" style="height:180px; object-fit:cover;">
                <div class="card-body d-flex flex-column p-2">
                    <h6 class="text-truncate mb-1"><?= htmlspecialchars($p['nombre']); ?></h6>
                    <p class="small text-truncate mb-2"><?= htmlspecialchars($p['descripcion']); ?></p>
                    <p class="mb-1"><b>💲<?= $p['precio']; ?></b></p>
                    <p class="mb-1">Cantidad: <?= $p['cantidad']; ?></p>
                    <p class="mb-1">Categoría: <?= htmlspecialchars($p['categoria_nombre']); ?></p>
                    <p class="mb-2">Estatus: 
                        <span class="badge <?= $p['estatus']=='activo'?'bg-success':'bg-secondary'; ?>"><?= ucfirst($p['estatus']); ?></span>
                    </p>
                    <div class="mt-auto d-grid gap-1">
                        <button class="btn btn-warning btn-sm edit-producto" data-id="<?= $p['id']; ?>">✏️ Editar</button>
                        <?php if($p['estatus']=='inactivo'): ?>
                        <button class="btn btn-danger btn-sm delete-producto" data-id="<?= $p['id']; ?>">🗑️ Eliminar</button>
                        <?php endif; ?>
                        <button class="btn btn-sm toggle-estatus <?= $p['estatus']=='activo'?'btn-secondary':'btn-success'; ?>" 
                            data-id="<?= $p['id']; ?>" data-estatus="<?= $p['estatus']; ?>">
                            <?= $p['estatus']=='activo'?'🚫 Desactivar':'✅ Activar'; ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- MODAL AGREGAR -->
<div class="modal fade" id="agregarModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="agregarForm" enctype="multipart/form-data">
        <div class="modal-header">
            <h5 class="modal-title">➕ Nuevo producto</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="mb-3"><label>Nombre</label><input type="text" name="nombre" class="form-control" required></div>
            <div class="mb-3"><label>Descripción</label><textarea name="descripcion" class="form-control" required></textarea></div>
            <div class="mb-3"><label>Precio</label><input type="number" step="0.01" name="precio" class="form-control" required></div>
            <div class="mb-3"><label>Cantidad</label><input type="number" name="cantidad" class="form-control" required></div>
            <div class="mb-3"><label>Categoría</label>
                <select name="categoria_id" class="form-control" required>
                    <option value="">-- Selecciona una categoría --</option>
                    <?php foreach($categorias as $cat): ?>
                        <option value="<?= $cat['id']; ?>"><?= htmlspecialchars($cat['nombre']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3"><label>Imágenes (máx 5)</label>
                <input type="file" name="imagenes[]" class="form-control" multiple accept="image/*">
                <small class="text-muted">Puedes seleccionar hasta 5 imágenes.</small>
            </div>
        </div>
        <div class="modal-footer"><button type="submit" class="btn btn-success">Guardar</button></div>
      </form>
    </div>
  </div>
</div>

<!-- MODAL EDITAR -->
<div class="modal fade" id="editarModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="editarForm" enctype="multipart/form-data">
        <div class="modal-header">
            <h5 class="modal-title">✏️ Editar producto</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body" id="editarBody"></div>
        <div class="modal-footer"><button type="submit" class="btn btn-success">Guardar cambios</button></div>
      </form>
    </div>
  </div>
</div>

<div class="position-fixed top-0 end-0 p-3" style="z-index:1100" id="toast-container"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ======= TOAST =======
function mostrarToast(mensaje,tipo="success"){
    let bg = tipo==="success"?"bg-success":"bg-danger";
    let icon = tipo==="success"?"✅":"⚠️";
    let id = "toast-"+Date.now();
    let html = `<div id="${id}" class="toast align-items-center text-white ${bg} border-0 mb-2" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body">${icon} ${mensaje}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>`;
    $("#toast-container").append(html);
    new bootstrap.Toast(document.getElementById(id),{delay:3000}).show();
}

// ======= COPIAR LINK =======
document.getElementById('copiarLink').addEventListener('click', function() {
    const link = document.getElementById('linkCatalogo');
    link.select(); link.setSelectionRange(0,99999);
    navigator.clipboard.writeText(link.value).then(()=>mostrarToast("Enlace copiado ✅"),()=>mostrarToast("No se pudo copiar ❌","danger"));
});

// ======= MODAL AGREGAR PRODUCTO =======
$("#agregarForm").submit(function(e){
    e.preventDefault();
    let formData = new FormData(this);
    $.ajax({
        url:'procesar_agregar_producto.php',
        type:'POST',
        data:formData,
        contentType:false,
        processData:false,
        dataType:'json',
        success:function(resp){
            if(resp.success){
                mostrarToast("Producto agregado ✅");
                location.reload();
            } else mostrarToast(resp.error,"danger");
        }
    });
});

// ======= EDITAR PRODUCTO =======
$(document).on("click",".edit-producto",function(){
    let id=$(this).data("id");
    $.get("editar_producto.php",{id:id},function(html){
        $("#editarBody").html(html);
        new bootstrap.Modal(document.getElementById('editarModal')).show();
    });
});

$("#editarForm").submit(function(e){
    e.preventDefault();
    let formData = new FormData(this);
    $.ajax({
        url:'editar_producto.php',
        type:'POST',
        data:formData,
        contentType:false,
        processData:false,
        dataType:'json',
        success:function(resp){
            if(resp.success){
                mostrarToast("Producto actualizado ✅");
                location.reload();
            } else mostrarToast(resp.error,"danger");
        }
    });
});

// ======= TOGGLE ESTATUS =======
$(document).on("click",".toggle-estatus",function(){
    let btn=$(this);
    let id=btn.data("id");
    $.post("toggle_estatus.php",{id:id},function(resp){
        if(resp.success) location.reload();
        else mostrarToast(resp.error,"danger");
    },"json");
});

// ======= ELIMINAR PRODUCTO =======
$(document).on("click",".delete-producto",function(){
    if(!confirm("¿Seguro que quieres eliminar este producto?")) return;
    let id=$(this).data("id");
    $.post("delete_producto.php",{id:id},function(resp){
        if(resp.success) location.reload();
        else mostrarToast(resp.error,"danger");
    },"json");
});
</script>
</body>
</html>
