<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $hasPaymentStatus = Schema::hasColumn('orders', 'payment_status');
        $hasVerifiedAt = Schema::hasColumn('orders', 'payment_verified_at');
        $hasProofUploadedAt = Schema::hasColumn('orders', 'payment_proof_uploaded_at');

        $unreadNotificationsCount = Schema::hasTable('notifications')
            ? $request->user()->unreadNotifications()->count()
            : 0;

        $awaitingPaymentOrders = $hasPaymentStatus
            ? Order::where('payment_status', 'menunggu_pembayaran')->where('status', '!=', 'batal')->count()
            : Order::where('status', 'menunggu')->count();

        $awaitingVerificationOrders = $hasPaymentStatus
            ? Order::where('payment_status', 'menunggu_verifikasi')->where('status', '!=', 'batal')->count()
            : Order::where('status', 'menunggu_verifikasi')->count();

        // Grafik transaksi 7 hari terakhir dari data aktual database.
        $startDate = now()->subDays(6)->startOfDay();
        $recentWeekOrders = Order::where('created_at', '>=', $startDate)
            ->get(['id', 'harga', 'status', 'created_at']);

        $salesChart = [];
        $maxDayCount = 0;
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $key = $day->format('Y-m-d');
            $dayOrders = $recentWeekOrders->filter(fn (Order $o) => $o->created_at?->format('Y-m-d') === $key);
            $count = $dayOrders->count();
            $dayRevenue = $dayOrders->whereIn('status', ['dibayar', 'diproses', 'selesai'])->sum('harga');
            $maxDayCount = max($maxDayCount, $count);
            $salesChart[] = [
                'label' => $day->format('d/m'),
                'count' => $count,
                'revenue' => $dayRevenue,
            ];
        }
        $hasSalesData = $recentWeekOrders->isNotEmpty();

        $recentPayments = $hasProofUploadedAt
            ? Order::with(['user', 'product'])
                ->where(function ($q) {
                    $q->whereNotNull('payment_proof_uploaded_at')
                        ->orWhereIn('payment_status', ['menunggu_verifikasi', 'dibayar']);
                })
                ->latest('updated_at')
                ->take(5)
                ->get()
            : Order::with(['user', 'product'])->whereIn('status', ['dibayar', 'selesai'])->latest()->take(5)->get();

        $recentVerifications = $hasVerifiedAt
            ? Order::with(['user', 'product', 'verifiedBy'])
                ->whereNotNull('payment_verified_at')
                ->latest('payment_verified_at')
                ->take(5)
                ->get()
            : collect();

        return view('admin.dashboard', [
            'totalProducts' => Product::count(),
            'totalOrders' => Order::count(),
            'awaitingPaymentOrders' => $awaitingPaymentOrders,
            'awaitingVerificationOrders' => $awaitingVerificationOrders,
            'completedOrders' => Order::where('status', 'selesai')->count(),
            'revenue' => Order::whereIn('status', ['dibayar', 'diproses', 'selesai'])->sum('harga'),
            'recentOrders' => Order::with(['user', 'product'])->latest()->take(5)->get(),
            'recentPayments' => $recentPayments,
            'recentVerifications' => $recentVerifications,
            'salesChart' => $salesChart,
            'maxDayCount' => max(1, $maxDayCount),
            'hasSalesData' => $hasSalesData,
            'unreadNotificationsCount' => $unreadNotificationsCount,
        ]);
    }

    public function orders(Request $request)
    {
        $rawSearch = $request->query('q');
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $rawStatus = $request->query('status');
        $statusFilter = is_string($rawStatus) && array_key_exists($rawStatus, Order::STATUS_LABELS) ? $rawStatus : '';

        $rawPaymentStatus = $request->query('payment_status');
        $paymentFilter = is_string($rawPaymentStatus) && array_key_exists($rawPaymentStatus, Order::PAYMENT_STATUS_LABELS)
            ? $rawPaymentStatus
            : '';

        $query = Order::with(['user', 'product'])->latest();

        if ($search !== '') {
            $hasBuyerCols = Schema::hasColumn('orders', 'buyer_name');
            $query->where(function ($sub) use ($search, $hasBuyerCols) {
                $sub->where('kode_order', 'like', '%' . $search . '%')
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%' . $search . '%')->orWhere('email', 'like', '%' . $search . '%'))
                    ->orWhereHas('product', fn ($p) => $p->where('nama', 'like', '%' . $search . '%'));

                if ($hasBuyerCols) {
                    $sub->orWhere('buyer_name', 'like', '%' . $search . '%')
                        ->orWhere('buyer_email', 'like', '%' . $search . '%');
                }
            });
        }

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        if ($paymentFilter !== '' && Schema::hasColumn('orders', 'payment_status')) {
            $query->where('payment_status', $paymentFilter);
        }

        $orders = $query->paginate(15)->withQueryString();

        return view('admin.transactions', compact('orders', 'search', 'statusFilter', 'paymentFilter'));
    }

    public function showOrder(Order $order)
    {
        $order->loadMissing(['user', 'product', 'verifiedBy', 'testimonial']);

        $hasProof = Schema::hasColumn('orders', 'payment_proof')
            && filled($order->payment_proof)
            && Storage::disk(config('store.payment_proof_disk', 'local'))->exists($order->payment_proof);

        return view('admin.transaction-detail', [
            'order' => $order,
            'hasProof' => $hasProof,
            'methodDetails' => $order->paymentMethodDetails(),
        ]);
    }

    public function approvePayment(Request $request, Order $order)
    {
        $result = DB::transaction(function () use ($request, $order) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === 'batal' || $lockedOrder->payment_status === 'dibatalkan') {
                return 'cancelled';
            }

            if ($lockedOrder->payment_status === 'dibayar' || $lockedOrder->status === 'selesai') {
                return 'already_paid';
            }

            $disk = (string) config('store.payment_proof_disk', 'local');
            if (
                ! Schema::hasColumn('orders', 'payment_proof')
                || blank($lockedOrder->payment_proof)
                || ! Storage::disk($disk)->exists($lockedOrder->payment_proof)
            ) {
                return 'missing_proof';
            }

            $lockedOrder->payment_status = 'dibayar';
            if (Schema::hasColumn('orders', 'payment_verified_at')) {
                $lockedOrder->payment_verified_at = now();
            }
            if (Schema::hasColumn('orders', 'verified_by')) {
                $lockedOrder->verified_by = $request->user()->id;
            }
            if (Schema::hasColumn('orders', 'payment_rejection_reason')) {
                $lockedOrder->payment_rejection_reason = null;
            }
            if (in_array($lockedOrder->status, ['menunggu', 'menunggu_verifikasi'], true)) {
                $lockedOrder->status = 'dibayar';
            }

            $lockedOrder->save();

            return 'approved';
        });

        if ($result === 'cancelled') {
            return back()->withErrors(['order' => 'Pesanan yang sudah dibatalkan tidak dapat disetujui.']);
        }

        if ($result === 'already_paid') {
            return back()->withErrors(['order' => 'Pembayaran untuk pesanan ini sudah diverifikasi sebelumnya.']);
        }

        if ($result === 'missing_proof') {
            return back()->withErrors(['order' => 'Pembayaran tidak dapat disetujui karena bukti pembayaran belum diunggah atau file bukti tidak ditemukan di penyimpanan.']);
        }

        $this->markOrderNotificationsRead($order->id);

        $order->loadMissing('user');
        if ($order->user) {
            app(WebPushService::class)->sendToUser($order->user, [
                'title' => 'Pembayaran Diverifikasi',
                'body' => "Pembayaran untuk pesanan {$order->kode_order} telah diverifikasi admin.",
                'url' => route('orders.success', $order, false),
                'tag' => "buyer-paid-{$order->id}",
            ]);
        }

        return back()->with('success', 'Pembayaran diverifikasi dan disetujui.');
    }

    public function rejectPayment(Request $request, Order $order)
    {
        $data = $request->validate([
            'reason' => 'required|string|min:5|max:500',
        ], [
            'reason.required' => 'Alasan penolakan wajib diisi.',
            'reason.min' => 'Alasan penolakan minimal 5 karakter.',
            'reason.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $rejected = DB::transaction(function () use ($order, $data) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (
                in_array($lockedOrder->status, ['selesai', 'batal'], true)
                || in_array($lockedOrder->payment_status, ['dibayar', 'dibatalkan'], true)
            ) {
                return false;
            }

            $lockedOrder->payment_status = 'ditolak';
            $lockedOrder->status = 'menunggu';
            if (Schema::hasColumn('orders', 'payment_rejection_reason')) {
                $lockedOrder->payment_rejection_reason = trim($data['reason']);
            }
            if (Schema::hasColumn('orders', 'payment_proof_notified_at')) {
                $lockedOrder->payment_proof_notified_at = null;
            }
            if (Schema::hasColumn('orders', 'payment_verified_at')) {
                $lockedOrder->payment_verified_at = null;
            }
            if (Schema::hasColumn('orders', 'verified_by')) {
                $lockedOrder->verified_by = null;
            }

            $lockedOrder->save();

            return true;
        });

        if (! $rejected) {
            return back()->withErrors(['order' => 'Pembayaran yang sudah diverifikasi atau pesanan selesai/dibatalkan tidak dapat ditolak.']);
        }

        $this->markOrderNotificationsRead($order->id);

        $order->loadMissing('user');
        if ($order->user) {
            $safeReason = WebPushService::sanitizeReason($data['reason']);
            app(WebPushService::class)->sendToUser($order->user, [
                'title' => 'Bukti Pembayaran Ditolak',
                'body' => "Pesanan {$order->kode_order} perlu unggah ulang bukti. Alasan: {$safeReason}",
                'url' => route('orders.payment', $order, false),
                'tag' => "buyer-rejected-{$order->id}",
            ]);
        }

        return back()->with('success', 'Bukti pembayaran ditolak. Pembeli dapat mengunggah ulang bukti yang valid.');
    }

    public function updateOrder(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => 'required|in:menunggu,menunggu_verifikasi,dibayar,diproses,selesai,batal',
            'payment_status' => 'nullable|in:menunggu_pembayaran,menunggu_verifikasi,dibayar,ditolak,dibatalkan',
        ]);

        if ($data['status'] === 'selesai' && isset($data['payment_status']) && $data['payment_status'] !== 'dibayar') {
            return back()->withErrors(['payment_status' => 'Pesanan berstatus Selesai harus memiliki status pembayaran Dibayar.']);
        }

        if ($data['status'] === 'batal' && isset($data['payment_status']) && $data['payment_status'] !== 'dibatalkan') {
            return back()->withErrors(['payment_status' => 'Pesanan yang dibatalkan harus memiliki status pembayaran Dibatalkan.']);
        }

        $outcome = DB::transaction(function () use ($request, $order, $data) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $previousStatus = $lockedOrder->status;
            $previousPaymentStatus = $lockedOrder->payment_status;

            if (
                $lockedOrder->payment_status === 'dibayar'
                && isset($data['payment_status'])
                && $data['payment_status'] !== 'dibayar'
                && $data['status'] !== 'batal'
            ) {
                return 'cannot_downgrade_paid';
            }

            $lockedOrder->status = $data['status'];

            $paymentStatus = $data['payment_status'] ?? match ($data['status']) {
                'menunggu' => 'menunggu_pembayaran',
                'menunggu_verifikasi' => 'menunggu_verifikasi',
                'dibayar', 'diproses', 'selesai' => 'dibayar',
                'batal' => 'dibatalkan',
            };
            $lockedOrder->payment_status = $paymentStatus;

            if ($paymentStatus === 'dibayar') {
                if (Schema::hasColumn('orders', 'payment_verified_at') && $lockedOrder->payment_verified_at === null) {
                    $lockedOrder->payment_verified_at = now();
                }
                if (Schema::hasColumn('orders', 'verified_by') && $lockedOrder->verified_by === null) {
                    $lockedOrder->verified_by = $request->user()->id;
                }
            }

            $lockedOrder->save();

            $product = Product::whereKey($lockedOrder->product_id)->lockForUpdate()->first();
            if ($product) {
                if ($data['status'] === 'selesai') {
                    $product->status = 'terjual';
                    $product->stok = 0;
                    $product->sold_at = now();
                    $product->save();
                } elseif ($data['status'] === 'batal') {
                    $hasOtherActiveOrSold = Order::where('product_id', $product->id)
                        ->where('id', '!=', $lockedOrder->id)
                        ->whereIn('status', [...Order::ACTIVE_STATUSES, 'selesai'])
                        ->exists();

                    if (! $hasOtherActiveOrSold && ($previousStatus === 'selesai' || $product->status === 'terjual')) {
                        $product->status = 'tersedia';
                        $product->stok = max(1, (int) $product->stok);
                        $product->sold_at = null;
                        $product->save();
                    }
                }
            }

            return [
                'result' => 'updated',
                'became_completed' => $previousStatus !== 'selesai' && $lockedOrder->status === 'selesai',
                'became_paid' => $previousPaymentStatus !== 'dibayar' && $lockedOrder->payment_status === 'dibayar',
            ];
        });

        if ($outcome === 'cannot_downgrade_paid') {
            return back()->withErrors(['payment_status' => 'Pembayaran yang sudah diverifikasi dibayar tidak dapat diturunkan statusnya secara langsung.']);
        }

        if (is_array($outcome)) {
            $order->refresh();
            $order->loadMissing('user');

            if ($order->user) {
                if (! empty($outcome['became_completed'])) {
                    app(WebPushService::class)->sendToUser($order->user, [
                        'title' => 'Pesanan Selesai',
                        'body' => "Pesanan {$order->kode_order} telah selesai diproses. Terima kasih telah berbelanja!",
                        'url' => route('orders.success', $order, false),
                        'tag' => "buyer-completed-{$order->id}",
                    ]);
                } elseif (! empty($outcome['became_paid'])) {
                    app(WebPushService::class)->sendToUser($order->user, [
                        'title' => 'Pembayaran Diverifikasi',
                        'body' => "Pembayaran untuk pesanan {$order->kode_order} telah diverifikasi admin.",
                        'url' => route('orders.success', $order, false),
                        'tag' => "buyer-paid-{$order->id}",
                    ]);
                }
            }
        }

        return back()->with('success', 'Status pesanan dan pembayaran diperbarui.');
    }

    public function notifications(Request $request)
    {
        $tableReady = Schema::hasTable('notifications');
        $notifications = $tableReady
            ? $request->user()->notifications()->latest()->paginate(20)
            : collect();

        return view('admin.notifications', compact('notifications', 'tableReady'));
    }

    public function markNotificationRead(Request $request, string $id)
    {
        if (! Schema::hasTable('notifications')) {
            return back();
        }

        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        $orderId = $notification->data['order_id'] ?? null;
        if (is_numeric($orderId) && Order::whereKey((int) $orderId)->exists()) {
            return redirect()->route('admin.orders.show', (int) $orderId);
        }

        return redirect()->route('admin.notifications.index')->with('success', 'Notifikasi ditandai telah dibaca.');
    }

    public function markAllNotificationsRead(Request $request)
    {
        if (Schema::hasTable('notifications')) {
            $request->user()->unreadNotifications()->update(['read_at' => now()]);
        }

        return back()->with('success', 'Semua notifikasi ditandai telah dibaca.');
    }

    public function testimonials()
    {
        $testimonials = Testimonial::with(['user', 'order.product'])->latest()->paginate(15);

        return view('admin.testimonial', compact('testimonials'));
    }

    public function toggleTestimonial(Testimonial $testimonial)
    {
        $testimonial->update(['is_visible' => ! $testimonial->is_visible]);

        return back()->with('success', 'Visibilitas testimoni diperbarui.');
    }

    public function deleteTestimonial(Testimonial $testimonial)
    {
        $testimonial->delete();

        return back()->with('success', 'Testimoni dihapus.');
    }

    public function messages()
    {
        $messages = DB::table('messages')->latest()->paginate(15);

        return view('admin.messages', compact('messages'));
    }

    public function users()
    {
        $users = User::withCount('orders')->latest()->paginate(15);

        return view('admin.users', compact('users'));
    }

    private function markOrderNotificationsRead(int $orderId): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $matchingIds = DB::table('notifications')
            ->whereNull('read_at')
            ->where('type', \App\Notifications\PaymentProofSubmittedNotification::class)
            ->get(['id', 'data'])
            ->filter(function (object $row) use ($orderId) {
                $decoded = json_decode((string) $row->data, true);

                return is_array($decoded) && isset($decoded['order_id']) && (int) $decoded['order_id'] === $orderId;
            })
            ->pluck('id')
            ->all();

        if ($matchingIds !== []) {
            DB::table('notifications')->whereIn('id', $matchingIds)->update(['read_at' => now()]);
        }
    }
}
