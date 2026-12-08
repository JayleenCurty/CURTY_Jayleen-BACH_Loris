<?php

namespace Destinations;

use InvalidArgumentException;
use Lang;

// Une destination du catalogue. L'administrateur peut en ajouter depuis la page admin.
// Les setters des champs du formulaire vérifient leur valeur (validation côté serveur).
class Destination {
    // Types autorisés : les mêmes que l'ENUM de la colonne type_destination
    const TYPES = ['plage', 'ville', 'montagne', 'nature'];

    // Propriétés privées pour assurer l'encapsulation
    private ?int $id = null;
    private string $pays = '';
    private ?string $paysEn = null;
    private string $ville = '';
    private ?string $villeEn = null;
    private string $codeAeroport = '';
    private ?string $description = null;
    private ?string $descriptionEn = null;
    private ?string $image = null;
    private string $typeDestination = '';

    // Getters
    public function getId(): ?int {
        return $this->id;
    }

    public function getPays(): string {
        return $this->pays;
    }

    public function getPaysEn(): ?string {
        return $this->paysEn;
    }

    public function getVille(): string {
        return $this->ville;
    }

    public function getVilleEn(): ?string {
        return $this->villeEn;
    }

    public function getCodeAeroport(): string {
        return $this->codeAeroport;
    }

    public function getDescription(): ?string {
        return $this->description;
    }

    public function getDescriptionEn(): ?string {
        return $this->descriptionEn;
    }

    public function getImage(): ?string {
        return $this->image;
    }

    public function getTypeDestination(): string {
        return $this->typeDestination;
    }

    // Setters
    public function setId(?int $id): void {
        $this->id = $id;
    }

    public function setPays(string $pays): void {
        $pays = trim($pays);

        // Obligatoire et 100 caractères maximum (taille de la colonne)
        if ($pays === '' || mb_strlen($pays) > 100) {
            throw new InvalidArgumentException(Lang::t('admin.err_pays'));
        }

        $this->pays = $pays;
    }

    public function setPaysEn(?string $paysEn): void {
        $paysEn = trim((string) $paysEn);

        if ($paysEn === '' || mb_strlen($paysEn) > 100) {
            throw new InvalidArgumentException(Lang::t('admin.err_pays'));
        }

        $this->paysEn = $paysEn;
    }

    public function setVille(string $ville): void {
        $ville = trim($ville);

        if ($ville === '' || mb_strlen($ville) > 100) {
            throw new InvalidArgumentException(Lang::t('admin.err_ville'));
        }

        $this->ville = $ville;
    }

    public function setVilleEn(?string $villeEn): void {
        $villeEn = trim((string) $villeEn);

        if ($villeEn === '' || mb_strlen($villeEn) > 100) {
            throw new InvalidArgumentException(Lang::t('admin.err_ville'));
        }

        $this->villeEn = $villeEn;
    }

    // Code IATA de l'aéroport : exactement 3 lettres, enregistré en majuscules (ex. BCN)
    public function setCodeAeroport(string $codeAeroport): void {
        $codeAeroport = strtoupper(trim($codeAeroport));

        // ctype_alpha vérifie que le texte ne contient que des lettres
        if (strlen($codeAeroport) !== 3 || !ctype_alpha($codeAeroport)) {
            throw new InvalidArgumentException(Lang::t('admin.err_code'));
        }

        $this->codeAeroport = $codeAeroport;
    }

    public function setDescription(?string $description): void {
        $this->description = $description;
    }

    public function setDescriptionEn(?string $descriptionEn): void {
        $this->descriptionEn = $descriptionEn;
    }

    public function setImage(?string $image): void {
        $this->image = $image;
    }

    public function setTypeDestination(string $typeDestination): void {
        // La valeur doit faire partie de l'ENUM, sinon MariaDB refuserait l'enregistrement
        if (!in_array($typeDestination, self::TYPES, true)) {
            throw new InvalidArgumentException(Lang::t('admin.err_type'));
        }

        $this->typeDestination = $typeDestination;
    }
}
