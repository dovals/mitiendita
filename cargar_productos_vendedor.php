<?php
require 'config/db.php';

if (!isset($_GET['slug']) || !isset($_GET['offset'])) {
    exit();
}

$slug = $_GET['slug'];
$offset = intval($_GET['offset']);
$limit = 12;

// Buscar el vendedor
$stmt = $conn->prepare("SELECT id, nombre, telefono FROM vendedores WHERE slug = ?");
$stmt->bind_param("s", $slug);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) exit();
$vendedor = $res->fetch_assoc();
$vendedor_id = $vendedor['id'];

// Obtener productos
$stmt = $conn->prepare("SELECT * FROM productos WHERE vendedor_id = ? ORDER BY id DESC LIMIT ? OFFSET ?");
$stmt->bind_param("iii", $vendedor_id, $limit, $offset);
$stmt->execute();
$productos = $stmt->get_result();

while($producto = $productos->fetch_assoc()):
?>
<div class="col-6 col-sm-4 col-md-3 mb-4 producto-card" data-categoria="<?= $producto['categoria_id']; ?>" data-precio="<?= $producto['precio']; ?>">
    <div class="card mb-3 shadow-sm h-100" style="cursor:pointer;" data-bs-toggle="modal" data-bs-target="#productoModal<?= $producto['id']; ?>">
        <?php
        $imgs = $conn->query("SELECT ruta_imagen FROM producto_imagenes WHERE producto_id=".$producto['id']." LIMIT 1");
        if($imgs->num_rows > 0){
            $img = $imgs->fetch_assoc();
            echo "<img src='{$img['ruta_imagen']}' class='card-img-top' style='height:150px; object-fit:cover'>";
        } else {
            echo "<img src='https://via.placeholder.com/150' class='card-img-top'>";
        }
        ?>
        <div class="card-body p-2">
            <h6 class="card-title mb-1"><?= htmlspecialchars($producto['nombre']); ?></h6>
            <p class="card-text mb-1" style="font-size:0.85rem;"><?= substr($producto['descripcion'],0,50); ?>...</p>
            <p class="mb-1" style="font-size:0.85rem;"><b>💲<?= $producto['precio']; ?></b></p>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="productoModal<?= $producto['id']; ?>" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><?= htmlspecialchars($producto['nombre']); ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="carousel<?= $producto['id']; ?>" class="carousel slide mb-3" data-bs-ride="carousel">
            <div class="carousel-inner">
                <?php
                $imagenes = $conn->query("SELECT ruta_imagen FROM producto_imagenes WHERE producto_id=".$producto['id']);
                if($imagenes->num_rows > 0){
                    $active = "active";
                    while($img = $imagenes->fetch_assoc()){
                        echo "<div class='carousel-item $active'>
                                <img src='{$img['ruta_imagen']}' class='d-block w-100' style='height:300px; object-fit:cover'>
                              </div>";
                        $active = "";
                    }
                } else {
                    echo "<div class='carousel-item active'>
                            <img src='https://via.placeholder.com/300' class='d-block w-100'>
                          </div>";
                }
                ?>
            </div>
            <?php if($imagenes->num_rows > 1): ?>
                <button class="carousel-control-prev" type="button" data-bs-target="#carousel<?= $producto['id']; ?>" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon"></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#carousel<?= $producto['id']; ?>" data-bs-slide="next">
                    <span class="carousel-control-next-icon"></span>
                </button>
            <?php endif; ?>
        </div>

        <p style="font-size:0.9rem;"><?= htmlspecialchars($producto['descripcion']); ?></p>
        <p style="font-size:0.9rem;"><b>Precio:</b> $<?= $producto['precio']; ?></p>
        <p style="font-size:0.9rem;"><b>Stock:</b> <?= $producto['cantidad']; ?></p>

        <?php
            $telefono = $vendedor['telefono'];
            $nombre_producto = $producto['nombre'];
            $url_producto = "https://".$_SERVER['HTTP_HOST']."/vendedor.php?slug=".$slug."#producto".$producto['id'];
            $mensaje = "Hola, me interesa el producto: $nombre_producto. Aquí el link: $url_producto. ¿Sigue disponible?";
            $link_whatsapp = "https://wa.me/52$telefono?text=" . urlencode($mensaje);
        ?>
        <a href="<?= $link_whatsapp ?>" target="_blank" class="btn btn-success w-100 mt-2">
            Contactar por WhatsApp
        </a>
      </div>
    </div>
  </div>
</div>

<?php endwhile; ?>
