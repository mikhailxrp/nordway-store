<?php

/*
Модель пользователей. Email хранится в нижнем регистре —
приводит его к нему вызывающий код (сервис входа, валидатор).
*/

function getUserByEmail(string $email): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getUserById(int $id): array|false
{
    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function isUserEmailTaken(string $email, int $excludeId = 0): bool
{
    $user = getUserByEmail($email);

    return $user !== false && (int)$user['id'] !== $excludeId;
}

function createUser(array $data): int
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'INSERT INTO users (email, password_hash, role, name, phone, created_at, updated_at)
         VALUES (:email, :password_hash, :role, :name, :phone, datetime(\'now\'), datetime(\'now\'))'
    );
    $stmt->execute([
        ':email'         => (string)$data['email'],
        ':password_hash' => (string)$data['password_hash'],
        ':role'          => (string)($data['role'] ?? 'user'),
        ':name'          => (string)($data['name'] ?? ''),
        ':phone'         => (string)($data['phone'] ?? ''),
    ]);

    return (int)$pdo->lastInsertId();
}

function updateUserProfile(int $id, array $data): void
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'UPDATE users
         SET name = :name,
             phone = :phone,
             delivery_address = :delivery_address,
             updated_at = datetime(\'now\')
         WHERE id = :id'
    );
    $stmt->bindValue(':name', (string)($data['name'] ?? ''));
    $stmt->bindValue(':phone', (string)($data['phone'] ?? ''));
    $stmt->bindValue(':delivery_address', (string)($data['delivery_address'] ?? ''));
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

function updateUserPasswordHash(int $id, string $passwordHash): void
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'UPDATE users SET password_hash = :password_hash, updated_at = datetime(\'now\') WHERE id = :id'
    );
    $stmt->execute([
        ':password_hash' => $passwordHash,
        ':id'            => $id,
    ]);
}

function updateUserEmail(int $id, string $email): void
{
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        'UPDATE users SET email = :email, updated_at = datetime(\'now\') WHERE id = :id'
    );
    $stmt->execute([
        ':email' => $email,
        ':id'    => $id,
    ]);
}
