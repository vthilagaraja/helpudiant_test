# HELPudiant : passage à l'architecture contrôleurs (modèle yabontiap)

## Principe

Avant : une page `.php` par écran (login.php, salonRouge.php...), chacune avec son SQL, son HTML en `echo` et parfois son propre `new PDO`.

Maintenant : **une seule porte d'entrée**, `index.php`.

```
index.php?controleur=salon&methode=afficher&id_salon=3
        │
        ├─ include.php              (Composer, constantes, Twig, Bd, session, modèles, contrôleurs)
        ├─ ControllerFactory        ("salon" -> new ControllerSalon)
        └─ ControllerSalon->afficher()
               ├─ DAO (SalonDAO, MessageDAO...)  -> SQL
               └─ Twig  -> salon.html.twig       -> HTML
```

## Installation

1. Dézippe **par-dessus** ton projet (les fichiers du zip remplacent les anciens).
2. Les fichiers non présents dans le zip sont **inchangés** (classes `.class.php`, `profil.dao.php`, `categorie.dao.php`, `etablissement.dao.php`, `newsletter.dao.php`, `config/twig.php`, `config/constantes.php`, `composer.json`...).
3. **Supprime** les anciens fichiers devenus inutiles :

```
accueil.php  article.php  contrlCreerSalonRouge.php  contrlQuitterSalon.php
creerSalonRouge.php  envoyerUnMessage.php  inscription.php  login.php  logout.php
magasin.php  newsletter.php  politique_cu.php  profil.php  quitterSalon.php
recuperation.php  reinitialiser_mdp.php  rejoindreSalon.php  salonJaune.php
salonRouge.php  salonVert.php  signalement.php  signalements.php  signaler.php
traiter_signalement.php  config/pdo_signalement.php
templates/salonRouge.html.twig  templates/salonJaune.html.twig
```

## Correspondance ancien fichier -> nouvelle URL

| Ancien fichier | Contrôleur | Méthode |
|---|---|---|
| login.php | utilisateur | login |
| inscription.php | utilisateur | inscription |
| logout.php | utilisateur | logout |
| profil.php | utilisateur | profil |
| recuperation.php | utilisateur | recuperation |
| reinitialiser_mdp.php | utilisateur | reinitialiser |
| accueil.php | salon | accueil |
| salonVert/Rouge/Jaune.php | salon | afficher (`&id_salon=`) |
| creerSalonRouge.php + contrlCreerSalonRouge.php | salon | creer (`&couleur=rouge` ou `jaune`) |
| rejoindreSalon.php | salon | rejoindre (`&id_salon=`) |
| contrlQuitterSalon.php + quitterSalon.php | salon | quitter (POST) |
| bouton « Satisfait » de salonVert.php | salon | satisfait (POST) |
| envoyerUnMessage.php | message | envoyer (POST) |
| signaler.php | signalement | signaler (`&id_message=`) |
| signalements.php | signalement | lister |
| signalement.php | signalement | afficher (`&id=`) |
| traiter_signalement.php | signalement | traiter (`&id=`) |
| magasin.php | magasin | lister |
| article.php | magasin | afficher (`&id=`) |
| newsletter.php | newsletter | gerer |
| politique_cu.php | newsletter | politique |

## Fichiers nouveaux / modifiés

- **Nouveaux** : `index.php`, `controllers/*` (8 fichiers), `templates/salon.html.twig`, `templates/sidebar.html.twig`
- **Modifiés** : `include.php`, `auth.php`, `modeles/bd.class.php`, `utilisateur.dao.php`, `salon.dao.php`, `utiliser.dao.php`, `message.dao.php`, `signalement.dao.php`, `cosmetique.dao.php`, tous les templates restants (liens)

## Bugs corrigés au passage

1. `quitterSalon.php` : les marqueurs SQL (`:idUtilisateur`) ne correspondaient pas aux clés passées (`id_user`) -> erreur PDO.
2. `contrlQuitterSalon.php` testait `$salon['couleur']` au lieu de `couleur_salon` -> on pouvait quitter le salon vert.
3. Pages de signalement : testaient `$_SESSION['auth']` / `$_SESSION['id_utilisateur']`, jamais remplis -> toujours redirigé vers le login. Maintenant : `exigerConnexion()` pour signaler, `exigerRole()` pour modérer.
4. Templates de signalement : `{% block contenu %}` au lieu de `content` -> page vide.
5. `salonVert.php` avait `$id_user = 1` en dur.
6. N'importe qui pouvait lire n'importe quel salon en changeant l'id dans l'URL : maintenant il faut en être membre.
7. Le salon d'envoi d'un message venait de `$_SESSION['id_salon']` (mélange entre onglets) : il est maintenant dans le formulaire et vérifié.
8. `session_start()` appelé plusieurs fois, `config/twig.php` inclus 3 fois, plusieurs `new PDO` : un seul de chaque maintenant.
9. Mot de passe : 10 caractères à la réinitialisation mais 14 à 20 à l'inscription : règle commune (`validerMotDePasse()`).
10. `</title>` et `</body>` en trop dans plusieurs templates.
11. Jetons CSRF ajoutés : envoyer un message, quitter, satisfait, créer un salon, signaler, bannir.
12. `Controller::call()` refuse les méthodes de la classe mère (sinon `?methode=setPdo` était appelable depuis l'URL).

## À vérifier / décider en équipe

- `PREFIXE_TABLE` : je l'ai gardé là où il était déjà utilisé (MessageDAO, SignalementDAO, CosmetiqueDAO). Si ta constante ne vaut pas `''`, aligne les autres DAO.
- `MESSAGE.id_message` : calculé en `MAX+1` comme avant. S'il est en AUTO_INCREMENT, enlève ce calcul dans `MessageDAO::creer()`.
- « Satisfait de la réponse » donne 5 pièces à celui qui clique (comportement d'origine) : on peut cliquer à l'infini. Il faudrait plutôt récompenser celui qui a aidé.
- Rôles modérateurs : `personnel_administratif`, `enseignant`, `administration` (constante dans `ControllerSignalement`).
- Salons sans membres après « quitter » : toujours à faire (trigger ou code).
