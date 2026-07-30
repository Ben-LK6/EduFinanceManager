<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduFinance Manager — AKWAABA</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>

<?php if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in']): ?>
<header class="topbar">
    <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle menu">
        <i class="fas fa-bars"></i>
    </button>
    <a href="index.php" class="topbar-brand">
        <div class="brand-logo"><i class="fas fa-graduation-cap"></i></div>
        <span class="brand-name">EduFinance <sup>Akwaaba</sup></span>
    </a>
    <div class="topbar-right">
        <div class="user-chip">
            <div class="avatar"><?= strtoupper(substr($_SESSION['admin_username'] ?? 'A', 0, 1)) ?></div>
            <span class="uname"><?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?></span>
        </div>
        <a href="logout.php" class="btn-signout" title="Déconnexion">
            <i class="fas fa-sign-out-alt"></i> <span class="hide-mobile">Déconnexion</span>
        </a>
    </div>
</header>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<?php endif; ?>

<div class="page-body">
