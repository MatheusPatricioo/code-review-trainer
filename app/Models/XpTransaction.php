<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Level;
use App\Enums\Track;
use App\Enums\XpReason;
use App\Enums\XpSource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One XP gain or loss (spec 9.2).
 *
 * @property int $id
 * @property Track $track
 * @property Level $level
 * @property XpSource $source
 * @property int $source_id
 * @property int $amount
 * @property XpReason $reason
 * @property int $bonus
 * @property int $balance_after
 * @property Carbon $created_at
 */
#[Fillable(['track', 'level', 'source', 'source_id', 'amount', 'reason', 'bonus', 'balance_after'])]
class XpTransaction extends Model
{
    protected function casts(): array
    {
        return [
            'track' => Track::class,
            'level' => Level::class,
            'source' => XpSource::class,
            'source_id' => 'integer',
            'amount' => 'integer',
            'reason' => XpReason::class,
            'bonus' => 'integer',
            'balance_after' => 'integer',
        ];
    }
}
