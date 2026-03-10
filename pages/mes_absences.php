<?php
$page_title = 'Mes Absences';
include '../includes/header.php';
require_once '../includes/db.php';

if ($_SESSION['user_role'] !== 'eleve') {
    echo "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle-fill'></i> Accès réservé aux élèves.</div>";
    include '../includes/footer.php';
    exit;
}

$eleve_id = $_SESSION['user_id'];
$absences = [];

// Regular courses absences
$sql_regulieres = "SELECT p.date_cours, edt.heure_debut, m.nom AS matiere_nom, p.statut FROM presences p JOIN emploi_du_temps edt ON p.emploi_du_temps_id = edt.id JOIN matieres m ON edt.matiere_id = m.id WHERE p.eleve_id = ? AND p.statut <> 'Présent'";
$stmt_regulieres = $conn->prepare($sql_regulieres);
$stmt_regulieres->bind_param("i", $eleve_id);
$stmt_regulieres->execute();
$result = $stmt_regulieres->get_result();
while ($row = $result->fetch_assoc()) {
    $absences[] = $row;
}
$stmt_regulieres->close();

usort($absences, fn($a, $b) => strtotime($b['date_cours'] . ' ' . $b['heure_debut']) <=> strtotime($a['date_cours'] . ' ' . $a['heure_debut']));

$status_badges = [
    'Absent' => 'bg-danger',
    'Retard' => 'bg-warning text-dark',
    'Excusé' => 'bg-info text-dark',
];
?>

<div class="card">
    <div class="card-header"><i class="bi bi-calendar-x-fill"></i> Historique de mes absences et retards</div>
    <div class="card-body">
        <?php if (!empty($absences)): ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Heure</th>
                            <th>Matière</th>
                            <th class="text-center">Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($absences as $absence): ?>
                            <tr>
                                <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($absence['date_cours']))); ?></td>
                                <td><?php echo htmlspecialchars(date('H:i', strtotime($absence['heure_debut']))); ?></td>
                                <td><?php echo htmlspecialchars($absence['matiere_nom']); ?></td>
                                <td class="text-center">
                                    <span class="badge <?php echo $status_badges[$absence['statut']] ?? 'bg-secondary'; ?>">
                                        <?php echo htmlspecialchars($absence['statut']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-success text-center" role="alert">
                <i class="bi bi-check-circle-fill"></i> Aucune absence ou retard enregistré pour le moment. Félicitations !
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$conn->close();
include '../includes/footer.php';
?>
