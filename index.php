<?php
session_start();
require_once 'includes/db.php'; // Connexion à la base de données

// Redirection si l'utilisateur est déjà connecté
if (isset($_SESSION['user_id'])) {
    // Récupérer le rôle de l'utilisateur
    $userId = $_SESSION['user_id'];
    $query = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $query->bind_param("i", $userId);
    $query->execute();
    $result = $query->get_result();
    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if ($user['role'] === 'admin') {
            header("Location: admin/index.php"); // Dashboard admin
        } else {
            header("Location: dashboard.php"); // Dashboard utilisateur
        }
        exit();
    }
}

// Récupération des 5 derniers livres disponibles pour affichage
$booksQuery = "SELECT id, titre, auteur, date_publication, genre FROM livres WHERE statut = 'Disponible' ORDER BY id DESC LIMIT 5";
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
                            <strong><?= htmlspecialchars($book['titre']) ?></strong> par <?= htmlspecialchars($book['auteur']) ?> 
                            (<?= htmlspecialchars($book['date_publication']) ?>) - Genre: <?= htmlspecialchars($book['genre']) ?>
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
