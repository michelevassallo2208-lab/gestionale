<?php
// sidebar.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../function.php';
$db = connectDB();

// 1) Prendi tutte le categorie
$categories = $db->query("SELECT id, name FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// 2) Prendi tutte le sottocategorie
$subs = $db->query("SELECT id, name, category_id FROM subcategories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// 3) Costruisci albero iniziale
$rawTree = [];
foreach ($subs as $s) {
    $rawTree[$s['category_id']][] = $s;
}

// 4) Filtra le sottocategorie vuote (quelle senza prodotti)
$checkStmt = $db->prepare("SELECT COUNT(*) FROM products WHERE subcategory_id = ?");
$subcategoryTree = [];
foreach ($rawTree as $catId => $list) {
    foreach ($list as $sub) {
        $checkStmt->execute([ $sub['id'] ]);
        if ($checkStmt->fetchColumn() > 0) {
            $subcategoryTree[$catId][] = $sub;
        }
    }
}

// 5) Filtra le categorie senza sottocategorie rimaste
$filteredCategories = array_filter($categories, function($cat) use ($subcategoryTree) {
    return !empty($subcategoryTree[$cat['id']]);
});

// 6) Determina sottocategoria e categoria attive
$activeSub = isset($_GET['subcategory_id']) ? (int)$_GET['subcategory_id'] : null;
$activeCat = null;
if ($activeSub) {
    foreach ($subcategoryTree as $catId => $list) {
        if (in_array($activeSub, array_column($list,'id'))) {
            $activeCat = $catId;
            break;
        }
    }
}
?>

<!-- Sidebar desktop -->
<nav id="sidebarMenu" class="app-sidebar d-none d-lg-block">
  <ul>
    <?php foreach ($filteredCategories as $cat):
      $catId       = (int)$cat['id'];
      $hasSubs     = !empty($subcategoryTree[$catId]);
      $isOpen      = ($activeCat === $catId);
      $openClass   = $isOpen ? 'show' : '';
      $activeClass = $isOpen ? 'active' : '';
    ?>
      <li class="nav-item">
        <?php if ($hasSubs): ?>
          <a
            class="nav-link category-link <?= $activeClass ?>"
            data-bs-toggle="collapse"
            href="#cat-<?= $catId ?>"
            aria-expanded="<?= $isOpen ? 'true' : 'false' ?>"
          >
            <i class="fas fa-folder me-2"></i>
            <?= htmlspecialchars($cat['name']) ?>
          </a>
          <div class="collapse <?= $openClass ?>" id="cat-<?= $catId ?>">
            <ul class="subcategory-list">
              <?php foreach ($subcategoryTree[$catId] as $sub):
                $subActive = ($sub['id'] === $activeSub) ? 'active' : '';
              ?>
                <li class="nav-item">
                  <a
                    class="nav-link subcategory-link <?= $subActive ?>"
                    href="../pages/dashboard.php?subcategory_id=<?= htmlspecialchars($sub['id']) ?>"
                  >
                    <i class="fas fa-folder-open me-2"></i>
                    <?= htmlspecialchars($sub['name']) ?>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; // le categorie senza sottocategorie non appaiono ?>
      </li>
    <?php endforeach; ?>
  </ul>
</nav>

<!-- Sidebar offcanvas (mobile) -->
<nav id="offcanvasSidebar" class="offcanvas offcanvas-start app-sidebar" tabindex="-1">
  <div class="offcanvas-header">
    <h5 class="text-white">Menu</h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body p-0">
    <ul>
      <?php foreach ($filteredCategories as $cat):
        $catId       = (int)$cat['id'];
        $hasSubs     = !empty($subcategoryTree[$catId]);
        $isOpen      = ($activeCat === $catId);
        $openClass   = $isOpen ? 'show' : '';
        $activeClass = $isOpen ? 'active' : '';
      ?>
        <li class="nav-item">
          <?php if ($hasSubs): ?>
            <a
              class="nav-link category-link <?= $activeClass ?>"
              data-bs-toggle="collapse"
              href="#mobile-cat-<?= $catId ?>"
            >
              <i class="fas fa-folder me-2"></i>
              <?= htmlspecialchars($cat['name']) ?>
            </a>
            <div class="collapse <?= $openClass ?>" id="mobile-cat-<?= $catId ?>">
              <ul class="subcategory-list">
                <?php foreach ($subcategoryTree[$catId] as $sub):
                  $subActive = ($sub['id'] === $activeSub) ? 'active' : '';
                ?>
                  <li class="nav-item">
                    <a 
                      class="nav-link subcategory-link <?= $subActive ?>"
                      href="../pages/dashboard.php?subcategory_id=<?= htmlspecialchars($sub['id']) ?>"
                    >
                      <i class="fas fa-folder-open me-2"></i>
                      <?= htmlspecialchars($sub['name']) ?>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</nav>

<!-- Chiudi offcanvas al click (mobile) -->
<script>
  document.querySelectorAll('#offcanvasSidebar .nav-link').forEach(el => {
    el.addEventListener('click', () => {
      const oc = bootstrap.Offcanvas.getInstance(
        document.getElementById('offcanvasSidebar')
      );
      if (oc) oc.hide();
    });
  });
</script>
