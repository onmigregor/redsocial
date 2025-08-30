<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Verificar autenticación
if (!isAuthenticated()) {
    redirect('../login.php');
}

// Obtener información del usuario actual
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$user_id]);
$usuario = $stmt->fetch();

// Verificar que se proporcionó un ID de evento
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('../wall.php');
}

$evento_id = $_GET['id'];
if (!validateId($evento_id)) {
    redirect('../wall.php');
}

// Obtener el evento y verificar que el usuario está invitado O es el creador
$stmt = $pdo->prepare("
    SELECT e.*, u.nombre as creador_nombre, u.avatar as creador_avatar, u.email as creador_email
    FROM eventos e 
    INNER JOIN usuarios u ON e.creador_id = u.id
    WHERE e.id = ? AND (e.creador_id = ? OR EXISTS (
        SELECT 1 FROM invitaciones_eventos i 
        WHERE i.evento_id = e.id AND i.usuario_id = ?
    ))
");
$stmt->execute([$evento_id, $user_id, $user_id]);
$evento = $stmt->fetch();

if (!$evento) {
    redirect('../wall.php');
}

// Obtener todos los invitados al evento
$stmt = $pdo->prepare("
    SELECT u.* FROM usuarios u
    INNER JOIN invitaciones_eventos i ON u.id = i.usuario_id
    WHERE i.evento_id = ?
    ORDER BY u.nombre
");
$stmt->execute([$evento_id]);
$invitados = $stmt->fetchAll();

// Formatear fecha
$fecha_formateada = date('d/m/Y', strtotime($evento['fecha']));
$fecha_evento = strtotime($evento['fecha']);
$hoy = time();
$es_pasado = $fecha_evento < $hoy;


?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles del Evento - Red Social</title>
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
        .card {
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
        .evento-header {
            background: linear-gradient(135deg, #17a2b8 0%, #20c997 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            text-align: center;
        }
        .evento-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 32px;
        }
        .invitado-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }
        .invitado-card:hover {
            border-color: #17a2b8;
            background: #e9ecef;
        }
        .invitado-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #17a2b8;
        }
        .creador-info {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .evento-pasado {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%) !important;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light">
        <div class="container">
            <a class="navbar-brand fw-bold" href="../wall.php">
                <i class="fas fa-users"></i> Red Social
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user"></i> Hola, <?php echo htmlspecialchars($usuario['nombre']); ?>
                </span>
                <a href="../wall.php" class="btn btn-outline-primary me-2">
                    <i class="fas fa-home"></i> Mi Wall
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
                <div class="card">
                    <div class="text-center mb-4">
                        <img src="../<?php echo getAvatarUrl($usuario['avatar']); ?>" 
                             alt="Avatar" class="user-avatar mb-3">
                        <h4><?php echo htmlspecialchars($usuario['nombre']); ?></h4>
                        <p class="text-muted"><?php echo $usuario['edad']; ?> años</p>
                        <p class="text-muted"><?php echo htmlspecialchars($usuario['email']); ?></p>
                    </div>
                    
                    <div class="text-center">
                        <h5 class="text-info">
                            <i class="fas fa-calendar-check"></i> Detalles del Evento
                        </h5>
                        <p class="text-muted">Información completa del evento</p>
                    </div>
                </div>
            </div>

            <!-- Detalles del evento -->
            <div class="col-md-8">
                <!-- Header del evento -->
                <div class="evento-header <?php echo $es_pasado ? 'evento-pasado' : ''; ?>">
                    <div class="evento-icon">
                        <i class="fas fa-calendar"></i>
                    </div>
                    <h2 class="mb-3"><?php echo htmlspecialchars($evento['nombre']); ?></h2>
                    <p class="mb-2">
                        <i class="fas fa-calendar-day"></i> 
                        <strong><?php echo $fecha_formateada; ?></strong>
                    </p>
                    <?php if ($es_pasado): ?>
                        <span class="badge bg-warning text-dark fs-6">
                            <i class="fas fa-exclamation-triangle"></i> Evento pasado
                        </span>
                    <?php else: ?>
                        <span class="badge bg-success fs-6">
                            <i class="fas fa-calendar-check"></i> Evento activo
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Información del creador -->
                <div class="card">
                    <h4 class="mb-3">
                        <i class="fas fa-user text-success"></i> Organizador del Evento
                    </h4>
                    <div class="creador-info">
                        <div class="d-flex align-items-center">
                            <img src="../<?php echo getAvatarUrl($evento['creador_avatar']); ?>" 
                                 alt="Avatar" class="invitado-avatar me-3">
                            <div>
                                <h5 class="mb-1"><?php echo htmlspecialchars($evento['creador_nombre']); ?></h5>
                                <p class="mb-0"><?php echo htmlspecialchars($evento['creador_email']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Descripción del evento -->
                <?php if ($evento['descripcion']): ?>
                    <div class="card">
                        <h4 class="mb-3">
                            <i class="fas fa-align-left text-primary"></i> Descripción
                        </h4>
                        <p class="text-muted fs-5"><?php echo nl2br(htmlspecialchars($evento['descripcion'])); ?></p>
                    </div>
                <?php endif; ?>

                <!-- Lista de invitados -->
                <div class="card">
                    <h4 class="mb-3">
                        <i class="fas fa-users text-info"></i> Personas Invitadas 
                        <span class="badge bg-info"><?php echo count($invitados); ?></span>
                    </h4>
                    
                    <?php if (empty($invitados)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-users fa-2x text-muted mb-2"></i>
                            <p class="text-muted">No hay invitados a este evento.</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($invitados as $invitado): ?>
                                <div class="col-md-6 mb-2">
                                    <div class="invitado-card">
                                        <div class="d-flex align-items-center">
                                            <img src="../<?php echo getAvatarUrl($invitado['avatar']); ?>" 
                                                 alt="Avatar" class="invitado-avatar me-3">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($invitado['nombre']); ?></h6>
                                                <small class="text-muted"><?php echo $invitado['edad']; ?> años</small>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($invitado['email']); ?></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Botones de acción -->
                <div class="card">
                    <div class="d-flex gap-2">
                        <a href="../wall.php" class="btn btn-outline-primary flex-fill">
                            <i class="fas fa-arrow-left"></i> Volver al Wall
                        </a>
                        <?php if ($evento['creador_id'] == $user_id): ?>
                            <a href="eventos_edit.php?id=<?php echo $evento['id']; ?>" 
                               class="btn btn-success flex-fill">
                                <i class="fas fa-edit"></i> Editar Evento
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 