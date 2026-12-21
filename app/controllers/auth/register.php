<?php

/*
Регистрация покупателя. Роль задаётся только сервером ('user').
После создания аккаунта сразу выполняется вход и переход в /account.
*/

require ROOT . 'app/models/users.php';
require ROOT . 'app/validators/AuthValidator.php';

if (isLoggedIn()) {
    redirectTo(isAdmin() ? 'admin' : 'account');
}

$errors     = [];
$emailTaken = false;
$input      = [
    'name'    => '',
    'email'   => '',
    'consent' => false,
];

if (isPost()) {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        abort404();
    }

    $input = [
        'name'    => trim((string)($_POST['name'] ?? '')),
        'email'   => mb_strtolower(trim((string)($_POST['email'] ?? ''))),
        'consent' => !empty($_POST['consent']),
    ];
    $password        = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

    $errors = validateRegisterData($input + [
        'password'         => $password,
        'password_confirm' => $passwordConfirm,
    ]);

    if (!isset($errors['email']) && isUserEmailTaken($input['email'])) {
        $errors['email'] = 'Этот email уже зарегистрирован';
        $emailTaken      = true;
    }

    if (empty($errors)) {
        $userId = createUser([
            'email'         => $input['email'],
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => 'user',
            'name'          => $input['name'],
            'phone'         => '',
        ]);

        $user = getUserById($userId);
        requireFound($user);

        loginUser($user);
        setFlash('success', 'Аккаунт создан. Добро пожаловать в NORDWAY!');
        redirectTo(pullAuthReturnPath('account'));
    }
}

renderTemplate('pages/auth/register.tpl', [
    'input'      => $input,
    'errors'     => $errors,
    'emailTaken' => $emailTaken,
]);
