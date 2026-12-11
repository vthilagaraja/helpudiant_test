<?php

class ProfilDAO{
    private ?PDO $pdo;    

    public function __construct(?PDO $pdo=null){
        $this->pdo = $pdo;
    }

    private function getPdo(): PDO{

        return $this->pdo;

    }

    private function setPdo(PDO $pdo): void{

        $this->pdo = $pdo;

    }

    private function hydrate(array $tableau): Profil{
        $profil = new Profil();
        $profil->setId($tableau['id_utilisateur']);
        $profil->setPseudo($tableau['pseudo']);
        $profil->setNom($tableau['nom']);
        $profil->setPrenom($tableau['prenom']);
        $profil->setEmail($tableau['mail']);
        $profil->setSolde($tableau['solde_pieces']);
        $profil->setEtablissement($tableau['etablissement']);
        $profil->setRole($tableau['role']);
        $profil->setMdp($tableau['mdp']);
        $profil->setAvatar($tableau['avatar']);
        return $profil;
    }

    private function hydrateAll(array $tableau): array{
        $profils = [];
        foreach($tableau as $ligne){
            $profil = $this->hydrate($ligne);
            $profils[] = $profil;
        }
        return $profils;
    }

    public function findAll(): array{
        //requete
        $sql = "SELECT * FROM " . PREFIXE_TABLE ."UTILISATEUR";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute();
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $tableau = $pdoStatement->fetchAll();
        $profils = $this->hydrateAll($tableau);
        return $profils;
    }

    public function find(int $id): ?Profil{
        //requete
        $sql = "SELECT * FROM " . PREFIXE_TABLE ."UTILISATEUR WHERE id_utilisateur = :id";
        $pdoStatement = $this->pdo->prepare($sql);
        $pdoStatement->execute(array(':id' => $id));
        $pdoStatement->setFetchMode(PDO::FETCH_ASSOC);
        $tableau = $pdoStatement->fetch();
        $profil = $this->hydrate($tableau);
        return $profil;
    }

    public function trouverParPseudo(string $pseudo): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM UTILISATEUR WHERE pseudo = :pseudo LIMIT 1');
        $stmt->execute(['pseudo' => $pseudo]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function trouverParEmail(string $mail): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM UTILISATEUR WHERE mail = :mail LIMIT 1');
        $stmt->execute(['mail' => strtolower(trim($mail))]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function trouverParId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM UTILISATEUR WHERE id_utilisateur = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function pseudoExiste(string $pseudo): bool
    {
        return $this->trouverParPseudo($pseudo) !== null;
    }

    public function mailExiste(string $mail): bool
    {
        $stmt = $this->pdo->prepare('SELECT id_utilisateur FROM UTILISATEUR WHERE mail = :mail LIMIT 1');
        $stmt->execute(['mail' => strtolower(trim($mail))]);
        return (bool) $stmt->fetch();
    }

    public function trouverEtablissementParMail(string $mail): ?array
    {
        $domaine = strtolower(substr(strrchr($mail, '@'), 1));

        $stmt = $this->pdo->query('SELECT * FROM ETABLISSEMENT');
        $etablissements = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($etablissements as $e) {
            if (isset($e['domaine_mail'])) {
                $d = strtolower($e['domaine_mail']);
                if ($domaine === $d || substr($domaine, -(strlen($d) + 1)) === '.' . $d) {
                    return $e;
                }
            }
        }

        if ($domaine === 'univ-pau.fr' || $domaine === 'etud.univ-pau.fr' || $domaine === 'iutbayonne.univ-pau.fr') {
            return ['id_etablissement' => 1, 'nom' => 'UPPA'];
        }

        return null;
    }

    public function creer(array $d, string $motDePasse): bool
    {
        if ($this->pseudoExiste($d['pseudo']) || $this->mailExiste($d['mail'])) {
            return false;
        }

        $stmtMaxId = $this->pdo->query('SELECT MAX(id_utilisateur) FROM UTILISATEUR');
        $maxId = $stmtMaxId->fetchColumn();
        $nouvelId = $maxId ? (int) $maxId + 1 : 1;

        $sql = "INSERT INTO UTILISATEUR 
                (id_utilisateur, avatar, etablissement, mail, mdp, nom, prenom, pseudo, role, solde_pieces) 
                VALUES 
                (:id_utilisateur, :avatar, :etablissement, :mail, :mdp, :nom, :prenom, :pseudo, :role, :solde_pieces)";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'id_utilisateur' => $nouvelId,
            'avatar'         => 'default.png',
            'etablissement'  => $d['etablissement'] ?? 1,
            'mail'           => strtolower(trim($d['mail'])),
            'mdp'            => password_hash($motDePasse, PASSWORD_DEFAULT),
            'nom'            => $d['nom'],
            'prenom'         => $d['prenom'],
            'pseudo'         => $d['pseudo'],
            'role'           => $d['role'],
            'solde_pieces'   => 0
        ]);
    }

    public function modifierMotDePasse(int $id, string $nouveauMdp): bool
    {
        $stmt = $this->pdo->prepare('UPDATE UTILISATEUR SET mdp = :mdp WHERE id_utilisateur = :id');
        return $stmt->execute([
            'mdp' => password_hash($nouveauMdp, PASSWORD_DEFAULT),
            'id'  => $id
        ]);
    }

    public function supprimer(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM UTILISATEUR WHERE id_utilisateur = :id');
        return $stmt->execute(['id' => $id]);
    }

}