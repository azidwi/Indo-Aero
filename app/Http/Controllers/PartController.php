<?php

namespace App\Http\Controllers;

use App\Models\Part;
use Illuminate\Http\Request;

class PartController extends Controller
{
    /** Katalog untuk Customer: pencarian + filter kategori. */
    public function home(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $category = (string) $request->query('category', '');

        $categories = config('catalog.categories');
        if ($category !== 'other' && ! isset($categories[$category])) {
            $category = '';
        }

        $parts = Part::search($search)
            ->when($category, fn ($q) => $q->where('category', $category))
            ->orderBy('part_number')
            ->paginate(21)
            ->withQueryString();

        // Jumlah part per kategori (ikut pencarian, supaya angka di kartu sesuai hasil)
        $counts = Part::search($search)->selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category');

        return view('home', [
            'parts'      => $parts,
            'search'     => $search,
            'category'   => $category,
            'categories' => $categories,
            'other'      => config('catalog.other'),
            'counts'     => $counts,
            'totalAll'   => $counts->sum(),
        ]);
    }
}
