<?php
require_once __DIR__ . '/../src/utils/autoloader.php';

use Utilisateurs\UtilisateursManager;

// Page privée
Auth::exigerConnexion();

$utilisateursManager = new UtilisateursManager();

// L'id vient TOUJOURS de la session, jamais du formulaire :
// personne ne peut modifier le profil de quelqu'un d'autre
$utilisateur = $utilisateursManager->getUtilisateurParId(Auth::utilisateur()['id']);

// Compte supprimé entre-temps : on ferme la session
if ($utilisateur === null) {
    Auth::deconnecter();
    header('Location: connexion.php');
    exit;
}

// Premier affichage : les champs sont pré-remplis avec les valeurs du compte (getters)
$prenom  = $utilisateur->getPrenom();
$nom     = $utilisateur->getNom();
$email   = $utilisateur->getEmail();
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Récupérer les données du formulaire
    $prenom       = $_POST['prenom'] ?? '';
    $nom          = $_POST['nom'] ?? '';
    $email        = $_POST['email'] ?? '';
    $motDePasse   = $_POST['mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';

    // On garde l'ancien e-mail pour savoir s'il a changé
    $ancienEmail = $utilisateur->getEmail();

    // 2. Valider : un try/catch par champ pour afficher toutes les erreurs d'un coup
    try {
        $utilisateur->setPrenom($prenom);
    } catch (InvalidArgumentException $e) {
        $erreurs['prenom'] = $e->getMessage();
    }

    try {
        $utilisateur->setNom($nom);
    } catch (InvalidArgumentException $e) {
        $erreurs['nom'] = $e->getMessage();
    }

    try {
        $utilisateur->setEmail($email);

        // L'e-mail ne doit pas appartenir à un AUTRE compte.
        // On ne vérifie que s'il a changé : sinon emailExiste() trouverait notre propre compte.
        if ($utilisateur->getEmail() !== $ancienEmail && $utilisateursManager->emailExiste($utilisateur->getEmail())) {
            $erreurs['email'] = Lang::t('inscription.err_email_pris');
        }
    } catch (InvalidArgumentException $e) {
        $erreurs['email'] = $e->getMessage();
    }

    // Mot de passe : champ vide = on garde l'ancien
    if ($motDePasse !== '') {
        try {
            // Vérifie la longueur puis hache le mot de passe
            $utilisateur->changerMotDePasse($motDePasse);
        } catch (InvalidArgumentException $e) {
            $erreurs['mot_de_passe'] = $e->getMessage();
        }

        if ($motDePasse !== $confirmation) {
            $erreurs['confirmation'] = Lang::t('inscription.err_confirmation');
        }
    }

    // 3. Tout est valide : on enregistre et on met à jour la session
    if (count($erreurs) === 0) {
        $utilisateursManager->updateUtilisateur($utilisateur);

        // connecter() réécrit $_SESSION['utilisateur'] avec le nouveau prénom
        // (sinon le « Bonjour … » du menu garderait l'ancien jusqu'à la prochaine connexion)
        Auth::connecter($utilisateur);

        header('Location: profil.php?modifie=ok');
        exit;
    }
}

$titrePage = Lang::t('profil.titre_page');
$cssPage   = 'formulaires';
require __DIR__ . '/../src/partials/header.php';
?>

<main class="page">
    <section class="carte-formulaire">
        <h1><?= htmlspecialchars(Lang::t('profil.titre')) ?></h1>
        <p class="sous-titre"><?= htmlspecialchars(Lang::t('profil.sous_titre')) ?></p>

        <?php if (($_GET['modifie'] ?? '') === 'ok'): ?>
            <p class="succes"><?= htmlspecialchars(Lang::t('profil.modifie')) ?></p>
        <?php endif; ?>

        <form method="post" action="profil.php">
            <div class="ligne">
                <div class="champ">
                    <label for="prenom"><?= htmlspecialchars(Lang::t('inscription.prenom')) ?></label>
                    <input type="text" id="prenom" name="prenom" maxlength="50" required
                        value="<?= htmlspecialchars($prenom) ?>" />
                    <?php if (isset($erreurs['prenom'])): ?>
                        <p class="erreur"><?= htmlspecialchars($erreurs['prenom']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="champ">
                    <label for="nom"><?= htmlspecialchars(Lang::t('inscription.nom')) ?></label>
                    <input type="text" id="nom" name="nom" maxlength="50" required
                        value="<?= htmlspecialchars($nom) ?>" />
                    <?php if (isset($erreurs['nom'])): ?>
                        <p class="erreur"><?= htmlspecialchars($erreurs['nom']) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="champ">
                <label for="email"><?= htmlspecialchars(Lang::t('inscription.email')) ?></label>
                <input type="email" id="email" name="email" required
                    value="<?= htmlspecialchars($email) ?>" />
                <?php if (isset($erreurs['email'])): ?>
                    <p class="erreur"><?= htmlspecialchars($erreurs['email']) ?></p>
                <?php endif; ?>
            </div>

            <div class="champ">
                <label for="mot_de_passe"><?= htmlspecialchars(Lang::t('profil.nouveau_mdp')) ?></label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" />
                <p class="aide"><?= htmlspecialchars(Lang::t('profil.aide_mdp')) ?></p>
                <?php if (isset($erreurs['mot_de_passe'])): ?>
                    <p class="erreur"><?= htmlspecialchars($erreurs['mot_de_passe']) ?></p>
                <?php endif; ?>
            </div>

            <div class="champ">
                <label for="confirmation"><?= htmlspecialchars(Lang::t('inscription.confirmation')) ?></label>
                <input type="password" id="confirmation" name="confirmation" minlength="8" />
                <?php if (isset($erreurs['confirmation'])): ?>
                    <p class="erreur"><?= htmlspecialchars($erreurs['confirmation']) ?></p>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn"><?= htmlspecialchars(Lang::t('profil.bouton')) ?></button>
        </form>
    </section>
</main>

<?php require __DIR__ . '/../src/partials/footer.php'; ?>
