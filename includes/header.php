<?php
require_once dirname(__DIR__) . '/config.php';
demarrerSession();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Partage de Cours ENSIASD'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/partagedecours_filiere/assets/css/modern.css">
    <link rel="stylesheet" href="/partagedecours_filiere/assets/css/search.css">
    <link rel="stylesheet" href="/partagedecours_filiere/assets/css/hero-search.css">
</head>
<body class="bg-light">
    <!-- Navigation moderne -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-gradient shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="/partagedecours_filiere/index.php">
                <div class="brand-icon me-2">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <span class="brand-text">ENSIASD Share</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/partagedecours_filiere/index.php">
                            <i class="bi bi-house-door me-1"></i> Accueil
                        </a>
                    </li>
                    <?php if (estConnecte()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/partagedecours_filiere/pages/upload.php">
                            <i class="bi bi-cloud-upload me-1"></i> Déposer
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/partagedecours_filiere/pages/dashboard.php">
                            <i class="bi bi-graph-up me-1"></i> Dashboard
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <?php if (estConnecte()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <div class="user-avatar me-2" style="display: flex !important; align-items: center !important; justify-content: center !important; width: 32px !important; height: 32px !important; background: linear-gradient(135deg, rgba(255, 255, 255, 0.3), rgba(255, 255, 255, 0.2)) !important; border: 1px solid rgba(255, 255, 255, 0.4) !important; border-radius: 50% !important; color: white !important; font-size: 1.2rem !important;">
                                    <i class="bi bi-person-circle"></i>
                                </div>
                                <span class="user-name"><?php echo htmlspecialchars($_SESSION['utilisateur_login'] ?? ''); ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><h6 class="dropdown-header">Mon compte</h6></li>
                                <li><a class="dropdown-item" href="/partagedecours_filiere/pages/profile.php">
                                    <i class="bi bi-person me-2"></i> Mon profil
                                </a></li>
                                <li><a class="dropdown-item" href="/partagedecours_filiere/pages/my_documents.php">
                                    <i class="bi bi-file-earmark-text me-2"></i> Mes documents
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="/partagedecours_filiere/pages/logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i> Déconnexion
                                </a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link btn btn-outline-light px-3" href="/partagedecours_filiere/pages/login.php">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Connexion
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero section pour la page d'accueil -->
    <?php if (!isset($hideHero) || !$hideHero): ?>
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="hero-content">
                        <h1 class="hero-title">Plateforme de Partage de Cours ENSIASD</h1>
                        <p class="hero-text">
                            Accédez, partagez et téléchargez des documents académiques de manière simple et efficace. 
                            Rejoignez notre communauté d'étudiants et professeurs.
                        </p>
                        
                        <!-- Barre de recherche dans la section hero -->
                        <div class="hero-search-section">
                            <form method="GET" action="/partagedecours_filiere/index.php#documents" class="hero-search-form">
                                <div class="hero-search-container">
                                    <div class="hero-search-input-group">
                                        <div class="hero-search-icon-wrapper">
                                            <i class="bi bi-search hero-search-icon"></i>
                                        </div>
                                        <input type="text" 
                                               name="search" 
                                               class="hero-search-input" 
                                               placeholder="Entrez le titre du PDF à rechercher..." 
                                               value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                                        <button type="submit" class="hero-search-btn">
                                            <i class="bi bi-search me-2"></i>
                                            Rechercher
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                        
                        <?php if (!estConnecte()): ?>
                        <div class="hero-buttons">
                            <a href="/partagedecours_filiere/pages/register.php" class="btn btn-primary btn-lg me-3">
                                <i class="bi bi-person-plus me-2"></i> Créer un compte
                            </a>
                            <a href="/partagedecours_filiere/pages/login.php" class="btn btn-outline-light btn-lg">
                                <i class="bi bi-box-arrow-in-right me-2"></i> Se connecter
                            </a>
                        </div>
                        <?php else: ?>
                        <div class="hero-buttons">
                            <a href="/partagedecours_filiere/pages/upload.php" class="btn btn-primary btn-lg me-3">
                                <i class="bi bi-cloud-upload me-2"></i> Déposer un document
                            </a>
                            <a href="/partagedecours_filiere/index.php#documents" class="btn btn-outline-light btn-lg">
                                <i class="bi bi-collection me-2"></i> Voir tous
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-image">
                        <div class="floating-card">
                            <i class="bi bi-file-earmark-pdf"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <div class="container main-content">
        <?php $message = getMessage(); ?>
        <?php if (!empty($message)): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
