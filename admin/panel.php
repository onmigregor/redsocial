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

// Obtener todos los usuarios
$stmt = $pdo->query("SELECT * FROM usuarios ORDER BY nombre");
$usuarios = $stmt->fetchAll();



// Mostrar mensajes de sesión
$message = '';
$error = '';
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - Red Social</title>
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
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
        }
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #667eea;
        }
        .btn-action {
            margin: 2px;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">
                <i class="fas fa-crown text-warning"></i> Panel de Administración
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user-shield"></i> Admin: <?php echo htmlspecialchars($_SESSION['nombre']); ?>
                </span>
                <a href="../login.php?logout=1" class="btn btn-outline-danger">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>
    </nav>

    <div class="container main-container">
        <?php if ($message): ?>
            <?php echo showSuccess($message); ?>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <?php echo showError($error); ?>
        <?php endif; ?>
        
        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stats-card">
                    <h3><?php echo count($usuarios); ?></h3>
                    <p class="mb-0">Total Usuarios</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <h3><?php echo count(array_filter($usuarios, function($u) { return $u['es_admin']; })); ?></h3>
                    <p class="mb-0">Administradores</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <h3><?php echo count(array_filter($usuarios, function($u) { return !$u['es_admin']; })); ?></h3>
                    <p class="mb-0">Usuarios Normales</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <h3>
                        <?php 
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM amistades");
                        echo $stmt->fetch()['total'];
                        ?>
                    </h3>
                    <p class="mb-0">Amistades</p>
                </div>
            </div>
        </div>

        <!-- Acciones rápidas -->
        <div class="admin-card">
            <h3 class="mb-4">
                <i class="fas fa-tools"></i> Acciones Rápidas
            </h3>
            <div class="row">
                <div class="col-md-3 mb-3">
                    <a href="crear_usuario.php" class="btn btn-success w-100">
                        <i class="fas fa-user-plus"></i> Crear Usuario
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="crear_amistad.php" class="btn btn-primary w-100">
                        <i class="fas fa-handshake"></i> Crear Amistad
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="ver_amistades.php" class="btn btn-info w-100">
                        <i class="fas fa-users"></i> Ver Amistades
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="../wall.php" class="btn btn-secondary w-100">
                        <i class="fas fa-eye"></i> Ver como Usuario
                    </a>
                </div>
            </div>
        </div>

        <!-- Lista de usuarios -->
        <div class="admin-card">
            <h3 class="mb-4">
                <i class="fas fa-users"></i> Gestión de Usuarios
            </h3>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Avatar</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Edad</th>
                            <th>Tipo</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $usuario): ?>
                            <tr>
                                <td>
                                    <img src="<?php echo '../' . getAvatarUrl($usuario['avatar']); ?>" 
                                         alt="Avatar" class="user-avatar">
                                </td>
                                <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                <td><?php echo $usuario['edad']; ?> años</td>
                                <td>
                                    <?php if ($usuario['es_admin']): ?>
                                        <span class="badge bg-warning">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Usuario</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($usuario['fecha_registro'])); ?></td>
                                <td>
                                    <a href="ver_usuario.php?id=<?php echo $usuario['id']; ?>" 
                                       class="btn btn-sm btn-info btn-action">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="editar_usuario.php?id=<?php echo $usuario['id']; ?>" 
                                       class="btn btn-sm btn-warning btn-action">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($usuario['id'] != $_SESSION['user_id']): ?>
                                        <a href="eliminar_usuario.php?id=<?php echo $usuario['id']; ?>" 
                                           class="btn btn-sm btn-danger btn-action"
                                           onclick="return confirm('¿Estás seguro de eliminar este usuario?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 