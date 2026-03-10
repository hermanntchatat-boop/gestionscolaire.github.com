<?php
$page_title = 'Modifier un Utilisateur';
include '../includes/header.php';
require_once '../includes/db.php';

// Vérification du rôle
if ($_SESSION['user_role'] !== 'administrateur') {
    echo "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle-fill'></i> Accès refusé.</div>";
    include '../includes/footer.php';
    exit;
}

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($user_id <= 0) {
    header('Location: ' . BASE_URL . 'pages/gestion_utilisateurs.php');
    exit;
}

// Traitement du formulaire de mise à jour
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $mot_de_passe = $_POST['mot_de_passe'];

    if (empty($nom) || empty($prenom) || empty($email) || empty($role)) {
        $error = "Tous les champs (sauf le mot de passe) sont obligatoires.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format d'email invalide.";
    } else {
        if (!empty($mot_de_passe)) {
            $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE utilisateurs SET nom = ?, prenom = ?, email = ?, role = ?, mot_de_passe = ? WHERE id = ?");
            $stmt->bind_param("sssssi", $nom, $prenom, $email, $role, $hash, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE utilisateurs SET nom = ?, prenom = ?, email = ?, role = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $nom, $prenom, $email, $role, $user_id);
        }

        if ($stmt->execute()) {
            $message = "Utilisateur mis à jour avec succès.";
            
            // Si l'utilisateur est un élève, gérer son inscription
            if ($role === 'eleve') {
                $classe_id = isset($_POST['classe_id']) ? (int)$_POST['classe_id'] : 0;
                
                // D'abord, supprimer toute inscription existante pour cet élève
                $delete_stmt = $conn->prepare("DELETE FROM inscriptions WHERE eleve_id = ?");
                $delete_stmt->bind_param("i", $user_id);
                $delete_stmt->execute();
                $delete_stmt->close();
                
                // Ensuite, si une classe a été sélectionnée, l'inscrire
                if ($classe_id > 0) {
                    $insert_stmt = $conn->prepare("INSERT INTO inscriptions (eleve_id, classe_id) VALUES (?, ?)");
                    $insert_stmt->bind_param("ii", $user_id, $classe_id);
                    $insert_stmt->execute();
                    $insert_stmt->close();
                }
            }

        } else {
            $error = "Erreur lors de la mise à jour ou l'email est déjà utilisé.";
        }
        $stmt->close();
    }
}

// Récupérer les informations de l'utilisateur
$stmt = $conn->prepare("SELECT nom, prenom, email, role FROM utilisateurs WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    header('Location: ' . BASE_URL . 'pages/gestion_utilisateurs.php');
    exit;
}

// Si c'est un élève, récupérer sa classe actuelle
$current_classe_id = 0;
if ($user['role'] === 'eleve') {
    $stmt_classe = $conn->prepare("SELECT classe_id FROM inscriptions WHERE eleve_id = ?");
    $stmt_classe->bind_param("i", $user_id);
    $stmt_classe->execute();
    $result_classe = $stmt_classe->get_result();
    if ($result_classe->num_rows > 0) {
        $current_classe_id = $result_classe->fetch_assoc()['classe_id'];
    }
    $stmt_classe->close();
}

// Récupérer toutes les classes pour le dropdown
$classes_result = $conn->query("SELECT id, nom, niveau FROM classes ORDER BY niveau, nom");
?>

<?php if (isset($message)): ?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if (isset($error)): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-pencil-square"></i> Modifier les informations de <strong><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></strong>
            </div>
            <div class="card-body">
                <form action="pages/modifier_utilisateur.php?id=<?php echo $user_id; ?>" method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nom" class="form-label">Nom</label>
                            <input type="text" class="form-control" id="nom" name="nom" value="<?php echo htmlspecialchars($user['nom']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="prenom" class="form-label">Prénom</label>
                            <input type="text" class="form-control" id="prenom" name="prenom" value="<?php echo htmlspecialchars($user['prenom']); ?>" required>
                        </div>
                        <div class="col-12">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="mot_de_passe" class="form-label">Nouveau mot de passe</label>
                            <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" aria-describedby="passwordHelp">
                            <div id="passwordHelp" class="form-text">Laissez vide pour ne pas changer.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="role" class="form-label">Rôle</label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="administrateur" <?php if ($user['role'] === 'administrateur') echo 'selected'; ?>>Administrateur</option>
                                <option value="enseignant" <?php if ($user['role'] === 'enseignant') echo 'selected'; ?>>Enseignant</option>
                                <option value="eleve" <?php if ($user['role'] === 'eleve') echo 'selected'; ?>>Élève</option>
                                <option value="parent" <?php if ($user['role'] === 'parent') echo 'selected'; ?>>Parent</option>
                            </select>
                        </div>

                        <?php if ($user['role'] === 'eleve'): ?>
                        <div class="col-12">
                            <label for="classe_id" class="form-label">Classe de l'élève</label>
                            <select class="form-select" id="classe_id" name="classe_id">
                                <option value="0">-- Ne pas assigner / Retirer de la classe --</option>
                                <?php while($classe = $classes_result->fetch_assoc()): ?>
                                    <option value="<?php echo $classe['id']; ?>" <?php if ($current_classe_id == $classe['id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($classe['nom'] . ' (' . $classe['niveau'] . ')'); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <div class="col-12 mt-4">
                            <button type="submit" name="update_user" class="btn btn-primary">Mettre à jour</button>
                            <a href="pages/gestion_utilisateurs.php" class="btn btn-outline-secondary">Retour à la liste</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$conn->close();
include '../includes/footer.php';
?>
