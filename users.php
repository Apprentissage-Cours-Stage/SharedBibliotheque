<?php
// Debug (à retirer en production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'includes/db.php';

// Vérifier si l’admin est connecté
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== "Administrateur") {
    header("Location: signin.php");
    exit();
}

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Suppression d’un utilisateur
    if (isset($_POST['delete_user'])) {
        $id = (int)$_POST['user_id'];
        $stmt = $conn->prepare("DELETE FROM connexion WHERE ID_Utilisateurs = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }

    // Changement de rôle
    if (isset($_POST['change_role'])) {
        $id = (int)$_POST['user_id'];
        $newRole = $_POST['new_role'];
        $stmt = $conn->prepare("UPDATE connexion SET Role = ? WHERE ID_Utilisateurs = ?");
        $stmt->bind_param("si", $newRole, $id);
        $stmt->execute();
    }

    // Ajout d’un utilisateur
    if (isset($_POST['add_user'])) {
        $email = trim($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
        $role = $_POST['role'];
        $stmt = $conn->prepare("INSERT INTO connexion (Email, MDP, Role) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $email, $password, $role);
        $stmt->execute();
    }
}

// Statistiques utilisateurs
$userStatsQuery = "
    SELECT 
        COUNT(*) AS total_users,
        SUM(CASE WHEN Role = 'Administrateur' THEN 1 ELSE 0 END) AS admins,
        SUM(CASE WHEN Role = 'Simple Utilisateurs' THEN 1 ELSE 0 END) AS simples
    FROM connexion
";
$userStatsResult = $conn->query($userStatsQuery);
$userStats = $userStatsResult->fetch_assoc();

// Récupérer la liste des utilisateurs
$users = $conn->query("SELECT ID_Utilisateurs, Email, Role FROM connexion ORDER BY ID_Utilisateurs ASC");
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Gestion des Utilisateurs</title>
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
    </style>
</head>

<body>
    <header>
        <div class="bar">
            <div class="brand">
                <div class="dot"></div> Admin - Bibliothèque
            </div>
            <nav>
                <a href="index.php">Accueil</a>
                <a href="dashboard.php">Dashboard</a>
                <a href="books_admins.php">Gestions des Livres</a>
                <a href="users_admin.php" class="active">Gestions des Utilisateurs</a>
                <a href="genres.php">Gestions des genres/auteurs</a>
                <a href="logout.php">Déconnexion</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="hero">
            <h1>Gestion des Utilisateurs</h1>
            <p class="subtitle">Ajouter, modifier ou supprimer des comptes</p>
        </div>

        <!-- Statistiques Utilisateurs -->
        <section>
            <h2>Statistiques</h2>
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number"><?= (int)$userStats['total_users'] ?></div>
                    <div>Total Utilisateurs</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #f59e0b"><?= (int)$userStats['admins'] ?></div>
                    <div>Administrateurs</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #f59e0b"><?= (int)$userStats['simples'] ?></div>
                    <div>Utilisateurs Simples</div>
                </div>
            </div>
        </section>


        <!-- Ajout utilisateur -->
        <section>
            <h2>Ajouter un utilisateur</h2>
            <form method="POST" class="form-inline">
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="password" placeholder="Mot de passe" required>
                <select name="role">
                    <option value="Simple Utilisateurs">Simple Utilisateur</option>
                    <option value="Admin">Admin</option>
                </select>
                <button type="submit" name="add_user" class="button">Ajouter</button>
            </form>
        </section>

        <!-- Liste utilisateurs -->
        <section>
            <h2>Liste des utilisateurs</h2>
            <div class="users">
                <?php while ($user = $users->fetch_assoc()): ?>
                    <div class="user-card">
                        <h3>ID: <?= $user['ID_Utilisateurs'] ?></h3>
                        <div class="user-meta">
                            <strong>Email:</strong> <?= htmlspecialchars($user['Email']) ?><br>
                            <strong>Rôle:</strong> <?= htmlspecialchars($user['Role']) ?>
                        </div>
                        <div class="user-actions">
                            <!-- Formulaire changement rôle -->
                            <form method="POST">
                                <input type="hidden" name="user_id" value="<?= $user['ID_Utilisateurs'] ?>">
                                <select name="new_role">
                                    <option value="Simple Utilisateurs" <?= $user['Role'] === "Simple Utilisateurs" ? 'selected' : '' ?>>Simple Utilisateur</option>
                                    <option value="Administrateur" <?= $user['Role'] === "Administrateur" ? 'selected' : '' ?>>Administrateur</option>
                                </select>
                                <button type="submit" name="change_role">Changer</button>
                            </form>

                            <!-- Formulaire suppression -->
                            <form method="POST">
                                <input type="hidden" name="user_id" value="<?= $user['ID_Utilisateurs'] ?>">
                                <button type="submit" name="delete_user" style="background: var(--danger);">Supprimer</button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </section>


        <footer>
            <p>&copy; <?= date("Y") ?> Bibliothèque</p>
        </footer>
</body>

</html>