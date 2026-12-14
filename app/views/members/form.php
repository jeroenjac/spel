<?php $action = $member['id'] ? url('member_edit', ['id' => $member['id']]) : url('member_new'); ?>
<h1><?= $member['id'] ? 'Lid bewerken' : 'Nieuw lid' ?></h1>
<form method="post" class="card" action="<?= e($action) ?>">
  <?= csrf_field() ?>
  <label>Naam <input name="name" value="<?= e($member['name'] ?? '') ?>" required placeholder="Familie …"></label>
  <div class="row">
    <label class="grow">E-mail <input type="email" name="email" value="<?= e($member['email'] ?? '') ?>"></label>
    <label class="grow">Telefoon <input name="phone" value="<?= e($member['phone'] ?? '') ?>"></label>
  </div>
  <label>Adres <input name="address" value="<?= e($member['address'] ?? '') ?>"></label>
  <label>Notities <textarea name="notes" rows="3"><?= e($member['notes'] ?? '') ?></textarea></label>
  <label>Status
    <select name="active">
      <option value="1" <?= (int)($member['active'] ?? 1) ? 'selected' : '' ?>>Actief</option>
      <option value="0" <?= (int)($member['active'] ?? 1) ? '' : 'selected' ?>>Inactief</option>
    </select>
  </label>
  <div class="buttons"><button>Opslaan</button>
    <a href="<?= e($member['id'] ? url('member', ['id' => $member['id']]) : url('members')) ?>">Annuleren</a></div>
</form>
