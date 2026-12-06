<h1>Collection sheets</h1>
<p class="sub"><?= e(term_label($term)) ?><?= $waiting ? ' · ' . (int)$waiting . ' waiting for turnover' : '' ?></p>
<form method="get" action="index.php" class="card bar">
  <input type="hidden" name="p" value="collections">
  <div><label for="st">Show</label><select id="st" name="status"><option value="">All</option>
    <?php foreach (['draft', 'submitted', 'received'] as $k): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= e(BATCH_STATUS[$k][0]) ?></option><?php endforeach; ?></select></div>
  <button class="btn small" type="submit">Filter</button>
</form>
<div class="card">
  <?php foreach ($batches as $b): ?>
    <a class="row-item" href="<?= e(url('collection', ['id' => $b['id']])) ?>">
      <span><strong><?= e($b['batch_no']) ?></strong> · <?= e($b['section']) ?> · <?= e($b['event_name']) ?> <small class="subtle"><?= e($b['inst_label']) ?> · by <?= e($b['opened_name']) ?></small></span>
      <span class="right"><?= $b['status'] === 'draft' ? '' : '<strong>' . e(money((int)$b['active_c'])) . '</strong> ' ?><span class="tag <?= e(BATCH_STATUS[$b['status']][1]) ?>"><?= e(BATCH_STATUS[$b['status']][0]) ?></span></span>
    </a>
  <?php endforeach; ?>
  <?php if (!$batches): ?><p class="subtle">No sheets yet.</p><?php endif; ?>
</div>
