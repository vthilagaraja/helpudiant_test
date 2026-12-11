<?php

class Message{

    private int|null $id;
    private string|null $date;
    private int|null $expediteur;
    private int|null $salon;
    private string|null $contenu;

    public function __construct(?int $id = null, ?string $date = null, ?int $expediteur = null, ?int $salon = null, ?string $contenu = null){
        $this->id = $id;
        $this->date = $date;
        $this->expediteur = $expediteur;
        $this->salon = $salon;
        $this->contenu = $contenu;
    }

    public function getId(): ?int{
        return $this->id;
    }

    public function setId(?int $id): void{
        $this->id = $id;
    }

    public function getDate(): ?string{
        return $this->date;
    }

    public function setDate(?string $date): void{
        $this->date = $date;
    }

    public function getExpediteur(): ?int{
        return $this->expediteur;
    }

    public function setExpediteur(?int $expediteur): void{
        $this->expediteur = $expediteur;
    }

    public function getSalon(): ?int{
        return $this->salon;
    }

    public function setSalon(?int $salon): void{
        $this->salon = $salon;
    }

    public function getContenu(): ?string{
        return $this->contenu;
    }

    public function setContenu(?string $contenu): void{
        $this->contenu = $contenu;
    }

}

?>