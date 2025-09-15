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
require_once 'includes/db.php'; // définit $conn (MySQLi)

if (!isset($conn) || $conn->connect_error) {
    die('<h1>Erreur de connexion</h1><p>Impossible de se connecter à la base de données.</p>');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Adresse e-mail invalide.";
    } else {
        $stmt = $conn->prepare("SELECT ID_Utilisateurs, Email, MDP, Role FROM connexion WHERE Email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['MDP'])) {
            $_SESSION['user_id'] = $user['ID_Utilisateurs'];
            $_SESSION['email']   = $user['Email'];
            $_SESSION['role'] = $user['Role'];
            header("Location: index.php");
            exit;
        } else {
            $error = "Identifiants incorrects.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Connexion - Bibliothèque</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header>
  <div class="bar">
    <div class="brand">
      <div class="dot"></div> Bibliothèque
    </div>
    <nav>
      <a href="signup.php">Inscription</a>
      <a href="signin.php" class="active">Connexion</a>
    </nav>
  </div>
</header>

<main class="container">
  <section>
    <h1>Connexion</h1>
    <p class="subtitle">Accédez à votre compte pour réserver vos livres.</p>

    <?php if (!empty($error)): ?>
      <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (!empty($_GET['success'])): ?>
      <div class="alert">Inscription réussie, vous pouvez vous connecter.</div>
    <?php endif; ?>

    <form method="post">
      <label for="email">Adresse e-mail</label>
      <input type="email" id="email" name="email" required>

      <label for="password">Mot de passe</label>
      <input type="password" id="password" name="password" required>

      <button type="submit" class="button">Se connecter</button>
    </form>

    <div class="spacer"></div>
    <p class="center">Pas encore de compte ? <a href="signup.php">Inscrivez-vous</a></p>
    <div class="spacer"></div>
    <div class="center">
      <a href="index.php" class="button secondary">← Retour à l'accueil</a>
    </div>
  </section>
</main>

<footer>
  © 2025 Bibliothèque
</footer>

</body>
</html>
