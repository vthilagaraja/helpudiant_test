<?php
// =====================================================================
// auth.php : session, connexion, rôles et jetons CSRF.
// Inclus par include.php AVANT tout affichage (sinon les en-têtes HTTP sont déjà envoyés).
// Seul changement par rapport à avant : exigerConnexion() redirige vers le contrôleur.
// =====================================================================

// On démarre la session seulement si elle ne l'est pas déjà (évite le warning "session already started")
if (session_status() === PHP_SESSION_NONE) {
    // Réglages de sécurité du cookie de session
    session_set_cookie_params([
        'httponly' => true,                       // cookie illisible en JavaScript (protège contre le vol par XSS)
        'samesite' => 'Lax',                      // cookie non envoyé par les formulaires d'autres sites
        'secure'   => !empty($_SERVER['HTTPS']),  // cookie envoyé seulement en HTTPS quand le site l'est
    ]);
    // Démarre ou reprend la session : remplit $_SESSION
    session_start();
}

// Vrai si un utilisateur est connecté (son id est rangé en session au login)
function estConnecte(): bool
{
    return !empty($_SESSION['user_id']);
}

// Bloque l'accès si l'utilisateur n'est pas connecté
function exigerConnexion(): void
{
    if (!estConnecte()) {
        // On retient la page demandée pour y revenir après la connexion
        // ex : "controleur=salon&methode=afficher&id_salon=3"
        $_SESSION['apres_login'] = $_SERVER['QUERY_STRING'] ?? '';
        // Redirection vers la page de connexion (passe par le contrôleur Utilisateur)
        header('Location: index.php?controleur=utilisateur&methode=login');
        // On arrête le script : rien d'autre ne doit s'exécuter
        exit;
    }
}

// Bloque l'accès si l'utilisateur n'a pas l'un des rôles autorisés
// Ex : exigerRole(['personnel_administratif']) pour modérer les signalements
function exigerRole(array $rolesAutorises): void
{
    // Il faut d'abord être connecté
    exigerConnexion();
    // Le rôle en session doit être dans la liste (true = comparaison stricte)
    if (!in_array($_SESSION['role'] ?? '', $rolesAutorises, true)) {
        // Code HTTP 403 = accès interdit
        http_response_code(403);
        // Arrêt avec un message
        exit('Accès refusé.');
    }
}

// Renvoie le jeton CSRF nommé $nom et le crée s'il n'existe pas encore
function csrfToken(string $nom): string
{
    if (empty($_SESSION[$nom])) {
        // 32 octets aléatoires sûrs convertis en 64 caractères hexadécimaux
        $_SESSION[$nom] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$nom];
}

// Vrai si le jeton envoyé par le formulaire (champ caché "csrf") est celui de la session
function csrfValide(string $nom): bool
{
    // hash_equals compare en temps constant (empêche de deviner le jeton en mesurant le temps)
    return hash_equals($_SESSION[$nom] ?? '', $_POST['csrf'] ?? '');
}
