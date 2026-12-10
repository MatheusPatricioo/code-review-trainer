<?php

declare(strict_types=1);

namespace App\Modules\Users\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property string $street
 * @property string $city
 * @property string $state
 * @property string $postal_code
 * @property bool $is_default
 */
class Address extends Model
{
    protected $fillable = ['user_id', 'street', 'city', 'state', 'postal_code', 'is_default'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }
}
