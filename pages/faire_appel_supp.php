<?php
$page_title = 'Faire l\'appel (Cours Supplémentaire)';
include '../includes/header.php';
require_once '../includes/db.php';
require_once '../includes/notifications.php';

if ($_SESSION['user_role'] !== 'enseignant') {
    echo "<div class='alert alert-danger'>Accès refusé.</div>";
    include '../includes/footer.php';
    exit;
}

$enseignant_id = $_SESSION['user_id'];
$cours_id = isset($_GET['cours_id']) ? (int)$_GET['cours_id'] : 0;

if ($cours_id <= 0) {
    header('Location: pages/gestion_cours_supplementaires.php');
    exit;
}

$stmt = $conn->prepare("SELECT cs.id, cs.date_heure, c.nom as classe_nom, m.nom as matiere_nom, cs.classe_id FROM cours_supplementaires cs JOIN classes c ON cs.classe_id = c.id JOIN matieres m ON cs.matiere_id = m.id WHERE cs.id = ? AND cs.enseignant_id = ?");
$stmt->bind_param("ii", $cours_id, $enseignant_id);
$stmt->execute();
$cours = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$cours) {
    echo "<div class='alert alert-danger'>Cours non trouvé ou accès non autorisé.</div>";
    include '../includes/footer.php';
    exit;
}

// ... (PHP logic for form submission remains the same) ...

$eleves_result = $conn->execute_query("SELECT u.id, u.nom, u.prenom FROM utilisateurs u JOIN inscriptions i ON u.id = i.eleve_id WHERE i.classe_id = ? AND u.role = 'eleve' ORDER BY u.nom, u.prenom", [$cours['classe_id']]);

$existing_attendance = [];
$att_result = $conn->execute_query("SELECT eleve_id, statut FROM presences_supplementaires WHERE cours_supp_id = ?", [$cours_id]);
while ($row = $att_result->fetch_assoc()) {
    $existing_attendance[$row['eleve_id']] = $row['statut'];
}

$status_classes = ['Présent' => 'present', 'Absent' => 'absent', 'Retard' => 'retard', 'Excusé' => 'excuse'];
?>

<div class="card mb-3">
    <div class="card-header">
        <i class="bi bi-check-circle-fill"></i> Appel pour le cours de <strong><?php echo htmlspecialchars($cours['matiere_nom']); ?></strong>
    </div>
    <div class="card-body">
        <p><strong>Classe:</strong> <?php echo htmlspecialchars($cours['classe_nom']); ?></p>
        <p><strong>Date et heure:</strong> <?php echo date('d/m/Y H:i', strtotime($cours['date_heure'])); ?></p>
    </div>
</div>

<?php if (isset($message)): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if (isset($error)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="card">
    <div class="card-body">
        <form action="pages/faire_appel_supp.php?cours_id=<?php echo $cours_id; ?>" method="POST">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                     <thead class="table-light">
                        <tr>
                            <th>Élève</th>
                            <th class="text-center">Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($eleve = $eleves_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($eleve['prenom'] . ' ' . $eleve['nom']); ?></td>
                                <td class="text-center">
                                    <?php 
                                    $current_status = $existing_attendance[$eleve['id']] ?? 'Présent';
                                    foreach ($status_classes as $status => $class):
                                    ?>
                                        <div class="form-check form-check-inline status-<?php echo $class; ?>">
                                            <input class="form-check-input" type="radio" name="attendance[<?php echo $eleve['id']; ?>]" id="status_<?php echo $eleve['id'] . '_' . $status; ?>" value="<?php echo $status; ?>" <?php echo ($current_status === $status) ? 'checked' : ''; ?>>
                                            <label class="form-check-label status-<?php echo $class; ?>" for="status_<?php echo $eleve['id'] . '_' . $status; ?>"><?php echo $status; ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <div class="mt-3">
                <button type="submit" name="submit_attendance" class="btn btn-primary">Enregistrer l'appel</button>
                <a href="pages/gestion_cours_supplementaires.php" class="btn btn-outline-secondary">Retour</a>
            </div>
        </form>
    </div>
</div>

<?php
$conn->close();
include '../includes/footer.php';
?>
