<?php
$page_title = 'Absences de mes enfants';
include '../includes/header.php';
require_once '../includes/db.php';

if ($_SESSION['user_role'] !== 'parent') {
    echo "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle-fill'></i> Accès réservé aux parents.</div>";
    include '../includes/footer.php';
    exit;
}

$parent_id = $_SESSION['user_id'];
$enfants = [];
$absences_par_enfant = [];

$stmt_enfants = $conn->prepare("SELECT pe.eleve_id, u.nom, u.prenom FROM parents_eleves pe JOIN utilisateurs u ON pe.eleve_id = u.id WHERE pe.parent_id = ?");
$stmt_enfants->bind_param("i", $parent_id);
$stmt_enfants->execute();
$result_enfants = $stmt_enfants->get_result();
while ($row = $result_enfants->fetch_assoc()) {
    $enfants[] = $row;
}
$stmt_enfants->close();

if (!empty($enfants)) {
    $eleve_ids = array_column($enfants, 'eleve_id');
    $placeholders = implode(',', array_fill(0, count($eleve_ids), '?'));
    $types = str_repeat('i', count($eleve_ids));

    $sql_absences = "SELECT p.eleve_id, p.date_cours, edt.heure_debut, m.nom AS matiere_nom, p.statut FROM presences p JOIN emploi_du_temps edt ON p.emploi_du_temps_id = edt.id JOIN matieres m ON edt.matiere_id = m.id WHERE p.eleve_id IN ($placeholders) AND p.statut <> 'Présent'";
    $stmt_absences = $conn->prepare($sql_absences);
    $stmt_absences->bind_param($types, ...$eleve_ids);
    $stmt_absences->execute();
    $result_absences = $stmt_absences->get_result();
    while ($row = $result_absences->fetch_assoc()) {
        $absences_par_enfant[$row['eleve_id']][] = $row;
    }
    $stmt_absences->close();

    foreach ($absences_par_enfant as &$absences_list) {
        usort($absences_list, fn($a, $b) => strtotime($b['date_cours'] . ' ' . $b['heure_debut']) <=> strtotime($a['date_cours'] . ' ' . $a['heure_debut']));
    }
    unset($absences_list);
}

$status_badges = [
    'Absent' => 'bg-danger',
    'Retard' => 'bg-warning text-dark',
    'Excusé' => 'bg-info text-dark',
];
?>

<div class="card">
    <div class="card-header"><i class="bi bi-person-rolodex"></i> Suivi des absences par enfant</div>
    <div class="card-body">
        <?php if (!empty($enfants)): ?>
            <div class="accordion" id="accordionAbsences">
                <?php foreach ($enfants as $index => $enfant): ?>
                    <?php $current_enfant_absences = $absences_par_enfant[$enfant['eleve_id']] ?? []; ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="heading<?php echo $enfant['eleve_id']; ?>">
                            <button class="accordion-button <?php if ($index > 0) echo 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $enfant['eleve_id']; ?>" aria-expanded="<?php echo ($index == 0) ? 'true' : 'false'; ?>" aria-controls="collapse<?php echo $enfant['eleve_id']; ?>">
                                <?php echo htmlspecialchars($enfant['prenom'] . ' ' . $enfant['nom']); ?>
                                <span class="badge bg-danger ms-2"><?php echo count($current_enfant_absences); ?></span>
                            </button>
                        </h2>
                        <div id="collapse<?php echo $enfant['eleve_id']; ?>" class="accordion-collapse collapse <?php if ($index == 0) echo 'show'; ?>" aria-labelledby="heading<?php echo $enfant['eleve_id']; ?>" data-bs-parent="#accordionAbsences">
                            <div class="accordion-body">
                                <?php if (!empty($current_enfant_absences)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-striped table-hover align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Heure</th>
                                                    <th>Matière</th>
                                                    <th class="text-center">Statut</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($current_enfant_absences as $absence): ?>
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
                                    <div class="alert alert-success mb-0">Aucune absence enregistrée.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">Aucun enfant n'est lié à votre compte.</div>
        <?php endif; ?>
    </div>
</div>

<?php
$conn->close();
include '../includes/footer.php';
?>
