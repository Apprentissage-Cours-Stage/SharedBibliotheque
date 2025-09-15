<?php
// Debug (à retirer en production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'includes/db.php';

// Vérifier si l'admin est connecté
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? null) !== 'Administrateur') {
    header('Location: signin.php');
    exit();
}

$message = '';
$messageType = '';

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Suppression d'un utilisateur
    if (isset($_POST['delete_user'])) {
        $id = (int)($_POST['user_id'] ?? 0);

        // Vérifier qu'on ne supprime pas le dernier admin
        $adminCountQuery = $conn->prepare("SELECT COUNT(*) AS count FROM connexion WHERE Role = 'Administrateur'");
        $adminCountQuery->execute();
        $adminCount = $adminCountQuery->get_result()->fetch_assoc()['count'] ?? 0;

        $userRoleQuery = $conn->prepare("SELECT Role FROM connexion WHERE ID_Utilisateurs = ?");
        $userRoleQuery->bind_param('i', $id);
        $userRoleQuery->execute();
        $userRole = $userRoleQuery->get_result()->fetch_assoc()['Role'] ?? null;

        if ($userRole === 'Administrateur' && $adminCount <= 1) {
            $message = "Impossible de supprimer le dernier administrateur !";
            $messageType = 'error';
        } else {
            // Supprimer d'abord les réservations de l'utilisateur
            $deleteReservations = $conn->prepare("DELETE FROM historique WHERE ID_utilisateurs = ?");
            $deleteReservations->bind_param('i', $id);
            $deleteReservations->execute();

            // Puis supprimer l'utilisateur
            $stmt = $conn->prepare("DELETE FROM connexion WHERE ID_Utilisateurs = ?");
            $stmt->bind_param('i', $id);
            if ($stmt->execute()) {
                $message = "Utilisateur supprimé avec succès !";
                $messageType = 'success';
            }
        }
    }

    // Changement de rôle
    if (isset($_POST['change_role'])) {
        $id = (int)($_POST['user_id'] ?? 0);
        $newRole = $_POST['new_role'] ?? '';

        // Vérifier qu'on ne retire pas le rôle admin du dernier admin
        if ($newRole !== 'Administrateur') {
            $adminCountQuery = $conn->prepare("SELECT COUNT(*) AS count FROM connexion WHERE Role = 'Administrateur'");
            $adminCountQuery->execute();
            $adminCount = $adminCountQuery->get_result()->fetch_assoc()['count'] ?? 0;

            $currentRoleQuery = $conn->prepare("SELECT Role FROM connexion WHERE ID_Utilisateurs = ?");
            $currentRoleQuery->bind_param('i', $id);
            $currentRoleQuery->execute();
            $currentRole = $currentRoleQuery->get_result()->fetch_assoc()['Role'] ?? null;

            if ($currentRole === 'Administrateur' && $adminCount <= 1) {
                $message = "Impossible de retirer le rôle admin du dernier administrateur !";
                $messageType = 'error';
            } else {
                $stmt = $conn->prepare("UPDATE connexion SET Role = ? WHERE ID_Utilisateurs = ?");
                $stmt->bind_param('si', $newRole, $id);
                if ($stmt->execute()) {
                    $message = "Rôle modifié avec succès !";
                    $messageType = 'success';
                }
            }
        } else {
            $stmt = $conn->prepare("UPDATE connexion SET Role = ? WHERE ID_Utilisateurs = ?");
            $stmt->bind_param('si', $newRole, $id);
            if ($stmt->execute()) {
                $message = "Rôle modifié avec succès !";
                $messageType = 'success';
            }
        }
    }

    // Modification des informations utilisateur
    if (isset($_POST['edit_user'])) {
        $id = (int)($_POST['user_id'] ?? 0);
        $email = trim($_POST['email'] ?? '');
        $nom = trim($_POST['nom'] ?? '');

        // Vérifier que l'email n'est pas déjà utilisé par un autre utilisateur
        $checkEmailQuery = $conn->prepare("SELECT ID_Utilisateurs FROM connexion WHERE Email = ? AND ID_Utilisateurs != ?");
        $checkEmailQuery->bind_param('si', $email, $id);
        $checkEmailQuery->execute();
        $emailExists = $checkEmailQuery->get_result();

        if ($emailExists && $emailExists->num_rows > 0) {
            $message = "Cet email est déjà utilisé par un autre utilisateur !";
            $messageType = 'error';
        } else {
            // Vérifier si la colonne Nom existe, sinon l'ajouter
            $checkColumnQuery = $conn->query("SHOW COLUMNS FROM connexion LIKE 'Nom'");
            if ($checkColumnQuery && $checkColumnQuery->num_rows == 0) {
                $conn->query("ALTER TABLE connexion ADD COLUMN Nom VARCHAR(100) DEFAULT ''");
            }

            $stmt = $conn->prepare("UPDATE connexion SET Email = ?, Nom = ? WHERE ID_Utilisateurs = ?");
            $stmt->bind_param('ssi', $email, $nom, $id);
            if ($stmt->execute()) {
                $message = "Informations modifiées avec succès !";
                $messageType = 'success';
            }
        }
    }

    // Ajout d'un utilisateur
    if (isset($_POST['add_user'])) {
        $email = trim($_POST['email'] ?? '');
        $nom = trim($_POST['nom'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'Simple Utilisateurs';

        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        // Vérifier que l'email n'existe pas déjà
        $checkEmailQuery = $conn->prepare("SELECT ID_Utilisateurs FROM connexion WHERE Email = ?");
        $checkEmailQuery->bind_param('s', $email);
        $checkEmailQuery->execute();
        $emailExists = $checkEmailQuery->get_result();

        if ($emailExists && $emailExists->num_rows > 0) {
            $message = "Cet email est déjà utilisé !";
            $messageType = 'error';
        } else {
            // Vérifier si la colonne Nom existe, sinon l'ajouter
            $checkColumnQuery = $conn->query("SHOW COLUMNS FROM connexion LIKE 'Nom'");
            if ($checkColumnQuery && $checkColumnQuery->num_rows == 0) {
                $conn->query("ALTER TABLE connexion ADD COLUMN Nom VARCHAR(100) DEFAULT ''");
            }

            $stmt = $conn->prepare("INSERT INTO connexion (Email, Nom, MDP, Role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssss', $email, $nom, $hashedPassword, $role);
            if ($stmt->execute()) {
                $message = "Utilisateur ajouté avec succès !";
                $messageType = 'success';
            }
        }
    }

    // Réinitialisation du mot de passe
    if (isset($_POST['reset_password'])) {
        $id = (int)($_POST['user_id'] ?? 0);
        $newPassword = $_POST['new_password'] ?? '';
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

        $stmt = $conn->prepare("UPDATE connexion SET MDP = ? WHERE ID_Utilisateurs = ?");
        $stmt->bind_param('si', $hashedPassword, $id);
        if ($stmt->execute()) {
            $message = "Mot de passe réinitialisé avec succès !";
            $messageType = 'success';
        }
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
$userStats = $userStatsResult ? $userStatsResult->fetch_assoc() : ['total_users' => 0, 'admins' => 0, 'simples' => 0];

// Vérifier si la colonne Nom existe
$checkColumnQuery = $conn->query("SHOW COLUMNS FROM connexion LIKE 'Nom'");
$hasNomColumn = $checkColumnQuery && $checkColumnQuery->num_rows > 0;

// Récupérer les filtres
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
$roleFilter = $_GET['role'] ?? '';

// Construction de la requête avec filtres
$whereConditions = [];
$params = [];
$types = '';

if ($searchTerm !== '') {
    if ($hasNomColumn) {
        $whereConditions[] = '(Email LIKE ? OR Nom LIKE ?)';
        $searchParam = "%$searchTerm%";
        $params[] = $searchParam;
        $params[] = $searchParam;
        $types .= 'ss';
    } else {
        $whereConditions[] = 'Email LIKE ?';
        $searchParam = "%$searchTerm%";
        $params[] = $searchParam;
        $types .= 's';
    }
}

if ($roleFilter !== '') {
    $whereConditions[] = 'Role = ?';
    $params[] = $roleFilter;
    $types .= 's';
}

$whereClause = $whereConditions ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

if ($hasNomColumn) {
    $usersQuery = "SELECT ID_Utilisateurs, Email, Nom, Role FROM connexion $whereClause ORDER BY ID_Utilisateurs ASC";
} else {
    $usersQuery = "SELECT ID_Utilisateurs, Email, Role FROM connexion $whereClause ORDER BY ID_Utilisateurs ASC";
}

$stmt = $conn->prepare($usersQuery);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$filteredUsers = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Stats */
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: var(--panel); border: 1px solid rgba(148,163,184,.14); border-radius: 12px; padding: 16px; text-align: center; box-shadow: 0 1px 0 0 rgba(148,163,184,.08) inset; }
        .stat-number { font-size: 24px; font-weight: 700; color: var(--primary); }

        /* Grid */
        .users { display: grid; grid-template-columns: repeat(auto-fill, minmax(420px, 1fr)); gap: 20px; margin-top: 16px; }

        /* Cards */
        .user-card { background: var(--panel); border: 1px solid rgba(148,163,184,.14); border-radius: 14px; padding: 16px; box-shadow: 0 6px 16px rgba(0,0,0,.15); transition: transform .15s ease, box-shadow .15s ease; }
        .user-card:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(0,0,0,.2); }
        .user-meta { font-size: 14px; color: var(--muted); margin: 8px 0 14px; }
        .divider { height: 1px; background: rgba(148,163,184,.18); margin: 10px 0 14px; }

        /* Actions */
        .user-actions { display: flex; flex-direction: column; gap: 10px; margin-top: 4px; }
        .user-actions .row { display: grid; gap: 8px; }
        .user-actions .row.edit { grid-template-columns: 1fr 1fr auto; }
        .user-actions .row.role { grid-template-columns: 1fr auto; }
        .user-actions .row.reset { grid-template-columns: 1fr auto; }
        .user-actions .row.delete { grid-template-columns: 1fr; }

        .user-actions select,
        .user-actions input { width: 100%; padding: 8px 12px; border-radius: 10px; border: 1px solid rgba(148,163,184,.28); background: var(--panel); color: var(--text); font-size: 13px; }
        .user-actions button { padding: 8px 14px; font-size: 12px; background: var(--accent); color: white; border: none; border-radius: 8px; cursor: pointer; white-space: nowrap; box-shadow: 0 1px 0 rgba(0,0,0,.1); }
        .user-actions button:hover { filter: brightness(1.05); }
        .user-actions button.danger { background: var(--danger); }
        .user-actions button.warning { background: #f59e0b; }
        .user-actions .row.delete button { width: 100%; }

        /* Forms */
        .form-inline { display: grid; grid-template-columns: 1fr 1fr 220px 220px auto; gap: 16px; align-items: end; }
        .form-inline > div { display: flex; flex-direction: column; gap: 6px; }
        form label { display: block; margin-bottom: 0; font-size: 13px; color: var(--muted); }

        /* Badges */
        .role-badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; }
        .role-admin { background: linear-gradient(135deg, #f59e0b, #d97706); color: #451a03; }
        .role-user { background: linear-gradient(135deg, var(--primary), #10b981); color: #062e0f; }

        @media (max-width: 768px) {
            .form-inline { grid-template-columns: 1fr; }
            .users { grid-template-columns: 1fr; }
            .user-actions .row.edit { grid-template-columns: 1fr; }
            .user-actions .row.role { grid-template-columns: 1fr; }
            .user-actions .row.reset { grid-template-columns: 1fr; }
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
                <a href="books_admins.php">Gestion des Livres</a>
                <a href="users.php" style="color: var(--primary);">Gestion des Utilisateurs</a>
                <a href="logout.php">Déconnexion</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="hero">
            <h1>Gestion des Utilisateurs</h1>
            <p class="subtitle">Ajouter, modifier ou supprimer des comptes utilisateurs</p>
        </div>

        <?php if ($message): ?>
            <div class="alert <?= $messageType === 'error' ? 'error' : '' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Statistiques Utilisateurs -->
        <section>
            <h2>Statistiques</h2>
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number"><?= (int)($userStats['total_users'] ?? 0) ?></div>
                    <div>Total Utilisateurs</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #f59e0b"><?= (int)($userStats['admins'] ?? 0) ?></div>
                    <div>Administrateurs</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: var(--primary)"><?= (int)($userStats['simples'] ?? 0) ?></div>
                    <div>Utilisateurs Simples</div>
                </div>
            </div>
        </section>

        <!-- Recherche et filtres -->
        <section>
            <h2>Recherche et Filtres</h2>
            <form method="GET" style="display: grid; grid-template-columns: 1fr 200px auto; gap: 12px; align-items: end;">
                <div>
                    <label for="search">Rechercher un utilisateur</label>
                    <input type="text" id="search" name="search" value="<?= htmlspecialchars($searchTerm) ?>" placeholder="Email ou nom...">
                </div>
                
                <div>
                    <label for="role">Rôle</label>
                    <select id="role" name="role">
                        <option value="">Tous les rôles</option>
                        <option value="Administrateur" <?= $roleFilter === 'Administrateur' ? 'selected' : '' ?>>Administrateur</option>
                        <option value="Simple Utilisateurs" <?= $roleFilter === 'Simple Utilisateurs' ? 'selected' : '' ?>>Simple Utilisateur</option>
                    </select>
                </div>
                
                <button type="submit" class="button">Filtrer</button>
            </form>
        </section>

        <!-- Ajout utilisateur -->
        <section>
            <h2>Ajouter un utilisateur</h2>
            <form method="POST" class="form-inline">
                <div>
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="Email" required>
                </div>
                <div>
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" placeholder="Nom complet" required>
                </div>
                <div>
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" placeholder="Mot de passe" required>
                </div>
                <div>
                    <label for="role_add">Rôle</label>
                    <select name="role" id="role_add">
                        <option value="Simple Utilisateurs">Simple Utilisateur</option>
                        <option value="Administrateur">Administrateur</option>
                    </select>
                </div>
                <button type="submit" name="add_user" class="button">Ajouter</button>
            </form>
        </section>

        <!-- Liste utilisateurs -->
        <section>
            <h2>Liste des utilisateurs</h2>
            <?php if ($filteredUsers && $filteredUsers->num_rows > 0): ?>
                <div class="users">
                    <?php while ($user = $filteredUsers->fetch_assoc()): ?>
                        <div class="user-card">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <h3>ID: <?= $user['ID_Utilisateurs'] ?></h3>
                                <span class="role-badge <?= $user['Role'] === 'Administrateur' ? 'role-admin' : 'role-user' ?>">
                                    <?= $user['Role'] === 'Administrateur' ? 'Admin' : 'Utilisateur' ?>
                                </span>
                            </div>
                            
                            <div class="user-meta">
                                <strong>Email:</strong> <?= htmlspecialchars($user['Email']) ?><br>
                                <?php if ($hasNomColumn && isset($user['Nom'])): ?>
                                    <strong>Nom:</strong> <?= htmlspecialchars($user['Nom']) ?><br>
                                <?php endif; ?>
                            </div>

                            <div class="user-actions">
                                <!-- Modifier informations -->
                                <form method="POST" class="row edit">
                                    <input type="hidden" name="user_id" value="<?= $user['ID_Utilisateurs'] ?>">
                                    <input type="email" name="email" value="<?= htmlspecialchars($user['Email']) ?>" placeholder="Email" required>
                                    <input type="text" name="nom" value="<?= $hasNomColumn && isset($user['Nom']) ? htmlspecialchars($user['Nom']) : '' ?>" placeholder="Nom complet" required>
                                    <button type="submit" name="edit_user">Modifier Info</button>
                                </form>

                                <div class="divider"></div>

                                <!-- Changer rôle -->
                                <form method="POST" class="row role">
                                    <input type="hidden" name="user_id" value="<?= $user['ID_Utilisateurs'] ?>">
                                    <select name="new_role">
                                        <option value="Simple Utilisateurs" <?= $user['Role'] === "Simple Utilisateurs" ? 'selected' : '' ?>>Simple Utilisateur</option>
                                        <option value="Administrateur" <?= $user['Role'] === "Administrateur" ? 'selected' : '' ?>>Administrateur</option>
                                    </select>
                                    <button type="submit" name="change_role">Changer Rôle</button>
                                </form>

                                <!-- Réinitialiser mot de passe -->
                                <form method="POST" class="row reset">
                                    <input type="hidden" name="user_id" value="<?= $user['ID_Utilisateurs'] ?>">
                                    <input type="password" name="new_password" placeholder="Nouveau mot de passe" required>
                                    <button type="submit" name="reset_password" class="warning">Reset MDP</button>
                                </form>

                                <!-- Supprimer -->
                                <form method="POST" class="row delete" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?')">
                                    <input type="hidden" name="user_id" value="<?= $user['ID_Utilisateurs'] ?>">
                                    <button type="submit" name="delete_user" class="danger">Supprimer Utilisateur</button>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p>Aucun utilisateur trouvé avec ces critères.</p>
            <?php endif; ?>
        </section>
    </div>

    <footer>
        <p>&copy; <?= date('Y') ?> Bibliothèque - Administration</p>
    </footer>

    <script>
        // Confirmation avant suppression (sécurité UX)
        document.querySelectorAll('form[onsubmit]').forEach(form => {
            form.addEventListener('submit', function(e) {
                if (!confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ? Cette action est irréversible.')) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>

</html>
