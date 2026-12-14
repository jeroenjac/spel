<div class="card narrow">
  <h1>Inloggen</h1>
  <form method="post" action="<?= e(url('login')) ?>">
    <?= csrf_field() ?>
    <label>Wachtwoord beheerders <input type="password" name="password" autofocus required></label>
    <button>Inloggen</button>
  </form>
</div>
