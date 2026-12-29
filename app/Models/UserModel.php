<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'role_id',
        'username',
        'full_name',
        'email',
        'password_hash',
        'is_active',
        'last_login_at',
    ];
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    public function findByLogin(string $login): ?array
    {
        $row = $this->select('users.*, roles.slug AS role_slug, roles.name AS role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->groupStart()
                ->where('users.username', $login)
                ->orWhere('users.email', $login)
            ->groupEnd()
            ->first();

        return $row ?: null;
    }

    public function getWithRole(): array
    {
        return $this->select('users.*, roles.slug AS role_slug, roles.name AS role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->orderBy('users.id', 'ASC')
            ->findAll();
    }
}
