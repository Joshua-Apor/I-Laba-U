<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

class Customer extends Authenticatable
{
    use SoftDeletes;

    protected $table = 'customers';

    protected $primaryKey = 'customer_id';

    public $timestamps = false;

    protected $fillable = ['name', 'contact_number', 'email', 'password'];

    protected $hidden = ['password'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * Default password given to customers created by staff: the name without
     * spaces followed by 123 (e.g. "Maria Santos" => "MariaSantos123").
     */
    public static function defaultPasswordFor(string $name): string
    {
        return preg_replace('/\s+/u', '', $name).'123';
    }

    public function hasDefaultPassword(): bool
    {
        return $this->password !== null
            && Hash::check(self::defaultPasswordFor((string) $this->name), $this->password);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id', 'customer_id');
    }
}
