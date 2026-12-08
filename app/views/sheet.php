<h1>Sheet <?= e($b['batch_no']) ?></h1>
<p class="sub"><?= e($b['event_name']) ?> · <?= e($b['inst_label']) ?> (deadline <?= e(fmt_date($b['due_date'])) ?>) · <?= e($b['section']) ?></p>
<?php foreach ($rows as $r): if ($r['ticked'] && $r['state'] !== 'ticked' && $r['state'] !== 'own'): ?>
  <div class="flash error" role="alert"><?= e($r['lastname'] . ', ' . $r['firstname']) ?> was ticked, but their balance changed (paid elsewhere). They are not counted. Untick them.</div>
<?php endif; endforeach; ?>
<div class="sheetbar" id="sheetbar">
  <div><span class="lbl">Ticked</span> <strong id="s-count"><?= (int)$tot['count'] ?></strong></div>
  <div><span class="lbl">Cash you should hold</span> <strong id="s-total"><?= e(money($tot['total'])) ?></strong></div>
  <a class="btn" href="<?= e(url('collect_review', ['id' => $b['id']])) ?>">Review and submit</a>
</div>
<div class="card bar"><div><label for="flt">Find a name</label><input id="flt" type="search" autocomplete="off" placeholder="Type to filter"></div></div>
<div class="card" id="srows" data-batch="<?= (int)$b['id'] ?>" data-url="<?= e(url('collect_mark')) ?>" data-csrf="<?= e(csrf_token()) ?>">
<?php foreach ($rows as $r): ?>
  <div class="srow s-<?= e($r['state']) ?>" data-name="<?= e(mb_strtolower($r['lastname'] . ' ' . $r['firstname'] . ' ' . $r['student_no'])) ?>" data-eid="<?= (int)$r['eid'] ?>">
    <?php if (in_array($r['state'], ['open', 'ticked'], true)): ?>
      <form method="post" action="<?= e(url('collect_mark')) ?>" class="tickform">
        <?= csrf_field() ?><input type="hidden" name="batch" value="<?= (int)$b['id'] ?>"><input type="hidden" name="enrollment" value="<?= (int)$r['eid'] ?>">
        <input type="hidden" name="on" value="<?= $r['state'] === 'open' ? '1' : '0' ?>">
        <button class="tick" type="submit" aria-label="<?= $r['state'] === 'open' ? 'Mark paid' : 'Undo' ?>: <?= e($r['lastname']) ?>"><?= $r['state'] === 'ticked' ? '✔' : '' ?></button>
      </form>
    <?php else: ?><span class="tick off"></span><?php endif; ?>
    <span class="nm"><?= avatar(['sid' => $r['sid'], 'first' => $r['firstname'], 'last' => $r['lastname'], 'has_photo' => $r['has_photo']]) ?>
      <span><strong><?= e($r['lastname'] . ', ' . $r['firstname']) ?></strong><br><small class="subtle"><?= e($r['student_no']) ?></small></span></span>
    <span class="amt">
      <?php if ($r['state'] === 'paid'): ?><span class="tag ok">Fully paid</span>
      <?php elseif ($r['state'] === 'own'): ?><span class="tag info">Your own account</span> <small class="subtle">Pay the Org Treasurer</small>
      <?php elseif ($r['state'] === 'notdue'): ?><span class="tag ok">Paid up to here</span> <small class="subtle">balance <?= e(money($r['bal_c'])) ?></small>
      <?php else: ?><strong class="a"><?= e(money($r['state'] === 'ticked' ? $r['amount_c'] : $r['due_c'])) ?></strong><?php if ($r['other_c'] !== null && $r['state'] === 'ticked'): ?> <span class="tag warn">other amount</span><?php endif; ?>
      <?php endif; ?>
    </span>
    <?php if (!in_array($r['state'], ['paid', 'own'], true)): ?>
    <details class="other"><summary>Other amount</summary>
      <form method="post" action="<?= e(url('collect_amount')) ?>">
        <?= csrf_field() ?><input type="hidden" name="batch" value="<?= (int)$b['id'] ?>"><input type="hidden" name="enrollment" value="<?= (int)$r['eid'] ?>">
        <p class="hint">Balance <?= e(money($r['bal_c'])) ?>. Type it twice so a slip of the finger is caught. Leave both empty to go back to the regular amount.</p>
        <input name="amount" inputmode="decimal" placeholder="Amount" autocomplete="off"> <input name="amount2" inputmode="decimal" placeholder="Type it again" autocomplete="off">
        <button class="btn small" type="submit">Set</button>
      </form>
    </details>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="subtle">No enrolled students in this section.</p><?php endif; ?>
</div>
<p class="hint">Tick a student only when you are holding their cash. Nothing is recorded until you review, count the cash, and submit.</p>
<form method="post" action="<?= e(url('collection')) ?>" class="gap" data-confirm="Discard this draft sheet?">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><input type="hidden" name="action" value="discard">
  <button class="btn small alt" type="submit">Discard this draft</button>
</form>
<script src="<?= e(asset('sheet.js')) ?>"></script>
