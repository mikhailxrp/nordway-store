<?php

/*
Смена пароля покупателя: /account/password.
Переиспользует validatePasswordChangeData() и app/services/password.php.
*/

require_once ROOT . 'app/models/users.php';
require_once ROOT . 'app/services/password.php';
require_once ROOT . 'app/services/account.php';
require_once ROOT . 'app/validators/AuthValidator.php';

$user = getUserById(currentUserId());
requireFound($user);

$errors = [];

if (isPost()) {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        abort404();
    }

    $input = [
        'current_password' => (string)($_POST['current_password'] ?? ''),
        'password'         => (string)($_POST['password'] ?? ''),
        'password_confirm' => (string)($_POST['password_confirm'] ?? ''),
    ];

    $errors = validatePasswordChangeData($input);

    if (!isset($errors['current_password']) && !checkUserPassword((int)$user['id'], $input['current_password'])) {
        $errors['current_password'] = 'Текущий пароль указан неверно';
    }

    if (empty($errors)) {
        changeUserPassword((int)$user['id'], $input['password']);
        session_regenerate_id(true);

        setFlash('success', 'Пароль сменён');
        redirectTo('account/password');
    }
}

renderTemplate('pages/account/password.tpl', [
    'user'    => $user,
    'account' => buildAccountSummary($user, 'security'),
    'errors' => $errors,
]);
