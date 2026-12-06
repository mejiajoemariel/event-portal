<h1>Receipt</h1>
<p class="sub"><?= e($a['original_name']) ?> · request <?= e($reqNo) ?></p>
<div class="card receipt-view">
  <a href="<?= e(url('attachment', ['id' => $a['id'], 'raw' => 1])) ?>" target="_blank" rel="noopener"><img src="<?= e(url('attachment', ['id' => $a['id'], 'raw' => 1])) ?>" alt="Receipt photo: <?= e($a['original_name']) ?>"></a>
  <p class="row-actions gap">
    <a class="btn" href="<?= e(url('attachment', ['id' => $a['id'], 'raw' => 1])) ?>" target="_blank" rel="noopener">Open full size</a>
    <a class="btn alt" href="<?= e(url('attachment', ['id' => $a['id'], 'raw' => 1, 'dl' => 1])) ?>">Download</a>
    <a class="btn alt" href="<?= e(url('disbursement', ['id' => $a['owner_id']])) ?>">Back to the request</a>
  </p>
</div>
