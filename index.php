<?php
// Debug (à désactiver en prod)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Connexion BDD
if (!file_exists('includes/db.php')) {
    die('<h1>Erreur de configuration</h1><p>Le fichier de connexion à la base de données est introuvable.</p>');
}
require_once 'includes/db.php';

// Récupération des 5 derniers livres disponibles
$booksQuery = "SELECT l.ID, l.Titre, l.Accroche, l.Date_Publi,
a.Nom_Auteur, g.Libéllé_Genre, s.Libéllé_Status, l.Image
FROM livres l
JOIN auteurs a ON l.Auteur = a.ID_Auteur
JOIN genre g ON l.Genre = g.ID_Genre
JOIN status s ON l.Disponibilité = s.ID_Status
WHERE s.Libéllé_Status = 'Disponible'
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
            <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'Administrateur'): ?>
                <a href="dashboard.php" class="button" style="margin-left: 10px;">Dashboard</a>
            <?php endif; ?>
            <?php if (!empty($_SESSION['user_id'])): ?>
                <a href="books.php">Catalogue</a>
                <a href="profile.php">Mon compte</a>
                <a href="logout.php" class="button secondary" style="margin-left: 10px;">Déconnexion</a>
            <?php endif ?>
            <?php if (empty($_SESSION['user_id'])) : ?>
                <a href="signup.php">Inscription</a>
                <a href="signin.php">Connexion</a>
            <?php endif; ?>
        </nav>

    </header>

    <main>
        <section>
            <h2>Livres récemment disponibles</h2>
            <?php if ($booksResult && $booksResult->num_rows > 0): ?>
                <div class="books">
                    <?php while ($book = $booksResult->fetch_assoc()): ?>
                        <div class="book">
                            <?php if (!empty($book['Image'])): ?>
                                <img src="data:image/jpeg;base64,<?= base64_encode($book['Image']) ?>"
                                    alt="<?= htmlspecialchars($book['Titre']) ?>"
                                    style="width:100%; height:auto; border-radius:8px; margin-bottom:10px;">
                            <?php endif; ?>
                            <h3><?= htmlspecialchars($book['Titre']) ?></h3>
                            <div class="meta">
                                <strong>Auteur :</strong> <?= htmlspecialchars($book['Nom_Auteur']) ?><br>
                                <strong>Genre :</strong> <?= htmlspecialchars($book['Libéllé_Genre']) ?><br>
                                <strong>Publication :</strong> <?= htmlspecialchars($book['Date_Publi']) ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p>Aucun livre disponible pour le moment.</p>
            <?php endif; ?>
        </section>

        <section>
            <h2>Commencez dès maintenant</h2>
            <?php if (empty($_SESSION['user_id'])): ?>
                <p>Inscrivez-vous pour réserver vos livres préférés ou connectez-vous si vous avez déjà un compte.</p>
                <a href="signup.php" class="button">S'inscrire</a>
                <a href="signin.php" class="button">Se connecter</a>
            <?php else: ?>
                <p>Bienvenue, vous pouvez accéder à votre espace personnel.</p>
                <a href="profile.php" class="button">Mon compte</a>
            <?php endif; ?>
        </section>
    </main>

    <footer>
        <p>&copy; <?= date("Y") ?> Bibliothèque</p>
    </footer>
</body>

</html>