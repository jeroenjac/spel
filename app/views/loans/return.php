<h1>Terugbrengen: <?= e($loan['code']) ?> · <?= e($loan['toy_name']) ?></h1>
<p>Uitgeleend aan <strong><?= e($loan['member_name']) ?></strong> op <?= e(datum($loan['loaned_on'])) ?>,
   terug op <?= e(datum($loan['due_on'])) ?>.</p>
<form method="post" class="card" action="<?= e(url('loan_return', ['id' => $loan['id']])) ?>">
  <?= csrf_field() ?>
  <?php $parts = array_filter(array_map('trim', explode("\n", (string)$toy['parts']))); ?>
  <?php if ($parts): ?>
  <fieldset>
    <legend>Controleer de onderdelen</legend>
    <ul class="checklist">
      <?php foreach ($parts as $part): ?><li><label><input type="checkbox"> <?= e($part) ?></label></li><?php endforeach ?>
    </ul>
  </fieldset>
  <?php endif ?>
  <label class="radio"><input type="radio" name="complete" value="1" checked> Compleet en heel teruggebracht</label>
  <label class="radio"><input type="radio" name="complete" value="0"> Er ontbreekt iets of er is iets kapot</label>
  <label>Opmerkingen <textarea name="return_notes" rows="3" placeholder="Bv. 2 rails ontbreken"></textarea></label>
  <label class="check"><input type="checkbox" name="to_repair" value="1"> Speelgoed op "in reparatie" zetten</label>
  <div class="buttons"><button>Terugbrengen bevestigen</button> <a href="<?= e(url('loans')) ?>">Annuleren</a></div>
</form>
