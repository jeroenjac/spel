<section class="hero">
  <div>
    <h1>Wist je dat… wij in Maarn een speelotheek hebben?</h1>
    <p class="lead">Een speelotheek is net als een bibliotheek, maar dan voor <strong>speelgoed</strong>!</p>
    <div class="hero-buttons">
      <a class="button" href="<?= e(url('speelgoed')) ?>">Bekijk ons speelgoed (<?= (int)$toyCount ?>)</a>
      <a class="button secondary" href="<?= e(url('hoe-werkt-het')) ?>">Hoe werkt het?</a>
    </div>
  </div>
  <div class="next-open card">
    <?php if ($next): ?>
      <span class="label">Eerstvolgende keer open</span>
      <strong><?= e(datum_lang($next['date'], true)) ?></strong>
      <span><?= e(config()['opening_hours']) ?> uur</span>
      <?php foreach ($next['notes'] as $note): ?><span class="note">✨ <?= e($note) ?></span><?php endforeach ?>
    <?php else: ?>
      <span class="label">Openingstijden</span>
      <strong>Zaterdag <?= e(config()['opening_hours']) ?> uur</strong>
    <?php endif ?>
    <a href="<?= e(url('agenda')) ?>">Volledige agenda →</a>
  </div>
</section>

<section class="features">
  <div class="card"><span class="icon">🧸</span><h3>Proberen zonder kopen</h3>
    <p>Kinderen kunnen verschillende soorten speelgoed uitproberen. Voordelig voor (groot)ouders, want kinderen kunnen hun interesse in bepaald speelgoed ook weer verliezen.</p></div>
  <div class="card"><span class="icon">♻️</span><h3>Duurzaam</h3>
    <p>Niet iedereen hoeft alles zelf te kopen. Samen delen is beter voor de portemonnee én voor de wereld.</p></div>
  <div class="card"><span class="icon">👶</span><h3>1 tot 8 jaar</h3>
    <p>Ons aanbod is gericht op kinderen van 1 tot ongeveer 8 jaar: van puzzels en constructie tot verkleden en gezelschapsspellen.</p></div>
  <div class="card"><span class="icon">📚</span><h3>In de bibliotheek</h3>
    <p>De speelotheek zit in de bibliotheek in het dorpshuis in Maarn, en is iedere zaterdagochtend open, behalve in schoolvakanties.</p></div>
</section>

<?php if ($news): ?>
<section>
  <h2>Nieuws</h2>
  <div class="news-grid">
    <?php foreach ($news as $n): ?>
      <a class="news-card card" href="<?= e(url('nieuws', ['id' => $n['id']])) ?>">
        <?php if ($n['image']): ?><img src="<?= e(upload_url('nieuws', $n['image'])) ?>" alt="" loading="lazy"><?php endif ?>
        <span class="date"><?= e(datum_lang($n['published_on'], false)) ?></span>
        <h3><?= e($n['title']) ?></h3>
        <p><?= e(excerpt($n['body'], 120)) ?></p>
      </a>
    <?php endforeach ?>
  </div>
  <p><a href="<?= e(url('nieuws')) ?>">Alle berichten →</a></p>
</section>
<?php endif ?>

<section class="callout card">
  <h2>Help mee in de speel-o-theek!</h2>
  <p>De speel-o-theek draait volledig op vrijwilligers. Lijkt het je leuk om eens per maand of per zes weken op zaterdagochtend te helpen?</p>
  <a class="button" href="<?= e(url('vrijwilligers')) ?>">Word vrijwilliger</a>
</section>

<section>
  <h2>Samenwerking</h2>
  <p>De speel-o-theek is een vrijwilligersinitiatief dat (in het verleden) mede mogelijk is gemaakt door:</p>
  <ul class="partners">
    <?php foreach (['Gemeente Utrechtse Heuvelrug', 'Oranjefonds', 'Kinderkledingbeurs Maarn', 'Boek & Koek', 'Bibliotheek Z-O-U-T',
                    'Hema Doorn', 'Heuvelrug Notarissen', 'leukz.me'] as $partner): ?>
      <li><?= e($partner) ?></li>
    <?php endforeach ?>
  </ul>
  <p>Ook werken we samen met het Reinaerde dagcentrum ‘De Regenboog’. Wij vinden het namelijk niet alleen belangrijk dat elk kind kan spelen, maar ook dat er zo veel mogelijk verbinding is binnen onze dorpen.</p>
</section>
