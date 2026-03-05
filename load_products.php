<?php
include 'config/db.php';

$buscar = $_GET['buscar'] ?? '';
$precioMin = $_GET['precioMin'] ?? 0;
$precioMax = $_GET['precioMax'] ?? 999999;

$sql = "SELECT p.*, v.telefono 
        FROM productos p
        JOIN vendedores v ON p.vendedor_id = v.id
        WHERE (p.nombre LIKE ? OR p.descripcion LIKE ?)
          AND p.precio BETWEEN ? AND ?
        ORDER BY p.id DESC";

$stmt = $conn->prepare($sql);
$like = "%$buscar%";
$stmt->bind_param("ssdd", $like, $like, $precioMin, $precioMax);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    // Texto predeterminado para WhatsApp con el link al producto
    $mensaje = "Hola, me interesa el producto: ".$row['nombre'].". Aquí el link: https://mitienditaonline.infinityfree.me/producto.php?id=".$row['id']."&whatsapp=1. ¿Sigue disponible?";

    echo '<div class="col-6 col-md-3 mb-3">';
    echo '  <div class="card h-100">';
    echo '    <img src="'.htmlspecialchars($row['ruta_imagen']).'" class="card-img-top" alt="'.htmlspecialchars($row['nombre']).'">';
    echo '    <div class="card-body">';
    echo '      <h6 class="card-title">'.htmlspecialchars($row['nombre']).'</h6>';
    echo '      <p class="card-text">'.substr(htmlspecialchars($row['descripcion']), 0, 50).'...</p>';
    echo '      <p class="text-success fw-bold">$'.$row['precio'].'</p>';
    echo '      <a href="https://wa.me/52'.$row['telefono'].'?text='.urlencode($mensaje).'" class="btn btn-success w-100" target="_blank">Contactar</a>';
    echo '    </div>';
    echo '  </div>';
    echo '</div>';
}
?>
