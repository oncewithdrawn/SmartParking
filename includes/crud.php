<?php
require_once __DIR__ . '/functions.php';

function options(string $sql): array
{
    return query($sql)->fetchAll(PDO::FETCH_KEY_PAIR);
}

function post_action(string $back, callable $work, string $done): void
{
    verify_csrf();
    try {
        db()->beginTransaction();
        $work();
        db()->commit();
        flash('success', $done);
    } catch (Exception $ex) {
        if (db()->inTransaction()) db()->rollBack();
        $message = $ex->getMessage();
        if ($ex instanceof PDOException) {
            error_log($message);
            $message = $ex->getCode() === '23000'
                ? 'Not saved: this record is a duplicate, or other records depend on it.'
                : 'Database error. Please try again.';
        }
        flash('danger', $message);
    }
    redirect($back);
}

function render_table(array $rows, ?callable $actions = null): void
{
    if (!$rows) { echo '<p>No records found.</p>'; return; }
    echo '<div class="table-responsive"><table class="table table-striped align-middle"><thead><tr>';
    foreach (array_keys($rows[0]) as $head) echo '<th>' . e(ucfirst(str_replace('_', ' ', $head))) . '</th>';
    if ($actions) echo '<th>Actions</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $cell) echo '<td>' . e($cell) . '</td>';
        if ($actions) { echo '<td class="text-nowrap">'; $actions($row); echo '</td>'; }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

function post_button(int $id, string $action, string $label, string $style = 'danger'): void
{
    echo '<form method="post" class="d-inline" data-confirm="Are you sure?">'
        . '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<button name="action" value="' . e($action) . '" class="btn btn-sm btn-outline-' . e($style) . '">' . e($label) . '</button></form>';
}

/* $fields: column => [label, type, options]. Their order matches the ? marks in insert and update. */
function crud_page(array $c): void
{
    $fields = $c['fields'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int) ($_POST['id'] ?? 0);
        $delete = ($_POST['action'] ?? '') === 'delete';
        post_action($c['path'], function () use ($c, $fields, $id, $delete) {
            if ($id && !query($c['get'], [$id])->fetch()) throw new RuntimeException('That record no longer exists.');
            if ($delete) { query($c['delete'], [$id]); return; }
            $data = [];
            foreach ($fields as $name => $f) {
                $value = trim((string) ($_POST[$name] ?? ''));
                if ($value === '') throw new RuntimeException($f[0] . ' is required.');
                if ($f[1] === 'select' && !isset($f[2][$value])) throw new RuntimeException('Choose a valid ' . $f[0] . '.');
                if (in_array($f[1], ['int', 'money'], true) && (!is_numeric($value) || $value <= 0)) throw new RuntimeException($f[0] . ' must be above zero.');
                if ($f[1] === 'int' && !ctype_digit($value)) throw new RuntimeException($f[0] . ' must be a whole number.');
                $data[$name] = $value;
            }
            if (isset($c['check'])) $c['check']($data, $id);
            $params = array_values($data);
            if ($id) $params[] = $id;
            query($c[$id ? 'update' : 'insert'], $params);
        }, $delete ? 'Record deleted.' : 'Record saved.');
    }

    $edit = isset($_GET['edit']) ? query($c['get'], [(int) $_GET['edit']])->fetch() : false;
    $title = $c['title'];
    require __DIR__ . '/header.php';
    echo '<h1>' . e($title) . '</h1><form method="post" class="row g-2 mb-4">';
    echo '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
    echo '<input type="hidden" name="id" value="' . e($edit ? $edit[$c['key']] : 0) . '">';
    foreach ($fields as $name => $f) {
        $value = $edit ? $edit[$name] : '';
        echo '<div class="col-md-3"><label class="form-label" for="' . $name . '">' . e($f[0]) . '</label>';
        if ($f[1] === 'select') {
            echo '<select class="form-select" name="' . $name . '" id="' . $name . '" required><option value="">Choose</option>';
            foreach ($f[2] as $key => $label) {
                echo '<option value="' . e($key) . '"' . ((string) $key === (string) $value ? ' selected' : '') . '>' . e($label) . '</option>';
            }
            echo '</select></div>';
        } else {
            $type = ['int' => 'number', 'money' => 'number', 'time' => 'time'][$f[1]] ?? 'text';
            echo '<input class="form-control" type="' . $type . '"' . ($f[1] === 'money' ? ' step="0.01"' : '')
                . ' name="' . $name . '" id="' . $name . '" value="' . e($value) . '" required></div>';
        }
    }
    echo '<div class="col-12"><button class="btn btn-primary">' . ($edit ? 'Save changes' : 'Add') . '</button> ';
    if ($edit) echo '<a class="btn btn-link" href="' . e(BASE_URL . $c['path']) . '">Cancel</a>';
    echo '</div></form>';
    render_table(query($c['list'])->fetchAll(), function ($row) use ($c) {
        $id = (int) $row['id'];
        echo '<a class="btn btn-sm btn-outline-primary me-1" href="?edit=' . $id . '">Edit</a>';
        post_button($id, 'delete', 'Delete');
    });
    require __DIR__ . '/footer.php';
}
