<?php
// Active l'affichage des erreurs
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'includes/config.php';
include 'includes/header.php';

// Vérifier si un établissement est sélectionné
$etablissement_id = $_GET['etablissement'] ?? null;

if (!$etablissement_id) {
    header('Location: index.php');
    exit;
}

// Récupérer les infos de l'établissement
try {
    $stmt = $pdo->prepare("SELECT * FROM etablissements WHERE id = ?");
    $stmt->execute([$etablissement_id]);
    $etablissement = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die("Erreur établissement: " . $e->getMessage());
}

if (!$etablissement) {
    header('Location: index.php');
    exit;
}

// Initialiser les variables
$success = null;
$error = null;

// Gestion des établissements (renommer, changer couleur)
if (isset($_POST['modifier_etablissement'])) {
    try {
        $nouveau_nom = $_POST['nom_etablissement'];
        $nouvelle_couleur = $_POST['couleur_etablissement'];
        
        $stmt = $pdo->prepare("UPDATE etablissements SET nom = ?, couleur = ? WHERE id = ?");
        $stmt->execute([$nouveau_nom, $nouvelle_couleur, $etablissement_id]);
        $success = "Établissement modifié avec succès !";
        
        // Recharger les données
        $stmt = $pdo->prepare("SELECT * FROM etablissements WHERE id = ?");
        $stmt->execute([$etablissement_id]);
        $etablissement = $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        $error = "Erreur modification établissement: " . $e->getMessage();
    }
}

// Ajouter une nouvelle classe
if (isset($_POST['ajouter_classe'])) {
    try {
        $nom_classe = $_POST['nom_classe'];
        $frais_classe = $_POST['frais_classe'];
        $couleur_classe = $_POST['couleur_classe'];
        
        $stmt = $pdo->prepare("INSERT INTO classes (etablissement_id, nom, frais_scolaires, couleur_classe) VALUES (?, ?, ?, ?)");
        $stmt->execute([$etablissement_id, $nom_classe, $frais_classe, $couleur_classe]);
        $success = "Classe ajoutée avec succès !";
        
    } catch (Exception $e) {
        $error = "Erreur ajout classe: " . $e->getMessage();
    }
}

// Modifier une classe
if (isset($_POST['modifier_classe'])) {
    try {
        $classe_id = $_POST['classe_id'];
        $nom_classe = $_POST['nom_classe'];
        $frais_classe = $_POST['frais_classe'];
        $couleur_classe = $_POST['couleur_classe'];
        
        $stmt = $pdo->prepare("UPDATE classes SET nom = ?, frais_scolaires = ?, couleur_classe = ? WHERE id = ?");
        $stmt->execute([$nom_classe, $frais_classe, $couleur_classe, $classe_id]);
        $success = "Classe modifiée avec succès !";
        
    } catch (Exception $e) {
        $error = "Erreur modification classe: " . $e->getMessage();
    }
}

// Supprimer une classe (seulement si vide)
if (isset($_GET['supprimer_classe'])) {
    try {
        $classe_id = $_GET['supprimer_classe'];
        
        // Vérifier si la classe a des élèves
        $stmt = $pdo->prepare("SELECT COUNT(*) as nb_eleves FROM eleves WHERE classe_id = ?");
        $stmt->execute([$classe_id]);
        $classe = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($classe['nb_eleves'] == 0) {
            $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ?");
            $stmt->execute([$classe_id]);
            $success = "Classe supprimée avec succès !";
        } else {
            $error = "Impossible de supprimer : cette classe contient des élèves !";
        }
        
    } catch (Exception $e) {
        $error = "Erreur suppression classe: " . $e->getMessage();
    }
}

// Récupérer les classes de l'établissement
try {
    $stmt = $pdo->prepare("SELECT * FROM classes WHERE etablissement_id = ? ORDER BY nom");
    $stmt->execute([$etablissement_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Erreur chargement classes: " . $e->getMessage();
    $classes = [];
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
                <h1 class="h3">⚙️ Paramètres & Configuration</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                        <li class="breadcrumb-item"><a href="dashboard.php?etablissement=<?= $etablissement_id ?>"><?= htmlspecialchars($etablissement['nom']) ?></a></li>
                        <li class="breadcrumb-item active">Paramètres</li>
                    </ol>
                </nav>
            </div>
            <div class="badge bg-<?= $etablissement['couleur'] ?> fs-6 p-3">
                ⚙️ Configuration
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($success)): ?>
        <div class="alert alert-success">✅ <?= $success ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
        <div class="alert alert-danger">❌ <?= $error ?></div>
        <?php endif; ?>

        <!-- Section 1: Configuration de l'établissement -->
        <div class="card shadow mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">🏫 Configuration de l'Établissement</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Nom de l'établissement</label>
                                <input type="text" class="form-control" name="nom_etablissement" 
                                       value="<?= htmlspecialchars($etablissement['nom']) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Couleur thématique</label>
                                <select class="form-select" name="couleur_etablissement">
                                    <option value="primary" <?= $etablissement['couleur'] == 'primary' ? 'selected' : '' ?>>Bleu</option>
                                    <option value="success" <?= $etablissement['couleur'] == 'success' ? 'selected' : '' ?>>Vert</option>
                                    <option value="warning" <?= $etablissement['couleur'] == 'warning' ? 'selected' : '' ?>>Orange</option>
                                    <option value="danger" <?= $etablissement['couleur'] == 'danger' ? 'selected' : '' ?>>Rouge</option>
                                    <option value="info" <?= $etablissement['couleur'] == 'info' ? 'selected' : '' ?>>Cyan</option>
                                    <option value="dark" <?= $etablissement['couleur'] == 'dark' ? 'selected' : '' ?>>Noir</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <button type="submit" name="modifier_etablissement" class="btn btn-primary">
                        💾 Enregistrer les modifications
                    </button>
                </form>
            </div>
        </div>

        <!-- Section 2: Gestion des classes -->
        <div class="card shadow mb-4">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">📚 Gestion des Classes</h5>
                <span class="badge bg-light text-dark"><?= count($classes) ?> classe(s)</span>
            </div>
            <div class="card-body">
                <!-- Formulaire d'ajout de classe -->
                <div class="mb-4">
                    <h6>➕ Ajouter une nouvelle classe</h6>
                    <form method="POST" class="row g-3">
                        <div class="col-md-4">
                            <input type="text" class="form-control" name="nom_classe" 
                                   placeholder="Nom de la classe (ex: CI, 6ème A)" required>
                        </div>
                        <div class="col-md-3">
                            <input type="number" class="form-control" name="frais_classe" 
                                   placeholder="Frais scolaires" min="0" step="1000" required>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="couleur_classe">
                                <option value="primary">Bleu</option>
                                <option value="success">Vert</option>
                                <option value="warning">Orange</option>
                                <option value="danger">Rouge</option>
                                <option value="info">Cyan</option>
                                <option value="dark">Noir</option>
                                <option value="secondary">Gris</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" name="ajouter_classe" class="btn btn-success w-100">
                                ➕ Ajouter
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Liste des classes existantes -->
                <h6>📋 Classes existantes</h6>
                <?php if (count($classes) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Classe</th>
                                <th>Frais Scolaires</th>
                                <th>Couleur</th>
                                <th>Nombre d'élèves</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($classes as $classe): 
                                // Compter les élèves de cette classe
                                try {
                                    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM eleves WHERE classe_id = ?");
                                    $stmt->execute([$classe['id']]);
                                    $nb_eleves = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
                                } catch (Exception $e) {
                                    $nb_eleves = 0;
                                }
                            ?>
                            <tr>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="classe_id" value="<?= $classe['id'] ?>">
                                        <input type="text" class="form-control form-control-sm d-inline" 
                                               name="nom_classe" value="<?= htmlspecialchars($classe['nom']) ?>" 
                                               style="width: 120px;" required>
                                </td>
                                <td>
                                        <input type="number" class="form-control form-control-sm d-inline" 
                                               name="frais_classe" value="<?= $classe['frais_scolaires'] ?>" 
                                               min="0" step="1000" style="width: 120px;" required>
                                </td>
                                <td>
                                        <select class="form-select form-select-sm d-inline" name="couleur_classe" style="width: 120px;">
                                            <option value="primary" <?= $classe['couleur_classe'] == 'primary' ? 'selected' : '' ?>>Bleu</option>
                                            <option value="success" <?= $classe['couleur_classe'] == 'success' ? 'selected' : '' ?>>Vert</option>
                                            <option value="warning" <?= $classe['couleur_classe'] == 'warning' ? 'selected' : '' ?>>Orange</option>
                                            <option value="danger" <?= $classe['couleur_classe'] == 'danger' ? 'selected' : '' ?>>Rouge</option>
                                            <option value="info" <?= $classe['couleur_classe'] == 'info' ? 'selected' : '' ?>>Cyan</option>
                                            <option value="dark" <?= $classe['couleur_classe'] == 'dark' ? 'selected' : '' ?>>Noir</option>
                                            <option value="secondary" <?= $classe['couleur_classe'] == 'secondary' ? 'selected' : '' ?>>Gris</option>
                                        </select>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $classe['couleur_classe'] ?>">
                                        <?= $nb_eleves ?> élève(s)
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button type="submit" name="modifier_classe" class="btn btn-warning" title="Modifier">
                                            ✏️
                                        </button>
                                        </form>
                                        <?php if ($nb_eleves == 0): ?>
                                        <a href="parametres.php?etablissement=<?= $etablissement_id ?>&supprimer_classe=<?= $classe['id'] ?>" 
                                           class="btn btn-danger" title="Supprimer"
                                           onclick="return confirm('Supprimer définitivement cette classe ?')">
                                            🗑️
                                        </a>
                                        <?php else: ?>
                                        <button class="btn btn-secondary" title="Impossible de supprimer (contient des élèves)" disabled>
                                            🚫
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
                <div class="text-center py-4">
                    <p class="text-muted">Aucune classe configurée pour le moment.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Section 3: Actions administratives -->
        <div class="card shadow">
            <div class="card-header bg-warning">
                <h5 class="mb-0">🔧 Actions Administratives</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-4 mb-3">
                        <a href="statistiques.php?etablissement=<?= $etablissement_id ?>" class="btn btn-info w-100">
                            📈 Voir les statistiques
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="recherche_eleves.php?etablissement=<?= $etablissement_id ?>" class="btn btn-primary w-100">
                            👨‍🎓 Gérer les élèves
                        </a>
                    </div>
                    <div class="col-md-4 mb-3">
                        <a href="dashboard.php?etablissement=<?= $etablissement_id ?>" class="btn btn-success w-100">
                            🏠 Retour au tableau de bord
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>