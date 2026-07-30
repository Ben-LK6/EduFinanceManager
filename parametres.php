<?php
include 'includes/config.php';
include 'includes/header.php';

// Vérifier si un établissement est sélectionné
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

$error = null;

// 1. Modifier l'établissement
if (isset($_POST['modifier_etablissement'])) {
    try {
        $nouveau_nom    = trim($_POST['nom_etablissement']);
        $telephone      = trim($_POST['telephone_etablissement'] ?? '');
        $email          = trim($_POST['email_etablissement'] ?? '');
        $annee_scolaire = trim($_POST['annee_scolaire'] ?? '2025-2026');

        if (empty($nouveau_nom)) {
            throw new Exception("Le nom de l'établissement ne peut pas être vide.");
        }
        $stmt = $pdo->prepare("UPDATE etablissements SET nom = ?, telephone = ?, email = ?, annee_scolaire = ? WHERE id = ?");
        $stmt->execute([$nouveau_nom, $telephone, $email, $annee_scolaire, $etablissement_id]);

        $_SESSION['flash_success'] = "Les paramètres et l'année scolaire (" . htmlspecialchars($annee_scolaire) . ") ont été mis à jour avec succès.";
        header("Location: parametres.php?etablissement=" . $etablissement_id);
        exit;
    } catch (Exception $e) {
        $error = "Erreur modification : " . $e->getMessage();
    }
}

// 2. Ajouter une nouvelle classe
if (isset($_POST['ajouter_classe'])) {
    try {
        $nom_classe = trim($_POST['nom_classe']);
        $frais_classe = floatval($_POST['frais_classe']);
        
        if (empty($nom_classe)) {
            throw new Exception("Veuillez saisir un nom de classe valide.");
        }

        $stmt = $pdo->prepare("INSERT INTO classes (etablissement_id, nom, frais_scolaires) VALUES (?, ?, ?)");
        $stmt->execute([$etablissement_id, $nom_classe, $frais_classe]);

        $_SESSION['flash_success'] = "La classe « " . htmlspecialchars($nom_classe) . " » a été ajoutée avec un tarif de " . number_format($frais_classe, 0, ',', ' ') . " FCFA/an.";
        header("Location: parametres.php?etablissement=" . $etablissement_id);
        exit;
    } catch (Exception $e) {
        $error = "Erreur ajout classe : " . $e->getMessage();
    }
}

// 3. Modifier une classe
if (isset($_POST['modifier_classe'])) {
    try {
        $classe_id = $_POST['classe_id'];
        $nom_classe = trim($_POST['nom_classe']);
        $frais_classe = floatval($_POST['frais_classe']);
        
        if (empty($nom_classe)) {
            throw new Exception("Veuillez saisir un nom de classe valide.");
        }

        $stmt = $pdo->prepare("UPDATE classes SET nom = ?, frais_scolaires = ? WHERE id = ?");
        $stmt->execute([$nom_classe, $frais_classe, $classe_id]);

        $_SESSION['flash_success'] = "La classe « " . htmlspecialchars($nom_classe) . " » a été mise à jour avec un tarif de " . number_format($frais_classe, 0, ',', ' ') . " FCFA/an.";
        header("Location: parametres.php?etablissement=" . $etablissement_id);
        exit;
    } catch (Exception $e) {
        $error = "Erreur modification classe : " . $e->getMessage();
    }
}

// 4. Supprimer une classe
if (isset($_GET['supprimer_classe'])) {
    try {
        $classe_id = $_GET['supprimer_classe'];
        $stmt = $pdo->prepare("SELECT COUNT(*) as nb_eleves FROM eleves WHERE classe_id = ?");
        $stmt->execute([$classe_id]);
        $cCount = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($cCount['nb_eleves'] == 0) {
            $stmt = $pdo->prepare("DELETE FROM classes WHERE id = ?");
            $stmt->execute([$classe_id]);
            $_SESSION['flash_success'] = "La classe a bien été supprimée du registre.";
            header("Location: parametres.php?etablissement=" . $etablissement_id);
            exit;
        } else {
            $error = "Impossible de supprimer : des élèves sont encore inscrits dans cette classe.";
        }
    } catch (Exception $e) {
        $error = "Erreur suppression : " . $e->getMessage();
    }
}

// Récupération du message flash de succès
$success_msg = $_SESSION['flash_success'] ?? null;
unset($_SESSION['flash_success']);

// Liste des classes triées pédagogiquement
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
$classes_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_classes = count($classes_raw);
$classes = [];

foreach ($classes_raw as $c) {
    $stmtCount = $pdo->prepare("SELECT COUNT(*) as total FROM eleves WHERE classe_id = ?");
    $stmtCount->execute([$c['id']]);
    $c['nb_eleves'] = $stmtCount->fetch(PDO::FETCH_ASSOC)['total'];
    $classes[] = $c;
}
?>

<?php include 'includes/sidebar.php'; ?>

<div class="page-wrapper">
    
    <!-- En-tête de la page -->
    <div class="page-header-banner mb-4">
        <div class="header-main-info">
            <div class="breadcrumb-trail">
                <a href="dashboard.php?etablissement=<?= $etablissement_id ?>">
                    <i class="fas fa-home me-1"></i> Tableau de bord
                </a>
                <span class="separator"><i class="fas fa-chevron-right"></i></span>
                <span>Paramètres &amp; Configuration</span>
            </div>
            <h1 class="page-title">
                <i class="fas fa-cog text-primary me-2"></i>Paramètres &amp; Configuration
            </h1>
            <p class="page-desc">Gérez le nom de l'établissement et ajustez les tarifs scolaires de chaque classe.</p>
        </div>

        <div class="header-actions-group">
            <button type="button" class="btn btn-success" style="padding: 0.65rem 1.4rem; font-weight: 700;" onclick="openAddClassModal()">
                <i class="fas fa-plus-circle me-1"></i> Nouvelle Classe
            </button>
        </div>
    </div>

    <!-- Alerte d'erreur -->
    <?php if ($error): ?>
        <div class="alert alert-danger mb-4">
            <i class="fas fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- SECTION 1 : IDENTITÉ DE L'ÉTABLISSEMENT (ÉPURÉE ET SOIGNÉE) -->
    <div class="section-block mb-4">
        <div class="form-card" style="background: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow-sm); border-radius: 18px; padding: 22px 28px;">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-wrapper bg-gradient-blue" style="width: 52px; height: 52px; font-size: 1.3rem; border-radius: 14px; flex-shrink: 0;">
                        <i class="fas fa-school"></i>
                    </div>
                    <div>
                        <div class="sub-text" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 800; color: var(--muted); letter-spacing: 0.05em;">Établissement Scolaire</div>
                        <h2 class="fw-bold text-dark m-0" style="font-size: 1.35rem; letter-spacing: -0.02em;">
                            <?= htmlspecialchars($etablissement['nom']) ?>
                        </h2>
                        <div class="d-flex gap-3 align-items-center flex-wrap mt-1" style="font-size: 0.82rem; color: #64748b;">
                            <span class="badge" style="background:#e0e7ff; color:#4f46e5; font-weight:800; padding:3px 10px; border-radius:999px;">
                                <i class="fas fa-calendar-alt me-1"></i> Année Académique : <?= htmlspecialchars($etablissement['annee_scolaire'] ?? '2025-2026') ?>
                            </span>
                            <?php if (!empty($etablissement['telephone'])): ?>
                                <span><i class="fas fa-phone-alt text-primary me-1"></i><?= htmlspecialchars($etablissement['telephone']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($etablissement['email'])): ?>
                                <span><i class="fas fa-envelope text-primary me-1"></i><?= htmlspecialchars($etablissement['email']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Bouton Ouvrant la Modale Pop-up de Modification -->
                <button type="button" class="btn btn-outline" style="border-radius: 12px; font-weight: 700; padding: 0.6rem 1.2rem;" onclick="openEditEtabModal()">
                    <i class="fas fa-pen-to-square me-1 text-primary"></i> Modifier l'établissement
                </button>
            </div>
        </div>
    </div>

    <!-- SECTION 2 : TABLEAU DES CLASSES (ÉPURÉ) -->
    <div class="section-block">
        <div class="block-title d-flex justify-content-between align-items-center mb-3">
            <div class="d-flex align-items-center gap-2">
                <i class="fas fa-chalkboard text-primary"></i>
                <h2 class="m-0" style="font-size: 1.1rem; font-weight: 800;">Classes &amp; Tarification Scolaire</h2>
            </div>
            <span class="badge-subtle" style="font-weight: 700; font-size: 0.8rem;"><?= $total_classes ?> classe(s) au total</span>
        </div>

        <div class="table-container" style="box-shadow: var(--shadow-sm); border-radius: var(--radius-md);">
            <?php if ($total_classes > 0): ?>
            <table class="custom-table responsive-table">
                <thead>
                    <tr>
                        <th>Nom de la Classe</th>
                        <th>Tarif Scolaire Annuel</th>
                        <th>Nombre d'Élèves</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($classes as $c): ?>
                    <tr>
                        <td data-label="Nom de la Classe">
                            <div class="d-flex align-items-center gap-3">
                                <div class="stat-icon-wrapper bg-gradient-indigo" style="width: 36px; height: 36px; font-size: 0.9rem; border-radius: 10px;">
                                    <i class="fas fa-graduation-cap"></i>
                                </div>
                                <strong class="text-dark" style="font-size: 1.02rem;"><?= htmlspecialchars($c['nom']) ?></strong>
                            </div>
                        </td>

                        <td data-label="Tarif Scolaire Annuel">
                            <span class="text-emerald fw-bold" style="font-size: 1.05rem;">
                                <?= number_format($c['frais_scolaires'], 0, ',', ' ') ?> FCFA
                            </span> <small class="sub-text">/ an</small>
                        </td>

                        <td data-label="Nombre d'Élèves">
                            <span class="badge-subtle text-primary fw-bold" style="font-size: 0.85rem;">
                                <i class="fas fa-users me-1"></i> <?= $c['nb_eleves'] ?> élève(s)
                            </span>
                        </td>

                        <td data-label="Actions" class="text-end">
                            <div class="table-actions">
                                <!-- Bouton Éditer (Modale Pop-up) -->
                                <button type="button" class="btn-action-icon primary" title="Modifier la classe"
                                        onclick="openEditClassModal(<?= $c['id'] ?>, '<?= addslashes(htmlspecialchars($c['nom'])) ?>', <?= $c['frais_scolaires'] ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>

                                <?php if ($c['nb_eleves'] == 0): ?>
                                <?php $nomClasseJs = addslashes(htmlspecialchars($c['nom'])); ?>
                                <a href="parametres.php?etablissement=<?= $etablissement_id ?>&supprimer_classe=<?= $c['id'] ?>" 
                                   class="btn-action-icon danger" title="Supprimer la classe"
                                   onclick="event.preventDefault(); openDangerModal(
                                       'parametres.php?etablissement=<?= $etablissement_id ?>&supprimer_classe=<?= $c['id'] ?>',
                                       'Supprimer la classe <?= $nomClasseJs ?>',
                                       'Vous allez supprimer définitivement la classe <?= $nomClasseJs ?>. Cette action est irréversible.'
                                   )">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                                <?php else: ?>
                                <button class="btn-action-icon disabled" title="Impossible de supprimer : <?= $c['nb_eleves'] ?> élève(s) inscrit(s)" disabled>
                                    <i class="fas fa-lock"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state-box">
                <div class="empty-icon"><i class="fas fa-folder-open"></i></div>
                <h3>Aucune classe répertoriée</h3>
                <p>Cliquez sur le bouton ci-dessous pour ajouter la première classe de cet établissement.</p>
                <button type="button" class="btn btn-success mt-3" style="padding: 0.65rem 1.4rem; font-weight: 700;" onclick="openAddClassModal()">
                    <i class="fas fa-plus-circle me-1"></i> Créer la Première Classe
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- ═══════════════════════════════════════════════
     MODALE POP-UP : MODIFIER L'ÉTABLISSEMENT
═══════════════════════════════════════════════ -->
<div class="dg-modal-overlay" id="editEtabModal" role="dialog" aria-modal="true">
    <div class="dg-modal-box" style="max-width: 480px;">
        <div class="dg-modal-icon-wrapper">
            <div class="dg-modal-icon" style="background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); color: #2563eb; box-shadow: 0 6px 20px rgba(37, 99, 235, 0.25);">
                <i class="fas fa-school" style="font-size: 1.8rem;"></i>
            </div>
        </div>

        <div class="dg-modal-body">
            <h3 class="dg-modal-title" style="color: #1e293b; font-size: 1.3rem;">Modifier l'Établissement</h3>
            <p class="dg-modal-message" style="margin-bottom: 20px; font-size: 0.88rem; color: #64748b;">
                Saisissez le nouveau nom officiel de votre établissement scolaire.
            </p>

            <form method="POST" id="formEditEtab">
                <div class="form-group mb-3 text-start">
                    <label for="nom_etablissement" class="form-label" style="font-weight: 700;">Nom Officiel <span class="text-danger">*</span></label>
                    <div class="input-icon-group">
                        <i class="fas fa-university"></i>
                        <input type="text" class="form-input" id="nom_etablissement" name="nom_etablissement" 
                               value="<?= htmlspecialchars($etablissement['nom']) ?>" required>
                    </div>
                </div>

                <div class="form-group mb-3 text-start">
                    <label for="annee_scolaire" class="form-label" style="font-weight: 700;">Année Académique En Cours <span class="text-danger">*</span></label>
                    <div class="input-icon-group">
                        <i class="fas fa-calendar-alt"></i>
                        <input type="text" class="form-input" id="annee_scolaire" name="annee_scolaire" 
                               value="<?= htmlspecialchars($etablissement['annee_scolaire'] ?? '2025-2026') ?>" placeholder="Ex: 2025-2026" required>
                    </div>
                </div>

                <div class="form-group mb-3 text-start">
                    <label for="telephone_etablissement" class="form-label" style="font-weight: 700;">Téléphone Officiel</label>
                    <div class="input-icon-group">
                        <i class="fas fa-phone"></i>
                        <input type="tel" class="form-input" id="telephone_etablissement" name="telephone_etablissement" 
                               value="<?= htmlspecialchars($etablissement['telephone'] ?? '') ?>" placeholder="+229 01 XX XX XX XX">
                    </div>
                </div>

                <div class="form-group mb-4 text-start">
                    <label for="email_etablissement" class="form-label" style="font-weight: 700;">Email Officiel / Gmail</label>
                    <div class="input-icon-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" class="form-input" id="email_etablissement" name="email_etablissement" 
                               value="<?= htmlspecialchars($etablissement['email'] ?? '') ?>" placeholder="contact@ecole.com">
                    </div>
                </div>

                <div class="d-flex gap-2 pt-2">
                    <button type="button" class="btn btn-outline" style="flex: 1; border-radius: 12px;" onclick="closeEditEtabModal()">
                        Annuler
                    </button>
                    <button type="submit" name="modifier_etablissement" class="btn btn-primary" style="flex: 1; border-radius: 12px; font-weight: 700;">
                        <i class="fas fa-save me-1"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════
     MODALE POP-UP : AJOUTER UNE NOUVELLE CLASSE
═══════════════════════════════════════════════ -->
<div class="dg-modal-overlay" id="addClassModal" role="dialog" aria-modal="true">
    <div class="dg-modal-box" style="max-width: 480px;">
        <div class="dg-modal-icon-wrapper">
            <div class="dg-modal-icon" style="background: linear-gradient(135deg, #dcfce7 0%, #a7f3d0 100%); color: #059669; box-shadow: 0 6px 20px rgba(5, 150, 105, 0.25);">
                <i class="fas fa-plus-circle" style="font-size: 2rem;"></i>
            </div>
        </div>

        <div class="dg-modal-body">
            <h3 class="dg-modal-title" style="color: #1e293b; font-size: 1.3rem;">Ajouter une Classe</h3>
            <p class="dg-modal-message" style="margin-bottom: 20px; font-size: 0.88rem; color: #64748b;">
                Configurez le nom et les frais de scolarité annuels pour la nouvelle classe.
            </p>

            <form method="POST" id="formAddClass">
                <div class="form-group mb-3 text-start">
                    <label for="add_nom_classe" class="form-label" style="font-weight: 700;">Nom de la Classe <span class="text-danger">*</span></label>
                    <div class="input-icon-group">
                        <i class="fas fa-graduation-cap"></i>
                        <input type="text" class="form-input" id="add_nom_classe" name="nom_classe" 
                               placeholder="Ex: 6ème A, CI, CP1..." required>
                    </div>
                </div>

                <div class="form-group mb-4 text-start">
                    <label for="add_frais_classe" class="form-label" style="font-weight: 700;">Tarif Scolaire Annuel (FCFA) <span class="text-danger">*</span></label>
                    <div class="input-icon-group">
                        <i class="fas fa-coins"></i>
                        <input type="number" class="form-input" id="add_frais_classe" name="frais_classe" 
                               placeholder="Ex: 120000" min="0" step="1000" required>
                    </div>
                </div>

                <div class="d-flex gap-2 pt-2">
                    <button type="button" class="btn btn-outline" style="flex: 1; border-radius: 12px;" onclick="closeAddClassModal()">
                        Annuler
                    </button>
                    <button type="submit" name="ajouter_classe" class="btn btn-success" style="flex: 1; border-radius: 12px; font-weight: 700;">
                        <i class="fas fa-check me-1"></i> Créer la Classe
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════
     MODALE POP-UP : MODIFIER UNE CLASSE
═══════════════════════════════════════════════ -->
<div class="dg-modal-overlay" id="editClassModal" role="dialog" aria-modal="true">
    <div class="dg-modal-box" style="max-width: 480px;">
        <div class="dg-modal-icon-wrapper">
            <div class="dg-modal-icon" style="background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%); color: #4f46e5; box-shadow: 0 6px 20px rgba(79, 70, 229, 0.25);">
                <i class="fas fa-pen-to-square" style="font-size: 1.8rem;"></i>
            </div>
        </div>

        <div class="dg-modal-body">
            <h3 class="dg-modal-title" style="color: #1e293b; font-size: 1.3rem;">Modifier la Classe</h3>
            <p class="dg-modal-message" style="margin-bottom: 20px; font-size: 0.88rem; color: #64748b;">
                Ajustez l'intitulé et le montant des frais scolaires pour cette classe.
            </p>

            <form method="POST" id="formEditClass">
                <input type="hidden" id="edit_classe_id" name="classe_id">

                <div class="form-group mb-3 text-start">
                    <label for="edit_nom_classe" class="form-label" style="font-weight: 700;">Nom de la Classe <span class="text-danger">*</span></label>
                    <div class="input-icon-group">
                        <i class="fas fa-graduation-cap"></i>
                        <input type="text" class="form-input" id="edit_nom_classe" name="nom_classe" required>
                    </div>
                </div>

                <div class="form-group mb-4 text-start">
                    <label for="edit_frais_classe" class="form-label" style="font-weight: 700;">Tarif Scolaire Annuel (FCFA) <span class="text-danger">*</span></label>
                    <div class="input-icon-group">
                        <i class="fas fa-coins"></i>
                        <input type="number" class="form-input" id="edit_frais_classe" name="frais_classe" min="0" step="1000" required>
                    </div>
                </div>

                <div class="d-flex gap-2 pt-2">
                    <button type="button" class="btn btn-outline" style="flex: 1; border-radius: 12px;" onclick="closeEditClassModal()">
                        Annuler
                    </button>
                    <button type="submit" name="modifier_classe" class="btn btn-primary" style="flex: 1; border-radius: 12px; font-weight: 700;">
                        <i class="fas fa-save me-1"></i> Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════
     MODALE POP-UP : ALERTE RETROACTIVE DE SUCCÈS
═══════════════════════════════════════════════ -->
<?php if ($success_msg): ?>
<div class="dg-modal-overlay is-open" id="successParamModal" role="dialog" aria-modal="true">
    <div class="dg-modal-box" style="max-width: 460px;">
        <div class="dg-modal-icon-wrapper">
            <div class="dg-modal-icon" style="background: linear-gradient(135deg, #dcfce7 0%, #a7f3d0 100%); color: #059669; box-shadow: 0 6px 20px rgba(5, 150, 105, 0.25);">
                <i class="fas fa-check-circle" style="font-size: 2rem;"></i>
            </div>
        </div>
        
        <div class="dg-modal-body">
            <h3 class="dg-modal-title" style="color: #059669; font-size: 1.3rem;">Mise à jour Réussie !</h3>
            <p class="dg-modal-message" style="margin-bottom: 20px; font-size: 0.92rem; color: #475569;">
                <?= $success_msg ?>
            </p>
        </div>

        <button type="button" class="btn btn-primary w-100" onclick="closeSuccessParamModal()" style="border-radius: 12px; font-weight: 700; padding: 0.75rem;">
            <i class="fas fa-check me-1"></i> D'accord
        </button>
    </div>
</div>
<?php endif; ?>

<script>
// Modale Modification d'Établissement
function openEditEtabModal() {
    const modal = document.getElementById('editEtabModal');
    modal.classList.add('is-open');
    document.body.style.overflow = 'hidden';
    setTimeout(() => {
        document.getElementById('nom_etablissement').focus();
    }, 100);
}

function closeEditEtabModal() {
    const modal = document.getElementById('editEtabModal');
    modal.classList.remove('is-open');
    document.body.style.overflow = '';
}

// Modale Ajout de Classe
function openAddClassModal() {
    const modal = document.getElementById('addClassModal');
    modal.classList.add('is-open');
    document.body.style.overflow = 'hidden';
    setTimeout(() => {
        document.getElementById('add_nom_classe').focus();
    }, 100);
}

function closeAddClassModal() {
    const modal = document.getElementById('addClassModal');
    modal.classList.remove('is-open');
    document.body.style.overflow = '';
}

// Modale Édition de Classe
function openEditClassModal(id, nom, frais) {
    document.getElementById('edit_classe_id').value = id;
    document.getElementById('edit_nom_classe').value = nom;
    document.getElementById('edit_frais_classe').value = frais;

    const modal = document.getElementById('editClassModal');
    modal.classList.add('is-open');
    document.body.style.overflow = 'hidden';
}

function closeEditClassModal() {
    const modal = document.getElementById('editClassModal');
    modal.classList.remove('is-open');
    document.body.style.overflow = '';
}

// Modale Alerte Succès
function closeSuccessParamModal() {
    const modal = document.getElementById('successParamModal');
    if (modal) {
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
    }
}
</script>

<?php include 'includes/footer.php'; ?>