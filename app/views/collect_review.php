<h1>Review sheet <?= e($b['batch_no']) ?></h1>
<p class="sub"><?= e($b['event_name']) ?> · <?= e($b['inst_label']) ?> · <?= e($b['section']) ?></p>
<?php if ($err): ?><div class="flash error" role="alert"><?= e($err) ?></div><?php endif; ?>
<?php foreach ($rows as $r): if ($r['ticked'] && $r['state'] !== 'ticked'): ?>
  <div class="flash error" role="alert"><?= e($r['lastname'] . ', ' . $r['firstname']) ?> was ticked but their balance changed. Go back and untick them before submitting.</div>
<?php endif; endforeach; ?>
<div class="card">
  <?php foreach ($rows as $r): if ($r['state'] !== 'ticked') continue; ?>
    <div class="row-item"><span><strong><?= e($r['lastname'] . ', ' . $r['firstname']) ?></strong> <small class="subtle"><?= e($r['student_no']) ?></small><?= $r['other_c'] !== null ? ' <span class="tag warn">other amount</span>' : '' ?></span><strong><?= e(money($r['amount_c'])) ?></strong></div>
  <?php endforeach; ?>
  <?php if (!$tot['count']): ?><p class="subtle">Nobody is ticked.</p><?php endif; ?>
  <div class="row-item"><strong><?= (int)$tot['count'] ?> student<?= $tot['count'] === 1 ? '' : 's' ?></strong><strong>Total <?= e(money($tot['total'])) ?></strong></div>
</div>
<?php if ($tot['count']): ?>
<form method="post" action="<?= e(url('collect_review')) ?>" class="card">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="expect" value="<?= e(db_amt($tot['total'])) ?>">
  <label for="counted">Count the cash in your hands, then type the total</label>
  <input id="counted" name="counted" inputmode="decimal" autocomplete="off" required placeholder="Cash counted">
  <p class="hint">It must match the total above. The total is not pre-filled on purpose, so you really count.</p>
  <label class="check"><input type="checkbox" name="confirm" value="1" required> I counted the cash and checked the ticked students.</label>
  <button class="btn" type="submit">Submit and issue receipts</button>
  <a class="btn alt" href="<?= e(url('sheet', ['id' => $b['id']])) ?>">Back to the sheet</a>
</form>
<?php else: ?><p><a class="btn" href="<?= e(url('sheet', ['id' => $b['id']])) ?>">Back to the sheet</a></p><?php endif; ?>
