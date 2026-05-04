<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/upload_manager.php';

// Si déjà connecté, rediriger vers l'accueil
if (estConnecte()) {
    rediriger('/partagedecours_filiere/index.php', 'Vous êtes déjà connecté');
}

$pageTitle = 'Créer un compte - ENSIASD Share';
$hideHero = true;
require_once dirname(__DIR__) . '/includes/header.php';

// Traitement de l'inscription
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $erreur = '';
    
    // Validation
    if (empty($login)) {
        $erreur = 'Le login est obligatoire';
    } elseif (strlen($login) < 3) {
        $erreur = 'Le login doit contenir au moins 3 caractères';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $login)) {
        $erreur = 'Le login ne peut contenir que des lettres, chiffres et underscores';
    } elseif (empty($password)) {
        $erreur = 'Le mot de passe est obligatoire';
    } elseif (strlen($password) < 6) {
        $erreur = 'Le mot de passe doit contenir au moins 6 caractères';
    } elseif ($password !== $password_confirm) {
        $erreur = 'Les mots de passe ne correspondent pas';
    } else {
        try {
            $bdd = getBdd();
            
            // Vérifier si le login existe déjà
            $stmt = $bdd->prepare("SELECT id FROM users WHERE login = ?");
            $stmt->execute([$login]);
            
            if ($stmt->fetch()) {
                $erreur = 'Ce login est déjà utilisé';
            } else {
                // Créer le nouvel utilisateur
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $bdd->prepare("INSERT INTO users (login, password) VALUES (?, ?)");
                $result = $stmt->execute([$login, $password_hash]);
                
                if ($result) {
                    // Connecter automatiquement l'utilisateur
                    $_SESSION['utilisateur_id'] = $bdd->lastInsertId();
                    $_SESSION['utilisateur_login'] = $login;
                    
                    // Log de l'inscription
                    $uploadManager = new UploadManager();
                    $uploadManager->logUpload('SYSTEM', 'user_registration', true, "Nouvel utilisateur inscrit: $login");
                    
                    rediriger('/partagedecours_filiere/index.php', 'Compte créé avec succès ! Bienvenue sur ENSIASD Share');
                } else {
                    $erreur = 'Erreur lors de la création du compte';
                }
            }
        } catch (PDOException $e) {
            $erreur = 'Erreur de base de données';
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="modern-card">
            <div class="card-header-modern">
                <h4 class="mb-0">
                    <i class="bi bi-person-plus me-2"></i>
                    Créer un compte
                </h4>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($erreur)): ?>
                    <div class="alert alert-danger-modern mb-4">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($erreur); ?>
                    </div>
                <?php endif; ?>
                
                <form method="post" id="registerForm">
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
                                   placeholder="Choisissez un login"
                                   required
                                   pattern="[a-zA-Z0-9_]+"
                                   minlength="3">
                        </div>
                        <small class="text-muted">
                            Lettres, chiffres et underscores uniquement. Minimum 3 caractères.
                        </small>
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
                                   placeholder="Choisissez un mot de passe"
                                   required
                                   minlength="6">
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <small class="text-muted">
                            Minimum 6 caractères.
                        </small>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password_confirm" class="form-label-modern">
                            <i class="bi bi-lock-fill me-1"></i>
                            Confirmer le mot de passe
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-key-fill"></i>
                            </span>
                            <input type="password" 
                                   class="form-control form-control-modern" 
                                   id="password_confirm" 
                                   name="password_confirm" 
                                   placeholder="Confirmez votre mot de passe"
                                   required
                                   minlength="6">
                            <button class="btn btn-outline-secondary" type="button" id="togglePasswordConfirm">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="terms" required>
                            <label class="form-check-label" for="terms">
                                J'accepte les <a href="#" class="text-primary">conditions d'utilisation</a> 
                                et la <a href="#" class="text-primary">politique de confidentialité</a>
                            </label>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary-modern btn-lg">
                            <i class="bi bi-person-plus me-2"></i>
                            Créer mon compte
                        </button>
                    </div>
                </form>
                
                <div class="text-center mt-4">
                    <p class="mb-0">
                        Déjà un compte ? 
                        <a href="/partagedecours_filiere/pages/login.php" class="text-primary text-decoration-none">
                            <i class="bi bi-box-arrow-in-right me-1"></i>
                            Se connecter
                        </a>
                    </p>
                </div>
            </div>
        </div>
        
        <!-- Informations additionnelles -->
        <div class="mt-4 text-center">
            <div class="alert alert-info-modern">
                <h6 class="alert-heading">
                    <i class="bi bi-info-circle me-2"></i>
                    Pourquoi créer un compte ?
                </h6>
                <ul class="text-start mb-0">
                    <li>Accès illimité à tous les documents</li>
                    <li>Possibilité de déposer vos propres documents</li>
                    <li>Suivi de vos téléchargements</li>
                    <li>Participation à la communauté ENSIASD</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle password visibility
    const togglePassword = document.getElementById('togglePassword');
    const togglePasswordConfirm = document.getElementById('togglePasswordConfirm');
    const password = document.getElementById('password');
    const passwordConfirm = document.getElementById('password_confirm');
    
    togglePassword.addEventListener('click', function() {
        const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
        password.setAttribute('type', type);
        this.innerHTML = type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
    });
    
    togglePasswordConfirm.addEventListener('click', function() {
        const type = passwordConfirm.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordConfirm.setAttribute('type', type);
        this.innerHTML = type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
    });
    
    // Real-time password confirmation validation
    passwordConfirm.addEventListener('input', function() {
        if (this.value !== password.value) {
            this.setCustomValidity('Les mots de passe ne correspondent pas');
        } else {
            this.setCustomValidity('');
        }
    });
    
    // Form validation
    const form = document.getElementById('registerForm');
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
