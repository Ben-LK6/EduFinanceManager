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
    die("Erreur: " . $e->getMessage());
}

if (!$etablissement) {
    header('Location: index.php');
    exit;
}

// Initialiser les variables
$stats_globales = [
    'total_classes' => 0,
    'total_eleves' => 0, 
    'total_paiements' => 0,
    'total_montant' => 0,
    'total_frais' => 0
];
$stats_classes = [];
$stats_statuts = [];
$total_eleves = 0;

// Récupérer les statistiques globales
try {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT c.id) as total_classes,
            COUNT(DISTINCT el.id) as total_eleves,
            COUNT(DISTINCT p.id) as total_paiements,
            COALESCE(SUM(p.montant_paye), 0) as total_montant
        FROM classes c
        LEFT JOIN eleves el ON c.id = el.classe_id
        LEFT JOIN paiements p ON el.id = p.eleve_id
        WHERE c.etablissement_id = ?
    ");
    $stmt->execute([$etablissement_id]);
    $stats_globales = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_eleves = $stats_globales['total_eleves'];
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Erreur stats globales: " . $e->getMessage() . "</div>";
}

// Statistiques par classe
try {
    $stmt = $pdo->prepare("
        SELECT 
            c.id as classe_id,
            c.nom as classe_nom,
            c.frais_scolaires,
            COUNT(el.id) as nb_eleves,
            COALESCE(SUM(p.montant_paye), 0) as total_paye
        FROM classes c
        LEFT JOIN eleves el ON c.id = el.classe_id
        LEFT JOIN paiements p ON el.id = p.eleve_id
        WHERE c.etablissement_id = ?
        GROUP BY c.id, c.nom, c.frais_scolaires
        ORDER BY c.nom
    ");
    $stmt->execute([$etablissement_id]);
    $stats_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculer le taux de paiement pour chaque classe
    foreach ($stats_classes as &$classe) {
        $frais_totaux = $classe['frais_scolaires'] * $classe['nb_eleves'];
        if ($frais_totaux > 0) {
            $classe['taux_paiement'] = ($classe['total_paye'] / $frais_totaux) * 100;
        } else {
            $classe['taux_paiement'] = 0;
        }
    }
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Erreur stats classes: " . $e->getMessage() . "</div>";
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
                <h1 class="h3">📈 Tableaux de Bord</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Accueil</a></li>
                        <li class="breadcrumb-item"><a href="dashboard.php?etablissement=<?= $etablissement_id ?>"><?= htmlspecialchars($etablissement['nom']) ?></a></li>
                        <li class="breadcrumb-item active">Statistiques</li>
                    </ol>
                </nav>
            </div>
            <div class="badge bg-<?= $etablissement['couleur'] ?> fs-6 p-3">
                📊 Statistiques
            </div>
        </div>

        <!-- Messages d'information -->
        <?php if ($stats_globales['total_eleves'] == 0): ?>
        <div class="alert alert-info">
            <h4>📋 Aucune donnée disponible</h4>
            <p>Il n'y a pas encore d'élèves ou de paiements enregistrés dans cet établissement.</p>
            <div class="mt-3">
                <a href="ajouter_eleve.php?etablissement=<?= $etablissement_id ?>" class="btn btn-success">
                    ➕ Ajouter le premier élève
                </a>
                <a href="classes.php?etablissement=<?= $etablissement_id ?>" class="btn btn-primary">
                    🏫 Voir les classes
                </a>
            </div>
        </div>
        <?php else: ?>

        <!-- Cartes de statistiques globales -->
        <div class="row">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-primary shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                    Classes</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $stats_globales['total_classes'] ?></div>
                            </div>
                            <div class="col-auto">
                                <div style="font-size: 2rem;">🏫</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-success shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                    Élèves</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $stats_globales['total_eleves'] ?></div>
                            </div>
                            <div class="col-auto">
                                <div style="font-size: 2rem;">👨‍🎓</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-info shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                    Paiements</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $stats_globales['total_paiements'] ?></div>
                            </div>
                            <div class="col-auto">
                                <div style="font-size: 2rem;">💳</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-warning shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                    Montant Collecté</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($stats_globales['total_montant'], 0, ',', ' ') ?> FCFA</div>
                            </div>
                            <div class="col-auto">
                                <div style="font-size: 2rem;">💰</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistiques par classe -->
        <div class="row">
            <div class="col-12">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">📊 Statistiques par Classe</h6>
                    </div>
                    <div class="card-body">
                        <?php if (count($stats_classes) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Classe</th>
                                        <th>Élèves</th>
                                        <th>Frais Annuels</th>
                                        <th>Montant Collecté</th>
                                        <th>Taux de Paiement</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($stats_classes as $classe): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($classe['classe_nom']) ?></strong></td>
                                        <td><?= $classe['nb_eleves'] ?></td>
                                        <td><?= number_format($classe['frais_scolaires'], 0, ',', ' ') ?> FCFA</td>
                                        <td class="text-success fw-bold"><?= number_format($classe['total_paye'], 0, ',', ' ') ?> FCFA</td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar 
                                                    <?= $classe['taux_paiement'] >= 100 ? 'bg-success' : 
                                                       ($classe['taux_paiement'] > 0 ? 'bg-warning' : 'bg-danger') ?>" 
                                                    style="width: <?= min($classe['taux_paiement'], 100) ?>%;">
                                                    <?= number_format($classe['taux_paiement'], 1) ?>%
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <a href="classe_detail.php?classe_id=<?= $classe['classe_id'] ?>&etablissement=<?= $etablissement_id ?>" 
                                               class="btn btn-primary btn-sm">
                                                👀 Voir
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4">
                            <p class="text-muted">Aucune classe trouvée dans cet établissement.</p>
                            <a href="classes.php?etablissement=<?= $etablissement_id ?>" class="btn btn-primary">
                                🏫 Gérer les classes
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions rapides -->
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h6 class="mb-0">🎯 Actions Rapides</h6>
                    </div>
                    <div class="card-body text-center">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <a href="recherche_eleves.php?etablissement=<?= $etablissement_id ?>&statut_paiement=impaye" 
                                   class="btn btn-danger w-100">
                                    🔴 Voir Impayés
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="recherche_eleves.php?etablissement=<?= $etablissement_id ?>&statut_paiement=en_cours" 
                                   class="btn btn-warning w-100">
                                    🟡 Voir En Cours
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="classes.php?etablissement=<?= $etablissement_id ?>" 
                                   class="btn btn-primary w-100">
                                    🏫 Toutes les Classes
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="recherche_eleves.php?etablissement=<?= $etablissement_id ?>" 
                                   class="btn btn-info w-100">
                                    🔍 Recherche
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>  pro