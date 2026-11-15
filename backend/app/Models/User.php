<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use Notifiable;

    // SECURITY: role, status and email_verified_at are deliberately NOT here,
    // so a request can never set them (mass-assignment protection).
    protected $fillable = ['name', 'email', 'password', 'university'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed', // plain passwords are hashed automatically
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function verification(): HasOne
    {
        return $this->hasOne(StudentVerification::class);
    }
}