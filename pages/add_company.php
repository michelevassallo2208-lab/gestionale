<?php
session_start();

require_once '../function.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$db = connectDB();

$stmt = $db->prepare('SELECT role FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$userRole = $stmt->fetchColumn();

if ($userRole !== 'admin') {
    $_SESSION['error'] = 'Non hai i permessi necessari per aggiungere nuove aziende.';
    header('Location: dashboard.php');
    exit;
}

$companyName = isset($_POST['company_name']) ? trim($_POST['company_name']) : '';
$customColor = isset($_POST['company_color']) ? strtoupper(trim($_POST['company_color'])) : '';

if ($companyName === '') {
    $_SESSION['error'] = 'Il nome dell\'azienda è obbligatorio.';
    header('Location: dashboard.php');
    exit;
}

if ($customColor !== '' && !preg_match('/^#[0-9A-F]{6}$/i', $customColor)) {
    $_SESSION['error'] = 'Il colore selezionato non è valido.';
    header('Location: dashboard.php');
    exit;
}

try {
    ensureCompanyColorsTable($db);

    $db->beginTransaction();
    $insert = $db->prepare('INSERT INTO companies (name) VALUES (?)');
    $insert->execute([$companyName]);
    $companyId = (int)$db->lastInsertId();

    $preferred = $customColor !== '' ? $customColor : getPreferredColorForCompany($companyName);
    $colorToAssign = getNextAvailableCompanyColor($db, $preferred);

    $colorStmt = $db->prepare('INSERT INTO company_colors (company_id, color) VALUES (?, ?)');
    $colorStmt->execute([$companyId, strtoupper($colorToAssign)]);

    $assignStmt = $db->prepare('INSERT INTO user_companies (user_id, company_id) VALUES (?, ?)');
    $assignStmt->execute([$_SESSION['user_id'], $companyId]);

    $db->commit();

    $_SESSION['selected_company_id'] = (string)$companyId;
    $_SESSION['success'] = "Azienda \"{$companyName}\" aggiunta con successo.";

    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    logActivity($_SESSION['user_id'], 'creazione', "Creata nuova azienda {$companyName} (ID {$companyId}).", $ipAddress, $userAgent);
} catch (PDOException $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }

    error_log('Errore creazione azienda: ' . $e->getMessage());

    if ((int)$e->getCode() === 23000) {
        $_SESSION['error'] = 'Esiste già un\'azienda con questo nome.';
    } else {
        $_SESSION['error'] = 'Si è verificato un errore durante la creazione dell\'azienda.';
    }
}

header('Location: dashboard.php');
exit;
