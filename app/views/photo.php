<div class="card narrow">
  <h1>Add your photo</h1>
  <p>Please upload a clear photo of your face before you continue. Officers use it to confirm who you are when you pay or attend an event.</p>
  <?php if ($error): ?><div class="flash error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url('photo')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label for="photo">Choose or take a photo (JPG, PNG, or WebP, up to 5 MB)</label>
    <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" capture="user" required>
    <label class="check"><input type="checkbox" name="consent" value="1" required>
      <span>I agree that my photo is stored in this system and shown only to the officers who need it: the treasurer, program chair, auditor, administrator, and my own class president or adviser.</span></label>
    <button class="btn" type="submit">Save photo and continue</button>
  </form>
  <p class="hint">Your photo is cropped to a square, kept in protected storage, and never shown to other students. Under the Data Privacy Act (RA 10173) you may ask your administrator to remove or replace it at any time.</p>
</div>
