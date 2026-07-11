<?php

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Models/User.php';

// PILAR DE POO: HERENCIA
// AuthController también hereda de BaseController, reutilizando la conexión
// a la base de datos y los métodos para mensajes flash.
class AuthController extends BaseController 
{
    private $userModel;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->userModel = new User($pdo);
    }

    // PILAR DE POO: POLIMORFISMO
    // Aquí está la implementación de 'handleRequest' para AuthController.
    // Su lógica (manejar el login) es diferente a la de AdminController.
    public function handleRequest()
    {
        if (isLoggedIn()) {
            redirect(getDashboardUrl());
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->processLogin();
        } else {
            $this->showLoginPage();
        }
    }

    private function showLoginPage($error = null)
    {
        // La variable $error estará disponible en la vista.
        require_once __DIR__ . '/../../app/Views/auth/login.php';
    }

    private function processLogin()
    {
        $username = $_POST['username'];
        $password = $_POST['password'];

        $user = $this->userModel->findByUsername($username);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            redirect(getDashboardUrl());
        } else {
            // Usamos el método heredado para el mensaje flash
            $this->setFlashMessage("¡Usuario o contraseña inválidos!", "danger");
            redirect('index.php'); // Redirigimos a la misma página para mostrar el error
        }
    }
}