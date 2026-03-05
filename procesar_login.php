<?php
include 'config/db.php';

// Duración de la cookie: 30 días
$duracion = 30 * 24 * 60 * 60; // 30 días en segundos

session_set_cookie_params([
    'lifetime' => $duracion,
    'path' => '/',
    'domain' => '',
    'secure' => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

header('Content-Type: application/json');

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    echo json_encode(['success' => false, 'error' => 'Completa todos los campos']);
    exit;
}

// Buscar al vendedor
$sql = "SELECT id, nombre, password, slug FROM vendedores WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();

    // Verificar contraseña
    if (password_verify($password, $user['password'])) {
        $_SESSION['vendedor_id'] = $user['id'];
        $_SESSION['vendedor_nombre'] = $user['nombre'];
        $_SESSION['vendedor_slug'] = $user['slug'];

        echo json_encode(['success' => true]);
        exit;
    } else {
        echo json_encode(['success' => false, 'error' => 'Contraseña incorrecta']);
        exit;
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Usuario no encontrado']);
    exit;
}
