<?php
    require_once 'config.php';
    require_once 'includes/functions.php';
    require_patient();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: appointments.php'); exit;
    }
    $stmt = $pdo->prepare("UPDATE RENDEZ_VOUS SET statut = 'annule'
        WHERE id_rdv = :id AND id_patient = :patient
        AND statut IN ('confirme', 'arrive') AND date_heure > CURRENT_TIMESTAMP");
    $stmt->execute(['id'=>$_POST['id_rdv'] ?? '', 'patient'=>$_SESSION['user']['id_personne']]);
    flash($stmt->rowCount() ? 'Rendez-vous annulé.' : 'Rendez-vous introuvable ou non annulable.', $stmt->rowCount() ? 'success' : 'error');
    header('Location: appointments.php');
    exit;
