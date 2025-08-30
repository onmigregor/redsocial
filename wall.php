<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Verificar autenticación
if (!isAuthenticated()) {
    redirect('login.php');
}

// Obtener información del usuario actual
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$user_id]);
$usuario = $stmt->fetch();

// Obtener amigos del usuario
$stmt = $pdo->prepare("
    SELECT u.* FROM usuarios u
    INNER JOIN amistades a ON (a.usuario_id = ? AND a.amigo_id = u.id) 
    OR (a.amigo_id = ? AND a.usuario_id = u.id)
    WHERE u.id != ?
");
$stmt->execute([$user_id, $user_id, $user_id]);
$amigos = $stmt->fetchAll();

// Procesar búsqueda de usuarios
$search_results = [];
$search_error = '';
$search_term = '';

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_term = cleanInput($_GET['search']);
    
    if (strlen($search_term) < 3) {
        $search_error = 'Debes ingresar al menos 3 caracteres para buscar.';
    } else {
        // Buscar usuarios que coincidan con el término de búsqueda
        $stmt = $pdo->prepare("
            SELECT u.* FROM usuarios u 
            WHERE (u.nombre LIKE ? OR u.email LIKE ?) 
            AND u.id != ?
        ");
        $search_pattern = '%' . $search_term . '%';
        $stmt->execute([$search_pattern, $search_pattern, $user_id]);
        $search_results = $stmt->fetchAll();
    }
}

// Procesar añadir amigo
if (isset($_POST['add_friend']) && isset($_POST['friend_id'])) {
    $friend_id = $_POST['friend_id'];
    
    if (!validateId($friend_id)) {
        // ID inválido, redirigir sin hacer nada
        redirect('wall.php');
    }
    
    // Verificar que no sea amigo ya
    $stmt = $pdo->prepare("
        SELECT id FROM amistades 
        WHERE (usuario_id = ? AND amigo_id = ?) OR (usuario_id = ? AND amigo_id = ?)
    ");
    $stmt->execute([$user_id, $friend_id, $friend_id, $user_id]);
    
    if (!$stmt->fetch()) {
        // Crear la amistad
        $stmt = $pdo->prepare("INSERT INTO amistades (usuario_id, amigo_id) VALUES (?, ?)");
        if ($stmt->execute([$user_id, $friend_id])) {
            // Redirigir para refrescar la página
            redirect('wall.php');
        }
    }
}


?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Wall - Red Social</title>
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
        .user-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 30px;
        }
        .user-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #667eea;
        }
        .friend-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 20px;
            transition: transform 0.3s ease;
        }
        .friend-card:hover {
            transform: translateY(-5px);
        }
        .friend-avatar {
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
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">
                <i class="fas fa-users"></i> Red Social
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user"></i> Hola, <?php echo htmlspecialchars($usuario['nombre']); ?>
                </span>
                <?php if (isAdmin()): ?>
                <a href="admin/panel.php" class="btn btn-warning me-2">
                    <i class="fas fa-tools"></i> Ver Panel Admin
                </a>
                <?php endif; ?>
                <a href="eventos/eventos.php" class="btn btn-outline-primary me-2">
                    <i class="fas fa-calendar-plus"></i> Crear Evento
                </a>
                <a href="login.php?logout=1" class="btn btn-outline-danger">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>
    </nav>

    <div class="container main-container">
        <div class="row">
            <!-- Información del usuario -->
            <div class="col-md-4">
                <div class="user-card">
                    <div class="text-center mb-4">
                        <img src="<?php echo getAvatarUrl($usuario['avatar']); ?>" 
                             alt="Avatar" class="user-avatar mb-3">
                        <h4><?php echo htmlspecialchars($usuario['nombre']); ?></h4>
                        <p class="text-muted"><?php echo $usuario['edad']; ?> años</p>
                        <p class="text-muted"><?php echo htmlspecialchars($usuario['email']); ?></p>
                    </div>
                    
                    <div class="stats-card">
                        <h3><?php echo count($amigos); ?></h3>
                        <p class="mb-0">Amigos</p>
                    </div>
                </div>
            </div>

            <!-- Búsqueda de usuarios -->
            <div class="col-md-8">
                <div class="user-card">
                    <h3 class="mb-4">
                        <i class="fas fa-search text-primary"></i> Buscar Usuarios
                    </h3>
                    
                    <form method="GET" class="mb-4">
                        <div class="input-group">
                            <input type="text" class="form-control" name="search" 
                                   placeholder="Buscar por nombre o email (mínimo 3 caracteres)" 
                                   value="<?php echo htmlspecialchars($search_term); ?>">
                            <button class="btn btn-primary" type="submit">
                                <i class="fas fa-search"></i> Buscar
                            </button>
                        </div>
                    </form>
                    
                    <?php if ($search_error): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i> <?php echo $search_error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($search_results)): ?>
                        <h5 class="mb-3">Resultados de búsqueda:</h5>
                        <div class="row">
                            <?php foreach ($search_results as $user): ?>
                                <?php 
                                // Verificar si el usuario es amigo
                                $is_friend = false;
                                foreach ($amigos as $amigo) {
                                    if ($amigo['id'] == $user['id']) {
                                        $is_friend = true;
                                        break;
                                    }
                                }
                                ?>
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="friend-card">
                                        <div class="d-flex align-items-center mb-2">
                                            <img src="<?php echo getAvatarUrl($user['avatar']); ?>" 
                                                 alt="Avatar" class="friend-avatar me-3">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($user['nombre']); ?></h6>
                                                <small class="text-muted"><?php echo $user['edad']; ?> años</small>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                            </div>
                                        </div>
                                        
                                        <?php if ($is_friend): ?>
                                            <div class="text-center">
                                                <span class="badge bg-info w-100 py-2">
                                                    <i class="fas fa-check-circle"></i> Ya son amigos
                                                </span>
                                            </div>
                                        <?php else: ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="friend_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" name="add_friend" class="btn btn-success btn-sm w-100">
                                                    <i class="fas fa-user-plus"></i> Añadir Amigo
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($search_term && strlen($search_term) >= 3 && empty($search_results)): ?>
                        <div class="text-center py-3">
                            <i class="fas fa-search fa-2x text-muted mb-2"></i>
                            <p class="text-muted">No se encontraron usuarios que coincidan con tu búsqueda.</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Lista de amigos -->
                <div class="user-card">
                    <h3 class="mb-4">
                        <i class="fas fa-heart text-danger"></i> Mis Amigos
                    </h3>
                    
                    <?php if (empty($amigos)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Aún no tienes amigos</h5>
                            <p class="text-muted">¡Conecta con otros usuarios de la red social!</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($amigos as $amigo): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="friend-card">
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo getAvatarUrl($amigo['avatar']); ?>" 
                                                 alt="Avatar" class="friend-avatar me-3">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($amigo['nombre']); ?></h6>
                                                <small class="text-muted"><?php echo $amigo['edad']; ?> años</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Eventos que he creado -->
                <?php
                // Obtener eventos creados por el usuario
                $stmt = $pdo->prepare("
                    SELECT e.*, COUNT(i.usuario_id) as invitados_count 
                    FROM eventos e 
                    LEFT JOIN invitaciones_eventos i ON e.id = i.evento_id 
                    WHERE e.creador_id = ? 
                    GROUP BY e.id 
                    ORDER BY e.fecha DESC
                ");
                $stmt->execute([$user_id]);
                $eventos_creados = $stmt->fetchAll();
                ?>
                
                <div class="user-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="mb-0">
                            <i class="fas fa-calendar-plus text-success"></i> Eventos que he creado
                        </h3>
                        <?php if (!empty($eventos_creados)): ?>
                            <a href="eventos/mis_eventos.php" class="btn btn-outline-success btn-sm">
                                <i class="fas fa-eye"></i> Ver todos
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (empty($eventos_creados)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-plus fa-2x text-muted mb-2"></i>
                            <h6 class="text-muted">Aún no has creado eventos</h6>
                            <p class="text-muted">¡Crea tu primera fiesta!</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php 
                            // Mostrar solo los 3 eventos más recientes
                            $eventos_mostrar = array_slice($eventos_creados, 0, 3);
                            foreach ($eventos_mostrar as $evento): 
                                $fecha_formateada = date('d/m/Y', strtotime($evento['fecha']));
                            ?>
                                <div class="col-md-4 mb-3">
                                    <div class="friend-card">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                                                 style="width: 50px; height: 50px;">
                                                <i class="fas fa-calendar"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($evento['nombre']); ?></h6>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar-day"></i> <?php echo $fecha_formateada; ?>
                                                </small>
                                                <br>
                                                <small class="text-muted">
                                                    <i class="fas fa-users"></i> <?php echo $evento['invitados_count']; ?> invitados
                                                </small>
                                            </div>
                                        </div>
                                        <a href="eventos/eventos_edit.php?id=<?php echo $evento['id']; ?>" 
                                           class="btn btn-outline-success btn-sm w-100">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (count($eventos_creados) > 3): ?>
                            <div class="text-center mt-3">
                                                            <a href="eventos/mis_eventos.php" class="btn btn-success">
                                <i class="fas fa-eye"></i> Ver todos mis eventos (<?php echo count($eventos_creados); ?>)
                            </a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <!-- Eventos por asistir -->
                <?php
                // Obtener eventos a los que está invitado
                $stmt = $pdo->prepare("
                    SELECT e.*, u.nombre as creador_nombre, u.avatar as creador_avatar
                    FROM eventos e 
                    INNER JOIN invitaciones_eventos i ON e.id = i.evento_id 
                    INNER JOIN usuarios u ON e.creador_id = u.id
                    WHERE i.usuario_id = ? 
                    ORDER BY e.fecha ASC
                ");
                $stmt->execute([$user_id]);
                $eventos_invitado = $stmt->fetchAll();
                ?>
                
                <div class="user-card">
                    <h3 class="mb-4">
                        <i class="fas fa-calendar-check text-info"></i> Eventos por asistir
                    </h3>
                    
                    <?php if (empty($eventos_invitado)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-check fa-2x text-muted mb-2"></i>
                            <h6 class="text-muted">No tienes invitaciones pendientes</h6>
                            <p class="text-muted">¡Tus amigos te invitarán pronto!</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($eventos_invitado as $evento): 
                                $fecha_formateada = date('d/m/Y', strtotime($evento['fecha']));
                                $fecha_evento = strtotime($evento['fecha']);
                                $hoy = time();
                                $es_pasado = $fecha_evento < $hoy;
                            ?>
                                <div class="col-md-6 col-lg-4 mb-3">
                                    <div class="friend-card <?php echo $es_pasado ? 'border-warning' : ''; ?>">
                                        <div class="d-flex align-items-center mb-2">
                                            <img src="<?php echo getAvatarUrl($evento['creador_avatar']); ?>" 
                                                 alt="Avatar" class="friend-avatar me-3">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($evento['nombre']); ?></h6>
                                                <small class="text-muted">
                                                    <i class="fas fa-calendar-day"></i> <?php echo $fecha_formateada; ?>
                                                </small>
                                                <br>
                                                <small class="text-muted">
                                                    <i class="fas fa-user"></i> Por: <?php echo htmlspecialchars($evento['creador_nombre']); ?>
                                                </small>
                                                <?php if ($es_pasado): ?>
                                                    <br>
                                                    <small class="text-warning">
                                                        <i class="fas fa-exclamation-triangle"></i> Evento pasado
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <a href="eventos/eventos_show.php?id=<?php echo $evento['id']; ?>" 
                                           class="btn btn-outline-info btn-sm w-100">
                                            <i class="fas fa-eye"></i> Ver detalles
                                        </a>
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