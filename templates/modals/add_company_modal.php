<?php
if (!isset($nextCompanyColor)) {
    $nextCompanyColor = '#0B5ED7';
}
?>
<div class="modal fade" id="addCompanyModal" tabindex="-1" aria-labelledby="addCompanyModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content glass-card">
      <div class="modal-header border-0">
        <h5 class="modal-title" id="addCompanyModalLabel">
          <i class="fas fa-building me-2 text-primary"></i>Nuova azienda
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Chiudi"></button>
      </div>
      <form method="POST" action="../pages/add_company.php" class="modal-body p-4">
        <div class="mb-3">
          <label for="company_name" class="form-label">Nome azienda</label>
          <input type="text" class="form-control" name="company_name" id="company_name" placeholder="Es. San Luca" required>
        </div>
        <div class="mb-4">
          <label for="company_color" class="form-label">Colore identificativo</label>
          <div class="d-flex align-items-center gap-3">
            <input type="color" class="form-control form-control-color flex-shrink-0" name="company_color" id="company_color"
                   value="<?= htmlspecialchars($nextCompanyColor) ?>" title="Seleziona il colore aziendale">
            <div class="color-preview" id="company_color_preview" style="--preview-color: <?= htmlspecialchars($nextCompanyColor) ?>;"></div>
          </div>
          <div class="form-text">Il colore verrà usato per evidenziare la navigazione e gli elementi legati all'azienda.</div>
        </div>
        <div class="d-flex justify-content-end gap-2">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annulla</button>
          <button type="submit" class="btn btn-primary">Aggiungi azienda</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    const picker = document.getElementById('company_color');
    const preview = document.getElementById('company_color_preview');
    if (picker && preview) {
      picker.addEventListener('input', () => {
        preview.style.setProperty('--preview-color', picker.value);
      });
    }
  });
</script>
