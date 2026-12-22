<?php
require_once __DIR__ . '/../src/utils/autoloader.php';

use Destinations\DestinationsManager;
use Hotels\HotelsManager;
use Vols\VolsManager;
use Voyages\VoyagesManager;

// Page privée
Auth::exigerConnexion();

$idUtilisateur = Auth::utilisateur()['id'];

$voyagesManager      = new VoyagesManager();
$volsManager         = new VolsManager();
$hotelsManager       = new HotelsManager();
$destinationsManager = new DestinationsManager();

// Le voyage doit exister ET appartenir à la personne connectée
$idVoyage = (int) ($_GET['voyage'] ?? 0);
$voyage   = $voyagesManager->getVoyageUtilisateur($idVoyage, $idUtilisateur);

if ($voyage === null) {
    header('Location: mes-voyages.php');
    exit;
}

// Le récapitulatif n'a de sens que si le vol ET l'hôtel sont choisis.
// Sinon, on renvoie vers la page où on les choisit.
$vol   = $voyage->getIdVol() !== null ? $volsManager->getVol($voyage->getIdVol()) : null;
$hotel = $voyage->getIdHotel() !== null ? $hotelsManager->getHotel($voyage->getIdHotel()) : null;

if ($vol === null || $hotel === null) {
    header('Location: propositions.php?voyage=' . $idVoyage);
    exit;
}

$destination = $destinationsManager->getDestination($vol->getIdDestination());

// Les calculs : tout est par personne, puis multiplié par le nombre de personnes
$nuits         = $vol->getNombreNuits();
$prixHotel     = $hotel->getPrixNuit() * $nuits;
$totalPersonne = $vol->getPrixPersonne() + $prixHotel;
$totalGroupe   = $totalPersonne * $voyage->getNbrPersonne();
$resteBudget   = $voyage->getBudgetPersonne() - $totalPersonne;

// Montant affiché avec l'apostrophe suisse : 1'250
function chf(float $montant): string {
    return number_format($montant, 0, '.', "'");
}

$titrePage = Lang::t('recapitulatif.titre_page');
$cssPage   = 'recapitulatif';
require __DIR__ . '/../src/partials/header.php';
?>

<main class="page">
    <p class="retour"><a href="mes-voyages.php">← <?= htmlspecialchars(Lang::t('propositions.retour')) ?></a></p>

    <h1><?= htmlspecialchars($voyage->getNom()) ?></h1>
    <p class="rappel">
        <?= htmlspecialchars(Lang::t('mes_voyages.personnes', ['nombre' => $voyage->getNbrPersonne()])) ?>
        · <?= htmlspecialchars(Lang::t('type_voyage.' . $voyage->getTypeVoyage())) ?>
    </p>

    <div class="grille">
        <!-- La destination -->
        <?php if ($destination !== null): ?>
            <section class="bloc">
                <h2><?= htmlspecialchars(Lang::t('recapitulatif.destination')) ?></h2>
                <p class="grand">
                    <?= htmlspecialchars(Lang::choisir($destination->getVille(), $destination->getVilleEn())) ?>,
                    <?= htmlspecialchars(Lang::choisir($destination->getPays(), $destination->getPaysEn())) ?>
                </p>
                <?php if ($destination->getDescription() !== null): ?>
                    <p class="infos"><?= htmlspecialchars(Lang::choisir($destination->getDescription(), $destination->getDescriptionEn())) ?></p>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <!-- Le vol -->
        <section class="bloc">
            <h2><?= htmlspecialchars(Lang::t('recapitulatif.vol')) ?></h2>
            <p class="grand"><?= htmlspecialchars($vol->getCompagnie()) ?></p>
            <p class="infos">
                <?= htmlspecialchars(Lang::t('recapitulatif.aller')) ?> :
                <?= htmlspecialchars(Lang::date($vol->getDateAller())) ?> <?= htmlspecialchars($vol->getDateAller()->format('H:i')) ?>
            </p>
            <p class="infos">
                <?= htmlspecialchars(Lang::t('recapitulatif.retour')) ?> :
                <?= htmlspecialchars(Lang::date($vol->getDateRetour())) ?> <?= htmlspecialchars($vol->getDateRetour()->format('H:i')) ?>
            </p>
        </section>

        <!-- L'hôtel -->
        <section class="bloc">
            <h2><?= htmlspecialchars(Lang::t('recapitulatif.hotel')) ?></h2>
            <p class="grand">
                <?= htmlspecialchars($hotel->getNom()) ?>
                <span class="etoiles"><?= htmlspecialchars(str_repeat('★', $hotel->getEtoiles() ?? 0)) ?></span>
            </p>
            <p class="infos">
                <?= htmlspecialchars(Lang::t('propositions.nuits', ['nombre' => $nuits])) ?>
                · <?= htmlspecialchars(Lang::t('propositions.prix_nuit', ['montant' => chf($hotel->getPrixNuit())])) ?>
            </p>
        </section>

        <!-- Le prix -->
        <section class="bloc">
            <h2><?= htmlspecialchars(Lang::t('recapitulatif.prix')) ?></h2>
            <table class="tableau-prix">
                <tr>
                    <td><?= htmlspecialchars(Lang::t('recapitulatif.prix_vol')) ?></td>
                    <td><?= htmlspecialchars(chf($vol->getPrixPersonne())) ?> CHF</td>
                </tr>
                <tr>
                    <td><?= htmlspecialchars(Lang::t('recapitulatif.prix_hotel', ['nombre' => $nuits])) ?></td>
                    <td><?= htmlspecialchars(chf($prixHotel)) ?> CHF</td>
                </tr>
                <tr class="total">
                    <td><?= htmlspecialchars(Lang::t('recapitulatif.total_personne')) ?></td>
                    <td><?= htmlspecialchars(chf($totalPersonne)) ?> CHF</td>
                </tr>
                <tr class="total">
                    <td><?= htmlspecialchars(Lang::t('recapitulatif.total_groupe', ['nombre' => $voyage->getNbrPersonne()])) ?></td>
                    <td><?= htmlspecialchars(chf($totalGroupe)) ?> CHF</td>
                </tr>
            </table>
            <p class="infos">
                <?= htmlspecialchars(Lang::t('recapitulatif.reste_budget', ['montant' => chf($resteBudget), 'budget' => chf($voyage->getBudgetPersonne())])) ?>
            </p>
        </section>
    </div>

    <p class="actions">
        <a href="propositions.php?voyage=<?= htmlspecialchars((string) $idVoyage) ?>" class="btn"><?= htmlspecialchars(Lang::t('recapitulatif.modifier_choix')) ?></a>
    </p>
</main>

<?php require __DIR__ . '/../src/partials/footer.php'; ?>
