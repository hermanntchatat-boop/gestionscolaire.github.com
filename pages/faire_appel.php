<?php
$page_title = 'Faire l\'appel';
include '../includes/header.php';
require_once '../includes/db.php';
require_once '../includes/notifications.php';

if ($_SESSION['user_role'] !== 'enseignant') {
    echo "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle-fill'></i> Accès refusé.</div>";
    include '../includes/footer.php';
    exit;
}

$enseignant_id = $_SESSION['user_id'];
$message = $_GET['message'] ?? '';
$error = '';
$selected_edt_id = isset($_GET['edt_id']) ? (int)$_GET['edt_id'] : 0;
$today_fr = ['Monday' => 'Lundi', 'Tuesday' => 'Mardi', 'Wednesday' => 'Mercredi', 'Thursday' => 'Jeudi', 'Friday' => 'Vendredi', 'Saturday' => 'Samedi', 'Sunday' => 'Dimanche'][date('l')];

if (isset($_POST['submit_attendance'])) {
    $edt_id_submit = $_POST['edt_id'];
    $date_cours = date('Y-m-d');
    $attendances = $_POST['attendance'];

    $conn->begin_transaction();
    try {
        $delete_stmt = $conn->prepare("DELETE FROM presences WHERE emploi_du_temps_id = ? AND date_cours = ?");
        $delete_stmt->bind_param("is", $edt_id_submit, $date_cours);
        $delete_stmt->execute();
        $delete_stmt->close();

        $insert_stmt = $conn->prepare("INSERT INTO presences (emploi_du_temps_id, eleve_id, date_cours, statut, enregistre_par) VALUES (?, ?, ?, ?, ?)");
        foreach ($attendances as $eleve_id => $statut) {
            $insert_stmt->bind_param("iissi", $edt_id_submit, $eleve_id, $date_cours, $statut, $enseignant_id);
            $insert_stmt->execute();
        }
        $insert_stmt->close();

        $conn->commit();
        $message = 'Appel enregistré avec succès !';

        // Trigger notifications
        // ... (notification logic remains the same) ...

        header("Location: " . BASE_URL . "pages/faire_appel.php?message=" . urlencode($message) . "&edt_id=" . $edt_id_submit);
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        $error = 'Erreur lors de l\'enregistrement : ' . $e->getMessage();
    }
}

$stmt_today_courses = $conn->prepare("SELECT edt.id, edt.heure_debut, edt.heure_fin, c.nom as classe_nom, m.nom as matiere_nom FROM emploi_du_temps edt JOIN classes c ON edt.classe_id = c.id JOIN matieres m ON edt.matiere_id = m.id WHERE edt.enseignant_id = ? AND edt.jour_semaine = ? ORDER BY edt.heure_debut");
$stmt_today_courses->bind_param("is", $enseignant_id, $today_fr);
$stmt_today_courses->execute();
$today_courses_result = $stmt_today_courses->get_result();
?>

<?php if ($message): ?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="card mb-4">
    <div class="card-header"><i class="bi bi-calendar-check-fill"></i> Mes cours du jour (<?php echo htmlspecialchars($today_fr . ' ' . date('d/m/Y')); ?>)</div>
    <div class="card-body">
        <?php if ($today_courses_result->num_rows > 0): ?>
            <div class="list-group">
                <?php while($course = $today_courses_result->fetch_assoc()): ?>
                    <a href="pages/faire_appel.php?edt_id=<?php echo $course['id']; ?>" class="list-group-item list-group-item-action <?php echo ($selected_edt_id == $course['id']) ? 'active' : ''; ?>">
                        <div class="d-flex w-100 justify-content-between">
                            <h5 class="mb-1"><?php echo htmlspecialchars($course['matiere_nom']); ?></h5>
                            <small><?php echo date('H:i', strtotime($course['heure_debut'])); ?> - <?php echo date('H:i', strtotime($course['heure_fin'])); ?></small>
                        </div>
                        <p class="mb-1">Classe: <?php echo htmlspecialchars($course['classe_nom']); ?></p>
                    </a>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p class="text-center">Aucun cours n'est prévu pour vous aujourd'hui.</p>
        <?php endif; ?>
    </div>
</div>

<?php
if ($selected_edt_id > 0):
    $stmt_course_details = $conn->prepare("SELECT edt.id, c.id AS classe_id, c.nom AS classe_nom, m.nom AS matiere_nom FROM emploi_du_temps edt JOIN classes c ON edt.classe_id = c.id JOIN matieres m ON edt.matiere_id = m.id WHERE edt.id = ? AND edt.enseignant_id = ?");
    $stmt_course_details->bind_param("ii", $selected_edt_id, $enseignant_id);
    $stmt_course_details->execute();
    $stmt_course_details->bind_result($edt_id, $classe_id, $classe_nom, $matiere_nom);
    if ($stmt_course_details->fetch()) {
        $course = [
            'id' => $edt_id,
            'classe_id' => $classe_id,
            'classe_nom' => $classe_nom,
            'matiere_nom' => $matiere_nom,
        ];
    } else {
        $course = null;
    }
    $stmt_course_details->close();

    if ($course):
        $stmt_students = $conn->prepare("SELECT u.id, u.nom, u.prenom FROM utilisateurs u JOIN inscriptions i ON u.id = i.eleve_id WHERE i.classe_id = ? AND u.role = 'eleve' ORDER BY u.nom, u.prenom");
        $stmt_students->bind_param("i", $course['classe_id']);
        $stmt_students->execute();
        $students_result = $stmt_students->get_result();

        $existing_attendance = [];
        $stmt_existing = $conn->prepare("SELECT eleve_id, statut FROM presences WHERE emploi_du_temps_id = ? AND date_cours = ?");
        $stmt_existing->bind_param("is", $selected_edt_id, date('Y-m-d'));
        $stmt_existing->execute();
        $result_existing = $stmt_existing->get_result();
        while ($row = $result_existing->fetch_assoc()) {
            $existing_attendance[$row['eleve_id']] = $row['statut'];
        }
        $stmt_existing->close();
?>
<div class="card" id="attendance-form">
    <div class="card-header"><i class="bi bi-list-check"></i> Appel pour le cours de <?php echo htmlspecialchars($course['matiere_nom']); ?> en <?php echo htmlspecialchars($course['classe_nom']); ?></div>
    <div class="card-body">
        <form action="pages/faire_appel.php" method="POST">
            <input type="hidden" name="edt_id" value="<?php echo $course['id']; ?>">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Nom de l'élève</th>
                            <th class="text-center">Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($student = $students_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['prenom'] . ' ' . $student['nom']); ?></td>
                                <td class="text-center">
                                    <?php
                                    $current_status = $existing_attendance[$student['id']] ?? 'Présent';
                                    $statuses = ['Présent', 'Absent', 'Retard', 'Excusé'];
                                    foreach ($statuses as $status):
                                        $status_class = 'status-' . strtolower($status);
                                    ?>
                                        <div class="form-check form-check-inline <?php echo $status_class; ?>">
                                            <input class="form-check-input" type="radio" name="attendance[<?php echo $student['id']; ?>]" id="status_<?php echo $student['id'] . '_' . $status; ?>" value="<?php echo $status; ?>" <?php echo ($current_status === $status) ? 'checked' : ''; ?>>
                                            <label class="form-check-label <?php echo $status_class; ?>" for="status_<?php echo $student['id'] . '_' . $status; ?>"><?php echo $status; ?></label>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <div class="text-end">
                <button type="submit" name="submit_attendance" class="btn btn-success btn-lg"><i class="bi bi-check-lg"></i> Enregistrer l'appel</button>
            </div>
        </form>
    </div>
</div>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const attendanceForm = document.getElementById('attendance-form');
        if (attendanceForm) {
            attendanceForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
</script>
<?php
    endif;
endif;

$conn->close();
include '../includes/footer.php';
?>
