<?php
// header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Aggiorna il timestamp dell'ultima attività
$_SESSION['last_activity'] = time();

// Controlla se l'utente è autenticato
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

// Connessione al DB
require_once '../function.php';
$db = connectDB();

// Recupera il ruolo dell'utente
$stmt = $db->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$user_role = $user['role'] ?? '';

// Recupera le aziende abilitate all'utente
$userId = $_SESSION['user_id'];
$stmt = $db->prepare("
    SELECT c.id, c.name, cc.color
    FROM companies c
    INNER JOIN user_companies uc ON c.id = uc.company_id
    LEFT JOIN company_colors cc ON c.id = cc.company_id
    WHERE uc.user_id = ?
    ORDER BY c.name
");
$stmt->execute([$userId]);
$userCompanies = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($userCompanies as &$companyRef) {
    $companyRef['color'] = ensureCompanyColor($db, (int)$companyRef['id'], $companyRef['name'], $companyRef['color'] ?? null);
}
unset($companyRef);

// Determina la selezione corrente dell'azienda
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['company_id'])) {
    $selected_company_id = $_GET['company_id'];
    $_SESSION['selected_company_id'] = $selected_company_id;
} elseif (isset($_SESSION['selected_company_id'])) {
    $selected_company_id = $_SESSION['selected_company_id'];
} else {
    $selected_company_id = 'all';
}

// Mappa l'ID dell'azienda alle classi di colore di Bootstrap
$activeCompanyColor = getCompanyColorById($db, $selected_company_id);
$nextCompanyColor = getNextAvailableCompanyColor($db);
?>

<nav class="navbar navbar-expand-lg app-navbar fixed-top" style="--company-accent: <?= htmlspecialchars($activeCompanyColor) ?>;">
  <div class="container-fluid">
    <!-- Toggler (mobile) -->
    <button class="btn btn-outline-light d-lg-none me-2 icon-button" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar"
            aria-controls="offcanvasSidebar" aria-label="Apri Navigazione Laterale">
      <i class="fas fa-bars"></i>
    </button>

    <!-- Brand -->
    <a class="navbar-brand" href="../pages/dashboard.php">
      <span class="brand-highlight">Gestionale</span> Magazzino
      <small class="fw-bold beta-badge">Beta</small>
    </a>

    <!-- Toggler link -->
    <button class="navbar-toggler" type="button"
            data-bs-toggle="collapse" data-bs-target="#navbarNav"
            aria-controls="navbarNav" aria-expanded="false"
            aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    
    <!-- Nav links -->
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
        <?php if (in_array($user_role, ['admin','editor'])): ?>
          <li class="nav-item">
            <a class="nav-link" href="../pages/products.php">Inserisci Prodotto</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="../pages/categories.php">Categorie</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#" data-bs-toggle="modal"
               data-bs-target="#assignBarcodeModal">Assegna Codici</a>
          </li>
        <?php endif; ?>
        <?php if ($user_role === 'admin'): ?>
          <li class="nav-item"><a class="nav-link" href="../pages/gestione_utenze.php">Utenze</a></li>
        <?php endif; ?>
        <?php if (in_array($user_role, ['admin','editor'])): ?>
          <li class="nav-item"><a class="nav-link" href="../pages/carico_scarico.php">Carico/Scarico</a></li>
        <?php endif; ?>
        <?php if ($user_role === 'admin'): ?>
          <li class="nav-item"><a class="nav-link" href="../pages/logs.php">Log</a></li>
        <?php endif; ?>
        <?php if (in_array($user_role, ['admin','editor'])): ?>
          <li class="nav-item"><a class="nav-link" href="#"
              data-bs-toggle="modal" data-bs-target="#insertSupplierModal">Fornitori</a></li>
          <li class="nav-item"><a class="nav-link" href="../pages/trash.php">Distruzione</a></li>
        <?php endif; ?>
        <?php if ($user_role === 'admin'): ?>
          <li class="nav-item">
            <a class="nav-link nav-link-pill" href="#" data-bs-toggle="modal" data-bs-target="#addCompanyModal">
              <i class="fas fa-building me-1"></i> Aggiungi Azienda
            </a>
          </li>
        <?php endif; ?>
      </ul>

      <!-- Selezione Azienda -->
      <?php if ($user_role === 'admin' || $user_role === 'editor' ||
               ($user_role === 'read' && count($userCompanies) > 1)): ?>
      <form method="GET" action="../pages/dashboard.php"
            class="d-flex align-items-center ms-lg-3 company-switcher">
        <label for="company_select" class="me-2">Azienda</label>
        <span class="company-chip" id="companyColorChip" style="--chip-color: <?= htmlspecialchars($activeCompanyColor) ?>;"></span>
        <select name="company_id" id="company_select"
                class="form-select select-company"
                onchange="this.form.submit()">
          <?php if ($user_role === 'admin'): ?>
            <option value="all" <?= $selected_company_id==='all'?'selected':''; ?>>Generale</option>
          <?php endif; ?>
          <?php foreach ($userCompanies as $c): ?>
            <option value="<?= $c['id'] ?>" data-color="<?= htmlspecialchars($c['color']) ?>"
              <?= $selected_company_id==$c['id']?'selected':''; ?>>
              <?= htmlspecialchars($c['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <noscript>
          <button type="submit" class="btn btn-outline-light ms-2">Vai</button>
        </noscript>
      </form>
      <?php endif; ?>

      <!-- Logout -->
      <a class="btn btn-outline-light ms-lg-3 d-flex align-items-center icon-button"
         href="../logout.php" data-bs-toggle="tooltip"
         title="Esci dalla tua sessione">
        <i class="fas fa-sign-out-alt me-1"></i>Logout
      </a>
    </div>
  </div>
</nav>

<?php
include '../pages/modals/insert_supplier_modal.php';
?>

<?php if ($user_role === 'admin'): ?>
  <?php include '../templates/modals/add_company_modal.php'; ?>
<?php endif; ?>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    const select = document.getElementById('company_select');
    const chip = document.getElementById('companyColorChip');
    if (select && chip) {
      const updateChip = () => {
        const option = select.selectedOptions[0];
        if (option && option.dataset.color) {
          chip.style.setProperty('--chip-color', option.dataset.color);
        } else {
          chip.style.setProperty('--chip-color', '<?= htmlspecialchars($activeCompanyColor) ?>');
        }
      };
      select.addEventListener('change', updateChip);
      updateChip();
    }
  });
</script>
