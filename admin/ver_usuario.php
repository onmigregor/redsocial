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

// Obtener datos del usuario
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$id]);
$usuario = $stmt->fetch();

if (!$usuario) {
    redirect('panel.php');
}

// Obtener amigos del usuario
$stmt = $pdo->prepare("
    SELECT u.* FROM usuarios u
    INNER JOIN amistades a ON (a.usuario_id = ? AND a.amigo_id = u.id) 
    OR (a.amigo_id = ? AND a.usuario_id = u.id)
    WHERE u.id != ?
    ORDER BY u.nombre
");
$stmt->execute([$id, $id, $id]);
$amigos = $stmt->fetchAll();


?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Usuario - Panel de Administración</title>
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
        .user-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #667eea;
        }
        .friend-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #667eea;
        }
        .info-item {
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
        }
        .info-item:last-child {
            border-bottom: none;
        }
        .friend-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            transition: transform 0.3s ease;
        }
        .friend-card:hover {
            transform: translateY(-2px);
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
        <div class="row">
            <!-- Información del usuario -->
            <div class="col-md-4">
                <div class="admin-card">
                    <div class="text-center mb-4">
                        <img src="<?php echo '../' . getAvatarUrl($usuario['avatar']); ?>" 
                             alt="Avatar" class="user-avatar mb-3">
                        <h3><?php echo htmlspecialchars($usuario['nombre']); ?></h3>
                        <?php if ($usuario['es_admin']): ?>
                            <span class="badge bg-warning fs-6">Administrador</span>
                        <?php else: ?>
                            <span class="badge bg-secondary fs-6">Usuario</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="info-item">
                        <strong><i class="fas fa-envelope text-primary"></i> Email:</strong>
                        <p class="mb-0"><?php echo htmlspecialchars($usuario['email']); ?></p>
                    </div>
                    
                    <div class="info-item">
                        <strong><i class="fas fa-birthday-cake text-success"></i> Edad:</strong>
                        <p class="mb-0"><?php echo $usuario['edad']; ?> años</p>
                    </div>
                    
                    <div class="info-item">
                        <strong><i class="fas fa-calendar text-info"></i> Fecha de Registro:</strong>
                        <p class="mb-0"><?php echo date('d/m/Y H:i', strtotime($usuario['fecha_registro'])); ?></p>
                    </div>
                    
                    <div class="info-item">
                        <strong><i class="fas fa-users text-danger"></i> Total de Amigos:</strong>
                        <p class="mb-0"><?php echo count($amigos); ?></p>
                    </div>
                    
                    <div class="mt-4">
                        <a href="editar_usuario.php?id=<?php echo $usuario['id']; ?>" 
                           class="btn btn-warning w-100 mb-2">
                            <i class="fas fa-edit"></i> Editar Usuario
                        </a>
                        <?php if ($usuario['id'] != $_SESSION['user_id']): ?>
                            <a href="eliminar_usuario.php?id=<?php echo $usuario['id']; ?>" 
                               class="btn btn-danger w-100"
                               onclick="return confirm('¿Estás seguro de eliminar este usuario?')">
                                <i class="fas fa-trash"></i> Eliminar Usuario
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Lista de amigos -->
            <div class="col-md-8">
                <div class="admin-card">
                    <h3 class="mb-4">
                        <i class="fas fa-heart text-danger"></i> Amigos de <?php echo htmlspecialchars($usuario['nombre']); ?>
                    </h3>
                    
                    <?php if (empty($amigos)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Este usuario no tiene amigos</h5>
                            <p class="text-muted">Puedes crear amistades desde el panel de administración.</p>
                            <a href="crear_amistad.php" class="btn btn-primary">
                                <i class="fas fa-handshake"></i> Crear Amistad
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($amigos as $amigo): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="friend-card">
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo '../' . getAvatarUrl($amigo['avatar']); ?>" 
                                                 alt="Avatar" class="friend-avatar me-3">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($amigo['nombre']); ?></h6>
                                                <small class="text-muted"><?php echo $amigo['edad']; ?> años</small>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($amigo['email']); ?></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 