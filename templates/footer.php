<?php
// footer.php

// Disabilita la visualizzazione degli errori (solo in produzione)
error_reporting(0);
ini_set('display_errors', 0);

// Connessione al DB per ottenere l'azienda selezionata
require_once '../function.php';
$db = connectDB();

// Assicurati che la sessione sia avviata
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Determina la selezione corrente dell'azienda dalla sessione
$selected_company_id = $_SESSION['selected_company_id'] ?? 'all';

$footerColor = getCompanyColorById($db, $selected_company_id);
?>
<footer class="app-footer text-center" style="--footer-accent: <?= htmlspecialchars($footerColor) ?>;">
  <div class="container">
    <p class="mb-1">&copy; <strong>2025 Gestionale Magazzino</strong></p>
    <div class="footer-links small"></div>
  </div>
</footer>

<?php
// Registra eventi di login, logout e modifiche
if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

    if (basename($_SERVER['PHP_SELF']) === 'logout.php') {
        logActivity($userId, 'Logout', "L'utente ha effettuato il logout.", $ipAddress, $userAgent);
    }
    if (basename($_SERVER['PHP_SELF']) === 'login.php') {
        logActivity($userId, 'Login', "L'utente ha effettuato l'accesso.", $ipAddress, $userAgent);
    }
}
?>

<!-- Includi i modali e script -->
<?php include '../pages/modals/assignBarcodeModal.php'; ?>
<?php include '../pages/modals/stockManagementModal.php'; ?>

<!-- Script per chiudere automaticamente la sidebar Offcanvas quando si clicca su un link -->
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const offcanvasSidebar = document.getElementById('offcanvasSidebar');
    const links = offcanvasSidebar.querySelectorAll('.subcategory-link');
    links.forEach(link => {
      link.addEventListener('click', () => {
        const oc = bootstrap.Offcanvas.getInstance(offcanvasSidebar);
        if (oc) oc.hide();
      });
    });
  });
</script>

</body>
</html>
