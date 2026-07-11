<?php
// --- INICIALIZACIÓN Y SEGURIDAD ---
// Incluye la conexión a la base de datos y las funciones de ayuda.
include 'includes/conn.php';
include 'includes/functions.php';
// Verifica que el usuario haya iniciado sesión y tenga el rol de 'admin'. Si no, lo redirige.
requireRole('admin');

// Variables para mostrar mensajes de éxito o error al usuario.
$message = '';
$message_type = '';

// --- MANEJO DE PETICIONES DEL FORMULARIO (POST) ---
// Este bloque se ejecuta solo si la página recibe datos a través de un formulario (método POST).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- LÓGICA PARA AGREGAR UN NUEVO USUARIO ---
    if (isset($_POST['add_user'])) {
        $username = $_POST['username'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $email = $_POST['email'];
        $role = $_POST['role'];
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        
        // Verificación de seguridad: comprueba si el nombre de usuario ya está en uso.
        $check_stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check_stmt->execute([$username]);
        
        if ($check_stmt->rowCount() > 0) {
            $message = "¡El nombre de usuario ya existe!";
            $message_type = "danger";
        } else {
            // Si el usuario no existe, se inserta en la base de datos usando una consulta preparada.
            $stmt = $pdo->prepare("INSERT INTO users (username, password, email, role, first_name, last_name) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$username, $password, $email, $role, $first_name, $last_name]);
            $message = "¡Usuario agregado exitosamente!";
            $message_type = "success";
        }
    }
    
    // --- LÓGICA PARA AGREGAR UNA NUEVA ASIGNATURA ---
    if (isset($_POST['add_subject'])) {
        $name = $_POST['name'];
        $code = $_POST['code'];
        $description = $_POST['description'];
        
        // Verificación de seguridad: comprueba si el código de la asignatura ya existe.
        $check_stmt = $pdo->prepare("SELECT id FROM subjects WHERE code = ?");
        $check_stmt->execute([$code]);
        
        if ($check_stmt->rowCount() > 0) {
            $message = "¡El código de la asignatura ya existe!";
            $message_type = "danger";
        } else {
            // Si el código no existe, se inserta la nueva asignatura.
            $stmt = $pdo->prepare("INSERT INTO subjects (name, code, description) VALUES (?, ?, ?)");
            $stmt->execute([$name, $code, $description]);
            $message = "¡Asignatura agregada exitosamente!";
            $message_type = "success";
        }
    }
    
    // --- LÓGICA PARA ACTUALIZAR UN USUARIO EXISTENTE ---
    if (isset($_POST['update_user'])) {
        $user_id = $_POST['user_id'];
        $username = $_POST['username'];
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $email = $_POST['email'];
        $role = $_POST['role'];
        
        // Verificación: comprueba si el nuevo nombre de usuario ya está en uso por OTRO usuario.
        $check_stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check_stmt->execute([$username, $user_id]);
        
        if ($check_stmt->rowCount() > 0) {
            $message = "¡El nombre de usuario ya existe!";
            $message_type = "danger";
        } else {
            // Si es válido, actualiza los datos del usuario.
            $stmt = $pdo->prepare("UPDATE users SET username = ?, first_name = ?, last_name = ?, email = ?, role = ? WHERE id = ?");
            $stmt->execute([$username, $first_name, $last_name, $email, $role, $user_id]);
            $message = "¡Usuario actualizado exitosamente!";
            $message_type = "success";
        }
    }
    
    // --- LÓGICA PARA ACTUALIZAR LA CONTRASEÑA DE UN USUARIO ---
    if (isset($_POST['update_password'])) {
        $user_id = $_POST['user_id'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validaciones de la nueva contraseña.
        if ($new_password !== $confirm_password) {
            $message = "¡Las contraseñas no coinciden!";
            $message_type = "danger";
        } elseif (strlen($new_password) < 6) {
            $message = "¡La contraseña debe tener al menos 6 caracteres!";
            $message_type = "danger";
        } else {
            // Se hashea la nueva contraseña y se actualiza en la base de datos.
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);
            $message = "¡Contraseña actualizada exitosamente!";
            $message_type = "success";
        }
    }
    
    // --- LÓGICA PARA ACTUALIZAR UNA ASIGNATURA EXISTENTE ---
    if (isset($_POST['update_subject'])) {
        $subject_id = $_POST['subject_id'];
        $name = $_POST['name'];
        $code = $_POST['code'];
        $description = $_POST['description'];
        
        // Verificación: comprueba si el nuevo código ya está en uso por OTRA asignatura.
        $check_stmt = $pdo->prepare("SELECT id FROM subjects WHERE code = ? AND id != ?");
        $check_stmt->execute([$code, $subject_id]);
        
        if ($check_stmt->rowCount() > 0) {
            $message = "¡El código de la asignatura ya existe!";
            $message_type = "danger";
        } else {
            // Si es válido, actualiza los datos de la asignatura.
            $stmt = $pdo->prepare("UPDATE subjects SET name = ?, code = ?, description = ? WHERE id = ?");
            $stmt->execute([$name, $code, $description, $subject_id]);
            $message = "¡Asignatura actualizada exitosamente!";
            $message_type = "success";
        }
    }
}

// --- MANEJO DE ACCIONES DE ELIMINACIÓN (GET) ---
// Este bloque se ejecuta si la URL contiene parámetros 'action' e 'id' (ej: admin.php?action=delete_user&id=5).
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id = $_GET['id'];
    
    // Un 'switch' para manejar diferentes tipos de eliminación.
    switch ($action) {
        case 'delete_user':
            // Llama a una función de ayuda que contiene la lógica de eliminación segura (con transacciones).
            $result = deleteUser($pdo, $id);
            if ($result === true) {
                $message = "¡Usuario eliminado exitosamente!";
                $message_type = "success";
            } else {
                $message = $result;
                $message_type = "danger";
            }
            break;
            
        case 'delete_subject':
            $result = deleteSubject($pdo, $id);
            if ($result === true) {
                $message = "¡Asignatura eliminada exitosamente!";
                $message_type = "success";
            } else {
                $message = $result;
                $message_type = "danger";
            }
            break;
            
        case 'delete_classroom':
            $result = deleteClassroom($pdo, $id);
            if ($result === true) {
                $message = "¡Aula eliminada exitosamente!";
                $message_type = "success";
            } else {
                $message = $result;
                $message_type = "danger";
            }
            break;
    }
}

// --- OBTENCIÓN DE DATOS PARA MOSTRAR EN LA PÁGINA ---
// Se realizan consultas para obtener estadísticas que se mostrarán en el panel.
$total_students = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
$total_teachers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'")->fetchColumn();
$total_classrooms = $pdo->query("SELECT COUNT(*) FROM classrooms")->fetchColumn();
$total_subjects = $pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn();

// Se obtienen las listas completas de usuarios, asignaturas y aulas para mostrarlas en tablas.
$users = $pdo->query("SELECT * FROM users ORDER BY role, first_name")->fetchAll();
$subjects = $pdo->query("SELECT * FROM subjects ORDER BY name")->fetchAll();
$classrooms = $pdo->query("SELECT c.*, u.first_name, u.last_name 
                          FROM classrooms c 
                          LEFT JOIN users u ON c.teacher_id = u.id 
                          ORDER BY c.name")->fetchAll();
?>

<!-- COMIENZA LA ESTRUCTURA HTML DE LA PÁGINA -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administrador - Gestión de Calificaciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Estilos CSS específicos para esta página -->
    <style>
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            min-height: 100vh;
            padding: 0;
        }
        .sidebar .nav-link {
            color: white;
            padding: 1rem 1.5rem;
            border-left: 4px solid transparent;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            border-left-color: white;
        }
        .stat-card {
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .password-toggle {
            cursor: pointer;
            transition: color 0.3s;
        }
        .password-toggle:hover {
            color: #667eea !important;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar"> <!-- Barra de navegación lateral -->
                <div class="d-flex flex-column p-3">
                    <div class="text-center mb-4">
                        <i class="fas fa-graduation-cap fa-2x mb-2"></i>
                        <h5>Gestión de Notas</h5>
                        <small>Panel de Administrador</small>
                    </div>
                    
                    <!-- Menú de navegación con pestañas (tabs) de Bootstrap -->
                    <ul class="nav nav-pills flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="#dashboard" data-bs-toggle="tab">
                                <i class="fas fa-tachometer-alt me-2"></i>Panel Principal
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#users" data-bs-toggle="tab">
                                <i class="fas fa-users me-2"></i>Gestionar Usuarios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#subjects" data-bs-toggle="tab">
                                <i class="fas fa-book me-2"></i>Asignaturas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#classrooms" data-bs-toggle="tab">
                                <i class="fas fa-chalkboard me-2"></i>Aulas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 ms-sm-auto px-4 py-4"> <!-- Contenido principal de la página -->
                <?php if ($message): ?>
                    <!-- Si hay un mensaje (de éxito o error), se muestra aquí en una alerta de Bootstrap. -->
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="tab-content">
                    <!-- Dashboard Tab -->
                    <div class="tab-pane fade show active" id="dashboard"> <!-- Pestaña del Panel Principal -->
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h2>Panel de Administrador</h2>
                            <span>¡Bienvenido, <?php echo $_SESSION['first_name']; ?>!</span>
                        </div>

                        <!-- Statistics Cards -->
                        <div class="row mb-4"> <!-- Tarjetas con estadísticas obtenidas de la base de datos -->
                            <div class="col-md-3">
                                <div class="card stat-card bg-primary text-white">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <h4><?php echo $total_students; ?></h4>
                                                <p>Total Estudiantes</p>
                                            </div>
                                            <i class="fas fa-user-graduate fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card stat-card bg-success text-white">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <h4><?php echo $total_teachers; ?></h4>
                                                <p>Total Profesores</p>
                                            </div>
                                            <i class="fas fa-chalkboard-teacher fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card stat-card bg-warning text-dark">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <h4><?php echo $total_classrooms; ?></h4>
                                                <p>Aulas</p>
                                            </div>
                                            <i class="fas fa-chalkboard fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card stat-card bg-info text-white">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <h4><?php echo $total_subjects; ?></h4>
                                                <p>Asignaturas</p>
                                            </div>
                                            <i class="fas fa-book fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Activity -->
                        <div class="row"> <!-- Tablas con un resumen de actividad reciente -->
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Usuarios Recientes</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>Nombre</th>
                                                        <th>Rol</th>
                                                        <th>Usuario</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <!-- Se muestran los primeros 5 usuarios de la lista. -->
                                                    <?php foreach(array_slice($users, 0, 5) as $user): ?>
                                                    <tr>
                                                        <td><?php echo $user['first_name'] . ' ' . $user['last_name']; ?></td>
                                                        <td><span class="badge bg-secondary"><?php echo $user['role']; ?></span></td>
                                                        <td><?php echo $user['username']; ?></td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Resumen de Aulas</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>Aula</th>
                                                        <th>Profesor</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <!-- Se muestran las primeras 5 aulas de la lista. -->
                                                    <?php foreach(array_slice($classrooms, 0, 5) as $classroom): ?>
                                                    <tr>
                                                        <td><?php echo $classroom['name']; ?></td>
                                                        <td><?php echo $classroom['first_name'] . ' ' . $classroom['last_name']; ?></td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Users Tab -->
                    <div class="tab-pane fade" id="users"> <!-- Pestaña para Gestionar Usuarios -->
                        <h2 class="mb-4">Gestionar Usuarios</h2>
                        
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Agregar Nuevo Usuario</h5>
                            </div>
                            <div class="card-body"> <!-- Formulario para agregar un nuevo usuario -->
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <input type="text" class="form-control mb-3" name="first_name" placeholder="Nombre" required>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="text" class="form-control mb-3" name="last_name" placeholder="Apellido" required>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <input type="text" class="form-control mb-3" name="username" placeholder="Nombre de usuario" required>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="email" class="form-control mb-3" name="email" placeholder="Email">
                                        </div>
                                        <div class="col-md-4">
                                            <select class="form-select mb-3" name="role" required>
                                                <option value="">Seleccionar Rol</option>
                                                <option value="admin">Administrador</option>
                                                <option value="teacher">Profesor</option>
                                                <option value="student">Estudiante</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="input-group mb-3">
                                                <input type="password" class="form-control" name="password" id="new_password" placeholder="Contraseña" required>
                                                <span class="input-group-text password-toggle" onclick="togglePassword('new_password', 'new_password_icon')">
                                                    <i class="fas fa-eye" id="new_password_icon"></i>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <button type="submit" name="add_user" class="btn btn-primary w-100">Agregar Usuario</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="card"> <!-- Tabla con la lista de todos los usuarios -->
                            <div class="card-header">
                                <h5>Todos los Usuarios</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped"> <!-- Se recorre el array $users para crear una fila por cada usuario -->
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Nombre</th>
                                                <th>Usuario</th>
                                                <th>Email</th>
                                                <th>Rol</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Bucle PHP para generar las filas de la tabla dinámicamente -->
                                            <?php foreach($users as $user): ?>
                                            <tr>
                                                <td><?php echo $user['id']; ?></td>
                                                <td><?php echo $user['first_name'] . ' ' . $user['last_name']; ?></td>
                                                <td><?php echo $user['username']; ?></td>
                                                <td><?php echo $user['email']; ?></td>
                                                <td>
                                                    <!-- Se usa un 'switch' para asignar un color de badge diferente según el rol -->
                                                    <span class="badge bg-<?php 
                                                        switch($user['role']) {
                                                            case 'admin': echo 'danger'; break;
                                                            case 'teacher': echo 'success'; break;
                                                            case 'student': echo 'primary'; break;
                                                            default: echo 'secondary';
                                                        }
                                                    ?>"><?php echo $user['role']; ?></span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUserModal" 
                                                            /* Atributos 'data-*': Aquí se almacena la información del usuario.
                                                               JavaScript leerá estos atributos para pre-rellenar el formulario
                                                               del modal de edición cuando se haga clic en este botón. */
                                                            data-id="<?php echo $user['id']; ?>"
                                                            data-username="<?php echo $user['username']; ?>"
                                                            data-firstname="<?php echo $user['first_name']; ?>"
                                                            data-lastname="<?php echo $user['last_name']; ?>"
                                                            data-email="<?php echo $user['email']; ?>"
                                                            data-role="<?php echo $user['role']; ?>">
                                                        <i class="fas fa-edit"></i> Editar
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#changePasswordModal"
                                                            data-id="<?php echo $user['id']; ?>"
                                                            data-username="<?php echo $user['username']; ?>">
                                                        <i class="fas fa-key"></i> Contraseña
                                                    </button>
                                                    </button>
                                                    <a href="?action=delete_user&id=<?php echo $user['id']; ?>" 
                                                       class="btn btn-sm btn-outline-danger" 
                                                       onclick="return confirm('¿Estás seguro de que quieres eliminar este usuario? Esta acción no se puede deshacer.')">
                                                        <i class="fas fa-trash"></i> Eliminar
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Subjects Tab -->
                    <div class="tab-pane fade" id="subjects"> <!-- Pestaña para Gestionar Asignaturas -->
                        <h2 class="mb-4">Gestionar Asignaturas</h2>
                        
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Agregar Nueva Asignatura</h5>
                            </div>
                            <div class="card-body"> <!-- Formulario para agregar una nueva asignatura -->
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <input type="text" class="form-control mb-3" name="name" placeholder="Nombre de la Asignatura" required>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" class="form-control mb-3" name="code" placeholder="Código de la Asignatura" required>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" class="form-control mb-3" name="description" placeholder="Descripción">
                                        </div>
                                    </div>
                                    <button type="submit" name="add_subject" class="btn btn-primary">Agregar Asignatura</button>
                                </form>
                            </div>
                        </div>

                        <div class="card"> <!-- Tabla con la lista de todas las asignaturas -->
                            <div class="card-header">
                                <h5>Todas las Asignaturas</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped"> <!-- Se recorre el array $subjects -->
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Nombre</th>
                                                <th>Código</th>
                                                <th>Descripción</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Bucle PHP para generar las filas de la tabla -->
                                            <?php foreach($subjects as $subject): ?>
                                            <tr>
                                                <td><?php echo $subject['id']; ?></td>
                                                <td><?php echo htmlspecialchars($subject['name']); ?></td>
                                                <td><?php echo htmlspecialchars($subject['code']); ?></td>
                                                <td><?php echo htmlspecialchars($subject['description']); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editSubjectModal"
                                                            <!-- De nuevo, se usan atributos 'data-*' para pasar datos al modal de edición -->
                                                            data-id="<?php echo $subject['id']; ?>"
                                                            data-name="<?php echo htmlspecialchars($subject['name']); ?>"
                                                            data-code="<?php echo htmlspecialchars($subject['code']); ?>"
                                                            data-description="<?php echo htmlspecialchars($subject['description']); ?>">
                                                        <i class="fas fa-edit"></i> Editar
                                                    </button>
                                                    <a href="?action=delete_subject&id=<?php echo $subject['id']; ?>" 
                                                       class="btn btn-sm btn-outline-danger"
                                                       onclick="return confirm('¿Estás seguro de que quieres eliminar esta asignatura? Esto también eliminará todas las calificaciones asociadas.')">
                                                        <i class="fas fa-trash"></i> Eliminar
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Classrooms Tab -->
                    <div class="tab-pane fade" id="classrooms"> <!-- Pestaña para Gestionar Aulas -->
                        <h2 class="mb-4">Gestionar Aulas</h2>
                        
                        <div class="card">
                            <div class="card-header">
                                <h5>Todas las Aulas</h5>
                            </div>
                            <div class="card-body"> <!-- Tabla con la lista de todas las aulas -->
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Nombre</th>
                                                <th>Descripción</th>
                                                <th>Profesor</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Bucle PHP para generar las filas de la tabla -->
                                            <?php foreach($classrooms as $classroom): ?>
                                            <tr>
                                                <td><?php echo $classroom['id']; ?></td>
                                                <td><?php echo htmlspecialchars($classroom['name']); ?></td>
                                                <td><?php echo htmlspecialchars($classroom['description']); ?></td>
                                                <td><?php echo $classroom['first_name'] . ' ' . $classroom['last_name']; ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-edit"></i> Editar
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-info">
                                                        <i class="fas fa-users"></i> Ver Estudiantes
                                                    </button>
                                                    <a href="?action=delete_classroom&id=<?php echo $classroom['id']; ?>" 
                                                       class="btn btn-sm btn-outline-danger"
                                                       onclick="return confirm('¿Estás seguro de que quieres eliminar esta aula? Esto también eliminará todas las calificaciones y asociaciones de estudiantes.')">
                                                        <i class="fas fa-trash"></i> Eliminar
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- --- VENTANAS MODALES (Pop-ups) --- -->
    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1"> <!-- Este es el HTML "plantilla" para el modal de edición de usuario -->
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Usuario</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div> <!-- El contenido de este formulario se llenará con JavaScript -->
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="user_id" id="edit_user_id">
                        <div class="mb-3">
                            <label class="form-label">Nombre de usuario</label>
                            <input type="text" class="form-control" name="username" id="edit_username" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Nombre</label>
                                    <input type="text" class="form-control" name="first_name" id="edit_first_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Apellido</label>
                                    <input type="text" class="form-control" name="last_name" id="edit_last_name" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Correo Electrónico</label>
                            <input type="email" class="form-control" name="email" id="edit_email">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Rol</label>
                            <select class="form-select" name="role" id="edit_role" required>
                                <option value="admin">Administrador</option>
                                <option value="teacher">Profesor</option>
                                <option value="student">Estudiante</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="update_user" class="btn btn-primary">Actualizar Usuario</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Change Password Modal -->
    <div class="modal fade" id="changePasswordModal" tabindex="-1"> <!-- Modal para cambiar la contraseña -->
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cambiar Contraseña</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="user_id" id="password_user_id">
                        <div class="mb-3">
                            <label class="form-label">Nombre de usuario</label>
                            <input type="text" class="form-control" id="password_username" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nueva Contraseña</label>
                            <div class="input-group">
                                <input type="password" class="form-control" name="new_password" id="change_password" required>
                                <span class="input-group-text password-toggle" onclick="togglePassword('change_password', 'change_password_icon')">
                                    <i class="fas fa-eye" id="change_password_icon"></i>
                                </span>
                            </div>
                            <div class="form-text">La contraseña debe tener al menos 6 caracteres.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirmar Contraseña</label>
                            <div class="input-group">
                                <input type="password" class="form-control" name="confirm_password" id="confirm_password" required>
                                <span class="input-group-text password-toggle" onclick="togglePassword('confirm_password', 'confirm_password_icon')">
                                    <i class="fas fa-eye" id="confirm_password_icon"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="update_password" class="btn btn-primary">Cambiar Contraseña</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Subject Modal -->
    <div class="modal fade" id="editSubjectModal" tabindex="-1"> <!-- Modal para editar una asignatura -->
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Asignatura</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="subject_id" id="edit_subject_id">
                        <div class="mb-3">
                            <label class="form-label">Nombre de la Asignatura</label>
                            <input type="text" class="form-control" name="name" id="edit_subject_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Código de la Asignatura</label>
                            <input type="text" class="form-control" name="code" id="edit_subject_code" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Descripción</label>
                            <input type="text" class="form-control" name="description" id="edit_subject_description">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="update_subject" class="btn btn-primary">Actualizar Asignatura</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- --- SCRIPTS DE JAVASCRIPT --- -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializa la funcionalidad de las pestañas (tabs) de Bootstrap.
            var triggerTabList = [].slice.call(document.querySelectorAll('a[data-bs-toggle="tab"]'))
            triggerTabList.forEach(function (triggerEl) {
                var tabTrigger = new bootstrap.Tab(triggerEl)
                triggerEl.addEventListener('click', function (event) {
                    event.preventDefault()
                    tabTrigger.show()
                })
            });

            // --- LÓGICA PARA POBLAR LOS MODALES ---
            // Se añade un "escuchador de eventos" al modal de edición de usuario.
            var editUserModal = document.getElementById('editUserModal')
            editUserModal.addEventListener('show.bs.modal', function (event) {
                // 'event.relatedTarget' es el botón que activó el modal.
                var button = event.relatedTarget
                // Se extrae la información de los atributos 'data-*' del botón.
                var userId = button.getAttribute('data-id')
                var username = button.getAttribute('data-username')
                var firstName = button.getAttribute('data-firstname')
                var lastName = button.getAttribute('data-lastname')
                var email = button.getAttribute('data-email')
                var role = button.getAttribute('data-role')
                
                // Se seleccionan los campos del formulario del modal y se les asignan los valores extraídos.
                var modal = this
                modal.querySelector('#edit_user_id').value = userId
                modal.querySelector('#edit_username').value = username
                modal.querySelector('#edit_first_name').value = firstName
                modal.querySelector('#edit_last_name').value = lastName
                modal.querySelector('#edit_email').value = email
                modal.querySelector('#edit_role').value = role
            })

            // Se repite la misma lógica para el modal de cambio de contraseña.
            var changePasswordModal = document.getElementById('changePasswordModal')
            changePasswordModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget
                var userId = button.getAttribute('data-id')
                var username = button.getAttribute('data-username')
                
                var modal = this
                modal.querySelector('#password_user_id').value = userId
                modal.querySelector('#password_username').value = username
            })

            // Y también para el modal de edición de asignatura.
            var editSubjectModal = document.getElementById('editSubjectModal')
            editSubjectModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget
                var subjectId = button.getAttribute('data-id')
                var name = button.getAttribute('data-name')
                var code = button.getAttribute('data-code')
                var description = button.getAttribute('data-description')
                
                var modal = this
                modal.querySelector('#edit_subject_id').value = subjectId
                modal.querySelector('#edit_subject_name').value = name
                modal.querySelector('#edit_subject_code').value = code
                modal.querySelector('#edit_subject_description').value = description
            })
        });

        // Función de ayuda para mostrar/ocultar la contraseña en los campos de tipo password.
        function togglePassword(passwordFieldId, iconId) {
            var passwordField = document.getElementById(passwordFieldId);
            var icon = document.getElementById(iconId);
            
            if (passwordField.type === "password") {
                passwordField.type = "text";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
            } else {
                passwordField.type = "password";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
            }
        }

        // Función opcional para medir la "fuerza" de una contraseña (no se usa actualmente pero está disponible).
        function checkPasswordStrength(password) {
            var strength = 0;
            if (password.length >= 6) strength++;
            if (password.match(/[a-z]+/)) strength++;
            if (password.match(/[A-Z]+/)) strength++;
            if (password.match(/[0-9]+/)) strength++;
            if (password.match(/[$@#&!]+/)) strength++;
            
            return strength;
        }
    </script>
</body>
</html>