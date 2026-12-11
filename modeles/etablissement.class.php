<?php
class Etablissement
{
    private int|null $id;
    private string|null $nom;

    public function __construct(?int $id = null, ?string $nom = null)
    {
        $this->id = $id;
        $this->nom = $nom;
    }

    
    public function getId(): int|null {
        return $this->id;
    }


    public function setId(int|null $id): void {
        $this->id = $id;
    }


    public function getNom(): string|null {
        return $this->nom;
    }


    public function setNom(string|null $nom): void {
        $this->nom = $nom;
    }
}