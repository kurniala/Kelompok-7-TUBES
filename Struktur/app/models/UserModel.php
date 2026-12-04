<?php
declare(strict_types=1);

class UserModel extends Model
{
    public function findByUsername(string $username): ?array
    {
        return $this->one('SELECT * FROM ADMIN_USERS WHERE username = :u', [':u' => $username]);
    }
}