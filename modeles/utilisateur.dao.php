<?php
// =====================================================================
// UtilisateurDao : accès à la table UTILISATEUR.
// Changement principal : le PDO est passé au constructeur (avant : "global $pdo").
// =====================================================================

class UtilisateurDao
{
    // Connexion à la base
    private PDO $pdo;

    // Le contrôleur fournit la connexion : new UtilisateurDao($this->getPdo())
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // Cherche un utilisateur par pseudo ; tableau associatif ou null
    public function trouverParPseudo(string $pseudo): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM UTILISATEUR WHERE pseudo = :pseudo LIMIT 1');
        $stmt->execute(['pseudo' => $pseudo]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        // fetch() renvoie false si rien trouvé -> on renvoie null
        return $user ?: null;
    }

    // Cherche un utilisateur par e-mail (mis en minuscules)
    public function trouverParEmail(string $mail): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM UTILISATEUR WHERE mail = :mail LIMIT 1');
        $stmt->execute(['mail' => strtolower(trim($mail))]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    // Cherche un utilisateur par identifiant
    public function trouverParId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM UTILISATEUR WHERE id_utilisateur = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    // Vrai si le pseudo est déjà pris
    public function pseudoExiste(string $pseudo): bool
    {
        return $this->trouverParPseudo($pseudo) !== null;
    }

    // Vrai si l'e-mail est déjà utilisé
    public function mailExiste(string $mail): bool
    {
        $stmt = $this->pdo->prepare('SELECT id_utilisateur FROM UTILISATEUR WHERE mail = :mail LIMIT 1');
        $stmt->execute(['mail' => strtolower(trim($mail))]);
        return (bool) $stmt->fetch();
    }

    // Retrouve l'établissement à partir du domaine de l'e-mail (après le @)
    public function trouverEtablissementParMail(string $mail): ?array
    {
        // "x@iutbayonne.univ-pau.fr" -> "iutbayonne.univ-pau.fr"
        $domaine = strtolower(substr(strrchr($mail, '@'), 1));

        // Parcourt les établissements connus en base
        $stmt = $this->pdo->query('SELECT * FROM ETABLISSEMENT');
        $etablissements = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($etablissements as $e) {
            if (isset($e['domaine_mail'])) {
                $d = strtolower($e['domaine_mail']);
                // Domaine identique OU sous-domaine (ex : etud.univ-pau.fr pour univ-pau.fr)
                if ($domaine === $d || str_ends_with($domaine, '.' . $d)) {
                    return $e;
                }
            }
        }

        // Valeur de secours : tout ce qui finit par univ-pau.fr est rattaché à l'UPPA (id 1)
        // (avant, iutbayonne.univ-pau.fr était refusé dans ce fichier mais accepté dans profil.dao.php)
        if ($domaine === 'univ-pau.fr' || str_ends_with($domaine, '.univ-pau.fr')) {
            return ['id_etablissement' => 1, 'nom' => 'UPPA'];
        }

        // Domaine inconnu
        return null;
    }

    // Crée un compte ; renvoie vrai si l'insertion a réussi
    public function creer(array $d, string $motDePasse): bool
    {
        // Double sécurité : pseudo ou mail déjà pris -> échec
        if ($this->pseudoExiste($d['pseudo']) || $this->mailExiste($d['mail'])) {
            return false;
        }

        // Calcul du prochain id (la colonne n'est pas en AUTO_INCREMENT dans votre base)
        $stmtMaxId = $this->pdo->query('SELECT MAX(id_utilisateur) FROM UTILISATEUR');
        $maxId = $stmtMaxId->fetchColumn();
        $nouvelId = $maxId ? (int) $maxId + 1 : 1;

        // Case newsletter cochée ?
        $inscritNewsletter = !empty($d['newsletter']);

        $sql = "INSERT INTO UTILISATEUR
                (id_utilisateur, avatar, etablissement, mail, mdp, nom, prenom, pseudo, role, solde_pieces, newsletter, date_newsletter)
                VALUES
                (:id_utilisateur, :avatar, :etablissement, :mail, :mdp, :nom, :prenom, :pseudo, :role, :solde_pieces, :newsletter, :date_newsletter)";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            'id_utilisateur'  => $nouvelId,
            'avatar'          => 'default.png',
            'etablissement'   => $d['etablissement'] ?? 1,
            'mail'            => strtolower(trim($d['mail'])),
            'mdp'             => password_hash($motDePasse, PASSWORD_DEFAULT), // jamais le mot de passe en clair
            'nom'             => $d['nom'],
            'prenom'          => $d['prenom'],
            'pseudo'          => $d['pseudo'],
            'role'            => $d['role'],
            'solde_pieces'    => 0,
            'newsletter'      => $inscritNewsletter ? 1 : 0,
            'date_newsletter' => $inscritNewsletter ? date('Y-m-d H:i:s') : null, // preuve du consentement
        ]);
    }

    // Inscrit / désinscrit de la newsletter
    public function majNewsletter(int $idUtilisateur, bool $inscrit): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE UTILISATEUR SET newsletter = :newsletter, date_newsletter = :date_newsletter WHERE id_utilisateur = :id'
        );

        return $stmt->execute([
            'newsletter'      => $inscrit ? 1 : 0,
            'date_newsletter' => $inscrit ? date('Y-m-d H:i:s') : null, // date effacée à la désinscription
            'id'              => $idUtilisateur,
        ]);
    }

    // Change le mot de passe (haché)
    public function modifierMotDePasse(int $id, string $nouveauMdp): bool
    {
        $stmt = $this->pdo->prepare('UPDATE UTILISATEUR SET mdp = :mdp WHERE id_utilisateur = :id');
        return $stmt->execute([
            'mdp' => password_hash($nouveauMdp, PASSWORD_DEFAULT),
            'id'  => $id,
        ]);
    }

    // NOUVEAU : ajoute des pièces au solde (avant : requête écrite directement dans salonVert.php)
    public function ajouterPieces(int $idUtilisateur, int $nombre): bool
    {
        $stmt = $this->pdo->prepare('UPDATE UTILISATEUR SET solde_pieces = solde_pieces + :nb WHERE id_utilisateur = :id');
        return $stmt->execute(['nb' => $nombre, 'id' => $idUtilisateur]);
    }

    // NOUVEAU : lit le solde actuel de pièces
    public function getSolde(int $idUtilisateur): int
    {
        $stmt = $this->pdo->prepare('SELECT solde_pieces FROM UTILISATEUR WHERE id_utilisateur = :id');
        $stmt->execute(['id' => $idUtilisateur]);
        return (int) $stmt->fetchColumn();
    }

    // Supprime un compte
    public function supprimer(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM UTILISATEUR WHERE id_utilisateur = :id');
        return $stmt->execute(['id' => $id]);
    }
}
