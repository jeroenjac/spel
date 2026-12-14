<h1>Uitgeleend <span class="count"><?= count($loans) ?></span></h1>
<p class="hint">Uitlenen doe je vanaf de pagina van een speelgoed of van een lid.</p>
<?= $loans ? loans_table($loans) : '<p class="empty">Er is momenteel niets uitgeleend.</p>' ?>
