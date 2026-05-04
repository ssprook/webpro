<?php
// Configuration base de données et fonctions utilitaires

define('DB_HOST', 'localhost');
define('DB_NAME', 'partagedecours');
define('DB_USER', 'root');
define('DB_PASS', '');

define('UPLOAD_DIR', 'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['pdf']);

function getBdd() {
    try {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8"
        ];
        
        $bdd = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8',
            DB_USER,
            DB_PASS,
            $options
        );
        
        return $bdd;
        
    } catch (PDOException $e) {
        die('Erreur de connexion : ' . $e->getMessage());
    }
}

function demarrerSession() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}

function estConnecte() {
    demarrerSession();
    return isset($_SESSION['utilisateur_id']);
}

function estAdmin() {
    demarrerSession();
    return isset($_SESSION['utilisateur_login']) && $_SESSION['utilisateur_login'] === 'ENSIASD';
}

function rediriger($page, $message = '') {
    demarrerSession();
    if (!empty($message)) {
        $_SESSION['message'] = $message;
    }
    
    // Vérifier si les headers ont déjà été envoyés
    if (!headers_sent()) {
        header('Location: ' . $page);
        exit();
    } else {
        // Fallback si headers déjà envoyés
        echo "<script>window.location.href='" . htmlspecialchars($page) . "';</script>";
        echo "<noscript><meta http-equiv='refresh' content='0;url=" . htmlspecialchars($page) . "'></noscript>";
        exit();
    }
}

function getMessage() {
    demarrerSession();
    $message = '';
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        unset($_SESSION['message']);
    }
    return $message;
}

function getBaseUrl() {
    // Détecter si on utilise le serveur PHP intégré ou Apache
    $port = $_SERVER['SERVER_PORT'] ?? '';
    if ($port == '8000') {
        // Serveur PHP intégré
        return '';
    } else {
        // Apache/XAMPP
        return '/partagedecours_filiere';
    }
}
?>
