<?php

/*
Валидаторы форм входа, регистрации, профиля, сброса и смены пароля.
Требование к паролю одно — не короче PASSWORD_MIN_LENGTH символов.
*/

const PASSWORD_MIN_LENGTH = 4;

function validateLoginData(array $data): array
{
    $errors = validateEmailField((string)($data['email'] ?? ''));

    if ((string)($data['password'] ?? '') === '') {
        $errors['password'] = 'Введите пароль';
    }

    return $errors;
}

function validateRegisterData(array $data): array
{
    $errors = [];

    $name = trim((string)($data['name'] ?? ''));
    if ($name === '') {
        $errors['name'] = 'Введите ваше имя';
    } elseif (mb_strlen($name) > 100) {
        $errors['name'] = 'Имя не должно быть длиннее 100 символов';
    }

    $email = mb_strtolower(trim((string)($data['email'] ?? '')));
    $errors += validateEmailField($email);
    if (!isset($errors['email']) && mb_strlen($email) > 255) {
        $errors['email'] = 'Email не должен быть длиннее 255 символов';
    }

    $errors += validateNewPasswordData($data);

    if (empty($data['consent'])) {
        $errors['consent'] = 'Необходимо согласие на обработку персональных данных';
    }

    return $errors;
}

function validateProfileData(array $data): array
{
    $errors = [];

    $name = trim((string)($data['name'] ?? ''));
    if ($name === '') {
        $errors['name'] = 'Введите ваше имя';
    } elseif (mb_strlen($name) > 100) {
        $errors['name'] = 'Имя не должно быть длиннее 100 символов';
    }

    $phone = trim((string)($data['phone'] ?? ''));
    if ($phone !== '') {
        $phoneCleaned = (string)preg_replace('/[\s()\-+]+/', '', $phone);
        if (mb_strlen($phone) > 30 || !preg_match('/^\d{10,15}$/', $phoneCleaned)) {
            $errors['phone'] = 'Введите корректный номер телефона (от 10 до 15 цифр)';
        }
    }

    // Тот же предел, что у адреса в заказе (OrderValidator), — иначе
    // сохранённый адрес не прошёл бы при оформлении.
    $deliveryAddress = trim((string)($data['delivery_address'] ?? ''));
    if (mb_strlen($deliveryAddress) > 300) {
        $errors['delivery_address'] = 'Адрес не должен быть длиннее 300 символов';
    }

    return $errors;
}

function validateForgotPasswordData(array $data): array
{
    return validateEmailField((string)($data['email'] ?? ''));
}

/*
Новый пароль и его повтор — для сброса по ссылке.
*/
function validateNewPasswordData(array $data): array
{
    $errors   = [];
    $password = (string)($data['password'] ?? '');

    if (mb_strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors['password'] = 'Пароль — не короче ' . PASSWORD_MIN_LENGTH . ' символов';
    } elseif ($password !== (string)($data['password_confirm'] ?? '')) {
        $errors['password_confirm'] = 'Пароли не совпадают';
    }

    return $errors;
}

/*
Смена пароля в кабинете и админке: плюс текущий пароль. Верен ли он —
проверяет контроллер через сервис, валидатор в БД не ходит.
*/
function validatePasswordChangeData(array $data): array
{
    $errors = [];

    if ((string)($data['current_password'] ?? '') === '') {
        $errors['current_password'] = 'Введите текущий пароль';
    }

    return $errors + validateNewPasswordData($data);
}

/*
Смена email в админке: новый адрес + текущий пароль для подтверждения.
Занят ли адрес и верен ли пароль — проверяет контроллер через сервисы,
валидатор в БД не ходит.
*/
function validateEmailChangeData(array $data): array
{
    $errors = validateEmailField((string)($data['email'] ?? ''));

    if ((string)($data['current_password'] ?? '') === '') {
        $errors['current_password'] = 'Введите текущий пароль';
    }

    return $errors;
}

function validateEmailField(string $email): array
{
    if ($email === '') {
        return ['email' => 'Введите email'];
    }

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return ['email' => 'Проверьте email: похоже, в адресе опечатка'];
    }

    return [];
}
