<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teaching;

use App\Data\MistakeSummaryFilter;
use App\Http\Controllers\Controller;
use App\Repositories\MistakeSummaryRepository;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Meus erros" (spec, section 8.1): my mistake summaries, with filters and what was already overcome.
 */
final class MistakeController extends Controller
{
    public function index(Request $request, MistakeSummaryRepository $summaries): View
    {
        $validated = $request->validate([
            'domain' => ['nullable', 'string', 'max:100'],
            'topic' => ['nullable', 'string', 'max:200'],
            'overcome' => ['nullable', 'in:yes,no'],
        ]);

        $filter = new MistakeSummaryFilter(
            $validated['domain'] ?? null,
            $validated['topic'] ?? null,
            isset($validated['overcome']) ? $validated['overcome'] === 'yes' : null,
        );

        return view('mistakes.index', [
            'summaries' => $summaries->matching($filter),
            'domains' => $summaries->domains(),
            'topics' => $summaries->topics(),
            'filter' => $filter,
        ]);
    }
}
