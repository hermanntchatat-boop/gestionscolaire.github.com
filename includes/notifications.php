<?php
// Fichier: includes/notifications.php

/**
 * Déclenche et enregistre une notification dans la base de données.
 * Dans une application réelle, cette fonction contiendrait également la logique
 * pour appeler des services externes (API d'email, SMS, etc.).
 *
 * @param mysqli $conn L'objet de connexion à la base de données.
 * @param int $eleve_id L'ID de l'élève concerné par l'événement.
 * @param string $statut Le statut de l'élève (ex: 'Absent', 'Retard').
 * @param array $cours_details Les détails du cours.
 */
function trigger_notification_for_student_status(mysqli $conn, int $eleve_id, string $statut, array $cours_details): void {
    
    // 1. Trouver le ou les parents de l'élève
    $stmt_parents = $conn->prepare("SELECT parent_id FROM parents_eleves WHERE eleve_id = ?");
    $stmt_parents->bind_param("i", $eleve_id);
    $stmt_parents->execute();
    $result_parents = $stmt_parents->get_result();
    
    $parent_ids = [];
    while ($row = $result_parents->fetch_assoc()) {
        $parent_ids[] = $row['parent_id'];
    }
    $stmt_parents->close();

    if (empty($parent_ids)) {
        return; // Pas de parent à notifier
    }

    // 2. Récupérer les informations sur l'élève
    $stmt_eleve = $conn->prepare("SELECT nom, prenom FROM utilisateurs WHERE id = ?");
    $stmt_eleve->bind_param("i", $eleve_id);
    $stmt_eleve->execute();
    $eleve = $stmt_eleve->get_result()->fetch_assoc();
    $stmt_eleve->close();

    // 3. Construire le message
    $message = sprintf(
        "Bonjour, votre enfant %s %s a été marqué comme '%s' au cours de %s le %s à %s.",
        $eleve['prenom'],
        $eleve['nom'],
        $statut,
        $cours_details['matiere_nom'],
        date('d/m/Y', strtotime($cours_details['date_cours'])),
        date('H:i', strtotime($cours_details['heure_debut']))
    );

    // 4. Insérer la notification dans la DB pour chaque parent
    $stmt_insert = $conn->prepare("INSERT INTO notifications (recipient_id, message, type, status) VALUES (?, ?, 'email', 'pending')");
    foreach ($parent_ids as $parent_id) {
        $stmt_insert->bind_param("is", $parent_id, $message);
        $stmt_insert->execute(); // Dans un cas réel, vérifier les erreurs ici
    }
    $stmt_insert->close();
}
