<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/upload_manager.php';
require_once dirname(__DIR__) . '/upload_database.php';

// Vérification de la connexion AVANT d'inclure le header
if (!estConnecte()) {
    rediriger('/partagedecours_filiere/index.php', 'Veuillez vous connecter pour ajouter un document');
}

$pageTitle = 'Déposer un document - ENSIASD Share';
$hideHero = true;
require_once dirname(__DIR__) . '/includes/header.php';

// Traitement de l'upload avec stockage en base de données
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $erreur = '';
    
    // Utiliser l'uploader database qui stocke les fichiers en BDD
    $databaseUploader = new DatabaseUploader();
    
    if (isset($_FILES['fichier'])) {
        $result = $databaseUploader->handleUpload($titre, $_FILES['fichier']);
        
        if ($result['success']) {
            rediriger('/partagedecours_filiere/index.php', $result['message']);
        } else {
            $erreur = $result['error'];
        }
    } else {
        $erreur = 'Veuillez sélectionner un fichier';
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h4><i class="bi bi-upload"></i> Ajouter un document</h4>
            </div>
            <div class="card-body">
                <?php if (isset($erreur)): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($erreur); ?>
                    </div>
                <?php endif; ?>
                
                <form method="post" action="upload.php" enctype="multipart/form-data" id="uploadForm">
                    <div class="mb-3">
                        <label for="titre" class="form-label">Titre du document *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-journal-text"></i></span>
                            <input type="text" class="form-control" id="titre" name="titre" 
                                   value="<?php echo htmlspecialchars($_POST['titre'] ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="fichier" class="form-label">Fichier PDF *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-file-earmark-pdf"></i></span>
                            <input type="file" class="form-control" id="fichier" name="fichier" 
                                   accept=".pdf" required>
                        </div>
                        <div class="form-text">
                            Formats acceptés : PDF uniquement (max 5MB)
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-upload"></i> Ajouter le document
                        </button>
                        <a href="/partagedecours_filiere/index.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Retour
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
