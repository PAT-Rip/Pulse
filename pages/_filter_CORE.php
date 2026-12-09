<div class="filter-bar">
  <form class="filter" method="get" action="<?= e(url($rute ?? '')) ?>">
    <label>Year
      <select name="tahun" onchange="this.form.submit()">
        <?php foreach ($tahunList as $t): ?>
          <option value="<?= e($t) ?>"<?= $t === $tahun ? ' selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Month
      <select name="bulan" onchange="this.form.submit()">
        <option value="">All months</option>
        <?php foreach ($bulanList as $b): ?>
          <option value="<?= e($b) ?>"<?= $b === $bulan ? ' selected' : '' ?>><?= e($b) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <noscript><button type="submit">Apply</button></noscript>
  </form>

  <?php if (!empty($tipe)): ?>
  <div class="cards-filter" id="cardsFilter" aria-label="Card filter">
    <span class="cards-filter-label">Cards</span>
    <details class="fgroup" id="cardsFilterGroup">
      <summary><span class="flabel" id="cardsFilterCount">All</span></summary>
      <div class="foptions">
        <label class="fopt fopt-all">
          <input type="checkbox" id="cardsFilterAll" checked>
          <span>All</span>
        </label>
        <div class="fopt-sep" aria-hidden="true"></div>
        <?php foreach ($tipe as $t):
            if (($t['nama'] ?? '') === 'Not configured') continue;
            $k = (string) ($t['kode'] ?? $t['singkatan'] ?? $t['nama']);
            $q = (array) ($t['query'] ?? []);
            if (!empty($q['region'])) $k .= '|' . (string) $q['region'];
        ?>
        <label class="fopt">
          <input type="checkbox" class="cards-filter-item" value="<?= e($k) ?>" data-card-label="<?= e($t['singkatan']) ?>" checked>
          <span><?= e($t['singkatan']) ?> — <?= e($t['nama']) ?></span>
        </label>
        <?php endforeach; ?>
      </div>
    </details>
  </div>
  <?php endif; ?>
</div>
