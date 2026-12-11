<?php 
$this->setData([
    'title' => 'Mon Profil',
    'backUrl' => site_url('/'),
    'backText' => 'Retour Tableau de bord',
    'hideNavLinks' => true
]);
?>

<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="container" style="max-width: 700px;">
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-header bg-white py-3 fw-bold text-primary">Synchronisation des activités</div>
        <div class="card-body">
            <?php if (!empty($settings['intervals_access_token'])): ?>
            <p class="mb-1">Compte Intervals.icu connecté
                <?php if (!empty($settings['intervals_athlete_name'])): ?>
                sous le nom de <strong><?= esc($settings['intervals_athlete_name']) ?></strong>
                <?php endif; ?>
            </p>
            <small class="d-block text-muted mb-3">La synchronisation importe les activités visibles dans Intervals.icu. Les activités qui y ont été importées depuis Strava ne sont pas fournies par son API.</small>
            <form action="<?= site_url('intervals/disconnect') ?>" method="post">
                <?= csrf_field() ?>
                <button class="btn btn-outline-danger" type="submit">Déconnecter Intervals.icu</button>
            </form>
            <?php else: ?>
            <p class="text-muted">Connectez Intervals.icu pour importer les activités enregistrées dans ce compte. Pour synchroniser COROS, reliez d’abord COROS directement à Intervals.icu.</p>
            <a class="btn btn-primary" href="<?= site_url('intervals/connect') ?>">Connecter Intervals.icu</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-header bg-white py-3 fw-bold text-primary">Sécurité du Compte</div>
        <div class="card-body">
            <form action="<?= site_url('profile/updateAccount') ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nom d'utilisateur</label>
                    <input type="text" class="form-control bg-light" value="<?= esc($user->username) ?>" disabled>
                    <small class="text-muted">Pour changer l'email ou l'identifiant, veuillez contacter
                        l'administrateur.</small>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nouveau mot de passe</label>
                    <input type="password" name="password" class="form-control" placeholder="Laissez vide si inchangé">
                </div>
                <button class="btn btn-primary" type="submit">Mettre à jour le mot de passe</button>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
