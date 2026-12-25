<?php
require_once __DIR__ . '/../src/utils/autoloader.php';

use Taches\Tache;
use Taches\TachesManager;
use Voyages\VoyagesManager;

// Page privée : la checklist d'un voyage (passeports, valises, réservations...)
Auth::exigerConnexion();

$idUtilisateur = Auth::utilisateur()['id'];

$voyagesManager = new VoyagesManager();
$tachesManager  = new TachesManager();

// L'id du voyage arrive par l'URL (lien depuis Mes voyages) ou par le champ caché des formulaires
$idVoyage = (int) ($_POST['voyage'] ?? $_GET['voyage'] ?? 0);

// Le voyage doit exister ET appartenir à la personne connectée
$voyage = $voyagesManager->getVoyageUtilisateur($idVoyage, $idUtilisateur);

if ($voyage === null) {
    header('Location: mes-voyages.php');
    exit;
}

$erreurs = [];
$libelle = '';

// ---------------------------------------------------------------------
// 1. Un formulaire a été envoyé : ajouter, cocher/décocher ou supprimer
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter') {
        $libelle = $_POST['libelle'] ?? '';

        $tache = new Tache();

        // Le setter vérifie le libellé (obligatoire, 255 caractères maximum)
        try {
            $tache->setLibelle($libelle);
        } catch (InvalidArgumentException $e) {
            $erreurs['libelle'] = $e->getMessage();
        }

        if (count($erreurs) === 0) {
            $tache->setIdVoyage($idVoyage);
            $tachesManager->addTache($tache);
        }
    } elseif ($action === 'basculer') {
        // Le Manager vérifie que la tâche appartient bien à un voyage de cette personne
        $tachesManager->basculerTache((int) ($_POST['tache'] ?? 0), $idUtilisateur);
    } elseif ($action === 'supprimer') {
        $tachesManager->removeTache((int) ($_POST['tache'] ?? 0), $idUtilisateur);
    }

    // Pas d'erreur : on recharge la page en GET (un F5 ne renverra pas le formulaire)
    if (count($erreurs) === 0) {
        header('Location: tache.php?voyage=' . $idVoyage);
        exit;
    }
}

// ---------------------------------------------------------------------
// 2. Affichage
// ---------------------------------------------------------------------
$taches = $tachesManager->getTachesVoyage($idVoyage, $idUtilisateur);

// Combien de tâches sont faites
$nombreFaites = 0;
foreach ($taches as $tache) {
    if ($tache->isFaite()) {
        $nombreFaites++;
    }
}

$titrePage = Lang::t('tache.titre_page');
$cssPage   = 'tache';
require __DIR__ . '/../src/partials/header.php';
?>

<main class="page">
    <p class="retour"><a href="mes-voyages.php">← <?= htmlspecialchars(Lang::t('propositions.retour')) ?></a></p>

    <h1><?= htmlspecialchars(Lang::t('tache.titre')) ?></h1>
    <p class="rappel"><?= htmlspecialchars($voyage->getNom()) ?></p>

    <!-- Ajouter une tâche -->
    <form method="post" action="tache.php" class="ajout">
        <input type="hidden" name="voyage" value="<?= htmlspecialchars((string) $idVoyage) ?>" />
        <input type="hidden" name="action" value="ajouter" />

        <label for="libelle"><?= htmlspecialchars(Lang::t('tache.nouvelle')) ?></label>
        <div class="ligne-ajout">
            <input type="text" id="libelle" name="libelle" maxlength="255" required
                placeholder="<?= htmlspecialchars(Lang::t('tache.exemple')) ?>"
                value="<?= htmlspecialchars($libelle) ?>" />
            <button type="submit" class="btn"><?= htmlspecialchars(Lang::t('tache.ajouter')) ?></button>
        </div>
        <?php if (isset($erreurs['libelle'])): ?>
            <p class="erreur"><?= htmlspecialchars($erreurs['libelle']) ?></p>
        <?php endif; ?>
    </form>

    <?php if (count($taches) === 0): ?>
        <p class="vide"><?= htmlspecialchars(Lang::t('tache.aucune')) ?></p>
    <?php else: ?>
        <p class="avancement">
            <?= htmlspecialchars(Lang::t('tache.avancement', ['faites' => $nombreFaites, 'total' => count($taches)])) ?>
        </p>

        <ul class="liste-taches">
            <?php foreach ($taches as $tache): ?>
                <li class="<?= htmlspecialchars($tache->isFaite() ? 'faite' : '') ?>">
                    <!-- Cocher / décocher : un petit formulaire par tâche -->
                    <form method="post" action="tache.php">
                        <input type="hidden" name="voyage" value="<?= htmlspecialchars((string) $idVoyage) ?>" />
                        <input type="hidden" name="action" value="basculer" />
                        <input type="hidden" name="tache" value="<?= htmlspecialchars((string) $tache->getId()) ?>" />
                        <button type="submit" class="case" title="<?= htmlspecialchars(Lang::t($tache->isFaite() ? 'tache.decocher' : 'tache.cocher')) ?>">
                            <?= htmlspecialchars($tache->isFaite() ? '✓' : '') ?>
                        </button>
                    </form>

                    <span class="libelle"><?= htmlspecialchars($tache->getLibelle()) ?></span>

                    <!-- Supprimer -->
                    <form method="post" action="tache.php">
                        <input type="hidden" name="voyage" value="<?= htmlspecialchars((string) $idVoyage) ?>" />
                        <input type="hidden" name="action" value="supprimer" />
                        <input type="hidden" name="tache" value="<?= htmlspecialchars((string) $tache->getId()) ?>" />
                        <button type="submit" class="lien-danger"><?= htmlspecialchars(Lang::t('tache.supprimer')) ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../src/partials/footer.php'; ?>
