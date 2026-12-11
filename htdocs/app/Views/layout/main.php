<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Optimisations de chargement : préconnexion aux CDN -->
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">

    <title><?= esc($title ?? 'Tableau de bord') ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/root.css') ?>" rel="stylesheet">

    <?= $this->renderSection('styles') ?>
</head>

<body>

    <nav class="navbar navbar-light bg-white border-bottom mb-4">
        <div class="container">
            <?php if (isset($backUrl)): ?>
            <a class="text-decoration-none fw-semibold text-dark" href="<?= esc($backUrl) ?>">
                <span class="fs-5">←</span> <?= esc($backText ?? 'Retour') ?>
            </a>
            <?php else: ?>
            <a class="navbar-brand fw-bold text-dark text-decoration-none" href="<?= site_url('/') ?>">
                Tableau de Bord
            </a>
            <?php endif; ?>

            <?php if (!isset($hideNavLinks) || !$hideNavLinks): ?>
            <div class="d-flex flex-wrap gap-2">
                <?php if (empty($userSettings['intervals_access_token'] ?? null) && current_url() === site_url('/')): ?>
                <a class="btn btn-primary btn-sm" href="<?= site_url('profile') ?>">Connecter Intervals.icu</a>
                <?php endif; ?>
                <a class="btn btn-outline-success btn-sm" href="<?= site_url('activites') ?>">Historique</a>
                <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('profile') ?>">Mon Profil
                    (<?= esc(auth()->user()->username ?? 'User') ?>)</a>
                <a class="btn btn-danger btn-sm" href="<?= site_url('logout') ?>">Déconnexion</a>
            </div>
            <?php endif; ?>
        </div>
    </nav>

    <main class="container mb-5">
        <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= esc(session()->getFlashdata('success')) ?>
        </div>
        <?php endif ?>
        <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-warning alert-dismissible fade show"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif ?>

        <?= $this->renderSection('content') ?>
    </main>

    <!-- Chargement différé des scripts non bloquants -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
    <script src="<?= base_url('assets/js/script.js') ?>" defer></script>

    <?= $this->renderSection('scripts') ?>
</body>

</html>