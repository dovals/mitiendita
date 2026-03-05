<?php
include 'config/db.php';

// Validar que venga el id
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Producto no especificado.");
}

$id = intval($_GET['id']);

// Obtener producto
$sql = "SELECT p.*, v.nombre AS vendedor_nombre, v.telefono 
        FROM productos p
        JOIN vendedores v ON p.vendedor_id = v.id
        WHERE p.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Producto no encontrado.");
}

$producto = $result->fetch_assoc();

// Obtener imágenes del producto
$sqlImgs = "SELECT ruta_imagen FROM producto_imagenes WHERE producto_id = ?";
$stmtImgs = $conn->prepare($sqlImgs);
$stmtImgs->bind_param("i", $id);
$stmtImgs->execute();
$resImgs = $stmtImgs->get_result();

$imagenes = [];
while ($row = $resImgs->fetch_assoc()) {
    $imagenes[] = $row['ruta_imagen'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title><?php echo htmlspecialchars($producto['nombre']); ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1"> <!-- hace responsivo -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background-color: #f8f9fa; }
    .producto-container {
      background: #fff;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    img {
      object-fit: cover;
      max-height: 500px;
    }
    @media (max-width: 768px) {
      img {
        max-height: 350px;
      }
    }
    /* Botón flotante */
    .btn-flotante {
      position: fixed;
      bottom: 20px;
      right: 20px;
      background: #0d6efd;
      color: white;
      border-radius: 50px;
      padding: 12px 20px;
      font-weight: bold;
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
      text-decoration: none;
      transition: 0.3s;
    }
    .btn-flotante:hover {
      background: #0b5ed7;
      transform: scale(1.05);
    }
  </style>
</head>
<body>
  <div class="container py-4">
    <div class="producto-container">
      <div class="row g-4">
        <!-- Columna de imágenes -->
        <div class="col-12 col-md-6">
          <?php if (count($imagenes) > 1): ?>
            <div id="carouselProducto" class="carousel slide" data-bs-ride="carousel">
              <div class="carousel-inner">
                <?php foreach ($imagenes as $index => $img): ?>
                  <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                    <img src="<?php echo htmlspecialchars($img); ?>" class="d-block w-100 rounded" alt="Imagen producto">
                  </div>
                <?php endforeach; ?>
              </div>
              <button class="carousel-control-prev" type="button" data-bs-target="#carouselProducto" data-bs-slide="prev">
                <span class="carousel-control-prev-icon"></span>
              </button>
              <button class="carousel-control-next" type="button" data-bs-target="#carouselProducto" data-bs-slide="next">
                <span class="carousel-control-next-icon"></span>
              </button>
            </div>
          <?php else: ?>
            <?php if (!empty($imagenes)): ?>
              <img src="<?php echo htmlspecialchars($imagenes[0]); ?>" class="img-fluid rounded w-100" alt="Imagen producto">
            <?php endif; ?>
          <?php endif; ?>
        </div>

        <!-- Columna de datos -->
        <div class="col-12 col-md-6">
          <h2 class="fw-bold"><?php echo htmlspecialchars($producto['nombre']); ?></h2>
          <p class="text-muted"><?php echo nl2br(htmlspecialchars($producto['descripcion'])); ?></p>
          <h4 class="text-success fw-bold">$<?php echo number_format($producto['precio'], 2); ?></h4>
          <p class="mb-1">Vendedor: <strong><?php echo htmlspecialchars($producto['vendedor_nombre']); ?></strong></p>
        </div>
      </div>
    </div>
  </div>

  <!-- Botón flotante de regresar -->
  <a href="index.php" class="btn-flotante">← Regresar a la tienda</a>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
