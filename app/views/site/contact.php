<h1>Contact</h1>
<div class="two-col">
  <section class="card">
    <h2>Openingstijden</h2>
    <p>Iedere zaterdag van <?= e(config()['opening_hours']) ?> uur in de bibliotheek in Maarn,
       met uitzondering van (basis)schoolvakanties. <a href="<?= e(url('agenda')) ?>">Bekijk de agenda</a>.</p>
    <h2>Adres</h2>
    <p>Het adres van de speel-o-theek is gelijk aan dat van Bibliotheek Z-O-U-T Maarn en Dorpshuis ‘De Twee Marken’:</p>
    <address>Trompplein 5<br>3951 CR Maarn</address>
    <p>De ingang van de speel-o-theek is aan de zijkant van het dorpshuis (ingang schoolplein De Meent) of via het dorpshuis.</p>
    <p><a href="https://www.openstreetmap.org/search?query=Trompplein%205%20Maarn" target="_blank" rel="noopener">Bekijk op de kaart ↗</a></p>
  </section>
  <section class="card">
    <h2>Mail ons</h2>
    <p>Vragen, ideeën of speelgoed doneren? Mail naar:</p>
    <p class="big-link"><a href="mailto:<?= e(config()['email']) ?>"><?= e(config()['email']) ?></a></p>
    <h2>Volg ons</h2>
    <p class="social">
      <?php if (config()['facebook']): ?><a class="button secondary" href="<?= e(config()['facebook']) ?>" target="_blank" rel="noopener">Facebook</a><?php endif ?>
      <?php if (config()['instagram']): ?><a class="button secondary" href="<?= e(config()['instagram']) ?>" target="_blank" rel="noopener">Instagram</a><?php endif ?>
    </p>
  </section>
</div>
