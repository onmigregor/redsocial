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

// Obtener todos los eventos creados por el usuario
$stmt = $pdo->prepare("
    SELECT e.*, COUNT(i.usuario_id) as invitados_count 
    FROM eventos e 
    LEFT JOIN invitaciones_eventos i ON e.id = i.evento_id 
    WHERE e.creador_id = ? 
    GROUP BY e.id 
    ORDER BY e.fecha DESC
");
$stmt->execute([$user_id]);
$eventos = $stmt->fetchAll();


?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Eventos - Red Social</title>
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
        .evento-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 20px;
            transition: transform 0.3s ease;
            border-left: 5px solid #28a745;
        }
        .evento-card:hover {
            transform: translateY(-5px);
        }
        .evento-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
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
        .evento-pasado {
            opacity: 0.7;
            border-left-color: #ffc107;
        }
        .evento-pasado .evento-icon {
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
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
                <a href="eventos.php" class="btn btn-outline-success me-2">
                    <i class="fas fa-calendar-plus"></i> Crear Evento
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
                        <h5 class="text-success">
                            <i class="fas fa-calendar-check"></i> Mis Eventos
                        </h5>
                        <p class="text-muted">Eventos que has creado</p>
                        <div class="bg-success text-white rounded p-3">
                            <h3><?php echo count($eventos); ?></h3>
                            <p class="mb-0">Eventos creados</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lista de eventos -->
            <div class="col-md-8">
                <div class="card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="mb-0">
                            <i class="fas fa-calendar-check text-success"></i> Mis Eventos Creados
                        </h3>
                        <a href="eventos.php" class="btn btn-success">
                            <i class="fas fa-calendar-plus"></i> Crear Nuevo Evento
                        </a>
                    </div>
                    
                    <?php if (empty($eventos)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-plus fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Aún no has creado eventos</h5>
                            <p class="text-muted">¡Crea tu primera fiesta y invita a tus amigos!</p>
                            <a href="eventos.php" class="btn btn-success">
                                <i class="fas fa-calendar-plus"></i> Crear mi primer evento
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($eventos as $evento): 
                                $fecha_formateada = date('d/m/Y', strtotime($evento['fecha']));
                                $fecha_evento = strtotime($evento['fecha']);
                                $hoy = time();
                                $es_pasado = $fecha_evento < $hoy;
                            ?>
                                <div class="col-md-6 mb-3">
                                    <div class="evento-card <?php echo $es_pasado ? 'evento-pasado' : ''; ?>">
                                        <div class="d-flex align-items-start mb-3">
                                            <div class="evento-icon me-3">
                                                <i class="fas fa-calendar"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h5 class="mb-1"><?php echo htmlspecialchars($evento['nombre']); ?></h5>
                                                <p class="text-muted mb-2">
                                                    <i class="fas fa-calendar-day"></i> <?php echo $fecha_formateada; ?>
                                                </p>
                                                <?php if ($evento['descripcion']): ?>
                                                    <p class="text-muted mb-2">
                                                        <i class="fas fa-align-left"></i> 
                                                        <?php echo htmlspecialchars(substr($evento['descripcion'], 0, 100)); ?>
                                                        <?php echo strlen($evento['descripcion']) > 100 ? '...' : ''; ?>
                                                    </p>
                                                <?php endif; ?>
                                                <p class="text-muted mb-2">
                                                    <i class="fas fa-users"></i> <?php echo $evento['invitados_count']; ?> invitados
                                                </p>
                                                <?php if ($es_pasado): ?>
                                                    <span class="badge bg-warning text-dark">
                                                        <i class="fas fa-exclamation-triangle"></i> Evento pasado
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">
                                                        <i class="fas fa-calendar-check"></i> Evento activo
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <a href="eventos_edit.php?id=<?php echo $evento['id']; ?>" 
                                               class="btn btn-outline-success btn-sm flex-fill">
                                                <i class="fas fa-edit"></i> Editar
                                            </a>
                                            <a href="eventos_show.php?id=<?php echo $evento['id']; ?>" 
                                               class="btn btn-outline-info btn-sm flex-fill">
                                                <i class="fas fa-eye"></i> Ver
                                            </a>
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