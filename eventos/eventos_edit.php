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
    redirect('../eventos/mis_eventos.php');
}

$evento_id = $_GET['id'];
if (!validateId($evento_id)) {
    redirect('../eventos/mis_eventos.php');
}

// Obtener el evento y verificar que pertenece al usuario
$stmt = $pdo->prepare("SELECT * FROM eventos WHERE id = ? AND creador_id = ?");
$stmt->execute([$evento_id, $user_id]);
$evento = $stmt->fetch();

if (!$evento) {
    redirect('../eventos/mis_eventos.php');
}

// Obtener amigos del usuario
$stmt = $pdo->prepare("
    SELECT u.* FROM usuarios u
    INNER JOIN amistades a ON (a.usuario_id = ? AND a.amigo_id = u.id) 
    OR (a.amigo_id = ? AND a.usuario_id = u.id)
    WHERE u.id != ?
    ORDER BY u.nombre
");
$stmt->execute([$user_id, $user_id, $user_id]);
$amigos = $stmt->fetchAll();

// Obtener invitaciones actuales del evento
$stmt = $pdo->prepare("SELECT usuario_id FROM invitaciones_eventos WHERE evento_id = ?");
$stmt->execute([$evento_id]);
$invitaciones_actuales = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Procesar actualización del evento
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_evento'])) {
    $nombre = cleanInput($_POST['nombre']);
    $fecha = cleanInput($_POST['fecha']);
    $descripcion = cleanInput($_POST['descripcion']);
    $amigos_invitados = isset($_POST['amigos_invitados']) ? $_POST['amigos_invitados'] : [];
    
    // Validaciones
    if (empty($nombre)) {
        $message = 'El nombre del evento es obligatorio.';
        $message_type = 'danger';
    } elseif (empty($fecha)) {
        $message = 'La fecha del evento es obligatoria.';
        $message_type = 'danger';
    } else {
        // Validar y convertir fecha usando la función auxiliar
        $fecha_mysql = validateAndConvertDate($fecha);
        if ($fecha_mysql === false) {
            $message = 'El formato de fecha debe ser dd/mm/yyyy y debe ser una fecha válida.';
            $message_type = 'danger';
        }
        
        // Solo proceder si no hay errores de validación
        if (empty($message)) {
            try {
            $pdo->beginTransaction();
            
            // Actualizar el evento
            $stmt = $pdo->prepare("
                UPDATE eventos SET nombre = ?, fecha = ?, descripcion = ? 
                WHERE id = ? AND creador_id = ?
            ");
            $stmt->execute([$nombre, $fecha_mysql, $descripcion, $evento_id, $user_id]);
            
            // Eliminar todas las invitaciones actuales
            $stmt = $pdo->prepare("DELETE FROM invitaciones_eventos WHERE evento_id = ?");
            $stmt->execute([$evento_id]);
            
            // Crear nuevas invitaciones para los amigos seleccionados
            if (!empty($amigos_invitados)) {
                $stmt = $pdo->prepare("
                    INSERT INTO invitaciones_eventos (evento_id, usuario_id) 
                    VALUES (?, ?)
                ");
                foreach ($amigos_invitados as $amigo_id) {
                    $stmt->execute([$evento_id, $amigo_id]);
                }
            }
            
                $pdo->commit();
                $message = 'Evento actualizado exitosamente.';
                $message_type = 'success';
                
                // Actualizar los datos del evento en la variable
                $evento['nombre'] = $nombre;
                $evento['fecha'] = $fecha_mysql;
                $evento['descripcion'] = $descripcion;
                $invitaciones_actuales = $amigos_invitados;
                
            } catch (Exception $e) {
                $pdo->rollBack();
                $message = 'Error al actualizar el evento: ' . $e->getMessage();
                $message_type = 'danger';
            }
        }
    }
}



// Formatear fecha para mostrar en el formulario
$fecha_formateada = date('d/m/Y', strtotime($evento['fecha']));
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Evento - Red Social</title>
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
        .friend-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }
        .friend-item:hover {
            border-color: #667eea;
            background: #e9ecef;
        }
        .friend-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #667eea;
        }
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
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
        .form-check-input:checked {
            background-color: #667eea;
            border-color: #667eea;
        }
        .evento-info {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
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
                <a href="mis_eventos.php" class="btn btn-outline-success me-2">
                    <i class="fas fa-calendar-check"></i> Mis Eventos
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
                            <i class="fas fa-edit"></i> Editar Evento
                        </h5>
                        <p class="text-muted">Modifica los datos de tu evento</p>
                    </div>
                </div>
            </div>

            <!-- Formulario de edición de evento -->
            <div class="col-md-8">
                <div class="card">
                    <h3 class="mb-4">
                        <i class="fas fa-edit text-success"></i> Editar Evento
                    </h3>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                            <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                            <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nombre" class="form-label fw-bold">
                                    <i class="fas fa-tag"></i> Nombre del Evento *
                                </label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       value="<?php echo htmlspecialchars($evento['nombre']); ?>"
                                       placeholder="Ej: Fiesta de Cumpleaños" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="fecha" class="form-label fw-bold">
                                    <i class="fas fa-calendar"></i> Fecha del Evento *
                                </label>
                                <input type="text" class="form-control" id="fecha" name="fecha" 
                                       value="<?php echo $fecha_formateada; ?>"
                                       placeholder="dd/mm/YYYY" required>
                                <small class="text-muted">Formato: dd/mm/YYYY</small>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="descripcion" class="form-label fw-bold">
                                <i class="fas fa-align-left"></i> Descripción del Evento
                            </label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="4" 
                                      placeholder="Describe tu evento..."><?php echo htmlspecialchars($evento['descripcion']); ?></textarea>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                <i class="fas fa-users"></i> Invitar Amigos
                            </label>
                            
                            <?php if (empty($amigos)): ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    No tienes amigos aún. Primero añade amigos desde tu wall.
                                </div>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($amigos as $amigo): ?>
                                        <div class="col-md-6 mb-2">
                                            <div class="friend-item">
                                                <div class="d-flex align-items-center">
                                                    <div class="form-check me-3">
                                                        <input class="form-check-input" type="checkbox" 
                                                               name="amigos_invitados[]" 
                                                               value="<?php echo $amigo['id']; ?>" 
                                                               id="amigo_<?php echo $amigo['id']; ?>"
                                                               <?php echo in_array($amigo['id'], $invitaciones_actuales) ? 'checked' : ''; ?>>
                                                    </div>
                                                    <img src="../<?php echo getAvatarUrl($amigo['avatar']); ?>" 
                                                         alt="Avatar" class="friend-avatar me-3">
                                                    <div>
                                                        <label for="amigo_<?php echo $amigo['id']; ?>" class="form-check-label fw-bold mb-0">
                                                            <?php echo htmlspecialchars($amigo['nombre']); ?>
                                                        </label>
                                                        <br>
                                                        <small class="text-muted"><?php echo $amigo['edad']; ?> años</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="mis_eventos.php" class="btn btn-secondary me-md-2">
                                <i class="fas fa-arrow-left"></i> Volver a Mis Eventos
                            </a>
                            <button type="submit" name="actualizar_evento" class="btn btn-success">
                                <i class="fas fa-save"></i> Actualizar Evento
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validación de fecha en formato dd/mm/YYYY
        document.getElementById('fecha').addEventListener('input', function(e) {
            let value = e.target.value;
            
            // Remover caracteres no numéricos excepto /
            value = value.replace(/[^\d/]/g, '');
            
            // Auto-insertar / después de dd y mm
            if (value.length === 2 && !value.includes('/')) {
                value += '/';
            }
            if (value.length === 5 && value.split('/').length === 2) {
                value += '/';
            }
            
            // Limitar a 10 caracteres (dd/mm/yyyy)
            if (value.length > 10) {
                value = value.substring(0, 10);
            }
            
            e.target.value = value;
        });
    </script>
</body>
</html> 