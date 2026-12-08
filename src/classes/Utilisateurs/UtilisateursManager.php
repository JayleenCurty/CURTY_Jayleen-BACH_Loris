<?php

namespace Utilisateurs;

use Database;
use PDO;

// Regroupe toutes les requêtes SQL sur la table utilisateur.
class UtilisateursManager {
    private Database $database;

    public function __construct() {
        $this->database = new Database();
    }

    // Retourne l'utilisateur qui a cet e-mail, ou null s'il n'existe pas
    public function getUtilisateurParEmail(string $email): ?Utilisateur {
        $sql = 'SELECT * FROM utilisateur WHERE email = :email';

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':email', $email);
        $stmt->execute();

        $ligne = $stmt->fetch();

        // fetch() retourne false quand il n'y a aucune ligne
        if ($ligne === false) {
            return null;
        }

        return $this->creerUtilisateur($ligne);
    }

    // Retourne l'utilisateur qui a cet id, ou null s'il n'existe pas
    public function getUtilisateurParId(int $id): ?Utilisateur {
        $sql = 'SELECT * FROM utilisateur WHERE id = :id';

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $ligne = $stmt->fetch();

        if ($ligne === false) {
            return null;
        }

        return $this->creerUtilisateur($ligne);
    }

    // Vrai si un compte utilise déjà cette adresse e-mail
    public function emailExiste(string $email): bool {
        $sql = 'SELECT COUNT(*) FROM utilisateur WHERE email = :email';

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':email', $email);
        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }

    // Enregistre un nouvel utilisateur et retourne son id
    public function addUtilisateur(Utilisateur $utilisateur): int {
        $sql = 'INSERT INTO utilisateur (prenom, nom, email, mot_de_passe, role)
                VALUES (:prenom, :nom, :email, :mot_de_passe, :role)';

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':prenom', $utilisateur->getPrenom());
        $stmt->bindValue(':nom', $utilisateur->getNom());
        $stmt->bindValue(':email', $utilisateur->getEmail());
        $stmt->bindValue(':mot_de_passe', $utilisateur->getMotDePasse());
        $stmt->bindValue(':role', $utilisateur->getRole());
        $stmt->execute();

        return (int) $this->database->getPdo()->lastInsertId();
    }

    // Liste de tous les utilisateurs avec leur nombre de voyages (pour la page admin).
    // Retourne des tableaux (et non des objets Utilisateur) car la colonne nb_voyages
    // est calculée : elle n'existe pas dans la table utilisateur.
    // LEFT JOIN : on garde aussi les utilisateurs qui n'ont encore aucun voyage (0).
    // Enregistre les modifications du profil (le rôle n'est jamais modifié ici)
    public function updateUtilisateur(Utilisateur $utilisateur): void {
        $sql = 'UPDATE utilisateur
                SET prenom = :prenom, nom = :nom, email = :email, mot_de_passe = :mot_de_passe
                WHERE id = :id';

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->bindValue(':prenom', $utilisateur->getPrenom());
        $stmt->bindValue(':nom', $utilisateur->getNom());
        $stmt->bindValue(':email', $utilisateur->getEmail());
        $stmt->bindValue(':mot_de_passe', $utilisateur->getMotDePasse());
        $stmt->bindValue(':id', $utilisateur->getId(), PDO::PARAM_INT);
        $stmt->execute();
    }

    // Le mot de passe n'est jamais sélectionné.
    public function getUtilisateursAvecNombreVoyages(): array {
        $sql = 'SELECT u.id, u.prenom, u.nom, u.email, u.role, COUNT(v.id) AS nb_voyages
                FROM utilisateur u
                LEFT JOIN voyage v ON v.id_utilisateur = u.id
                GROUP BY u.id, u.prenom, u.nom, u.email, u.role
                ORDER BY u.nom, u.prenom';

        $stmt = $this->database->getPdo()->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    // Transforme une ligne de la base (tableau) en objet Utilisateur
    private function creerUtilisateur(array $ligne): Utilisateur {
        $utilisateur = new Utilisateur();
        $utilisateur->setId((int) $ligne['id']);
        $utilisateur->setPrenom($ligne['prenom']);
        $utilisateur->setNom($ligne['nom']);
        $utilisateur->setEmail($ligne['email']);
        $utilisateur->setMotDePasse($ligne['mot_de_passe']);
        $utilisateur->setRole($ligne['role']);

        return $utilisateur;
    }
}
