<h1>Collect by section</h1>
<p class="sub"><?= e(term_label($term)) ?> · <?= e($me['section'] ?? '') ?></p>
<?php if (!$events): ?><div class="flash info">No event is open for collection yet.</div><?php endif; ?>
<?php foreach ($events as $ev): ?>
<div class="card">
  <h2><?= e($ev['name']) ?></h2>
  <?php foreach ($ev['insts'] as $i): ?>
    <div class="row-item">
      <span><strong><?= e($i['label']) ?></strong> · <?= e(money(dbc((string)$i['amount']))) ?> each<br><small class="subtle">Deadline <?= e(fmt_date($i['due_date'])) ?><?= $i['due_date'] < date('Y-m-d') ? ' · past' : '' ?></small></span>
      <div class="right">
      <?php if ($ev['draft'] && (int)$ev['draft']['installment_id'] === (int)$i['id']): ?>
        <a class="btn small" href="<?= e(url('sheet', ['id' => $ev['draft']['id']])) ?>">Continue sheet <?= e($ev['draft']['batch_no']) ?></a>
      <?php elseif ($ev['draft']): ?>
        <span class="subtle">Finish sheet <?= e($ev['draft']['batch_no']) ?> first</span>
      <?php else: ?>
        <form method="post" action="<?= e(url('collect')) ?>"><?= csrf_field() ?><input type="hidden" name="installment" value="<?= (int)$i['id'] ?>"><button class="btn small" type="submit">Start sheet</button></form>
      <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
  <p class="hint">A sheet lists your section. Each student shows what is due up to the installment you pick, plus anything earlier they still owe.</p>
</div>
<?php endforeach; ?>
<p><a href="<?= e(url('collections')) ?>">See my submitted sheets</a></p>
