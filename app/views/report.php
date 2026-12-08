<div class="noprint"><a href="<?= e(url('reports')) ?>">&larr; All reports</a>
  <?php $q = array_filter(['r' => $type] + $params, static fn($v) => $v !== ''); ?>
  <a class="btn small alt" href="<?= e(url('reports', $q + ['export' => 'csv'])) ?>">Download CSV</a>
  <button class="btn small" type="button" id="printbtn">Print</button></div>
<div class="report">
  <div class="rephead">
    <div><strong><?= e(setting('org_name', 'Event Contributions Portal')) ?></strong></div>
    <h1><?= e($rep['title']) ?></h1>
    <p class="sub"><?= e($rep['sub']) ?></p>
    <p class="hint">Prepared <?= e(date('M j, Y g:i A')) ?> by <?= e($me['full_name']) ?></p>
  </div>
  <?php foreach ($rep['tables'] as $tb): ?>
    <h2><?= e($tb['title']) ?></h2>
    <div class="scroll"><table class="rep">
      <thead><tr><?php foreach ($tb['head'] as $i => $h): ?><th class="<?= in_array($i, $tb['money'], true) ? 'num' : '' ?>"><?= e($h) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php foreach ($tb['rows'] as $row): ?>
        <tr><?php foreach ($row as $i => $v): ?><td class="<?= is_array($v) ? 'num' : '' ?>"><?= report_cell($v, false) ?></td><?php endforeach; ?></tr>
      <?php endforeach; ?>
      <?php if (!$tb['rows']): ?><tr><td colspan="<?= count($tb['head']) ?>" class="subtle">Nothing to show.</td></tr><?php endif; ?>
      </tbody>
      <?php if ($tb['foot']): ?><tfoot><tr><?php foreach ($tb['foot'] as $v): ?><th class="<?= is_array($v) ? 'num' : '' ?>"><?= report_cell($v, false) ?></th><?php endforeach; ?></tr></tfoot><?php endif; ?>
    </table></div>
  <?php endforeach; ?>
  <div class="sigs"><div>Prepared by<br><br>______________________</div><div>Noted by<br><br>______________________</div></div>
</div>
<script src="<?= e(asset('report.js')) ?>"></script>
