<?php
// Función para verificar si el usuario está autenticado
function isAuthenticated() {
    return isset($_SESSION['user_id']);
}

// Función para verificar si el usuario es administrador
function isAdmin() {
    return isset($_SESSION['es_admin']) && $_SESSION['es_admin'] == 1;
}

// Función para redirigir
function redirect($url) {
    header("Location: $url");
    exit();
}

// Función para obtener el hash de la contraseña
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Función para verificar la contraseña
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Función para obtener el avatar URL
function getAvatarUrl($avatarNumber) {
    return "img/avatar" . $avatarNumber . ".jpg";
}

// Función para limpiar datos de entrada
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Función para mostrar mensajes de error
function showError($message) {
    return "<div class='alert alert-danger'>$message</div>";
}

// Función para mostrar mensajes de éxito
function showSuccess($message) {
    return "<div class='alert alert-success'>$message</div>";
}

// Función para validar y convertir fecha de formato dd/mm/yyyy a yyyy-mm-dd
function validateAndConvertDate($date_string) {
    $parts = explode('/', $date_string);
    
    if (count($parts) !== 3) {
        return false;
    }
    
    $dia = (int)$parts[0];
    $mes = (int)$parts[1];
    $anio = (int)$parts[2];
    
    if (!checkdate($mes, $dia, $anio)) {
        return false;
    }
    
    return sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
}

// Función para validar ID numérico
function validateId($id) {
    return filter_var($id, FILTER_VALIDATE_INT) !== false && $id > 0;
}
?> 