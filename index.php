<?php
require_once 'config.php';
demarrerSession();
$pageTitle = 'Accueil - ENSIASD Share';
require_once 'includes/header.php';

// Récupération des documents
try {
    $bdd = getBdd();
    $stmt = $bdd->prepare("SELECT d.*, u.login 
                          FROM documents d 
                          LEFT JOIN users u ON d.utilisateur_id = u.id 
                          ORDER BY d.date_ajout DESC");
    $stmt->execute();
    $documents = $stmt->fetchAll();
} catch (PDOException $e) {
    $documents = [];
    echo '<div class="alert alert-danger">Erreur lors de la récupération des documents.</div>';
}
?>

        <?php
        // Récupération des documents avec recherche
        $search = $_GET['search'] ?? '';
        try {
            $bdd = getBdd();
            
            if (!empty($search)) {
                // Recherche dans le titre et le nom du fichier
                $stmt = $bdd->prepare("SELECT d.*, u.login 
                                      FROM documents d 
                                      LEFT JOIN users u ON d.utilisateur_id = u.id 
                                      WHERE d.titre LIKE ? OR d.nom_fichier LIKE ? 
                                      ORDER BY d.date_ajout DESC");
                $searchParam = '%' . $search . '%';
                $stmt->execute([$searchParam, $searchParam]);
            } else {
                // Récupération normale de tous les documents
                $stmt = $bdd->prepare("SELECT d.*, u.login 
                                      FROM documents d 
                                      LEFT JOIN users u ON d.utilisateur_id = u.id 
                                      ORDER BY d.date_ajout DESC");
                $stmt->execute();
            }
            
            $documents = $stmt->fetchAll();
        } catch (PDOException $e) {
            $documents = [];
            echo "<div class='alert alert-danger-modern mb-4'>Erreur lors de la récupération des documents</div>";
        }
        ?>

        <?php if (!empty($documents)): ?>
            <div class="row g-4">
                <?php foreach ($documents as $doc): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="document-card">
                            <div class="card-body p-4">
                                <div class="document-icon">
                                    <i class="bi bi-file-earmark-pdf"></i>
                                </div>
                                <h5 class="document-title">
                                    <?php echo htmlspecialchars($doc['titre']); ?>
                                </h5>
                                <div class="document-meta">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="bi bi-person-circle me-2"></i>
                                        <span><?php echo htmlspecialchars($doc['login'] ?? 'Anonyme'); ?></span>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-clock me-2"></i>
                                        <span><?php echo date('d/m/Y H:i', strtotime($doc['date_ajout'])); ?></span>
                                    </div>
                                </div>
                                <div class="document-actions">
                                    <div class="btn-group w-100" role="group">
                                        <?php if (estConnecte()): ?>
                                            <a href="<?php echo getBaseUrl() . '/download_from_db.php?id=' . $doc['id']; ?>" 
                                               class="btn btn-success" 
                                               download="<?php echo htmlspecialchars($doc['nom_fichier']); ?>">
                                                <i class="bi bi-download me-1"></i> Télécharger
                                            </a>
                                        <?php else: ?>
                                            <a href="/partagedecours_filiere/pages/login.php" class="btn btn-success" title="Connectez-vous pour télécharger">
                                                <i class="bi bi-lock me-1"></i> Télécharger
                                            </a>
                                        <?php endif; ?>
                                        <?php if (estAdmin()): ?>
                                            <button class="btn btn-outline-danger btn-delete" 
                                                    data-id="<?php echo $doc['id']; ?>"
                                                    data-titre="<?php echo htmlspecialchars($doc['titre']); ?>">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state text-center py-5">
                <div class="empty-icon mb-4">
                    <i class="bi bi-folder-x"></i>
                </div>
                <h3 class="empty-title">Aucun document disponible</h3>
                <p class="empty-text">
                    <?php if (estConnecte()): ?>
                        Soyez le premier à partager un document avec la communauté !
                    <?php else: ?>
                        Connectez-vous pour accéder aux documents ou en ajouter.
                    <?php endif; ?>
                </p>
                <?php if (estConnecte()): ?>
                    <a href="/partagedecours_filiere/pages/upload.php" class="btn btn-primary-modern">
                        <i class="bi bi-cloud-upload me-2"></i> Déposer un document
                    </a>
                <?php else: ?>
                    <div class="d-flex gap-3 justify-content-center">
                        <a href="/partagedecours_filiere/pages/register.php" class="btn btn-primary-modern">
                            <i class="bi bi-person-plus me-2"></i> Créer un compte
                        </a>
                        <a href="/partagedecours_filiere/pages/search.php" class="btn btn-outline-light btn-lg">
                                <i class="bi bi-search me-2"></i> Rechercher
                            </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Documents Section -->
<section id="documents" class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title">Documents disponibles</h2>
            <p class="section-subtitle">Explorez notre collection de documents académiques</p>
        </div>
        
        <!-- Informations de recherche -->
        <?php if (!empty($search)): ?>
        <div class="row mb-4">
            <div class="col-lg-8 mx-auto">
                <div class="search-results-info">
                    <div class="results-count">
                        <i class="bi bi-funnel-fill me-2"></i>
                        <strong><?php echo count($documents); ?></strong> résultat(s) trouvé(s)
                    </div>
                    <div class="search-query">
                        pour "<em><?php echo htmlspecialchars($search); ?></em>"
                    </div>
                    <div class="search-actions">
                        <a href="/partagedecours_filiere/index.php#documents" class="btn btn-outline-modern btn-sm">
                            <i class="bi bi-arrow-left me-1"></i> Effacer la recherche
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($documents)): ?>
            <div class="row g-4">
                <?php foreach ($documents as $doc): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="document-card">
                            <div class="card-body p-4">
                                <div class="document-icon">
                                    <i class="bi bi-file-earmark-pdf"></i>
                                </div>
                                <h5 class="document-title">
                                    <?php echo htmlspecialchars($doc['titre']); ?>
                                </h5>
                                <div class="document-meta">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="bi bi-person-circle me-2"></i>
                                        <span><?php echo htmlspecialchars($doc['login'] ?? 'Anonyme'); ?></span>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-clock me-2"></i>
                                        <span><?php echo date('d/m/Y H:i', strtotime($doc['date_ajout'])); ?></span>
                                    </div>
                                </div>
                                <div class="document-actions">
                                    <div class="btn-group w-100" role="group">
                                        <?php if (estConnecte()): ?>
                                            <a href="<?php echo getBaseUrl() . '/download_from_db.php?id=' . $doc['id']; ?>" 
                                               class="btn btn-success" 
                                               download="<?php echo htmlspecialchars($doc['nom_fichier']); ?>">
                                                <i class="bi bi-download me-1"></i> Télécharger
                                            </a>
                                        <?php else: ?>
                                            <a href="/partagedecours_filiere/pages/login.php" class="btn btn-success" title="Connectez-vous pour télécharger">
                                                <i class="bi bi-lock me-1"></i> Télécharger
                                            </a>
                                        <?php endif; ?>
                                        <?php if (estAdmin()): ?>
                                            <button class="btn btn-outline-danger btn-delete" 
                                                    data-id="<?php echo $doc['id']; ?>"
                                                    data-titre="<?php echo htmlspecialchars($doc['titre']); ?>">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state text-center py-5">
                <div class="empty-icon mb-4">
                    <i class="bi bi-search"></i>
                </div>
                <h3 class="empty-title">
                    <?php if (!empty($search)): ?>
                        Aucun résultat trouvé
                    <?php else: ?>
                        Aucun document disponible
                    <?php endif; ?>
                </h3>
                <p class="empty-text">
                    <?php if (!empty($search)): ?>
                        Aucun document ne correspond à votre recherche "<?php echo htmlspecialchars($search); ?>"
                    <?php else: ?>
                        <?php if (estConnecte()): ?>
                            Soyez le premier à partager un document avec la communauté !
                        <?php else: ?>
                            Connectez-vous pour accéder aux documents ou en ajouter.
                        <?php endif; ?>
                    <?php endif; ?>
                </p>
                <div class="mt-3">
                    <?php if (!empty($search)): ?>
                        <a href="/partagedecours_filiere/index.php#documents" class="btn btn-outline-modern me-2">
                            <i class="bi bi-arrow-left me-1"></i> Retour à tous les documents
                        </a>
                    <?php endif; ?>
                    <?php if (estConnecte()): ?>
                        <a href="/partagedecours_filiere/pages/upload.php" class="btn btn-primary-modern">
                            <i class="bi bi-cloud-upload me-2"></i> Déposer un document
                        </a>
                    <?php else: ?>
                        <div class="d-flex gap-3 justify-content-center">
                            <a href="/partagedecours_filiere/pages/register.php" class="btn btn-primary-modern">
                                <i class="bi bi-person-plus me-2"></i> Créer un compte
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Statistics Section -->
<section class="stats-section py-5 bg-white">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="stat-icon">
                        <i class="bi bi-file-earmark-text"></i>
                    </div>
                    <div class="stat-number">
                        <?php echo count($documents); ?>
                    </div>
                    <div class="stat-label">Documents</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="stat-icon">
                        <i class="bi bi-people"></i>
                    </div>
                    <div class="stat-number">
                        <?php 
                        try {
                            $stmt = $bdd->prepare("SELECT COUNT(*) as count FROM users");
                            $stmt->execute();
                            echo $stmt->fetch()['count'];
                        } catch (PDOException $e) {
                            echo "0";
                        }
                        ?>
                    </div>
                    <div class="stat-label">Utilisateurs</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="stat-icon">
                        <i class="bi bi-download"></i>
                    </div>
                    <div class="stat-number">
                        <?php echo count($documents) * 12; ?>
                    </div>
                    <div class="stat-label">Téléchargements</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card text-center">
                    <div class="stat-icon">
                        <i class="bi bi-mortarboard"></i>
                    </div>
                    <div class="stat-number">ENSIASD</div>
                    <div class="stat-label">École</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modal de confirmation de suppression -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmation de suppression</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir supprimer le document : <strong id="docTitle"></strong> ?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-danger" id="confirmDelete">
                    <i class="bi bi-trash"></i> Supprimer
                </button>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
