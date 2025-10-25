<?php
include 'includes/config.php';
include 'includes/header.php';

// Vérifier les paramètres
$eleve_id = $_GET['eleve_id'] ?? null;
$etablissement_id = $_GET['etablissement'] ?? null;

if (!$eleve_id || !$etablissement_id) {
    header('Location: index.php');
    exit;
}

// Récupérer les infos de l'élève
$stmt = $pdo->prepare("
    SELECT 
        el.*, 
        c.nom as classe_nom,
        c.etablissement_id,
        e.nom as etablissement_nom, 
        e.couleur
    FROM eleves el
    JOIN classes c ON el.classe_id = c.id
    JOIN etablissements e ON c.etablissement_id = e.id
    WHERE el.id = ? AND e.id = ?
");
$stmt->execute([$eleve_id, $etablissement_id]);
$eleve = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$eleve) {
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
        $nom = $_POST['nom'];
        $prenom = $_POST['prenom'];
        $date_naissance = $_POST['date_naissance'];
        $tel_parent = $_POST['tel_parent'];
        $classe_id = $_POST['classe_id'];

        // Validation
        if (empty($nom) || empty($prenom) || empty($classe_id)) {
            throw new Exception("Tous les champs obligatoires doivent être remplis");
        }

        // Mise à jour
        $stmt = $pdo->prepare("UPDATE eleves SET nom = ?, prenom = ?, date_naissance = ?, tel_parent = ?, classe_id = ? WHERE id = ?");
        $stmt->execute([$nom, $prenom, $date_naissance, $tel_parent, $classe_id, $eleve_id]);

        $success = "Élève modifié avec succès !";
        
        // Recharger les données
        $stmt = $pdo->prepare("
            SELECT 
                el.*, 
                c.nom as classe_nom,
                e.nom as etablissement_nom, 
                e.couleur
            FROM eleves el
            JOIN classes c ON el.classe_id = c.id
            JOIN etablissements e ON c.etablissement_id = e.id
            WHERE el.id = ? AND e.id = ?
        ");
        $stmt->execute([$eleve_id, $etablissement_id]);
        $eleve = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!-- Sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Contenu principal -->
<div class="col-md-9 col-lg-10 ms-auto main-content">
    <div class="container-fluid py-4">
        <!-- En-tête -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3">✏️ Modifier un Élève</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                        <li class="breadcrumb-item"><a href="dashboard.php?etablissement=<?= $etablissement_id ?>"><?= htmlspecialchars($eleve['etablissement_nom']) ?></a></li>
                        <li class="breadcrumb-item"><a href="classes.php?etablissement=<?= $etablissement_id ?>">Classes</a></li>
                        <li class="breadcrumb-item"><a href="classe_detail.php?classe_id=<?= $eleve['classe_id'] ?>&etablissement=<?= $etablissement_id ?>"><?= htmlspecialchars($eleve['classe_nom']) ?></a></li>
                        <li class="breadcrumb-item active">Modifier</li>
                    </ol>
                </nav>
            </div>
            <div class="badge bg-<?= $eleve['couleur'] ?> fs-6 p-3">
                Modification
            </div>
        </div>

        <!-- Messages d'alerte -->
        <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            ❌ <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            ✅ <?= $success ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Formulaire -->
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-warning text-white">
                        <h5 class="mb-0">✏️ Modification de l'Élève</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="nom" class="form-label">Nom <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="nom" name="nom" required 
                                           value="<?= htmlspecialchars($eleve['nom']) ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="prenom" class="form-label">Prénom <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="prenom" name="prenom" required
                                           value="<?= htmlspecialchars($eleve['prenom']) ?>">
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="date_naissance" class="form-label">Date de Naissance</label>
                                    <input type="date" class="form-control" id="date_naissance" name="date_naissance"
                                           value="<?= $eleve['date_naissance'] ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="tel_parent" class="form-label">Téléphone du Parent</label>
                                    <input type="tel" class="form-control" id="tel_parent" name="tel_parent"
                                           value="<?= htmlspecialchars($eleve['tel_parent']) ?>" 
                                           placeholder="+225 07 12 34 56 78">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="classe_id" class="form-label">Classe <span class="text-danger">*</span></label>
                                <select class="form-select" id="classe_id" name="classe_id" required>
                                    <option value="">Sélectionnez une classe</option>
                                    <?php foreach($classes as $classe): ?>
                                    <option value="<?= $classe['id'] ?>" 
                                        <?= $eleve['classe_id'] == $classe['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($classe['nom']) ?> 
                                        - <?= number_format($classe['frais_scolaires'], 0, ',', ' ') ?> FCFA
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="classe_detail.php?classe_id=<?= $eleve['classe_id'] ?>&etablissement=<?= $etablissement_id ?>" 
                                   class="btn btn-secondary me-md-2">
                                    ⬅️ Annuler
                                </a>
                                <button type="submit" class="btn btn-warning">
                                    ✏️ Modifier l'Élève
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Informations supplémentaires -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h6>📊 Informations complémentaires</h6>
                        <div class="row">
                            <div class="col-md-4">
                                <small class="text-muted">Date d'inscription:</small><br>
                                <strong><?= date('d/m/Y', strtotime($eleve['created_at'])) ?></strong>
                            </div>
                            <div class="col-md-4">
                                <small class="text-muted">Dernière modification:</small><br>
                                <strong><?= date('d/m/Y à H:i') ?></strong>
                            </div>
                            <div class="col-md-4 text-end">
                                <a href="supprimer_eleve.php?eleve_id=<?= $eleve_id ?>&etablissement=<?= $etablissement_id ?>" 
                                   class="btn btn-outline-danger btn-sm"
                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet élève ? Cette action est irréversible.')">
                                    🗑️ Supprimer cet élève
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>