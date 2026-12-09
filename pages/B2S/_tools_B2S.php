<?php
$exportType = $exportType ?? 'area';
$exportLabel = $exportType === 'summary' ? 'Export Excel' : 'Export PDF';
?>
<div class="b2s-tools">
  <button type="button" class="b2s-tool" id="b2sExport" title="<?= e($exportLabel) ?>" aria-label="<?= e($exportLabel) ?>">
    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
      <polyline points="7 10 12 15 17 10"></polyline>
      <line x1="12" y1="15" x2="12" y2="3"></line>
    </svg>
  </button>
  <div class="b2s-notif">
    <button type="button" class="b2s-tool" id="notifBell" aria-label="Anomaly notifications, 0 items"
            aria-expanded="false" aria-controls="notifDropdown">
      <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 8-3 8h18s-3-1-3-8"></path>
        <path d="M13.7 20a2 2 0 0 1-3.4 0"></path>
      </svg>
      <span id="notifCount" class="notif-badge">0</span>
    </button>
    <div id="notifDropdown" class="notif-dropdown" hidden>
      <div class="notif-head">
        <strong>Area anomalies</strong>
        <span id="notifMeta" class="label">Loading…</span>
      </div>
      <div id="notifContent" class="notif-content">
        <div class="notif-item">Loading anomaly data…</div>
      </div>
    </div>
  </div>
</div>