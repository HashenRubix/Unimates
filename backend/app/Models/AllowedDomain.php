<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AllowedDomain extends Model
{
    protected $fillable = ['domain', 'university_name'];

    /**
     * Find the allowed university for an email address.
     * Matches the exact domain (student.test) or any subdomain of it
     */
    public static function matchEmail(string $email): ?self
    {
        $host = Str::lower(Str::afterLast($email, '@'));

        if ($host === '') {
            return null;
        }

        return static::all()->first(
            fn (self $d) => $host === $d->domain || str_ends_with($host, '.'.$d->domain)
        );
    }
}