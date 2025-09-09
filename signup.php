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
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role     = 'Simple Utilisateurs';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Adresse e-mail invalide.";
    } else {
        // Vérifier si l'email existe déjà
        $stmt = $conn->prepare("SELECT ID_Utilisateurs FROM connexion WHERE Email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Cet email est déjà utilisé.";
        } else {
            $stmt->close();
            // Insérer le nouvel utilisateur
            $stmt = $conn->prepare("INSERT INTO connexion (Email, MDP, Role) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $email, $password, $role);
            if ($stmt->execute()) {
                header("Location: signin.php?success=1");
                exit;
            } else {
                $error = "Erreur lors de l'inscription.";
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Inscription - Bibliothèque</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header>
  <div class="bar">
    <div class="brand">
      <div class="dot"></div> Bibliothèque
    </div>
    <nav>
      <a href="signup.php" class="active">Inscription</a>
      <a href="signin.php">Connexion</a>
    </nav>
  </div>
</header>

<main class="container">
  <section>
    <h1>Créer un compte</h1>
    <p class="subtitle">Rejoignez notre bibliothèque et réservez vos livres en ligne.</p>

    <?php if (!empty($error)): ?>
      <div class="alert error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post">
      <label for="email">Adresse e-mail</label>
      <input type="email" id="email" name="email" required>

      <label for="password">Mot de passe</label>
      <input type="password" id="password" name="password" required>

      <button type="submit" class="button">S'inscrire</button>
    </form>

    <div class="spacer"></div>
    <p class="center">Déjà inscrit ? <a href="signin.php">Connectez-vous</a></p>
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
