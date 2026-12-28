<?php
require_once __DIR__.'/_init.php';require_once __DIR__.'/_layout.php';$pdo=db();
$fields=['name'=>'Supplier name','contact_name'=>'Contact person','email'=>'Email','phone'=>'Phone','address'=>'Address'];
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();$action=$_POST['action']??'';$id=(int)($_POST['id']??0);
 if($action==='delete'){$pdo->prepare('UPDATE inventory_items SET supplier_id=NULL WHERE supplier_id=?')->execute([$id]);$pdo->prepare('DELETE FROM suppliers WHERE id=?')->execute([$id]);flash('success','Supplier deleted.');redirect('suppliers.php');}
 $data=[];foreach(array_keys($fields) as $k)$data[]=trim($_POST[$k]??'');
 if($data[0]){if($id){$data[]=$id;$pdo->prepare('UPDATE suppliers SET name=?,contact_name=?,email=?,phone=?,address=? WHERE id=?')->execute($data);}else $pdo->prepare('INSERT INTO suppliers(name,contact_name,email,phone,address) VALUES(?,?,?,?,?)')->execute($data);flash('success','Supplier saved.');}
 redirect('suppliers.php');}
$edit=edit_row('suppliers');$rows=$pdo->query('SELECT * FROM suppliers ORDER BY name')->fetchAll();
admin_header('Suppliers','suppliers');?><div class="page-title"><div><h1>Suppliers</h1><p>Maintain ingredient and purchasing contacts.</p></div></div>
<div class="panel"><h2><?=$edit?'Edit supplier':'Add supplier'?></h2><form method="post" class="form-grid"><?=hidden_fields('save',(int)($edit['id']??0))?><?php foreach($fields as $k=>$label):?><div class="field"><label><?=e($label)?></label><input name="<?=$k?>" <?=$k==='name'?'required':''?> value="<?=e($edit[$k]??'')?>"></div><?php endforeach;?><div class="field full actions"><button class="btn">Save supplier</button><?php if($edit):?><a class="btn secondary" href="suppliers.php">Cancel</a><?php endif;?></div></form></div>
<div class="panel table-wrap"><table><thead><tr><th>Name</th><th>Contact</th><th>Email</th><th>Phone</th><th>Address</th><th>Actions</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><?php foreach(array_keys($fields) as $k):?><td><?=e($r[$k])?></td><?php endforeach;?><td><?=row_actions((int)$r['id'],'Delete this supplier?')?></td></tr><?php endforeach;?></tbody></table></div><?php admin_footer();
