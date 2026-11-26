<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StorefrontController extends Controller
{
    public function page(Request $request, ?string $path = null)
    {
        $path = '/'.trim($path ?? '', '/');
        if ($path === '/index.html' || $path === '/index.php') {
            return redirect('/');
        }
        $page = DB::table('pages')->where('path', $path)->first();
        abort_unless($page, 404);
        return response($page->content_html)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function productInCollection(Request $request, string $collection, string $slug)
    {
        return $this->product($request, $slug);
    }

    public function product(Request $request, string $slug)
    {
        $product = DB::table('products')->where('slug', $slug)->first();
        abort_unless($product, 404);
        $page = DB::table('pages')->where('path', $product->source_path)->first();
        if ($page && $product->has_full_details) {
            return response($page->content_html)->header('Content-Type', 'text/html; charset=UTF-8');
        }
        return view('catalog.product', ['product' => $product]);
    }

    public function search(Request $request)
    {
        $query = mb_substr(trim((string) $request->query('q', '')), 0, 200);
        $products = DB::table('products')
            ->when($query !== '', fn ($builder) => $builder->where('title', 'like', '%'.$query.'%'))
            ->orderBy('title')->paginate(24)->withQueryString();
        return view('catalog.search', compact('query', 'products'));
    }
}
