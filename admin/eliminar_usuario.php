<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Verificar autenticación y permisos de administrador
if (!isAuthenticated()) {
    redirect('../login.php');
}

if (!isAdmin()) {
    redirect('../wall.php');
}

$id = $_GET['id'] ?? 0;

if (!validateId($id)) {
    redirect('panel.php');
}

// Obtener datos del usuario a eliminar
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$id]);
$usuario = $stmt->fetch();

if (!$usuario) {
    redirect('panel.php');
}

// Verificar que no se elimine a sí mismo
if ($id == $_SESSION['user_id']) {
    redirect('panel.php');
}

// Eliminar el usuario (las amistades se eliminan automáticamente por CASCADE)
$stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
if ($stmt->execute([$id])) {
    $_SESSION['message'] = 'Usuario eliminado exitosamente.';
} else {
    $_SESSION['error'] = 'Error al eliminar el usuario.';
}

redirect('panel.php');
?> 