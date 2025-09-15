<?php
session_start();
require_once 'includes/db.php';

// Vérifier que l'utilisateur est connecté
if (empty($_SESSION['user_id'])) {
  header("Location: signin.php");
  exit();
}

$userId = $_SESSION['user_id'];
$email = $_SESSION['email'];
$role = $_SESSION['role'];

$message = '';
$messageType = '';

// Traitement du retour de livre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_book'])) {
  $reservationId = (int)$_POST['reservation_id'];
  $bookId = (int)$_POST['book_id'];

  // Mettre à jour l'historique pour indiquer le retour
  $updateHistoryQuery = $conn->prepare("
        UPDATE historique 
        SET Date_Rendu = CURDATE(), Status_reservation = 'Terminées'
        WHERE ID_Reservation = ? AND ID_utilisateurs = ?
    ");
  $updateHistoryQuery->bind_param("ii", $reservationId, $userId);

  if ($updateHistoryQuery->execute()) {
    // Remettre le livre en disponible
    $updateBookQuery = $conn->prepare("UPDATE livres SET Disponibilité = 1 WHERE ID = ?");
    $updateBookQuery->bind_param("i", $bookId);
    $updateBookQuery->execute();

    $message = "Livre rendu avec succès.";
    $messageType = "success";
  } else {
    $message = "Erreur lors de la mise à jour de l'historique.";
    $messageType = "error";
  }
}

// Réservations en cours
$currentQuery = $conn->prepare("
    SELECT l.ID, l.Titre, l.Accroche, a.Nom_Auteur, h.ID_Reservation, h.Date_Reservation, s.Libéllé_Status
    FROM historique h
    JOIN livres l ON h.ID_Livres = l.ID
    JOIN auteurs a ON l.Auteur = a.ID_Auteur
    JOIN status s ON l.Disponibilité = s.ID_Status
    WHERE h.ID_utilisateurs = ? AND h.Status_reservation = 'En Cours'
    ORDER BY h.Date_Reservation DESC
");
$currentQuery->bind_param("i", $userId);
$currentQuery->execute();
$currentResult = $currentQuery->get_result();

// Historique complet
$historyQuery = $conn->prepare("
    SELECT l.Titre, l.Accroche, a.Nom_Auteur, h.Date_Reservation, h.Date_Rendu, h.Status_reservation
    FROM historique h
    JOIN livres l ON h.ID_Livres = l.ID
    JOIN auteurs a ON l.Auteur = a.ID_Auteur
    WHERE h.ID_utilisateurs = ?
    ORDER BY h.Date_Reservation 
");
$historyQuery->bind_param("i", $userId);
$historyQuery->execute();
$historyResult = $historyQuery->get_result();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <title>Mon compte - Bibliothèque</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
  <script>
    function toggleResume(button) {
      const resumeDiv = button.nextElementSibling;
      if (resumeDiv.style.display === "none" || resumeDiv.style.display === "") {
        resumeDiv.style.display = "block";
        button.textContent = "Masquer le résumé";
      } else {
        resumeDiv.style.display = "none";
        button.textContent = "Résumé";
      }
    }
  </script>

  <header>
    <div class="bar">
      <div class="brand">
        <div class="dot"></div> Bibliothèque
      </div>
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
    </div>
  </header>

  <main class="container">
    <section>
      <h1>Mon compte</h1>
      <p><strong>Email :</strong> <?= htmlspecialchars($email) ?></p>
      <p><strong>Rôle :</strong> <?= htmlspecialchars($role) ?></p>
    </section>

    <?php if ($message): ?>
      <div class="alert <?= $messageType === 'error' ? 'error' : '' ?>">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <!-- Réservations en cours -->
    <section>
      <h2>Mes réservations en cours</h2>
      <?php if ($currentResult && $currentResult->num_rows > 0): ?>
        <div class="books">
          <?php while ($row = $currentResult->fetch_assoc()): ?>
            <div class="book">
              <h3><?= htmlspecialchars($row['Titre']) ?></h3>
              <div class="meta">
                <strong>Auteur:</strong> <?= htmlspecialchars($row['Nom_Auteur']) ?><br>
                <strong>Réservé le:</strong> <?= date('d/m/Y', strtotime($row['Date_Reservation'])) ?>
              </div>
              <?php if (!empty($row['Accroche'])): ?>
                <p style="font-size: 14px; color: var(--muted); margin: 8px 0;">
                  <?= htmlspecialchars($row['Accroche']) ?>
                </p>
              <?php endif; ?>
              <div style="margin-top: auto; display: flex; justify-content: space-between; align-items: center;">
                <span class="tag" style="background: linear-gradient(135deg,#f59e0b,#d97706)">
                  Réservé
                </span>
                <form method="POST" style="margin: 0;">
                  <input type="hidden" name="reservation_id" value="<?= $row['ID_Reservation'] ?>">
                  <input type="hidden" name="book_id" value="<?= $row['ID'] ?>">
                  <button type="submit" name="return_book" class="button" style="background: var(--danger);">
                    Rendre
                  </button>
                </form>
              </div>
            </div>
          <?php endwhile; ?>
        </div>
      <?php else: ?>
        <p>Aucune réservation en cours.</p>
      <?php endif; ?>
    </section>

    <!-- Historique complet -->
    <section style="margin-top: 40px;">
      <h2>Historique de mes réservations</h2>
      <?php if ($historyResult && $historyResult->num_rows > 0): ?>
        <div class="books">
          <?php while ($row = $historyResult->fetch_assoc()): ?>
            <div class="book">
              <h3><?= htmlspecialchars($row['Titre']) ?></h3>
              <div class="meta">
                <strong>Auteur:</strong> <?= htmlspecialchars($row['Nom_Auteur']) ?><br>
                <strong>Réservé le:</strong> <?= date('d/m/Y', strtotime($row['Date_Reservation'])) ?><br>
                <?php if (!empty($row['Date_Rendu'])): ?>
                  <strong>Rendu le:</strong> <?= date('d/m/Y', strtotime($row['Date_Rendu'])) ?><br>
                <?php endif; ?>
                <strong>Statut:</strong> <?= htmlspecialchars($row['Status_reservation']) ?>
              </div>

              <?php if (!empty($row['Accroche'])): ?>
                <button type="button" class="button" style="background: linear-gradient(135deg,var(--primary),#10b981);" onclick="toggleResume(this)">
                  Résumé
                </button>
                <div class="resume-text" style="display:none; margin-top:8px; font-size:14px; color:var(--muted);">
                  <?= htmlspecialchars($row['Accroche']) ?>
                </div>
              <?php endif; ?>
            </div> <!-- ✅ fermeture de .book -->
          <?php endwhile; ?>
        </div>
      <?php else: ?>
        <p>Aucun historique trouvé.</p>
      <?php endif; ?>
    </section>
  </main>


  <footer>
    <p>&copy; <?= date("Y") ?> Bibliothèque</p>
  </footer>

</body>

</html>