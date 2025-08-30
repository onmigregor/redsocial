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

// Obtener todas las amistades con información de los usuarios
$stmt = $pdo->query("
    SELECT 
        a.id as amistad_id,
        a.fecha_amistad,
        u1.id as usuario1_id,
        u1.nombre as usuario1_nombre,
        u1.email as usuario1_email,
        u1.avatar as usuario1_avatar,
        u2.id as usuario2_id,
        u2.nombre as usuario2_nombre,
        u2.email as usuario2_email,
        u2.avatar as usuario2_avatar
    FROM amistades a
    INNER JOIN usuarios u1 ON a.usuario_id = u1.id
    INNER JOIN usuarios u2 ON a.amigo_id = u2.id
    ORDER BY a.fecha_amistad DESC
");
$amistades = $stmt->fetchAll();


?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Amistades - Panel de Administración</title>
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
        .friendship-card {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #667eea;
            transition: transform 0.3s ease;
        }
        .friendship-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #667eea;
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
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
                <a href="crear_amistad.php" class="btn btn-primary me-2">
                    <i class="fas fa-handshake"></i> Crear Amistad
                </a>
                <a href="../login.php?logout=1" class="btn btn-outline-danger">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>
    </nav>

    <div class="container main-container">
        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stats-card">
                    <h3><?php echo count($amistades); ?></h3>
                    <p class="mb-0">Total Amistades</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <h3>
                        <?php 
                        $stmt = $pdo->query("SELECT COUNT(DISTINCT usuario_id) + COUNT(DISTINCT amigo_id) - COUNT(*) as usuarios_conectados FROM amistades");
                        echo $stmt->fetch()['usuarios_conectados'];
                        ?>
                    </h3>
                    <p class="mb-0">Usuarios Conectados</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stats-card">
                    <h3>
                        <?php 
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM usuarios");
                        $total_usuarios = $stmt->fetch()['total'];
                        $usuarios_conectados = count(array_unique(array_merge(
                            array_column($amistades, 'usuario1_id'),
                            array_column($amistades, 'usuario2_id')
                        )));
                        echo round(($usuarios_conectados / $total_usuarios) * 100, 1) . '%';
                        ?>
                    </h3>
                    <p class="mb-0">Usuarios con Amigos</p>
                </div>
            </div>
        </div>

        <!-- Lista de amistades -->
        <div class="admin-card">
            <h3 class="mb-4">
                <i class="fas fa-heart text-danger"></i> Todas las Amistades
            </h3>
            
            <?php if (empty($amistades)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No hay amistades registradas</h5>
                    <p class="text-muted">¡Crea la primera amistad en la red social!</p>
                    <a href="crear_amistad.php" class="btn btn-primary">
                        <i class="fas fa-handshake"></i> Crear Primera Amistad
                    </a>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($amistades as $amistad): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="friendship-card">
                                <div class="d-flex align-items-center mb-3">
                                    <img src="<?php echo '../' . getAvatarUrl($amistad['usuario1_avatar']); ?>" 
                                         alt="Avatar" class="user-avatar me-2">
                                    <div class="text-center flex-grow-1">
                                        <i class="fas fa-heart text-danger"></i>
                                    </div>
                                    <img src="<?php echo '../' . getAvatarUrl($amistad['usuario2_avatar']); ?>" 
                                         alt="Avatar" class="user-avatar ms-2">
                                </div>
                                
                                <div class="text-center mb-3">
                                    <h6 class="mb-1">
                                        <a href="ver_usuario.php?id=<?php echo $amistad['usuario1_id']; ?>" 
                                           class="text-decoration-none">
                                            <?php echo htmlspecialchars($amistad['usuario1_nombre']); ?>
                                        </a>
                                    </h6>
                                    <small class="text-muted">y</small>
                                    <h6 class="mb-1">
                                        <a href="ver_usuario.php?id=<?php echo $amistad['usuario2_id']; ?>" 
                                           class="text-decoration-none">
                                            <?php echo htmlspecialchars($amistad['usuario2_nombre']); ?>
                                        </a>
                                    </h6>
                                </div>
                                
                                <div class="text-center">
                                    <small class="text-muted">
                                        <i class="fas fa-calendar"></i>
                                        Amigos desde: <?php echo date('d/m/Y', strtotime($amistad['fecha_amistad'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 