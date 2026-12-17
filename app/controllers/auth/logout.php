<?php

/*
Выход из аккаунта для обеих ролей. Только POST с CSRF.
*/

if (!isPost() || !verifyCsrfToken($_POST['_csrf'] ?? '')) {
    abort404();
}

logoutUser();

setFlash('success', 'Вы вышли из аккаунта');
redirectTo('');
