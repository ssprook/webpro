<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/upload_manager.php';

class DatabaseUploader {
    private $uploadManager;
    
    public function __construct() {
        $this->uploadManager = new UploadManager();
    }
    
    public function handleUpload($titre, $fileData) {
        // Validation de base
        if (empty($titre)) {
            return ['success' => false, 'error' => 'Le titre est obligatoire'];
        }
        
        if (!isset($fileData) || $fileData['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Erreur lors de l\'upload du fichier'];
        }
        
        // Validation du fichier
        $extension = strtolower(pathinfo($fileData['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ALLOWED_EXTENSIONS)) {
            return ['success' => false, 'error' => 'Seuls les fichiers PDF sont autorisés'];
        }
        
        // Vérification que le fichier temporaire existe
        if (!file_exists($fileData['tmp_name']) || !is_readable($fileData['tmp_name'])) {
            return ['success' => false, 'error' => 'Fichier temporaire inaccessible'];
        }
        
        // Préparation du nom de fichier
        $nomOriginal = basename($fileData['name']);
        $nomSansExtension = pathinfo($nomOriginal, PATHINFO_FILENAME);
        $nomNettoye = preg_replace('/[^a-zA-Z0-9_-]/', '_', $nomSansExtension);
        $nomFichier = uniqid() . '_' . $nomNettoye . '.' . $extension;
        
        $this->uploadManager->logUpload($titre, $nomFichier, false, "Début upload database (stockage en BDD)");
        
        // Lire le contenu du fichier
        $fileContent = file_get_contents($fileData['tmp_name']);
        if ($fileContent === false) {
            $this->uploadManager->logUpload($titre, $nomFichier, false, "Impossible de lire le fichier temporaire");
            return ['success' => false, 'error' => 'Impossible de lire le fichier temporaire'];
        }
        
        // Vérifier que c'est bien un PDF
        if (substr($fileContent, 0, 4) !== '%PDF') {
            $this->uploadManager->logUpload($titre, $nomFichier, false, "Le fichier n'est pas un PDF valide");
            return ['success' => false, 'error' => 'Le fichier n\'est pas un PDF valide'];
        }
        
        try {
            $bdd = getBdd();
            
            // Créer la table pour stocker les fichiers si elle n'existe pas
            $this->createFileStorageTable($bdd);
            
            // Insérer le document dans la table documents
            $stmt = $bdd->prepare("INSERT INTO documents (titre, nom_fichier, utilisateur_id) VALUES (?, ?, ?)");
            $stmt->execute([$titre, $nomFichier, $_SESSION['utilisateur_id']]);
            $documentId = $bdd->lastInsertId();
            
            // Stocker le contenu du fichier en base de données
            $stmt = $bdd->prepare("INSERT INTO fichiers_contenu (document_id, nom_fichier, contenu, taille, type_mime) VALUES (?, ?, ?, ?, ?)");
            $result = $stmt->execute([
                $documentId,
                $nomFichier,
                $fileContent,
                strlen($fileContent),
                'application/pdf'
            ]);
            
            if ($result) {
                $this->uploadManager->logUpload($titre, $nomFichier, true, "Upload database réussi - " . strlen($fileContent) . " octets stockés en BDD");
                return ['success' => true, 'message' => 'Document ajouté avec succès (stocké en base de données) !'];
            } else {
                // Supprimer l'entrée de documents si le stockage du contenu échoue
                $stmt = $bdd->prepare("DELETE FROM documents WHERE id = ?");
                $stmt->execute([$documentId]);
                
                $this->uploadManager->logUpload($titre, $nomFichier, false, "Échec du stockage du contenu en BDD");
                return ['success' => false, 'error' => 'Erreur lors du stockage du fichier'];
            }
            
        } catch (PDOException $e) {
            $this->uploadManager->logUpload($titre, $nomFichier, false, "Erreur BDD: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erreur de base de données'];
        }
    }
    
    private function createFileStorageTable($bdd) {
        $sql = "CREATE TABLE IF NOT EXISTS fichiers_contenu (
            id INT AUTO_INCREMENT PRIMARY KEY,
            document_id INT NOT NULL,
            nom_fichier VARCHAR(255) NOT NULL,
            contenu LONGBLOB NOT NULL,
            taille INT NOT NULL,
            type_mime VARCHAR(100) NOT NULL,
            date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        $bdd->exec($sql);
    }
    
    public static function getFileContent($documentId) {
        try {
            $bdd = getBdd();
            $stmt = $bdd->prepare("SELECT contenu, nom_fichier, type_mime FROM fichiers_contenu WHERE document_id = ? LIMIT 1");
            $stmt->execute([$documentId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                return [
                    'content' => $result['contenu'],
                    'filename' => $result['nom_fichier'],
                    'mime_type' => $result['type_mime']
                ];
            }
        } catch (PDOException $e) {
            error_log("Erreur lors de la récupération du fichier: " . $e->getMessage());
        }
        
        return null;
    }
}
?>
