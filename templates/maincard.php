<div class="summary-grid">
    <div class="summary-card primary">
        <div class="icon-wrap">
            <i class="fas fa-boxes"></i>
        </div>
        <div>
            <p class="metric-title">Prodotti totali</p>
            <p class="metric-value" id="totalProducts"><?= htmlspecialchars($totalProducts) ?></p>
        </div>
    </div>
    <div class="summary-card danger">
        <div class="icon-wrap">
            <i class="fas fa-times-circle"></i>
        </div>
        <div>
            <p class="metric-title">Prodotti non disponibili</p>
            <p class="metric-value" id="unavailableProducts"><?= htmlspecialchars($unavailableProducts) ?></p>
        </div>
    </div>
</div>