<?php

namespace App\Http\Controllers;

use App\Support\PublicCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    /** Indeks MK untuk pencarian di beranda tamu; URL berversi sehingga boleh disimpan browser selamanya. */
    public function index(Request $request)
    {
        $idx = PublicCatalog::index();
        $etag = '"'.$idx['v'].'"';
        $cache = $request->query('v') === $idx['v'] ? 'public, max-age=31536000, immutable' : 'public, max-age=0, must-revalidate';
        if (trim((string) $request->header('If-None-Match')) === $etag) {
            return response('', 304)->header('ETag', $etag)->header('Cache-Control', $cache);
        }

        return response()->json(['c' => $idx['c'], 'p' => $idx['p'], 'v' => $idx['v']])
            ->header('ETag', $etag)->header('Cache-Control', $cache);
    }

    /** Catat kata kunci tanpa hasil (tanpa identitas, tanpa IP). */
    public function miss(Request $request)
    {
        $term = mb_strtolower(trim(preg_replace('/[^\pL\pN ]+/u', ' ', (string) $request->input('q'))));
        $term = mb_substr(preg_replace('/\s+/', ' ', $term), 0, 40);
        if (mb_strlen($term) >= 3) {
            DB::table('search_misses')->upsert([['term' => $term, 'hits' => 1, 'last_at' => now()]], ['term'], ['hits' => DB::raw('hits + 1'), 'last_at' => now()]);
        }

        return response()->noContent();
    }
}
