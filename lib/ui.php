<?php
declare(strict_types=1);

/* Small rendering helpers shared by the views. */

function tile(string $label, string $value, string $sub = '', string $tone = ''): string
{
    return "<div class='tile $tone'><span class='eyebrow'>" . h($label) . "</span><span class='v num'>$value</span>"
        . ($sub !== '' ? "<span class='sub'>$sub</span>" : '') . '</div>';
}

function progress(int $done, int $total, string $label = ''): string
{
    $pct = $total ? round($done / $total * 100) : 0;
    return "<div class='bar' role='img' aria-label='" . h($label ?: "$done of $total done") . "'><i style='width:$pct%'></i></div>";
}

function options(array $items, $selected, bool $assoc = false): string
{
    $o = '';
    foreach ($items as $k => $v) {
        $val = $assoc ? $k : $v;
        $o .= '<option value="' . h($val) . '"' . ((string)$val === (string)$selected ? ' selected' : '') . '>' . h($v) . '</option>';
    }
    return $o;
}

/** A form with one hidden action and fields; $inner is extra markup. */
function form_open(string $action, string $class = ''): string
{
    return "<form method='post' class='" . h($class) . "'>" . csrf_field() . "<input type='hidden' name='action' value='" . h($action) . "'>";
}

/** Delete behind a disclosure, so it takes two deliberate clicks. */
function delete_button(string $action, int $id, string $what): string
{
    return "<details class='del'><summary aria-label='Delete " . h($what) . "'>Delete</summary>"
        . form_open($action) . "<input type='hidden' name='id' value='$id'>"
        . "<button class='btn danger small'>Delete " . h($what) . "</button></form></details>";
}

function task_row(array $t, bool $editable = false, string $toggle = 'task_toggle'): string
{
    $id = (int)$t['id'];
    $checked = $t['done'] ? ' checked' : '';
    $o = "<li class='task" . ($t['done'] ? ' done' : '') . "'>"
        . form_open($toggle, 'toggle') . "<input type='hidden' name='id' value='$id'>"
        . "<label><input type='checkbox' name='done' value='1' data-autosubmit$checked><span>" . h(fx($t['text'])) . "</span></label>"
        . "<noscript><button class='btn small'>Save</button></noscript></form>";
    if ($editable) {
        $o .= "<details class='edit'><summary>Edit</summary>"
            . form_open('task_edit', 'inline') . "<input type='hidden' name='id' value='$id'>"
            . "<label class='sr-only' for='te$id'>Task text</label><input id='te$id' name='text' value='" . h($t['text']) . "' required maxlength='300'>"
            . "<button class='btn small'>Save</button></form>"
            . delete_button('task_delete', $id, 'task') . '</details>';
    }
    return $o . '</li>';
}

function entry_form(): string
{
    $inc = $exp = '';
    foreach (INCOME_CATS as $c) $inc .= '<option value="income|' . h($c) . '">' . h($c) . '</option>';
    foreach (EXPENSE_CATS as $c) $exp .= '<option value="expense|' . h($c) . '">' . h($c) . '</option>';
    return form_open('entry_add', 'stack') . "
      <div class='row'>
        <div class='field'><label for='e_d'>Date</label><input type='date' id='e_d' name='d' value='" . today() . "' required></div>
        <div class='field'><label for='e_amt'>Amount (৳)</label><input type='number' id='e_amt' name='amount' min='0.01' step='0.01' required inputmode='decimal'></div>
      </div>
      <div class='field'><label for='e_cat'>Type</label><select id='e_cat' name='cat' required>
        <optgroup label='Income'>$inc</optgroup><optgroup label='Expense'>$exp</optgroup></select></div>
      " . ((int)val('SELECT COUNT(*) FROM accounts WHERE active = 1') ? "<div class='field'><label for='e_acc'>Account (into / out of)</label><select id='e_acc' name='account_id'>" . account_options(null, '— not tracked') . "</select></div>" : '') . "
      <div class='field'><label for='e_note'>Note (optional)</label><input id='e_note' name='note' maxlength='200' placeholder='e.g. Client invoice #4'></div>
      <button class='btn primary'>Add entry</button></form>";
}

function entries_table(array $rows, bool $withDelete = true): string
{
    if (!$rows) return "<p class='empty'>No entries yet. Add income or an expense with the form.</p>";
    $o = "<div class='tablewrap'><table><thead><tr><th>Date</th><th>Type</th><th>Note</th><th class='r'>Amount</th>" . ($withDelete ? '<th></th>' : '') . '</tr></thead><tbody>';
    foreach ($rows as $r) {
        $sign = $r['kind'] === 'income' ? '' : '−';
        $o .= '<tr><td class="num">' . h($r['d']) . '</td><td><span class="pill ' . ($r['kind'] === 'income' ? 'in' : 'out') . '">' . h($r['category']) . '</span></td><td>' . h($r['note']) . (!empty($r['account']) ? ' <span class="muted small">· ' . h($r['account']) . '</span>' : '')
            . '</td><td class="r num">' . $sign . money((float)$r['amount']) . '</td>'
            . ($withDelete ? '<td>' . delete_button('entry_delete', (int)$r['id'], 'entry') . '</td>' : '') . '</tr>';
    }
    return $o . '</tbody></table></div>';
}

function breakdown(array $rows, float $total): string
{
    if (!$rows) return "<p class='empty'>Nothing recorded.</p>";
    $o = "<ul class='breakdown'>";
    foreach ($rows as $r) {
        $pct = $total > 0 ? $r['total'] / $total * 100 : 0;
        $o .= "<li><span>" . h($r['category']) . "</span><span class='num'>" . money((float)$r['total']) . "</span><div class='bar'><i style='width:" . round($pct) . "%'></i></div></li>";
    }
    return $o . '</ul>';
}

/* ---------- Page building blocks: sections, pop-ups ---------- */

/** Render a view in its own scope (so several sections on one page don't clash) and return its HTML. */
function partial(string $view, array $vars = []): string
{
    extract($vars);
    $embed = true;
    ob_start();
    require __DIR__ . "/../views/$view.php";
    return (string)ob_get_clean();
}

/** Tabs that jump to sections further down the same page. $tabs: [id => label]. */
function section_tabs(array $tabs): string
{
    $o = "<nav class='sections' aria-label='Sections on this page'>";
    foreach ($tabs as $id => $label) $o .= "<a href='#" . h($id) . "'>" . h($label) . '</a>';
    return $o . '</nav>';
}

/** A pop-up window (opened by modal_button). $body is trusted HTML, usually a form. */
function modal(string $id, string $title, string $body, string $size = ''): string
{
    return "<dialog class='modal " . h($size) . "' id='" . h($id) . "' aria-labelledby='" . h($id) . "-t'>"
        . "<div class='modal-head'><h2 id='" . h($id) . "-t'>" . h($title) . "</h2><button type='button' class='x' data-close aria-label='Close'>×</button></div>"
        . "<div class='modal-body'>$body</div></dialog>";
}

function modal_button(string $id, string $label, string $class = 'btn primary'): string
{
    return "<button type='button' class='" . h($class) . "' data-open='" . h($id) . "'>" . h($label) . '</button>';
}
