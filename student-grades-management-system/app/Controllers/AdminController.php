<?php

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../Models/Subject.php';
require_once __DIR__ . '/../Models/Classroom.php';

// PILAR DE POO: HERENCIA
// La clase AdminController 'extiende' de BaseController, heredando sus propiedades
// (como $pdo) y métodos (como setFlashMessage).
class AdminController extends BaseController 
{
    private $userModel;
    private $subjectModel;
    private $classroomModel;

    public function __construct(PDO $pdo)
    {
        // Llama al constructor del padre para establecer la conexión PDO
        parent::__construct($pdo);
        $this->userModel = new User($pdo);
        $this->subjectModel = new Subject($pdo);
        $this->classroomModel = new Classroom($pdo);
    }

    // PILAR DE POO: POLIMORFISMO
    // Esta es la implementación específica de 'handleRequest' para AdminController.
    // Aunque se llama igual que en otros controladores, su comportamiento es único para el admin.
    public function handleRequest()
    {
        requireRole('admin');

        // El enrutamiento de la acción se mueve aquí
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePostRequest();
        } elseif (isset($_GET['action'])) {
            $this->handleGetRequest();
        }
        $this->showDashboard();
    }

    private function handlePost()
    {
        $action = $_POST['action'] ?? '';
        switch ($action) {
            case 'add_user':
                // Lógica de validación...
                if ($this->userModel->usernameExists($_POST['username'])) {
                    $this->setFlashMessage('¡El nombre de usuario ya existe!', 'danger');
                } else {
                    $this->userModel->create($_POST);
                    $this->setFlashMessage('¡Usuario agregado exitosamente!', 'success');
                }
                break;
            case 'update_user':
                // Lógica de validación...
                if ($this->userModel->usernameExists($_POST['username'], $_POST['user_id'])) {
                    $this->setFlashMessage('¡El nombre de usuario ya existe!', 'danger');
                } else {
                    $this->userModel->update($_POST['user_id'], $_POST);
                    $this->setFlashMessage('¡Usuario actualizado exitosamente!', 'success');
                }
                break;
            case 'update_password':
                if ($_POST['new_password'] !== $_POST['confirm_password']) {
                    $this->setFlashMessage('¡Las contraseñas no coinciden!', 'danger');
                } elseif (strlen($_POST['new_password']) < 6) {
                    $this->setFlashMessage('¡La contraseña debe tener al menos 6 caracteres!', 'danger');
                } else {
                    $this->userModel->updatePassword($_POST['user_id'], $_POST['new_password']);
                    $this->setFlashMessage('¡Contraseña actualizada exitosamente!', 'success');
                }
                break;
            case 'add_subject':
                if ($this->subjectModel->codeExists($_POST['code'])) {
                    $this->setFlashMessage('¡El código de la asignatura ya existe!', 'danger');
                } else {
                    $this->subjectModel->create($_POST);
                    $this->setFlashMessage('¡Asignatura agregada exitosamente!', 'success');
                }
                break;
            case 'update_subject':
                if ($this->subjectModel->codeExists($_POST['code'], $_POST['subject_id'])) {
                    $this->setFlashMessage('¡El código de la asignatura ya existe!', 'danger');
                } else {
                    $this->subjectModel->update($_POST['subject_id'], $_POST);
                    $this->setFlashMessage('¡Asignatura actualizada exitosamente!', 'success');
                }
                break;
        }
        redirect('admin.php');
    }

    private function handleGet()
    {
        $action = $_GET['action'] ?? '';
        $id = (int)($_GET['id'] ?? 0);

        if ($id > 0) {
            switch ($action) {
                case 'delete_user':
                    if ($id == $_SESSION['user_id']) {
                        $this->setFlashMessage('¡No puedes eliminar tu propia cuenta!', 'danger');
                    } elseif ($this->userModel->delete($id)) {
                        $this->setFlashMessage('¡Usuario eliminado exitosamente!', 'success');
                    } else {
                        $this->setFlashMessage('Error al eliminar el usuario.', 'danger');
                    }
                    break;
                case 'delete_subject':
                    if ($this->subjectModel->delete($id)) {
                        $this->setFlashMessage('¡Asignatura eliminada exitosamente!', 'success');
                    } else {
                        $this->setFlashMessage('Error al eliminar la asignatura.', 'danger');
                    }
                    break;
                case 'delete_classroom':
                    if ($this->classroomModel->delete($id)) {
                        $this->setFlashMessage('¡Aula eliminada exitosamente!', 'success');
                    } else {
                        $this->setFlashMessage('Error al eliminar el aula.', 'danger');
                    }
                    break;
            }
        }
        redirect('admin.php');
    }

    private function showDashboard()
    {
        // Recolectar todos los datos para la vista
        $stats = [
            'students' => $this->userModel->getCountByRole('student'),
            'teachers' => $this->userModel->getCountByRole('teacher'),
            'subjects' => $this->subjectModel->getCount(),
            'classrooms' => $this->classroomModel->getCount(),
        ];
        $users = $this->userModel->findAll();
        $subjects = $this->subjectModel->findAll();
        $classrooms = $this->classroomModel->findAllWithTeacher();

        // Obtener mensaje flash si existe
        $flash = $this->getFlashMessage();
        if ($flash) {
            $message = $flash['message'];
            $message_type = $flash['type'];
        }

        // Cargar la vista y pasarle los datos
        require_once __DIR__ . '/../Views/admin/dashboard.php';
    }
}