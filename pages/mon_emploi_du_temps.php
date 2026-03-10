<?php
$page_title = 'Mon Emploi du Temps';
include '../includes/header.php';
require_once '../includes/db.php';

if ($_SESSION['user_role'] !== 'eleve') {
    echo "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle-fill'></i> Accès réservé aux élèves.</div>";
    include '../includes/footer.php';
    exit;
}

$eleve_id = $_SESSION['user_id'];
$schedule = [];
$classe_nom = "Non inscrit";

// Find student's class
$stmt_classe = $conn->prepare("SELECT c.id, c.nom, c.niveau FROM inscriptions i JOIN classes c ON i.classe_id = c.id WHERE i.eleve_id = ? ORDER BY i.annee_scolaire DESC LIMIT 1");
$stmt_classe->bind_param("i", $eleve_id);
$stmt_classe->execute();
$result_classe = $stmt_classe->get_result();

if ($result_classe->num_rows > 0) {
    $classe = $result_classe->fetch_assoc();
    $classe_id = $classe['id'];
    $classe_nom = $classe['nom'] . ' (' . $classe['niveau'] . ')';

    $stmt_schedule = $conn->prepare("SELECT edt.jour_semaine, edt.heure_debut, edt.heure_fin, m.nom AS matiere, u.nom AS prof_nom, u.prenom AS prof_prenom FROM emploi_du_temps edt JOIN matieres m ON edt.matiere_id = m.id JOIN utilisateurs u ON edt.enseignant_id = u.id WHERE edt.classe_id = ? ORDER BY FIELD(edt.jour_semaine, 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'), edt.heure_debut");
    $stmt_schedule->bind_param("i", $classe_id);
    $stmt_schedule->execute();
    $result_schedule = $stmt_schedule->get_result();
    while ($row = $result_schedule->fetch_assoc()) {
        $schedule[$row['jour_semaine']][] = $row;
    }
    $stmt_schedule->close();
}
$stmt_classe->close();

$jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi']; // School week
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-calendar-week-fill"></i> Emploi du temps</span>
        <span class="badge bg-primary"><?php echo htmlspecialchars($classe_nom); ?></span>
    </div>
    <div class="card-body">
        <div class="row g-2">
            <?php foreach ($jours as $jour): ?>
                <div class="col-md-6 col-lg">
                    <div class="card h-100">
                        <div class="card-header fw-bold text-center"><?php echo $jour; ?></div>
                        <div class="list-group list-group-flush">
                            <?php if (!empty($schedule[$jour])): ?>
                                <?php foreach ($schedule[$jour] as $cours): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($cours['matiere']); ?></h6>
                                        </div>
                                        <p class="mb-1"><i class="bi bi-clock"></i> <?php echo date('H:i', strtotime($cours['heure_debut'])); ?> - <?php echo date('H:i', strtotime($cours['heure_fin'])); ?></p>
                                        <small><i class="bi bi-person"></i> <?php echo htmlspecialchars($cours['prof_prenom'] . ' ' . $cours['prof_nom']); ?></small>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="list-group-item text-muted text-center p-4">Aucun cours.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php
$conn->close();
include '../includes/footer.php';
?>
