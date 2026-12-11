<?php

namespace Hotels;

use ComptableInterface;
use Database;
use PDO;
use Vols\Vol;
use Voyages\Voyage;

// Regroupe toutes les requêtes SQL sur la table hotel.
class HotelsManager implements ComptableInterface {
    private Database $database;

    public function __construct() {
        $this->database = new Database();
    }

    // Nombre total d'hôtels
    public function compter(): int {
        return (int) $this->database->getPdo()->query('SELECT COUNT(*) FROM hotel')->fetchColumn();
    }

    // Un hôtel par son id, ou null s'il n'existe pas
    public function getHotel(int $id): ?Hotel {
        $stmt = $this->database->getPdo()->prepare('SELECT * FROM hotel WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $ligne = $stmt->fetch();

        return $ligne === false ? null : $this->creerHotel($ligne);
    }

    // Les hôtels qui conviennent, une fois le vol choisi, du moins cher au plus cher :
    // - dans la ville où arrive le vol ;
    // - assez de place pour tout le groupe ;
    // - le prix des nuits (prix par nuit × nombre de nuits) tient dans ce qui reste
    //   du budget par personne une fois le vol payé.
    public function getHotelsCompatibles(Voyage $voyage, Vol $vol): array {
        $budgetRestant = $voyage->getBudgetPersonne() - $vol->getPrixPersonne();

        $sql = 'SELECT *
                FROM hotel
                WHERE id_destination = :id_destination
                  AND capacite >= :nbr_personne
                  AND prix_nuit * :nuits <= :budget_restant
                ORDER BY prix_nuit';

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id_destination', $vol->getIdDestination(), PDO::PARAM_INT);
        $stmt->bindValue(':nbr_personne', $voyage->getNbrPersonne(), PDO::PARAM_INT);
        $stmt->bindValue(':nuits', $vol->getNombreNuits(), PDO::PARAM_INT);
        $stmt->bindValue(':budget_restant', $budgetRestant);
        $stmt->execute();

        $hotels = [];
        foreach ($stmt->fetchAll() as $ligne) {
            $hotels[] = $this->creerHotel($ligne);
        }

        return $hotels;
    }

    // Transforme une ligne de la base en objet Hotel
    private function creerHotel(array $ligne): Hotel {
        $hotel = new Hotel();
        $hotel->setId((int) $ligne['id']);
        $hotel->setNom($ligne['nom']);
        $hotel->setEtoiles($ligne['etoiles'] !== null ? (int) $ligne['etoiles'] : null);
        $hotel->setPrixNuit((float) $ligne['prix_nuit']);
        $hotel->setCapacite((int) $ligne['capacite']);
        $hotel->setIdDestination((int) $ligne['id_destination']);

        return $hotel;
    }
}
