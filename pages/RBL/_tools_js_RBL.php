<?php
// Skrip toolbar RBL: Export (Excel di Summary, PDF di Detail Area) + notifikasi anomali.
$exportType = $exportType ?? 'area';
?>
<script>
(function () {
  var anomali  = <?= json_encode(url('api/rbl/anomali')) ?>;
  var tipe     = <?= json_encode($exportType) ?>;
  var exportUrl = <?= json_encode(url('api/rbl/export')) ?>;

  /* ---------- Export ---------- */
  var exportBtn = document.getElementById('rblExport');
  if (exportBtn) {
    exportBtn.addEventListener('click', function () {
      if (tipe === 'summary') {
        var p = new URLSearchParams(window.location.search);
        p.set('type', 'summary');
        window.location.href = exportUrl + '?' + p.toString();
        return;
      }
      window.print();
    });
  }

  /* ---------- Notifikasi anomali ---------- */
  (function () {
    var bell     = document.getElementById('notifBell');
    var dropdown = document.getElementById('notifDropdown');
    var content  = document.getElementById('notifContent');
    var count    = document.getElementById('notifCount');
    var meta     = document.getElementById('notifMeta');

    if (!bell || !dropdown || !content || !count) return;

    var sudahDimuat = false;
    var sedangMemuat = false;

    function el(tag, cls, text) {
      var node = document.createElement(tag);
      if (cls) node.className = cls;
      if (text !== undefined && text !== null) node.textContent = String(text);
      return node;
    }

    function detailIssue(r) {
      var box = el('div', 'notif-issue-body');
      var title = el('strong');
      var jenis = r.anomaly_type || '';

      if (jenis === 'OVERLAP' && r.anomaly_code === 'A23'
          && (r.right_value === null || r.right_value === '')) {
        title.textContent = 'Missing Milestone';
        box.appendChild(title);
        box.appendChild(el('p', '', (r.right_label || 'Milestone') + ' has not been submitted'));
        box.appendChild(el('p', 'notif-action', 'Action Required: Input Final Plan Submit AR'));
        return box;
      }

      if (jenis === 'OVERLAP') {
        title.textContent = 'Milestone Sequence Anomaly';
        box.appendChild(title);
        box.appendChild(el('p', '',
          (r.left_label || '') + ': ' + (r.left_value || '–') +
          ' > ' + (r.right_label || '') + ': ' + (r.right_value || '–')));
        box.appendChild(el('p', 'notif-action', 'Action Required: Revise Date'));
        return box;
      }

      if (jenis === 'PROGRESS') {
        title.textContent = 'Progress Incomplete';
        box.appendChild(title);
        box.appendChild(el('p', '', (r.status_label || '') + ' — ' + (r.detail_type || '')));
        var aksi = el('p', 'notif-action', 'Action Required:');
        var ul = el('ul');
        ul.appendChild(el('li', '', 'Verify Quantity Progress'));
        ul.appendChild(el('li', '', 'Verify Actual Start and Finish Date LM/Feeder'));
        aksi.appendChild(ul);
        box.appendChild(aksi);
        return box;
      }

      if (jenis === 'OVERDUE') {
        title.textContent = 'Overdue';
        box.appendChild(title);
        box.appendChild(el('p', '', (r.plan_label || 'Plan') + ': ' + (r.plan_date || '–')));
        box.appendChild(el('p', 'notif-action', 'Action Required: Schedule Update Required.'));
        return box;
      }

      return box;
    }

    function render(data) {
      content.innerHTML = '';

      var rows = [].concat(
        data.overlap_anomaly || [],
        data.progress_anomaly || [],
        data.overdue_anomaly || []
      );

      var total = (data.meta && data.meta.total_anomali) ? data.meta.total_anomali : 0;
      count.textContent = total;
      bell.setAttribute('aria-label', 'Anomaly notifications, ' + total + ' items');
      if (meta) meta.textContent = total + ' cluster';

      if (!rows.length) {
        content.appendChild(el('div', 'notif-item', 'No anomalies.'));
        return;
      }

      var grouped = {};
      rows.forEach(function (r) {
        var vendor = r.contractor_activation || '(NO CONTRACTOR)';
        var cluster = r.cluster_id || '(NO CLUSTER)';
        if (!grouped[vendor]) grouped[vendor] = {};
        if (!grouped[vendor][cluster]) {
          grouped[vendor][cluster] = {
            label: (r.cluster_name || 'No name') + ' - ' + cluster,
            rows: []
          };
        }
        grouped[vendor][cluster].rows.push(r);
      });

      function grup(headClass, judul, jumlah, isi) {
        var wrap = el('div', 'notif-group');
        var head = el('button', 'notif-item ' + headClass);
        head.type = 'button';
        head.setAttribute('aria-expanded', 'false');
        var arrow = el('span', 'arrow', '▸');
        head.appendChild(arrow);
        head.appendChild(el('span', 'notif-group-label', judul));
        head.appendChild(el('span', 'badge', jumlah));
        wrap.appendChild(head);

        var body = el('div', 'notif-group-body');
        body.hidden = true;
        wrap.appendChild(body);
        isi(body);

        head.addEventListener('click', function () {
          var buka = body.hidden;
          body.hidden = !buka;
          head.setAttribute('aria-expanded', buka ? 'true' : 'false');
          arrow.textContent = buka ? '▾' : '▸';
        });

        return wrap;
      }

      Object.keys(grouped).sort().forEach(function (vendor) {
        var clusters = grouped[vendor];
        content.appendChild(grup('contractor', vendor, Object.keys(clusters).length, function (boxVendor) {
          Object.keys(clusters).sort().forEach(function (clusterKey) {
            var cluster = clusters[clusterKey];
            boxVendor.appendChild(grup('sub-item', cluster.label, cluster.rows.length, function (boxCluster) {
              cluster.rows.forEach(function (r) {
                var issue = el('div', 'notif-item issue-item');
                issue.appendChild(detailIssue(r));
                boxCluster.appendChild(issue);
              });
            }));
          });
        }));
      });
    }

    function muat() {
      if (sudahDimuat || sedangMemuat) return;
      sedangMemuat = true;
      if (meta) meta.textContent = 'Loading…';

      fetch(anomali, { headers: { 'X-Requested-With': 'fetch' } })
        .then(function (res) {
          if (!res.ok) throw new Error('HTTP ' + res.status);
          return res.json();
        })
        .then(function (json) {
          if (json.error) throw new Error(json.error);
          render(json);
          sudahDimuat = true;
        })
        .catch(function (err) {
          console.error(err);
          content.innerHTML = '';
          content.appendChild(el('div', 'notif-item', 'Failed to load anomaly data.'));
          if (meta) meta.textContent = '';
        })
        .finally(function () {
          sedangMemuat = false;
        });
    }

    function tutup() {
      dropdown.hidden = true;
      bell.setAttribute('aria-expanded', 'false');
    }

    bell.addEventListener('click', function (event) {
      event.preventDefault();
      event.stopPropagation();
      var buka = dropdown.hidden;
      dropdown.hidden = !buka;
      bell.setAttribute('aria-expanded', buka ? 'true' : 'false');
      if (buka) muat();
    });

    dropdown.addEventListener('click', function (event) {
      event.stopPropagation();
    });

    document.addEventListener('click', function (event) {
      if (!bell.contains(event.target) && !dropdown.contains(event.target)) {
        tutup();
      }
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && !dropdown.hidden) {
        tutup();
        bell.focus();
      }
    });

    // Badge jumlah langsung terhitung tanpa perlu membuka lonceng.
    muat();
  })();
})();
</script>
