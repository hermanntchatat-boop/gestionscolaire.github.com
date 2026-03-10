<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BASE_URL', '/EDUC.CM/');

$public_pages = ['login.php', 'creer_hash.php'];
$current_page = basename($_SERVER['PHP_SELF']);

if (!isset($_SESSION['user_id']) && !in_array($current_page, $public_pages)) {
    header("Location: " . BASE_URL . "login.php");
    exit;
}

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $user_prenom = $_SESSION['user_prenom'];
    $user_nom = $_SESSION['user_nom'];
    $user_role = $_SESSION['user_role'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo BASE_URL; ?>">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'Tableau de Bord'; ?> - EDUC.CM </title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="css/main.css">
</head>
<body class="bg-light">

<?php if (isset($user_id)): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php"><i class="bi bi-journal-bookmark-fill"></i> EDUC.CM </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link active" aria-current="page" href="dashboard.php"><i class="bi bi-house-door-fill"></i> Tableau de Bord</a>
                </li>
                
                <?php if ($user_role === 'administrateur'): ?>
                    <li class="nav-item"><a class="nav-link" href="pages/gestion_utilisateurs.php"><i class="bi bi-people-fill"></i> Utilisateurs</a></li>
                    <li class="nav-item"><a class="nav-link" href="pages/gestion_classes.php"><i class="bi bi-door-open-fill"></i> Classes</a></li>
                    <li class="nav-item"><a class="nav-link" href="pages/gestion_matieres.php"><i class="bi bi-book-fill"></i> Matières</a></li>
                    <li class="nav-item"><a class="nav-link" href="pages/gestion_emplois_du_temps.php"><i class="bi bi-calendar-week-fill"></i> Emplois du temps</a></li>
                    <li class="nav-item"><a class="nav-link" href="pages/suivi_absences.php"><i class="bi bi-person-check-fill"></i> Suivi Absences</a></li>
                <?php endif; ?>

                <?php if ($user_role === 'enseignant'): ?>
                    <li class="nav-item"><a class="nav-link" href="pages/faire_appel.php"><i class="bi bi-check-circle-fill"></i> Faire l'appel</a></li>
                    <li class="nav-item"><a class="nav-link" href="pages/gestion_cours_supplementaires.php"><i class="bi bi-plus-circle-fill"></i> Cours Supplémentaires</a></li>
                    <li class="nav-item"><a class="nav-link" href="pages/suivi_absences.php"><i class="bi bi-person-check-fill"></i> Suivi Absences</a></li>
                <?php endif; ?>

                <?php if ($user_role === 'eleve'): ?>
                    <li class="nav-item"><a class="nav-link" href="pages/mes_absences.php"><i class="bi bi-calendar-x-fill"></i> Mes Absences</a></li>
                    <li class="nav-item"><a class="nav-link" href="pages/mon_emploi_du_temps.php"><i class="bi bi-calendar3"></i> Mon Emploi du temps</a></li>
                <?php endif; ?>

                <?php if ($user_role === 'parent'): ?>
                    <li class="nav-item"><a class="nav-link" href="pages/absences_enfants.php"><i class="bi bi-person-rolodex"></i> Absences de mes enfants</a></li>
                <?php endif; ?>
            </ul>
            <span class="navbar-text me-3">
                Bienvenue, <?php echo htmlspecialchars($user_prenom); ?>
            </span>
            <a href="logout.php" class="btn btn-outline-light"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
        </div>
    </div>
</nav>
<?php endif; ?>

<main class="container-fluid mt-4">
    <div class="p-3 mb-4 bg-white rounded-3 shadow-sm">
        <div class="d-flex justify-content-between align-items-center">
             <h1 class="display-6"><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'Tableau de Bord'; ?></h1>
             <?php if (isset($user_id)): ?>
                <div class="text-end">
                    <p class="mb-0"><strong><?php echo htmlspecialchars($user_prenom . ' ' . $user_nom); ?></strong></p>
                    <p class="mb-0 text-muted"><?php echo htmlspecialchars(ucfirst($user_role)); ?></p>
                </div>
            <?php endif; ?>
        </div>
       
    </div>

    <!-- Le contenu de la page spécifique commence ici -->
    <div class="card">
        <div class="card-body">

