<?php
// En-tête commun à toutes les pages.
// La page peut définir $titrePage et $cssPage avant de l'inclure.
// Sinon, on utilise des valeurs par défaut.
$titrePage = $titrePage ?? 'GroupTrip';
$cssPage   = $cssPage ?? 'base';

$utilisateurConnecte = Auth::utilisateur();
$langue              = Lang::code();
?>
<!doctype html>
<html lang="<?= htmlspecialchars($langue) ?>">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($titrePage) ?> - GroupTrip</title>
    <link rel="stylesheet" href="./css/reset.css" />
    <link rel="stylesheet" href="./css/base.css" />
    <link rel="stylesheet" href="./css/<?= htmlspecialchars($cssPage) ?>.css" />
</head>

<body>
    <header class="site-header">
        <a href="index.php" class="logo">GroupTrip</a>
        <nav>
            <?php if ($utilisateurConnecte !== null): ?>
                <a href="mes-voyages.php"><?= htmlspecialchars(Lang::t('nav.mes_voyages')) ?></a>
                <a href="profil.php" class="avatar" title="<?= htmlspecialchars(Lang::t('nav.profil')) ?>">
                    <?= htmlspecialchars(mb_strtoupper(mb_substr($utilisateurConnecte['prenom'], 0, 1))) ?>
                </a>

                <?php if ($utilisateurConnecte['role'] === 'admin'): ?>
                    <a href="admin.php"><?= htmlspecialchars(Lang::t('nav.admin')) ?></a>
                <?php endif; ?>

                <a href="deconnexion.php"><?= htmlspecialchars(Lang::t('nav.deconnexion')) ?></a>
            <?php else: ?>
                <a href="connexion.php"><?= htmlspecialchars(Lang::t('nav.connexion')) ?></a>
                <a href="inscription.php"><?= htmlspecialchars(Lang::t('nav.inscription')) ?></a>
            <?php endif; ?>

            <span class="langues">
                <a href="?lang=fr" class="<?= htmlspecialchars($langue === 'fr' ? 'langue-active' : '') ?>">FR</a>
                <a href="?lang=en" class="<?= htmlspecialchars($langue === 'en' ? 'langue-active' : '') ?>">EN</a>
            </span>
        </nav>
    </header>
