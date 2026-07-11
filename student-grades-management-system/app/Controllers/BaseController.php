<?php
/**
 * PILAR DE POO: ABSTRACCIÓN
 * Clase base abstracta para todos los controladores.
 * Contiene la lógica común como el manejo de la conexión a la BD,
 * mensajes flash y redirecciones.
 */
// Al ser 'abstract', esta clase no se puede instanciar directamente. Sirve como plantilla.
abstract class BaseController
{
    protected PDO $pdo;

    /**
     * El constructor recibe la conexión a la base de datos.
     */
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * PILAR DE POO: POLIMORFISMO (a través de la Abstracción)
     * Este es el método polimórfico.
     * Cada controlador hijo DEBE implementar este método para manejar
     * su propia lógica de peticiones.
     */
    // Un método 'abstract' solo se define, no se implementa. Obliga a las clases hijas a crearlo.
    abstract public function handleRequest();

    /**
     * Establece un mensaje flash en la sesión.
     */
    final protected function setFlashMessage(string $message, string $type): void
    {
        $_SESSION['flash_message'] = ['message' => $message, 'type' => $type];
    }

    /**
     * Obtiene y elimina un mensaje flash de la sesión.
     */
    final protected function getFlashMessage(): ?array
    {
        if (isset($_SESSION['flash_message'])) {
            $flash = $_SESSION['flash_message'];
            unset($_SESSION['flash_message']);
            return $flash;
        }
        return null;
    }
}