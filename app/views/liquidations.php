<h1>Liquidation reports</h1>
<p class="sub"><?= in_array($me['role'], LIQ_PREPARERS, true) ? 'List what was spent for each released request, with a receipt per line, then submit it for audit.' : ($me['role'] === 'auditor' ? 'Check each submitted report against its receipts. Approve it or return it with remarks.' : 'Every released request needs a liquidation report that the auditor approves.') ?></p>
<div class="tabs" role="tablist">
  <?php foreach ($tabs as $k => $label): ?>
    <a class="tab<?= $k === $tab ? ' on' : '' ?>" href="<?= e(url('liquidations', ['show' => $k])) ?>"><?= e($label) ?> <span class="count"><?= (int)($counts[$k] ?? 0) ?></span></a>
  <?php endforeach; ?>
</div>
<?php if ($legacy): ?><div class="flash info"><?= (int)$legacy ?> older liquidation(s) were recorded before the audit step existed and have no report. They are not listed here.</div><?php endif; ?>
<div class="card">
<?php if (!$rows): ?>
  <p class="subtle">Nothing here.</p>
<?php else: foreach ($rows as $x): ?>
  <div class="row-item">
    <div><a href="<?= e(url('disbursement', ['id' => $x['id']])) ?>#liquidation"><strong><?= e($x['request_no']) ?></strong></a> · <?= e($x['purpose']) ?><br>
      <small class="subtle"><?= e($x['event_name']) ?> · pay to <?= e($x['payee']) ?> · released <?= e(money(dbc((string)$x['amount']))) ?>
      <?php if ($x['n_items']): ?> · <?= (int)$x['n_items'] ?> line(s)<?php endif; ?><?php if ($x['submitted_at']): ?> · submitted <?= e(fmt_date(substr((string)$x['submitted_at'], 0, 10))) ?><?php endif; ?></small></div>
    <div class="right"><?= $x['lstatus'] ? liq_tag(['status' => $x['lstatus']]) : '<span class="tag warn">No report yet</span>' ?>
      <a class="btn small" href="<?= e(url('disbursement', ['id' => $x['id']])) ?>#liquidation"><?= $tab === 'todo' && in_array($me['role'], LIQ_PREPARERS, true) ? 'Prepare' : ($tab === 'audit' && $me['role'] === 'auditor' ? 'Audit' : 'Open') ?></a></div>
  </div>
<?php endforeach; endif; ?>
</div>
