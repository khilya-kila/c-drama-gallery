<?php

namespace App\Http\Controllers;

use App\Http\Requests\LibraryFilterRequest;
use App\Models\LibraryEntry;
use App\Support\DiaryPresenter;
use App\Support\DramaLibraryQuery;
use Illuminate\Http\JsonResponse;

class DramaSearchController extends Controller
{
    public function __invoke(LibraryFilterRequest $request): JsonResponse
    {
        $filters = $request->normalizedFilters();

        $results = DramaLibraryQuery::build($request->user(), $filters)
            ->limit(10)
            ->get()
            ->map(fn (LibraryEntry $entry) => DiaryPresenter::dramaFromEntry($entry))
            ->values();

        return response()->json([
            'query' => $filters['q'],
            'results' => $results,
            'total' => DramaLibraryQuery::build($request->user(), $filters)->count(),
        ]);
    }
}
