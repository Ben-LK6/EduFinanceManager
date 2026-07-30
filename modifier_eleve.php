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

// Traitement du formulaire
if ($_POST) {
    try {
        $nom = trim($_POST['nom']);
        $prenom = trim($_POST['prenom']);
        $date_naissance = $_POST['date_naissance'];
        $tel_parent = trim($_POST['tel_parent']);
        $email_parent = trim($_POST['email_parent'] ?? '');
        $classe_id = $_POST['classe_id'];

        // Validation
        if (empty($nom) || empty($prenom) || empty($classe_id)) {
            throw new Exception("Tous les champs obligatoires doivent être remplis.");
        }

        // Mise à jour
        $stmt = $pdo->prepare("UPDATE eleves SET nom = ?, prenom = ?, date_naissance = ?, tel_parent = ?, email_parent = ?, classe_id = ? WHERE id = ?");
        $stmt->execute([$nom, $prenom, $date_naissance, $tel_parent, $email_parent, $classe_id, $eleve_id]);

        $success = "Informations de l'élève modifiées avec succès !";
        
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
                <a href="classe_detail.php?classe_id=<?= $eleve['classe_id'] ?>&etablissement=<?= $etablissement_id ?>">
                    <?= htmlspecialchars($eleve['classe_nom']) ?>
                </a>
                <span class="separator"><i class="fas fa-chevron-right"></i></span>
                <span>Modifier l'Élève</span>
            </div>
            <h1 class="page-title">
                <i class="fas fa-user-edit text-primary me-2"></i>Modification d'un Élève
            </h1>
            <p class="page-desc">Mettez à jour les coordonnées et la classe de <strong><?= htmlspecialchars($eleve['nom'] . ' ' . $eleve['prenom']) ?></strong>.</p>
        </div>

        <div class="header-actions-group">
            <a href="classe_detail.php?classe_id=<?= $eleve['classe_id'] ?>&etablissement=<?= $etablissement_id ?>" class="btn btn-outline">
                <i class="fas fa-arrow-left me-1"></i> Annuler
            </a>
        </div>
    </div>

    <!-- Alertes -->
    <?php if (isset($error)): ?>
    <div class="alert alert-danger mb-4">
        <i class="fas fa-exclamation-triangle me-2"></i> Erreur : <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
    <div class="alert alert-success mb-4">
        <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($success) ?>
    </div>
    <?php endif; ?>

    <div class="form-card" style="max-width: 820px; margin: 0 auto;">
        <form method="POST">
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
                               value="<?= htmlspecialchars($eleve['nom']) ?>" placeholder="Ex: KOUASSI">
                    </div>
                </div>

                <div class="form-group">
                    <label for="prenom" class="form-label">Prénom(s) <span class="text-danger">*</span></label>
                    <div class="input-icon-group">
                        <i class="fas fa-signature"></i>
                        <input type="text" class="form-input" id="prenom" name="prenom" required
                               value="<?= htmlspecialchars($eleve['prenom']) ?>" placeholder="Ex: Jean-Marc">
                    </div>
                </div>
            </div>

            <div class="grid-2 mb-4">
                <div class="form-group">
                    <label for="date_naissance" class="form-label">Date de Naissance</label>
                    <div class="input-icon-group">
                        <i class="fas fa-calendar-alt"></i>
                        <input type="date" class="form-input" id="date_naissance" name="date_naissance"
                               value="<?= $eleve['date_naissance'] ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="tel_parent" class="form-label">Téléphone du Parent / Tuteur</label>
                    <div class="input-icon-group">
                        <i class="fas fa-phone-alt"></i>
                        <input type="tel" class="form-input" id="tel_parent" name="tel_parent"
                               value="<?= htmlspecialchars($eleve['tel_parent'] ?? '') ?>" placeholder="+229 01 XX XX XX XX">
                    </div>
                </div>
            </div>

            <div class="form-group mb-4">
                <label for="email_parent" class="form-label">
                    <i class="fas fa-envelope text-primary me-1"></i> Email du Parent / Tuteur
                    <span class="sub-text" style="font-size:0.76rem; font-weight:600; color:#94a3b8; margin-left:6px;">(Optionnel — pour envoi de quittances)</span>
                </label>
                <div class="input-icon-group">
                    <i class="fas fa-at"></i>
                    <input type="email" class="form-input" id="email_parent" name="email_parent"
                           value="<?= htmlspecialchars($eleve['email_parent'] ?? '') ?>" placeholder="parent@gmail.com">
                </div>
            </div>

            <div class="form-section-title mt-4">
                <div class="stat-icon-wrapper bg-gradient-indigo" style="width: 32px; height: 32px; font-size: 0.85rem;">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <span>Affectation Scolaire</span>
            </div>

            <div class="form-group mb-4">
                <label for="classe_id" class="form-label">Classe d'affectation <span class="text-danger">*</span></label>
                <div class="input-icon-group">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <select class="form-select" id="classe_id" name="classe_id" required>
                        <?php foreach($classes as $c): ?>
                        <option value="<?= $c['id'] ?>" 
                            <?= $eleve['classe_id'] == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nom']) ?> — Frais : <?= number_format($c['frais_scolaires'], 0, ',', ' ') ?> FCFA
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center pt-3 mt-4" style="border-top: 1px solid var(--border);">
                <?php $eleve_fullname_safe = htmlspecialchars($eleve['nom'] . ' ' . $eleve['prenom'], ENT_QUOTES); ?>
                <button type="button" class="btn btn-danger btn-sm"
                   onclick="openDangerModal(
                       'supprimer_eleve.php?eleve_id=<?= $eleve_id ?>&etablissement=<?= $etablissement_id ?>',
                       'Supprimer l\'élève',
                       'Vous allez supprimer définitivement <?= $eleve_fullname_safe ?>. Cette action est irréversible et toutes les données de cet élève seront perdues.'
                   )">
                    <i class="fas fa-trash-alt me-1"></i> Supprimer cet élève
                </button>

                <div class="d-flex gap-2">
                    <a href="classe_detail.php?classe_id=<?= $eleve['classe_id'] ?>&etablissement=<?= $etablissement_id ?>" class="btn btn-outline">
                        Annuler
                    </a>
                    <button type="submit" class="btn btn-primary" style="padding: 0.65rem 1.6rem;">
                        <i class="fas fa-save me-1"></i> Enregistrer les Modifications
                    </button>
                </div>
            </div>
        </form>
    </div>

</div>

<?php include 'includes/footer.php'; ?>