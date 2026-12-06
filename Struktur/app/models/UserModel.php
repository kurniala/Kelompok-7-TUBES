<?php
declare(strict_types=1);

class UserModel extends Model
{
    public function findByUsername(string $username): ?array
    {
        return $this->table('ADMIN_USERS')->where('username', $username)->first();
    }
}