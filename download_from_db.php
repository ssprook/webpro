<?php
require_once 'config.php';
require_once 'upload_database.php';

// Vérifier si l'utilisateur est connecté
if (!estConnecte()) {
    rediriger('/partagedecours_filiere/pages/login.php', 'Veuillez vous connecter pour télécharger des documents');
}

// Récupérer l'ID du document
$documentId = $_GET['id'] ?? 0;

if ($documentId <= 0) {
    http_response_code(404);
    exit('Document non trouvé');
}

// Récupérer le contenu du fichier depuis la base de données
$fileData = DatabaseUploader::getFileContent($documentId);

if ($fileData === null) {
    http_response_code(404);
    exit('Fichier non trouvé');
}

// Servir le fichier
header('Content-Type: ' . $fileData['mime_type']);
header('Content-Disposition: attachment; filename="' . urlencode($fileData['filename']) . '"');
header('Content-Length: ' . strlen($fileData['content']));
header('Cache-Control: private, no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

echo $fileData['content'];
exit;
?>
