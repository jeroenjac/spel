<?php $action = $item['id'] ? url('news_edit', ['id' => $item['id']]) : url('news_new'); ?>
<h1><?= $item['id'] ? 'Bericht bewerken' : 'Nieuw bericht' ?></h1>
<form method="post" class="card" action="<?= e($action) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="row">
    <label class="grow">Titel <input name="title" value="<?= e($item['title'] ?? '') ?>" required></label>
    <label>Datum <input type="date" name="published_on" value="<?= e($item['published_on'] ?? today()) ?>" required></label>
  </div>
  <label>Tekst <small>(witregel = nieuwe alinea; links worden vanzelf klikbaar)</small>
    <textarea name="body" rows="8" required><?= e($item['body'] ?? '') ?></textarea></label>
  <label>Foto <small>(optioneel)</small>
    <input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
  <?php if (!empty($item['image'])): ?>
    <div class="current-image">
      <img src="<?= e(upload_url('nieuws', $item['image'])) ?>" alt="">
      <label class="check"><input type="checkbox" name="remove_image" value="1"> Foto verwijderen</label>
    </div>
  <?php endif ?>
  <div class="buttons"><button>Opslaan</button> <a href="<?= e(url('news')) ?>">Annuleren</a></div>
</form>
