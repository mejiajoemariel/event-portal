<h1>Reports</h1>
<p class="sub"><?= e(term_label($term)) ?> · View on screen, print, or download as a spreadsheet (CSV, opens in Excel).</p>
<?php foreach ($available as $k => [$title, $desc, , $needs]): ?>
<form method="get" action="index.php" class="card">
  <input type="hidden" name="p" value="reports"><input type="hidden" name="r" value="<?= e($k) ?>">
  <h2><?= e($title) ?></h2>
  <p class="hint"><?= e($desc) ?></p>
  <div class="bar">
  <?php if (in_array('event', $needs, true)): ?>
    <div><label for="ev-<?= e($k) ?>">Event</label>
      <select id="ev-<?= e($k) ?>" name="event"><?php if (!str_starts_with($k, 'att')): ?><option value="">All events</option><?php endif; ?>
        <?php foreach ($events as $e0): ?><option value="<?= (int)$e0['id'] ?>"><?= e($e0['name']) ?></option><?php endforeach; ?></select></div>
  <?php endif; ?>
  <?php if (in_array('dates', $needs, true)): ?>
    <div><label for="f-<?= e($k) ?>">From</label><input id="f-<?= e($k) ?>" type="date" name="from"></div>
    <div><label for="t-<?= e($k) ?>">To</label><input id="t-<?= e($k) ?>" type="date" name="to"></div>
  <?php endif; ?>
  <?php if (in_array('section', $needs, true) && $me['role'] !== 'class_officer'): ?>
    <div><label for="s-<?= e($k) ?>">Section</label><select id="s-<?= e($k) ?>" name="section"><?php foreach ($sections as $sc): ?><option><?= e($sc) ?></option><?php endforeach; ?></select></div>
  <?php endif; ?>
  </div>
  <button class="btn small" type="submit">View</button>
  <button class="btn small alt" type="submit" name="export" value="csv">Download CSV</button>
</form>
<?php endforeach; ?>
