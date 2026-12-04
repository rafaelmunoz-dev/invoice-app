<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    /**
     * Everything the frontend may see. The password hash is never part of an API response.
     */
    private const PUBLIC_FIELDS = 'id, name, email, company_name, company_address, tax_number, iban, created_at';

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT ' . self::PUBLIC_FIELDS . ' FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch() ?: null;
    }

    /**
     * Includes the password hash, only used for login and the "email taken" check.
     */
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute(['email' => self::normalizeEmail($email)]);

        return $stmt->fetch() ?: null;
    }

    public static function create(string $name, string $email, string $password): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :hash)'
        );
        $stmt->execute([
            'name' => trim($name),
            'email' => self::normalizeEmail($email),
            // password_hash() creates a random salt and uses bcrypt. Never store plain passwords.
            'hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    /**
     * @param array{name: string, company_name: string, company_address: string, tax_number: string, iban: string} $data
     */
    public static function updateProfile(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users
             SET name = :name, company_name = :company_name, company_address = :company_address,
                 tax_number = :tax_number, iban = :iban
             WHERE id = :id'
        );
        $stmt->execute([
            'name' => trim($data['name']),
            'company_name' => trim($data['company_name']),
            'company_address' => trim($data['company_address']),
            'tax_number' => trim($data['tax_number']),
            'iban' => $data['iban'],
            'id' => $id,
        ]);
    }

    /**
     * "Anna@Example.com " and "anna@example.com" are the same account.
     */
    private static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
