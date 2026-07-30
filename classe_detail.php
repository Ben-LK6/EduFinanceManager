<?php
include 'includes/config.php';
include 'includes/header.php';

// Vérifier les paramètres
$classe_id = $_GET['classe_id'] ?? null;
$etablissement_id = $_GET['etablissement'] ?? null;

if (!$classe_id || !$etablissement_id) {
    header('Location: index.php');
    exit;
}

// Récupérer les infos de la classe et établissement
$stmt = $pdo->prepare("
    SELECT c.*, e.nom as etablissement_nom, e.type as etablissement_type, e.couleur 
    FROM classes c 
    JOIN etablissements e ON c.etablissement_id = e.id 
    WHERE c.id = ? AND e.id = ?
");
$stmt->execute([$classe_id, $etablissement_id]);
$classe = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$classe) {
    header('Location: index.php');
    exit;
}

// Récupérer les élèves de cette classe avec leurs paiements
$stmt = $pdo->prepare("
    SELECT 
        el.*,
        COALESCE(SUM(p.montant_paye), 0) as total_paye,
        c.frais_scolaires,
        (c.frais_scolaires - COALESCE(SUM(p.montant_paye), 0)) as reste_a_payer
    FROM eleves el
    JOIN classes c ON el.classe_id = c.id
    LEFT JOIN paiements p ON el.id = p.eleve_id
    WHERE el.classe_id = ?
    GROUP BY el.id
    ORDER BY el.nom, el.prenom
");
$stmt->execute([$classe_id]);
$eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculs des statistiques
$total_eleves = count($eleves);
$total_paye = array_sum(array_column($eleves, 'total_paye'));
$frais_totaux_attendus = $total_eleves * $classe['frais_scolaires'];
$total_reste = max(0, $frais_totaux_attendus - $total_paye);
$taux_paiement = $frais_totaux_attendus > 0 ? round(($total_paye / $frais_totaux_attendus) * 100, 1) : 0;

// Compteurs de statut
$count_solde = 0;
$count_encours = 0;
$count_impaye = 0;

foreach($eleves as $el) {
    $pct = $classe['frais_scolaires'] > 0 ? ($el['total_paye'] / $classe['frais_scolaires']) * 100 : 0;
    if ($pct >= 100) $count_solde++;
    else if ($pct > 0) $count_encours++;
    else $count_impaye++;
}
?>

<?php include 'includes/sidebar.php'; ?>

<div class="page-wrapper">

    <!-- En-tête de la classe -->
    <div class="page-header-banner">
        <div class="header-main-info">
            <div class="breadcrumb-trail">
                <a href="dashboard.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-home me-1"></i> <?= htmlspecialchars($classe['etablissement_nom']) ?>
                </a>
                <span class="separator"><i class="fas fa-chevron-right"></i></span>
                <a href="classes.php?etablissement=<?= $etablissement_id ?>">Classes</a>
                <span class="separator"><i class="fas fa-chevron-right"></i></span>
                <span><?= htmlspecialchars($classe['nom']) ?></span>
            </div>
            <h1 class="page-title">
                <i class="fas fa-chalkboard-teacher text-primary me-2"></i><?= htmlspecialchars($classe['nom']) ?>
            </h1>
            <p class="page-desc">Effectif de la classe, situation financière et suivi individuel des règlements.</p>
        </div>

        <div class="header-actions-group d-flex align-items-center gap-2">
            <a href="ajouter_eleve.php?classe_id=<?= $classe_id ?>&etablissement=<?= $etablissement_id ?>" class="btn btn-success">
                <i class="fas fa-user-plus me-1"></i> Nouveau Élève
            </a>
            <a href="imprimer_classe.php?classe_id=<?= $classe_id ?>&etablissement=<?= $etablissement_id ?>" 
               target="_blank" class="btn btn-outline">
                <i class="fas fa-print me-1"></i> Imprimer / PDF
            </a>
        </div>
    </div>

    <!-- Message de succès si redirection -->
    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle me-2"></i> Opération effectuée avec succès !
    </div>
    <?php endif; ?>

    <!-- Synthèse financière & effectif -->
    <div class="stats-overview-grid">
        <div class="stat-executive-card">
            <div class="stat-icon-glow icon-indigo">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number"><?= number_format($total_eleves) ?></span>
                <span class="stat-title">Élèves inscrits</span>
            </div>
        </div>

        <div class="stat-executive-card">
            <div class="stat-icon-glow icon-blue">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number"><?= number_format($classe['frais_scolaires'], 0, ',', ' ') ?> <small>FCFA</small></span>
                <span class="stat-title">Tarif par Élève</span>
            </div>
        </div>

        <div class="stat-executive-card">
            <div class="stat-icon-glow icon-emerald">
                <i class="fas fa-check-double"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number text-emerald"><?= number_format($total_paye, 0, ',', ' ') ?> <small>FCFA</small></span>
                <span class="stat-title">Total Recouvré (<?= $taux_paiement ?>%)</span>
            </div>
        </div>

        <div class="stat-executive-card highlight-card">
            <div class="stat-icon-glow icon-amber">
                <i class="fas fa-hand-holding-usd"></i>
            </div>
            <div class="stat-content">
                <span class="stat-number"><?= number_format($total_reste, 0, ',', ' ') ?> <small>FCFA</small></span>
                <span class="stat-title">Reste à Recouvrer</span>
            </div>
        </div>
    </div>

    <!-- Jauge de progression globale de la classe -->
    <div class="search-filter-card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="form-label mb-0"><i class="fas fa-chart-line text-primary me-1"></i> Taux de recouvrement global de la classe</span>
            <strong class="text-primary"><?= $taux_paiement ?>%</strong>
        </div>
        <div class="progress-bar-bg" style="height: 10px;">
            <div class="progress-bar-fill" style="width: <?= min(100, $taux_paiement) ?>%;"></div>
        </div>
    </div>

    <!-- Barre de recherche & Filtres rapides -->
    <div class="search-filter-card">
        <div class="filter-form-grid">
            <div class="form-group flex-2">
                <label class="form-label"><i class="fas fa-search me-1"></i> Rechercher un élève</label>

                    <input type="text" id="pupilSearchInput" class="form-input" placeholder="Tapez un nom, prénom ou téléphone..." onkeyup="filterPupils()">

            </div>
            <div class="form-group flex-1">
                <label class="form-label"><i class="fas fa-filter me-1"></i> Filtre par statut</label>
                <select id="statusFilterSelect" class="form-select" onchange="filterPupils()">
                    <option value="all">Tous les élèves (<?= $total_eleves ?>)</option>
                    <option value="solde">Soldé / À jour (<?= $count_solde ?>)</option>
                    <option value="encours">En cours de paiement (<?= $count_encours ?>)</option>
                    <option value="impaye">Impayé / Aucun vers. (<?= $count_impaye ?>)</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Tableau de la liste des Élèves -->
    <div class="table-container">
        <?php if ($total_eleves > 0): ?>
        <table class="custom-table responsive-table" id="pupilsTable">
            <thead>
                <tr>
                    <th>Élève</th>
                    <th>Contact Parent</th>
                    <th>Frais Scolaires</th>
                    <th>Total Payé</th>
                    <th>Reste à Payer</th>
                    <th>Progression</th>
                    <th>Statut</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($eleves as $eleve): 
                    $pourcentage_paye = $eleve['frais_scolaires'] > 0 ? min(100, round(($eleve['total_paye'] / $eleve['frais_scolaires']) * 100, 1)) : 0;
                    
                    if ($pourcentage_paye >= 100) {
                        $statut_key = 'solde';
                        $statut_class = 'status-success';
                        $statut_label = 'Soldé';
                        $bar_color = 'bg-emerald';
                    } elseif ($pourcentage_paye > 0) {
                        $statut_key = 'encours';
                        $statut_class = 'status-warning';
                        $statut_label = 'En cours';
                        $bar_color = 'bg-amber';
                    } else {
                        $statut_key = 'impaye';
                        $statut_class = 'status-danger';
                        $statut_label = 'Impayé';
                        $bar_color = 'bg-danger';
                    }

                    $initials = strtoupper(substr($eleve['nom'], 0, 1) . substr($eleve['prenom'], 0, 1));
                    $full_name = htmlspecialchars($eleve['nom'] . ' ' . $eleve['prenom']);
                    $clean_phone = preg_replace('/[^0-9]/', '', $eleve['tel_parent']);
                ?>
                <tr class="pupil-row" data-name="<?= strtolower($full_name . ' ' . $eleve['tel_parent']) ?>" data-status="<?= $statut_key ?>">
                    <td data-label="Élève">
                        <div class="user-cell">
                            <div class="avatar-sm"><?= $initials ?></div>
                            <div class="user-meta">
                                <strong><?= htmlspecialchars($eleve['nom']) ?></strong>
                                <span class="sub-text"><?= htmlspecialchars($eleve['prenom']) ?></span>
                            </div>
                        </div>
                    </td>

                    <td data-label="Contact Parent">
                        <?php if(!empty($eleve['tel_parent'])): ?>
                            <a href="tel:<?= $eleve['tel_parent'] ?>" class="badge-subtle" title="Appeler">
                                <i class="fas fa-phone-alt me-1 text-primary"></i> <?= htmlspecialchars($eleve['tel_parent']) ?>
                            </a>
                        <?php else: ?>
                            <span class="sub-text">Non renseigné</span>
                        <?php endif; ?>
                    </td>

                    <td data-label="Frais Scolaires">
                        <strong><?= number_format($eleve['frais_scolaires'], 0, ',', ' ') ?></strong> <small class="sub-text">FCFA</small>
                    </td>

                    <td data-label="Total Payé">
                        <span class="text-emerald fw-bold"><?= number_format($eleve['total_paye'], 0, ',', ' ') ?></span> <small class="sub-text">FCFA</small>
                    </td>

                    <td data-label="Reste à Payer">
                        <span class="<?= $eleve['reste_a_payer'] > 0 ? 'text-amber fw-bold' : 'sub-text' ?>">
                            <?= number_format(max(0, $eleve['reste_a_payer']), 0, ',', ' ') ?>
                        </span> <small class="sub-text">FCFA</small>
                    </td>

                    <td data-label="Progression" style="min-width: 130px;">
                        <div class="table-progress-box">
                            <div class="table-progress-bar">
                                <div class="fill <?= $bar_color ?>" style="width: <?= $pourcentage_paye ?>%;"></div>
                            </div>
                            <span class="progress-val"><?= $pourcentage_paye ?>%</span>
                        </div>
                    </td>

                    <td data-label="Statut">
                        <span class="status-pill <?= $statut_class ?>">
                            <span class="dot"></span>
                            <?= $statut_label ?>
                        </span>
                    </td>

                    <td data-label="Actions" class="text-end">
                        <div class="table-actions">
                            <a href="ajouter_paiement.php?eleve_id=<?= $eleve['id'] ?>&etablissement=<?= $etablissement_id ?>" 
                               class="btn-action-icon success" title="Nouveau Paiement">
                                <i class="fas fa-plus"></i>
                            </a>
                            <a href="paiements_eleve.php?eleve_id=<?= $eleve['id'] ?>&etablissement=<?= $etablissement_id ?>" 
                               class="btn-action-icon primary" title="Historique des paiements">
                                <i class="fas fa-receipt"></i>
                            </a>
                            <a href="modifier_eleve.php?eleve_id=<?= $eleve['id'] ?>&etablissement=<?= $etablissement_id ?>" 
                               class="btn-action-icon" title="Modifier l'élève">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="supprimer_eleve.php?eleve_id=<?= $eleve['id'] ?>&etablissement=<?= $etablissement_id ?>" 
                               class="btn-action-icon danger" title="Supprimer"
                               onclick="event.preventDefault(); openDangerModal(
                                   'supprimer_eleve.php?eleve_id=<?= $eleve['id'] ?>&etablissement=<?= $etablissement_id ?>',
                                   'Supprimer l\'élève',
                                   'Vous allez supprimer définitivement <?= htmlspecialchars($eleve['nom'] . ' ' . $eleve['prenom']) ?>. Cette action est irréversible et ses données seront effacées.'
                               )">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Message d'aucun résultat après recherche -->
        <div id="noResultsMsg" class="empty-state-box" style="display: none;">
            <div class="empty-icon"><i class="fas fa-search"></i></div>
            <h3>Aucun élève trouvé</h3>
            <p>Aucun résultat ne correspond à votre recherche ou au filtre sélectionné.</p>
        </div>

        <?php else: ?>
        <div class="empty-state-box">
            <div class="empty-icon"><i class="fas fa-user-graduate"></i></div>
            <h3>Aucun élève dans cette classe</h3>
            <p>Commencez par ajouter le premier élève pour effectuer le suivi des versements.</p>
            <a href="ajouter_eleve.php?classe_id=<?= $classe_id ?>&etablissement=<?= $etablissement_id ?>" class="btn btn-success">
                <i class="fas fa-user-plus me-1"></i> Ajouter un Élève
            </a>
        </div>
        <?php endif; ?>
    </div>

</div>

<script>
function filterPupils() {
    const searchInput = document.getElementById('pupilSearchInput').value.toLowerCase().trim();
    const statusFilter = document.getElementById('statusFilterSelect').value;
    const rows = document.querySelectorAll('#pupilsTable tbody tr.pupil-row');
    let visibleCount = 0;

    rows.forEach(row => {
        const nameData = row.getAttribute('data-name');
        const statusData = row.getAttribute('data-status');

        const matchesSearch = !searchInput || nameData.includes(searchInput);
        const matchesStatus = (statusFilter === 'all') || (statusData === statusFilter);

        if (matchesSearch && matchesStatus) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    const noResultsMsg = document.getElementById('noResultsMsg');
    if (noResultsMsg) {
        noResultsMsg.style.display = (visibleCount === 0 && rows.length > 0) ? 'block' : 'none';
    }
}
</script>

<?php include 'includes/footer.php'; ?>