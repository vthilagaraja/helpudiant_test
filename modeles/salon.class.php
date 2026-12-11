<?php

class Salon{

    private int|null $id;
    private string|null $nom;
    private string|null $couleur;
    private int|null $id_etablissement;

    public function __construct(?int $id = null, ?string $nom = null, ?string $couleur = null, ?int $id_etablissement = null){
        $this->id = $id;
        $this->nom = $nom;
        $this->couleur = $couleur;
        $this->id_etablissement = $id_etablissement;
    }

    public function getId(): ?int{
        return $this->id;
    }

    public function setId(?int $id): void{
        $this->id = $id;
    }

    public function getNom(): ?string{
        return $this->nom;
    }

    public function setNom(?string $nom): void{
        $this->nom = $nom;
    }

    public function getCouleur(): ?string{
        return $this->couleur;
    }

    public function setCouleur(?string $couleur): void{
        $this->couleur = $couleur;
    }

    public function getIdEtablissement(): ?int{
        return $this->id_etablissement;
    }

    public function setIdEtablissement(?int $id_etablissement): void{
        $this->id_etablissement = $id_etablissement;
    }
}
