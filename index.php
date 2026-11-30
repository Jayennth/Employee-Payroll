<?php
declare(strict_types=1);
session_start();
$host = '127.0.0.1'; $db = 'employee_payroll'; $user = 'root'; $pass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
} catch (PDOException $e) { http_response_code(500); exit('Database connection failed. Import database.sql in phpMyAdmin and check your database credentials.'); }
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money($value): string { return '₹' . number_format((float)$value, 2); }
function payroll(array $e): array {
 $basic=(float)$e['basic_salary']; $hra=round($basic*.20,2); $da=round($basic*.10,2); $pf=round($basic*.12,2);
 $gross=$basic+$hra+$da+(float)$e['other_allowances']; $ded=$pf+(float)$e['other_deductions'];
 return compact('basic','hra','da','pf','gross','ded')+['net'=>$gross-$ded];
}
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf']??''))) { http_response_code(403); exit('Invalid request token.'); }
 $action=$_POST['action']??'';
 try {
  if ($action==='save') {
   $code=trim((string)($_POST['employee_code']??'')); $name=trim((string)($_POST['full_name']??'')); $dept=trim((string)($_POST['department']??'')); $designation=trim((string)($_POST['designation']??''));
   $basic=filter_var($_POST['basic_salary']??null,FILTER_VALIDATE_FLOAT); $allow=filter_var($_POST['other_allowances']??'0',FILTER_VALIDATE_FLOAT); $ded=filter_var($_POST['other_deductions']??'0',FILTER_VALIDATE_FLOAT);
   if (!$code||!$name||!$dept||!$designation||strlen($code)>30||strlen($name)>120||strlen($dept)>100||strlen($designation)>100||$basic===false||$allow===false||$ded===false||$basic<0||$allow<0||$ded<0||$basic>999999999||$allow>999999999||$ded>999999999) throw new RuntimeException('Please enter valid employee information and nonnegative salary amounts.');
   $id=filter_var($_POST['id']??'0',FILTER_VALIDATE_INT);
   if ($id && $id>0) { $stmt=$pdo->prepare('UPDATE employees SET employee_code=?,full_name=?,department=?,designation=?,basic_salary=?,other_allowances=?,other_deductions=? WHERE id=?'); $stmt->execute([$code,$name,$dept,$designation,$basic,$allow,$ded,$id]); }
   else { $stmt=$pdo->prepare('INSERT INTO employees (employee_code,full_name,department,designation,basic_salary,other_allowances,other_deductions) VALUES (?,?,?,?,?,?,?)'); $stmt->execute([$code,$name,$dept,$designation,$basic,$allow,$ded]); }
   $_SESSION['flash']='Employee saved successfully.';
  } elseif ($action==='delete') {
   $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT); if (!$id||$id<1) throw new RuntimeException('Invalid employee.');
   $stmt=$pdo->prepare('DELETE FROM employees WHERE id=?'); $stmt->execute([$id]); $_SESSION['flash']='Employee deleted.';
  }
  header('Location: index.php'); exit;
 } catch (PDOException $e) { $error=$e->getCode()==='23000'?'Employee ID already exists.':'Could not save changes. Check database settings.'; }
 catch (RuntimeException $e) { $error=$e->getMessage(); }
}
$edit=null;
if (isset($_GET['edit'])) { $id=filter_var($_GET['edit'],FILTER_VALIDATE_INT); if ($id) { $stmt=$pdo->prepare('SELECT * FROM employees WHERE id=?'); $stmt->execute([$id]); $edit=$stmt->fetch()?:null; } }
$employees=$pdo->query('SELECT * FROM employees ORDER BY id DESC')->fetchAll();
$totalNet=0; foreach ($employees as $e) $totalNet+=payroll($e)['net'];
$flash=$_SESSION['flash']??''; unset($_SESSION['flash']);
?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Employee Payroll Manager</title><style>
:root{font-family:system-ui,-apple-system,Segoe UI,sans-serif;color:#17233b;background:#f3f6fb}*{box-sizing:border-box}body{margin:0}.shell{max-width:1180px;margin:auto;padding:28px 20px}header{background:#122345;color:white;padding:22px 0}header .shell{padding:0 20px}h1{font-size:25px;margin:0}h2{font-size:19px;margin:0 0 18px}p{color:#64748b}.sub{color:#b6c5df;margin:6px 0 0}.stats{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin:22px 0}.stat,.panel{background:white;border:1px solid #e3e9f2;border-radius:15px;padding:23px;box-shadow:0 3px 14px #12234508}.stat strong{display:block;font-size:29px;margin-top:7px}.layout{display:grid;grid-template-columns:380px 1fr;gap:18px;align-items:start}label{display:block;font-size:13px;font-weight:650;margin:13px 0 5px}input{width:100%;padding:11px;border:1px solid #d2dbe8;border-radius:8px;font:inherit}input:focus{outline:2px solid #b9ceff;border-color:#4169da}.btn{display:inline-block;background:#2958d9;color:white;border:0;border-radius:8px;padding:11px 15px;text-decoration:none;font-weight:650;cursor:pointer;font:inherit}.btn.secondary{background:#edf2fb;color:#27416d}.btn.danger{background:#fee8e8;color:#a82020}.actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:18px}.small{padding:7px 10px;font-size:12px}.table-wrap{overflow:auto}table{border-collapse:collapse;width:100%;font-size:13px}th,td{padding:13px 10px;text-align:left;border-bottom:1px solid #e9eef5;white-space:nowrap}th{color:#64748b;font-weight:650;background:#f8faff}.pill{display:inline-block;padding:5px 8px;background:#eaf0ff;color:#2447a1;border-radius:20px}.notice{padding:12px 15px;border-radius:9px;margin-bottom:15px;background:#e8f8ef;color:#15663b}.error{background:#ffeded;color:#9a2222}.muted{color:#64748b;font-size:13px}.salary{margin-top:8px;color:#14774c;font-weight:750}.slip{background:#f7f9ff;border-radius:9px;padding:12px;margin-top:10px}.slip div{display:flex;justify-content:space-between;padding:4px 0;gap:20px}.slip .net{font-weight:800;border-top:1px solid #d5deee;margin-top:6px;padding-top:10px}@media(max-width:850px){.layout{grid-template-columns:1fr}.stats{grid-template-columns:1fr}}
</style></head><body><header><div class="shell"><h1>Employee Payroll Manager</h1><p class="sub">Employee records, allowances, deductions & net salary</p></div></header><main class="shell">
<?php if ($flash): ?><div class="notice"><?=h($flash)?></div><?php endif; ?><?php if ($error): ?><div class="notice error"><?=h($error)?></div><?php endif; ?>
<div class="stats"><div class="stat"><span class="muted">Total employees</span><strong><?=count($employees)?></strong></div><div class="stat"><span class="muted">Total net payroll (per month)</span><strong><?=money($totalNet)?></strong></div></div>
<div class="layout"><section class="panel"><h2><?=$edit?'Edit Employee':'Add Employee'?></h2><form method="post" action="index.php"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=h($edit['id']??'0')?>">
<label for="code">Employee ID</label><input id="code" name="employee_code" maxlength="30" required value="<?=h($edit['employee_code']??'')?>" placeholder="EMP001">
<label for="name">Full name</label><input id="name" name="full_name" maxlength="120" required value="<?=h($edit['full_name']??'')?>" placeholder="Employee name">
<label for="dept">Department</label><input id="dept" name="department" maxlength="100" required value="<?=h($edit['department']??'')?>" placeholder="Engineering">
<label for="designation">Designation</label><input id="designation" name="designation" maxlength="100" required value="<?=h($edit['designation']??'')?>" placeholder="Software Developer">
<label for="basic">Basic salary (₹)</label><input id="basic" name="basic_salary" type="number" min="0" max="999999999" step="0.01" required value="<?=h($edit['basic_salary']??'')?>" placeholder="30000">
<label for="allow">Other allowances (₹)</label><input id="allow" name="other_allowances" type="number" min="0" max="999999999" step="0.01" required value="<?=h($edit['other_allowances']??'0')?>">
<label for="ded">Other deductions (₹)</label><input id="ded" name="other_deductions" type="number" min="0" max="999999999" step="0.01" required value="<?=h($edit['other_deductions']??'0')?>">
<p class="muted">Automatic rates: HRA 20%, DA 10%, PF 12% of basic salary.</p><div class="actions"><button class="btn" type="submit"><?=$edit?'Update Employee':'Save Employee'?></button><?php if ($edit): ?><a class="btn secondary" href="index.php">Cancel</a><?php endif; ?></div></form></section>
<section class="panel"><h2>Employee Records</h2><?php if (!$employees): ?><p>No employees yet. Add your first employee using the form.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Employee</th><th>Department</th><th>Basic</th><th>Net salary</th><th>Actions</th></tr></thead><tbody><?php foreach ($employees as $e): $s=payroll($e); ?><tr><td><strong><?=h($e['full_name'])?></strong><br><span class="muted"><?=h($e['employee_code'])?> · <?=h($e['designation'])?></span></td><td><span class="pill"><?=h($e['department'])?></span></td><td><?=money($s['basic'])?></td><td><strong><?=money($s['net'])?></strong></td><td><a class="btn secondary small" href="?edit=<?=h($e['id'])?>">Edit</a> <button class="btn secondary small" type="button" onclick="document.getElementById('slip-<?=h($e['id'])?>').hidden=!document.getElementById('slip-<?=h($e['id'])?>').hidden">Slip</button> <form method="post" action="index.php" style="display:inline" onsubmit="return confirm('Delete this employee?')"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=h($e['id'])?>"><button class="btn danger small" type="submit">Delete</button></form></td></tr><tr id="slip-<?=h($e['id'])?>" hidden><td colspan="5"><div class="slip"><strong>Salary breakdown — <?=h($e['full_name'])?></strong><div><span>Basic salary</span><span><?=money($s['basic'])?></span></div><div><span>HRA (20%)</span><span><?=money($s['hra'])?></span></div><div><span>DA (10%)</span><span><?=money($s['da'])?></span></div><div><span>Other allowances</span><span><?=money($e['other_allowances'])?></span></div><div><span>Gross salary</span><strong><?=money($s['gross'])?></strong></div><div><span>PF (12%)</span><span><?=money($s['pf'])?></span></div><div><span>Other deductions</span><span><?=money($e['other_deductions'])?></span></div><div><span>Total deductions</span><span><?=money($s['ded'])?></span></div><div class="net"><span>Net salary</span><span><?=money($s['net'])?></span></div></div></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section></div></main></body></html>
