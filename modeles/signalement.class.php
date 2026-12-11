<?php

class Signalement{

    private int|null $id;
    private int|null $signaleur;
    private int|null $signale;
    private int|null $message;
    private string|null $contenu_du_signalement;

    public function __construct(?int $id = null, ?int $signaleur = null, ?int $signale = null, ?int $message = null, ?string $contenu_du_signalement = null){
        $this->id = $id;
        $this->signaleur = $signaleur;
        $this->signale = $signale;
        $this->message = $message;
        $this->contenu_du_signalement = $contenu_du_signalement;
    }

    public function getId(): ?int{
        return $this->id;
    }

    public function setId(?int $id): void{
        $this->id = $id;
    }

    public function getSignaleur(): ?int{
        return $this->signaleur;
    }

    public function setSignaleur(?int $signaleur): void{
        $this->signaleur = $signaleur;
    }

    public function getSignale(): ?int{
        return $this->signale;
    }

    public function setSignale(?int $signale): void{
        $this->signale = $signale;
    }

    public function getMessage(): ?int{
        return $this->message;
    }

    public function setMessage(?int $message): void{
        $this->message = $message;
    }

    public function getContenuDuSignalement(): ?string{
        return $this->contenu_du_signalement;
    }

    public function setContenuDuSignalement(?string $contenu_du_signalement): void{
        $this->contenu_du_signalement = $contenu_du_signalement;
    }

}