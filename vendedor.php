<?php
require 'config/db.php';

if (!isset($_GET['slug'])) {
    echo "Vendedor no especificado.";
    exit();
}

$slug = $_GET['slug'];

// Buscar vendedor por slug
$stmt = $conn->prepare("SELECT * FROM vendedores WHERE slug = ?");
$stmt->bind_param("s", $slug);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    echo "Vendedor no encontrado.";
    exit();
}

$vendedor = $res->fetch_assoc();
$vendedor_id = $vendedor['id'];

// Obtener categorías para filtro
$categorias = $conn->query("SELECT * FROM categorias ORDER BY nombre ASC");

// Parámetros de paginación
$limit = 12;
$offset = 0;

// Obtener primeros productos activos
$sql = "SELECT * FROM productos WHERE vendedor_id = $vendedor_id AND estatus='activo' ORDER BY id DESC LIMIT $limit OFFSET $offset";
$productos = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Catálogo de <?= htmlspecialchars($vendedor['nombre']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h1 class="text-center mb-4">Catálogo de <?= htmlspecialchars($vendedor['nombre']) ?></h1>

    <!-- FILTROS -->
    <div class="card mb-3 p-3 sticky-top" style="top:70px; z-index:1000;">
        <form id="filtroForm" class="row g-2">
            <div class="col-12 col-md-4">
                <select name="categoria_id" class="form-select" id="categoriaFiltro">
                    <option value="">-- Todas las categorías --</option>
                    <?php while($cat = $categorias->fetch_assoc()): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-6 col-md-4">
                <input type="number" name="precio_min" class="form-control" placeholder="Precio mínimo" id="precioMin">
            </div>
            <div class="col-6 col-md-4">
                <input type="number" name="precio_max" class="form-control" placeholder="Precio máximo" id="precioMax">
            </div>
        </form>
    </div>

    <!-- Productos -->
    <div class="row" id="productosContainer">
        <?php while($producto = $productos->fetch_assoc()): ?>
            <div class="col-6 col-sm-4 col-md-3 mb-4 producto-card" data-categoria="<?= $producto['categoria_id']; ?>" data-precio="<?= $producto['precio']; ?>">
                <div class="card h-100" style="cursor:pointer;" data-bs-toggle="modal" data-bs-target="#productoModal<?= $producto['id']; ?>">
                    <?php
                    $imgs = $conn->query("SELECT ruta_imagen FROM producto_imagenes WHERE producto_id=".$producto['id']." LIMIT 1");
                    if($imgs->num_rows > 0){
                        $img = $imgs->fetch_assoc();
                        echo "<img src='{$img['ruta_imagen']}' class='card-img-top' style='height:140px; object-fit:cover'>";
                    } else {
                        echo "<img src='https://via.placeholder.com/140' class='card-img-top'>";
                    }
                    ?>
                    <div class="card-body p-2">
                        <h6 class="card-title mb-1" style="font-size:0.9rem;"><?= htmlspecialchars($producto['nombre']) ?></h6>
                        <p class="card-text mb-1" style="font-size:0.75rem;"><?= substr($producto['descripcion'],0,40) ?>...</p>
                        <p class="mb-0" style="font-size:0.8rem;"><b>💲<?= $producto['precio'] ?></b></p>
                    </div>
                </div>
            </div>

            <!-- Modal -->
            <div class="modal fade" id="productoModal<?= $producto['id']; ?>" tabindex="-1">
              <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title"><?= $producto['nombre'] ?></h5>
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

                    <p style="font-size:0.9rem;"><?= $producto['descripcion'] ?></p>
                    <p style="font-size:0.9rem;"><b>Precio:</b> $<?= $producto['precio'] ?></p>
                    <p style="font-size:0.9rem;"><b>Stock:</b> <?= $producto['cantidad'] ?></p>

                    <?php
                        $telefono = $vendedor['telefono'];
                        $nombre_producto = $producto['nombre']; 
                        $url_producto = "https://".$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']."#producto".$producto['id'];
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
    </div>

    <!-- Loader scroll infinito -->
    <div id="loader" class="text-center my-3" style="display:none;">
        <div class="spinner-border text-primary" role="status"></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// FILTROS
function filtrarProductos() {
    const categoria = document.getElementById('categoriaFiltro').value;
    const precioMin = parseFloat(document.getElementById('precioMin').value) || 0;
    const precioMax = parseFloat(document.getElementById('precioMax').value) || Infinity;

    document.querySelectorAll('.producto-card').forEach(card => {
        const cardCategoria = card.dataset.categoria;
        const cardPrecio = parseFloat(card.dataset.precio);

        if ((categoria === "" || cardCategoria === categoria) &&
            cardPrecio >= precioMin && cardPrecio <= precioMax) {
            card.style.display = "block";
        } else {
            card.style.display = "none";
        }
    });
}

document.getElementById('categoriaFiltro').addEventListener('change', filtrarProductos);
document.getElementById('precioMin').addEventListener('input', filtrarProductos);
document.getElementById('precioMax').addEventListener('input', filtrarProductos);

// SCROLL INFINITO
let offset = <?= $limit ?>;
let loading = false;

window.addEventListener('scroll', () => {
    if(loading) return;
    if(window.innerHeight + window.scrollY >= document.body.offsetHeight - 200){
        loading = true;
        document.getElementById('loader').style.display = "block";
        fetch('cargar_productos_vendedor.php?slug=<?= urlencode($slug) ?>&offset=' + offset)
            .then(res => res.text())
            .then(data => {
                if(data.trim() !== ""){
                    document.getElementById('productosContainer').insertAdjacentHTML('beforeend', data);
                    offset += <?= $limit ?>;
                    filtrarProductos(); // aplicar filtros a nuevos productos
                    loading = false;
                    document.getElementById('loader').style.display = "none";
                }
            });
    }
});
</script>

<style>
/* ======== PALETA UNIVERSAL ========
Fondo: blanco (#ffffff)
Texto: gris oscuro (#333333)
Acción principal (WhatsApp, comprar): verde (#25d366)
Acción secundaria (ofertas, botones extra): naranja (#ff6600)
Acentos y enlaces: azul (#007bff)
==================================== */

/* GENERAL */
body {
    background: #ffffff;
    color: #333333;
    font-size: 1rem;
    line-height: 1.6;
}

/* TITULOS */
h1, h2, h3, h4 {
    color: #007bff; /* Azul de confianza */
    font-weight: 600;
}

/* FILTROS */
.card.sticky-top {
    background: #f9f9f9;
    border: 1px solid #e0e0e0;
}

/* TARJETAS DE PRODUCTO */
.producto-card .card {
    border: 1px solid #e6e6e6;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.producto-card .card:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}
.card-body h6 {
    font-size: 1rem;
    color: #333333;
}
.card-body p {
    font-size: 0.9rem;
    color: #555555;
}

/* MODAL PRODUCTO */
.modal-content {
    border-radius: 12px;
}
.modal-header {
    background: #007bff;
    color: white;
}
.modal-body p {
    font-size: 1rem;
}

/* BOTONES */
.btn-success {
    background: #25d366 !important; /* Verde WhatsApp */
    border: none;
}
.btn-success:hover {
    background: #1ebe57 !important;
}

.btn-warning, .btn-naranja {
    background: #ff6600 !important; /* Ofertas/Acción secundaria */
    border: none;
    color: white !important;
}
.btn-warning:hover, .btn-naranja:hover {
    background: #e65500 !important;
}

/* LINKS */
a {
    color: #007bff;
    text-decoration: none;
}
a:hover {
    text-decoration: underline;
}

/* RESPONSIVE */
@media(max-width:768px){
    .card-body h6 { font-size: 0.95rem; }
    .card-body p { font-size: 0.8rem; }
}
@media(max-width:576px){
    .card-body h6 { font-size: 0.9rem; }
    .card-body p { font-size: 0.75rem; }
}

.card-body h6 { font-size:0.9rem; }
.card-body p { font-size:0.75rem; }
@media(max-width:768px){
    .card-body h6 { font-size:0.85rem; }
    .card-body p { font-size:0.7rem; }
    .carousel-inner img { height:200px !important; }
}
@media(max-width:576px){
    .card-body h6 { font-size:0.8rem; }
    .card-body p { font-size:0.65rem; }
    .carousel-inner img { height:180px !important; }
}
.sticky-top { background:#fff; }
</style>
</body>
</html>
