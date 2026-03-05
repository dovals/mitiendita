<?php
include 'config/db.php';

$nombre   = $_POST['nombre'];
$telefono = $_POST['telefono'];
$email    = $_POST['email'];
$password = password_hash($_POST['password'], PASSWORD_DEFAULT);

function generateSlug($name) {
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    return $slug . '-' . uniqid(); // uniqid() asegura que sea único
}

$slug = generateSlug($nombre);

// Verificar si el correo ya existe
$sql = "SELECT id FROM vendedores WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    echo "<script>alert('El correo ya está registrado, intenta con otro'); window.location='register.php';</script>";
    exit;
}

$stmt->close();

// Insertar si no existe
$sql = "INSERT INTO vendedores (nombre, telefono, email, password, slug) VALUES (?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sssss", $nombre, $telefono, $email, $password, $slug);

if ($stmt->execute()) {
    echo "<script>alert('Registro exitoso. Ahora puedes iniciar sesión'); window.location='login.php';</script>";
} else {
    echo "<script>alert('Error al registrar. Intenta más tarde'); window.location='register.php';</script>";
}
?>
