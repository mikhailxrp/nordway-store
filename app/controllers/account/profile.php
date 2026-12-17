<?php

/*
Профиль покупателя: /account/profile.
Имя, телефон и адрес доставки подставляются в форму оформления заказа;
блок готовности показывает, что из этого ещё не заполнено.
*/

require_once ROOT . 'app/models/users.php';
require_once ROOT . 'app/validators/AuthValidator.php';
require_once ROOT . 'app/services/account.php';

$user = getUserById(currentUserId());
requireFound($user);

$errors = [];
$input  = [
    'name'             => (string)$user['name'],
    'phone'            => (string)$user['phone'],
    'delivery_address' => (string)$user['delivery_address'],
];

if (isPost()) {
    if (!verifyCsrfToken($_POST['_csrf'] ?? '')) {
        abort404();
    }

    $input = [
        'name'             => trim((string)($_POST['name'] ?? '')),
        'phone'            => trim((string)($_POST['phone'] ?? '')),
        'delivery_address' => trim((string)($_POST['delivery_address'] ?? '')),
    ];

    $errors = validateProfileData($input);

    if (empty($errors)) {
        updateUserProfile((int)$user['id'], $input);
        setCurrentUserName($input['name']);

        setFlash('success', 'Контакты сохранены');
        redirectTo('account/profile');
    }
}

renderTemplate('pages/account/profile.tpl', [
    'user'      => $user,
    'account'   => buildAccountSummary($user, 'profile'),
    'readiness' => buildAccountReadiness($user),
    'input'     => $input,
    'errors'    => $errors,
]);
