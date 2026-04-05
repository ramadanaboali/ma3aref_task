<?php

namespace App\Http\Controllers;

use App\Models\Playlist;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $category = $request->string('category')->trim()->toString();

        $query = Playlist::query()->orderByDesc('created_at');
        if ($category !== '') {
            $query->where('category', $category);
        }

        $playlists = $query->paginate(16)->withQueryString();

        $categories = Playlist::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $categoryCounts = Playlist::query()
            ->selectRaw('category, COUNT(*) as cnt')
            ->groupBy('category')
            ->orderBy('category')
            ->pluck('cnt', 'category');

        $totalPlaylists = Playlist::query()->count();
        $totalCategories = $categories->count();

        return view('home', [
            'playlists' => $playlists,
            'categories' => $categories,
            'categoryCounts' => $categoryCounts,
            'totalPlaylists' => $totalPlaylists,
            'totalCategories' => $totalCategories,
            'filterCategory' => $category,
        ]);
    }
}
