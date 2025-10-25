<?php
include 'includes/config.php';
include 'includes/header.php';

// Vérifier les paramètres
$classe_id = $_GET['classe_id'] ?? null;
$etablissement_id = $_GET['etablissement'] ?? null;

if (!$etablissement_id) {
    header('Location: index.php');
    exit;
}

// Récupérer les infos de l'établissement
$stmt = $pdo->prepare("SELECT * FROM etablissements WHERE id = ?");
$stmt->execute([$etablissement_id]);
$etablissement = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$etablissement) {
    header('Location: index.php');
    exit;
}

// Récupérer les classes de cet établissement
$stmt = $pdo->prepare("SELECT * FROM classes WHERE etablissement_id = ? ORDER BY nom");
$stmt->execute([$etablissement_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Traitement du formulaire
if ($_POST) {
    try {
        $nom = trim($_POST['nom']);
        $prenom = trim($_POST['prenom']);
        $date_naissance = $_POST['date_naissance'];
        $tel_parent = trim($_POST['tel_parent']);
        $classe_id = $_POST['classe_id'];

        // Validation
        if (empty($nom) || empty($prenom) || empty($classe_id)) {
            throw new Exception("Tous les champs obligatoires doivent être remplis");
        }

        // Insertion
        $stmt = $pdo->prepare("INSERT INTO eleves (classe_id, nom, prenom, date_naissance, tel_parent) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$classe_id, $nom, $prenom, $date_naissance, $tel_parent]);

        // Redirection si succès
        header("Location: classe_detail.php?classe_id=" . $classe_id . "&etablissement=" . $etablissement_id . "&success=1");
        exit;

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<style>
.main-content {
    background: #f8fafc;
    min-height: 100vh;
    padding: 2rem 0;
}
.page-header {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 2px 20px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}
.form-container {
    max-width: 800px;
    margin: 0 auto;
}
.form-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 25px rgba(0,0,0,0.1);
    border: 1px solid #f1f5f9;
    overflow: hidden;
}
.form-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 2rem;
    color: white;
    text-align: center;
}
.form-body {
    padding: 3rem;
}
.form-section {
    margin-bottom: 2.5rem;
}
.section-title {
    font-size: 1.1rem;
    font-weight: 600;
    color: #1e293b;
    margin-bottom: 1.5rem;
    padding-bottom: 0.75rem;
    border-bottom: 2px solid #f1f5f9;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.form-group {
    margin-bottom: 1.5rem;
}
.form-label {
    font-weight: 600;
    color: #374151;
    margin-bottom: 0.75rem;
    font-size: 0.95rem;
    display: block;
}
.form-control, .form-select {
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    padding: 1rem;
    font-size: 1rem;
    transition: all 0.3s ease;
    background: #ffffff;
}
.form-control:focus, .form-select:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    background: #ffffff;
}
.form-control::placeholder {
    color: #9ca3af;
}
.required-field::after {
    content: " *";
    color: #ef4444;
}
.btn-submit {
    background: linear-gradient(135deg, #10b981 0%, #047857 100%);
    border: none;
    border-radius: 10px;
    padding: 1rem 2.5rem;
    font-weight: 600;
    font-size: 1rem;
    transition: all 0.3s ease;
    color: white;
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
}
.btn-submit:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4);
    color: white;
}
.btn-cancel {
    border: 2px solid #6b7280;
    border-radius: 10px;
    padding: 1rem 2rem;
    font-weight: 500;
    font-size: 1rem;
    transition: all 0.3s ease;
    color: #6b7280;
    background: transparent;
}
.btn-cancel:hover {
    background: #6b7280;
    color: white;
    transform: translateY(-1px);
}
.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 1rem;
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 2px solid #f1f5f9;
}
.info-card {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 2px 15px rgba(0,0,0,0.06);
    border: 1px solid #e2e8f0;
    text-align: center;
    margin-top: 2rem;
}
.alert {
    border-radius: 12px;
    border: none;
    font-weight: 500;
    padding: 1.25rem 1.5rem;
    margin-bottom: 2rem;
}
.form-text {
    font-size: 0.85rem;
    color: #6b7280;
    margin-top: 0.5rem;
    font-style: italic;
}
</style>

<!-- Sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Contenu principal -->
<div class="col-md-9 col-lg-10 ms-auto main-content">
    <div class="container-fluid">
        <!-- En-tête -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <a href="<?= $classe_id ? 'classe_detail.php?classe_id=' . $classe_id . '&etablissement=' . $etablissement_id : 'classes.php?etablissement=' . $etablissement_id ?>" 
                       class="btn btn-cancel btn-sm mb-3">
                        ← Retour
                    </a>
                    <h1 class="h3 mb-2 text-dark fw-bold">Ajouter un nouvel élève</h1>
                    <p class="text-muted mb-0"><?= htmlspecialchars($etablissement['nom']) ?></p>
                </div>
                <div class="text-end">
                    <div class="badge bg-<?= $etablissement['couleur'] ?> text-white px-3 py-2 fw-medium fs-6">
                        <?= $etablissement['type'] == 'complexe' ? '🏫 Complexe Scolaire' : '🎓 Collège' ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Messages d'alerte -->
        <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-triangle me-3 fs-5"></i>
                <div class="flex-grow-1">
                    <strong>Erreur :</strong> <?= $error ?>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
        <?php endif; ?>

        <!-- Formulaire professionnel -->
        <div class="form-container">
            <div class="form-card">
                <div class="form-header">
                    <h4 class="mb-0 fw-bold">👨‍🎓 Nouvel Élève</h4>
                    <p class="mb-0 mt-2 opacity-90">Renseignez les informations de l'élève</p>
                </div>
                
                <div class="form-body">
                    <form method="POST" id="eleveForm">
                        <!-- Section Informations personnelles -->
                        <div class="form-section">
                            <h5 class="section-title">
                                <i class="fas fa-user-circle"></i>
                                Informations Personnelles
                            </h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="nom" class="form-label required-field">Nom de l'élève</label>
                                        <input type="text" class="form-control" id="nom" name="nom" required 
                                               value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" 
                                               placeholder="Saisissez le nom de famille">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="prenom" class="form-label required-field">Prénom de l'élève</label>
                                        <input type="text" class="form-control" id="prenom" name="prenom" required
                                               value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>"
                                               placeholder="Saisissez le prénom">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="date_naissance" class="form-label">Date de naissance</label>
                                        <input type="date" class="form-control" id="date_naissance" name="date_naissance"
                                               value="<?= htmlspecialchars($_POST['date_naissance'] ?? '') ?>">
                                        <div class="form-text">Format : JJ/MM/AAAA</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="tel_parent" class="form-label">Contact du responsable</label>
                                        <input type="tel" class="form-control" id="tel_parent" name="tel_parent"
                                               value="<?= htmlspecialchars($_POST['tel_parent'] ?? '') ?>" 
                                               placeholder="+225 00 00 00 00 00">
                                        <div class="form-text">Numéro du parent ou tuteur</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section Scolarité -->
                        <div class="form-section">
                            <h5 class="section-title">
                                <i class="fas fa-graduation-cap"></i>
                                Information Scolaire
                            </h5>
                            <div class="form-group">
                                <label for="classe_id" class="form-label required-field">Classe d'affectation</label>
                                <select class="form-select" id="classe_id" name="classe_id" required>
                                    <option value="">Sélectionnez une classe...</option>
                                    <?php foreach($classes as $classe): ?>
                                    <option value="<?= $classe['id'] ?>" 
                                        <?= (isset($_POST['classe_id']) && $_POST['classe_id'] == $classe['id']) || $classe_id == $classe['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($classe['nom']) ?> 
                                        - Frais : <?= number_format($classe['frais_scolaires'], 0, ',', ' ') ?> FCFA
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">Les frais scolaires sont indiqués pour chaque classe</div>
                            </div>
                        </div>

                        <!-- Actions du formulaire -->
                        <div class="form-actions">
                            <a href="<?= $classe_id ? 'classe_detail.php?classe_id=' . $classe_id . '&etablissement=' . $etablissement_id : 'classes.php?etablissement=' . $etablissement_id ?>" 
                               class="btn btn-cancel">
                                Annuler
                            </a>
                            <button type="submit" class="btn btn-submit">
                                <i class="fas fa-user-plus me-2"></i>
                                Enregistrer l'élève
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Info établissement -->
        <div class="info-card">
      
            <p class="text-muted mb-0">
                <?= $etablissement['type'] == 'complexe' ? 'Complexe Scolaire' : 'Collège' ?> • 

            </p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>