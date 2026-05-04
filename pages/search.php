<?php
require_once dirname(__DIR__) . '/config.php';

$pageTitle = 'Recherche de documents - ENSIASD Share';
$hideHero = true;
require_once dirname(__DIR__) . '/includes/header.php';

// Récupération du terme de recherche
$search = $_GET['q'] ?? '';
$documents = [];

if (!empty($search)) {
    try {
        $bdd = getBdd();
        
        // Recherche dans le titre et le nom du fichier
        $stmt = $bdd->prepare("SELECT d.*, u.login 
                              FROM documents d 
                              LEFT JOIN users u ON d.utilisateur_id = u.id 
                              WHERE d.titre LIKE ? OR d.nom_fichier LIKE ? 
                              ORDER BY d.date_ajout DESC");
        $searchParam = '%' . $search . '%';
        $stmt->execute([$searchParam, $searchParam]);
        $documents = $stmt->fetchAll();
        
    } catch (PDOException $e) {
        $documents = [];
        echo "<div class='alert alert-danger-modern mb-4'>Erreur lors de la recherche</div>";
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="bi bi-search me-2"></i>
        Recherche de documents
    </h2>
    <a href="/partagedecours_filiere/index.php" class="btn btn-outline-modern">
        <i class="bi bi-arrow-left me-1"></i> Retour
    </a>
</div>

<!-- Barre de recherche -->
<div class="modern-card mb-4">
    <div class="card-body p-4">
        <form method="GET" action="/partagedecours_filiere/pages/search.php">
            <div class="input-group input-group-lg">
                <input type="text" 
                       name="q" 
                       class="form-control" 
                       placeholder="Rechercher un document par titre ou nom de fichier..." 
                       value="<?php echo htmlspecialchars($search); ?>"
                       autofocus>
                <button type="submit" class="btn btn-primary-modern">
                    <i class="bi bi-search me-1"></i> Rechercher
                </button>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($search)): ?>
    <!-- Résultats de recherche -->
    <div class="modern-card">
        <div class="card-header-modern">
            <h5 class="mb-0">
                <i class="bi bi-funnel me-2"></i>
                Résultats de recherche
                <span class="badge bg-primary ms-2"><?php echo count($documents); ?></span>
            </h5>
            <small class="text-muted">
                Pour "<?php echo htmlspecialchars($search); ?>"
            </small>
        </div>
        <div class="card-body p-0">
            <?php if (!empty($documents)): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Titre</th>
                                <th>Fichier</th>
                                <th>Auteur</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($documents as $doc): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-file-earmark-pdf text-danger me-2"></i>
                                            <span class="fw-medium"><?php echo htmlspecialchars($doc['titre']); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?php echo htmlspecialchars($doc['nom_fichier']); ?></small>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="bi bi-person-circle me-1"></i>
                                            <span><?php echo htmlspecialchars($doc['login'] ?? 'Anonyme'); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <small><?php echo date('d/m/Y H:i', strtotime($doc['date_ajout'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <?php if (estConnecte()): ?>
                                                <a href="<?php echo getBaseUrl() . '/download_from_db.php?id=' . $doc['id']; ?>" 
                                                   class="btn btn-success" 
                                                   download="<?php echo htmlspecialchars($doc['nom_fichier']); ?>"
                                                   title="Télécharger">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="/partagedecours_filiere/pages/login.php" class="btn btn-success" title="Connectez-vous pour télécharger">
                                                    <i class="bi bi-lock"></i>
                                                </a>
                                            <?php endif; ?>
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
            <?php else: ?>
                <div class="text-center py-5">
                    <div class="empty-state">
                        <i class="bi bi-search display-4 text-muted"></i>
                        <h5 class="mt-3">Aucun résultat trouvé</h5>
                        <p class="text-muted">
                            Aucun document ne correspond à votre recherche "<?php echo htmlspecialchars($search); ?>"
                        </p>
                        <div class="mt-3">
                            <a href="/partagedecours_filiere/pages/upload.php" class="btn btn-primary-modern me-2">
                                <i class="bi bi-cloud-upload me-1"></i> Déposer un document
                            </a>
                            <a href="/partagedecours_filiere/index.php" class="btn btn-outline-modern">
                                <i class="bi bi-grid me-1"></i> Voir tous les documents
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <!-- Message d'accueil pour la recherche -->
    <div class="modern-card">
        <div class="card-body text-center py-5">
            <div class="search-hero">
                <i class="bi bi-search display-1 text-primary mb-3"></i>
                <h3>Rechercher des documents</h3>
                <p class="text-muted">
                    Entrez un mot-clé dans la barre de recherche ci-dessus pour trouver des documents spécifiques.
                </p>
                <div class="mt-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="search-tip">
                                <i class="bi bi-lightbulb text-warning"></i>
                                <small>Recherchez par titre</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="search-tip">
                                <i class="bi bi-file-earmark text-info"></i>
                                <small>Recherchez par nom de fichier</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="search-tip">
                                <i class="bi bi-keyboard text-success"></i>
                                <small>Utilisez des mots-clés</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<style>
.search-hero {
    max-width: 600px;
    margin: 0 auto;
}

.search-tip {
    text-align: center;
    padding: 1rem;
    background: rgba(79, 70, 229, 0.05);
    border-radius: 8px;
    border: 1px solid rgba(79, 70, 229, 0.1);
}

.search-tip i {
    display: block;
    font-size: 1.5rem;
    margin-bottom: 0.5rem;
}

.table th {
    font-weight: 600;
    color: var(--dark-color);
    border-bottom: 2px solid #e5e7eb;
}

.table td {
    vertical-align: middle;
}

.badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
}
</style>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
