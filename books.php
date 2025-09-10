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


header('Content-Type: text/html; charset=UTF-8');

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: signin.php");
    exit();
}

$userId = $_SESSION['user_id'];
$message = '';
$messageType = '';

// Traitement de la réservation
if ($_POST && isset($_POST['reserve_book'])) {
    $bookId = (int)$_POST['book_id'];

    // Vérifier si le livre est disponible
    $checkQuery = $conn->prepare("SELECT l.Titre, s.Libéllé_Status FROM livres l 
                                  JOIN status s ON l.Disponibilité = s.ID_Status 
                                  WHERE l.ID = ? AND s.Libéllé_Status = 'Disponible'");
    $checkQuery->bind_param("i", $bookId);
    $checkQuery->execute();
    $checkResult = $checkQuery->get_result();

    if ($checkResult->num_rows > 0) {
        $book = $checkResult->fetch_assoc();

        // Créer la réservation sans vérifier si elle existe déjà
        $reserveQuery = $conn->prepare("
            INSERT INTO historique (ID_utilisateurs, ID_Livres, Date_Reservation, Status_reservation) 
            VALUES (?, ?, NOW(), 'En Cours')
        ");
        $reserveQuery->bind_param("ii", $userId, $bookId);

        if ($reserveQuery->execute()) {
            // Changer le statut du livre à "Réservé" (ID 2)
            $updateQuery = $conn->prepare("UPDATE livres SET Disponibilité = 2 WHERE ID = ?");
            $updateQuery->bind_param("i", $bookId);
            $updateQuery->execute();

            $message = "Livre '{$book['Titre']}' réservé avec succès !";
            $messageType = 'success';
        } else {
            $message = "Erreur lors de la réservation.";
            $messageType = 'error';
        }
    } else {
        $message = "Ce livre n'est plus disponible.";
        $messageType = 'error';
    }
}

// Récupération des filtres
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
$genreFilter = isset($_GET['genre']) ? (int)$_GET['genre'] : 0;
$statusFilter = isset($_GET['status']) ? (int)$_GET['status'] : 0;

// Construction de la requête avec filtres
$whereConditions = [];
$params = [];
$types = '';

if ($searchTerm) {
    $whereConditions[] = "(l.Titre LIKE ? OR a.Nom_Auteur LIKE ?)";
    $searchParam = "%$searchTerm%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'ss';
}

if ($genreFilter > 0) {
    $whereConditions[] = "l.Genre = ?";
    $params[] = $genreFilter;
    $types .= 'i';
}

if ($statusFilter > 0) {
    $whereConditions[] = "l.Disponibilité = ?";
    $params[] = $statusFilter;
    $types .= 'i';
}

$whereClause = $whereConditions ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Requête principale
$booksQuery = "SELECT l.ID, l.Titre, l.Accroche, l.Date_Publi, a.Nom_Auteur, g.Libéllé_Genre, s.Libéllé_Status, s.ID_Status, l.Image
               FROM livres l
               JOIN auteurs a ON l.Auteur = a.ID_Auteur
               JOIN genre g ON l.Genre = g.ID_Genre
               JOIN status s ON l.Disponibilité = s.ID_Status
               $whereClause
               ORDER BY l.Titre ASC";

$stmt = $conn->prepare($booksQuery);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$booksResult = $stmt->get_result();

// Récupération des genres pour le filtre
$genresQuery = "SELECT ID_Genre, Libéllé_Genre FROM genre ORDER BY Libéllé_Genre";
$genresResult = $conn->query($genresQuery);

// Récupération des statuts pour le filtre
$statusQuery = "SELECT ID_Status, Libéllé_Status FROM status ORDER BY Libéllé_Status";
$statusResult = $conn->query($statusQuery);
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bibliothèque - Catalogue</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>
    <header>
        <div class="bar">
            <div class="brand">
                <div class="dot"></div>
                Bibliothèque
            </div>
            <nav>
                <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'Administrateur'): ?>
                    <a href="dashboard.php" class="button" style="margin-left: 10px;">Dashboard</a>
                <?php endif; ?>
                <a href="index.php">Accueil</a>
                <a href="books.php">Catalogue</a>
                <a href="profile.php">Mon Compte</a>
                <a href="logout.php">Déconnexion</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="hero">
            <h1>Catalogue des Livres</h1>
            <p class="subtitle">Découvrez et réservez vos livres préférés</p>
        </div>

        <?php if ($message): ?>
            <div class="alert <?= $messageType === 'error' ? 'error' : '' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <section>
            <h2>Recherche et Filtres</h2>
            <form method="GET" style="display: grid; grid-template-columns: 1fr 200px 200px auto; gap: 12px; align-items: end;">
                <div>
                    <label for="search">Rechercher un livre ou auteur</label>
                    <input type="text" id="search" name="search" value="<?= htmlspecialchars($searchTerm) ?>" placeholder="Titre ou auteur...">
                </div>

                <div>
                    <label for="genre">Genre</label>
                    <select id="genre" name="genre">
                        <option value="0">Tous les genres</option>
                        <?php while ($genre = $genresResult->fetch_assoc()): ?>
                            <option value="<?= $genre['ID_Genre'] ?>" <?= $genreFilter == $genre['ID_Genre'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($genre['Libéllé_Genre']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div>
                    <label for="status">Statut</label>
                    <select id="status" name="status">
                        <option value="0">Tous les statuts</option>
                        <?php while ($status = $statusResult->fetch_assoc()): ?>
                            <option value="<?= $status['ID_Status'] ?>" <?= $statusFilter == $status['ID_Status'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($status['Libéllé_Status']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <button type="submit" class="button">Filtrer</button>
            </form>
        </section>

        <section>
            <h2>Livres Disponibles</h2>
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
                                <strong>Auteur:</strong> <?= htmlspecialchars($book['Nom_Auteur']) ?><br>
                                <strong>Genre:</strong> <?= htmlspecialchars($book['Libéllé_Genre']) ?><br>
                                <strong>Publication:</strong> <?= htmlspecialchars($book['Date_Publi']) ?>
                            </div>

                            <?php if ($book['Accroche']): ?>
                                <p style="font-size: 14px; color: var(--muted); margin: 8px 0;">
                                    <?= htmlspecialchars($book['Accroche']) ?>
                                </p>
                            <?php endif; ?>

                            <div style="margin-top: auto; display: flex; justify-content: space-between; align-items: center;">
                                <span class="tag" style="background: <?= $book['ID_Status'] == 1 ? 'linear-gradient(135deg,var(--primary),#10b981)' : ($book['ID_Status'] == 2 ? 'linear-gradient(135deg,#f59e0b,#d97706)' : 'linear-gradient(135deg,var(--danger),#dc2626)') ?>">
                                    <?= htmlspecialchars($book['Libéllé_Status']) ?>
                                </span>

                                <?php if ($book['ID_Status'] == 1): // Disponible 
                                ?>
                                    <form method="POST" style="margin: 0;">
                                        <input type="hidden" name="book_id" value="<?= $book['ID'] ?>">
                                        <button type="submit" name="reserve_book" class="button" style="padding: 6px 12px; font-size: 13px;">
                                            Réserver
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p>Aucun livre trouvé avec ces critères.</p>
            <?php endif; ?>
        </section>
    </div>

    <footer>
        <p>&copy; <?= date("Y") ?> Bibliothèque</p>
    </footer>
</body>

</html>