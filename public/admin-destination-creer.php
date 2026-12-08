<?php
require_once __DIR__ . '/../src/utils/autoloader.php';

use Destinations\Destination;
use Destinations\DestinationsManager;

// Page réservée aux administrateurs (connecté + rôle admin)
Auth::exigerAdmin();

$destinationsManager = new DestinationsManager();

// Ce qui est affiché dans les champs (vide au premier affichage)
$saisie  = [];
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Garder la saisie pour la réafficher en cas d'erreur
    $saisie = $_POST;

    $destination = new Destination();

    // 2. Valider : chaque setter vérifie sa valeur et lance une InvalidArgumentException
    //    si elle n'est pas valide. Un try/catch par champ permet d'afficher toutes les erreurs.
    try {
        $destination->setVille($_POST['ville'] ?? '');
    } catch (InvalidArgumentException $e) {
        $erreurs['ville'] = $e->getMessage();
    }

    try {
        $destination->setVilleEn($_POST['ville_en'] ?? '');
    } catch (InvalidArgumentException $e) {
        $erreurs['ville_en'] = $e->getMessage();
    }

    try {
        $destination->setPays($_POST['pays'] ?? '');
    } catch (InvalidArgumentException $e) {
        $erreurs['pays'] = $e->getMessage();
    }

    try {
        $destination->setPaysEn($_POST['pays_en'] ?? '');
    } catch (InvalidArgumentException $e) {
        $erreurs['pays_en'] = $e->getMessage();
    }

    try {
        $destination->setCodeAeroport($_POST['code_aeroport'] ?? '');
    } catch (InvalidArgumentException $e) {
        $erreurs['code_aeroport'] = $e->getMessage();
    }

    try {
        $destination->setTypeDestination($_POST['type_destination'] ?? '');
    } catch (InvalidArgumentException $e) {
        $erreurs['type_destination'] = $e->getMessage();
    }

    // Descriptions facultatives : un champ vide est enregistré comme NULL
    $description   = trim($_POST['description'] ?? '');
    $descriptionEn = trim($_POST['description_en'] ?? '');
    $destination->setDescription($description === '' ? null : $description);
    $destination->setDescriptionEn($descriptionEn === '' ? null : $descriptionEn);

    // 3. Tout est valide : on enregistre et on retourne à la page admin
    if (count($erreurs) === 0) {
        $destinationsManager->addDestination($destination);

        header('Location: admin.php?ajout=ok');
        exit;
    }
}

$titrePage = Lang::t('admin.ajouter_destination');
$cssPage   = 'formulaires';
require __DIR__ . '/../src/partials/header.php';
?>

<main class="page">
    <section class="carte-formulaire carte-large">
        <h1><?= htmlspecialchars(Lang::t('admin.ajouter_destination')) ?></h1>

        <form method="post" action="<?= htmlspecialchars('admin-destination-creer.php') ?>">
            <div class="ligne">
                <div class="champ">
                    <label for="ville"><?= htmlspecialchars(Lang::t('admin.ville_fr')) ?></label>
                    <input type="text" id="ville" name="ville" maxlength="100" required
                        value="<?= htmlspecialchars($saisie['ville'] ?? '') ?>" />
                    <?php if (isset($erreurs['ville'])): ?>
                        <p class="erreur"><?= htmlspecialchars($erreurs['ville']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="champ">
                    <label for="ville_en"><?= htmlspecialchars(Lang::t('admin.ville_en')) ?></label>
                    <input type="text" id="ville_en" name="ville_en" maxlength="100" required
                        value="<?= htmlspecialchars($saisie['ville_en'] ?? '') ?>" />
                    <?php if (isset($erreurs['ville_en'])): ?>
                        <p class="erreur"><?= htmlspecialchars($erreurs['ville_en']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="ligne">
                <div class="champ">
                    <label for="pays"><?= htmlspecialchars(Lang::t('admin.pays_fr')) ?></label>
                    <input type="text" id="pays" name="pays" maxlength="100" required
                        value="<?= htmlspecialchars($saisie['pays'] ?? '') ?>" />
                    <?php if (isset($erreurs['pays'])): ?>
                        <p class="erreur"><?= htmlspecialchars($erreurs['pays']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="champ">
                    <label for="pays_en"><?= htmlspecialchars(Lang::t('admin.pays_en')) ?></label>
                    <input type="text" id="pays_en" name="pays_en" maxlength="100" required
                        value="<?= htmlspecialchars($saisie['pays_en'] ?? '') ?>" />
                    <?php if (isset($erreurs['pays_en'])): ?>
                        <p class="erreur"><?= htmlspecialchars($erreurs['pays_en']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="ligne">
                <div class="champ">
                    <label for="code_aeroport"><?= htmlspecialchars(Lang::t('admin.col_code')) ?></label>
                    <input type="text" id="code_aeroport" name="code_aeroport" minlength="3" maxlength="3" required
                        placeholder="<?= htmlspecialchars(Lang::t('admin.code_exemple')) ?>"
                        value="<?= htmlspecialchars($saisie['code_aeroport'] ?? '') ?>" />
                    <?php if (isset($erreurs['code_aeroport'])): ?>
                        <p class="erreur"><?= htmlspecialchars($erreurs['code_aeroport']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="champ">
                    <label for="type_destination"><?= htmlspecialchars(Lang::t('admin.col_type')) ?></label>
                    <select id="type_destination" name="type_destination" required>
                        <option value=""><?= htmlspecialchars(Lang::t('voyage.choisir')) ?></option>
                        <?php foreach (Destination::TYPES as $type): ?>
                            <option value="<?= htmlspecialchars($type) ?>" <?= htmlspecialchars(($saisie['type_destination'] ?? '') === $type ? 'selected' : '') ?>>
                                <?= htmlspecialchars(ucfirst(Lang::t('type_destination.' . $type))) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($erreurs['type_destination'])): ?>
                        <p class="erreur"><?= htmlspecialchars($erreurs['type_destination']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="champ">
                <label for="description"><?= htmlspecialchars(Lang::t('admin.description_fr')) ?></label>
                <textarea id="description" name="description" rows="3"><?= htmlspecialchars($saisie['description'] ?? '') ?></textarea>
            </div>

            <div class="champ">
                <label for="description_en"><?= htmlspecialchars(Lang::t('admin.description_en')) ?></label>
                <textarea id="description_en" name="description_en" rows="3"><?= htmlspecialchars($saisie['description_en'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn"><?= htmlspecialchars(Lang::t('admin.bouton_ajouter')) ?></button>
        </form>

        <p class="bas-formulaire"><a href="admin.php"><?= htmlspecialchars(Lang::t('admin.retour')) ?></a></p>
    </section>
</main>

<?php require __DIR__ . '/../src/partials/footer.php'; ?>
