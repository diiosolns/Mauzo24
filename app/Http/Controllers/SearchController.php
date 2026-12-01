<?php

namespace App\Http\Controllers;

use App\Services\Search\GlobalSearch;
use App\Services\Tenancy\BusinessContext;
use Illuminate\Http\Request;

/** Phase 8 — global search (top navigation dropdown and a full results page). */
class SearchController extends Controller
{
    public function __invoke(Request $request, GlobalSearch $search, BusinessContext $context)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = trim((string) ($data['q'] ?? ''));
        $bid = $context->idOrFail();
        $wantsJson = $request->expectsJson() || $request->boolean('json');
        $groups = $search->search($request->user(), $bid, $term, $wantsJson ? GlobalSearch::PER_GROUP : 25);

        if ($wantsJson) {
            return response()->json([
                'query' => $term,
                'groups' => $groups,
                'empty' => mb_strlen($term) >= 2 && $groups === [] ? __('No results for ":q".', ['q' => $term]) : null,
                'all_url' => route('search', ['q' => $term]),
            ]);
        }

        return view('search.index', ['term' => $term, 'groups' => $groups]);
    }
}
