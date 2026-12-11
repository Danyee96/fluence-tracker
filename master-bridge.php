<?php
define('FL_MASTER_READ', true);
require __DIR__ . '/inc/bootstrap.php';

header('Cache-Control: private, no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') json_out(['ok'=>false], 405);
if (!$https && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) json_out(['ok'=>false], 403);

$bridge = $CONFIG['master_bridge'] ?? [];
$hash = $bridge['token_sha256'] ?? '';
$email = $bridge['viewer_email'] ?? '';
$token = $_SERVER['HTTP_X_FLUENCE_BRIDGE_TOKEN'] ?? '';
if (!is_string($hash) || !preg_match('/\A[a-f0-9]{64}\z/', $hash) || !is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_out(['ok'=>false, 'error'=>'Integration is disabled.'], 503);
}
if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token) || !hash_equals($hash, hash('sha256', $token))) {
    json_out(['ok'=>false, 'error'=>'Invalid integration credential.'], 401);
}

$viewer = q("SELECT id,name,email,role FROM users WHERE LOWER(email)=? AND is_active=1 AND role IN ('admin','superadmin')", [strtolower($email)])->fetch();
if (!$viewer) json_out(['ok'=>false, 'error'=>'The configured Fluence viewer does not have access.'], 403);
$section = is_string($_GET['section'] ?? null) ? $_GET['section'] : '';
$scope = ['overview','activity','directory','creator-overview','monthly','goals','meetings','feedback','social','users'];
if (!in_array($section, $scope, true)) json_out(['ok'=>false], 404);
if ($section === 'users' && $viewer['role'] !== 'superadmin') json_out(['ok'=>false], 403);

$month = valid_month(is_string($_GET['month'] ?? null) ? $_GET['month'] : '') ?? date('Y-m');
$requested = filter_var($_GET['creator'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$creators = [];
$creator = null;
if (in_array($section, ['creator-overview','monthly','goals','meetings','feedback','social'], true)) {
    $creators = q("SELECT id,name FROM users WHERE role='creator' ORDER BY name,id")->fetchAll();
    if ($requested) {
        $creator = q("SELECT id,name,handle,niche,start_month,is_active FROM users WHERE id=? AND role='creator'", [$requested])->fetch() ?: null;
        if (!$creator || !can_view_creator($viewer, $requested)) json_out(['ok'=>false], 404);
    }
}

$data = [];
if ($section === 'overview' || $section === 'directory') {
    $dashboard = dashboard_data($month);
    $data = ['kpi'=>$dashboard['kpi'], 'creators'=>array_map(static fn($row) => array_intersect_key($row, array_flip(
        ['id','name','handle','niche','active','overall','current','rev','subs','subGrowth','lastMeeting','logged','updatedAgo']
    )), $dashboard['cards'])];
} elseif ($section === 'activity') {
    $data = ['activity'=>activity_feed(null, 50)];
} elseif ($section === 'users') {
    $data = ['users'=>q('SELECT name,role,is_active,last_login FROM users ORDER BY role,name')->fetchAll()];
} elseif ($creator) {
    $id = (int)$creator['id'];
    switch ($section) {
        case 'creator-overview':
            $data = ['overview'=>creator_overview($id)];
            break;
        case 'monthly':
            $board = creator_board($id, $month);
            $data = [
                'focus'=>$board['vision'], 'entry'=>entry_js(get_entry($id, $month)),
                'history'=>array_map(static fn($row) => ['month'=>$row['month']] + entry_js($row),
                    q('SELECT * FROM monthly_entries WHERE creator_id=? AND month<=? ORDER BY month DESC LIMIT 12', [$id,$month])->fetchAll()),
            ];
            break;
        case 'goals':
            [$statuses] = get_statuses($id, $month);
            $values = tracker_values($id, $month);
            $data = [
                'overall'=>creator_overview($id)['goals'],
                'monthly'=>creator_goal_progress($id, $month, get_entry($id, $month), $values),
                'path'=>dashboard_monthly_path($id, $month, $statuses, $values),
                'notes'=>q('SELECT phase_key,notes FROM phase_notes WHERE creator_id=? AND month=?', [$id,$month])->fetchAll(),
            ];
            break;
        case 'meetings':
            $data = ['meetings'=>q('SELECT m.meeting_date,m.attendees,m.discussion,m.actionables,u.name AS author
                FROM creator_meetings m LEFT JOIN users u ON u.id=m.author_id WHERE creator_id=? ORDER BY meeting_date DESC,m.id DESC LIMIT 50', [$id])->fetchAll()];
            break;
        case 'feedback':
            $data = ['feedback'=>array_map(static fn($row) => array_intersect_key($row, array_flip(['body','author','role','ago'])), feedback_list($id, $month, $viewer))];
            break;
        case 'social':
            $data = ['channels'=>array_map(static fn($row) => array_intersect_key($row, array_flip(
                ['platform','label','metric','handle','url','active','status','lastSynced','followers','posts','likes','views','growth','history']
            )), social_dashboard_data($id))];
            break;
    }
}

json_out(['ok'=>true, 'data'=>[
    'section'=>$section, 'month'=>$month, 'creators'=>$creators, 'creator'=>$creator,
    'updated_at'=>(new DateTimeImmutable())->format(DATE_ATOM), 'data'=>$data,
]]);
