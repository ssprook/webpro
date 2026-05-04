<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/upload_manager.php';

// Vérification de la connexion
if (!estConnecte()) {
    rediriger('/partagedecours_filiere/index.php', 'Veuillez vous connecter pour accéder au dashboard');
}

$pageTitle = 'Dashboard - ENSIASD Share';
$hideHero = true;
require_once dirname(__DIR__) . '/includes/header.php';

// Récupérer les informations utilisateur
$isAdmin = estAdmin();
$userLogin = $_SESSION['utilisateur_login'];
$userId = $_SESSION['utilisateur_id'];

// Récupérer les logs selon le rôle
$uploadManager = new UploadManager();
$logs = $isAdmin ? $uploadManager->getAllLogs() : $uploadManager->getUserLogs($userLogin);

// Statistiques selon le rôle
if ($isAdmin) {
    // Statistiques globales pour l'admin
    try {
        $bdd = getBdd();
        
        // Nombre total de documents
        $stmt = $bdd->prepare("SELECT COUNT(*) as count FROM documents");
        $stmt->execute();
        $totalDocs = $stmt->fetch()['count'];
        
        // Espace total utilisé
        $stmt = $bdd->prepare("SELECT SUM(taille) as total FROM fichiers_contenu");
        $stmt->execute();
        $totalSize = $stmt->fetch()['total'] ?? 0;
        
        // Nombre d'utilisateurs
        $stmt = $bdd->prepare("SELECT COUNT(*) as count FROM users");
        $stmt->execute();
        $totalUsers = $stmt->fetch()['count'];
        
        // Uploads aujourd'hui
        $stmt = $bdd->prepare("SELECT COUNT(*) as count FROM documents WHERE DATE(date_ajout) = CURDATE()");
        $stmt->execute();
        $todayUploads = $stmt->fetch()['count'];
        
    } catch (PDOException $e) {
        $totalDocs = 0;
        $totalSize = 0;
        $totalUsers = 0;
        $todayUploads = 0;
    }
} else {
    // Statistiques personnelles pour l'utilisateur
    try {
        $bdd = getBdd();
        
        // Documents de l'utilisateur
        $stmt = $bdd->prepare("SELECT COUNT(*) as count FROM documents WHERE utilisateur_id = ?");
        $stmt->execute([$userId]);
        $totalDocs = $stmt->fetch()['count'];
        
        // Espace utilisé par l'utilisateur
        $stmt = $bdd->prepare("SELECT SUM(taille) as total FROM fichiers_contenu fc JOIN documents d ON fc.document_id = d.id WHERE d.utilisateur_id = ?");
        $stmt->execute([$userId]);
        $totalSize = $stmt->fetch()['total'] ?? 0;
        
        // Uploads aujourd'hui pour cet utilisateur
        $stmt = $bdd->prepare("SELECT COUNT(*) as count FROM documents WHERE utilisateur_id = ? AND DATE(date_ajout) = CURDATE()");
        $stmt->execute([$userId]);
        $todayUploads = $stmt->fetch()['count'];
        
        $totalUsers = 1; // Juste l'utilisateur lui-même
        
    } catch (PDOException $e) {
        $totalDocs = 0;
        $totalSize = 0;
        $totalUsers = 0;
        $todayUploads = 0;
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="bi bi-graph-up me-2"></i>
        Dashboard
        <?php if ($isAdmin): ?>
            <span class="badge bg-danger ms-2">Admin</span>
        <?php endif; ?>
    </h2>
    <div class="d-flex gap-2">
        <?php if ($isAdmin): ?>
            <button class="btn btn-outline-modern" onclick="refreshDashboard()">
                <i class="bi bi-arrow-clockwise me-1"></i> Actualiser
            </button>
        <?php endif; ?>
        <a href="/partagedecours_filiere/index.php" class="btn btn-primary-modern">
            <i class="bi bi-house me-1"></i> Accueil
        </a>
    </div>
</div>

<!-- Statistiques -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-file-earmark-text"></i>
            </div>
            <div class="stat-number"><?php echo $totalDocs; ?></div>
            <div class="stat-label">
                <?php echo $isAdmin ? 'Documents totaux' : 'Mes documents'; ?>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-hdd"></i>
            </div>
            <div class="stat-number"><?php echo number_format($totalSize / 1024 / 1024, 2); ?> MB</div>
            <div class="stat-label">
                <?php echo $isAdmin ? 'Espace total' : 'Espace utilisé'; ?>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-people"></i>
            </div>
            <div class="stat-number"><?php echo $totalUsers; ?></div>
            <div class="stat-label">
                <?php echo $isAdmin ? 'Utilisateurs' : 'Utilisateur'; ?>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="bi bi-calendar-today"></i>
            </div>
            <div class="stat-number"><?php echo $todayUploads; ?></div>
            <div class="stat-label">
                Uploads aujourd'hui
            </div>
        </div>
    </div>
</div>

<!-- Logs d'activité -->
<div class="modern-card">
    <div class="card-header-modern">
        <h5 class="mb-0">
            <i class="bi bi-clock-history me-2"></i>
            <?php echo $isAdmin ? 'Activité du site' : 'Mon activité'; ?>
        </h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Date/Heure</th>
                        <th>Titre</th>
                        <th>Fichier</th>
                        <th>Statut</th>
                        <th>Message</th>
                        <?php if ($isAdmin): ?>
                            <th>Utilisateur</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($logs)): ?>
                        <?php foreach (array_reverse($logs) as $log): ?>
                            <tr>
                                <td>
                                    <small><?php echo date('d/m/Y H:i:s', strtotime($log['timestamp'])); ?></small>
                                </td>
                                <td>
                                    <span class="fw-medium"><?php echo htmlspecialchars($log['titre']); ?></span>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo htmlspecialchars($log['fichier']); ?></small>
                                </td>
                                <td>
                                    <?php if ($log['status'] === 'SUCCESS'): ?>
                                        <span class="badge bg-success">Succès</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Échec</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small><?php echo htmlspecialchars($log['message']); ?></small>
                                </td>
                                <?php if ($isAdmin): ?>
                                    <td>
                                        <small class="text-muted">
                                            <?php 
                                            // Extraire le nom d'utilisateur du message si possible
                                            if (strpos($log['message'], 'utilisateur:') !== false) {
                                                preg_match('/utilisateur: (\w+)/', $log['message'], $matches);
                                                echo $matches[1] ?? 'Inconnu';
                                            } else {
                                                echo 'Système';
                                            }
                                            ?>
                                        </small>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?php echo $isAdmin ? 6 : 5; ?>" class="text-center py-4">
                                <div class="empty-state">
                                    <i class="bi bi-inbox display-4 text-muted"></i>
                                    <p class="text-muted mt-3">
                                        <?php echo $isAdmin ? 'Aucune activité sur le site' : 'Aucune activité récente'; ?>
                                    </p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($isAdmin): ?>
<!-- Actions administrateur -->
<div class="modern-card mt-4">
    <div class="card-header-modern">
        <h5 class="mb-0">
            <i class="bi bi-gear me-2"></i>
            Actions administrateur
        </h5>
    </div>
    <div class="card-body p-4">
        <div class="row g-3">
            <div class="col-md-4">
                <button class="btn btn-outline-modern w-100" onclick="clearOldLogs()">
                    <i class="bi bi-trash me-2"></i>
                    Nettoyer les anciens logs
                </button>
            </div>
            <div class="col-md-4">
                <button class="btn btn-outline-modern w-100" onclick="exportLogs()">
                    <i class="bi bi-download me-2"></i>
                    Exporter les logs
                </button>
            </div>
            <div class="col-md-4">
                <button class="btn btn-outline-modern w-100" onclick="checkSystem()">
                    <i class="bi bi-shield-check me-2"></i>
                    Vérifier le système
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.dashboard-header {
    background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
    color: white;
    padding: 2rem 0;
    margin-bottom: 2rem;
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

<script>
function refreshDashboard() {
    location.reload();
}

function clearOldLogs() {
    if (confirm('Êtes-vous sûr de vouloir nettoyer les anciens logs ?')) {
        fetch('/partagedecours_filiere/upload_dashboard.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=clear_logs'
        })
        .then(response => response.text())
        .then(data => {
            alert('Anciens logs supprimés avec succès');
            location.reload();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Erreur lors du nettoyage des logs');
        });
    }
}

function exportLogs() {
    // Implémentation future pour exporter les logs
    alert('Fonctionnalité d\'export bientôt disponible');
}

function checkSystem() {
    // Implémentation future pour vérifier le système
    alert('Vérification système bientôt disponible');
}
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
