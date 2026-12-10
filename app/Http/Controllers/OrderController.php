<?php

namespace App\Http\Controllers;

use App\Http\Requests\TestimonialRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Testimonial;
use App\Models\User;
use App\Notifications\PaymentProofSubmittedNotification;
use App\Services\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function checkout(Request $request, Product $product)
    {
        if ($product->is_archived) {
            return redirect()->route('accounts')
                ->withErrors(['product' => 'Produk ini sedang diarsipkan dan tidak tersedia untuk dibeli.']);
        }

        $mine = Order::where('product_id', $product->id)
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['menunggu', 'menunggu_verifikasi'])
            ->latest('id')
            ->first();

        if ($mine) {
            return redirect()->route('orders.payment', $mine)
                ->with('success', 'Kamu sudah punya pesanan aktif untuk akun ini. Lanjutkan proses pembayaran di bawah.');
        }

        if ($product->isSold() || Order::where('product_id', $product->id)->whereIn('status', Order::ACTIVE_STATUSES)->exists()) {
            return redirect()->route('accounts.show', $product->slug)
                ->withErrors(['product' => 'Akun ini sudah terjual atau sedang dipesan oleh pembeli lain.']);
        }

        return view('pages.checkout', [
            'product' => $product,
            'buyer' => $request->user(),
            'paymentMethods' => Order::configuredPaymentMethods(),
        ]);
    }

    public function store(Request $request, Product $product)
    {
        if ($product->is_archived) {
            return redirect()->route('accounts')
                ->withErrors(['product' => 'Produk ini sedang diarsipkan dan tidak tersedia untuk dibeli.']);
        }

        $existingMine = Order::where('product_id', $product->id)
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['menunggu', 'menunggu_verifikasi'])
            ->latest('id')
            ->first();

        if ($existingMine) {
            return redirect()->route('orders.payment', $existingMine)
                ->with('success', 'Kamu sudah punya pesanan aktif untuk akun ini. Lanjutkan proses pembayaran di bawah.');
        }

        $configuredMethods = array_keys(Order::configuredPaymentMethods());
        if ($configuredMethods === []) {
            return redirect()->route('checkout', $product)
                ->withErrors(['payment_method' => 'Checkout belum tersedia karena admin belum mengaktifkan metode pembayaran.']);
        }

        $validated = $request->validate([
            'buyer_name' => ['required', 'string', 'max:100'],
            'buyer_whatsapp' => ['required', 'string', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'payment_method' => ['required', 'string', Rule::in($configuredMethods)],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'buyer_name.required' => 'Nama pembeli wajib diisi.',
            'buyer_name.max' => 'Nama pembeli maksimal 100 karakter.',
            'buyer_whatsapp.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'buyer_whatsapp.regex' => 'Format nomor WhatsApp tidak valid (gunakan 9–20 digit angka).',
            'payment_method.required' => 'Pilih metode pembayaran.',
            'payment_method.in' => 'Metode pembayaran yang dipilih tidak tersedia atau belum aktif.',
        ]);

        $order = DB::transaction(function () use ($request, $product, $validated) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();

            if (
                $locked->is_archived
                || $locked->status !== 'tersedia'
                || $locked->stok < 1
                || Order::where('product_id', $locked->id)->whereIn('status', Order::ACTIVE_STATUSES)->lockForUpdate()->exists()
            ) {
                return null;
            }

            $user = $request->user();
            if (blank($user->phone)) {
                $user->phone = trim($validated['buyer_whatsapp']);
                $user->save();
            }

            $orderData = [
                'user_id' => $user->id,
                'product_id' => $locked->id,
                'buyer_name' => trim($validated['buyer_name']),
                'buyer_email' => $user->email,
                'buyer_whatsapp' => trim($validated['buyer_whatsapp']),
                'kode_order' => 'NS-' . now()->format('ymd') . '-' . Str::upper(Str::random(6)),
                'harga' => $locked->harga,
                'payment_method' => $validated['payment_method'],
                'payment_status' => 'menunggu_pembayaran',
                'status' => 'menunggu',
                'catatan' => isset($validated['catatan']) ? trim((string) $validated['catatan']) : null,
            ];

            if (Schema::hasColumn('orders', 'product_name')) {
                $orderData['product_name'] = $locked->nama;
            }
            if (Schema::hasColumn('orders', 'product_game')) {
                $orderData['product_game'] = $locked->game;
            }

            return Order::create($orderData);
        });

        if (! $order) {
            return redirect()->route('accounts.show', $product->slug)
                ->withErrors(['product' => 'Maaf, akun ini baru saja dipesan atau terjual kepada pengguna lain.']);
        }

        app(WebPushService::class)->sendToAdmins([
            'title' => 'Pesanan Baru Masuk',
            'body' => "Pesanan {$order->kode_order} baru dibuat dan menunggu pembayaran.",
            'url' => route('admin.orders.show', $order, false),
            'tag' => "admin-new-order-{$order->id}",
        ]);

        return redirect()->route('orders.payment', $order)
            ->with('success', 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran sesuai instruksi.');
    }

    public function payment(Request $request, Order $order)
    {
        abort_unless($request->user()->isAdmin() || $order->user_id === $request->user()->id, 403);
        $order->loadMissing('product');

        if ($order->status === 'batal' || $order->payment_status === 'dibatalkan') {
            return redirect()->route('orders.index')->withErrors(['order' => 'Pesanan ini telah dibatalkan.']);
        }

        if ($order->payment_status === 'dibayar' || in_array($order->status, ['dibayar', 'diproses', 'selesai'], true)) {
            return redirect()->route('orders.success', $order);
        }

        $hasProof = Schema::hasColumn('orders', 'payment_proof')
            && filled($order->payment_proof)
            && Storage::disk(config('store.payment_proof_disk', 'local'))->exists($order->payment_proof);

        return view('pages.payment', [
            'order' => $order,
            'methodDetails' => $order->paymentMethodDetails(),
            'qrisImageUrl' => $order->qrisImageUrl(),
            'hasProof' => $hasProof,
        ]);
    }

    public function uploadProof(Request $request, Order $order)
    {
        abort_unless($request->user()->isAdmin() || $order->user_id === $request->user()->id, 403);

        if ($order->status === 'batal' || $order->payment_status === 'dibatalkan') {
            return back()->withErrors(['payment_proof' => 'Pesanan ini sudah dibatalkan sehingga tidak dapat menerima bukti pembayaran.']);
        }

        if ($order->payment_status === 'dibayar' || $order->status === 'selesai') {
            return back()->withErrors(['payment_proof' => 'Pembayaran untuk pesanan ini sudah dikonfirmasi lunas.']);
        }

        if (! Schema::hasColumn('orders', 'payment_proof')) {
            return back()->withErrors(['payment_proof' => 'Fitur unggah bukti pembayaran belum aktif karena migration database belum dijalankan.']);
        }

        $request->validate([
            'payment_proof' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:3072',
            ],
        ], [
            'payment_proof.required' => 'Pilih file bukti pembayaran terlebih dahulu.',
            'payment_proof.file' => 'Bukti pembayaran harus berupa file gambar yang valid.',
            'payment_proof.mimes' => 'Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau WEBP.',
            'payment_proof.mimetypes' => 'Tipe file tidak valid. Hanya gambar JPG, PNG, atau WEBP yang diizinkan.',
            'payment_proof.max' => 'Ukuran file bukti pembayaran maksimal 3 MB.',
        ]);

        $disk = (string) config('store.payment_proof_disk', 'local');
        $directory = trim((string) config('store.payment_proof_directory', 'payment-proofs'), '/');
        $newPath = $request->file('payment_proof')->store($directory, $disk);

        if (! $newPath) {
            return back()->withErrors(['payment_proof' => 'Penyimpanan file bukti pembayaran gagal. Silakan coba lagi.']);
        }

        $oldPath = null;
        $shouldNotifyAdmin = false;

        try {
            $lockedOrder = DB::transaction(function () use ($order, $newPath, &$oldPath, &$shouldNotifyAdmin) {
                $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

                if (! $locked->canUploadPaymentProof()) {
                    return null;
                }

                $oldPath = $locked->payment_proof;

                // Hanya kirim notifikasi jika belum pernah dinotifikasi untuk pengajuan verifikasi saat ini.
                $shouldNotifyAdmin = $locked->payment_proof_notified_at === null;

                $locked->payment_proof = $newPath;
                $locked->payment_proof_uploaded_at = now();
                if ($shouldNotifyAdmin) {
                    $locked->payment_proof_notified_at = now();
                }
                $locked->payment_rejection_reason = null;
                $locked->payment_status = 'menunggu_verifikasi';

                if ($locked->status === 'menunggu') {
                    $locked->status = 'menunggu_verifikasi';
                }

                $locked->save();

                return $locked;
            });
        } catch (\Throwable $e) {
            Storage::disk($disk)->delete($newPath);
            throw $e;
        }

        if (! $lockedOrder) {
            Storage::disk($disk)->delete($newPath);

            return back()->withErrors(['payment_proof' => 'Pesanan ini tidak lagi dapat menerima bukti pembayaran.']);
        }

        if ($oldPath && $oldPath !== $newPath) {
            Storage::disk($disk)->delete($oldPath);
        }

        if ($shouldNotifyAdmin && Schema::hasTable('notifications')) {
            $admins = User::where('role', 'admin')->get();
            if ($admins->isNotEmpty()) {
                $lockedOrder->loadMissing(['product', 'user']);
                Notification::send($admins, new PaymentProofSubmittedNotification($lockedOrder));
            }
        }

        if ($shouldNotifyAdmin) {
            app(WebPushService::class)->sendToAdmins([
                'title' => 'Bukti Pembayaran Diterima',
                'body' => "Pesanan {$lockedOrder->kode_order} mengunggah bukti pembayaran dan menunggu verifikasi.",
                'url' => route('admin.orders.show', $lockedOrder, false),
                'tag' => "admin-proof-{$lockedOrder->id}",
            ]);
        }

        return redirect()->route('orders.payment', $order)
            ->with('success', 'Bukti pembayaran berhasil diunggah. Pesanan Anda sedang menunggu verifikasi admin.');
    }

    public function showProof(Request $request, Order $order)
    {
        abort_unless($request->user()->isAdmin() || $order->user_id === $request->user()->id, 403);

        if (! Schema::hasColumn('orders', 'payment_proof') || blank($order->payment_proof)) {
            abort(404);
        }

        $disk = (string) config('store.payment_proof_disk', 'local');
        if (! Storage::disk($disk)->exists($order->payment_proof)) {
            abort(404);
        }

        return Storage::disk($disk)->response($order->payment_proof, null, [
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function verifyPayment(Request $request, Order $order)
    {
        abort_unless($request->user()->isAdmin() || $order->user_id === $request->user()->id, 403);

        if ($order->status === 'batal' || $order->payment_status === 'dibatalkan') {
            return redirect()->route('orders.index')->withErrors(['order' => 'Pesanan ini telah dibatalkan.']);
        }

        if ($order->payment_status === 'dibayar' || in_array($order->status, ['dibayar', 'diproses', 'selesai'], true)) {
            return redirect()->route('orders.success', $order);
        }

        $hasProof = Schema::hasColumn('orders', 'payment_proof')
            && filled($order->payment_proof)
            && Storage::disk(config('store.payment_proof_disk', 'local'))->exists($order->payment_proof);

        if ($hasProof && $order->payment_status === 'menunggu_verifikasi') {
            return redirect()->route('orders.success', $order)
                ->with('success', 'Bukti pembayaran Anda sudah diterima dan sedang menunggu verifikasi admin.');
        }

        return redirect()->route('orders.payment', $order)
            ->withErrors(['payment_proof' => 'Silakan unggah bukti pembayaran terlebih dahulu di halaman ini.']);
    }

    public function success(Request $request, Order $order)
    {
        abort_unless($request->user()->isAdmin() || $order->user_id === $request->user()->id, 403);
        $order->loadMissing('product');

        if ($order->status === 'menunggu') {
            return redirect()->route('orders.payment', $order);
        }

        if ($order->status === 'batal') {
            return redirect()->route('orders.index')->withErrors(['order' => 'Pesanan ini telah dibatalkan.']);
        }

        return view('pages.success', compact('order'));
    }

    public function index(Request $request)
    {
        $orders = $request->user()->orders()->with(['product', 'testimonial'])->latest()->paginate(10);

        return view('pages.orders', compact('orders'));
    }

    public function testimonial(TestimonialRequest $request, Order $order)
    {
        Gate::authorize('create', [Testimonial::class, $order]);
        $data = $request->validated();
        $order->testimonial()->create(['user_id' => $request->user()->id, ...$data]);

        return back()->with('success', 'Terima kasih, testimoni berhasil dikirim.');
    }
}
