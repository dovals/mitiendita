<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'config/db.php';
session_start();

if (!isset($_SESSION['vendedor_id'])) {
    http_response_code(403);
    exit("No autorizado");
}

$vendedor_id = $_SESSION['vendedor_id'];

/* ============================
   1. MODO GET → Cargar formulario
   ============================ */
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Obtener datos del producto
    $stmt = $conn->prepare("SELECT * FROM productos WHERE id=? AND vendedor_id=?");
    $stmt->bind_param("ii", $id, $vendedor_id);
    $stmt->execute();
    $producto = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$producto) {
        exit("<p class='text-danger'>Producto no encontrado</p>");
    }

    // Obtener imágenes
    $imagenes = $conn->query("SELECT * FROM producto_imagenes WHERE producto_id=$id")->fetch_all(MYSQLI_ASSOC);

    // Obtener categorías
    $categorias = $conn->query("SELECT * FROM categorias ORDER BY nombre ASC")->fetch_all(MYSQLI_ASSOC);
    ?>

    <input type="hidden" name="id" value="<?= $producto['id']; ?>">

    <div class="mb-3">
        <label>Nombre</label>
        <input type="text" name="nombre" class="form-control" value="<?= htmlspecialchars($producto['nombre']); ?>" required>
    </div>
    <div class="mb-3">
        <label>Descripción</label>
        <textarea name="descripcion" class="form-control" required><?= htmlspecialchars($producto['descripcion']); ?></textarea>
    </div>
    <div class="mb-3">
        <label>Precio</label>
        <input type="number" step="0.01" name="precio" class="form-control" value="<?= $producto['precio']; ?>" required>
    </div>
    <div class="mb-3">
        <label>Cantidad</label>
        <input type="number" name="cantidad" class="form-control" value="<?= $producto['cantidad']; ?>" required>
    </div>
    <div class="mb-3">
        <label>Categoría</label>
        <select name="categoria_id" class="form-control" required>
            <?php foreach($categorias as $cat): ?>
                <option value="<?= $cat['id']; ?>" <?= $producto['categoria_id']==$cat['id']?'selected':''; ?>>
                    <?= htmlspecialchars($cat['nombre']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Imágenes -->
    <div class="mb-3">
        <label>Imágenes existentes</label>
        <div id="imagenesExistentes" class="d-flex gap-2 flex-wrap mb-2">
            <?php foreach($imagenes as $img): ?>
                <div class="position-relative d-inline-block" style="width:80px; height:80px;">
                    <img src="<?= $img['ruta_imagen']; ?>" 
                         style="height:80px; width:80px; object-fit:cover; border:1px solid #ccc; border-radius:4px;">
                    <button type="button" 
                            class="btn btn-sm btn-danger btn-eliminar-img position-absolute top-0 end-0" 
                            data-id="<?= $img['id']; ?>" 
                            style="line-height:1; padding:2px 6px; font-size:12px; border-radius:50%;">×</button>
                </div>
            <?php endforeach; ?>
        </div>

        <label>Agregar nuevas imágenes</label>
        <input type="file" name="imagen[]" id="nuevasImagenes" class="form-control" multiple>
        <small class="text-muted">Puedes subir hasta 5 imágenes en total (existentes + nuevas).</small>
    </div>

    <script>
    $(document).ready(function(){
        // ELIMINAR imagen existente
        $(".btn-eliminar-img").click(function(){
            let btn = $(this);
            let id = btn.data("id");
            if(!confirm("¿Eliminar esta imagen?")) return;
            $.post("eliminar_imagen.php",{id:id},function(resp){
                if(resp.success){
                    btn.parent().remove();
                    mostrarToast("Imagen eliminada ✅");
                } else mostrarToast(resp.error,"danger");
            },"json");
        });

        // VALIDAR máximo de 5 imágenes
        $("#nuevasImagenes").on("change", function(){
            let existentes = $("#imagenesExistentes img").length;
            let nuevas = this.files.length;
            if(existentes + nuevas > 5){
                alert("Solo puedes tener un máximo de 5 imágenes en total.");
                this.value = ""; // limpiar input
            }
        });
    });
    </script>
    <?php
    exit;
}

/* ============================
   2. MODO POST → Guardar edición
   ============================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $nombre = trim($_POST['nombre']);
    $descripcion = trim($_POST['descripcion']);
    $precio = floatval($_POST['precio']);
    $cantidad = intval($_POST['cantidad']);
    $categoria_id = intval($_POST['categoria_id']);

    // Verificar que el producto pertenezca al vendedor
    $stmt = $conn->prepare("SELECT * FROM productos WHERE id=? AND vendedor_id=?");
    $stmt->bind_param("ii", $id, $vendedor_id);
    $stmt->execute();
    $producto = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$producto) {
        echo json_encode(['success'=>false,'error'=>'Producto no encontrado']);
        exit;
    }

    // Actualizar producto
    $stmt = $conn->prepare("UPDATE productos SET nombre=?, descripcion=?, precio=?, cantidad=?, categoria_id=? WHERE id=?");
    $stmt->bind_param("ssdiis", $nombre, $descripcion, $precio, $cantidad, $categoria_id, $id);
    $stmt->execute();
    $stmt->close();

    // Contar imágenes actuales
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM producto_imagenes WHERE producto_id=?");
    $stmt->bind_param("i",$id);
    $stmt->execute();
    $totalActuales = $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    // Si hay nuevas imágenes
    if(!empty($_FILES['imagen']['name'][0])){
        $nuevas = count($_FILES['imagen']['name']);
        if($totalActuales + $nuevas > 5){
            echo json_encode(['success'=>false,'error'=>'Solo puedes tener hasta 5 imágenes por producto.']);
            exit;
        }

        $uploadDir = "uploads/producto_".$id."/";
        if(!is_dir($uploadDir)) mkdir($uploadDir,0777,true);

        foreach($_FILES['imagen']['tmp_name'] as $k=>$tmp){
            if($tmp){
                $nombreArchivo = time()."_".basename($_FILES['imagen']['name'][$k]);
                $ruta = $uploadDir.$nombreArchivo;
                move_uploaded_file($tmp,$ruta);

                $stmt = $conn->prepare("INSERT INTO producto_imagenes (producto_id,ruta_imagen) VALUES (?,?)");
                $stmt->bind_param("is",$id,$ruta);
                $stmt->execute();
                $stmt->close();
            }
        }
    }

    echo json_encode(['success'=>true]);
    exit;
}
?>
