<?php
$params = ['periode' => $period, 'categorie' => $category, 'sort' => $sort, 'toon' => $showAll ? 'alles' : ''];
$link = fn(array $change) => url('stats', array_filter($change + $params, fn($v) => $v !== ''));
$pct = fn(int $part, int $whole) => $whole ? round(100 * $part / $whole) . '%' : '–';
$dagen = fn(?float $d) => $d === null ? '–' : round($d) . ' d';
$maxMonth = max([1, ...array_values($months)]);
$monthNames = ['jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
$sortHead = function (string $key, string $label) use ($link, $sort) {
    return $sort === $key ? "<strong>$label ▾</strong>" : '<a href="' . e($link(['sort' => $key])) . '">' . $label . '</a>';
};
$rows = $showAll ? $listed : array_slice($listed, 0, 25, true);
?>
<div class="heading">
  <h1>Statistieken</h1>
  <div class="tabs">
    <?php foreach (STAT_PERIODS as $key => $label): ?>
      <a class="button small <?= (string)$key === $period ? '' : 'secondary' ?>" href="<?= e($link(['periode' => (string)$key])) ?>"><?= e($label) ?></a>
    <?php endforeach ?>
  </div>
</div>
<p class="small">Uitleningen gestart vanaf <?= e(datum($from)) ?> tot vandaag (<?= e($periodDays) ?> dagen).</p>

<div class="stats">
  <div class="stat"><strong><?= e($totals['loans']) ?></strong>uitleningen</div>
  <div class="stat"><strong><?= e($loanedToys) ?></strong>van de <?= e($activeToys) ?> stuks minstens 1× uitgeleend</div>
  <div class="stat"><strong><?= e($dagen($totals['returned'] ? $totals['returned_days'] / $totals['returned'] : null)) ?></strong>gemiddelde uitleenduur</div>
  <div class="stat"><strong><?= e($pct($totals['extended'], $totals['loans'])) ?></strong>van de uitleningen verlengd</div>
  <div class="stat"><strong><?= e($pct($totals['late'], $totals['returned'])) ?></strong>te laat teruggebracht</div>
</div>

<h2>Uitleningen per maand</h2>
<div class="bars" role="img" aria-label="Aantal uitleningen per maand">
  <?php foreach ($months as $ym => $n): ?>
    <div class="bar-col" title="<?= e($n) ?> uitleningen">
      <span class="bar-value"><?= e($n) ?></span>
      <div class="bar" style="height: <?= round(100 * $n / $maxMonth) ?>%"></div>
      <span class="bar-label"><?= e($monthNames[(int)substr($ym, 5, 2) - 1]) ?><?= substr($ym, 5, 2) === '01' || $ym === array_key_first($months) ? '<br>' . e(substr($ym, 0, 4)) : '' ?></span>
    </div>
  <?php endforeach ?>
</div>

<h2>Per categorie</h2>
<table>
  <tr><th>Categorie</th><th>Stuks</th><th>Uitleningen</th><th>Per stuk</th><th>Minstens 1× uitgeleend</th></tr>
  <?php foreach ($categories as $name => $c): ?>
  <tr>
    <td><a href="<?= e($link(['categorie' => $name])) ?>#speelgoed"><?= e($name) ?></a></td>
    <td><?= e($c['toys']) ?></td>
    <td><?= e($c['count']) ?></td>
    <td><?= e(number_format($c['toys'] ? $c['count'] / $c['toys'] : 0, 1, ',', '')) ?></td>
    <td><?= e($pct($c['loaned'], $c['toys'])) ?></td>
  </tr>
  <?php endforeach ?>
</table>

<h2 id="speelgoed">Per stuk speelgoed <span class="count"><?= count($listed) ?> uitgeleend</span></h2>
<form class="filters" method="get">
  <input type="hidden" name="p" value="stats">
  <input type="hidden" name="periode" value="<?= e($period) ?>">
  <input type="hidden" name="sort" value="<?= e($sort) ?>">
  <select name="categorie" onchange="this.form.submit()">
    <option value="">Alle categorieën</option>
    <?php foreach (array_keys($categories) as $name): ?>
      <option <?= $name === $category ? 'selected' : '' ?>><?= e($name) ?></option>
    <?php endforeach ?>
  </select>
  <noscript><button class="small">Filter</button></noscript>
</form>
<?php if (!$listed): ?>
  <p class="empty">Geen uitleningen in deze periode.</p>
<?php else: ?>
<div class="table-scroll">
<table class="stats-table">
  <tr>
    <th><?= $sortHead('code', 'Code') ?></th>
    <th><?= $sortHead('naam', 'Speelgoed') ?></th>
    <th><?= $sortHead('aantal', 'Keer uitgeleend') ?></th>
    <th><?= $sortHead('dagen', 'Dagen weg') ?></th>
    <th><?= $sortHead('gemiddeld', 'Gem. duur') ?></th>
    <th><?= $sortHead('bezetting', 'Bezetting') ?></th>
    <th><?= $sortHead('verlengd', 'Verlengd') ?></th>
    <th><?= $sortHead('te_laat', 'Te laat') ?></th>
    <th><?= $sortHead('laatst', 'Laatst') ?></th>
  </tr>
  <?php foreach ($rows as $t): ?>
  <tr>
    <td class="small"><?= e($t['code']) ?></td>
    <td>
      <a href="<?= e(url('toy', ['id' => $t['id']])) ?>"><?= e($t['name']) ?></a>
      <?php if ($t['out']): ?><span class="badge info">nu uitgeleend</span><?php endif ?>
      <?php if ($t['status'] !== 'actief'): ?><span class="badge muted"><?= e($t['status']) ?></span><?php endif ?>
    </td>
    <td><span class="minibar" style="width: <?= round(60 * $t['count'] / $maxCount) ?>px"></span> <?= e($t['count']) ?></td>
    <td><?= e($t['days']) ?></td>
    <td><?= e($dagen($t['avg'])) ?></td>
    <td><?= e(round(100 * $t['occupancy'])) ?>%</td>
    <td><?= e($t['extensions'] ?: '–') ?></td>
    <td><?= $t['late'] ? '<span class="late">' . e($t['late']) . '</span>' : '–' ?></td>
    <td class="small"><?= e(datum($t['last'])) ?></td>
  </tr>
  <?php endforeach ?>
</table>
</div>
<?php if (!$showAll && count($listed) > count($rows)): ?>
  <p><a href="<?= e($link(['toon' => 'alles'])) ?>#speelgoed">Toon alle <?= count($listed) ?> stuks</a></p>
<?php endif ?>
<p class="small">
  <strong>Bezetting</strong>: deel van de periode dat het stuk uitgeleend was.
  <strong>Gem. duur</strong>: alleen over teruggebrachte uitleningen.
  <strong>Verlengd</strong>: totaal aantal verlengingen.
</p>
<?php endif ?>

<h2>Niet uitgeleend in deze periode <span class="count"><?= count($never) ?></span></h2>
<?php if ($never): ?>
  <p class="never">
    <?php foreach ($never as $t): ?>
      <a href="<?= e(url('toy', ['id' => $t['id']])) ?>"><?= e($t['name']) ?></a><?= $t === end($never) ? '' : ' · ' ?>
    <?php endforeach ?>
  </p>
<?php else: ?>
  <p class="empty">Alles is minstens één keer uitgeleend. 🎉</p>
<?php endif ?>
