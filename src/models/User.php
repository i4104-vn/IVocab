<?php
declare(strict_types=1);

namespace App\Models;

use App\Apps\Engine\Database\Model;

final class User extends Model
{
    protected static string $table = 'users';
    protected static array $fillable = ['name', 'email', 'password_hash'];

    /**
     * Expose only the safe public attributes of the user.
     *
     * @return array User attributes excluding the password hash.
     */
    public function toArray(): array
    {
        return array_intersect_key(parent::toArray(), array_flip(['id', 'name', 'email', 'created_at', 'updated_at']));
    }
}
