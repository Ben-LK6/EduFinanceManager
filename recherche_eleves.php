<?php
include 'includes/config.php';
include 'includes/header.php';

// Vérifier l'établissement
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

// Récupérer les classes pour les filtres
$stmt = $pdo->prepare("SELECT * FROM classes WHERE etablissement_id = ? ORDER BY nom");
$stmt->execute([$etablissement_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Variables de recherche
$recherche = $_GET['recherche'] ?? '';
$classe_id = $_GET['classe_id'] ?? '';
$statut_paiement = $_GET['statut_paiement'] ?? '';

// Construction de la requête de recherche
$whereConditions = ["c.etablissement_id = ?"];
$params = [$etablissement_id];

if (!empty($recherche)) {
    $whereConditions[] = "(el.nom LIKE ? OR el.prenom LIKE ? OR el.tel_parent LIKE ?)";
    $params[] = "%$recherche%";
    $params[] = "%$recherche%";
    $params[] = "%$recherche%";
}

if (!empty($classe_id)) {
    $whereConditions[] = "el.classe_id = ?";
    $params[] = $classe_id;
}

// Requête pour récupérer les élèves
$sql = "
    SELECT 
        el.*,
        c.nom as classe_nom,
        c.frais_scolaires,
        c.couleur_classe,
        COALESCE(SUM(p.montant_paye), 0) as total_paye,
        (c.frais_scolaires - COALESCE(SUM(p.montant_paye), 0)) as reste_a_payer,
        (COALESCE(SUM(p.montant_paye), 0) / c.frais_scolaires) * 100 as pourcentage_paye
    FROM eleves el
    JOIN classes c ON el.classe_id = c.id
    LEFT JOIN paiements p ON el.id = p.eleve_id
    WHERE " . implode(" AND ", $whereConditions) . "
    GROUP BY el.id
    HAVING 1=1
";

// Filtre par statut de paiement
if (!empty($statut_paiement)) {
    if ($statut_paiement === 'paye') {
        $sql .= " AND (COALESCE(SUM(p.montant_paye), 0) / c.frais_scolaires) * 100 >= 100";
    } elseif ($statut_paiement === 'en_cours') {
        $sql .= " AND (COALESCE(SUM(p.montant_paye), 0) / c.frais_scolaires) * 100 > 0 
                  AND (COALESCE(SUM(p.montant_paye), 0) / c.frais_scolaires) * 100 < 100";
    } elseif ($statut_paiement === 'impaye') {
        $sql .= " AND (COALESCE(SUM(p.montant_paye), 0) = 0 OR (COALESCE(SUM(p.montant_paye), 0) / c.frais_scolaires) * 100 = 0)";
    }
}

$sql .= " ORDER BY el.nom, el.prenom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques de recherche
$total_eleves = count($eleves);
$total_payes = count(array_filter($eleves, fn($e) => $e['pourcentage_paye'] >= 100));
$total_en_cours = count(array_filter($eleves, fn($e) => $e['pourcentage_paye'] > 0 && $e['pourcentage_paye'] < 100));
$total_impayes = count(array_filter($eleves, fn($e) => $e['pourcentage_paye'] == 0));
?>

<style>
.main-content {
    background: #f8fafc;
    min-height: 100vh;
    padding: 1.5rem 0;
}
.page-header {
    background: white;
    border-radius: 8px;
    padding: 1.25rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}
.search-card {
    background: white;
    border-radius: 8px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1rem;
    margin-bottom: 1.5rem;
}
.stat-item {
    text-align: center;
    padding: 1rem;
    background: white;
    border-radius: 6px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}
.stat-value {
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 0.25rem;
    color: #1f2937;
}
.stat-label {
    color: #6b7280;
    font-size: 0.75rem;
    font-weight: 500;
}
.results-card {
    background: white;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
    overflow: hidden;
}
.table th {
    font-weight: 600;
    color: #374151;
    font-size: 0.8rem;
    padding: 0.75rem;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.table td {
    padding: 0.75rem;
    font-size: 0.85rem;
    vertical-align: middle;
    border-bottom: 1px solid #f1f5f9;
}
.form-control, .form-select {
    border: 1px solid #d1d5db;
    border-radius: 6px;
    padding: 0.6rem 0.75rem;
    font-size: 0.85rem;
}
.btn-primary {
    background: #2563eb;
    border: none;
    border-radius: 6px;
    padding: 0.6rem 1.25rem;
    font-weight: 500;
    font-size: 0.85rem;
}
.btn-outline-secondary {
    border: 1px solid #6b7280;
    border-radius: 6px;
    padding: 0.6rem 1.25rem;
    font-size: 0.85rem;
}
.badge {
    font-size: 0.75rem;
    padding: 0.35rem 0.65rem;
    font-weight: 500;
}
.btn-sm {
    padding: 0.4rem 0.6rem;
    font-size: 0.8rem;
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
                    <a href="dashboard.php?etablissement=<?= $etablissement_id ?>" class="btn btn-outline-secondary btn-sm mb-2">
                        ← Retour
                    </a>
                    <h1 class="h5 mb-1 fw-semibold text-dark">Recherche d'élèves</h1>
                    <p class="text-muted mb-0 small"><?= htmlspecialchars($etablissement['nom']) ?></p>
                </div>
                <div class="text-end">
                    <div class="badge bg-<?= $etablissement['couleur'] ?> text-white">
                        Recherche
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulaire de recherche -->
        <div class="search-card">
            <h6 class="fw-semibold text-dark mb-3">Critères de recherche</h6>
            <form method="GET">
                <input type="hidden" name="etablissement" value="<?= $etablissement_id ?>">
                
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small">Nom ou téléphone</label>
                        <input type="text" class="form-control" name="recherche" 
                               value="<?= htmlspecialchars($recherche) ?>" 
                               placeholder="Rechercher...">
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label small">Classe</label>
                        <select class="form-select" name="classe_id">
                            <option value="">Toutes les classes</option>
                            <?php foreach($classes as $classe): ?>
                            <option value="<?= $classe['id'] ?>" 
                                <?= $classe_id == $classe['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($classe['nom']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label small">Statut paiement</label>
                        <select class="form-select" name="statut_paiement">
                            <option value="">Tous les statuts</option>
                            <option value="paye" <?= $statut_paiement === 'paye' ? 'selected' : '' ?>>Payé</option>
                            <option value="en_cours" <?= $statut_paiement === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                            <option value="impaye" <?= $statut_paiement === 'impaye' ? 'selected' : '' ?>>Impayé</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            Rechercher
                        </button>
                    </div>
                </div>
                
                <?php if ($recherche || $classe_id || $statut_paiement): ?>
                <div class="mt-3">
                    <a href="recherche_eleves.php?etablissement=<?= $etablissement_id ?>" class="btn btn-outline-secondary btn-sm">
                        Effacer les filtres
                    </a>
                </div>
                <?php endif; ?>
            </form>
        </div>

        <!-- Statistiques de recherche -->
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-value text-primary"><?= $total_eleves ?></div>
                <div class="stat-label">Élèves trouvés</div>
            </div>
            <div class="stat-item">
                <div class="stat-value text-success"><?= $total_payes ?></div>
                <div class="stat-label">Payés</div>
            </div>
            <div class="stat-item">
                <div class="stat-value text-warning"><?= $total_en_cours ?></div>
                <div class="stat-label">En cours</div>
            </div>
            <div class="stat-item">
                <div class="stat-value text-danger"><?= $total_impayes ?></div>
                <div class="stat-label">Impayés</div>
            </div>
        </div>

        <!-- Résultats de recherche -->
        <div class="results-card">
            <div class="p-3 border-bottom bg-light">
                <h6 class="mb-0 fw-semibold text-dark">
                    Résultats 
                    <?php if ($total_eleves > 0): ?>
                    <span class="badge bg-secondary"><?= $total_eleves ?></span>
                    <?php endif; ?>
                </h6>
            </div>
            
            <div class="p-3">
                <?php if ($total_eleves > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Élève</th>
                                <th>Classe</th>
                                <th>Téléphone</th>
                                <th>Frais</th>
                                <th>Payé</th>
                                <th>Reste</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($eleves as $eleve): 
                                $statut = $eleve['pourcentage_paye'] >= 100 ? 'success' : 
                                         ($eleve['pourcentage_paye'] > 0 ? 'warning' : 'danger');
                                $statut_text = $eleve['pourcentage_paye'] >= 100 ? 'Payé' : 
                                              ($eleve['pourcentage_paye'] > 0 ? 'En cours' : 'Impayé');
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-medium"><?= htmlspecialchars($eleve['nom']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($eleve['prenom']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-<?= $eleve['couleur_classe'] ?>">
                                        <?= htmlspecialchars($eleve['classe_nom']) ?>
                                    </span>
                                </td>
                                <td class="small"><?= htmlspecialchars($eleve['tel_parent']) ?></td>
                                <td class="small"><?= number_format($eleve['frais_scolaires'], 0, ',', ' ') ?></td>
                                <td class="text-success small fw-medium"><?= number_format($eleve['total_paye'], 0, ',', ' ') ?></td>
                                <td class="text-danger small fw-medium"><?= number_format($eleve['reste_a_payer'], 0, ',', ' ') ?></td>
                                <td>
                                    <span class="badge bg-<?= $statut ?>">
                                        <?= $statut_text ?>
                                    </span>
                                    <div class="text-muted extra-small mt-1"><?= number_format($eleve['pourcentage_paye'], 1) ?>%</div>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="paiements_eleve.php?eleve_id=<?= $eleve['id'] ?>&etablissement=<?= $etablissement_id ?>" 
                                           class="btn btn-primary btn-sm" title="Paiements">
                                            💳
                                        </a>
                                        <a href="ajouter_paiement.php?eleve_id=<?= $eleve['id'] ?>&etablissement=<?= $etablissement_id ?>" 
                                           class="btn btn-success btn-sm" title="Nouveau paiement">
                                            ➕
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center py-4">
                    <div class="text-muted mb-3">🔍</div>
                    <h6 class="text-muted mb-2">Aucun élève trouvé</h6>
                    <p class="text-muted small mb-3">
                        <?php if ($recherche || $classe_id || $statut_paiement): ?>
                        Aucun élève ne correspond à vos critères.
                        <?php else: ?>
                        Aucun élève enregistré.
                        <?php endif; ?>
                    </p>
                    <a href="ajouter_eleve.php?etablissement=<?= $etablissement_id ?>" class="btn btn-primary btn-sm">
                        Ajouter un élève
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>