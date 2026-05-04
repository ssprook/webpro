<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/upload_manager.php';

// Si déjà connecté, rediriger vers l'accueil
if (estConnecte()) {
    rediriger('/partagedecours_filiere/index.php', 'Vous êtes déjà connecté');
}

$pageTitle = 'Connexion - ENSIASD Share';
$hideHero = true;
require_once dirname(__DIR__) . '/includes/header.php';

// Traitement de la connexion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $erreur = '';
    
    if (empty($login) || empty($password)) {
        $erreur = 'Veuillez remplir tous les champs';
    } else {
        try {
            $bdd = getBdd();
            $stmt = $bdd->prepare("SELECT * FROM users WHERE login = ?");
            $stmt->execute([$login]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['utilisateur_id'] = $user['id'];
                $_SESSION['utilisateur_login'] = $user['login'];
                
                // Log de connexion
                $uploadManager = new UploadManager();
                $uploadManager->logUpload('SYSTEM', 'user_login', true, "Utilisateur connecté: $login");
                
                rediriger('/partagedecours_filiere/index.php', 'Connexion réussie ! Bienvenue sur ENSIASD Share');
            } else {
                $erreur = 'Login ou mot de passe incorrect';
            }
        } catch (PDOException $e) {
            $erreur = 'Erreur de connexion à la base de données';
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="modern-card">
            <div class="card-header-modern">
                <h4 class="mb-0">
                    <i class="bi bi-box-arrow-in-right me-2"></i>
                    Connexion
                </h4>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($erreur)): ?>
                    <div class="alert alert-danger-modern mb-4">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($erreur); ?>
                    </div>
                <?php endif; ?>
                
                <form method="post" action="login.php" id="loginForm">
                    <div class="mb-4">
                        <label for="login" class="form-label-modern">
                            <i class="bi bi-person me-1"></i>
                            Login
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-at"></i>
                            </span>
                            <input type="text" 
                                   class="form-control form-control-modern" 
                                   id="login" 
                                   name="login" 
                                   value="<?php echo htmlspecialchars($login ?? ''); ?>"
                                   placeholder="Entrez votre login"
                                   required>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label-modern">
                            <i class="bi bi-lock me-1"></i>
                            Mot de passe
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-key"></i>
                            </span>
                            <input type="password" 
                                   class="form-control form-control-modern" 
                                   id="password" 
                                   name="password" 
                                   placeholder="Entrez votre mot de passe"
                                   required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="remember">
                            <label class="form-check-label" for="remember">
                                Se souvenir de moi
                            </label>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary-modern btn-lg">
                            <i class="bi bi-box-arrow-in-right me-2"></i>
                            Se connecter
                        </button>
                    </div>
                </form>
                
                <div class="text-center mt-4">
                    <p class="mb-2">
                        Pas encore de compte ? 
                        <a href="/partagedecours_filiere/pages/register.php" class="text-primary text-decoration-none">
                            <i class="bi bi-person-plus me-1"></i>
                            Créer un compte
                        </a>
                    </p>
                    <p class="mb-0">
                        <a href="#" class="text-muted text-decoration-none">
                            <i class="bi bi-question-circle me-1"></i>
                            Mot de passe oublié ?
                        </a>
                    </p>
                </div>
            </div>
        </div>
        
        <!-- Informations de connexion -->
        <div class="mt-4 text-center">
            <div class="alert alert-info-modern">
                <h6 class="alert-heading">
                    <i class="bi bi-info-circle me-2"></i>
                    Compte de démonstration
                </h6>
                <p class="mb-2">
                    <strong>Login:</strong> ENSIASD<br>
                    <strong>Mot de passe:</strong> ENSIASD2026
                </p>
                <small class="text-muted">
                    Utilisez ce compte pour tester la plateforme ou créez votre propre compte.
                </small>
            </div>
        </div>
    </div>
    
    <!-- Informations supplémentaires -->
    <div class="col-md-6 col-lg-5">
        <div class="modern-card h-100">
            <div class="card-body p-4">
                <h5 class="mb-4">
                    <i class="bi bi-shield-check me-2 text-success"></i>
                    Pourquoi se connecter ?
                </h5>
                
                <div class="row g-3">
                    <div class="col-12">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <div class="feature-icon">
                                    <i class="bi bi-download"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-1">Accès complet</h6>
                                <p class="text-muted mb-0">
                                    Téléchargez tous les documents académiques partagés par la communauté.
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-12">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <div class="feature-icon">
                                    <i class="bi bi-cloud-upload"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-1">Déposez vos fichiers</h6>
                                <p class="text-muted mb-0">
                                    Partagez vos propres documents avec les autres étudiants.
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-12">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <div class="feature-icon">
                                    <i class="bi bi-graph-up"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-1">Suivi d'activité</h6>
                                <p class="text-muted mb-0">
                                    Consultez vos statistiques et l'historique de vos téléchargements.
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-12">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <div class="feature-icon">
                                    <i class="bi bi-people"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-1">Communauté</h6>
                                <p class="text-muted mb-0">
                                    Rejoignez la communauté ENSIASD et collaborez.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.feature-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle password visibility
    const togglePassword = document.getElementById('togglePassword');
    const password = document.getElementById('password');
    
    togglePassword.addEventListener('click', function() {
        const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
        password.setAttribute('type', type);
        this.innerHTML = type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
    });
    
    // Auto-focus on login field
    document.getElementById('login').focus();
    
    // Form validation
    const form = document.getElementById('loginForm');
    form.addEventListener('submit', function(e) {
        if (!form.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        form.classList.add('was-validated');
    });
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
