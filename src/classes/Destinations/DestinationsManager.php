<?php

namespace Destinations;

use ComptableInterface;
use Database;
use PDO;

// Regroupe toutes les requêtes SQL sur la table destination.
class DestinationsManager implements ComptableInterface {
    private Database $database;

    public function __construct() {
        $this->database = new Database();
    }

    // Nombre total de destinations
    public function compter(): int {
        return (int) $this->database->getPdo()->query('SELECT COUNT(*) FROM destination')->fetchColumn();
    }

    // Les premières destinations par ordre alphabétique (tableau d'objets Destination)
    public function getDestinations(int $nombre): array {
        $sql = 'SELECT * FROM destination ORDER BY ville LIMIT :nombre';

        $stmt = $this->database->getPdo()->prepare($sql);
        // LIMIT doit recevoir un entier, d'où PDO::PARAM_INT
        $stmt->bindValue(':nombre', $nombre, PDO::PARAM_INT);
        $stmt->execute();

        // Transformation des tableaux associatifs en objets Destination
        return array_map(fn(array $ligne) => $this->creerDestination($ligne), $stmt->fetchAll());
    }

    // Une destination par son id, ou null si elle n'existe pas
    public function getDestination(int $id): ?Destination {
        $stmt = $this->database->getPdo()->prepare('SELECT * FROM destination WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $ligne = $stmt->fetch();

        return $ligne === false ? null : $this->creerDestination($ligne);
    }

    // Toutes les destinations, par ordre alphabétique de ville (tableau d'objets Destination)
    public function getToutesDestinations(): array {
        $sql = 'SELECT * FROM destination ORDER BY ville';

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->execute();

        return array_map(fn(array $ligne) => $this->creerDestination($ligne), $stmt->fetchAll());
    }

    // Enregistre une nouvelle destination et retourne son id
    public function addDestination(Destination $destination): int {
        $sql = 'INSERT INTO destination
                    (pays, pays_en, ville, ville_en, code_aeroport, description, description_en, image, type_destination)
                VALUES
                    (:pays, :pays_en, :ville, :ville_en, :code_aeroport, :description, :description_en, :image, :type_destination)';

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':pays', $destination->getPays());
        $stmt->bindValue(':pays_en', $destination->getPaysEn());
        $stmt->bindValue(':ville', $destination->getVille());
        $stmt->bindValue(':ville_en', $destination->getVilleEn());
        $stmt->bindValue(':code_aeroport', $destination->getCodeAeroport());
        $stmt->bindValue(':description', $destination->getDescription());
        $stmt->bindValue(':description_en', $destination->getDescriptionEn());
        $stmt->bindValue(':image', $destination->getImage());
        $stmt->bindValue(':type_destination', $destination->getTypeDestination());
        $stmt->execute();

        return (int) $this->database->getPdo()->lastInsertId();
    }

    // Supprime une destination, seulement si aucun vol ni hôtel n'y est lié.
    // Retourne true si elle a été supprimée, false sinon (utilisée ou introuvable).
    // On ne supprime jamais les vols et hôtels liés : ils peuvent être choisis dans des voyages.
    public function removeDestination(int $id): bool {
        $pdo = $this->database->getPdo();

        // 1. Compter les vols et les hôtels qui utilisent cette destination
        $sql = 'SELECT (SELECT COUNT(*) FROM vol WHERE id_destination = :id_vol)
                     + (SELECT COUNT(*) FROM hotel WHERE id_destination = :id_hotel)';

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':id_vol', $id, PDO::PARAM_INT);
        $stmt->bindValue(':id_hotel', $id, PDO::PARAM_INT);
        $stmt->execute();

        if ((int) $stmt->fetchColumn() > 0) {
            return false;
        }

        // 2. Aucun lien : on peut supprimer
        $stmt = $pdo->prepare('DELETE FROM destination WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        // rowCount() = nombre de lignes supprimées (0 si l'id n'existait pas)
        return $stmt->rowCount() > 0;
    }

    // Transforme une ligne de la base en objet Destination
    private function creerDestination(array $ligne): Destination {
        $destination = new Destination();
        $destination->setId((int) $ligne['id']);
        $destination->setPays($ligne['pays']);
        $destination->setPaysEn($ligne['pays_en'] ?? null);
        $destination->setVille($ligne['ville']);
        $destination->setVilleEn($ligne['ville_en'] ?? null);
        $destination->setCodeAeroport($ligne['code_aeroport'] ?? '');
        $destination->setDescription($ligne['description'] ?? null);
        $destination->setDescriptionEn($ligne['description_en'] ?? null);
        $destination->setImage($ligne['image'] ?? null);
        $destination->setTypeDestination($ligne['type_destination']);

        return $destination;
    }
}
