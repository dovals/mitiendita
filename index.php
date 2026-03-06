<?php
include 'includes/header.php';
require 'config/db.php';

// Obtener categorías para filtro
$categorias = $conn->query("SELECT * FROM categorias ORDER BY nombre ASC");

// Paginación inicial
$limit = 12;
$offset = 0;

$sql = "SELECT p.*, v.telefono AS telefono_vendedor 
        FROM productos p 
        JOIN vendedores v ON p.vendedor_id = v.id 
        ORDER BY p.id DESC 
        LIMIT $limit OFFSET $offset";
$productos = $conn->query($sql);
?>

<div class="container mt-4">
    <h1 class="text-center mb-4">Catálogo de Productos</h1>

    <!-- Botón flotante de filtros -->
    <button id="abrirFiltro" class="btn btn-primary filtro-btn">
        🔍 Filtros
    </button>

    <!-- Sidebar filtros -->
    <div id="sidebarFiltros" class="sidebar">
        <div class="sidebar-header">
            <h5>Filtrar productos</h5>
            <button id="cerrarFiltro" class="btn-close"></button>
        </div>
        <form id="filtroForm" class="p-3">
            <div class="mb-3">
                <label class="form-label">Categoría</label>
                <select name="categoria_id" class="form-select" id="categoriaFiltro">
                    <option value="">-- Todas --</option>
                    <?php while($cat = $categorias->fetch_assoc()): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Precio mínimo</label>
                <input type="number" name="precio_min" id="precioMin" class="form-control" placeholder="0">
            </div>
            <div class="mb-3">
                <label class="form-label">Precio máximo</label>
                <input type="number" name="precio_max" id="precioMax" class="form-control" placeholder="9999">
            </div>
            <button type="button" id="aplicarFiltro" class="btn btn-success w-100">Aplicar</button>
        </form>
    </div>

    <!-- Productos -->
    <div class="row" id="productosContainer">
        <?php while($producto = $productos->fetch_assoc()): ?>
            <div class="col-12 col-sm-6 col-md-4 col-lg-3 mb-4 producto-card" 
                 data-categoria="<?= $producto['categoria_id']; ?>" 
                 data-precio="<?= $producto['precio']; ?>">
                <div class="card h-100 shadow-sm" 
                     style="cursor:pointer;" 
                     data-bs-toggle="modal" 
                     data-bs-target="#productoModal<?php echo $producto['id']; ?>">
                    <?php
                    $imgs = $conn->query("SELECT ruta_imagen FROM producto_imagenes WHERE producto_id=".$producto['id']." LIMIT 1");
                    if($imgs->num_rows > 0){
                        $img = $imgs->fetch_assoc();
                        echo "<img src='{$img['ruta_imagen']}' class='card-img-top producto-img'>";
                    } else {
                        echo "<img src='https://via.placeholder.com/300' class='card-img-top producto-img'>";
                    }
                    ?>
                    <div class="card-body p-2">
                        <h6 class="card-title mb-1 text-truncate"><?php echo $producto['nombre']; ?></h6>
                        <p class="card-text mb-1 text-muted" style="font-size:0.8rem;">
                            <?php echo substr($producto['descripcion'],0,40); ?>...
                        </p>
                        <p class="fw-bold mb-0">💲<?php echo $producto['precio']; ?></p>
                    </div>
                </div>
            </div>

            <!-- Modal producto -->
            <div class="modal fade" id="productoModal<?php echo $producto['id']; ?>" tabindex="-1">
              <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title"><?php echo $producto['nombre']; ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                  </div>
                  <div class="modal-body">
                    <!-- Carrusel -->
                    <div id="carousel<?php echo $producto['id']; ?>" class="carousel slide mb-3" data-bs-ride="carousel">
                        <div class="carousel-inner">
                            <?php
                            $imagenes = $conn->query("SELECT ruta_imagen FROM producto_imagenes WHERE producto_id=".$producto['id']);
                            if($imagenes->num_rows > 0){
                                $active = "active";
                                while($img = $imagenes->fetch_assoc()){
                                    echo "<div class='carousel-item $active'>
                                            <img src='{$img['ruta_imagen']}' class='d-block w-100 modal-img'>
                                          </div>";
                                    $active = "";
                                }
                            } else {
                                echo "<div class='carousel-item active'>
                                        <img src='https://via.placeholder.com/300' class='d-block w-100 modal-img'>
                                      </div>";
                            }
                            ?>
                        </div>
                        <?php if($imagenes->num_rows > 1): ?>
                            <button class="carousel-control-prev" type="button" data-bs-target="#carousel<?php echo $producto['id']; ?>" data-bs-slide="prev">
                                <span class="carousel-control-prev-icon"></span>
                            </button>
                            <button class="carousel-control-next" type="button" data-bs-target="#carousel<?php echo $producto['id']; ?>" data-bs-slide="next">
                                <span class="carousel-control-next-icon"></span>
                            </button>
                        <?php endif; ?>
                    </div>

                    <p><?php echo $producto['descripcion']; ?></p>
                    <p><b>Precio:</b> $<?php echo $producto['precio']; ?></p>
                    <p><b>Stock:</b> <?php echo $producto['cantidad']; ?></p>

                    <?php
                        $telefono = $producto['telefono_vendedor']; 
                        $nombre_producto = $producto['nombre']; 
                        $id_producto = $producto['id'];

                        // URL completa original
                        $url_producto = "https://mitienditaonline.infinityfree.me/producto.php?id=$id_producto";

                        // Mensaje profesional
                        $mensaje = "👋 ¡Hola!\n\nMe interesa el producto \"$nombre_producto\" 🛍️.\nAquí el link: $url_producto\n\n¿Está disponible? 😊";
                        $link_whatsapp = "https://wa.me/52$telefono?text=" . urlencode($mensaje);
                    ?>
                    <a href="<?php echo $link_whatsapp; ?>" target="_blank" class="btn btn-success w-100 btn-lg mt-2">
                        📲 Contactar por WhatsApp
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

<script>
// Sidebar filtros
const abrirFiltro = document.getElementById('abrirFiltro');
const cerrarFiltro = document.getElementById('cerrarFiltro');
const sidebar = document.getElementById('sidebarFiltros');

abrirFiltro.addEventListener('click', () => sidebar.classList.add('active'));
cerrarFiltro.addEventListener('click', () => sidebar.classList.remove('active'));

// Aplicar filtro
document.getElementById('aplicarFiltro').addEventListener('click', function(){
    const categoria = document.getElementById('categoriaFiltro').value;
    const min = parseFloat(document.getElementById('precioMin').value) || 0;
    const max = parseFloat(document.getElementById('precioMax').value) || Infinity;

    document.querySelectorAll('.producto-card').forEach(p => {
        const cat = p.dataset.categoria;
        const precio = parseFloat(p.dataset.precio);

        if((!categoria || cat === categoria) && precio >= min && precio <= max){
            p.style.display = "block";
        } else {
            p.style.display = "none";
        }
    });
    sidebar.classList.remove('active');
});

// ✅ Scroll infinito FIX
let offset = <?= $limit ?>;
let loading = false;
let noMoreProducts = false; // ⭐ NUEVO

window.addEventListener('scroll', () => {
    if (loading || noMoreProducts) return; // ⭐ CLAVE

    if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 200) {
        loading = true;
        document.getElementById('loader').style.display = "block";

        fetch('cargar_productos_vendedor.php?slug=<?= urlencode($slug) ?>&offset=' + offset)
            .then(res => res.text())
            .then(data => {

                // 🚨 NO HAY MÁS PRODUCTOS
                if (data.trim() === "") {
                    console.log("No hay más productos");
                    noMoreProducts = true; // ⭐ DETENER SCROLL
                    return;
                }

                document.getElementById('productosContainer')
                    .insertAdjacentHTML('beforeend', data);

                offset += <?= $limit ?>;

                // ⚠️ solo si existe esta función
                if (typeof filtrarProductos === "function") {
                    filtrarProductos();
                }
            })
            .catch(err => console.error("Error scroll:", err))
            .finally(() => {
                loading = false;
                document.getElementById('loader').style.display = "none";
            });
    }
});
</script>

<style>
/* Botón flotante de filtros */
.filtro-btn {
    position: fixed;
    bottom: 20px;
    right: 20px;
    border-radius: 50px;
    padding: 12px 20px;
    z-index: 1100;
}

/* Sidebar filtros */
.sidebar {
    position: fixed;
    top: 0;
    right: -320px;
    width: 300px;
    height: 100%;
    background: #fff;
    border-left: 1px solid #ddd;
    box-shadow: -2px 0 10px rgba(0,0,0,0.1);
    transition: right 0.3s ease;
    z-index: 1200;
}
.sidebar.active { right: 0; }
.sidebar-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    background: #007bff;
    color: white;
}

/* Cards */
.producto-img { height: 200px; object-fit: cover; }
.modal-img {
    max-height: 400px;
    width: 100%;
    object-fit: contain;
    background: #f8f9fa;
}

/* Responsive */
@media(max-width:768px){
    .producto-img { height: 160px; }
    .modal-img { height: 220px; }
}
@media(max-width:576px){
    .producto-img { height: 140px; }
    .modal-img { height: 200px; }
}
</style>

<?php include 'includes/footer.php'; ?>
