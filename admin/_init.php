<?php
require_once dirname(__DIR__).'/config/bootstrap.php';
admin_required();
function hidden_fields(string $action, int $id = 0): string {
    return '<input type="hidden" name="_csrf" value="'.e(csrf_token()).'"><input type="hidden" name="action" value="'.e($action).'"><input type="hidden" name="id" value="'.$id.'">';
}
function delete_button(int $id, string $confirm, string $action = 'delete'): string {
    return '<form method="post" onsubmit="return confirm('.e(json_encode($confirm)).')">'.hidden_fields($action, $id).'<button class="btn mini danger">Delete</button></form>';
}
function row_actions(int $id, string $confirm): string {
    return '<div class="actions"><a class="btn mini secondary" href="?edit='.$id.'">Edit</a>'.delete_button($id, $confirm).'</div>';
}
function edit_row(string $table): ?array {
    if (!isset($_GET['edit'])) return null;
    $q = db()->prepare("SELECT * FROM `$table` WHERE id=?"); $q->execute([(int)$_GET['edit']]); return $q->fetch() ?: null;
}
