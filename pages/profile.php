<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/upload_manager.php';

// Vérification de la connexion
if (!estConnecte()) {
    rediriger('/partagedecours_filiere/index.php', 'Veuillez vous connecter pour accéder à votre profil');
}

$pageTitle = 'Mon profil - ENSIASD Share';
$hideHero = true;
require_once dirname(__DIR__) . '/includes/header.php';

// Récupérer les informations de l'utilisateur
$userInfo = [
    'login' => $_SESSION['utilisateur_login'],
    'id' => $_SESSION['utilisateur_id']
];

// Récupérer les statistiques de l'utilisateur
try {
    $bdd = getBdd();
    
    // Nombre de documents uploadés
    $stmt = $bdd->prepare("SELECT COUNT(*) as count FROM documents WHERE utilisateur_id = ?");
    $stmt->execute([$userInfo['id']]);
    $documentsCount = $stmt->fetch()['count'];
    
    // Taille totale des fichiers uploadés
    $stmt = $bdd->prepare("SELECT SUM(taille) as total FROM fichiers_contenu fc JOIN documents d ON fc.document_id = d.id WHERE d.utilisateur_id = ?");
    $stmt->execute([$userInfo['id']]);
    $totalSize = $stmt->fetch()['total'] ?? 0;
    
    // Date d'inscription
    $stmt = $bdd->prepare("SELECT DATE_FORMAT(created_at, '%d/%m/%Y') as date_inscription FROM users WHERE id = ?");
    $stmt->execute([$userInfo['id']]);
    $dateInscription = $stmt->fetch()['date_inscription'] ?? 'Inconnue';
    
} catch (PDOException $e) {
    $documentsCount = 0;
    $totalSize = 0;
    $dateInscription = 'Inconnue';
}
?>

<div class="row">
    <div class="col-lg-4">
        <div class="modern-card mb-4">
            <div class="card-body p-4 text-center">
                <div class="user-avatar-large mb-3">
                    <i class="bi bi-person-circle"></i>
                </div>
                <h4 class="mb-2"><?php echo htmlspecialchars($userInfo['login']); ?></h4>
                <p class="text-muted mb-3">Membre ENSIASD</p>
                
                <div class="user-stats">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo $documentsCount; ?></div>
                        <div class="stat-label">Documents</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo number_format($totalSize / 1024 / 1024, 2); ?> MB</div>
                        <div class="stat-label">Espace utilisé</div>
                    </div>
                </div>
                
                <div class="mt-3">
                    <small class="text-muted">
                        Membre depuis le <?php echo $dateInscription; ?>
                    </small>
                </div>
            </div>
        </div>
        
        <!-- Actions rapides -->
        <div class="modern-card">
            <div class="card-header-modern">
                <h6 class="mb-0">
                    <i class="bi bi-lightning me-2"></i>
                    Actions rapides
                </h6>
            </div>
            <div class="card-body p-3">
                <div class="d-grid gap-2">
                    <a href="/partagedecours_filiere/pages/upload.php" class="btn btn-primary-modern">
                        <i class="bi bi-cloud-upload me-2"></i>
                        Déposer un document
                    </a>
                    <a href="/partagedecours_filiere/pages/my_documents.php" class="btn btn-outline-modern">
                        <i class="bi bi-folder me-2"></i>
                        Mes documents
                    </a>
                    <a href="/partagedecours_filiere/pages/logout.php" class="btn btn-outline-danger">
                        <i class="bi bi-box-arrow-right me-2"></i>
                        Déconnexion
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-8">
        <!-- Informations du compte -->
        <div class="modern-card mb-4">
            <div class="card-header-modern">
                <h5 class="mb-0">
                    <i class="bi bi-person me-2"></i>
                    Informations du compte
                </h5>
            </div>
            <div class="card-body p-4">
                <div class="row">
                    <div class="col-md-6">
                        <div class="info-item">
                            <label class="info-label">Login</label>
                            <div class="info-value"><?php echo htmlspecialchars($userInfo['login']); ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-item">
                            <label class="info-label">ID Utilisateur</label>
                            <div class="info-value">#<?php echo $userInfo['id']; ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-item">
                            <label class="info-label">Statut</label>
                            <div class="info-value">
                                <span class="badge bg-success">Actif</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-item">
                            <label class="info-label">Type de compte</label>
                            <div class="info-value">Étudiant ENSIASD</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Activité récente -->
        <div class="modern-card">
            <div class="card-header-modern">
                <h5 class="mb-0">
                    <i class="bi bi-clock-history me-2"></i>
                    Activité récente
                </h5>
            </div>
            <div class="card-body p-4">
                <?php
                try {
                    $bdd = getBdd();
                    $stmt = $bdd->prepare("SELECT d.titre, d.nom_fichier, d.date_ajout 
                                          FROM documents d 
                                          WHERE d.utilisateur_id = ? 
                                          ORDER BY d.date_ajout DESC 
                                          LIMIT 5");
                    $stmt->execute([$userInfo['id']]);
                    $recentDocs = $stmt->fetchAll();
                    
                    if (!empty($recentDocs)) {
                        foreach ($recentDocs as $doc) {
                            echo '<div class="activity-item">';
                            echo '<div class="activity-icon">';
                            echo '<i class="bi bi-file-earmark-pdf"></i>';
                            echo '</div>';
                            echo '<div class="activity-content">';
                            echo '<h6 class="activity-title">' . htmlspecialchars($doc['titre']) . '</h6>';
                            echo '<p class="activity-meta">';
                            echo '<small class="text-muted">';
                            echo '<i class="bi bi-clock me-1"></i>';
                            echo date('d/m/Y H:i', strtotime($doc['date_ajout']));
                            echo '</small>';
                            echo '</p>';
                            echo '</div>';
                            echo '</div>';
                        }
                    } else {
                        echo '<div class="text-center py-4">';
                        echo '<i class="bi bi-inbox display-4 text-muted"></i>';
                        echo '<p class="text-muted mt-3">Aucune activité récente</p>';
                        echo '<a href="/partagedecours_filiere/pages/upload.php" class="btn btn-primary-modern mt-2">';
                        echo '<i class="bi bi-cloud-upload me-2"></i> Commencer';
                        echo '</a>';
                        echo '</div>';
                    }
                } catch (PDOException $e) {
                    echo '<div class="alert alert-danger-modern">';
                    echo 'Erreur lors du chargement de l\'activité récente';
                    echo '</div>';
                }
                ?>
            </div>
        </div>
        
        <!-- Paramètres -->
        <div class="modern-card">
            <div class="card-header-modern">
                <h5 class="mb-0">
                    <i class="bi bi-gear me-2"></i>
                    Paramètres
                </h5>
            </div>
            <div class="card-body p-4">
                <div class="settings-list">
                    <div class="setting-item">
                        <div class="setting-info">
                            <h6 class="setting-title">Notifications par email</h6>
                            <p class="setting-description">Recevoir des notifications quand de nouveaux documents sont ajoutés</p>
                        </div>
                        <div class="setting-control">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="emailNotifications" checked>
                                <label class="form-check-label" for="emailNotifications"></label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="setting-item">
                        <div class="setting-info">
                            <h6 class="setting-title">Profil public</h6>
                            <p class="setting-description">Rendre votre profil visible par les autres utilisateurs</p>
                        </div>
                        <div class="setting-control">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="publicProfile">
                                <label class="form-check-label" for="publicProfile"></label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="setting-item">
                        <div class="setting-info">
                            <h6 class="setting-title">Changer le mot de passe</h6>
                            <p class="setting-description">Mettre à jour votre mot de passe pour plus de sécurité</p>
                        </div>
                        <div class="setting-control">
                            <button class="btn btn-outline-modern btn-sm">
                                <i class="bi bi-key me-1"></i>
                                Modifier
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.user-avatar-large {
    width: 100px;
    height: 100px;
    background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 3rem;
    margin: 0 auto;
}

.user-stats {
    display: flex;
    justify-content: space-around;
    margin: 2rem 0;
    padding: 1rem 0;
    border-top: 1px solid #e5e7eb;
    border-bottom: 1px solid #e5e7eb;
}

.stat-item {
    text-align: center;
}

.stat-number {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--primary-color);
}

.stat-label {
    font-size: 0.8rem;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.info-item {
    margin-bottom: 1.5rem;
}

.info-label {
    font-weight: 600;
    color: #6b7280;
    font-size: 0.9rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 0.5rem;
}

.info-value {
    font-size: 1.1rem;
    font-weight: 500;
    color: var(--dark-color);
}

.activity-item {
    display: flex;
    align-items: flex-start;
    padding: 1rem 0;
    border-bottom: 1px solid #f3f4f6;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-icon {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1rem;
    margin-right: 1rem;
    flex-shrink: 0;
}

.activity-content {
    flex-grow: 1;
}

.activity-title {
    font-weight: 600;
    margin-bottom: 0.25rem;
    color: var(--dark-color);
}

.activity-meta {
    margin: 0;
}

.setting-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1.5rem 0;
    border-bottom: 1px solid #f3f4f6;
}

.setting-item:last-child {
    border-bottom: none;
}

.setting-info {
    flex-grow: 1;
}

.setting-title {
    font-weight: 600;
    margin-bottom: 0.25rem;
    color: var(--dark-color);
}

.setting-description {
    margin: 0;
    color: #6b7280;
    font-size: 0.9rem;
}

.setting-control {
    flex-shrink: 0;
}
</style>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
