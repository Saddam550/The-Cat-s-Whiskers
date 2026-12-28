<?php
require_once dirname(__DIR__).'/config/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
try{$cats=db()->query('SELECT id,name,description FROM menu_categories WHERE is_active=1 ORDER BY sort_order,name')->fetchAll();$items=db()->query('SELECT id,category_id,name,description,price,image_url,is_featured,dietary_tags FROM menu_items WHERE is_available=1 ORDER BY sort_order,name')->fetchAll();foreach($cats as &$c){$c['items']=array_values(array_filter($items,fn($i)=>(int)$i['category_id']===(int)$c['id']));}echo json_encode(['categories'=>$cats]);}catch(Throwable $t){http_response_code(503);echo json_encode(['categories'=>[],'error'=>'Menu is temporarily unavailable.']);}
