<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class AdminUser extends Model
{
    protected $table = 'admin_users';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $hidden = ['password_hash'];

    public function tokens()
    {
        return $this->hasMany(AdminToken::class, 'admin_user_id');
    }

    public function verifyPassword(string $password): bool
    {
        return Hash::check($password, $this->password_hash);
    }
}
