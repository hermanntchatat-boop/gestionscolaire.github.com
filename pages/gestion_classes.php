<?php
$page_title = 'Gestion des Classes';
include '../includes/header.php';
require_once '../includes/db.php';

// Vérification du rôle de l'utilisateur
if ($_SESSION['user_role'] !== 'administrateur') {
    echo "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle-fill'></i> Accès refusé.</div>";
    include '../includes/footer.php';
    exit;
}

$message = '';
$error = '';
$selected_classe_id = isset($_GET['view_classe_id']) ? (int)$_GET['view_classe_id'] : 0;

// Traitement des formulaires POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Assigner un enseignant
    if (isset($_POST['assign_teacher'])) {
        $classe_id = $_POST['classe_id'];
        $enseignant_id = $_POST['enseignant_id'];
        $matiere_id = $_POST['matiere_id'];
        if ($classe_id && $enseignant_id && $matiere_id) {
            // Vérifier si l'assignation existe déjà
            $check_stmt = $conn->prepare("SELECT * FROM enseignants_classes WHERE enseignant_id = ? AND classe_id = ? AND matiere_id = ?");
            $check_stmt->bind_param("iii", $enseignant_id, $classe_id, $matiere_id);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows === 0) {
                $insert_stmt = $conn->prepare("INSERT INTO enseignants_classes (enseignant_id, classe_id, matiere_id) VALUES (?, ?, ?)");
                $insert_stmt->bind_param("iii", $enseignant_id, $classe_id, $matiere_id);
                if ($insert_stmt->execute()) {
                    $message = 'Enseignant assigné avec succès.';
                } else {
                    $error = 'Erreur lors de l\'assignation.';
                }
                $insert_stmt->close();
            } else {
                $error = 'Cet enseignant est déjà assigné à cette matière pour cette classe.';
            }
            $check_stmt->close();
        } else {
            $error = 'Veuillez sélectionner un enseignant et une matière.';
        }
        $selected_classe_id = $classe_id; // Garder la classe sélectionnée
    }
    // Retirer une assignation
    elseif (isset($_POST['unassign_teacher'])) {
        $classe_id = $_POST['classe_id'];
        $enseignant_id = $_POST['enseignant_id'];
        $matiere_id = $_POST['matiere_id'];
        $stmt = $conn->prepare("DELETE FROM enseignants_classes WHERE enseignant_id = ? AND classe_id = ? AND matiere_id = ?");
        $stmt->bind_param("iii", $enseignant_id, $classe_id, $matiere_id);
        if ($stmt->execute()) {
            $message = 'Assignation retirée avec succès.';
        } else {
            $error = 'Erreur lors de la suppression.';
        }
        $stmt->close();
        $selected_classe_id = $classe_id; // Garder la classe sélectionnée
    }
}

// Récupération des données pour l'affichage
$classes = $conn->query("SELECT id, nom, niveau FROM classes ORDER BY niveau, nom");
$selected_classe = null;
$assigned_teachers = [];
if ($selected_classe_id > 0) {
    $stmt = $conn->prepare("SELECT id, nom, niveau FROM classes WHERE id = ?");
    $stmt->bind_param("i", $selected_classe_id);
    $stmt->execute();
    $selected_classe = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt_assigned = $conn->prepare("
        SELECT u.id as enseignant_id, u.nom, u.prenom, m.id as matiere_id, m.nom as matiere_nom
        FROM enseignants_classes ec
        JOIN utilisateurs u ON ec.enseignant_id = u.id
        JOIN matieres m ON ec.matiere_id = m.id
        WHERE ec.classe_id = ? AND u.role = 'enseignant'
        ORDER BY u.nom, u.prenom, m.nom
    ");
    $stmt_assigned->bind_param("i", $selected_classe_id);
    $stmt_assigned->execute();
    $assigned_teachers = $stmt_assigned->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_assigned->close();
}

$all_teachers = $conn->query("SELECT id, nom, prenom FROM utilisateurs WHERE role = 'enseignant' ORDER BY nom, prenom")->fetch_all(MYSQLI_ASSOC);
$all_matieres = $conn->query("SELECT id, nom FROM matieres ORDER BY nom")->fetch_all(MYSQLI_ASSOC);
?>

<?php if ($message): ?><div class="alert alert-success alert-dismissible fade show" role="alert"><?php echo htmlspecialchars($message); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger alert-dismissible fade show" role="alert"><?php echo htmlspecialchars($error); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

<div class="row">
    <!-- Colonne de la liste des classes -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-list-ul"></i> Liste des Classes</div>
            <div class="list-group list-group-flush">
                <?php if ($classes && $classes->num_rows > 0): ?>
                    <?php while ($classe = $classes->fetch_assoc()): ?>
                        <a href="pages/gestion_classes.php?view_classe_id=<?php echo $classe['id']; ?>" 
                           class="list-group-item list-group-item-action <?php echo ($selected_classe_id == $classe['id']) ? 'active' : ''; ?>">
                            <?php echo htmlspecialchars($classe['nom']); ?>
                            <small class="text-muted d-block"><?php echo htmlspecialchars($classe['niveau']); ?></small>
                        </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="list-group-item">Aucune classe trouvée.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Colonne des détails et assignations -->
    <div class="col-md-8">
        <?php if ($selected_classe): ?>
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Assignations pour la classe : <?php echo htmlspecialchars($selected_classe['nom']); ?></h5>
                </div>
                <div class="card-body">
                    <!-- Formulaire d'assignation -->
                    <div class="card bg-light mb-4">
                        <div class="card-body">
                             <h6 class="card-title">Assigner un nouvel enseignant</h6>
                            <form action="pages/gestion_classes.php?view_classe_id=<?php echo $selected_classe_id; ?>" method="POST">
                                <input type="hidden" name="classe_id" value="<?php echo $selected_classe_id; ?>">
                                <div class="row g-2">
                                    <div class="col-md-5">
                                        <label for="enseignant_id" class="visually-hidden">Enseignant</label>
                                        <select name="enseignant_id" class="form-select" required>
                                            <option value="">-- Choisir un enseignant --</option>
                                            <?php foreach ($all_teachers as $teacher): ?>
                                                <option value="<?php echo $teacher['id']; ?>"><?php echo htmlspecialchars($teacher['prenom'] . ' ' . $teacher['nom']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-5">
                                        <label for="matiere_id" class="visually-hidden">Matière</label>
                                        <select name="matiere_id" class="form-select" required>
                                            <option value="">-- Choisir une matière --</option>
                                            <?php foreach ($all_matieres as $matiere): ?>
                                                <option value="<?php echo $matiere['id']; ?>"><?php echo htmlspecialchars($matiere['nom']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" name="assign_teacher" class="btn btn-primary w-100">Assigner</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Tableau des assignations existantes -->
                    <h6 class="mb-3">Enseignants déjà assignés</h6>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm">
                            <thead>
                                <tr>
                                    <th>Enseignant</th>
                                    <th>Matière</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($assigned_teachers)): ?>
                                    <?php foreach ($assigned_teachers as $assignment): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($assignment['prenom'] . ' ' . $assignment['nom']); ?></td>
                                            <td><?php echo htmlspecialchars($assignment['matiere_nom']); ?></td>
                                            <td class="text-end">
                                                <form action="pages/gestion_classes.php?view_classe_id=<?php echo $selected_classe_id; ?>" method="POST" onsubmit="return confirm('Retirer cette assignation ?');">
                                                    <input type="hidden" name="classe_id" value="<?php echo $selected_classe_id; ?>">
                                                    <input type="hidden" name="enseignant_id" value="<?php echo $assignment['enseignant_id']; ?>">
                                                    <input type="hidden" name="matiere_id" value="<?php echo $assignment['matiere_id']; ?>">
                                                    <button type="submit" name="unassign_teacher" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" class="text-center text-muted">Aucun enseignant assigné à cette classe pour le moment.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body text-center text-muted">
                    <i class="bi bi-arrow-left fs-2"></i>
                    <p>Veuillez sélectionner une classe dans la liste pour voir les détails et gérer les assignations des enseignants.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$conn->close();
include '../includes/footer.php';
?>
