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
$stmt = $pdo->prepare("
    SELECT * FROM classes WHERE etablissement_id = ? 
    ORDER BY 
        CASE 
            WHEN nom LIKE '%PS%' OR nom LIKE '%Petite%' THEN 1
            WHEN nom LIKE '%MS%' OR nom LIKE '%Moyenne%' THEN 2
            WHEN nom LIKE '%GS%' OR nom LIKE '%Grande%' THEN 3
            WHEN nom LIKE '%CI%' THEN 4
            WHEN nom LIKE '%CP1%' THEN 5
            WHEN nom LIKE '%CP2%' THEN 6
            WHEN nom LIKE '%CP%' THEN 7
            WHEN nom LIKE '%CE1%' THEN 8
            WHEN nom LIKE '%CE2%' THEN 9
            WHEN nom LIKE '%CM1%' THEN 10
            WHEN nom LIKE '%CM2%' THEN 11
            WHEN nom LIKE '%6%' THEN 12
            WHEN nom LIKE '%5%' THEN 13
            WHEN nom LIKE '%4%' THEN 14
            WHEN nom LIKE '%3%' THEN 15
            WHEN nom LIKE '%2%' THEN 16
            WHEN nom LIKE '%1%' THEN 17
            WHEN nom LIKE '%Tle%' OR nom LIKE '%Terminale%' THEN 18
            ELSE 99 
        END,
        nom ASC
");
$stmt->execute([$etablissement_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Variables de recherche
$recherche = trim($_GET['recherche'] ?? '');
$classe_id = $_GET['classe_id'] ?? '';
$statut_paiement = $_GET['statut_paiement'] ?? '';

// Requête SQL propre avec Subquery pour garantir la compatibilité absolue des filtres
$sql = "
    SELECT * FROM (
        SELECT 
            el.*,
            c.nom as classe_nom,
            c.frais_scolaires,
            c.couleur_classe,
            COALESCE(SUM(p.montant_paye), 0) as total_paye,
            (c.frais_scolaires - COALESCE(SUM(p.montant_paye), 0)) as reste_a_payer,
            CASE 
                WHEN c.frais_scolaires > 0 THEN (COALESCE(SUM(p.montant_paye), 0) / c.frais_scolaires) * 100 
                ELSE 0 
            END as pourcentage_paye
        FROM eleves el
        JOIN classes c ON el.classe_id = c.id
        LEFT JOIN paiements p ON el.id = p.eleve_id
        WHERE c.etablissement_id = ?
        GROUP BY el.id
    ) as eleve_summary
    WHERE 1=1
";

$params = [$etablissement_id];

// Filtre par recherche textuelle (Nom, Prénom, Téléphone)
if (!empty($recherche)) {
    $sql .= " AND (nom LIKE ? OR prenom LIKE ? OR tel_parent LIKE ?)";
    $params[] = "%$recherche%";
    $params[] = "%$recherche%";
    $params[] = "%$recherche%";
}

// Filtre par classe
if (!empty($classe_id)) {
    $sql .= " AND classe_id = ?";
    $params[] = $classe_id;
}

// Filtre par statut de paiement
if (!empty($statut_paiement)) {
    if ($statut_paiement === 'paye') {
        $sql .= " AND pourcentage_paye >= 100";
    } elseif ($statut_paiement === 'en_cours') {
        $sql .= " AND pourcentage_paye > 0 AND pourcentage_paye < 100";
    } elseif ($statut_paiement === 'impaye') {
        $sql .= " AND pourcentage_paye = 0";
    }
}

$sql .= " ORDER BY nom, prenom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques de recherche
$total_eleves = count($eleves);
$total_payes = count(array_filter($eleves, fn($e) => $e['pourcentage_paye'] >= 100));
$total_en_cours = count(array_filter($eleves, fn($e) => $e['pourcentage_paye'] > 0 && $e['pourcentage_paye'] < 100));
$total_impayes = count(array_filter($eleves, fn($e) => $e['pourcentage_paye'] == 0));
?>

<?php include 'includes/sidebar.php'; ?>

<div class="page-wrapper">
    
    <!-- En-tête -->
    <div class="page-header-banner">
        <div class="header-main-info">
            <div class="breadcrumb-trail">
                <a href="dashboard.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-arrow-left me-1"></i> Tableau de bord
                </a>
            </div>
            <h1 class="page-title"><i class="fas fa-search-dollar text-primary me-2"></i>Gestion des Élèves &amp; Paiements</h1>
            <p class="page-desc">Recherchez un élève, vérifiez son état de solde et enregistrez un nouveau paiement.</p>
        </div>
        <div class="header-side-action d-flex align-items-center gap-2">
            <a href="tous_eleves.php?etablissement=<?= $etablissement_id ?>" class="btn btn-outline" style="border-radius: 12px; font-weight: 700; padding: 0.65rem 1.1rem;">
                <i class="fas fa-address-book me-1 text-primary"></i> Tous les Élèves
            </a>
            <a href="ajouter_eleve.php?etablissement=<?= $etablissement_id ?>" class="btn btn-primary" style="border-radius: 12px; font-weight: 700; padding: 0.65rem 1.2rem;">
                <i class="fas fa-user-plus me-1"></i> Inscrire un Élève
            </a>
        </div>
    </div>

    <!-- Formulaire de recherche filtré avec auto-soumission & recherche instantanée -->
    <div class="search-filter-card">
        <form method="GET" action="recherche_eleves.php" class="filter-form-grid" id="searchFilterForm">
            <input type="hidden" name="etablissement" value="<?= $etablissement_id ?>">
            
            <div class="form-group flex-2">
                <label class="form-label"><i class="fas fa-search me-1 text-muted"></i> Élève ou Téléphone</label>
                <div class="input-icon-group">
                    <i class="fas fa-search"></i>
                    <input type="text" class="form-input" id="searchInput" name="recherche" 
                           value="<?= htmlspecialchars($recherche) ?>" 
                           placeholder="Tapez un nom, prénom ou contact..."
                           onkeyup="filterLivePupilsTable()">
                </div>
            </div>
            
            <div class="form-group flex-1">
                <label class="form-label"><i class="fas fa-chalkboard me-1 text-muted"></i> Classe</label>
                <div class="input-icon-group">
                    <i class="fas fa-door-open"></i>
                    <select class="form-select" id="selectClasse" name="classe_id" onchange="this.form.submit()">
                        <option value="">Toutes les classes</option>
                        <?php foreach($classes as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $classe_id == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nom']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-group flex-1">
                <label class="form-label"><i class="fas fa-filter me-1 text-muted"></i> Statut Règlement</label>
                <div class="input-icon-group">
                    <i class="fas fa-info-circle"></i>
                    <select class="form-select" id="selectStatut" name="statut_paiement" onchange="this.form.submit()">
                        <option value="">Tous les statuts</option>
                        <option value="paye" <?= $statut_paiement === 'paye' ? 'selected' : '' ?>>Solde Réglé (Payé)</option>
                        <option value="en_cours" <?= $statut_paiement === 'en_cours' ? 'selected' : '' ?>>Acompte (En cours)</option>
                        <option value="impaye" <?= $statut_paiement === 'impaye' ? 'selected' : '' ?>>Aucun Versement (Impayé)</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group btn-group-align">
                <button type="submit" class="btn btn-primary btn-filter">
                    <i class="fas fa-search me-1"></i> Filtrer
                </button>
                <?php if ($recherche || $classe_id || $statut_paiement): ?>
                <a href="recherche_eleves.php?etablissement=<?= $etablissement_id ?>" class="btn btn-outline btn-reset" title="Réinitialiser">
                    <i class="fas fa-times me-1"></i> Effacer
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Puces Synthèse Résultats -->
    <div class="results-stats-row">
        <div class="res-stat-chip">
            <span class="chip-label">Élèves Trouvés</span>
            <span id="statCountTotal" class="chip-val text-primary"><?= $total_eleves ?></span>
        </div>
        <div class="res-stat-chip">
            <span class="chip-label">Soldé (100%)</span>
            <span id="statCountPayes" class="chip-val text-emerald"><?= $total_payes ?></span>
        </div>
        <div class="res-stat-chip">
            <span class="chip-label">Acomptes En cours</span>
            <span id="statCountEnCours" class="chip-val text-amber"><?= $total_en_cours ?></span>
        </div>
        <div class="res-stat-chip">
            <span class="chip-label">Non payé</span>
            <span id="statCountImpayes" class="chip-val text-danger"><?= $total_impayes ?></span>
        </div>
    </div>

    <!-- Tableau de Résultats -->
    <div class="table-container">
        <?php if ($total_eleves > 0): ?>
        <table class="custom-table responsive-table" id="pupilsSearchTable">
            <thead>
                <tr>
                    <th>Élève</th>
                    <th>Classe</th>
                    <th>Téléphone Parent</th>
                    <th>Total Frais</th>
                    <th>Montant Payé</th>
                    <th>Reste à Payer</th>
                    <th>Statut</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($eleves as $el): 
                    $statutClass = $el['pourcentage_paye'] >= 100 ? 'status-success' : 
                                  ($el['pourcentage_paye'] > 0 ? 'status-warning' : 'status-danger');
                    $statutText = $el['pourcentage_paye'] >= 100 ? 'Payé' : 
                                 ($el['pourcentage_paye'] > 0 ? 'En cours' : 'Impayé');
                    $statutCode = $el['pourcentage_paye'] >= 100 ? 'paye' : 
                                 ($el['pourcentage_paye'] > 0 ? 'en_cours' : 'impaye');
                ?>
                <tr class="pupil-row" 
                    data-name="<?= htmlspecialchars(strtolower($el['nom'] . ' ' . $el['prenom'])) ?>"
                    data-phone="<?= htmlspecialchars(strtolower($el['tel_parent'])) ?>"
                    data-classe="<?= $el['classe_id'] ?>"
                    data-status="<?= $statutCode ?>">
                    <td data-label="Élève">
                        <div class="user-cell">
                            <div class="avatar-sm"><?= strtoupper(substr($el['nom'], 0, 1)) ?></div>
                            <div class="user-meta">
                                <strong><?= htmlspecialchars($el['nom'] . ' ' . $el['prenom']) ?></strong>
                                <span class="sub-text">Inscrit(e)</span>
                            </div>
                        </div>
                    </td>
                    <td data-label="Classe">
                        <span class="badge-subtle"><?= htmlspecialchars($el['classe_nom']) ?></span>
                    </td>
                    <td data-label="Téléphone Parent">
                        <span class="phone-text"><i class="fas fa-phone text-muted me-1"></i><?= htmlspecialchars($el['tel_parent'] ?? 'Non renseigné') ?></span>
                    </td>
                    <td data-label="Total Frais">
                        <strong><?= number_format($el['frais_scolaires'], 0, ',', ' ') ?> FCFA</strong>
                    </td>
                    <td data-label="Montant Payé">
                        <strong class="text-emerald"><?= number_format($el['total_paye'], 0, ',', ' ') ?> FCFA</strong>
                    </td>
                    <td data-label="Reste à Payer">
                        <strong class="<?= $el['reste_a_payer'] > 0 ? 'text-amber' : 'text-muted' ?>">
                            <?= number_format($el['reste_a_payer'], 0, ',', ' ') ?> FCFA
                        </strong>
                    </td>
                    <td data-label="Statut">
                        <span class="status-pill <?= $statutClass ?>">
                            <span class="dot"></span> <?= $statutText ?> (<?= number_format($el['pourcentage_paye'], 0) ?>%)
                        </span>
                    </td>
                    <td data-label="Actions" class="text-end">
                        <div class="table-actions">
                            <a href="paiements_eleve.php?eleve_id=<?= $el['id'] ?>&etablissement=<?= $etablissement_id ?>" 
                               class="btn-action-icon primary" title="Historique des versements">
                                <i class="fas fa-history"></i>
                            </a>
                            <a href="ajouter_paiement.php?eleve_id=<?= $el['id'] ?>&etablissement=<?= $etablissement_id ?>" 
                               class="btn-action-icon success" title="Enregistrer un nouveau paiement">
                                <i class="fas fa-plus me-1"></i> Verser
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div id="noResultsLive" class="empty-state-box d-none" style="display: none;">
            <div class="empty-icon"><i class="fas fa-user-slash"></i></div>
            <h3>Aucun élève trouvé</h3>
            <p>Aucun élève ne correspond à votre recherche en cours.</p>
        </div>
        <?php else: ?>
        <div class="empty-state-box">
            <div class="empty-icon"><i class="fas fa-user-slash"></i></div>
            <h3>Aucun élève trouvé</h3>
            <p>Aucun résultat ne correspond aux filtres de recherche sélectionnés.</p>
            <a href="recherche_eleves.php?etablissement=<?= $etablissement_id ?>" class="btn btn-outline me-2">
                <i class="fas fa-undo me-1"></i> Réinitialiser les filtres
            </a>
            <a href="ajouter_eleve.php?etablissement=<?= $etablissement_id ?>" class="btn btn-primary">
                <i class="fas fa-user-plus me-1"></i> Inscrire un nouvel élève
            </a>
        </div>
        <?php endif; ?>
    </div>

</div>

<script>
function filterLivePupilsTable() {
    const query = document.getElementById('searchInput').value.toLowerCase().trim();
    const rows = document.querySelectorAll('#pupilsSearchTable tbody tr.pupil-row');
    let visibleCount = 0;

    rows.forEach(row => {
        const name = row.getAttribute('data-name') || '';
        const phone = row.getAttribute('data-phone') || '';

        const matches = name.includes(query) || phone.includes(query);

        if (matches) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    const noResBox = document.getElementById('noResultsLive');
    if (noResBox) {
        noResBox.style.display = (visibleCount === 0 && rows.length > 0) ? 'block' : 'none';
    }

    const statTotal = document.getElementById('statCountTotal');
    if (statTotal) statTotal.innerText = visibleCount;
}
</script>

<?php include 'includes/footer.php'; ?>