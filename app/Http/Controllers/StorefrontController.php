<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Testimonial;
use Illuminate\Http\Request;

class StorefrontController extends Controller
{
    public function home()
    {
        $testimonials = Testimonial::with('user')
            ->where('is_visible', true)
            ->latest()
            ->take(6)
            ->get();

        $products = Product::active()
            ->with(['orders' => fn ($q) => $q->whereIn('status', Order::ACTIVE_STATUSES)])
            ->latest()
            ->take(6)
            ->get();

        return view('pages.home', compact('testimonials', 'products'));
    }

    public function catalog(Request $request, ?string $game = null)
    {
        $query = Product::active()->with(['orders' => fn ($q) => $q->whereIn('status', Order::ACTIVE_STATUSES)]);
        $rawGame = $request->query('game');
        $selectedGame = $game ?? (is_string($rawGame) && $rawGame !== '' ? $rawGame : null);

        if (in_array($selectedGame, ['ff', 'ml'], true)) {
            $query->where('game', $selectedGame);
        }

        $rawSearch = $request->query('q');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';
        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('nama', 'like', '%' . $search . '%')
                    ->orWhere('rank', 'like', '%' . $search . '%');
            });
        }

        $rawPrice = $request->query('price');
        $price = is_string($rawPrice) ? $rawPrice : '';
        if ($price === 'under100') {
            $query->where('harga', '<', 100000);
        } elseif ($price === '100to500') {
            $query->whereBetween('harga', [100000, 500000]);
        } elseif ($price === 'over500') {
            $query->where('harga', '>', 500000);
        }

        $products = $query
            ->orderByRaw("CASE WHEN status = 'tersedia' AND stok > 0 THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return view('pages.catalog', compact('products', 'game'));
    }

    public function detail(Product $product)
    {
        abort_if($product->is_archived, 404);

        $product->load(['orders' => fn ($q) => $q->whereIn('status', Order::ACTIVE_STATUSES)]);

        $related = Product::active()
            ->with(['orders' => fn ($q) => $q->whereIn('status', Order::ACTIVE_STATUSES)])
            ->where('game', $product->game)
            ->where('id', '!=', $product->id)
            ->latest()
            ->take(4)
            ->get();

        return view('pages.detail', compact('product', 'related'));
    }

    public function testimonials()
    {
        $testimonials = Testimonial::with('user')->where('is_visible', true)->latest()->paginate(12);
        $average = Testimonial::where('is_visible', true)->avg('rating');
        $count = Testimonial::where('is_visible', true)->count();

        return view('pages.testimonials', compact('testimonials', 'average', 'count'));
    }
}
