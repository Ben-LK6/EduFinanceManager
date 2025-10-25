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

// Récupérer les infos de l'élève et établissement
$stmt = $pdo->prepare("
    SELECT 
        el.*, 
        c.nom as classe_nom, 
        c.frais_scolaires,
        e.nom as etablissement_nom, 
        e.couleur,
        COALESCE(SUM(p.montant_paye), 0) as total_deja_paye,
        (c.frais_scolaires - COALESCE(SUM(p.montant_paye), 0)) as reste_a_payer
    FROM eleves el
    JOIN classes c ON el.classe_id = c.id
    JOIN etablissements e ON c.etablissement_id = e.id
    LEFT JOIN paiements p ON el.id = p.eleve_id
    WHERE el.id = ? AND e.id = ?
    GROUP BY el.id
");
$stmt->execute([$eleve_id, $etablissement_id]);
$eleve = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$eleve) {
    header('Location: index.php');
    exit;
}

// Traitement du formulaire
$last_inserted_id = null;
if ($_POST) {
    try {
        $montant_paye = floatval($_POST['montant_paye']);
        $date_paiement = $_POST['date_paiement'];
        $mois_couvert = $_POST['mois_couvert'];
        $mode_paiement = $_POST['mode_paiement'];

        // Validation
        if (empty($montant_paye) || $montant_paye <= 0) {
            throw new Exception("Le montant doit être supérieur à 0 FCFA");
        }
        
        if (empty($date_paiement)) {
            throw new Exception("La date de paiement est obligatoire");
        }

        // Vérifier si l'élève a déjà tout payé
        if ($eleve['reste_a_payer'] <= 0) {
            throw new Exception("Cet élève a déjà terminé tous ses paiements !");
        }

        // Vérifier si le montant ne dépasse pas le reste à payer
        if ($montant_paye > $eleve['reste_a_payer']) {
            throw new Exception("Le montant dépasse le reste à payer. Maximum : " . number_format($eleve['reste_a_payer'], 0, ',', ' ') . " FCFA");
        }

        // Générer un numéro de quittance unique
        $numero_quittance = 'Q' . date('YmdHis') . rand(100, 999);

        // Insertion du paiement
        $stmt = $pdo->prepare("INSERT INTO paiements (eleve_id, montant_paye, date_paiement, mois_couvert, mode_paiement, numero_quittance) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$eleve_id, $montant_paye, $date_paiement, $mois_couvert, $mode_paiement, $numero_quittance]);
        
        $last_inserted_id = $pdo->lastInsertId();
        $success = true;

        // Recalculer les stats après l'ajout
        $stmt = $pdo->prepare("
            SELECT 
                COALESCE(SUM(p.montant_paye), 0) as total_deja_paye,
                (c.frais_scolaires - COALESCE(SUM(p.montant_paye), 0)) as reste_a_payer
            FROM eleves el
            JOIN classes c ON el.classe_id = c.id
            LEFT JOIN paiements p ON el.id = p.eleve_id
            WHERE el.id = ?
            GROUP BY el.id
        ");
        $stmt->execute([$eleve_id]);
        $eleve = array_merge($eleve, $stmt->fetch(PDO::FETCH_ASSOC));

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
    border-radius: 16px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
}
.student-info-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
    margin-bottom: 2rem;
    overflow: hidden;
}
.info-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 1.5rem 2rem;
    color: white;
}
.info-body {
    padding: 2rem;
}
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1.5rem;
    margin-top: 1.5rem;
}
.stat-item {
    text-align: center;
    padding: 1.5rem;
    background: #f8fafc;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
}
.stat-value {
    font-size: 1.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}
.stat-label {
    color: #64748b;
    font-size: 0.85rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.form-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    border: 1px solid #e2e8f0;
    overflow: hidden;
}
.form-header {
    background: linear-gradient(135deg, #10b981 0%, #047857 100%);
    padding: 1.5rem 2rem;
    color: white;
}
.form-body {
    padding: 2.5rem;
}
.form-group {
    margin-bottom: 1.5rem;
}
.form-label {
    font-weight: 600;
    color: #374151;
    margin-bottom: 0.75rem;
    font-size: 0.95rem;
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
}
.btn-primary {
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    border: none;
    border-radius: 10px;
    padding: 1rem 2rem;
    font-weight: 600;
    transition: all 0.3s ease;
}
.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(59, 130, 246, 0.3);
}
.btn-outline-secondary {
    border: 2px solid #6b7280;
    border-radius: 10px;
    padding: 1rem 2rem;
    font-weight: 500;
    transition: all 0.3s ease;
}
.btn-outline-secondary:hover {
    background: #6b7280;
    color: white;
}
.success-card {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 25px rgba(34, 197, 94, 0.15);
    border: 2px solid #10b981;
    overflow: hidden;
}
.success-header {
    background: linear-gradient(135deg, #10b981 0%, #047857 100%);
    padding: 1.5rem 2rem;
    color: white;
}
.alert {
    border-radius: 12px;
    border: none;
    padding: 1.25rem 1.5rem;
}
.text-primary { color: #2563eb; }
.text-success { color: #10b981; }
.text-warning { color: #f59e0b; }
.text-danger { color: #ef4444; }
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
                    <a href="classe_detail.php?classe_id=<?= $eleve['classe_id'] ?>&etablissement=<?= $etablissement_id ?>" 
                       class="btn btn-outline-secondary btn-sm mb-3">
                        ← Retour à la classe
                    </a>
                    <h1 class="h3 mb-2 text-dark fw-bold">Enregistrement de paiement</h1>
                    <p class="text-muted mb-0"><?= htmlspecialchars($eleve['etablissement_nom']) ?></p>
                </div>
                <div class="text-end">
                    <div class="badge bg-<?= $eleve['couleur'] ?> text-white px-3 py-2 fw-medium fs-6">
                        Nouveau paiement
                    </div>
                </div>
            </div>
        </div>

        <!-- Messages d'alerte -->
        <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="fas fa-exclamation-triangle me-3 fs-5"></i>
                <div class="flex-grow-1">
                    <strong>Erreur :</strong> <?= $error ?>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
        <?php endif; ?>

        <!-- Informations de l'élève -->
        <div class="student-info-card">
            <div class="info-header">
                <h5 class="mb-0 fw-bold">👨‍🎓 Informations de l'élève</h5>
            </div>
            <div class="info-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h6 class="fw-bold text-dark mb-3"><?= htmlspecialchars($eleve['nom']) ?> <?= htmlspecialchars($eleve['prenom']) ?></h6>
                        <div class="row">
                            <div class="col-4">
                                <div class="text-muted small">Classe</div>
                                <div class="fw-medium"><?= htmlspecialchars($eleve['classe_nom']) ?></div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted small">Contact parent</div>
                                <div class="fw-medium"><?= htmlspecialchars($eleve['tel_parent']) ?></div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted small">Date naissance</div>
                                <div class="fw-medium"><?= $eleve['date_naissance'] ? date('d/m/Y', strtotime($eleve['date_naissance'])) : 'Non renseignée' ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 text-center">
                        <div class="border-start ps-3">
                            <div class="text-muted small mb-2">Statut paiement</div>
                            <?php if ($eleve['reste_a_payer'] <= 0): ?>
                                <span class="badge bg-success fs-6 px-3 py-2">✅ Complet</span>
                            <?php else: ?>
                                <span class="badge bg-warning fs-6 px-3 py-2">💰 En cours</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Statistiques financières -->
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-value text-primary"><?= number_format($eleve['frais_scolaires'], 0, ',', ' ') ?></div>
                        <div class="stat-label">Frais totaux</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value text-success"><?= number_format($eleve['total_deja_paye'], 0, ',', ' ') ?></div>
                        <div class="stat-label">Déjà payé</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value text-danger"><?= number_format($eleve['reste_a_payer'], 0, ',', ' ') ?></div>
                        <div class="stat-label">Reste à payer</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value text-warning"><?= number_format(($eleve['total_deja_paye'] / $eleve['frais_scolaires']) * 100, 1) ?>%</div>
                        <div class="stat-label">Taux paiement</div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (isset($success)): ?>
        <!-- Affichage succès -->
        <div class="success-card">
            <div class="success-header">
                <h5 class="mb-0 fw-bold">✅ Paiement enregistré avec succès</h5>
            </div>
            <div class="form-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <div class="mb-4">
                            <h6 class="fw-bold text-dark mb-3">Détails du paiement</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="text-muted small">Montant</div>
                                    <div class="fw-bold text-success fs-4"><?= number_format($montant_paye, 0, ',', ' ') ?> FCFA</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="text-muted small">Numéro de quittance</div>
                                    <div class="fw-bold text-primary fs-6"><?= $numero_quittance ?></div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="text-muted small">Date</div>
                                    <div class="fw-medium"><?= date('d/m/Y', strtotime($date_paiement)) ?></div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="text-muted small">Mode de paiement</div>
                                    <div class="fw-medium"><?= ucfirst($mode_paiement) ?></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <h6 class="fw-bold mb-3">📊 Nouvelle situation financière</h6>
                            <div class="row text-center">
                                <div class="col-3">
                                    <div class="text-primary fs-5 fw-bold"><?= number_format($eleve['total_deja_paye'], 0, ',', ' ') ?></div>
                                    <small class="text-muted">Total payé</small>
                                </div>
                                <div class="col-3">
                                    <div class="text-danger fs-5 fw-bold"><?= number_format($eleve['reste_a_payer'], 0, ',', ' ') ?></div>
                                    <small class="text-muted">Reste à payer</small>
                                </div>
                                <div class="col-3">
                                    <div class="text-success fs-5 fw-bold"><?= number_format(($eleve['total_deja_paye'] / $eleve['frais_scolaires']) * 100, 1) ?>%</div>
                                    <small class="text-muted">Taux</small>
                                </div>
                                <div class="col-3">
                                    <div class="text-warning fs-5 fw-bold"><?= number_format($eleve['frais_scolaires'], 0, ',', ' ') ?></div>
                                    <small class="text-muted">Frais totaux</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="border-start ps-4">
                            <h6 class="fw-bold text-dark mb-3">Actions disponibles</h6>
                            <div class="d-grid gap-3">
                                <a href="generer_quittance.php?paiement_id=<?= $last_inserted_id ?>&etablissement=<?= $etablissement_id ?>&action=print" 
                                   class="btn btn-warning btn-lg" target="_blank">
                                    🖨️ Imprimer la quittance
                                </a>
                                <a href="generer_quittance.php?paiement_id=<?= $last_inserted_id ?>&etablissement=<?= $etablissement_id ?>&action=pdf" 
                                   class="btn btn-primary" target="_blank">
                                    📄 Télécharger PDF
                                </a>
                                <a href="paiements_eleve.php?eleve_id=<?= $eleve_id ?>&etablissement=<?= $etablissement_id ?>" 
                                   class="btn btn-info">
                                    📋 Voir l'historique
                                </a>
                                <a href="classe_detail.php?classe_id=<?= $eleve['classe_id'] ?>&etablissement=<?= $etablissement_id ?>" 
                                   class="btn btn-outline-secondary">
                                    🏫 Retour à la classe
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php elseif ($eleve['reste_a_payer'] > 0): ?>
        <!-- Formulaire de paiement -->
        <div class="form-card">
            <div class="form-header">
                <h5 class="mb-0 fw-bold">💰 Nouveau paiement</h5>
            </div>
            <div class="form-body">
                <form method="POST" id="formPaiement">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="montant_paye" class="form-label">Montant payé (FCFA)</label>
                                <input type="number" class="form-control" id="montant_paye" name="montant_paye" 
                                       min="1" max="<?= $eleve['reste_a_payer'] ?>" step="1"
                                       value="<?= $_POST['montant_paye'] ?? '' ?>" required
                                       placeholder="Saisissez le montant">
                                <div class="form-text text-muted mt-2">
                                    Maximum autorisé : <strong><?= number_format($eleve['reste_a_payer'], 0, ',', ' ') ?> FCFA</strong>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="date_paiement" class="form-label">Date du paiement</label>
                                <input type="date" class="form-control" id="date_paiement" name="date_paiement"
                                       value="<?= $_POST['date_paiement'] ?? date('Y-m-d') ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="mois_couvert" class="form-label">Période couverte</label>
                                <input type="text" class="form-control" id="mois_couvert" name="mois_couvert"
                                       value="<?= $_POST['mois_couvert'] ?? '' ?>" 
                                       placeholder="Ex: Septembre 2024, Trimestre 1">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="mode_paiement" class="form-label">Mode de paiement</label>
                                <select class="form-select" id="mode_paiement" name="mode_paiement">
                                    <option value="espèces" <?= ($_POST['mode_paiement'] ?? 'espèces') == 'espèces' ? 'selected' : '' ?>>Espèces</option>
                                    <option value="mobile" <?= ($_POST['mode_paiement'] ?? '') == 'mobile' ? 'selected' : '' ?>>Mobile Money</option>
                                    <option value="virement" <?= ($_POST['mode_paiement'] ?? '') == 'virement' ? 'selected' : '' ?>>Virement bancaire</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-3 pt-4 border-top">
                        <a href="classe_detail.php?classe_id=<?= $eleve['classe_id'] ?>&etablissement=<?= $etablissement_id ?>" 
                           class="btn btn-outline-secondary">
                            Annuler
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-check-circle me-2"></i>Enregistrer le paiement
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php else: ?>
        <!-- Élève déjà payé -->
        <div class="form-card">
            <div class="form-body text-center py-5">
                <div class="display-1 text-success mb-4">✅</div>
                <h4 class="text-success fw-bold mb-3">Paiement complet</h4>
                <p class="text-muted mb-4">Cet élève a déjà réglé tous ses frais scolaires.</p>
                <a href="paiements_eleve.php?eleve_id=<?= $eleve_id ?>&etablissement=<?= $etablissement_id ?>" 
                   class="btn btn-primary">
                    📋 Consulter l'historique des paiements
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>