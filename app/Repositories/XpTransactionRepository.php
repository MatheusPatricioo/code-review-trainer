<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\XpAward;
use App\Enums\Level;
use App\Enums\Track;
use App\Enums\XpSource;
use App\Models\XpTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class XpTransactionRepository
{
    /**
     * The XP of a track and level since the moment I entered it (null: since always): the bar starts again at every level change.
     */
    public function balance(Track $track, Level $level, ?CarbonImmutable $since): int
    {
        return (int) ($this->ofLevel($track, $level, $since)->latest('id')->value('balance_after') ?? 0);
    }

    /**
     * @return list<XpTransaction>
     */
    public function history(Track $track, Level $level, ?CarbonImmutable $since): array
    {
        return $this->ofLevel($track, $level, $since)->oldest('id')->get()->all();
    }

    public function exists(XpSource $source, int $sourceId): bool
    {
        return XpTransaction::query()->where('source', $source)->where('source_id', $sourceId)->exists();
    }

    public function of(XpSource $source, int $sourceId): ?XpTransaction
    {
        return XpTransaction::query()->where('source', $source)->where('source_id', $sourceId)->first();
    }

    public function create(Track $track, Level $level, XpSource $source, int $sourceId, XpAward $award, int $balanceAfter): XpTransaction
    {
        return XpTransaction::query()->create([
            'track' => $track,
            'level' => $level,
            'source' => $source,
            'source_id' => $sourceId,
            'amount' => $award->amount,
            'reason' => $award->reason,
            'bonus' => $award->bonus,
            'balance_after' => $balanceAfter,
        ]);
    }

    /**
     * @return Builder<XpTransaction>
     */
    private function ofLevel(Track $track, Level $level, ?CarbonImmutable $since): Builder
    {
        return XpTransaction::query()
            ->where('track', $track)
            ->where('level', $level)
            ->when($since !== null, fn ($query) => $query->where('created_at', '>=', $since));
    }
}
