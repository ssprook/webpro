<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/upload_manager.php';

// Vérification de la connexion
if (!estConnecte()) {
    rediriger('/partagedecours_filiere/index.php', 'Veuillez vous connecter pour accéder à vos documents');
}

$pageTitle = 'Mes documents - ENSIASD Share';
$hideHero = true;
require_once dirname(__DIR__) . '/includes/header.php';

// Récupérer les documents de l'utilisateur
try {
    $bdd = getBdd();
    $stmt = $bdd->prepare("SELECT d.*, fc.taille, fc.date_ajout as upload_date
                          FROM documents d 
                          LEFT JOIN fichiers_contenu fc ON d.id = fc.document_id 
                          WHERE d.utilisateur_id = ? 
                          ORDER BY d.date_ajout DESC");
    $stmt->execute([$_SESSION['utilisateur_id']]);
    $documents = $stmt->fetchAll();
    
    // Statistiques
    $totalSize = array_sum(array_column($documents, 'taille'));
    $totalDocs = count($documents);
    
} catch (PDOException $e) {
    $documents = [];
    $totalSize = 0;
    $totalDocs = 0;
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="bi bi-folder me-2"></i>
        Mes documents
    </h2>
    <a href="/partagedecours_filiere/pages/upload.php" class="btn btn-primary-modern">
        <i class="bi bi-cloud-upload me-2"></i>
        Déposer un document
    </a>
</div>

<!-- Statistiques -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-file-earmark-text"></i>
            </div>
            <div class="stat-number"><?php echo $totalDocs; ?></div>
            <div class="stat-label">Documents</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-hdd"></i>
            </div>
            <div class="stat-number"><?php echo number_format($totalSize / 1024 / 1024, 2); ?> MB</div>
            <div class="stat-label">Espace utilisé</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-graph-up"></i>
            </div>
            <div class="stat-number"><?php echo $totalDocs * 5; ?></div>
            <div class="stat-label">Téléchargements</div>
        </div>
    </div>
</div>

<!-- Liste des documents -->
<?php if (!empty($documents)): ?>
    <div class="modern-card">
        <div class="card-header-modern">
            <h5 class="mb-0">
                <i class="bi bi-list-ul me-2"></i>
                Liste de mes documents
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Document</th>
                            <th>Taille</th>
                            <th>Date d'upload</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documents as $doc): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="document-icon-small me-3">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0"><?php echo htmlspecialchars($doc['titre']); ?></h6>
                                            <small class="text-muted"><?php echo htmlspecialchars($doc['nom_fichier']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($doc['taille']): ?>
                                        <?php echo number_format($doc['taille'] / 1024, 2); ?> KB
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small><?php echo date('d/m/Y H:i', strtotime($doc['date_ajout'])); ?></small>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?php echo getBaseUrl() . '/download_from_db.php?id=' . $doc['id']; ?>" 
                                           class="btn btn-success" 
                                           download="<?php echo htmlspecialchars($doc['nom_fichier']); ?>">
                                            <i class="bi bi-download"></i>
                                        </a>
                                        <?php if (estAdmin()): ?>
                                            <button class="btn btn-outline-danger btn-delete" 
                                                    data-id="<?php echo $doc['id']; ?>"
                                                    data-titre="<?php echo htmlspecialchars($doc['titre']); ?>"
                                                    title="Supprimer">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="modern-card">
        <div class="card-body text-center py-5">
            <div class="empty-icon mb-4">
                <i class="bi bi-folder-x"></i>
            </div>
            <h3 class="empty-title">Aucun document</h3>
            <p class="empty-text">
                Vous n'avez pas encore déposé de documents. Commencez dès maintenant !
            </p>
            <a href="/partagedecours_filiere/pages/upload.php" class="btn btn-primary-modern">
                <i class="bi bi-cloud-upload me-2"></i>
                Déposer mon premier document
            </a>
        </div>
    </div>
<?php endif; ?>

<!-- Modal de confirmation de suppression -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmation de suppression</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir supprimer le document <strong id="deleteDocumentTitle"></strong> ?</p>
                <p class="text-muted">Cette action est irréversible.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-danger" id="confirmDelete">
                    <i class="bi bi-trash me-2"></i>
                    Supprimer
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.document-icon-small {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1rem;
}

.table th {
    font-weight: 600;
    color: var(--dark-color);
    border-bottom: 2px solid #e5e7eb;
}

.table td {
    vertical-align: middle;
}

.btn-group-sm .btn {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Gestion de la suppression
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    const deleteButtons = document.querySelectorAll('.btn-delete');
    const confirmDeleteBtn = document.getElementById('confirmDelete');
    const deleteDocumentTitle = document.getElementById('deleteDocumentTitle');
    let currentDeleteId = null;
    
    deleteButtons.forEach(button => {
        button.addEventListener('click', function() {
            currentDeleteId = this.getAttribute('data-id');
            const title = this.getAttribute('data-titre');
            deleteDocumentTitle.textContent = title;
            deleteModal.show();
        });
    });
    
    confirmDeleteBtn.addEventListener('click', function() {
        if (currentDeleteId) {
            fetch('/partagedecours_filiere/pages/delete.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'id=' + encodeURIComponent(currentDeleteId)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Erreur lors de la suppression: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Erreur lors de la suppression');
            });
        }
    });
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
