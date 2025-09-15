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


// Force UTF-8 output for proper accents
header('Content-Type: text/html; charset=UTF-8');

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_id'])) {
    header("Location: signin.php");
    exit();
}

$userId = (int)$_SESSION['user_id'];
$userQuery = $conn->prepare("SELECT `Role` FROM connexion WHERE ID_Utilisateurs = ?");
$userQuery->bind_param("i", $userId);
$userQuery->execute();
$userResult = $userQuery->get_result();
if (!$userResult || $userResult->num_rows === 0) {
    header("Location: dashboard.php");
    exit();
}
$user = $userResult->fetch_assoc();
if ($user['Role'] !== 'Administrateur') {
    header("Location: dashboard.php");
    exit();
}

$message = '';
$messageType = '';

// Actions admin
if ($_POST) {
    if (isset($_POST['change_status'])) {
        $bookId = (int)$_POST['book_id'];
        $newStatus = (int)$_POST['new_status'];

        $updateQuery = $conn->prepare("UPDATE livres SET `Disponibilité` = ? WHERE ID = ?");
        $updateQuery->bind_param("ii", $newStatus, $bookId);

        if ($updateQuery->execute()) {
            // Si le statut devient "Disponible", supprimer les réservations
            if ($newStatus === 1) {
                $deleteReservQuery = $conn->prepare("DELETE FROM historique WHERE ID_Livres = ? AND Date_Reservation IS NOT NULL");
                $deleteReservQuery->bind_param("i", $bookId);
                $deleteReservQuery->execute();
            }
            $message = "Statut mis à jour avec succès !";
            $messageType = 'success';
        } else {
            $message = "Erreur lors de la mise à jour.";
            $messageType = 'error';
        }
    }

    if (isset($_POST['save_edit'])) {
        $id = (int)$_POST['book_id'];
        $titre = $_POST['titre'];
        $auteur = $_POST['auteur'];
        $genre = $_POST['genre'];
        $datePubli = $_POST['date_publi'];
        $accroche = $_POST['accroche'];

        $stmt = $conn->prepare("
            UPDATE livres l
            JOIN auteurs a ON l.Auteur = a.ID_Auteur
            JOIN genre g ON l.Genre = g.ID_Genre
            SET l.Titre = ?, a.Nom_Auteur = ?, g.Libéllé_Genre = ?, l.Date_Publi = ?, l.Accroche = ?
            WHERE l.ID = ?
        ");
        $stmt->bind_param("sssssi", $titre, $auteur, $genre, $datePubli, $accroche, $id);

        if ($stmt->execute()) {
            $message = "Livre mis à jour avec succès.";
            $messageType = "success";
        } else {
            $message = "Erreur lors de la mise à jour.";
            $messageType = "error";
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
    $titre = trim($_POST['titre']);
    $auteur = (int)$_POST['auteur'];
    $genre = (int)$_POST['genre'];
    $datePubli = $_POST['date_publi'] ?: null;
    $accroche = trim($_POST['accroche']);
    $dispo = (int)$_POST['disponibilite'];
    $imageData = null;

    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $fileTmp  = $_FILES['image']['tmp_name'];
        $fileName = $_FILES['image']['name'];
        $fileSize = (int)$_FILES['image']['size'];

        $allowedExt = ['jpg','jpeg','png','webp','gif'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt)) {
            $message = "Format d'image non autorisé.";
            $messageType = "error";
        } elseif ($fileSize > 4 * 1024 * 1024) {
            $message = "Image trop lourde (max 4 Mo).";
            $messageType = "error";
        } else {
            $imageData = file_get_contents($fileTmp);
        }
    }

    if (empty($messageType) && !empty($titre) && $auteur > 0 && $genre > 0) {
        $stmt = $conn->prepare("
            INSERT INTO livres (Titre, Auteur, Genre, Date_Publi, Accroche, Disponibilité, Image)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $null = NULL; // placeholder pour bind_param
        $stmt->bind_param("siissib", $titre, $auteur, $genre, $datePubli, $accroche, $dispo, $null);
        $stmt->send_long_data(6, $imageData);

        if ($stmt->execute()) {
            $message = "Livre ajouté avec succès.";
            $messageType = "success";
        } else {
            $message = "Erreur lors de l'ajout du livre : " . $stmt->error;
            $messageType = "error";
        }
    }

    if (isset($_POST['save_edit'])) {
        $id = (int)$_POST['book_id'];
        $titre = $_POST['titre'];
        $auteur = $_POST['auteur'];
        $genre = $_POST['genre'];
        $datePubli = $_POST['date_publi'];
        $accroche = $_POST['accroche'];

        $stmt = $conn->prepare("
            UPDATE livres l
            JOIN auteurs a ON l.Auteur = a.ID_Auteur
            JOIN genre g ON l.Genre = g.ID_Genre
            SET l.Titre = ?, a.Nom_Auteur = ?, g.Libéllé_Genre = ?, l.Date_Publi = ?, l.Accroche = ?
            WHERE l.ID = ?
        ");
        $stmt->bind_param("sssssi", $titre, $auteur, $genre, $datePubli, $accroche, $id);

        if ($stmt->execute()) {
            $message = "Livre mis à jour avec succès.";
            $messageType = "success";

            header("Location: books_admins.php");
            exit();
        } else {
            $message = "Erreur lors de la mise à jour.";
            $messageType = "error";

            header("Location: books_admins.php");
            exit();
        }
    }

    if (isset($_POST['delete_book'])) {
        $bookId = (int)$_POST['book_id'];

        // Supprimer l'historique lié
        $deleteHistory = $conn->prepare("DELETE FROM historique WHERE ID_Livres = ?");
        $deleteHistory->bind_param("i", $bookId);
        $deleteHistory->execute();

        // Supprimer le livre
        $deleteBook = $conn->prepare("DELETE FROM livres WHERE ID = ?");
        $deleteBook->bind_param("i", $bookId);

        if ($deleteBook->execute()) {
            $message = "Livre supprimé avec succès.";
            $messageType = "success";
        } else {
            $message = "Erreur lors de la suppression.";
            $messageType = "error";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
    $titre = trim($_POST['titre']);
    $auteur = (int)$_POST['auteur'];
    $genre = (int)$_POST['genre'];
    $datePubli = $_POST['date_publi'] ?: null;
    $accroche = trim($_POST['accroche']);
    $dispo = (int)$_POST['disponibilite'];
    $imageData = null;

    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $fileTmp  = $_FILES['image']['tmp_name'];
        $fileName = $_FILES['image']['name'];
        $fileSize = (int)$_FILES['image']['size'];

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt)) {
            $message = "Format d'image non autorisé.";
            $messageType = "error";
        } elseif ($fileSize > 4 * 1024 * 1024) {
            $message = "Image trop lourde (max 4 Mo).";
            $messageType = "error";
        } else {
            $imageData = file_get_contents($fileTmp);
        }
    }

    if (empty($messageType) && !empty($titre) && $auteur > 0 && $genre > 0) {
        $stmt = $conn->prepare("
            INSERT INTO livres (Titre, Auteur, Genre, Date_Publi, Accroche, Disponibilité, Image)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $null = NULL; // placeholder pour bind_param
        $stmt->bind_param("siissib", $titre, $auteur, $genre, $datePubli, $accroche, $dispo, $null);
        $stmt->send_long_data(6, $imageData);

        if ($stmt->execute()) {
            $message = "Livre ajouté avec succès.";
            $messageType = "success";
        } else {
            $message = "Erreur lors de l'ajout du livre : " . $stmt->error;
            $messageType = "error";
        }
    }
}



// Filtres
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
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
if ($statusFilter > 0) {
    $whereConditions[] = "l.`Disponibilité` = ?";
    $params[] = $statusFilter;
    $types .= 'i';
}
$whereClause = $whereConditions ? ('WHERE ' . implode(' AND ', $whereConditions)) : '';

// Requête principale avec informations de réservation
$booksQuery = "
    SELECT l.ID, l.Titre, l.Accroche, l.Date_Publi, a.Nom_Auteur,
           g.Libéllé_Genre, s.Libéllé_Status, s.ID_Status,
           h.ID_Reservation, h.Date_Reservation, h.Status_reservation AS Status_reservation,
           c.Email AS ReservedBy, l.Image
    FROM livres l
    JOIN auteurs a ON l.Auteur = a.ID_Auteur
    JOIN genre g ON l.Genre = g.ID_Genre
    JOIN status s ON l.Disponibilité = s.ID_Status
    LEFT JOIN historique h 
        ON h.ID_Reservation = (
            SELECT h2.ID_Reservation
            FROM historique h2
            WHERE h2.ID_Livres = l.ID
            ORDER BY h2.Date_Reservation DESC, h2.ID_Reservation DESC
            LIMIT 1
        )
    LEFT JOIN connexion c ON h.ID_utilisateurs = c.ID_Utilisateurs
    $whereClause
    ORDER BY l.Titre ASC
";

$stmt = $conn->prepare($booksQuery);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$booksResult = $stmt->get_result();

// Statuts pour filtres et formulaires
$statusQuery = "SELECT ID_Status, `Libéllé_Status` FROM status ORDER BY `Libéllé_Status`";
$statusResult = $conn->query($statusQuery);
$statusForFilter = $conn->query($statusQuery);

// Statistiques rapides
$statsQuery = "SELECT 
                 COUNT(*) AS total,
                 SUM(CASE WHEN `Disponibilité` = 1 THEN 1 ELSE 0 END) AS disponibles,
                 SUM(CASE WHEN `Disponibilité` = 2 THEN 1 ELSE 0 END) AS reserves,
                 SUM(CASE WHEN `Disponibilité` = 3 THEN 1 ELSE 0 END) AS empruntes
               FROM livres";
$statsResult = $conn->query($statsQuery);
$stats = $statsResult->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="fr">
<script>
    function toggleAddBookForm() {
        const form = document.getElementById("addBookForm");
        form.style.display = (form.style.display === "none" || form.style.display === "") ?
            "block" :
            "none";
    }
</script>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - Gestion des Livres</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: var(--panel);
            border: 1px solid rgba(148, 163, 184, .14);
            border-radius: 12px;
            padding: 16px;
            text-align: center;
        }

        .stat-number {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary);
        }

        .admin-actions {
            display: flex;
            gap: 8px;
            align-items: center;
            margin-top: 8px;
        }

        .admin-actions select {
            padding: 6px 10px;
            border-radius: 8px;
            border: 1px solid rgba(148, 163, 184, .3);
            background: var(--panel);
            color: var(--text);
        }

        .admin-actions button {
            padding: 4px 8px;
            font-size: 12px;
            background: var(--accent);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        .reservation-info {
            background: rgba(96, 165, 250, .1);
            border: 1px solid rgba(96, 165, 250, .3);
            border-radius: 8px;
            padding: 8px;
            margin: 8px 0;
            font-size: 13px;
        }

        .button {
            display: inline-block;
            padding: 6px 12px;
            font-size: 14px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            background: var(--accent);
            color: white;
            transition: background 0.3s;
            text-decoration: none;
        }

        .button:hover {
            background: #2563eb;
            /* bleu plus foncé */
        }

        .button.secondary {
            background: #6b7280;
            /* gris */
        }

        .button.danger {
            background: var(--danger);
        }
    </style>
</head>
<script>
function toggleAddBookForm() {
    const form = document.getElementById('addBookForm');
    form.style.display = (form.style.display === 'none' || form.style.display === '') ? 'block' : 'none';
}
</script>

<body>
    <header>
        <div class="bar">
            <div class="brand">
                <div class="dot"></div>
                Admin - Bibliothèque
            </div>
            <nav>
                <a href="index.php">Accueil</a>
                <a href="dashboard.php">Dashboard</a>
                <a href="books_admins.php">Gestion Livres</a>
                <a href="users.php">Gestion de utilisateurs</a>
                <a href="genres.php">Gestions des genres/auteurs</a>
                <a href="logout.php">Déconnexion</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="hero">
            <h1>Gestion des Livres</h1>
            <p class="subtitle">Administration complète du catalogue</p>
        </div>

        <?php if ($message): ?>
            <div class="alert <?= $messageType === 'error' ? 'error' : '' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Statistiques -->
        <section>
            <h2>Statistiques</h2>
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number"><?= (int)$stats['total'] ?></div>
                    <div>Total Livres</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: var(--primary)"><?= (int)$stats['disponibles'] ?></div>
                    <div>Disponibles</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #f59e0b"><?= (int)$stats['reserves'] ?></div>
                    <div>Réservés</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: var(--danger)"><?= (int)$stats['empruntes'] ?></div>
                    <div>En Attente</div>
                </div>
            </div>
        </section>
        <?php
        // Récupérer auteurs et genres pour les listes déroulantes
        $auteursList = $conn->query("SELECT ID_Auteur, Nom_Auteur FROM auteurs ORDER BY Nom_Auteur ASC");
        $genresList = $conn->query("SELECT ID_Genre, Libéllé_Genre FROM genre ORDER BY Libéllé_Genre ASC");
        $statusesList = $conn->query("SELECT ID_Status, Libéllé_Status FROM status ORDER BY Libéllé_Status ASC");
        ?>

        <button type="button" class="button" onclick="toggleAddBookForm()" style="margin-bottom: 15px;">
            ➕ Ajouter un livre
        </button>

        <div id="addBookForm" style="display: none; background: var(--panel); padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="add_book" value="1">

                <label>Titre *</label>
                <input type="text" name="titre" required>

                <label>Auteur *</label>
                <select name="auteur" required>
                    <option value="">-- Sélectionner --</option>
                    <?php while ($a = $auteursList->fetch_assoc()): ?>
                        <option value="<?= $a['ID_Auteur'] ?>"><?= htmlspecialchars($a['Nom_Auteur']) ?></option>
                    <?php endwhile; ?>
                </select>
// Récupérer auteurs et genres pour les listes déroulantes
$auteursList = $conn->query("SELECT ID_Auteur, Nom_Auteur FROM auteurs ORDER BY Nom_Auteur ASC");
$genresList = $conn->query("SELECT ID_Genre, Libéllé_Genre FROM genre ORDER BY Libéllé_Genre ASC");
$statusesList = $conn->query("SELECT ID_Status, Libéllé_Status FROM status ORDER BY Libéllé_Status ASC");
?>

<button type="button" class="button" onclick="toggleAddBookForm()" style="margin-bottom: 15px;">
    ➕ Ajouter un livre
</button>

<div id="addBookForm" style="display: none; background: var(--panel); padding: 15px; border-radius: 8px; margin-bottom: 20px;">
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="add_book" value="1">

        <label>Titre *</label>
        <input type="text" name="titre" required>

        <label>Auteur *</label>
        <select name="auteur" required>
            <option value="">-- Sélectionner --</option>
            <?php while ($a = $auteursList->fetch_assoc()): ?>
                <option value="<?= $a['ID_Auteur'] ?>"><?= htmlspecialchars($a['Nom_Auteur']) ?></option>
            <?php endwhile; ?>
        </select>

        <label>Genre *</label>
        <select name="genre" required>
            <option value="">-- Sélectionner --</option>
            <?php while ($g = $genresList->fetch_assoc()): ?>
                <option value="<?= $g['ID_Genre'] ?>"><?= htmlspecialchars($g['Libéllé_Genre']) ?></option>
            <?php endwhile; ?>
        </select>

        <label>Date de publication</label>
        <input type="date" name="date_publi">

        <label>Résumé</label>
        <textarea name="accroche"></textarea>

        <label>Disponibilité</label>
        <select name="disponibilite">
            <?php while ($s = $statusesList->fetch_assoc()): ?>
                <option value="<?= $s['ID_Status'] ?>"><?= htmlspecialchars($s['Libéllé_Status']) ?></option>
            <?php endwhile; ?>
        </select>

        <label>Image (jpg, png, webp, gif — max 4 Mo)</label>
        <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,.gif">

        <button type="submit" class="button" style="margin-top: 10px;">💾 Enregistrer</button>
    </form>
</div>

                <label>Genre *</label>
                <select name="genre" required>
                    <option value="">-- Sélectionner --</option>
                    <?php while ($g = $genresList->fetch_assoc()): ?>
                        <option value="<?= $g['ID_Genre'] ?>"><?= htmlspecialchars($g['Libéllé_Genre']) ?></option>
                    <?php endwhile; ?>
                </select>

                <label>Date de publication</label>
                <input type="date" name="date_publi">

                <label>Résumé</label>
                <textarea name="accroche"></textarea>

                <label>Disponibilité</label>
                <select name="disponibilite">
                    <?php while ($s = $statusesList->fetch_assoc()): ?>
                        <option value="<?= $s['ID_Status'] ?>"><?= htmlspecialchars($s['Libéllé_Status']) ?></option>
                    <?php endwhile; ?>
                </select>

                <label>Image (jpg, png, webp, gif — max 4 Mo)</label>
                <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,.gif">

                <button type="submit" class="button" style="margin-top: 10px;">💾 Enregistrer</button>
            </form>
        </div>
        <!-- Filtres -->
        <section>
            <h2>Recherche et Filtres</h2>
            <form method="GET" style="display: grid; grid-template-columns: 1fr 200px auto; gap: 12px; align-items: end;">
                <div>
                    <label for="search">Rechercher un livre ou auteur</label>
                    <input type="text" id="search" name="search" value="<?= htmlspecialchars($searchTerm) ?>" placeholder="Titre ou auteur...">
                </div>

                <div>
                    <label for="status">Statut</label>
                    <select id="status" name="status">
                        <option value="0">Tous les statuts</option>
                        <?php while ($status = $statusForFilter->fetch_assoc()): ?>
                            <option value="<?= $status['ID_Status'] ?>" <?= $statusFilter == $status['ID_Status'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($status['Libéllé_Status']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <button type="submit" class="button">Filtrer</button>
            </form>
        </section>

        <!-- Liste des livres -->
        <section>
            <h2>Catalogue Complet</h2>
            <?php if ($booksResult && $booksResult->num_rows > 0): ?>
                <div class="books">
                    <?php while ($book = $booksResult->fetch_assoc()): ?>
                        <div class="book">
                            <?php if (isset($_GET['edit']) && $_GET['edit'] == $book['ID']): ?>
                                <!-- Mode édition -->
                                <form method="POST">
                                    <input type="hidden" name="book_id" value="<?= $book['ID'] ?>">

                                    <label>Titre</label>
                                    <input type="text" name="titre" value="<?= htmlspecialchars($book['Titre']) ?>">

                                    <label>Auteur</label>
                                    <input type="text" name="auteur" value="<?= htmlspecialchars($book['Nom_Auteur']) ?>">

                                    <label>Genre</label>
                                    <input type="text" name="genre" value="<?= htmlspecialchars($book['Libéllé_Genre']) ?>">

                                    <label>Date de publication</label>
                                    <input type="date" name="date_publi" value="<?= htmlspecialchars($book['Date_Publi']) ?>">

                                    <label>Résumé</label>
                                    <textarea name="accroche"><?= htmlspecialchars($book['Accroche']) ?></textarea>

                                    <button type="submit" name="save_edit" class="button">💾 Enregistrer</button>
                                    <a href="books_admins.php" class="button secondary">Annuler</a>
                                </form>
                            <?php else: ?>
                                <!-- Mode affichage -->
                                 <form method="POST" style="position: absolute; top: 8px; right: 8px;">
                                        <input type="hidden" name="book_id" value="<?= (int)$book['ID'] ?>">
                                        <button type="submit" name="delete_book"
                                            style="background: transparent; border: none; cursor: pointer; font-size: 18px; color: var(--danger);">
                                            ✖
                                        </button>
                                    </form>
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
                                <?php if (!empty($book['Accroche'])): ?>
                                    <p><?= htmlspecialchars($book['Accroche']) ?></p>
                                <?php endif; ?>

                                <?php if ($_SESSION['role'] === 'Administrateur'): ?>
                                    <a href="books_admins.php?edit=<?= $book['ID'] ?>" class="button">✏️ Éditer</a>
                                <?php endif; ?>
                            <?php endif; ?>
                            <!-- Informations de réservation -->
                            <?php if (!empty($book['ID_Reservation']) && $book['Status_reservation'] == "En Cours"): ?>
                                <div class="reservation-info">
                                    <strong>Réservé par:</strong> <?= htmlspecialchars($book['ReservedBy']) ?><br>
                                    <strong>Date:</strong> <?= date('d/m/Y H:i', strtotime($book['Date_Reservation'])) ?>
                                    <form method="POST" style="margin-top: 8px;">
                                        <input type="hidden" name="reservation_id" value="<?= (int)$book['ID_Reservation'] ?>">
                                        <input type="hidden" name="book_id" value="<?= (int)$book['ID'] ?>">
                                        <button type="submit" name="cancel_reservation" class="button" style="background: var(--danger); padding: 4px 8px; font-size: 12px;">
                                            Annuler Réservation
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                            <div style="margin-top: auto;">
                                <span class="tag" style="background: <?= $book['ID_Status'] == 1 ? 'linear-gradient(135deg,var(--primary),#10b981)' : ($book['ID_Status'] == 2 ? 'linear-gradient(135deg,#f59e0b,#d97706)' : 'linear-gradient(135deg,var(--danger),#dc2626)') ?>">
                                    <?= htmlspecialchars($book['Libéllé_Status']) ?>
                                </span>
    <!-- Actions admin -->
    <form method="POST" class="admin-actions">
                                    <input type="hidden" name="book_id" value="<?= (int)$book['ID'] ?>">
                                    <select name="new_status">
                                        <?php
                                        $statusResult->data_seek(0); // Reset pointer
                                        while ($status = $statusResult->fetch_assoc()):
                                        ?>
                                            <option value="<?= $status['ID_Status'] ?>" <?= $book['ID_Status'] == $status['ID_Status'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($status['Libéllé_Status']) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                    <button type="submit" name="change_status">Changer</button> 
</div>

                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p>Aucun livre trouvé avec ces critères.</p>
            <?php endif; ?>
        </section>
    </div>

    <footer>
        <p>&copy; <?= date("Y") ?> Bibliothèque - Administration</p>
    </footer>
</body>

</html>