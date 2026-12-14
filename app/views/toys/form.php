<?php $action = $toy['id'] ? url('toy_edit', ['id' => $toy['id']]) : url('toy_new'); ?>
<h1><?= $toy['id'] ? 'Speelgoed bewerken' : 'Nieuw speelgoed' ?></h1>
<form method="post" class="card" action="<?= e($action) ?>">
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
