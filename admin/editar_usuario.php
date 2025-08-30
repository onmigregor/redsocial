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

$message = '';
$error = '';
$usuario = null;

// Obtener ID del usuario a editar
$id = $_GET['id'] ?? 0;

if (!validateId($id)) {
    redirect('panel.php');
}

// Obtener datos del usuario
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$id]);
$usuario = $stmt->fetch();

if (!$usuario) {
    redirect('panel.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = cleanInput($_POST['email']);
    $nombre = cleanInput($_POST['nombre']);
    $edad = (int)$_POST['edad'];
    $avatar = (int)$_POST['avatar'];
    $es_admin = isset($_POST['es_admin']) ? 1 : 0;
    
    // Validaciones
    if (empty($email) || empty($nombre) || $edad <= 0) {
        $error = 'Por favor, completa todos los campos correctamente.';
    } elseif ($edad < 13 || $edad > 120) {
        $error = 'La edad debe estar entre 13 y 120 años.';
    } elseif ($avatar < 1 || $avatar > 3) {
        $error = 'Selecciona un avatar válido.';
    } else {
        // Verificar si el email ya existe (excluyendo el usuario actual)
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
        $stmt->execute([$email, $id]);
        
        if ($stmt->fetch()) {
            $error = 'El email ya está registrado por otro usuario.';
        } else {
            // Verificar si el nombre ya existe (excluyendo el usuario actual)
            $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE nombre = ? AND id != ?");
            $stmt->execute([$nombre, $id]);
            
            if ($stmt->fetch()) {
                $error = 'El nombre ya está registrado por otro usuario.';
            } else {
                // Actualizar el usuario
                $stmt = $pdo->prepare("
                    UPDATE usuarios 
                    SET email = ?, nombre = ?, edad = ?, avatar = ?, es_admin = ?
                    WHERE id = ?
                ");
                
                if ($stmt->execute([$email, $nombre, $edad, $avatar, $es_admin, $id])) {
                    $message = 'Usuario actualizado exitosamente.';
                    // Actualizar datos en la variable
                    $usuario['email'] = $email;
                    $usuario['nombre'] = $nombre;
                    $usuario['edad'] = $edad;
                    $usuario['avatar'] = $avatar;
                    $usuario['es_admin'] = $es_admin;
                } else {
                    $error = 'Error al actualizar el usuario.';
                }
            }
        }
    }
}


?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuario - Panel de Administración</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .navbar {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(10px);
        }
        .main-container {
            padding: 30px 0;
        }
        .admin-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 30px;
        }
        .avatar-option {
            border: 3px solid #e9ecef;
            border-radius: 10px;
            padding: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .avatar-option:hover {
            border-color: #667eea;
            transform: translateY(-2px);
        }
        .avatar-option.selected {
            border-color: #667eea;
            background-color: #f8f9ff;
        }
        .avatar-option img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container">
            <a class="navbar-brand fw-bold" href="panel.php">
                <i class="fas fa-crown text-warning"></i> Panel de Administración
            </a>
            <div class="navbar-nav ms-auto">
                <a href="panel.php" class="btn btn-outline-secondary me-2">
                    <i class="fas fa-arrow-left"></i> Volver al Panel
                </a>
                <a href="../login.php?logout=1" class="btn btn-outline-danger">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>
    </nav>

    <div class="container main-container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="admin-card">
                    <h3 class="mb-4">
                        <i class="fas fa-user-edit"></i> Editar Usuario
                    </h3>
                    
                    <?php if ($message): ?>
                        <?php echo showSuccess($message); ?>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <?php echo showError($error); ?>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email *</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($usuario['email']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nombre" class="form-label">Nombre *</label>
                                    <input type="text" class="form-control" id="nombre" name="nombre" 
                                           value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edad" class="form-label">Edad *</label>
                                    <input type="number" class="form-control" id="edad" name="edad" 
                                           value="<?php echo $usuario['edad']; ?>" min="13" max="120" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Tipo de Usuario</label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="es_admin" name="es_admin"
                                               <?php echo $usuario['es_admin'] ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="es_admin">
                                            Es Administrador
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Seleccionar Avatar *</label>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="avatar-option <?php echo $usuario['avatar'] == 1 ? 'selected' : ''; ?>" 
                                         onclick="selectAvatar(1)">
                                        <img src="../img/avatar1.jpg" alt="Avatar 1">
                                        <p class="mt-2 mb-0">Avatar 1</p>
                                    </div>
                                    <input type="radio" name="avatar" value="1" 
                                           <?php echo $usuario['avatar'] == 1 ? 'checked' : ''; ?> style="display: none;" required>
                                </div>
                                <div class="col-md-4">
                                    <div class="avatar-option <?php echo $usuario['avatar'] == 2 ? 'selected' : ''; ?>" 
                                         onclick="selectAvatar(2)">
                                        <img src="../img/avatar2.jpg" alt="Avatar 2">
                                        <p class="mt-2 mb-0">Avatar 2</p>
                                    </div>
                                    <input type="radio" name="avatar" value="2" 
                                           <?php echo $usuario['avatar'] == 2 ? 'checked' : ''; ?> style="display: none;">
                                </div>
                                <div class="col-md-4">
                                    <div class="avatar-option <?php echo $usuario['avatar'] == 3 ? 'selected' : ''; ?>" 
                                         onclick="selectAvatar(3)">
                                        <img src="../img/avatar3.jpg" alt="Avatar 3">
                                        <p class="mt-2 mb-0">Avatar 3</p>
                                    </div>
                                    <input type="radio" name="avatar" value="3" 
                                           <?php echo $usuario['avatar'] == 3 ? 'checked' : ''; ?> style="display: none;">
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Nota:</strong> La contraseña no se puede cambiar desde aquí. 
                            El usuario debe usar la contraseña por defecto: "12345678"
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="panel.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Cancelar
                            </a>
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-save"></i> Actualizar Usuario
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectAvatar(avatarNumber) {
            // Remover selección anterior
            document.querySelectorAll('.avatar-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            // Seleccionar el nuevo avatar
            document.querySelector(`input[value="${avatarNumber}"]`).checked = true;
            event.currentTarget.classList.add('selected');
        }
    </script>
</body>
</html> 