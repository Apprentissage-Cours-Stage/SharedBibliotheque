<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'includes/db.php';

// Vérifier que l'utilisateur est connecté et admin
if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'Administrateur') {
  header("Location: signin.php");
  exit();
}

$message = '';
$messageType = '';

// Ajout d'un genre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_genre'])) {
  $nomGenre = trim($_POST['nom_genre']);
  if (!empty($nomGenre)) {
    $stmt = $conn->prepare("INSERT INTO genre (`Libéllé_Genre`) VALUES (?)");
    $stmt->bind_param("s", $nomGenre);
    if ($stmt->execute()) {
      $message = "Genre ajouté avec succès.";
      $messageType = "success";
    } else {
      $message = "Erreur lors de l'ajout du genre.";
      $messageType = "error";
    }
  }
}

// Suppression d'un genre
if (isset($_GET['delete_genre'])) {
  $idGenre = (int)$_GET['delete_genre'];
  $stmt = $conn->prepare("DELETE FROM genre WHERE ID_Genre = ?");
  $stmt->bind_param("i", $idGenre);
  if ($stmt->execute()) {
    $message = "Genre supprimé avec succès.";
    $messageType = "success";
  } else {
    $message = "Erreur lors de la suppression du genre.";
    $messageType = "error";
  }
}

// Ajout d'un auteur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_auteur'])) {
  $nomAuteur = trim($_POST['nom_auteur']);
  if (!empty($nomAuteur)) {
    $stmt = $conn->prepare("INSERT INTO auteurs (Nom_Auteur) VALUES (?)");
    $stmt->bind_param("s", $nomAuteur);
    if ($stmt->execute()) {
      $message = "Auteur ajouté avec succès.";
      $messageType = "success";
    } else {
      $message = "Erreur lors de l'ajout de l'auteur.";
      $messageType = "error";
    }
  }
}

// Suppression d'un auteur
if (isset($_GET['delete_auteur'])) {
  $idAuteur = (int)$_GET['delete_auteur'];
  $stmt = $conn->prepare("DELETE FROM auteurs WHERE ID_Auteur = ?");
  $stmt->bind_param("i", $idAuteur);
  if ($stmt->execute()) {
    $message = "Auteur supprimé avec succès.";
    $messageType = "success";
  } else {
    $message = "Erreur lors de la suppression de l'auteur.";
    $messageType = "error";
  }
}

// Récupération des genres et auteurs
$genres = $conn->query("SELECT * FROM genre ORDER BY Libéllé_Genre ASC");
$auteurs = $conn->query("SELECT * FROM auteurs ORDER BY Nom_Auteur ASC");
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <title>Gestion Genres & Auteurs</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

  <header>
    <div class="bar">
      <div class="brand">
        <div class="dot"></div> Bibliothèque
      </div>
      <nav>
        <a href="index.php">Accueil</a>
        <a href="dashboard.php">Dashboard</a>
        <a href="books_admins.php">Gestion des livres</a>
        <a href="users.php">Gestions des utilisateurs</a>
        <a href="genres.php">Gestions des genres/auteurs</a>
        <a href="logout.php" class="button secondary">Déconnexion</a>
      </nav>
    </div>
  </header>

  <main class="container">
    <section>
      <h1>Gestion des Genres et Auteurs</h1>

      <?php if ($message): ?>
        <div class="alert <?= $messageType === 'error' ? 'error' : '' ?>">
          <?= htmlspecialchars($message) ?>
        </div>
      <?php endif; ?>

      <!-- Gestion des genres -->
      <section style="margin-top: 20px;">
        <h2>Genres</h2>
        <form method="POST" style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 16px;">
          <input type="text" name="nom_genre" placeholder="Nom du genre" required>
          <button type="submit" name="add_genre" class="button">Ajouter</button>
        </form>
        <ul class="simple">
          <?php while ($genre = $genres->fetch_assoc()): ?>
            <li>
              <?= htmlspecialchars($genre['Libéllé_Genre']) ?>
              <a href="genres.php?delete_genre=<?= $genre['ID_Genre'] ?>" class="button secondary" style="margin-left: 10px; background: var(--danger); color: white;">Supprimer</a>
            </li>
          <?php endwhile; ?>
        </ul>
      </section>

      <!-- Gestion des auteurs -->
      <section style="margin-top: 40px;">
        <h2>Auteurs</h2>
        <form method="POST" style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 16px;">
          <input type="text" name="nom_auteur" placeholder="Nom de l'auteur" required>
          <button type="submit" name="add_auteur" class="button">Ajouter</button>
        </form>
        <ul class="simple">
          <?php while ($auteur = $auteurs->fetch_assoc()): ?>
            <li>
              <?= htmlspecialchars($auteur['Nom_Auteur']) ?>
              <a href="genres.php?delete_auteur=<?= $auteur['ID_Auteur'] ?>" class="button secondary" style="margin-left: 10px; background: var(--danger); color: white;">Supprimer</a>
            </li>
          <?php endwhile; ?>
        </ul>
      </section>

    </section>
  </main>

  <footer>
    <p>&copy; <?= date("Y") ?> Bibliothèque</p>
  </footer>

</body>

</html>