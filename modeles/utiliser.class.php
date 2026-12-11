<?php

class Utiliser{

    private int|null $id_utilisateur;
    private int|null $id_salon;

    public function __construct(?int $id_utilisateur = null, ?int $id_salon = null){
        $this->id_utilisateur = $id_utilisateur;
        $this->id_salon = $id_salon;
    }

    public function getIdUtilisateur(): ?int{
        return $this->id_utilisateur;
    }

    public function setIdUtilisateur(?int $id_utilisateur): void{
        $this->id_utilisateur = $id_utilisateur;
    }

    public function getIdSalon(): ?int{
        return $this->id_salon;
    }

    public function setIdSalon(?int $id_salon): void{
        $this->id_salon = $id_salon;
    }
}