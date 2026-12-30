<?php
declare(strict_types=1);
// Kleine stukjes HTML die op meerdere pagina's terugkomen.

function toy_status_badge(array $toy): string
{
    if ($toy['status'] === 'reparatie') return '<span class="badge warn">In reparatie</span>';
    if ($toy['status'] === 'afgevoerd') return '<span class="badge muted">Afgevoerd</span>';
    if (!empty($toy['loan_id'])) return '<span class="badge info">Uitgeleend</span>';
    return '<span class="badge ok">Beschikbaar</span>';
}

function due_html(string $due): string
{
    return $due < today()
        ? '<span class="late">' . e(datum($due)) . ' (te laat)</span>'
        : e(datum($due));
}

function age_range($min, $max, string $unit = 'jr'): string
{
    if ($min === null || $min === '') return '';
    return e($min) . ($max !== null && $max !== '' ? '–' . e($max) : '+') . " $unit";
}

function loan_actions(int $loanId): string
{
    return '<a class="button small" href="' . e(url('loan_return', ['id' => $loanId])) . '">Terugbrengen</a> '
        . '<form method="post" action="' . e(url('loan_extend', ['id' => $loanId])) . '" class="inline">'
        . csrf_field()
        . '<input type="hidden" name="next" value="' . e(current_page()) . '">'
        . '<input type="date" name="due_on" value="' . e(add_days(today(), (int)config()['loan_days'])) . '" onclick="if(!this.dataset.opened){this.dataset.opened=\'1\';this.showPicker && this.showPicker();}" onblur="this.dataset.opened=\'\'" required>'
        . '<button class="small secondary">Verlengen</button></form>';
}

function loans_table(array $loans): string
{
    ob_start(); ?>
    <table>
      <thead><tr><th>Speelgoed</th><th>Lid</th><th>Contact</th><th>Terug op</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($loans as $l): ?>
        <tr>
          <td><a href="<?= e(url('toy', ['id' => $l['toy_id']])) ?>"><?= e($l['code']) ?> · <?= e($l['toy_name']) ?></a></td>
          <td><a href="<?= e(url('member', ['id' => $l['member_id']])) ?>"><?= e($l['member_name']) ?></a></td>
          <td class="small"><?= e($l['phone']) ?><?= $l['phone'] && $l['email'] ? '<br>' : '' ?><?= e($l['email']) ?></td>
          <td><?= due_html($l['due_on']) ?></td>
          <td class="actions"><?= loan_actions((int)$l['id']) ?></td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table>
    <?php return ob_get_clean();
}
