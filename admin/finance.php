<?php
require __DIR__ . '/../includes/bootstrap.php';
require_can('finance');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    require_write();
    if ($id) { $s0 = $pdo->prepare('SELECT branch_id FROM transactions WHERE id = ?'); $s0->execute([$id]); $r0 = $s0->fetch(); if (!$r0 || !in_scope($r0['branch_id'])) { flash('Record not found.', 'danger'); redirect('finance.php'); } }
    if (($_POST['action'] ?? '') === 'delete') { $pdo->prepare('DELETE FROM transactions WHERE id = ?')->execute([$id]); flash('Transaction deleted.'); redirect('finance.php'); }
    [$ty, $cn] = array_pad(explode('|', $_POST['category'] ?? '', 2), 2, '');
    $okCat = ($ty === 'income' && in_array($cn, income_cats(), true)) || ($ty === 'expense' && in_array($cn, expense_cats(), true));
    $amt = round((float)str_replace(',', '', $_POST['amount'] ?? '0'), 2);
    $back = $id ? "finance.php?edit=$id" : 'finance.php';
    if (!$okCat || $amt <= 0) { flash('Choose a category and enter an amount greater than zero.', 'danger'); redirect($back); }
    $mid = null; $mno = trim($_POST['member_no'] ?? '');
    if ($mno !== '') {
        $s = $pdo->prepare('SELECT id FROM members WHERE member_no = ? AND ' . scope_where('branch_id')); $s->execute([$mno]); $mid = $s->fetchColumn() ?: null;
        if (!$mid) { flash("Member number $mno was not found.", 'danger'); redirect($back); }
    }
    $meth = in_array($_POST['method'] ?? '', pay_methods(), true) ? $_POST['method'] : null;
    $v = [vdate($_POST['txn_date'] ?? '') ?? date('Y-m-d'), $ty, $cn, $amt, (own_branch() ?: ((int)($_POST['branch_id'] ?? 0) ?: null)), $mid, $meth, mb_substr(trim($_POST['notes'] ?? ''), 0, 255)];
    if ($id) $pdo->prepare('UPDATE transactions SET txn_date=?, type=?, category=?, amount=?, branch_id=?, member_id=?, method=?, notes=? WHERE id=?')->execute([...$v, $id]);
    else $pdo->prepare('INSERT INTO transactions (txn_date, type, category, amount, branch_id, member_id, method, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?)')->execute([...$v, $_SESSION['admin_id'] ?? null]);
    flash('Transaction saved.'); redirect('finance.php');
}

$from = vdate($_GET['from'] ?? '') ?? date('Y-m-01'); $to = vdate($_GET['to'] ?? '') ?? date('Y-m-d');
$fb = (int)($_GET['branch'] ?? 0); $ft = in_array($_GET['type'] ?? '', ['income', 'expense'], true) ? $_GET['type'] : '';
$w = ['t.txn_date BETWEEN ? AND ?', scope_where('t.branch_id')]; $p = [$from, $to];
if ($fb) { $w[] = 't.branch_id = ?'; $p[] = $fb; }
if ($ft) { $w[] = 't.type = ?'; $p[] = $ft; }
$W = implode(' AND ', $w);
$from_sql = "FROM transactions t LEFT JOIN branches b ON b.id = t.branch_id LEFT JOIN members m ON m.id = t.member_id WHERE $W";

if (isset($_GET['export'])) {
    $s = $pdo->prepare("SELECT t.txn_date, t.type, t.category, t.amount, b.name, m.member_no, t.method, t.notes $from_sql ORDER BY t.txn_date, t.id");
    $s->execute($p); csv_out("finance-$from-to-$to.csv", ['Date', 'Type', 'Category', 'Amount', 'Branch', 'Member No', 'Method', 'Notes'], array_map('array_values', $s->fetchAll()));
}
$s = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN t.type='income' THEN t.amount END),0) AS i, COALESCE(SUM(CASE WHEN t.type='expense' THEN t.amount END),0) AS x, COUNT(*) AS c $from_sql");
$s->execute($p); $tot = $s->fetch();
$per = 50; $pages = max(1, (int)ceil($tot['c'] / $per)); $page = min(max(1, (int)($_GET['page'] ?? 1)), $pages); $off = ($page - 1) * $per;
$s = $pdo->prepare("SELECT t.*, b.name AS branch, CONCAT(m.first_name, ' ', m.last_name) AS member $from_sql ORDER BY t.txn_date DESC, t.id DESC LIMIT $per OFFSET $off");
$s->execute($p); $rows = $s->fetchAll();

$edit = null;
if (isset($_GET['edit'])) { $s = $pdo->prepare('SELECT t.*, m.member_no FROM transactions t LEFT JOIN members m ON m.id = t.member_id WHERE t.id = ?'); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null; if ($edit && (!in_scope($edit['branch_id']) || readonly_user())) $edit = null; }
$f = $edit ?: ['id' => 0, 'txn_date' => date('Y-m-d'), 'type' => 'income', 'category' => 'Tithe', 'amount' => '', 'branch_id' => null, 'member_no' => '', 'method' => 'Cash', 'notes' => ''];

admin_header('Income & Expenses'); ?>
<h1 class="h3 mb-3">Income &amp; Expenses</h1>
<?php if (!readonly_user()): ?>
<div class="card mb-4"><div class="card-body p-4"><h2 class="h5 mb-3"><?= $f['id'] ? 'Edit transaction' : 'Record a transaction' ?></h2>
<form method="post" class="row g-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
  <?= fld('Date', 'txn_date', $f['txn_date'], 'date', 'col-md-3', 'required') ?>
  <div class="col-md-3"><label class="form-label">Category</label><select class="form-select" name="category" required>
    <optgroup label="Income"><?php foreach (income_cats() as $c): $v = 'income|' . $c; ?><option value="<?= e($v) ?>" <?= $f['type'] . '|' . $f['category'] === $v ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></optgroup>
    <optgroup label="Expense"><?php foreach (expense_cats() as $c): $v = 'expense|' . $c; ?><option value="<?= e($v) ?>" <?= $f['type'] . '|' . $f['category'] === $v ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></optgroup></select></div>
  <?= fld('Amount (' . setting('currency') . ')', 'amount', $f['amount'], 'number', 'col-md-3', 'required min="0.01" step="0.01"') ?>
  <?= sel('Payment method', 'method', pay_methods(), $f['method'], 'col-md-3') ?>
  <div class="col-md-4"><label class="form-label">Branch / Local</label><?= branch_select('branch_id', $f['branch_id'], 'General / Head office') ?></div>
  <?= fld('Member no. (optional, e.g. for tithes)', 'member_no', $f['member_no'], 'text', 'col-md-3', 'placeholder="M00012"') ?>
  <?= fld('Notes / reference', 'notes', $f['notes'], 'text', 'col-md-5', 'maxlength="255"') ?>
  <div class="col-12"><button class="btn btn-primary">Save transaction</button> <?php if ($f['id']): ?><a class="btn btn-outline-secondary" href="finance.php">Cancel</a><?php endif; ?></div>
</form></div></div>
<?php endif; ?>

<form class="row g-2 mb-3 no-print" method="get">
  <div class="col-6 col-md-2"><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div>
  <div class="col-6 col-md-2"><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div>
  <div class="col-md-3"><?= branch_select('branch', $fb, 'All branches') ?></div>
  <div class="col-md-2"><select class="form-select" name="type"><option value="">Income &amp; expense</option><option value="income" <?= $ft === 'income' ? 'selected' : '' ?>>Income only</option><option value="expense" <?= $ft === 'expense' ? 'selected' : '' ?>>Expense only</option></select></div>
  <div class="col-md-3 d-flex gap-2"><button class="btn btn-outline-primary flex-fill">Filter</button><a class="btn btn-outline-secondary" href="<?= e(aqs(['export' => 1])) ?>" title="Export CSV"><i class="bi bi-download"></i></a></div>
</form>
<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted small">Income</div><div class="h4 text-success mb-0"><?= money($tot['i']) ?></div></div></div></div>
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted small">Expenses</div><div class="h4 text-danger mb-0"><?= money($tot['x']) ?></div></div></div></div>
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted small">Balance</div><div class="h4 mb-0"><?= money($tot['i'] - $tot['x']) ?></div></div></div></div>
</div>
<div class="table-responsive shadow-sm rounded"><table class="table table-hover align-middle mb-0">
<thead class="table-light"><tr><th>Date</th><th>Category</th><th class="text-end">Amount</th><th>Branch</th><th>Member</th><th>Method</th><th>Notes</th><th class="text-end no-print">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td class="text-nowrap"><?= e($r['txn_date']) ?></td>
<td><span class="badge text-bg-<?= $r['type'] === 'income' ? 'success' : 'danger' ?>"><?= e($r['category']) ?></span></td>
<td class="text-end text-nowrap fw-semibold <?= $r['type'] === 'income' ? 'text-success' : 'text-danger' ?>"><?= $r['type'] === 'income' ? '+' : '−' ?> <?= number_format((float)$r['amount'], 2) ?></td>
<td><?= e($r['branch'] ?? 'General') ?></td><td><?= e($r['member'] ?? '') ?></td><td><?= e($r['method']) ?></td><td><?= e($r['notes']) ?></td>
<td class="text-end text-nowrap no-print"><?php if (!readonly_user()): ?><a class="btn btn-sm btn-outline-primary" href="?edit=<?= $r['id'] ?>">Edit</a>
<form method="post" class="d-inline" onsubmit="return confirm('Delete this transaction?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="8" class="text-muted">No transactions in this period.</td></tr><?php endif; ?></tbody></table></div>
<?= pager($page, $pages) ?>
<?php admin_footer();
