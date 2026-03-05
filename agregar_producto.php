<?php
session_start();
if (!isset($_SESSION['vendedor_id'])) {
    header("Location: login.php");
    exit;
}
include 'includes/header.php';
?>

<!-- Activar soporte para light/dark en móviles -->
<meta name="color-scheme" content="light dark">

<div class="container mt-4">
    <h2 class="mb-4">Agregar Producto</h2>

    <form id="formAgregarProducto" method="POST" enctype="multipart/form-data" action="procesar_agregar_producto.php">
        <div class="mb-3">
            <label for="nombre" class="form-label">Nombre del producto</label>
            <input type="text" name="nombre" id="nombre" class="form-control" placeholder="Ej. Camisa Azul" required>
        </div>

        <div class="mb-3">
            <label for="descripcion" class="form-label">Descripción</label>
            <textarea name="descripcion" id="descripcion" rows="4" class="form-control" placeholder="Escribe la descripción..." required></textarea>
        </div>

        <div class="mb-3">
            <label for="precio" class="form-label">Precio</label>
            <input type="number" step="0.01" name="precio" id="precio" class="form-control" placeholder="0.00" required>
        </div>

        <div class="mb-3">
            <label for="cantidad" class="form-label">Cantidad disponible</label>
            <input type="number" name="cantidad" id="cantidad" class="form-control" placeholder="0" required>
        </div>

        <div class="mb-3">
            <label for="categoria_id" class="form-label">Categoría</label>
            <select name="categoria_id" id="categoria_id" class="form-select" required>
                <option value="">Seleccione una categoría</option>
                <?php
                require 'config/db.php';
                $categorias = $conn->query("SELECT * FROM categorias ORDER BY nombre ASC");
                while ($cat = $categorias->fetch_assoc()) {
                    echo "<option value='{$cat['id']}'>".htmlspecialchars($cat['nombre'])."</option>";
                }
                ?>
            </select>
        </div>

        <div class="mb-3">
            <label for="imagen" class="form-label">Imágenes (máx. 5)</label>
            <input type="file" name="imagen[]" id="imagen" class="form-control" accept="image/*" multiple>
            <small id="imagenHelp" class="form-text text-muted">Puede seleccionar hasta 5 imágenes.</small>
        </div>

        <button type="submit" class="btn btn-primary">Guardar Producto</button>
    </form>
</div>

<style>
/* ✅ Labels siempre visibles */
label.form-label {
    font-weight: 600 !important;
    color: #000 !important; /* negros en light */
    opacity: 1 !important;
}

/* ✅ Inputs y selects en modo claro */
.form-control,
.form-select {
    color: #000 !important;
    background-color: #fff !important;
}

/* ✅ Placeholders en modo claro */
.form-control::placeholder {
    color: #666 !important;
    opacity: 1 !important;
}

/* 🌙 Dark mode */
@media (prefers-color-scheme: dark) {
    label.form-label {
        color: #fff !important; /* blancos en dark */
    }
    .form-control,
    .form-select {
        background-color: #222 !important;
        color: #fff !important;
        border: 1px solid #444 !important;
    }
    .form-control::placeholder {
        color: #bbb !important;
    }
}
</style>

<script>
// Validación para máximo 5 imágenes
document.getElementById('formAgregarProducto').addEventListener('submit', function (e) {
    const input = document.getElementById('imagen');
    if (input.files.length > 5) {
        e.preventDefault();
        alert("Solo puedes subir un máximo de 5 imágenes.");
    }
});
</script>

<?php include 'includes/footer.php'; ?>
