<?php $action = $toy['id'] ? url('toy_edit', ['id' => $toy['id']]) : url('toy_new'); ?>
<h1><?= $toy['id'] ? 'Speelgoed bewerken' : 'Nieuw speelgoed' ?></h1>
<form method="post" class="card" action="<?= e($action) ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="row">
    <label>Code <input name="code" value="<?= e($toy['code'] ?? '') ?>" required placeholder="SP-007"></label>
    <label class="grow">Naam <input name="name" value="<?= e($toy['name'] ?? '') ?>" required></label>
  </div>
  <div class="row">
    <label class="grow">Categorie
      <input name="category" value="<?= e($toy['category'] ?? '') ?>" list="categories">
      <datalist id="categories"><?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"><?php endforeach ?></datalist>
    </label>
    <label>Leeftijd van <input type="number" name="age_min" min="0" value="<?= e($toy['age_min'] ?? '') ?>"></label>
    <label>tot <input type="number" name="age_max" min="0" value="<?= e($toy['age_max'] ?? '') ?>"></label>
  </div>
  <label>Onderdelen <small>(één per regel; wordt gebruikt als checklist bij terugbrengen)</small>
    <textarea name="parts" rows="5"><?= e($toy['parts'] ?? '') ?></textarea></label>
  <label>Omschrijving <textarea name="description" rows="3"><?= e($toy['description'] ?? '') ?></textarea></label>
  <label>Foto <small>(JPG, PNG of WebP; wordt automatisch verkleind)</small>
    <input type="file" name="image" id="toy-image" accept="image/jpeg,image/png,image/webp"></label>
  <script>
  (function () {
    var input = document.getElementById('toy-image');
    if (!input || typeof DataTransfer === 'undefined') return;
    input.addEventListener('change', function () {
      var file = input.files[0];
      if (!file || file.size < 1500000) return; // al klein genoeg, niets doen
      var reader = new FileReader();
      reader.onload = function (e) {
        var img = new Image();
        img.onload = function () {
          var maxSize = 800; // zelfde maat als de server uiteindelijk gebruikt (store_image()), dus geen dubbele compressieslag
          var scale = Math.min(1, maxSize / Math.max(img.width, img.height));
          var canvas = document.createElement('canvas');
          canvas.width = Math.round(img.width * scale);
          canvas.height = Math.round(img.height * scale);
          canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
          canvas.toBlob(function (blob) {
            if (!blob) return;
            var resized = new File([blob], file.name, { type: 'image/jpeg' });
            var dt = new DataTransfer();
            dt.items.add(resized);
            input.files = dt.files;
          }, 'image/jpeg', 0.9);
        };
        img.src = e.target.result;
      };
      reader.readAsDataURL(file);
    });
  })();
  </script>
  <?php if (!empty($toy['image'])): ?>
    <div class="current-image">
      <img src="<?= e(upload_url('speelgoed', $toy['image'])) ?>" alt="">
      <label class="check"><input type="checkbox" name="remove_image" value="1"> Foto verwijderen</label>
    </div>
  <?php endif ?>
  <label>Status
    <select name="status">
      <?php foreach (TOY_STATUSES as $key => $label): ?>
        <option value="<?= $key ?>" <?= ($toy['status'] ?? 'actief') === $key ? 'selected' : '' ?>><?= $label ?></option>
      <?php endforeach ?>
    </select>
  </label>
  <div class="buttons"><button>Opslaan</button>
    <a href="<?= e($toy['id'] ? url('toy', ['id' => $toy['id']]) : url('toys')) ?>">Annuleren</a></div>
</form>
