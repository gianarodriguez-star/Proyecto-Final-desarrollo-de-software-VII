<?php
include 'includes/conn.php';
include 'includes/functions.php';

if (!isLoggedIn() || !hasRole('teacher')) {
    redirect('index.php');
}

$teacher_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Handle classroom creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_classroom'])) {
    $name = $_POST['name'];
    $description = $_POST['description'];
    
    $stmt = $pdo->prepare("INSERT INTO classrooms (name, description, teacher_id) VALUES (?, ?, ?)");
    $stmt->execute([$name, $description, $teacher_id]);
    $message = "¡Aula creada exitosamente!";
    $message_type = "success";
}

// Handle student addition to classroom
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    $classroom_id = $_POST['classroom_id'];
    $student_id = $_POST['student_id'];
    
    // Check if student is already in classroom
    $check_stmt = $pdo->prepare("SELECT * FROM classroom_students WHERE classroom_id = ? AND student_id = ?");
    $check_stmt->execute([$classroom_id, $student_id]);
    
    if ($check_stmt->rowCount() == 0) {
        $stmt = $pdo->prepare("INSERT INTO classroom_students (classroom_id, student_id) VALUES (?, ?)");
        $stmt->execute([$classroom_id, $student_id]);
        $message = "¡Estudiante agregado al aula exitosamente!";
        $message_type = "success";
    } else {
        $message = "¡El estudiante ya está en esta aula!";
        $message_type = "danger";
    }
}

// Handle student removal from classroom
if (isset($_GET['action']) && $_GET['action'] === 'remove_student' && isset($_GET['classroom_id']) && isset($_GET['student_id'])) {
    $classroom_id = $_GET['classroom_id'];
    $student_id = $_GET['student_id'];
    
    $result = removeStudentFromClassroom($pdo, $classroom_id, $student_id);
    if ($result === true) {
        $message = "¡Estudiante eliminado del aula exitosamente!";
        $message_type = "success";
    } else {
        $message = $result;
        $message_type = "danger";
    }
}

// Handle classroom deletion
if (isset($_GET['action']) && $_GET['action'] === 'delete_classroom' && isset($_GET['id'])) {
    $classroom_id = $_GET['id'];
    
    // Verify the classroom belongs to the teacher
    $check_stmt = $pdo->prepare("SELECT * FROM classrooms WHERE id = ? AND teacher_id = ?");
    $check_stmt->execute([$classroom_id, $teacher_id]);
    
    if ($check_stmt->rowCount() > 0) {
        $result = deleteClassroom($pdo, $classroom_id);
        if ($result === true) {
            $message = "¡Aula eliminada exitosamente!";
            $message_type = "success";
        } else {
            $message = $result;
            $message_type = "danger";
        }
    } else {
        $message = "¡Aula no encontrada o no tienes permiso para eliminarla!";
        $message_type = "danger";
    }
}

// Get teacher's classrooms
$classrooms = $pdo->prepare("SELECT * FROM classrooms WHERE teacher_id = ?");
$classrooms->execute([$teacher_id]);
$teacher_classrooms = $classrooms->fetchAll();

// Get all students
$students = $pdo->query("SELECT * FROM users WHERE role = 'student' ORDER BY first_name, last_name")->fetchAll();

// Get students for a specific classroom if requested
$classroom_students = [];
if (isset($_GET['view_students']) && isset($_GET['classroom_id'])) {
    $classroom_id = $_GET['classroom_id'];
    $classroom_students = getClassroomStudents($pdo, $classroom_id);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Aulas - Gestión de Calificaciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container">
            <a class="navbar-brand" href="teacher.php">
                <i class="fas fa-chalkboard-teacher"></i> Portal del Profesor
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    Bienvenido, <?php echo $_SESSION['first_name']; ?>
                </span>
                <a class="nav-link" href="teacher.php">Panel Principal</a>
                <a class="nav-link" href="logout.php">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['view_students']) && isset($_GET['classroom_id'])): ?>
            <!-- View Students in Classroom -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4>
                        <i class="fas fa-users"></i>
                        Estudiantes en <?php echo $teacher_classrooms[array_search($_GET['classroom_id'], array_column($teacher_classrooms, 'id'))]['name']; ?>
                    </h4>
                    <a href="classroom.php" class="btn btn-secondary">Volver a Aulas</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Usuario</th>
                                    <th>Email</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($classroom_students as $student): ?>
                                <tr>
                                    <td><?php echo $student['id']; ?></td>
                                    <td><?php echo $student['first_name'] . ' ' . $student['last_name']; ?></td>
                                    <td><?php echo $student['username']; ?></td>
                                    <td><?php echo $student['email']; ?></td>
                                    <td>
                                        <a href="?action=remove_student&classroom_id=<?php echo $_GET['classroom_id']; ?>&student_id=<?php echo $student['id']; ?>" 
                                           class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('¿Estás seguro de que quieres eliminar a este estudiante del aula?')">
                                            Eliminar
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Main Classroom Management -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h4><i class="fas fa-plus-circle"></i> Crear Nueva Aula</h4>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Nombre del Aula</label>
                                    <input type="text" class="form-control" name="name" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Descripción</label>
                                    <textarea class="form-control" name="description" rows="3"></textarea>
                                </div>
                                <button type="submit" name="create_classroom" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Crear Aula
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h4><i class="fas fa-user-plus"></i> Agregar Estudiante al Aula</h4>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Seleccionar Aula</label>
                                    <select class="form-select" name="classroom_id" required>
                                        <option value="">Elegir aula...</option>
                                        <?php foreach($teacher_classrooms as $classroom): ?>
                                        <option value="<?php echo $classroom['id']; ?>"><?php echo $classroom['name']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Seleccionar Estudiante</label>
                                    <select class="form-select" name="student_id" required>
                                        <option value="">Elegir estudiante...</option>
                                        <?php foreach($students as $student): ?>
                                        <option value="<?php echo $student['id']; ?>">
                                            <?php echo $student['first_name'] . ' ' . $student['last_name']; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <button type="submit" name="add_student" class="btn btn-success">
                                    <i class="fas fa-user-plus"></i> Agregar Estudiante
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Existing Classrooms -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h4><i class="fas fa-chalkboard"></i> Mis Aulas</h4>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Nombre</th>
                                            <th>Descripción</th>
                                            <th>Estudiantes</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($teacher_classrooms as $classroom): 
                                            // Count students in this classroom
                                            $student_count = $pdo->prepare("SELECT COUNT(*) FROM classroom_students WHERE classroom_id = ?");
                                            $student_count->execute([$classroom['id']]);
                                            $count = $student_count->fetchColumn();
                                        ?>
                                        <tr>
                                            <td><?php echo $classroom['name']; ?></td>
                                            <td><?php echo $classroom['description']; ?></td>
                                            <td><span class="badge bg-primary"><?php echo $count; ?> estudiantes</span></td>
                                            <td>
                                                <a href="?view_students=true&classroom_id=<?php echo $classroom['id']; ?>" 
                                                   class="btn btn-sm btn-outline-info">
                                                    Ver Estudiantes
                                                </a>
                                                <a href="?action=delete_classroom&id=<?php echo $classroom['id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('¿Estás seguro de que quieres eliminar esta aula? Esto también eliminará todas las calificaciones asociadas.')">
                                                    Eliminar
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
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>