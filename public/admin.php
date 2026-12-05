<?php
require_once __DIR__ . '/../src/utils/autoloader.php';
// Page réservée aux administrateurs (connecté + rôle admin)
Auth::exigerAdmin();
$destinationsManager = new Destinations\DestinationsManager();
$volsManager = new Vols\VolsManager();
$hotelsManager = new Hotels\HotelsManager();
$titrePage = Lang::t('admin.titre_page');
$cssPage = 'mes-voyages';
require __DIR__ . '/../src/partials/header.php';
?>
<main class="page">
    <h1><?= htmlspecialchars(Lang::t('admin.titre')) ?></h1>
    <ul>
        <li><?= htmlspecialchars(Lang::t('admin.destinations')) ?> : <?=
                                                                        $destinationsManager->compter() ?></li>
        <li><?= htmlspecialchars(Lang::t('admin.vols')) ?> : <?=
                                                                $volsManager->compter() ?></li>
        <li><?= htmlspecialchars(Lang::t('admin.hotels')) ?> : <?=
                                                                $hotelsManager->compter() ?></li>
    </ul>
</main>
<?php require __DIR__ . '/../src/partials/footer.php'; ?>
