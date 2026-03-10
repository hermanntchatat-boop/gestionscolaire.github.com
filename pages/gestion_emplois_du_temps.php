<?php
$page_title = 'Gestion des Emplois du Temps';
include '../includes/header.php';
require_once '../includes/db.php';

if ($_SESSION['user_role'] !== 'administrateur') {
    echo "<div class='alert alert-danger'><i class='bi bi-exclamation-triangle-fill'></i> Accès refusé.</div>";
    include '../includes/footer.php';
    exit;
}

$message = '';
$error = '';
$selected_class_id = isset($_GET['classe_id']) ? (int)$_GET['classe_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_schedule'])) {
        $classe_id = $_POST['classe_id'];
        $matiere_id = $_POST['matiere_id'];
        $enseignant_id = $_POST['enseignant_id'];
        $jour_semaine = $_POST['jour_semaine'];
        $heure_debut = $_POST['heure_debut'];
        $heure_fin = $_POST['heure_fin'];

        if ($classe_id && $matiere_id && $enseignant_id && $jour_semaine && $heure_debut && $heure_fin) {
            if (strtotime($heure_fin) <= strtotime($heure_debut)) {
                $error = 'L\'heure de fin doit être après l\'heure de début.';
            } else {
                $conflict_stmt = $conn->prepare("SELECT id FROM emploi_du_temps WHERE jour_semaine = ? AND heure_debut < ? AND heure_fin > ? AND (enseignant_id = ? OR classe_id = ?)");
                $conflict_stmt->bind_param("sssii", $jour_semaine, $heure_fin, $heure_debut, $enseignant_id, $classe_id);
                $conflict_stmt->execute();
                if ($conflict_stmt->get_result()->num_rows > 0) {
                    $error = 'Conflit d\'horaire détecté. L\'enseignant ou la classe est déjà réservé(e).';
                } else {
                    $insert_stmt = $conn->prepare("INSERT INTO emploi_du_temps (classe_id, matiere_id, enseignant_id, jour_semaine, heure_debut, heure_fin) VALUES (?, ?, ?, ?, ?, ?)");
                    $insert_stmt->bind_param("iissss", $classe_id, $matiere_id, $enseignant_id, $jour_semaine, $heure_debut, $heure_fin);
                    if ($insert_stmt->execute()) {
                        header("Location: " . BASE_URL . "pages/gestion_emplois_du_temps.php?classe_id=$classe_id&message=success");
                        exit;
                    } else {
                        $error = 'Erreur lors de l\'ajout du cours.';
                    }
                    $insert_stmt->close();
                }
                $conflict_stmt->close();
            }
        } else {
            $error = 'Tous les champs sont obligatoires.';
        }
    }

    if (isset($_POST['delete_schedule'])) {
        $schedule_id = $_POST['schedule_id'];
        $classe_id = $_POST['classe_id']; 
        $stmt = $conn->prepare("DELETE FROM emploi_du_temps WHERE id = ?");
        $stmt->bind_param("i", $schedule_id);
        if ($stmt->execute()) {
            $message = 'Cours supprimé de l\'emploi du temps.';
        } else {
            $error = 'Erreur lors de la suppression.';
        }
        $stmt->close();
        $selected_class_id = $classe_id;
    }
}

if (isset($_GET['message']) && $_GET['message'] === 'success') {
    $message = 'Cours ajouté avec succès !';
}


$classes_data = $conn->query("SELECT id, nom, niveau FROM classes ORDER BY nom")->fetch_all(MYSQLI_ASSOC);
$matieres_data = $conn->query("SELECT id, nom FROM matieres ORDER BY nom")->fetch_all(MYSQLI_ASSOC);
$enseignants_data = $conn->query("SELECT id, nom, prenom FROM utilisateurs WHERE role = 'enseignant' ORDER BY nom, prenom")->fetch_all(MYSQLI_ASSOC);

$schedule = [];
if ($selected_class_id > 0) {
    $stmt = $conn->prepare("SELECT edt.id, edt.jour_semaine, edt.heure_debut, edt.heure_fin, m.nom AS matiere, u.nom AS prof_nom, u.prenom AS prof_prenom FROM emploi_du_temps edt JOIN matieres m ON edt.matiere_id = m.id JOIN utilisateurs u ON edt.enseignant_id = u.id WHERE edt.classe_id = ? ORDER BY FIELD(edt.jour_semaine, 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'), edt.heure_debut");
    $stmt->bind_param("i", $selected_class_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $schedule[$row['jour_semaine']][] = $row;
    }
    $stmt->close();
}
$jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
?>

<?php if ($message): ?><div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> <?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill"></i> <?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="card mb-4">
    <div class="card-header"><i class="bi bi-search"></i> Sélectionner une classe</div>
    <div class="card-body">
        <form action="pages/gestion_emplois_du_temps.php" method="GET" class="row align-items-center">
            <div class="col-md-8">
                <label for="classe_id" class="form-label">Voir l'emploi du temps de la classe :</label>
                <select class="form-select" id="classe_id" name="classe_id" onchange="this.form.submit()">
                    <option value="0">-- Choisir une classe --</option>
                    <?php foreach ($classes_data as $classe): ?>
                        <option value="<?php echo $classe['id']; ?>" <?php echo ($selected_class_id == $classe['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($classe['nom'] . ' (' . $classe['niveau'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 align-self-end">
                <noscript><button type="submit" class="btn btn-primary w-100">Afficher</button></noscript>
            </div>
        </form>
    </div>
</div>

<?php if ($selected_class_id > 0): ?>
    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-plus-circle-fill"></i> Ajouter un cours à l'emploi du temps</div>
        <div class="card-body">
            <form action="pages/gestion_emplois_du_temps.php?classe_id=<?php echo $selected_class_id; ?>" method="POST">
                <input type="hidden" name="classe_id" value="<?php echo $selected_class_id; ?>">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="jour_semaine" class="form-label">Jour</label>
                        <select name="jour_semaine" class="form-select" required>
                            <?php foreach($jours as $jour): ?><option value="<?php echo $jour; ?>"><?php echo $jour; ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="heure_debut" class="form-label">Heure de début</label>
                        <input type="time" name="heure_debut" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label for="heure_fin" class="form-label">Heure de fin</label>
                        <input type="time" name="heure_fin" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label for="matiere_id" class="form-label">Matière</label>
                        <select name="matiere_id" class="form-select" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach ($matieres_data as $matiere): ?><option value="<?php echo $matiere['id']; ?>"><?php echo htmlspecialchars($matiere['nom']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="enseignant_id" class="form-label">Enseignant</label>
                        <select name="enseignant_id" class="form-select" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach ($enseignants_data as $enseignant): ?><option value="<?php echo $enseignant['id']; ?>"><?php echo htmlspecialchars($enseignant['prenom'] . ' ' . $enseignant['nom']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="submit" name="add_schedule" class="btn btn-primary">Ajouter au planning</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><i class="bi bi-calendar-week-fill"></i> Emploi du temps de la classe</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped text-center">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 120px;">Heure</th>
                            <?php foreach ($jours as $jour): ?>
                                <th><?php echo $jour; ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Générer les créneaux horaires de 8h à 18h par tranche de 30 minutes
                        $start_time = strtotime('08:00');
                        $end_time = strtotime('18:00');
                        $time_interval = 30 * 60; // 30 minutes in seconds

                        $schedule_by_time_and_day = [];
                        foreach ($schedule as $day => $courses) {
                            foreach ($courses as $course) {
                                $schedule_by_time_and_day[$day][$course['heure_debut']] = $course;
                            }
                        }

                        for ($time = $start_time; $time < $end_time; $time += $time_interval) {
                            $current_time_str = date('H:i:s', $time);
                            $current_display_time = date('H:i', $time);
                            echo "<tr>";
                            echo "<td class='fw-bold'>{$current_display_time}</td>";

                            foreach ($jours as $jour) {
                                echo "<td>";
                                if (isset($schedule_by_time_and_day[$jour][$current_time_str])) {
                                    $cours = $schedule_by_time_and_day[$jour][$current_time_str];
                                    echo "<div class='schedule-item bg-light p-1 rounded border mb-1'>";
                                    echo "<div class='fw-bold'>" . htmlspecialchars($cours['matiere']) . "</div>";
                                    echo "<div class='small'>" . date('H:i', strtotime($cours['heure_debut'])) . " - " . date('H:i', strtotime($cours['heure_fin'])) . "</div>";
                                    echo "<div class='small'>" . htmlspecialchars($cours['prof_prenom'] . ' ' . $cours['prof_nom']) . "</div>";
                                    echo "<form action='pages/gestion_emplois_du_temps.php' method='POST' onsubmit='return confirm(\"Supprimer ce cours ?\");' class='d-inline'>";
                                    echo "<input type='hidden' name='schedule_id' value='{$cours['id']}'>";
                                    echo "<input type='hidden' name='classe_id' value='{$selected_class_id}'>";
                                    echo "<button type='submit' name='delete_schedule' class='btn btn-sm btn-outline-danger p-0 px-1 float-end'><i class='bi bi-x'></i></button>";
                                    echo "</form>";
                                    echo "</div>";
                                } else {
                                    echo "&nbsp;";
                                }
                                echo "</td>";
                            }
                            echo "</tr>";
                        }
                        if (empty($schedule)) {
                           echo "<tr><td colspan='" . (count($jours) + 1) . "' class='text-center text-muted p-5'>Aucun cours planifié pour cette classe.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
include '../includes/footer.php';
?>