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
        c.id as classe_id,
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
        $mois_couvert = trim($_POST['mois_couvert']);
        $mode_paiement = $_POST['mode_paiement'];

        // Validation
        if (empty($montant_paye) || $montant_paye <= 0) {
            throw new Exception("Le montant saisi doit être supérieur à 0 FCFA.");
        }
        
        if (empty($date_paiement)) {
            throw new Exception("La date du versement est obligatoire.");
        }

        // Vérifier si l'élève a déjà tout réglé
        if ($eleve['reste_a_payer'] <= 0) {
            throw new Exception("Cet élève a déjà soldé la totalité de ses frais scolaires.");
        }

        // Vérifier si le montant ne dépasse pas le reste à payer
        if ($montant_paye > $eleve['reste_a_payer']) {
            throw new Exception("Le montant saisi dépasse le solde restant (" . number_format($eleve['reste_a_payer'], 0, ',', ' ') . " FCFA).");
        }

        // Générer un numéro de quittance unique
        $numero_quittance = 'Q' . date('YmdHis') . rand(100, 999);

        // Insertion du paiement
        $stmt = $pdo->prepare("INSERT INTO paiements (eleve_id, montant_paye, date_paiement, mois_couvert, mode_paiement, numero_quittance) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$eleve_id, $montant_paye, $date_paiement, $mois_couvert, $mode_paiement, $numero_quittance]);
        
        $last_inserted_id = $pdo->lastInsertId();
        
        $_SESSION['payment_success_flash'] = [
            'eleve_nom' => $eleve['nom'] . ' ' . $eleve['prenom'],
            'montant_paye' => $montant_paye,
            'numero_quittance' => $numero_quittance,
            'last_inserted_id' => $last_inserted_id
        ];

        header("Location: ajouter_paiement.php?eleve_id=" . $eleve_id . "&etablissement=" . $etablissement_id);
        exit;

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Récupération de la session flash de paiement
$payment_success = $_SESSION['payment_success_flash'] ?? null;
unset($_SESSION['payment_success_flash']);

$initials = strtoupper(substr($eleve['nom'], 0, 1) . substr($eleve['prenom'], 0, 1));
?>

<?php include 'includes/sidebar.php'; ?>

<div class="page-wrapper">

    <!-- En-tête de la page -->
    <div class="page-header-banner">
        <div class="header-main-info">
            <div class="breadcrumb-trail">
                <a href="dashboard.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-home me-1"></i> Tableau de bord
                </a>
                <span class="separator"><i class="fas fa-chevron-right"></i></span>
                <a href="classes.php?etablissement=<?= $etablissement_id ?>">Classes</a>
                <span class="separator"><i class="fas fa-chevron-right"></i></span>
                <a href="classe_detail.php?classe_id=<?= $eleve['classe_id'] ?>&etablissement=<?= $etablissement_id ?>"><?= htmlspecialchars($eleve['classe_nom']) ?></a>
                <span class="separator"><i class="fas fa-chevron-right"></i></span>
                <span>Caisse / Règlement</span>
            </div>
            <h1 class="page-title">
                <i class="fas fa-cash-register text-emerald me-2"></i>Terminal d'Encaissement
            </h1>
            <p class="page-desc">Enregistrez le versement et générez la quittance de règlement officielle.</p>
        </div>

        <div class="header-actions-group">
            <a href="classe_detail.php?classe_id=<?= $eleve['classe_id'] ?>&etablissement=<?= $etablissement_id ?>" class="btn btn-outline">
                <i class="fas fa-arrow-left me-1"></i> Annuler / Retour
            </a>
        </div>
    </div>

    <!-- Alertes -->
    <?php if (isset($error)): ?>
    <div class="alert alert-danger mb-4">
        <i class="fas fa-exclamation-triangle me-2"></i> Erreur : <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <!-- Bannière profil élève -->
    <div class="pupil-payment-hero">
        <div class="pupil-hero-profile">
            <div class="pupil-hero-avatar"><?= $initials ?></div>
            <div class="pupil-hero-details">
                <h3>
                    <?= htmlspecialchars($eleve['nom'] . ' ' . $eleve['prenom']) ?>
                    <span class="badge-subtle" style="background: rgba(255,255,255,0.15); color: #fff; font-size: 0.75rem;">
                        Classe : <?= htmlspecialchars($eleve['classe_nom']) ?>
                    </span>
                </h3>
                <div class="pupil-hero-meta">
                    <span><i class="fas fa-phone-alt me-1"></i> Contact : <strong><?= htmlspecialchars($eleve['tel_parent'] ?? 'Non renseigné') ?></strong></span>
                    <span>•</span>
                    <span>Établissement : <strong><?= htmlspecialchars($eleve['etablissement_nom']) ?></strong></span>
                </div>
            </div>
        </div>

        <div class="pupil-hero-metrics">
            <div class="pupil-metric-pill">
                <span class="lbl">Frais Scolaires</span>
                <span class="val"><?= number_format($eleve['frais_scolaires'], 0, ',', ' ') ?> FCFA</span>
            </div>
            <div class="pupil-metric-pill">
                <span class="lbl">Déjà Encaissé</span>
                <span class="val text-emerald"><?= number_format($eleve['total_deja_paye'], 0, ',', ' ') ?> FCFA</span>
            </div>
            <div class="pupil-metric-pill highlight">
                <span class="lbl">Solde Restant</span>
                <span class="val"><?= number_format(max(0, $eleve['reste_a_payer']), 0, ',', ' ') ?> FCFA</span>
            </div>
        </div>
    </div>

    <!-- Modal Fenêtre Pop-up Succès de Paiement -->
    <?php if ($payment_success): ?>
    <div id="paymentSuccessModal" class="dg-modal-overlay is-open" role="dialog" aria-modal="true">
        <div class="dg-modal-box" style="max-width: 480px;">
            <div class="dg-modal-icon-wrapper">
                <div class="dg-modal-icon" style="background: linear-gradient(135deg, #dcfce7 0%, #a7f3d0 100%); color: #059669; box-shadow: 0 6px 20px rgba(5, 150, 105, 0.25);">
                    <i class="fas fa-check-circle" style="font-size: 2rem;"></i>
                </div>
            </div>
            <div class="dg-modal-body">
                <h3 class="dg-modal-title" style="color: #059669; font-size: 1.3rem;">Paiement Enregistré !</h3>
                <p class="dg-modal-message" style="margin-bottom: 12px; font-size: 0.92rem; color: #475569;">
                    Le versement pour <strong><?= htmlspecialchars($payment_success['eleve_nom']) ?></strong> a bien été validé.
                </p>

                <div style="background: #f8fafc; border: 1.5px dashed #cbd5e1; border-radius: 14px; padding: 14px; margin-bottom: 20px;">
                    <div style="font-size: 0.78rem; color: #64748b; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px;">Quittance N° <span class="text-primary"><?= $payment_success['numero_quittance'] ?></span></div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: #059669; margin-top: 4px;">
                        <?= number_format($payment_success['montant_paye'], 0, ',', ' ') ?> FCFA
                    </div>
                </div>
            </div>

            <div class="d-flex flex-column gap-2">
                <a href="generer_quittance.php?paiement_id=<?= $payment_success['last_inserted_id'] ?>&etablissement=<?= $etablissement_id ?>&action=print" 
                   class="btn btn-primary w-100" target="_blank" style="padding: 0.75rem; font-weight: 700; border-radius: 12px;">
                    <i class="fas fa-print me-2"></i> Imprimer la Quittance
                </a>
                <a href="generer_quittance.php?paiement_id=<?= $payment_success['last_inserted_id'] ?>&etablissement=<?= $etablissement_id ?>&action=pdf" 
                   class="btn btn-success w-100" target="_blank" style="padding: 0.75rem; font-weight: 700; border-radius: 12px;">
                    <i class="fas fa-file-pdf me-2"></i> Télécharger le PDF
                </a>
                <button type="button" class="btn btn-outline w-100 mt-1" onclick="closeSuccessModal()" style="border-radius: 12px;">
                    <i class="fas fa-times me-1"></i> Fermer cette fenêtre
                </button>
            </div>
        </div>
    </div>

    <script>
        document.body.style.overflow = 'hidden';
        function closeSuccessModal() {
            const modal = document.getElementById('paymentSuccessModal');
            if (modal) modal.classList.remove('is-open');
            document.body.style.overflow = '';
        }
    </script>
    <?php endif; ?>

    <!-- Formulaire si Reste à payer > 0 -->
    <?php if ($eleve['reste_a_payer'] > 0): ?>
    <form method="POST" id="paymentTerminalForm">
        <div class="form-layout-split">

            <!-- Colonne Gauche : Formulaire principal de caisse -->
            <div class="form-card">
                <div class="form-section-title">
                    <div class="stat-icon-wrapper bg-gradient-emerald" style="width: 32px; height: 32px; font-size: 0.85rem;">
                        <i class="fas fa-coins"></i>
                    </div>
                    <span>Détails de la Transaction</span>
                </div>

                <!-- Champ Montant Principal -->
                <div class="form-group mb-3">
                    <label for="montant_paye" class="form-label" style="font-size: 0.9rem; font-weight: 800;">
                        Montant à Encaisser (FCFA) <span class="text-danger">*</span>
                    </label>
                    <div class="input-icon-group">
                        <i class="fas fa-money-bill-wave text-emerald" style="font-size: 1.1rem;"></i>
                        <input type="number" class="form-input" id="montant_paye" name="montant_paye" 
                               min="1" max="<?= $eleve['reste_a_payer'] ?>" step="any"
                               value="<?= $_POST['montant_paye'] ?? '' ?>" required
                               placeholder="0 FCFA"
                               style="font-size: 1.3rem; font-weight: 800; color: #059669; height: 54px;"
                               oninput="updateLiveTicket()">
                    </div>
                </div>

                <!-- Raccourcis de Montant -->
                <div class="mb-4">
                    <span class="sub-text fw-bold d-block mb-1" style="font-size: 0.78rem; color: var(--muted);">
                        <i class="fas fa-magic text-primary me-1"></i> Saisie rapide par raccourci :
                    </span>
                    <div class="amount-shortcuts-grid">
                        <button type="button" class="btn-chip-shortcut" onclick="setAmountShortcut(10000)">10 000 FCFA</button>
                        <button type="button" class="btn-chip-shortcut" onclick="setAmountShortcut(25000)">25 000 FCFA</button>
                        <button type="button" class="btn-chip-shortcut" onclick="setAmountShortcut(50000)">50 000 FCFA</button>
                        <button type="button" class="btn-chip-shortcut" onclick="setAmountShortcut(75000)">75 000 FCFA</button>
                        <button type="button" class="btn-chip-shortcut full-settle" onclick="setAmountShortcut(<?= $eleve['reste_a_payer'] ?>)">
                            ⚡ Régler la totalité du solde (<?= number_format($eleve['reste_a_payer'], 0, ',', ' ') ?> FCFA)
                        </button>
                    </div>
                </div>

                <div class="grid-2 mb-4">
                    <div class="form-group">
                        <label for="date_paiement" class="form-label">Date du Règlement <span class="text-danger">*</span></label>
                        <div class="input-icon-group">
                            <i class="fas fa-calendar-alt"></i>
                            <input type="date" class="form-input" id="date_paiement" name="date_paiement"
                                   value="<?= $_POST['date_paiement'] ?? date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="mode_paiement" class="form-label">Mode de Règlement <span class="text-danger">*</span></label>
                        <div class="input-icon-group">
                            <i class="fas fa-credit-card"></i>
                            <select class="form-select" id="mode_paiement" name="mode_paiement" onchange="updateLiveTicket()">
                                <option value="Espèces" <?= ($_POST['mode_paiement'] ?? 'Espèces') == 'Espèces' ? 'selected' : '' ?>>Espèces (Cash)</option>
                                <option value="Mobile Money" <?= ($_POST['mode_paiement'] ?? '') == 'Mobile Money' ? 'selected' : '' ?>>Mobile Money (Orange / Wave / MTN)</option>
                                <option value="Chèque" <?= ($_POST['mode_paiement'] ?? '') == 'Chèque' ? 'selected' : '' ?>>Chèque Bancaire</option>
                                <option value="Virement" <?= ($_POST['mode_paiement'] ?? '') == 'Virement' ? 'selected' : '' ?>>Virement Bancaire</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-group mb-3">
                    <label for="mois_couvert" class="form-label">Libellé / Période Couverte</label>
                    <div class="input-icon-group">
                        <i class="fas fa-bookmark"></i>
                        <input type="text" class="form-input" id="mois_couvert" name="mois_couvert"
                               value="<?= htmlspecialchars($_POST['mois_couvert'] ?? 'Frais Scolaires ' . date('Y')) ?>" 
                               placeholder="Ex: Frais Scolaires Trimestre 1">
                    </div>
                </div>
            </div>

            <!-- Colonne Droite : Ticket Quittance en temps réel -->
            <div class="digital-ticket-card" style="position: sticky; top: 84px;">
                <div class="ticket-header-strip">
                    <h4>Quittance de Paiement</h4>
                    <span><?= htmlspecialchars($eleve['etablissement_nom']) ?></span>
                </div>

                <div class="ticket-amount-box">
                    <div class="ticket-lbl">Montant à Encaisser</div>
                    <div id="ticketAmount" class="ticket-val">0 FCFA</div>
                </div>

                <div class="mb-3">
                    <div class="ticket-line-item">
                        <span class="lbl">Élève :</span>
                        <span class="val"><?= htmlspecialchars($eleve['nom'] . ' ' . $eleve['prenom']) ?></span>
                    </div>
                    <div class="ticket-line-item">
                        <span class="lbl">Classe :</span>
                        <span class="val"><?= htmlspecialchars($eleve['classe_nom']) ?></span>
                    </div>
                    <div class="ticket-line-item">
                        <span class="lbl">Mode choisit :</span>
                        <span id="ticketMode" class="val">Espèces</span>
                    </div>
                    <div class="ticket-line-item">
                        <span class="lbl">Nouveau Reste à Payer :</span>
                        <span id="ticketNewBalance" class="val text-amber" style="font-weight: 800;"><?= number_format($eleve['reste_a_payer'], 0, ',', ' ') ?> FCFA</span>
                    </div>
                </div>

                <div class="pt-3 border-top">
                    <button type="submit" class="btn btn-success w-100" style="padding: 0.85rem; font-size: 1rem; font-weight: 800; border-radius: 14px;">
                        <i class="fas fa-check-circle me-2"></i> Encaisser &amp; Imprimer Quittance
                    </button>
                </div>
            </div>

        </div>
    </form>
    <?php else: ?>
    <div class="form-card text-center py-5">
        <div class="empty-icon text-emerald mx-auto mb-3" style="background: #dcfce7; width: 64px; height: 64px; font-size: 1.6rem;">
            <i class="fas fa-check-double text-emerald"></i>
        </div>
        <h3 class="fw-bold text-dark mb-2">Paiement Intégralement Soldé !</h3>
        <p class="sub-text mb-4">Cet élève a déjà réglé la totalité de ses frais scolaires (<?= number_format($eleve['frais_scolaires'], 0, ',', ' ') ?> FCFA).</p>
        <a href="paiements_eleve.php?eleve_id=<?= $eleve_id ?>&etablissement=<?= $etablissement_id ?>" class="btn btn-primary">
            <i class="fas fa-receipt me-1"></i> Voir le Journal des Quittances
        </a>
    </div>
    <?php endif; ?>

</div>

<script>
const currentReste = <?= floatval($eleve['reste_a_payer']) ?>;

function setAmountShortcut(val) {
    const finalVal = Math.min(val, currentReste);
    document.getElementById('montant_paye').value = finalVal;
    updateLiveTicket();
}

function updateLiveTicket() {
    const input = document.getElementById('montant_paye');
    const val = parseFloat(input.value) || 0;
    const modeSelect = document.getElementById('mode_paiement');
    const selectedMode = modeSelect.options[modeSelect.selectedIndex].text;

    const newBalance = Math.max(0, currentReste - val);

    document.getElementById('ticketAmount').innerText = new Intl.NumberFormat('fr-FR').format(val) + ' FCFA';
    document.getElementById('ticketMode').innerText = selectedMode;
    document.getElementById('ticketNewBalance').innerText = new Intl.NumberFormat('fr-FR').format(newBalance) + ' FCFA';
}

document.addEventListener('DOMContentLoaded', updateLiveTicket);
</script>

<?php include 'includes/footer.php'; ?>