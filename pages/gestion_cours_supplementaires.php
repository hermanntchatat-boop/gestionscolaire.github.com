<?php
$page_title = 'Mes Cours Supplémentaires';
include '../includes/header.php';
require_once '../includes/db.php';

if ($_SESSION['user_role'] !== 'enseignant') {
    echo "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle-fill'></i> Accès réservé aux enseignants.</div>";
    include '../includes/footer.php';
    exit;
}

$enseignant_id = $_SESSION['user_id'];
$message = '';
$error = '';

if (isset($_POST['add_course'])) {
    $classe_id = $_POST['classe_id'];
    $matiere_id = $_POST['matiere_id'];
    $date_heure = $_POST['date_heure'];
    $duree_minutes = $_POST['duree_minutes'];

    if ($classe_id && $matiere_id && $date_heure && $duree_minutes) {
        $stmt = $conn->prepare("INSERT INTO cours_supplementaires (enseignant_id, classe_id, matiere_id, date_heure, duree_minutes) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiisi", $enseignant_id, $classe_id, $matiere_id, $date_heure, $duree_minutes);
        if ($stmt->execute()) {
            header("Location: " . BASE_URL . "pages/gestion_cours_supplementaires.php?message=success");
            exit;
        } else {
            $error = 'Erreur lors de l\'ajout.';
        }
    } else {
        $error = 'Veuillez remplir tous les champs.';
    }
}

if (isset($_POST['delete_course'])) {
    $cours_id = $_POST['cours_id'];
    $stmt = $conn->prepare("DELETE FROM cours_supplementaires WHERE id = ? AND enseignant_id = ?");
    $stmt->bind_param("ii", $cours_id, $enseignant_id);
    if ($stmt->execute()) {
        header("Location: " . BASE_URL . "pages/gestion_cours_supplementaires.php?message=deleted");
        exit;
    } else {
        $error = 'Erreur lors de la suppression.';
    }
}

$stmt_enseignements = $conn->prepare("SELECT DISTINCT c.id as classe_id, c.nom as classe_nom, m.id as matiere_id, m.nom as matiere_nom FROM enseignants_classes ec JOIN classes c ON ec.classe_id = c.id JOIN matieres m ON ec.matiere_id = m.id WHERE ec.enseignant_id = ? ORDER BY c.nom, m.nom");
$stmt_enseignements->bind_param("i", $enseignant_id);
$stmt_enseignements->execute();
$enseignements_result = $stmt_enseignements->get_result();

$stmt_courses = $conn->prepare("SELECT cs.id, cs.date_heure, cs.duree_minutes, c.nom as classe_nom, m.nom as matiere_nom FROM cours_supplementaires cs JOIN classes c ON cs.classe_id = c.id JOIN matieres m ON cs.matiere_id = m.id WHERE cs.enseignant_id = ? ORDER BY cs.date_heure DESC");
$stmt_courses->bind_param("i", $enseignant_id);
$stmt_courses->execute();
$courses_result = $stmt_courses->get_result();
?>

<?php if ($message): ?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-calendar-plus-fill"></i> Mes cours planifiés</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Date et Heure</th>
                                <th>Classe</th>
                                <th>Matière</th>
                                <th class="text-center">Durée</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($courses_result->num_rows > 0): ?>
                                <?php while ($course = $courses_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($course['date_heure'])); ?></td>
                                        <td><?php echo htmlspecialchars($course['classe_nom']); ?></td>
                                        <td><?php echo htmlspecialchars($course['matiere_nom']); ?></td>
                                        <td class="text-center"><?php echo htmlspecialchars($course['duree_minutes']); ?> min</td>
                                        <td class="text-end">
                                            <a href="pages/faire_appel_supp.php?cours_id=<?php echo $course['id']; ?>" class="btn btn-sm btn-outline-primary">Faire l'appel</a>
                                            <form action="pages/gestion_cours_supplementaires.php" method="POST" class="d-inline" onsubmit="return confirm('Sûr ?');">
                                                <input type="hidden" name="cours_id" value="<?php echo $course['id']; ?>">
                                                <button type="submit" name="delete_course" class="btn btn-sm btn-outline-danger">Annuler</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center p-4">Aucun cours supplémentaire planifié.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-plus-circle-fill"></i> Planifier un nouveau cours</div>
            <div class="card-body">
                <form action="pages/gestion_cours_supplementaires.php" method="POST">
                    <div class="mb-3">
                        <label for="classe_id" class="form-label">Classe et Matière</label>
                        <select name="classe_id" id="classe_id" class="form-select" required>
                             <option value="">-- Choisir --</option>
                            <?php $enseignements_result->data_seek(0); while ($ens = $enseignements_result->fetch_assoc()): ?>
                                <option value="<?php echo $ens['classe_id']; ?>" data-matiere="<?php echo $ens['matiere_id']; ?>">
                                    <?php echo htmlspecialchars($ens['classe_nom'] . ' - ' . $ens['matiere_nom']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <input type="hidden" name="matiere_id" id="matiere_id_hidden">
                    </div>
                    <div class="mb-3">
                        <label for="date_heure" class="form-label">Date et Heure</label>
                        <input type="datetime-local" name="date_heure" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="duree_minutes" class="form-label">Durée (minutes)</label>
                        <input type="number" name="duree_minutes" class="form-control" min="15" step="15" value="60" required>
                    </div>
                    <button type="submit" name="add_course" class="btn btn-primary w-100">Ajouter le cours</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('classe_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    document.getElementById('matiere_id_hidden').value = selectedOption.dataset.matiere || '';
});
</script>

<?php
$conn->close();
include '../includes/footer.php';
?>
