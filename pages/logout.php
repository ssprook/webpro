<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/upload_manager.php';

// Traitement de la déconnexion
if (estConnecte()) {
    $uploadManager = new UploadManager();
    $uploadManager->logUpload('SYSTEM', 'user_logout', true, "Utilisateur déconnecté: " . ($_SESSION['utilisateur_login'] ?? 'inconnu'));
    
    // Détruire la session
    session_destroy();
    
    rediriger('/partagedecours_filiere/index.php', 'Déconnexion réussie');
}

// Rediriger vers l'accueil si pas connecté
rediriger('/partagedecours_filiere/index.php');
?>
