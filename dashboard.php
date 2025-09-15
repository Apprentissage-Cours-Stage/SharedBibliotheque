<!-- le Dashboard Admin -->
<?php
session_start();
require_once 'includes/db.php';

if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'Administrateur') {
    header("Location: index.php");
    exit();
}

if (!$_SESSION || $_SESSION['role'] !== 'Administrateur') {
    echo "<h1>Accès refusé</h1><p>Cette page est réservée aux administrateurs.</p>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Administrateur</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header>
  <h1>Bienvenue à la Bibliothèque</h1>
  <nav>
    <a href="index.php">Accueil</a>
    <a href="books_admins.php">Gestion des livres</a>
    <a href="users.php">Gestions des utilisateurs</a>
    <a href="genres.php">Gestions des genres/auteurs</a>
    <a href="logout.php" class="button secondary" style="margin-left: 10px;">Déconnexion</a>
  </nav>
</header>

<main class="container">
  <section>
    <h2>Tableau de bord administrateur</h2>
    <p class="subtitle">Gérez les contenus et les utilisateurs de la bibliothèque.</p>

    <div class="admin-links">
      <a href="books_admins.php" class="button">📚 Gérer les livres</a>
      <a href="users.php" class="button">👥 Gérer les utilisateurs</a>
      <a href="genres.php" class="button">🏷️ Gérer les genres</a>
    </div>
  </section>
</main>

<footer>
  <p>&copy; <?= date("Y") ?> Bibliothèque</p>
</footer>

</body>
</html>
