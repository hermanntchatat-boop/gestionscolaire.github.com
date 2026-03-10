<?php
$page_title = 'Tableau de Bord';
include 'includes/header.php';
require_once 'includes/db.php';

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
?>

<div class="row">
    <div class="col-12">
        <div class="alert alert-info" role="alert">
            <i class="bi bi-info-circle-fill"></i> Bienvenue sur le nouveau tableau de bord. Utilisez le menu de navigation ci-dessus pour accéder aux différentes sections.
        </div>
    </div>
</div>

<?php
// Section spécifique au rôle de l'utilisateur
switch ($user_role) {
    case 'administrateur':
        // Fetch data for admin
        $stmt_users = $conn->query("SELECT COUNT(*) as total FROM utilisateurs");
        $total_users = $stmt_users->fetch_assoc()['total'];
        $stmt_users->close();

        $stmt_classes = $conn->query("SELECT COUNT(*) as total FROM classes");
        $total_classes = $stmt_classes->fetch_assoc()['total'];
        $stmt_classes->close();
        
        $stmt_matieres = $conn->query("SELECT COUNT(*) as total FROM matieres");
        $total_matieres = $stmt_matieres->fetch_assoc()['total'];
        $stmt_matieres->close();

        $stmt_attendance_rate = $conn->query("SELECT (SELECT COUNT(*) FROM presences WHERE statut = 'Présent') AS present_count, (SELECT COUNT(*) FROM presences) AS total_count");
        $attendance_data = $stmt_attendance_rate->fetch_assoc();
        $attendance_rate = ($attendance_data['total_count'] > 0) ? round(($attendance_data['present_count'] / $attendance_data['total_count']) * 100, 2) : 0;
        $stmt_attendance_rate->close();
        ?>
        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 text-center text-white bg-primary">
                    <div class="card-body">
                        <i class="bi bi-people-fill fs-1"></i>
                        <h5 class="card-title mt-2">Utilisateurs</h5>
                        <p class="card-text fs-4 fw-bold"><?php echo $total_users; ?></p>
                        <a href="pages/gestion_utilisateurs.php" class="stretched-link"></a>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 text-center text-white bg-success">
                    <div class="card-body">
                        <i class="bi bi-door-open-fill fs-1"></i>
                        <h5 class="card-title mt-2">Classes</h5>
                        <p class="card-text fs-4 fw-bold"><?php echo $total_classes; ?></p>
                        <a href="pages/gestion_classes.php" class="stretched-link"></a>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 text-center text-white bg-warning">
                    <div class="card-body text-dark">
                        <i class="bi bi-book-fill fs-1"></i>
                        <h5 class="card-title mt-2">Matières</h5>
                        <p class="card-text fs-4 fw-bold"><?php echo $total_matieres; ?></p>
                        <a href="pages/gestion_matieres.php" class="stretched-link"></a>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="card h-100 text-center text-white bg-info">
                    <div class="card-body">
                        <i class="bi bi-person-check-fill fs-1"></i>
                        <h5 class="card-title mt-2">Taux de Présence</h5>
                        <p class="card-text fs-4 fw-bold"><?php echo $attendance_rate; ?>%</p>
                        <a href="pages/suivi_absences.php" class="stretched-link"></a>
                    </div>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'enseignant':
        ?>
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white"><i class="bi bi-check-circle-fill"></i> Actions Rapides</div>
                    <div class="card-body text-center">
                        <a href="pages/faire_appel.php" class="btn btn-primary btn-lg"><i class="bi bi-list-check"></i> Faire l'appel du jour</a>
                        <a href="pages/gestion_cours_supplementaires.php" class="btn btn-outline-secondary btn-lg mt-2"><i class="bi bi-plus-circle"></i> Gérer cours supplémentaires</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header bg-success text-white"><i class="bi bi-person-video3"></i> Mes Classes</div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush">
                            <?php
                            $stmt_classes_taught = $conn->prepare("SELECT c.nom, c.niveau FROM enseignants_classes ec JOIN classes c ON ec.classe_id = c.id WHERE ec.enseignant_id = ? ORDER BY c.niveau, c.nom");
                            $stmt_classes_taught->bind_param("i", $user_id);
                            $stmt_classes_taught->execute();
                            $result = $stmt_classes_taught->get_result();
                            if ($result->num_rows > 0) {
                                while($row = $result->fetch_assoc()) {
                                    echo '<li class="list-group-item">' . htmlspecialchars($row['nom'] . ' (' . $row['niveau'] . ')') . '</li>';
                                }
                            } else {
                                echo '<li class="list-group-item">Vous n\'êtes assigné à aucune classe.</li>';
                            }
                            $stmt_classes_taught->close();
                            ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'eleve':
        $stmt_my_class = $conn->prepare("SELECT c.nom, c.niveau FROM inscriptions i JOIN classes c ON i.classe_id = c.id WHERE i.eleve_id = ? ORDER BY i.annee_scolaire DESC LIMIT 1");
        $stmt_my_class->bind_param("i", $user_id);
        $stmt_my_class->execute();
        $my_class = $stmt_my_class->get_result()->fetch_assoc();
        $stmt_my_class->close();
        
        $stmt_my_absences = $conn->prepare("SELECT COUNT(*) as total FROM (SELECT p.id FROM presences p WHERE p.eleve_id = ? AND p.statut != 'Présent' UNION ALL SELECT ps.id FROM presences_supplementaires ps WHERE ps.eleve_id = ? AND ps.statut != 'Présent') AS all_absences");
        $stmt_my_absences->bind_param("ii", $user_id, $user_id);
        $stmt_my_absences->execute();
        $total_my_absences = $stmt_my_absences->get_result()->fetch_assoc()['total'];
        $stmt_my_absences->close();
        ?>
         <div class="row g-4">
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 text-center">
                    <div class="card-body">
                         <i class="bi bi-door-open-fill fs-1 text-primary"></i>
                        <h5 class="card-title mt-2">Ma Classe</h5>
                        <p class="card-text fs-4 fw-bold"><?php echo $my_class ? htmlspecialchars($my_class['nom'] . ' - ' . $my_class['niveau']) : 'Non inscris'; ?></p>
                    </div>
                </div>
            </div>
             <div class="col-md-6 col-lg-4">
                <div class="card h-100 text-center text-white <?php echo $total_my_absences > 0 ? 'bg-danger' : 'bg-success'; ?>">
                    <div class="card-body">
                         <i class="bi bi-calendar-x-fill fs-1"></i>
                        <h5 class="card-title mt-2">Absences & Retards</h5>
                        <p class="card-text fs-4 fw-bold"><?php echo $total_my_absences; ?></p>
                        <a href="pages/mes_absences.php" class="stretched-link"></a>
                    </div>
                </div>
            </div>
             <div class="col-md-6 col-lg-4">
                <div class="card h-100 text-center">
                    <div class="card-body">
                         <i class="bi bi-calendar3 fs-1 text-info"></i>
                        <h5 class="card-title mt-2">Emploi du temps</h5>
                        <p class="card-text text-muted">Consultez vos prochains cours</p>
                        <a href="pages/mon_emploi_du_temps.php" class="stretched-link"></a>
                    </div>
                </div>
            </div>
        </div>
        <?php
        break;

    case 'parent':
        ?>
        <div class="row">
            <div class="col-12">
                 <div class="card">
                    <div class="card-header"><i class="bi bi-person-rolodex"></i> Suivi de mes enfants</div>
                     <div class="card-body">
                        <?php
                        $stmt_children = $conn->prepare("SELECT u.id, u.nom, u.prenom FROM parents_eleves pe JOIN utilisateurs u ON pe.eleve_id = u.id WHERE pe.parent_id = ?");
                        $stmt_children->bind_param("i", $user_id);
                        $stmt_children->execute();
                        $result_children = $stmt_children->get_result();

                        if ($result_children->num_rows > 0) {
                            while ($child = $result_children->fetch_assoc()) {
                                $stmt_child_absences = $conn->prepare("SELECT COUNT(*) as total FROM (SELECT p.id FROM presences p WHERE p.eleve_id = ? AND p.statut != 'Présent' UNION ALL SELECT ps.id FROM presences_supplementaires ps WHERE ps.eleve_id = ? AND ps.statut != 'Présent') AS all_absences");
                                $stmt_child_absences->bind_param("ii", $child['id'], $child['id']);
                                $stmt_child_absences->execute();
                                $total_child_absences = $stmt_child_absences->get_result()->fetch_assoc()['total'];
                                $stmt_child_absences->close();
                                ?>
                                <div class="d-flex justify-content-between align-items-center p-3 mb-2 bg-light rounded">
                                    <div>
                                        <h5 class="mb-0"><?php echo htmlspecialchars($child['prenom'] . ' ' . $child['nom']); ?></h5>
                                    </div>
                                    <div>
                                        <span class="badge rounded-pill <?php echo $total_child_absences > 0 ? 'bg-danger' : 'bg-success'; ?>">
                                            <?php echo $total_child_absences; ?> Absences/Retards
                                        </span>
                                        <a href="pages/absences_enfants.php?child_id=<?php echo $child['id']; ?>" class="btn btn-sm btn-outline-primary ms-2">Voir détails</a>
                                    </div>
                                </div>
                                <?php
                            }
                        } else {
                            echo '<p>Aucun enfant n\'est actuellement lié à votre compte.</p>';
                        }
                        $stmt_children->close();
                        ?>
                     </div>
                 </div>
            </div>
        </div>
        <?php
        break;
}

include 'includes/footer.php';
$conn->close();
?>
