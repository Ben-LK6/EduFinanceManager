<?php
session_start();
include 'includes/config.php';

if (isset($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_POST) {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Veuillez remplir tous les champs';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                header('Location: index.php');
                exit;
            } else {
                $error = 'Identifiant ou mot de passe incorrect';
            }
        } catch (Exception $e) {
            $error = 'Erreur de connexion à la base de données';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — EduFinance Manager</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/login.css" rel="stylesheet">
</head>
<body>

    <div class="login-page">
        <div class="login-wrapper">
            
            <!-- Panel Gauche : Visual & Branding (Desktop) -->
            <div class="hero-section">
                <div class="hero-bg-glow"></div>
                <div class="hero-grid-pattern"></div>

                <!-- Top Brand -->
                <div class="hero-brand">
                    <div class="brand-logo-box">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div class="brand-meta">
                        <span class="brand-name">EduFinance Manager</span>
                        <span class="brand-sub">Établissements AKWAABA · Bénin</span>
                    </div>
                </div>

                <!-- Main Content -->
                <div class="hero-body">
                    <h1 class="hero-title">
                        Gestion Scolaire &amp; <span class="gradient-text">Comptabilité Unifiée</span>
                    </h1>
                    <p class="hero-subtitle">
                        Pilotez en temps réel le recouvrement, les inscriptions et la génération de quittances pour le Complexe Scolaire et le Collège.
                    </p>

                    <!-- Institutional Feature Cards (No fake numbers/amounts) -->
                    <div class="hero-features-list">
                        
                        <div class="feature-card-item">
                            <div class="feature-item-icon icon-blue">
                                <i class="fas fa-school"></i>
                            </div>
                            <div class="feature-item-content">
                                <h3>Multi-Établissements AKWAABA</h3>
                                <p>Gestion centralisée du Complexe Scolaire (CI-CM2) et du Collège Privé (6ème-3ème).</p>
                            </div>
                        </div>

                        <div class="feature-card-item">
                            <div class="feature-item-icon icon-emerald">
                                <i class="fas fa-wallet"></i>
                            </div>
                            <div class="feature-item-content">
                                <h3>Suivi des Paiements &amp; Recouvrement</h3>
                                <p>Contrôle des tranches de scolarité, statuts des règlements et historiques élèves.</p>
                            </div>
                        </div>

                        <div class="feature-card-item">
                            <div class="feature-item-icon icon-indigo">
                                <i class="fas fa-file-invoice"></i>
                            </div>
                            <div class="feature-item-content">
                                <h3>Quittances &amp; Récépissés Instantanés</h3>
                                <p>Génération automatique et impression immédiate des quittances officielles.</p>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Bottom Pills -->
                <div class="hero-footer-pills">
                    <div class="pill-item">
                        <i class="fas fa-school"></i> 2 Établissements
                    </div>
                    <div class="pill-item">
                        <i class="fas fa-file-invoice-dollar"></i> Quittances PDF
                    </div>
                    <div class="pill-item">
                        <i class="fas fa-shield-halved"></i> Accès Sécurisé
                    </div>
                </div>
            </div>

            <!-- Panel Droit : Formulaire de Connexion -->
            <div class="form-section">
                <div class="form-box">

                    <!-- Mobile Brand Header -->
                    <div class="mobile-logo-header">
                        <div class="brand-logo-box">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <h2>EduFinance Manager</h2>
                        <span>Établissements AKWAABA</span>
                    </div>

                    <!-- Header -->
                    <div class="form-head">
                        <div class="secure-badge">
                            <i class="fas fa-lock"></i> Espace Administrateur
                        </div>
                        <h2>Bon retour 👋</h2>
                        <p>Connectez-vous pour accéder au tableau de bord</p>
                    </div>

                    <!-- Erreur PHP -->
                    <?php if ($error): ?>
                    <div class="alert-box">
                        <i class="fas fa-circle-exclamation"></i>
                        <span><?= htmlspecialchars($error) ?></span>
                    </div>
                    <?php endif; ?>

                    <!-- Formulaire -->
                    <form method="POST" action="login.php" autocomplete="off" class="auth-form">

                        <!-- Nom d'utilisateur -->
                        <div class="form-field">
                            <label for="username">Nom d'utilisateur</label>
                            <div class="field-input-group">
                                <i class="fas fa-user field-icon"></i>
                                <input
                                    type="text"
                                    id="username"
                                    name="username"
                                    class="form-control"
                                    value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                                    placeholder="Ex: admin"
                                    autofocus
                                    required>
                            </div>
                        </div>

                        <!-- Mot de passe -->
                        <div class="form-field">
                            <div class="field-label-row">
                                <label for="password">Mot de passe</label>
                                <a href="#" class="forgot-pwd" onclick="alert('Veuillez contacter l\'administrateur réseau AKWAABA pour réinitialiser vos accès.'); return false;">Oublié ?</a>
                            </div>
                            <div class="field-input-group">
                                <i class="fas fa-lock field-icon"></i>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-control"
                                    placeholder="••••••••"
                                    required>
                                <button type="button" class="pwd-toggle-btn" id="togglePwd" aria-label="Afficher le mot de passe">
                                    <i class="fas fa-eye" id="eyeIcon"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Options -->
                        <div class="form-remember">
                            <label class="custom-checkbox">
                                <input type="checkbox" name="remember" id="remember" checked>
                                <span class="check-box"><i class="fas fa-check"></i></span>
                                <span class="check-label">Se souvenir de moi</span>
                            </label>
                        </div>

                        <!-- Bouton -->
                        <button type="submit" class="btn-primary-login">
                            <span>Se connecter</span>
                            <i class="fas fa-arrow-right icon-arrow"></i>
                        </button>

                    </form>

                    <!-- Footer note -->
                    <div class="form-footer-info">
                        <i class="fas fa-shield-cat"></i>
                        <span>AKWAABA © <?= date('Y') ?> · Connexion Sécurisée</span>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <script src="js/login.js"></script>
</body>
</html>


