<?php

namespace Vols;

use ComptableInterface;
use Database;
use DateTime;
use PDO;
use Voyages\Voyage;

// Regroupe toutes les requêtes SQL sur la table vol.
class VolsManager implements ComptableInterface {
    // Marge autour des dates choisies : on propose aussi les vols 2 jours avant ou après
    const MARGE_JOURS = 2;

    // Nombre maximal de vols affichés (les moins chers)
    const NOMBRE_MAX = 20;

    private Database $database;

    public function __construct() {
        $this->database = new Database();
    }

    // Nombre total de vols
    public function compter(): int {
        return (int) $this->database->getPdo()->query('SELECT COUNT(*) FROM vol')->fetchColumn();
    }

    // Un vol par son id, ou null s'il n'existe pas
    public function getVol(int $id): ?Vol {
        $stmt = $this->database->getPdo()->prepare('SELECT * FROM vol WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $ligne = $stmt->fetch();

        return $ligne === false ? null : $this->creerVol($ligne);
    }

    // Les vols qui conviennent à un voyage, du moins cher au plus cher :
    // - destination du type choisi (plage, ville...) ;
    // - aller à ± 2 jours de la date de départ, retour à ± 2 jours de la date de retour ;
    // - assez de places pour tout le groupe ;
    // - le prix du vol seul ne dépasse pas le budget par personne.
    public function getVolsCompatibles(Voyage $voyage): array {
        // Les 4 bornes sont calculées en PHP : "3 juillet" devient "du 1er au 5 juillet".
        // clone : modify() changerait sinon les dates du voyage lui-même
        $marge = self::MARGE_JOURS . ' days';
        $allerMin  = (clone $voyage->getDateAller())->modify('-' . $marge)->format('Y-m-d');
        $allerMax  = (clone $voyage->getDateAller())->modify('+' . $marge)->format('Y-m-d');
        $retourMin = (clone $voyage->getDateRetour())->modify('-' . $marge)->format('Y-m-d');
        $retourMax = (clone $voyage->getDateRetour())->modify('+' . $marge)->format('Y-m-d');

        $sql = 'SELECT vol.*
                FROM vol
                JOIN destination ON destination.id = vol.id_destination
                WHERE destination.type_destination = :type_destination
                  AND DATE(vol.date_aller) BETWEEN :aller_min AND :aller_max
                  AND DATE(vol.date_retour) BETWEEN :retour_min AND :retour_max
                  AND DATE(vol.date_aller) >= CURDATE()
                  AND vol.places_disponibles >= :nbr_personne
                  AND vol.prix_personne <= :budget
                ORDER BY vol.prix_personne
                LIMIT ' . self::NOMBRE_MAX;

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':type_destination', $voyage->getTypeDestination());
        $stmt->bindValue(':aller_min', $allerMin);
        $stmt->bindValue(':aller_max', $allerMax);
        $stmt->bindValue(':retour_min', $retourMin);
        $stmt->bindValue(':retour_max', $retourMax);
        $stmt->bindValue(':nbr_personne', $voyage->getNbrPersonne(), PDO::PARAM_INT);
        $stmt->bindValue(':budget', $voyage->getBudgetPersonne());
        $stmt->execute();

        $vols = [];
        foreach ($stmt->fetchAll() as $ligne) {
            $vols[] = $this->creerVol($ligne);
        }

        return $vols;
    }

    // Transforme une ligne de la base en objet Vol
    private function creerVol(array $ligne): Vol {
        $vol = new Vol();
        $vol->setId((int) $ligne['id']);
        $vol->setCompagnie($ligne['compagnie']);
        $vol->setDateAller(new DateTime($ligne['date_aller']));
        $vol->setDateRetour(new DateTime($ligne['date_retour']));
        $vol->setDureeVol((int) $ligne['duree_vol']);
        $vol->setPrixPersonne((float) $ligne['prix_personne']);
        $vol->setPlacesDisponibles((int) $ligne['places_disponibles']);
        $vol->setIdDestination((int) $ligne['id_destination']);

        return $vol;
    }
}
