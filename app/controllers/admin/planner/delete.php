<?php

require_once ROOT . 'app/models/planner.php';

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

$ruleId = requireNumericId($_POST['id'] ?? '');
$rule   = getPlannerRuleById($ruleId);
requireFound($rule);

deletePlannerRule($ruleId);

setFlash('success', 'Правило удалено');
redirectTo('admin/planner');
