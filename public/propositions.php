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

// L'id du voyage arrive par l'URL (lien depuis Mes voyages) ou par le champ caché des formulaires
$idVoyage = (int) ($_POST['voyage'] ?? $_GET['voyage'] ?? 0);

// Le voyage doit exister ET appartenir à la personne connectée
$voyage = $voyagesManager->getVoyageUtilisateur($idVoyage, $idUtilisateur);

if ($voyage === null) {
    header('Location: mes-voyages.php');
    exit;
}

// Le vol déjà choisi (objet Vol), ou null
$volChoisi = $voyage->getIdVol() !== null ? $volsManager->getVol($voyage->getIdVol()) : null;

// ---------------------------------------------------------------------
// 1. Un bouton a été cliqué : choisir un vol, un hôtel, ou tout annuler
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'vol') {
        $idVol = (int) ($_POST['vol'] ?? 0);

        // Sécurité : le vol envoyé doit faire partie des vols proposés.
        // Sinon, quelqu'un pourrait modifier le formulaire et choisir n'importe quel vol.
        foreach ($volsManager->getVolsCompatibles($voyage) as $vol) {
            if ($vol->getId() === $idVol) {
                $voyagesManager->choisirVol($idVoyage, $idUtilisateur, $idVol);
            }
        }
    } elseif ($action === 'hotel' && $volChoisi !== null) {
        $idHotel = (int) ($_POST['hotel'] ?? 0);

        // Même vérification pour l'hôtel
        foreach ($hotelsManager->getHotelsCompatibles($voyage, $volChoisi) as $hotel) {
            if ($hotel->getId() === $idHotel) {
                $voyagesManager->choisirHotel($idVoyage, $idUtilisateur, $idHotel);
            }
        }
    } elseif ($action === 'annuler') {
        $voyagesManager->annulerChoix($idVoyage, $idUtilisateur);
    }

    // On recharge la page en GET : un F5 ne renverra pas le formulaire une 2e fois
    header('Location: propositions.php?voyage=' . $idVoyage);
    exit;
}

// ---------------------------------------------------------------------
// 2. Affichage : on montre l'étape où en est le voyage
// ---------------------------------------------------------------------
// Valeurs par défaut : listes vides tant que l'étape ne les remplit pas
$vols   = [];
$hotels = [];

if ($volChoisi === null) {
    $etape = 'vol';
    $vols  = $volsManager->getVolsCompatibles($voyage);
} elseif ($voyage->getIdHotel() === null) {
    $etape  = 'hotel';
    $hotels = $hotelsManager->getHotelsCompatibles($voyage, $volChoisi);
} else {
    $etape = 'termine';
}

// Ville d'un vol, dans la langue du site (« Lisbonne » ou « Lisbon »)
function villeDuVol(DestinationsManager $destinationsManager, Vols\Vol $vol): string {
    $destination = $destinationsManager->getDestination($vol->getIdDestination());

    if ($destination === null) {
        return '???';
    }

    return Lang::choisir($destination->getVille(), $destination->getVilleEn());
}

// Écart en jours entre la date choisie et la date du vol : -2 = 2 jours plus tôt, +1 = 1 jour plus tard
function ecartJours(DateTime $dateChoisie, DateTime $dateVol): int {
    $choisie = (clone $dateChoisie)->setTime(0, 0);
    $vol     = (clone $dateVol)->setTime(0, 0);
    $ecart   = $choisie->diff($vol);

    return $ecart->invert === 1 ? -$ecart->days : $ecart->days;
}

// Texte de l'écart, par exemple « Départ 2 j plus tôt ». Rien si la date est exacte.
function texteEcart(string $cle, int $ecart): string {
    if ($ecart === 0) {
        return '';
    }

    $sens = $ecart < 0 ? 'avant' : 'apres';

    return Lang::t('propositions.' . $cle . '_' . $sens, ['nombre' => abs($ecart)]);
}

// Montant affiché avec l'apostrophe suisse : 1'250
function chf(float $montant): string {
    return number_format($montant, 0, '.', "'");
}

$titrePage = Lang::t('propositions.titre_page');
$cssPage   = 'propositions';
require __DIR__ . '/../src/partials/header.php';
?>

<main class="page">
    <p class="retour"><a href="mes-voyages.php">← <?= htmlspecialchars(Lang::t('propositions.retour')) ?></a></p>

    <h1><?= htmlspecialchars($voyage->getNom()) ?></h1>
    <p class="rappel">
        <?= htmlspecialchars(Lang::date($voyage->getDateAller())) ?> – <?= htmlspecialchars(Lang::date($voyage->getDateRetour())) ?>
        · <?= htmlspecialchars(Lang::t('mes_voyages.personnes', ['nombre' => $voyage->getNbrPersonne()])) ?>
        · <?= htmlspecialchars(Lang::t('mes_voyages.budget', ['montant' => chf($voyage->getBudgetPersonne())])) ?>
        · <?= htmlspecialchars(ucfirst(Lang::t('type_destination.' . $voyage->getTypeDestination()))) ?>
    </p>

    <!-- Les 3 étapes : celle en cours est mise en avant -->
    <ol class="etapes">
        <li class="<?= htmlspecialchars($etape === 'vol' ? 'active' : 'faite') ?>"><?= htmlspecialchars(Lang::t('propositions.etape_vol')) ?></li>
        <li class="<?= htmlspecialchars($etape === 'hotel' ? 'active' : ($etape === 'termine' ? 'faite' : '')) ?>"><?= htmlspecialchars(Lang::t('propositions.etape_hotel')) ?></li>
        <li class="<?= htmlspecialchars($etape === 'termine' ? 'active' : '') ?>"><?= htmlspecialchars(Lang::t('propositions.etape_termine')) ?></li>
    </ol>

    <?php if ($etape === 'vol'): ?>
        <!-- ============ Étape 1 : choisir un vol ============ -->
        <h2><?= htmlspecialchars(Lang::t('propositions.titre_vols')) ?></h2>

        <?php if (count($vols) === 0): ?>
            <p class="vide"><?= htmlspecialchars(Lang::t('propositions.aucun_vol')) ?></p>
            <p class="vide"><a href="voyage-modifier.php?voyage=<?= htmlspecialchars((string) $idVoyage) ?>" class="btn"><?= htmlspecialchars(Lang::t('propositions.modifier_criteres')) ?></a></p>
        <?php else: ?>
            <div class="liste-propositions">
                <?php foreach ($vols as $vol): ?>
                    <article class="proposition">
                        <div>
                            <p class="trajet">GVA <span>✈</span> <?= htmlspecialchars(villeDuVol($destinationsManager, $vol)) ?></p>
                            <h3><?= htmlspecialchars($vol->getCompagnie()) ?></h3>
                            <p class="infos">
                                <?= htmlspecialchars(Lang::date($vol->getDateAller())) ?> <?= htmlspecialchars($vol->getDateAller()->format('H:i')) ?>
                                – <?= htmlspecialchars(Lang::date($vol->getDateRetour())) ?> <?= htmlspecialchars($vol->getDateRetour()->format('H:i')) ?>
                            </p>
                            <p class="infos">
                                <?= htmlspecialchars(Lang::t('propositions.duree', ['heures' => intdiv($vol->getDureeVol(), 60), 'minutes' => sprintf('%02d', $vol->getDureeVol() % 60)])) ?>
                                · <?= htmlspecialchars(Lang::t('propositions.nuits', ['nombre' => $vol->getNombreNuits()])) ?>
                                · <?= htmlspecialchars(Lang::t('propositions.places', ['nombre' => $vol->getPlacesDisponibles()])) ?>
                            </p>
                            <?php
                            // Le vol ne tombe pas forcément pile sur les dates choisies (marge de ± 2 jours)
                            $ecartAller  = texteEcart('depart', ecartJours($voyage->getDateAller(), $vol->getDateAller()));
                            $ecartRetour = texteEcart('retour', ecartJours($voyage->getDateRetour(), $vol->getDateRetour()));
                            ?>
                            <?php if ($ecartAller !== '' || $ecartRetour !== ''): ?>
                                <p class="ecart">
                                    <?= htmlspecialchars(trim($ecartAller . ($ecartAller !== '' && $ecartRetour !== '' ? ' · ' : '') . $ecartRetour)) ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <div class="choix">
                            <p class="prix"><?= htmlspecialchars(chf($vol->getPrixPersonne())) ?> CHF</p>
                            <p class="infos"><?= htmlspecialchars(Lang::t('propositions.par_personne')) ?></p>

                            <form method="post" action="propositions.php">
                                <input type="hidden" name="voyage" value="<?= htmlspecialchars((string) $idVoyage) ?>" />
                                <input type="hidden" name="action" value="vol" />
                                <input type="hidden" name="vol" value="<?= htmlspecialchars((string) $vol->getId()) ?>" />
                                <button type="submit" class="btn"><?= htmlspecialchars(Lang::t('propositions.choisir')) ?></button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>


    <?php else: ?>
        <!-- Rappel du vol choisi (étapes 2 et 3) -->
        <section class="choix-fait">
            <p>
                <strong><?= htmlspecialchars(Lang::t('propositions.vol_choisi')) ?></strong>
                GVA ✈ <?= htmlspecialchars(villeDuVol($destinationsManager, $volChoisi)) ?>
                · <?= htmlspecialchars($volChoisi->getCompagnie()) ?>
                · <?= htmlspecialchars(Lang::date($volChoisi->getDateAller())) ?> – <?= htmlspecialchars(Lang::date($volChoisi->getDateRetour())) ?>
                · <?= htmlspecialchars(chf($volChoisi->getPrixPersonne())) ?> CHF
            </p>

            <form method="post" action="propositions.php">
                <input type="hidden" name="voyage" value="<?= htmlspecialchars((string) $idVoyage) ?>" />
                <input type="hidden" name="action" value="annuler" />
                <button type="submit" class="lien"><?= htmlspecialchars(Lang::t('propositions.recommencer')) ?></button>
            </form>
        </section>

        <?php if ($etape === 'hotel'): ?>
            <!-- ============ Étape 2 : choisir un hôtel ============ -->
            <h2><?= htmlspecialchars(Lang::t('propositions.titre_hotels')) ?></h2>
            <p class="infos">
                <?= htmlspecialchars(Lang::t('propositions.budget_restant', ['montant' => chf($voyage->getBudgetPersonne() - $volChoisi->getPrixPersonne())])) ?>
            </p>

            <?php if (count($hotels) === 0): ?>
                <p class="vide"><?= htmlspecialchars(Lang::t('propositions.aucun_hotel')) ?></p>
            <?php else: ?>
                <div class="liste-propositions">
                    <?php foreach ($hotels as $hotel): ?>
                        <?php $prixSejour = $hotel->getPrixNuit() * $volChoisi->getNombreNuits(); ?>
                        <article class="proposition">
                            <div>
                                <p class="etoiles"><?= htmlspecialchars(str_repeat('★', $hotel->getEtoiles() ?? 0)) ?></p>
                                <h3><?= htmlspecialchars($hotel->getNom()) ?></h3>
                                <p class="infos">
                                    <?= htmlspecialchars(Lang::t('propositions.prix_nuit', ['montant' => chf($hotel->getPrixNuit())])) ?>
                                    · <?= htmlspecialchars(Lang::t('propositions.nuits', ['nombre' => $volChoisi->getNombreNuits()])) ?>
                                </p>
                                <p class="infos">
                                    <?= htmlspecialchars(Lang::t('propositions.total_voyage', ['montant' => chf($volChoisi->getPrixPersonne() + $prixSejour)])) ?>
                                </p>
                            </div>

                            <div class="choix">
                                <p class="prix"><?= htmlspecialchars(chf($prixSejour)) ?> CHF</p>
                                <p class="infos"><?= htmlspecialchars(Lang::t('propositions.par_personne_sejour')) ?></p>

                                <form method="post" action="propositions.php">
                                    <input type="hidden" name="voyage" value="<?= htmlspecialchars((string) $idVoyage) ?>" />
                                    <input type="hidden" name="action" value="hotel" />
                                    <input type="hidden" name="hotel" value="<?= htmlspecialchars((string) $hotel->getId()) ?>" />
                                    <button type="submit" class="btn"><?= htmlspecialchars(Lang::t('propositions.choisir')) ?></button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- ============ Étape 3 : voyage complet ============ -->
            <section class="termine">
                <h2><?= htmlspecialchars(Lang::t('propositions.titre_termine')) ?></h2>
                <p><?= htmlspecialchars(Lang::t('propositions.texte_termine')) ?></p>
                <p><a href="mes-voyages.php" class="btn"><?= htmlspecialchars(Lang::t('propositions.retour')) ?></a></p>
            </section>
        <?php endif; ?>
    <?php endif; ?>

</main>

<?php require __DIR__ . '/../src/partials/footer.php'; ?>
