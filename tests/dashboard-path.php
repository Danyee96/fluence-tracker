<?php
require __DIR__.'/custom-plans.php';
$plan=creator_plan(2);unset($plan['revision']);$plan['phases'][0]['miles']=[['key'=>'campaign','t'=>'Campaign','type'=>'check','children'=>[['key'=>'nested','t'=>'Promo','type'=>'check','children'=>[['key'=>'sales','t'=>'Sales','type'=>'number','target'=>'10']]]]]];
q('INSERT INTO creator_plans(creator_id,definition) VALUES (?,?)',[2,json_encode($plan)]);
upsert('tracker_values',['creator_id','month','item_key'],['creator_id'=>2,'month'=>'2026-10','item_key'=>'sales','value'=>'6','status'=>'cp']);
save_creator_board(2,'2026-10',['configured'=>true,'vision'=>'Campaign month','goals'=>[],'tasks'=>['campaign']],0);
$data=dashboard_data('2026-10');$cards=array_column($data['cards'],null,'id');$path=$cards[2]['monthlyPath'];
check(count($path)===1,'Monthly phase focus ignored');check($path[0]['tasks'][0]['percent']===60,'Parent preview progress incorrect');check($path[0]['tasks'][0]['children'][0]['children'][0]['current']==='6','Nested result missing');
check(!in_array('campaign',array_merge(...array_map(static fn($p)=>array_column($p['tasks'],'key'),$cards[1]['monthlyPath'])),true),'Another creator task leaked');
$node=dashboard_task_preview(['key'=>'metric','t'=>'Sales','type'=>'number','target'=>'10','children'=>[['key'=>'check','t'=>'Done','type'=>'check']]],['check'=>'cp'],['metric'=>['value'=>'3']]);check($node['percent']===30,'Numeric parent target not authoritative');
echo "Dashboard Path: monthly focus, nested tasks, saved results, derived progress, numeric parents and creator isolation passed.\n";
