<?php

namespace Vols;

use ComptableInterface;
use Database;
use DateTime;
use PDO;
use Voyages\Voyage;

// Regroupe toutes les requêtes SQL sur la table vol.
class VolsManager implements ComptableInterface {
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
    // - le vol part le jour du départ ou après, et revient le jour du retour ou avant ;
    // - assez de places pour tout le groupe ;
    // - le prix du vol seul ne dépasse pas le budget par personne.
    public function getVolsCompatibles(Voyage $voyage): array {
        $sql = 'SELECT vol.*
                FROM vol
                JOIN destination ON destination.id = vol.id_destination
                WHERE destination.type_destination = :type_destination
                  AND DATE(vol.date_aller) >= :date_aller
                  AND DATE(vol.date_retour) <= :date_retour
                  AND vol.places_disponibles >= :nbr_personne
                  AND vol.prix_personne <= :budget
                ORDER BY vol.prix_personne';

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':type_destination', $voyage->getTypeDestination());
        $stmt->bindValue(':date_aller', $voyage->getDateAller()->format('Y-m-d'));
        $stmt->bindValue(':date_retour', $voyage->getDateRetour()->format('Y-m-d'));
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
