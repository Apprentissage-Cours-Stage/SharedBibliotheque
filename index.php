<?php
// Activer l'affichage des erreurs pour le débogage (à désactiver en production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Vérifier l'existence du fichier de connexion
if (!file_exists('includes/db.php')) {
    die('<h1>Erreur de configuration</h1><p>Le fichier de connexion à la base de données est introuvable.</p>');
}

require_once 'includes/db.php';

// Vérifier la connexion à la base de données
if (!isset($conn) || !$conn) {
    die('<h1>Erreur de connexion</h1><p>Impossible de se connecter à la base de données.</p>');
}

// Redirection si l'utilisateur est déjà connecté
if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    $query = $conn->prepare("SELECT role FROM users WHERE id = ?");
    
    if (!$query) {
        error_log("Erreur de préparation de requête: " . $conn->error);
    } else {
        $query->bind_param("i", $userId);
        $query->execute();
        $result = $query->get_result();
        
        if ($result && $result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if ($user['role'] === 'admin') {
                header("Location: admin/index.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();
        }
        $query->close();
    }
}

// Récupération des 5 derniers livres disponibles pour affichage
$booksQuery = "SELECT l.ID, l.Titre, l.Accroche, l.Date_Publi,
a.Nom_Auteur, g.Libellé_Genre, s.Libellé_Status
FROM livres l
JOIN auteurs a ON l.Auteur = a.ID_Auteur
JOIN genre g ON l.Genre = g.ID_Genre
ORDER BY l.ID DESC
LIMIT 5";
$booksResult = $conn->query($booksQuery);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bibliothèque - Accueil</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <h1>Bienvenue à la Bibliothèque</h1>
        <nav>
            <a href="signup.php">Inscription</a> |
            <a href="signin.php">Connexion</a>
        </nav>
    </header>

    <main>
        <section>
            <h2>Livres récemment disponibles</h2>
            <?php if ($booksResult && $booksResult->num_rows > 0): ?>
                <ul>
                    <?php while ($book = $booksResult->fetch_assoc()): ?>
                        <li>
                            <strong><?= htmlspecialchars($book['Titre']) ?></strong> par <?= htmlspecialchars($book['Nom_Auteur']) ?> 
                            (<?= htmlspecialchars($book['Date_Publi']) ?>) - Genre: <?= htmlspecialchars($book['Libellé_Genre']) ?>
                        </li>
                    <?php endwhile; ?>
                </ul>
            <?php else: ?>
                <p>Aucun livre disponible pour le moment.</p>
            <?php endif; ?>
        </section>

        <section>
            <h2>Commencez dès maintenant</h2>
            <p>Inscrivez-vous pour réserver vos livres préférés ou connectez-vous si vous avez déjà un compte.</p>
            <a href="signup.php" class="button">S'inscrire</a>
            <a href="signin.php" class="button">Se connecter</a>
        </section>
    </main>

    <footer>
        <p>&copy; <?= date("Y") ?> Bibliothèque</p>
    </footer>
</body>
</html>
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>