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

// Récupérer les classes de cet établissement avec nombre d'élèves
$stmt = $pdo->prepare("
    SELECT c.*, COUNT(e.id) as total_eleves 
    FROM classes c 
    LEFT JOIN eleves e ON c.id = e.classe_id 
    WHERE c.etablissement_id = ? 
    GROUP BY c.id 
    ORDER BY 
        CASE 
            WHEN c.nom LIKE '%PS%' OR c.nom LIKE '%Petite%' THEN 1
            WHEN c.nom LIKE '%MS%' OR c.nom LIKE '%Moyenne%' THEN 2
            WHEN c.nom LIKE '%GS%' OR c.nom LIKE '%Grande%' THEN 3
            WHEN c.nom LIKE '%CI%' THEN 4
            WHEN c.nom LIKE '%CP1%' THEN 5
            WHEN c.nom LIKE '%CP2%' THEN 6
            WHEN c.nom LIKE '%CP%' THEN 7
            WHEN c.nom LIKE '%CE1%' THEN 8
            WHEN c.nom LIKE '%CE2%' THEN 9
            WHEN c.nom LIKE '%CM1%' THEN 10
            WHEN c.nom LIKE '%CM2%' THEN 11
            WHEN c.nom LIKE '%6%' THEN 12
            WHEN c.nom LIKE '%5%' THEN 13
            WHEN c.nom LIKE '%4%' THEN 14
            WHEN c.nom LIKE '%3%' THEN 15
            WHEN c.nom LIKE '%2%' THEN 16
            WHEN c.nom LIKE '%1%' THEN 17
            WHEN c.nom LIKE '%Tle%' OR c.nom LIKE '%Terminale%' THEN 18
            ELSE 99 
        END,
        c.nom ASC
");
$stmt->execute([$etablissement_id]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Traitement du formulaire
$success_data = null;
if ($_POST) {
    try {
        $nom = trim($_POST['nom']);
        $prenom = trim($_POST['prenom']);
        $date_naissance = $_POST['date_naissance'];
        $tel_parent = trim($_POST['tel_parent']);
        $email_parent = trim($_POST['email_parent'] ?? '');
        $classe_id_selected = $_POST['classe_id'];

        // Validation
        if (empty($nom) || empty($prenom) || empty($classe_id_selected)) {
            throw new Exception("Veuillez remplir tous les champs obligatoires (Nom, Prénom et Classe).");
        }

        // Insertion
        $stmt = $pdo->prepare("INSERT INTO eleves (classe_id, nom, prenom, date_naissance, tel_parent, email_parent) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$classe_id_selected, $nom, $prenom, $date_naissance, $tel_parent, $email_parent]);
        $new_eleve_id = $pdo->lastInsertId();

        // Récupérer le nom de la classe pour la modale
        $stmtClasse = $pdo->prepare("SELECT nom FROM classes WHERE id = ?");
        $stmtClasse->execute([$classe_id_selected]);
        $classe_info = $stmtClasse->fetch(PDO::FETCH_ASSOC);

        // Stocker les données de succès en session et rediriger (PRG pattern)
        $_SESSION['inscription_success_flash'] = [
            'nom'         => strtoupper($nom),
            'prenom'      => ucwords(strtolower($prenom)),
            'classe_nom'  => $classe_info['nom'] ?? '',
            'classe_id'   => $classe_id_selected,
            'tel'         => $tel_parent,
            'eleve_id'    => $new_eleve_id,
        ];

        header("Location: ajouter_eleve.php?etablissement=" . $etablissement_id . "&classe_id=" . $classe_id_selected);
        exit;

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Récupération de la session flash d'inscription
$success_data = $_SESSION['inscription_success_flash'] ?? null;
unset($_SESSION['inscription_success_flash']);
?>

<?php include 'includes/sidebar.php'; ?>

<div class="page-wrapper">

    <!-- En-tête -->
    <div class="page-header-banner">
        <div class="header-main-info">
            <div class="breadcrumb-trail">
                <a href="dashboard.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-home me-1"></i> Tableau de bord
                </a>
                <span class="separator"><i class="fas fa-chevron-right"></i></span>
                <a href="classes.php?etablissement=<?= $etablissement_id ?>">Classes</a>
                <span class="separator"><i class="fas fa-chevron-right"></i></span>
                <span>Nouvel Élève</span>
            </div>
            <h1 class="page-title">
                <i class="fas fa-user-plus text-primary me-2"></i>Inscription d'un Élève
            </h1>
            <p class="page-desc">Ajoutez un nouvel élève au registre de l'établissement <strong><?= htmlspecialchars($etablissement['nom']) ?></strong>.</p>
        </div>

        <div class="header-actions-group">
            <a href="<?= $classe_id ? 'classe_detail.php?classe_id=' . $classe_id . '&etablissement=' . $etablissement_id : 'classes.php?etablissement=' . $etablissement_id ?>" class="btn btn-outline">
                <i class="fas fa-times me-1"></i> Annuler
            </a>
        </div>
    </div>

    <!-- Alertes -->
    <?php if (isset($error)): ?>
    <div class="alert alert-danger mb-4">
        <i class="fas fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <!-- Layout Split 2 Colonnes -->
    <div class="form-layout-split">
        
        <!-- Colonne Formulaire Principal -->
        <div class="form-card">
            <form method="POST" id="addPupilForm">
                
                <!-- Section 1 : État Civil -->
                <div class="form-section-title">
                    <div class="stat-icon-wrapper bg-gradient-blue" style="width: 32px; height: 32px; font-size: 0.85rem;">
                        <i class="fas fa-user"></i>
                    </div>
                    <span>Identité de l'Élève</span>
                </div>

                <div class="grid-2 mb-4">
                    <div class="form-group">
                        <label for="nom" class="form-label">Nom de Famille <span class="text-danger">*</span></label>
                        <div class="input-icon-group">
                            <i class="fas fa-user-tag"></i>
                            <input type="text" class="form-input" id="nom" name="nom" required 
                                   value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" placeholder="Ex: KOUASSI">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="prenom" class="form-label">Prénom(s) <span class="text-danger">*</span></label>
                        <div class="input-icon-group">
                            <i class="fas fa-signature"></i>
                            <input type="text" class="form-input" id="prenom" name="prenom" required
                                   value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>" placeholder="Ex: Yao Jean-Luc">
                        </div>
                    </div>
                </div>

                <div class="grid-2 mb-4">
                    <div class="form-group">
                        <label for="date_naissance" class="form-label">Date de Naissance</label>
                        <div class="input-icon-group">
                            <i class="fas fa-calendar-alt"></i>
                            <input type="date" class="form-input" id="date_naissance" name="date_naissance"
                                   value="<?= htmlspecialchars($_POST['date_naissance'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="tel_parent" class="form-label">Contact Parent / Tuteur</label>
                        <div class="input-icon-group">
                            <i class="fas fa-phone-alt"></i>
                            <input type="tel" class="form-input" id="tel_parent" name="tel_parent"
                                   value="<?= htmlspecialchars($_POST['tel_parent'] ?? '') ?>"
                                   placeholder="+229 01 XX XX XX XX"
                                   maxlength="20"
                                   oninput="formatBeninPhone(this)">
                        </div>
                    </div>
                </div>

                <!-- Email Parent (Optionnel) -->
                <div class="form-group mb-4">
                    <label for="email_parent" class="form-label">
                        <i class="fas fa-envelope text-primary me-1"></i> Email du Parent / Tuteur
                        <span class="sub-text" style="font-size:0.76rem; font-weight:600; color:#94a3b8; margin-left:6px;">(Optionnel — pour envoi de quittances)</span>
                    </label>
                    <div class="input-icon-group">
                        <i class="fas fa-at"></i>
                        <input type="email" class="form-input" id="email_parent" name="email_parent"
                               value="<?= htmlspecialchars($_POST['email_parent'] ?? '') ?>"
                               placeholder="parent@gmail.com">
                    </div>
                </div>

                <!-- Section 2 : Scolarité -->
                <div class="form-section-title mt-4">
                    <div class="stat-icon-wrapper bg-gradient-indigo" style="width: 32px; height: 32px; font-size: 0.85rem;">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <span>Affectation de Classe</span>
                </div>

                <div class="form-group mb-4">
                    <label for="classe_id" class="form-label">Sélectionner la Classe <span class="text-danger">*</span></label>
                    <div class="input-icon-group">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <select class="form-select" id="classe_id" name="classe_id" required onchange="updateClassPreview()">
                            <option value="" data-frais="0" data-nom="Aucune classe choisie">Choisir une classe...</option>
                            <?php foreach($classes as $c): ?>
                            <option value="<?= $c['id'] ?>" 
                                data-frais="<?= $c['frais_scolaires'] ?>"
                                data-nom="<?= htmlspecialchars($c['nom']) ?>"
                                data-eleves="<?= $c['total_eleves'] ?>"
                                <?= ((isset($_POST['classe_id']) && $_POST['classe_id'] == $c['id']) || $classe_id == $c['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nom']) ?> — Frais : <?= number_format($c['frais_scolaires'], 0, ',', ' ') ?> FCFA
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Actions du bas -->
                <div class="d-flex justify-content-end gap-3 pt-3 mt-4" style="border-top: 1px solid var(--border);">
                    <a href="<?= $classe_id ? 'classe_detail.php?classe_id=' . $classe_id . '&etablissement=' . $etablissement_id : 'classes.php?etablissement=' . $etablissement_id ?>" class="btn btn-outline">
                        Annuler
                    </a>
                    <button type="submit" class="btn btn-primary" style="padding: 0.65rem 1.6rem;">
                        <i class="fas fa-check-circle me-1"></i> Valider l'Inscription
                    </button>
                </div>
            </form>
        </div>

        <!-- Colonne Latérale : Carte d'Aperçu Exécutive -->
        <div class="form-card" style="position: sticky; top: 84px; background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);">
            <div class="form-section-title mb-3" style="border-bottom: none; padding-bottom: 0;">
                <i class="fas fa-receipt text-primary"></i>
                <span style="font-size: 0.95rem;">Fiche Tarifaire</span>
            </div>

            <div class="text-center py-3 my-2" style="background: var(--surface); border-radius: 16px; border: 1px solid var(--border); box-shadow: var(--shadow-sm);">
                <div class="stat-icon-glow icon-emerald mx-auto mb-2" style="width: 52px; height: 52px; font-size: 1.25rem;">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <h4 id="previewClassName" class="fw-bold text-dark mb-1" style="font-size: 1.1rem;">
                    Sélectionner une classe
                </h4>
                <span class="badge-subtle text-primary" style="font-size: 0.75rem;">
                    <?= htmlspecialchars($etablissement['nom']) ?>
                </span>
            </div>

            <div class="p-3 mb-3" style="background: #eef2ff; border-radius: 14px; border: 1px solid #dbeafe;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="sub-text" style="color: var(--muted); font-weight: 600;">Frais de scolarité :</span>
                    <strong id="previewClassFee" class="text-emerald" style="font-size: 1.2rem; font-weight: 800;">0 FCFA</strong>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="sub-text" style="color: var(--muted); font-weight: 600;">Élèves déjà inscrits :</span>
                    <strong id="previewClassPupils" class="text-primary" style="font-weight: 700;">--</strong>
                </div>
            </div>

            <div class="sub-text text-center" style="font-size: 0.78rem; color: var(--muted); line-height: 1.4;">
                <i class="fas fa-shield-alt text-emerald me-1"></i> Une fois validé, l'élève sera immédiatement disponible pour le suivi des règlements.
            </div>
        </div>

    </div>

</div>

<?php if ($success_data): ?>
<!-- ===== MODALE DE SUCCÈS D'INSCRIPTION ===== -->
<div class="dg-modal-overlay is-open" id="successInscriptionModal" role="dialog" aria-modal="true">
    <div class="dg-modal-box" style="max-width: 480px;">
        <div class="dg-modal-icon-wrapper">
            <div class="dg-modal-icon" style="background: linear-gradient(135deg, #dcfce7 0%, #a7f3d0 100%); color: #059669; box-shadow: 0 6px 20px rgba(5, 150, 105, 0.25);">
                <i class="fas fa-user-check" style="font-size: 2rem;"></i>
            </div>
        </div>
        
        <div class="dg-modal-body">
            <h3 class="dg-modal-title" style="color: #059669; font-size: 1.3rem;">Inscription Validée !</h3>
            <p class="dg-modal-message" style="margin-bottom: 16px; font-size: 0.92rem; color: #475569;">
                L'élève <strong><?= htmlspecialchars($success_data['prenom'] . ' ' . $success_data['nom']) ?></strong> a été inscrit avec succès en classe de <strong class="text-primary"><?= htmlspecialchars($success_data['classe_nom']) ?></strong>.
            </p>

            <div style="background: #f8fafc; border: 1.5px dashed #cbd5e1; border-radius: 14px; padding: 14px; margin-bottom: 20px; text-align: left;">
                <div style="display: flex; gap: 0.6rem; align-items: center; margin-bottom: 0.5rem;">
                    <i class="fas fa-id-badge" style="color: #059669; width: 18px;"></i>
                    <span style="font-size: 0.88rem; color: #334155;">Nom : <strong><?= htmlspecialchars($success_data['nom'] . ' ' . $success_data['prenom']) ?></strong></span>
                </div>
                <div style="display: flex; gap: 0.6rem; align-items: center; margin-bottom: 0.5rem;">
                    <i class="fas fa-chalkboard" style="color: #059669; width: 18px;"></i>
                    <span style="font-size: 0.88rem; color: #334155;">Classe : <strong><?= htmlspecialchars($success_data['classe_nom']) ?></strong></span>
                </div>
                <?php if ($success_data['tel']): ?>
                <div style="display: flex; gap: 0.6rem; align-items: center;">
                    <i class="fas fa-phone-alt" style="color: #059669; width: 18px;"></i>
                    <span style="font-size: 0.88rem; color: #334155;">Contact : <strong><?= htmlspecialchars($success_data['tel']) ?></strong></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="ajouter_eleve.php?etablissement=<?= $etablissement_id ?>&classe_id=<?= $success_data['classe_id'] ?>" 
               class="btn btn-outline" style="flex: 1; border-radius: 12px; font-weight: 700; padding: 0.7rem;">
                <i class="fas fa-user-plus me-1"></i> Inscrire un autre
            </a>
            <a href="classe_detail.php?classe_id=<?= $success_data['classe_id'] ?>&etablissement=<?= $etablissement_id ?>" 
               class="btn btn-primary" style="flex: 1; border-radius: 12px; font-weight: 700; padding: 0.7rem;">
                <i class="fas fa-list me-1"></i> Voir la Classe
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function updateClassPreview() {
    const select = document.getElementById('classe_id');
    const selectedOption = select.options[select.selectedIndex];
    
    const nom = selectedOption.getAttribute('data-nom') || 'Sélectionner une classe';
    const frais = parseInt(selectedOption.getAttribute('data-frais') || 0);
    const eleves = selectedOption.getAttribute('data-eleves') || '0';

    document.getElementById('previewClassName').innerText = nom;
    document.getElementById('previewClassFee').innerText = new Intl.NumberFormat('fr-FR').format(frais) + ' FCFA';
    document.getElementById('previewClassPupils').innerText = eleves + ' élève(s)';
}

document.addEventListener('DOMContentLoaded', updateClassPreview);

// Auto-format numéro Bénin (+229 01 XX XX XX XX)
function formatBeninPhone(input) {
    let v = input.value.replace(/[^\d+]/g, '');
    // Retire le + pour traitement, puis remet
    let digits = v.replace(/\+/g, '');
    let result = '';
    if (digits.startsWith('229')) {
        digits = digits.substring(3);
        result = '+229 ';
    } else {
        result = '+229 ';
    }
    // Format: XX XX XX XX (8 chiffres max après l'indicatif)
    let cleaned = digits.replace(/\D/g, '').substring(0, 10);
    let parts = cleaned.match(/.{1,2}/g) || [];
    result += parts.join(' ');
    input.value = result.trimEnd();
}
</script>

<?php include 'includes/footer.php'; ?>