<?php
$page_title = 'Gestion des Matières';
include '../includes/header.php';
require_once '../includes/db.php';

if ($_SESSION['user_role'] !== 'administrateur') {
    echo "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle-fill'></i> Accès refusé.</div>";
    include '../includes/footer.php';
    exit;
}

$message = '';
$error = '';
$edit_mode = false;
$matiere_to_edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_matiere'])) {
        $id = $_POST['id'];
        $nom = trim($_POST['nom']);
        if (!empty($nom)) {
            $stmt = $conn->prepare("UPDATE matieres SET nom = ? WHERE id = ?");
            $stmt->bind_param("si", $nom, $id);
            $message = $stmt->execute() ? 'Matière mise à jour.' : 'Erreur ou nom déjà existant.';
            $stmt->close();
        } else {
            $error = 'Le nom ne peut pas être vide.';
        }
    } elseif (isset($_POST['add_matiere'])) {
        $nom = trim($_POST['nom']);
        if (!empty($nom)) {
            $stmt = $conn->prepare("INSERT INTO matieres (nom) VALUES (?)");
            $stmt->bind_param("s", $nom);
            $message = $stmt->execute() ? 'Matière ajoutée.' : 'Erreur ou nom déjà existant.';
            $stmt->close();
        } else {
            $error = 'Le nom ne peut pas être vide.';
        }
    } elseif (isset($_POST['delete_matiere'])) {
        $id = $_POST['id'];
        $stmt = $conn->prepare("DELETE FROM matieres WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = 'Matière supprimée.';
        } else {
            $error = 'Erreur : La matière est probablement utilisée.';
        }
        $stmt->close();
    }
}

if (isset($_GET['edit'])) {
    $edit_mode = true;
    $id = $_GET['edit'];
    $stmt = $conn->prepare("SELECT id, nom FROM matieres WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $matiere_to_edit = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$matieres = $conn->query("SELECT id, nom FROM matieres ORDER BY nom");
?>

<?php if ($message): ?><div class="alert alert-success alert-dismissible fade show" role="alert"><?php echo htmlspecialchars($message); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger alert-dismissible fade show" role="alert"><?php echo htmlspecialchars($error); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>


<div class="card">
     <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-book-fill"></i> Liste des matières</span>
        <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#formCollapse" aria-expanded="<?php echo $edit_mode ? 'true' : 'false'; ?>" aria-controls="formCollapse">
            <i class="bi bi-plus-circle"></i> <?php echo $edit_mode ? 'Modifier la matière' : 'Ajouter une matière'; ?>
        </button>
    </div>
    <div class="collapse <?php if ($edit_mode) echo 'show'; ?>" id="formCollapse">
        <div class="card-body bg-light">
             <form action="pages/gestion_matieres.php" method="POST">
                <?php if ($edit_mode && $matiere_to_edit): ?>
                    <input type="hidden" name="id" value="<?php echo $matiere_to_edit['id']; ?>">
                <?php endif; ?>
                <div class="mb-3">
                    <label for="nom" class="form-label">Nom de la matière</label>
                    <input type="text" class="form-control" id="nom" name="nom" value="<?php echo $edit_mode && $matiere_to_edit ? htmlspecialchars($matiere_to_edit['nom']) : ''; ?>" required>
                </div>

                <?php if ($edit_mode): ?>
                    <button type="submit" name="update_matiere" class="btn btn-primary">Mettre à jour</button>
                    <a href="pages/gestion_matieres.php" class="btn btn-secondary">Annuler</a>
                <?php else: ?>
                    <button type="submit" name="add_matiere" class="btn btn-primary">Ajouter</button>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle datatable">
                <thead class="table-light">
                    <tr>
                        <th>Nom de la matière</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($matieres && $matieres->num_rows > 0): ?>
                        <?php while ($matiere = $matieres->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($matiere['nom']); ?></td>
                                <td class="text-end">
                                    <a href="pages/gestion_matieres.php?edit=<?php echo $matiere['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-fill"></i></a>
                                    <form action="pages/gestion_matieres.php" method="POST" class="d-inline" onsubmit="return confirm('Êtes-vous sûr ?');">
                                        <input type="hidden" name="id" value="<?php echo $matiere['id']; ?>">
                                        <button type="submit" name="delete_matiere" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash-fill"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" class="text-center">Aucune matière trouvée.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$conn->close();
include '../includes/footer.php';
?>
