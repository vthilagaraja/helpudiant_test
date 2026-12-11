<?php
class Profil{
    private int|null $id;
    private string|null $pseudo;
    private string|null $nom;
    private string|null $prenom;
    private string|null $email;
    private int|null $solde;
    private int|null $etablissement;
    private string|null $role;
    private string|null $mdp;
    private string|null $avatar;

    public function __construct(?int $id = null, ?string $pseudo = null, ?string $nom = null, ?string $prenom = null, ?string $email = null, ?int $solde = null, ?int $etablissement = null, ?string $mdp = null, ?string $role = null, ?string $avatar = null){
        $this->id = $id;
        $this->pseudo = $pseudo;
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->email = $email;
        $this->solde = $solde;
        $this->etablissement = $etablissement;
        $this->mdp = $mdp;
        $this->role = $role;
        $this->avatar = $avatar;
    }

    public function getId(): ?int{
        return $this->id;
    }

    public function setId(?int $id): void{
        $this->id = $id;
    }

    public function getPseudo(): ?string{
        return $this->pseudo;
    }

    public function setPseudo(?string $pseudo): void{
        $this->pseudo = $pseudo;
    }

    public function getNom(): ?string{
        return $this->nom;
    }

    public function setNom(?string $nom): void{
        $this->nom = $nom;
    }

    public function getPrenom(): ?string{
        return $this->prenom;
    }

    public function setPrenom(?string $prenom): void{
        $this->prenom = $prenom;
    }

    public function getEmail(): ?string{
        return $this->email;
    }

    public function setEmail(?string $email): void{
        $this->email = $email;
    }

    public function setSolde(?int $solde): void{
        $this->solde = $solde;
    }
    public function getSolde(): ?int{
        return $this->solde;
    }

    public function setEtablissement(?int $etablissement): void{
        $this->etablissement = $etablissement;
    }
    public function getEtablissement(): ?int{
        return $this->etablissement;
    }

    
    public function getRole(): string|null {
        return $this->role;
    }


    public function setRole(string|null $role): void {
        $this->role = $role;
    }


    public function getMdp(): string|null {
        return $this->mdp;
    }

    public function setMdp(string|null $mdp): void {
        $this->mdp = $mdp;
    }

    public function getAvatar(): string|null {
        return $this->avatar;
    }


    public function setAvatar(string|null $avatar): void {
        $this->avatar = $avatar;
    }
}

