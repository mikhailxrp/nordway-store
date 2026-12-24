<?php

/*
Единый вход для покупателей и администратора. Роль определяется только по БД.
После 5 неудач за 15 минут пара email + IP блокируется (app/services/login.php).
*/

require ROOT . 'app/services/login.php';
require ROOT . 'app/services/guest-lists.php';
require ROOT . 'app/validators/AuthValidator.php';

if (isLoggedIn()) {
    redirectTo(isAdmin() ? 'admin' : 'account');
}

$errors = [];
$input  = ['email' => ''];

if (isPost()) {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        abort404();
    }

    $input    = ['email' => mb_strtolower(trim((string)($_POST['email'] ?? '')))];
    $password = (string)($_POST['password'] ?? '');
    $clientIp = (string)($_SERVER['REMOTE_ADDR'] ?? '');

    $errors = validateLoginData($input + ['password' => $password]);

    if (empty($errors) && isLoginLocked($input['email'], $clientIp)) {
        $errors['form'] = 'Слишком много неудачных попыток. Вход для этого адреса закрыт на '
            . LOGIN_LOCK_MINUTES . ' минут — или восстановите пароль по почте.';
    }

    if (empty($errors)) {
        $user = attemptLogin($input['email'], $password, $clientIp);

        if ($user !== false) {
            loginUser($user);

            $compareNotice = buildCompareMergeNotice(mergeGuestListsIntoAccount());
            if ($compareNotice !== '') {
                setFlash('success', $compareNotice);
            }

            redirectTo(pullAuthReturnPath(isAdmin() ? 'admin' : 'account'));
        }

        $errors['form'] = 'Неверный email или пароль';
    }
}

renderTemplate('pages/auth/login.tpl', [
    'input'  => $input,
    'errors' => $errors,
]);
