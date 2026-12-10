<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $rawFilter = $request->query('status');
        $filter = is_string($rawFilter) && in_array($rawFilter, ['all', 'active', 'archived'], true)
            ? $rawFilter
            : 'all';

        $query = Product::withCount([
            'orders',
            'blockingOrders as blocking_orders_count',
            'testimonials',
        ])->latest();
        if ($filter === 'active') {
            $query->active();
        } elseif ($filter === 'archived') {
            $query->archived();
        }

        $products = $query->paginate(15)->withQueryString();
        $totalCount = Product::count();
        $activeCount = Product::active()->count();
        $archivedCount = Product::archived()->count();

        return view('admin.products', compact(
            'products',
            'filter',
            'totalCount',
            'activeCount',
            'archivedCount'
        ));
    }

    public function create()
    {
        return view('admin.product-form', ['product' => new Product]);
    }

    public function store(ProductRequest $request)
    {
        [$data] = $this->handleImages($request, $this->syncAvailability($request->validated()));
        $data['slug'] = Str::slug($data['nama']) . '-' . Str::lower(Str::random(5));

        Product::create($data);

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        return view('admin.product-form', compact('product'));
    }

    public function update(ProductRequest $request, Product $product)
    {
        [$data, $oldImages] = $this->handleImages($request, $this->syncAvailability($request->validated(), $product), $product);
        $data['slug'] = $product->slug;

        $product->update($data);

        foreach ($oldImages as $oldPath) {
            $usedElsewhere = Product::where('id', '!=', $product->id)
                ->where(function ($query) use ($oldPath) {
                    $query->where('gambar', $oldPath)
                        ->orWhere('gambar2', $oldPath)
                        ->orWhere('gambar3', $oldPath);
                })
                ->exists();

            if (! $usedElsewhere) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function archive(Product $product)
    {
        $product->is_archived = true;
        $product->save();

        return back()->with('success', 'Produk berhasil diarsipkan dan disembunyikan dari katalog publik.');
    }

    public function restore(Product $product)
    {
        $product->is_archived = false;
        $product->save();

        return back()->with('success', 'Produk berhasil diaktifkan kembali.');
    }

    public function destroy(Product $product)
    {
        $result = DB::transaction(function () use ($product) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $orders = Order::where('product_id', $locked->id)->lockForUpdate()->get();

            $hasBlockingOrder = $orders->contains(function (Order $order) {
                return in_array($order->status, Product::BLOCKING_ORDER_STATUSES, true)
                    || in_array($order->payment_status, Product::BLOCKING_PAYMENT_STATUSES, true);
            });

            if ($locked->status !== 'tersedia' || $hasBlockingOrder) {
                return null;
            }

            $orderIds = $orders->pluck('id')->all();
            $deletedTestimonials = 0;

            if ($orderIds !== []) {
                $deletedTestimonials = Testimonial::whereIn('order_id', $orderIds)->delete();
                Order::whereIn('id', $orderIds)->delete();
            }

            $imagePaths = collect([$locked->gambar, $locked->gambar2, $locked->gambar3])
                ->filter()
                ->unique()
                ->values();

            foreach ($imagePaths as $path) {
                $usedElsewhere = Product::where('id', '!=', $locked->id)
                    ->where(function ($query) use ($path) {
                        $query->where('gambar', $path)
                            ->orWhere('gambar2', $path)
                            ->orWhere('gambar3', $path);
                    })
                    ->exists();

                if (! $usedElsewhere) {
                    Storage::disk('public')->delete($path);
                }
            }

            $locked->delete();

            return [
                'orders' => count($orderIds),
                'testimonials' => $deletedTestimonials,
            ];
        });

        if ($result === null) {
            return back()->withErrors([
                'product' => 'Produk tidak dapat dihapus karena masih memiliki pesanan aktif atau transaksi selesai.',
            ]);
        }

        return back()->with(
            'success',
            "Produk berhasil dihapus permanen ({$result['orders']} pesanan dibatalkan dan {$result['testimonials']} testimoni terkait ikut dihapus)."
        );
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<int, string>}
     */
    private function handleImages(ProductRequest $request, array $data, ?Product $existing = null): array
    {
        $oldToDelete = [];

        foreach (['gambar', 'gambar2', 'gambar3'] as $field) {
            if ($request->hasFile($field)) {
                $newPath = $request->file($field)->store('products', 'public');
                if ($newPath) {
                    if ($existing && $existing->$field && $existing->$field !== $newPath) {
                        $oldToDelete[] = $existing->$field;
                    }
                    $data[$field] = $newPath;
                }
            }
        }

        return [$data, $oldToDelete];
    }

    private function syncAvailability(array $data, ?Product $existing = null): array
    {
        $status = $data['status'] ?? 'tersedia';
        $stok = (int) ($data['stok'] ?? 0);

        if ($status === 'terjual' || $stok < 1) {
            $data['status'] = 'terjual';
            $data['stok'] = 0;
            $data['sold_at'] = $existing?->sold_at ?? now();
        } else {
            $data['status'] = 'tersedia';
            $data['sold_at'] = null;
        }

        return $data;
    }
}
