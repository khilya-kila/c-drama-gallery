<?php

namespace App\Http\Controllers;

use App\Models\LibraryEntry;
use App\Models\Ost;
use App\Models\Quote;
use App\Support\DiaryPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuotesOstController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $quotes = Quote::query()
            ->where('user_id', $user->id)
            ->with('drama')
            ->latest('id')
            ->get()
            ->map(fn (Quote $quote) => DiaryPresenter::quote($quote))
            ->values();

        $osts = Ost::query()
            ->where('user_id', $user->id)
            ->with('drama')
            ->latest('id')
            ->get()
            ->map(fn (Ost $ost) => DiaryPresenter::ost($ost))
            ->values();

        $dramas = LibraryEntry::query()
            ->where('user_id', $user->id)
            ->with('drama')
            ->get()
            ->map(fn (LibraryEntry $entry) => [
                'id' => $entry->drama->id,
                'title' => $entry->drama->english_title,
            ])
            ->sortBy('title')
            ->values();

        return Inertia::render('QuotesOst', [
            'quotes' => $quotes,
            'osts' => $osts,
            'dramas' => $dramas,
        ]);
    }
}
