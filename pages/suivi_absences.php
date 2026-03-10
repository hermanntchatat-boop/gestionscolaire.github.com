<?php
$page_title = 'Suivi des Absences';
include '../includes/header.php';
require_once '../includes/db.php';

if (!in_array($_SESSION['user_role'], ['administrateur', 'enseignant'])) {
    echo "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle-fill'></i> Accès refusé.</div>";
    include '../includes/footer.php';
    exit;
}

$all_eleves = $conn->query("SELECT id, nom, prenom FROM utilisateurs WHERE role = 'eleve' ORDER BY nom, prenom")->fetch_all(MYSQLI_ASSOC);
$all_classes = $conn->query("SELECT id, nom, niveau FROM classes ORDER BY niveau, nom")->fetch_all(MYSQLI_ASSOC);
$all_matieres = $conn->query("SELECT id, nom FROM matieres ORDER BY nom")->fetch_all(MYSQLI_ASSOC);

$filters_active = !empty($_GET);
$filter_eleve_id = (int)($_GET['eleve_id'] ?? 0);
$filter_classe_id = (int)($_GET['classe_id'] ?? 0);
$filter_start_date = $_GET['start_date'] ?? '';
$filter_end_date = $_GET['end_date'] ?? '';
$filter_statut = $_GET['statut'] ?? '';

$absences = [];
if ($filters_active) {
    $sql = "
        SELECT u_eleve.nom AS eleve_nom, u_eleve.prenom AS eleve_prenom, p.date_cours, edt.heure_debut,
               m.nom AS matiere_nom, c.nom AS classe_nom, p.statut
        FROM presences p
        JOIN utilisateurs u_eleve ON p.eleve_id = u_eleve.id
        JOIN emploi_du_temps edt ON p.emploi_du_temps_id = edt.id
        JOIN matieres m ON edt.matiere_id = m.id
        JOIN classes c ON edt.classe_id = c.id
        WHERE p.statut <> 'Présent'";
    
    $params = [];
    $types = '';
    
    if ($filter_eleve_id) { $sql .= " AND p.eleve_id = ?"; $params[] = $filter_eleve_id; $types .= 'i'; }
    if ($filter_classe_id) { $sql .= " AND c.id = ?"; $params[] = $filter_classe_id; $types .= 'i'; }
    if ($filter_start_date) { $sql .= " AND p.date_cours >= ?"; $params[] = $filter_start_date; $types .= 's'; }
    if ($filter_end_date) { $sql .= " AND p.date_cours <= ?"; $params[] = $filter_end_date; $types .= 's'; }
    if ($filter_statut) { $sql .= " AND p.statut = ?"; $params[] = $filter_statut; $types .= 's'; }

    $stmt = $conn->prepare($sql);
    if (!empty($params)) { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    $absences = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$status_badges = [
    'Absent' => 'bg-danger',
    'Retard' => 'bg-warning text-dark',
    'Excusé' => 'bg-info text-dark',
];
?>

<div class="card mb-4">
    <div class="card-header"><i class="bi bi-filter"></i> Filtres de recherche</div>
    <div class="card-body">
        <form action="pages/suivi_absences.php" method="GET">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="eleve_id" class="form-label">Élève</label>
                    <select name="eleve_id" id="eleve_id" class="form-select"><option value="0">Tous les élèves</option>
                        <?php foreach ($all_eleves as $eleve): ?>
                            <option value="<?php echo $eleve['id']; ?>" <?php if ($filter_eleve_id == $eleve['id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($eleve['prenom'] . ' ' . $eleve['nom']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="classe_id" class="form-label">Classe</label>
                    <select name="classe_id" id="classe_id" class="form-select"><option value="0">Toutes les classes</option>
                        <?php foreach ($all_classes as $classe): ?>
                            <option value="<?php echo $classe['id']; ?>" <?php if ($filter_classe_id == $classe['id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($classe['nom']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="start_date" class="form-label">Date de début</label>
                    <input type="date" name="start_date" id="start_date" class="form-control" value="<?php echo htmlspecialchars($filter_start_date); ?>">
                </div>
                <div class="col-md-4">
                    <label for="end_date" class="form-label">Date de fin</label>
                    <input type="date" name="end_date" id="end_date" class="form-control" value="<?php echo htmlspecialchars($filter_end_date); ?>">
                </div>
                 <div class="col-md-4">
                    <label for="statut" class="form-label">Statut</label>
                    <select name="statut" id="statut" class="form-select">
                        <option value="">Tous</option>
                        <option value="Absent" <?php if ($filter_statut == 'Absent') echo 'selected'; ?>>Absent</option>
                        <option value="Retard" <?php if ($filter_statut == 'Retard') echo 'selected'; ?>>Retard</option>
                        <option value="Excusé" <?php if ($filter_statut == 'Excusé') echo 'selected'; ?>>Excusé</option>
                    </select>
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Filtrer</button>
                <a href="pages/suivi_absences.php" class="btn btn-outline-secondary">Réinitialiser</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-person-check-fill"></i> Résultats du suivi</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Élève</th>
                        <th>Classe</th>
                        <th>Matière</th>
                        <th>Date</th>
                        <th>Heure</th>
                        <th class="text-center">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($filters_active && !empty($absences)): ?>
                        <?php foreach ($absences as $absence): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($absence['eleve_prenom'] . ' ' . $absence['eleve_nom']); ?></td>
                                <td><?php echo htmlspecialchars($absence['classe_nom']); ?></td>
                                <td><?php echo htmlspecialchars($absence['matiere_nom']); ?></td>
                                <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($absence['date_cours']))); ?></td>
                                <td><?php echo htmlspecialchars(date('H:i', strtotime($absence['heure_debut']))); ?></td>
                                <td class="text-center">
                                    <span class="badge <?php echo $status_badges[$absence['statut']] ?? 'bg-secondary'; ?>">
                                        <?php echo htmlspecialchars($absence['statut']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php elseif ($filters_active): ?>
                        <tr><td colspan="6" class="text-center p-4">Aucune absence trouvée pour les critères sélectionnés.</td></tr>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center p-4">Veuillez utiliser les filtres pour lancer une recherche.</td></tr>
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