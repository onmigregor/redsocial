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

// Obtener todos los usuarios para los select
$stmt = $pdo->query("SELECT * FROM usuarios ORDER BY nombre");
$usuarios = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $usuario_id = (int)$_POST['usuario_id'];
    $amigo_id = (int)$_POST['amigo_id'];
    
    // Validaciones
    if ($usuario_id <= 0 || $amigo_id <= 0) {
        $error = 'Por favor, selecciona dos usuarios válidos.';
    } elseif ($usuario_id == $amigo_id) {
        $error = 'Un usuario no puede ser amigo de sí mismo.';
    } else {
        // Verificar si la amistad ya existe
        $stmt = $pdo->prepare("
            SELECT id FROM amistades 
            WHERE (usuario_id = ? AND amigo_id = ?) OR (usuario_id = ? AND amigo_id = ?)
        ");
        $stmt->execute([$usuario_id, $amigo_id, $amigo_id, $usuario_id]);
        
        if ($stmt->fetch()) {
            $error = 'Esta amistad ya existe.';
        } else {
            // Crear la amistad
            $stmt = $pdo->prepare("INSERT INTO amistades (usuario_id, amigo_id) VALUES (?, ?)");
            
            if ($stmt->execute([$usuario_id, $amigo_id])) {
                $message = 'Amistad creada exitosamente.';
            } else {
                $error = 'Error al crear la amistad.';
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
    <title>Crear Amistad - Panel de Administración</title>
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
        .user-option {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .user-option:hover {
            border-color: #667eea;
            background-color: #f8f9ff;
        }
        .user-option.selected {
            border-color: #667eea;
            background-color: #f8f9ff;
        }
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #667eea;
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
                        <i class="fas fa-handshake"></i> Crear Nueva Amistad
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
                                <div class="mb-4">
                                    <label class="form-label">Seleccionar Primer Usuario *</label>
                                    <select class="form-select" name="usuario_id" required>
                                        <option value="">Selecciona un usuario</option>
                                        <?php foreach ($usuarios as $usuario): ?>
                                            <option value="<?php echo $usuario['id']; ?>">
                                                <?php echo htmlspecialchars($usuario['nombre']); ?> 
                                                (<?php echo htmlspecialchars($usuario['email']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <label class="form-label">Seleccionar Segundo Usuario *</label>
                                    <select class="form-select" name="amigo_id" required>
                                        <option value="">Selecciona un usuario</option>
                                        <?php foreach ($usuarios as $usuario): ?>
                                            <option value="<?php echo $usuario['id']; ?>">
                                                <?php echo htmlspecialchars($usuario['nombre']); ?> 
                                                (<?php echo htmlspecialchars($usuario['email']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Nota:</strong> Al crear una amistad, ambos usuarios se convertirán en amigos mutuos.
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="panel.php" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Cancelar
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-handshake"></i> Crear Amistad
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Lista de usuarios disponibles -->
                <div class="admin-card">
                    <h4 class="mb-3">
                        <i class="fas fa-users"></i> Usuarios Disponibles
                    </h4>
                    <div class="row">
                        <?php foreach ($usuarios as $usuario): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="user-option">
                                    <div class="d-flex align-items-center">
                                        <img src="<?php echo '../' . getAvatarUrl($usuario['avatar']); ?>" 
                                             alt="Avatar" class="user-avatar me-3">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($usuario['nombre']); ?></h6>
                                            <small class="text-muted"><?php echo htmlspecialchars($usuario['email']); ?></small>
                                            <br>
                                            <small class="text-muted"><?php echo $usuario['edad']; ?> años</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 