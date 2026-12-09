<?php
require_once __DIR__ . '/../src/utils/autoloader.php';

use Destinations\DestinationsManager;
use Hotels\HotelsManager;
use Utilisateurs\UtilisateursManager;
use Vols\VolsManager;

// Page réservée aux administrateurs (connecté + rôle admin)
Auth::exigerAdmin();

$destinationsManager = new DestinationsManager();
$volsManager         = new VolsManager();
$hotelsManager       = new HotelsManager();
$utilisateursManager = new UtilisateursManager();

// Suppression d'une destination : uniquement par le formulaire (POST), jamais par un simple lien
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idDestination = (int) ($_POST['destination'] ?? 0);

    // removeDestination refuse si des vols ou des hôtels utilisent la destination
    $supprimee = $destinationsManager->removeDestination($idDestination);

    // On recharge la page en GET avec le résultat (évite un double envoi si on actualise)
    header('Location: admin.php?suppression=' . ($supprimee ? 'ok' : 'impossible'));
    exit;
}

// Données affichées sur la page
$destinations = $destinationsManager->getToutesDestinations();
$utilisateurs = $utilisateursManager->getUtilisateursAvecNombreVoyages();

// Message après l'ajout d'une destination (admin-destination-creer.php redirige vers admin.php?ajout=ok)
$ajoutReussi = ($_GET['ajout'] ?? '') === 'ok';

// Résultat d'une suppression : 'ok', 'impossible' ou '' (aucune)
$suppression = $_GET['suppression'] ?? '';

$titrePage = Lang::t('admin.titre_page');
$cssPage   = 'admin';
require __DIR__ . '/../src/partials/header.php';
?>

<main class="page">
    <h1><?= htmlspecialchars(Lang::t('admin.titre')) ?></h1>

    <?php if ($ajoutReussi): ?>
        <p class="succes"><?= htmlspecialchars(Lang::t('admin.ajout_ok')) ?></p>
    <?php endif; ?>

    <?php if ($suppression === 'ok'): ?>
        <p class="succes"><?= htmlspecialchars(Lang::t('admin.suppression_ok')) ?></p>
    <?php elseif ($suppression === 'impossible'): ?>
        <p class="erreur-globale"><?= htmlspecialchars(Lang::t('admin.suppression_impossible')) ?></p>
    <?php endif; ?>

    <!-- 1. Les chiffres du catalogue -->
    <ul class="admin-chiffres">
        <li><strong><?= htmlspecialchars((string) $destinationsManager->compter()) ?></strong> <?= htmlspecialchars(Lang::t('admin.destinations')) ?></li>
        <li><strong><?= htmlspecialchars((string) $volsManager->compter()) ?></strong> <?= htmlspecialchars(Lang::t('admin.vols')) ?></li>
        <li><strong><?= htmlspecialchars((string) $hotelsManager->compter()) ?></strong> <?= htmlspecialchars(Lang::t('admin.hotels')) ?></li>
    </ul>

    <!-- 2. Liste des destinations -->
    <section class="admin-section">
        <div class="admin-entete">
            <h2><?= htmlspecialchars(Lang::t('admin.destinations')) ?></h2>
            <a href="admin-destination-creer.php" class="btn"><?= htmlspecialchars(Lang::t('admin.ajouter_destination')) ?></a>
        </div>

        <table class="admin-tableau">
            <thead>
                <tr>
                    <th><?= htmlspecialchars(Lang::t('admin.col_ville')) ?></th>
                    <th><?= htmlspecialchars(Lang::t('admin.col_pays')) ?></th>
                    <th><?= htmlspecialchars(Lang::t('admin.col_code')) ?></th>
                    <th><?= htmlspecialchars(Lang::t('admin.col_type')) ?></th>
                    <th><?= htmlspecialchars(Lang::t('admin.col_actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($destinations as $destination): ?>
                    <tr>
                        <td><?= htmlspecialchars(Lang::choisir($destination->getVille(), $destination->getVilleEn())) ?></td>
                        <td><?= htmlspecialchars(Lang::choisir($destination->getPays(), $destination->getPaysEn())) ?></td>
                        <td><?= htmlspecialchars($destination->getCodeAeroport()) ?></td>
                        <td><?= htmlspecialchars(ucfirst(Lang::t('type_destination.' . $destination->getTypeDestination()))) ?></td>
                        <td>
                            <!-- Petit formulaire par ligne : la suppression passe en POST -->
                            <form method="post" action="<?= htmlspecialchars('admin.php') ?>">
                                <input type="hidden" name="destination" value="<?= htmlspecialchars((string) $destination->getId()) ?>" />
                                <button type="submit" class="btn-supprimer"><?= htmlspecialchars(Lang::t('admin.supprimer')) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <!-- 3. Liste des utilisateurs -->
    <section class="admin-section">
        <h2><?= htmlspecialchars(Lang::t('admin.utilisateurs')) ?></h2>

        <table class="admin-tableau">
            <thead>
                <tr>
                    <th><?= htmlspecialchars(Lang::t('admin.col_nom')) ?></th>
                    <th><?= htmlspecialchars(Lang::t('admin.col_email')) ?></th>
                    <th><?= htmlspecialchars(Lang::t('admin.col_role')) ?></th>
                    <th><?= htmlspecialchars(Lang::t('admin.col_voyages')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($utilisateurs as $utilisateur): ?>
                    <tr>
                        <td><?= htmlspecialchars(Lang::t('admin.nom_complet', ['prenom' => $utilisateur['prenom'], 'nom' => $utilisateur['nom']])) ?></td>
                        <td><?= htmlspecialchars($utilisateur['email']) ?></td>
                        <td><?= htmlspecialchars(Lang::t('role.' . $utilisateur['role'])) ?></td>
                        <td><?= htmlspecialchars((string) $utilisateur['nb_voyages']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</main>

<?php require __DIR__ . '/../src/partials/footer.php'; ?>
