<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketplaceFlowTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'nama' => 'Akun Tes',
            'slug' => 'akun-tes-' . uniqid(),
            'game' => 'ff',
            'harga' => 150000,
            'stok' => 1,
            'rank' => 'Heroic',
            'level' => 40,
            'login_via' => 'Google',
            'status' => 'tersedia',
        ], $overrides));
    }

    private function admin(): User
    {
        $user = new User([
            'name' => 'Admin Tes',
            'email' => 'admin-' . uniqid() . '@example.com',
            'password' => 'password123',
        ]);
        $user->role = 'admin';
        $user->save();

        return $user;
    }

    private function buyerPayload(array $overrides = []): array
    {
        return array_merge([
            'buyer_name' => 'Pembeli Tes',
            'buyer_whatsapp' => '081234567890',
            'payment_method' => 'whatsapp_manual',
            'catatan' => 'Kirim via WA ya min',
        ], $overrides);
    }

    private function resetPaymentMethodsConfig(): void
    {
        foreach (['qris', 'dana', 'shopeepay', 'gopay', 'bank_jago', 'seabank'] as $method) {
            config([
                "store.payment_methods.{$method}.enabled" => true,
                "store.payment_methods.{$method}.account_number" => '',
                "store.payment_methods.{$method}.account_name" => '',
            ]);
        }
        config(['store.payment_methods.qris.qris_image' => '']);
    }

    public function test_public_storefront_pages_and_filters_render_cleanly(): void
    {
        $ff = $this->product(['nama' => 'Akun FF Sultan', 'game' => 'ff', 'harga' => 450000]);
        $ml = $this->product(['nama' => 'Akun ML Mythic', 'game' => 'ml', 'harga' => 80000]);

        $this->get(route('home'))->assertOk()->assertSee('Akun FF Sultan');
        $this->get(route('accounts'))->assertOk()->assertSee('Akun FF Sultan')->assertSee('Akun ML Mythic');
        $this->get(route('ff'))->assertOk()->assertSee('Akun FF Sultan')->assertDontSee('Akun ML Mythic');
        $this->get(route('ml'))->assertOk()->assertSee('Akun ML Mythic')->assertDontSee('Akun FF Sultan');
        $this->get(route('accounts', ['q' => 'Sultan', 'price' => '100to500']))->assertOk()->assertSee('Akun FF Sultan');
        $this->get(route('accounts', ['q' => ['malformed']]))->assertOk();
        $this->get(route('accounts.show', $ff->slug))->assertOk()->assertSee('Akun FF Sultan')->assertSee('Beli Sekarang');
        $this->get(route('how-to-buy'))->assertOk();
        $this->get(route('testimonials'))->assertOk();
        $this->get(route('contact'))->assertOk();
    }

    public function test_guest_is_redirected_from_checkout_to_login_and_role_cannot_be_mass_assigned(): void
    {
        $product = $this->product();

        $this->get(route('checkout', $product))->assertRedirect(route('login'));

        $response = $this->post(route('register.store'), [
            'name' => 'Pembeli Tes',
            'email' => 'pembeli@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
            'redirect_to' => 'https://evil.example/steal',
        ]);

        // Kembali ke halaman checkout yang dituju sebelum login, bukan external redirect.
        $response->assertRedirect(route('checkout', $product));
        $this->assertAuthenticated();
        $this->assertSame('user', auth()->user()->role);

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->post(route('login.store'), [
            'email' => 'pembeli@example.com',
            'password' => 'password123',
            'redirect_to' => 'https://evil.example/steal',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticated();
    }

    public function test_admin_login_flow_and_regular_user_access_control(): void
    {
        $user = User::create([
            'name' => 'User Biasa',
            'email' => 'user@example.com',
            'password' => 'password123',
        ]);
        $admin = $this->admin();

        // Guest dapat membuka /admin/login
        $this->get(route('admin.login'))->assertOk()->assertSee('Masuk Admin');

        // User biasa tidak dapat login sebagai admin melalui /admin/login
        $this->post(route('admin.login.store'), [
            'email' => 'user@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // User biasa yang sudah login ditolak mengakses dashboard dan /admin/login
        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.messages.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.login'))->assertForbidden();

        // Admin login lewat /admin/login -> diarahkan ke /admin/dashboard
        $this->post('/logout');
        $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_full_checkout_payment_confirmation_and_double_buy_protection(): void
    {
        Storage::fake('local');
        config([
            'store.payment_methods.dana.account_number' => '081234567890',
            'store.payment_methods.dana.account_name' => 'Kurone Store',
        ]);

        $user1 = User::create(['name' => 'Pembeli 1', 'email' => 'a@example.com', 'password' => 'password123']);
        $user2 = User::create(['name' => 'Pembeli 2', 'email' => 'b@example.com', 'password' => 'password123']);
        $product = $this->product(['harga' => 250000]);

        // 1. Pembeli 1 membuka checkout -> produk terbawa
        $this->actingAs($user1)
            ->get(route('checkout', $product))
            ->assertOk()
            ->assertSee($product->nama)
            ->assertSee('Rp250.000');

        // 2. Validasi WhatsApp wajib diisi
        $this->actingAs($user1)
            ->post(route('checkout.store', $product), $this->buyerPayload(['payment_method' => 'dana', 'buyer_whatsapp' => 'abc']))
            ->assertSessionHasErrors('buyer_whatsapp');

        // 3. Buat pesanan dengan payload harga palsu (harga=1) -> server tetap pakai harga DB (250000)
        $response = $this->actingAs($user1)
            ->post(route('checkout.store', $product), $this->buyerPayload(['payment_method' => 'dana', 'harga' => 1]));

        $this->assertDatabaseCount('orders', 1);
        $order = Order::firstOrFail();
        $this->assertSame(250000, $order->harga);
        $this->assertSame('menunggu', $order->status);
        $this->assertSame('menunggu_pembayaran', $order->payment_status);
        $this->assertSame('081234567890', $order->buyer_whatsapp);
        $response->assertRedirect(route('orders.payment', $order));

        // 4. Halaman pembayaran menampilkan nomor order & instruksi
        $this->actingAs($user1)
            ->get(route('orders.payment', $order))
            ->assertOk()
            ->assertSee($order->kode_order)
            ->assertSee('Menunggu Pembayaran');

        // 5. Pembeli lain mencoba checkout produk yang sama -> ditolak dan kembali ke detail produk
        $this->actingAs($user2)
            ->get(route('checkout', $product))
            ->assertRedirect(route('accounts.show', $product->slug))
            ->assertSessionHasErrors('product');

        $this->actingAs($user2)
            ->post(route('checkout.store', $product), $this->buyerPayload(['payment_method' => 'dana']))
            ->assertRedirect(route('accounts.show', $product->slug))
            ->assertSessionHasErrors('product');

        $this->assertDatabaseCount('orders', 1);

        // 6. IDOR check pada halaman payment, upload bukti & confirmation
        $this->actingAs($user2)->get(route('orders.payment', $order))->assertForbidden();
        $this->actingAs($user2)->get(route('orders.success', $order))->assertForbidden();
        $this->actingAs($user2)->post(route('orders.verify', $order))->assertForbidden();

        // 7. Pembeli 1 mengunggah bukti pembayaran -> status berubah ke menunggu_verifikasi (bukan dibayar)
        $this->actingAs($user1)
            ->post(route('orders.proof.upload', $order), [
                'payment_proof' => UploadedFile::fake()->image('bukti-pembayaran.jpg'),
            ])
            ->assertRedirect(route('orders.payment', $order));

        $order->refresh();
        $this->assertSame('menunggu_verifikasi', $order->status);
        $this->assertSame('menunggu_verifikasi', $order->payment_status);

        $this->actingAs($user1)
            ->get(route('orders.success', $order))
            ->assertOk()
            ->assertSee($order->kode_order)
            ->assertSee('Menunggu Verifikasi');

        // 8. Pembeli 1 melihat pesanan di Pesanan Saya
        $this->actingAs($user1)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee($order->kode_order)
            ->assertSee('Menunggu Verifikasi');
    }

    public function test_out_of_stock_or_sold_product_redirects_back_to_detail(): void
    {
        config([
            'store.payment_methods.dana.account_number' => '081234567890',
            'store.payment_methods.dana.account_name' => 'Kurone Store',
        ]);

        $buyer = User::create(['name' => 'Buyer', 'email' => 'buyer-oos@example.com', 'password' => 'password123']);
        $outOfStock = $this->product(['stok' => 0, 'status' => 'tersedia']);
        $sold = $this->product(['stok' => 1, 'status' => 'terjual']);

        $this->actingAs($buyer)
            ->get(route('checkout', $outOfStock))
            ->assertRedirect(route('accounts.show', $outOfStock->slug))
            ->assertSessionHasErrors('product');

        $this->actingAs($buyer)
            ->post(route('checkout.store', $sold), $this->buyerPayload(['payment_method' => 'dana']))
            ->assertRedirect(route('accounts.show', $sold->slug))
            ->assertSessionHasErrors('product');
    }

    public function test_only_buyer_of_completed_order_can_submit_one_testimonial(): void
    {
        $buyer = User::create(['name' => 'Buyer', 'email' => 'buyer@example.com', 'password' => 'password123']);
        $other = User::create(['name' => 'Other', 'email' => 'other@example.com', 'password' => 'password123']);
        $product = $this->product();
        $order = Order::create([
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'kode_order' => 'NS-TEST-001',
            'harga' => $product->harga,
            'status' => 'selesai',
            'payment_status' => 'dibayar',
        ]);

        $this->actingAs($buyer)->get(route('orders.index'))->assertOk()->assertSee('Kirim Testimoni');
        $this->actingAs($other)->post(route('orders.testimonial', $order), ['rating' => 5, 'isi' => 'Sangat bagus sekali'])->assertForbidden();

        $this->actingAs($buyer)->post(route('orders.testimonial', $order), ['rating' => 5, 'isi' => 'Sangat bagus sekali'])->assertRedirect();
        $this->assertDatabaseCount('testimonials', 1);

        $this->actingAs($buyer)->post(route('orders.testimonial', $order), ['rating' => 4, 'isi' => 'Percobaan kedua'])->assertForbidden();
        $this->assertDatabaseCount('testimonials', 1);
    }

    public function test_contact_message_and_admin_order_and_product_management_work(): void
    {
        $this->post(route('contact.store'), [
            'nama' => 'Pengunjung Tes',
            'email' => 'tamu@example.com',
            'pesan' => 'Halo admin, apakah akun FF ini masih tersedia?',
        ])->assertRedirect();

        $this->assertDatabaseHas('messages', ['email' => 'tamu@example.com']);

        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.messages.index'))->assertOk()->assertSee('tamu@example.com');
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee($admin->email);

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'nama' => 'Akun ML Collector',
            'game' => 'ml',
            'harga' => 300000,
            'stok' => 1,
            'rank' => 'Mythic',
            'level' => 60,
            'login_via' => 'Moonton',
            'status' => 'tersedia',
            'gambar' => UploadedFile::fake()->image('ml.png'),
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('nama', 'Akun ML Collector')->firstOrFail();
        Storage::disk('public')->assertExists($product->gambar);

        $buyer = User::create(['name' => 'Buyer 2', 'email' => 'buyer2@example.com', 'password' => 'password123']);
        $order = Order::create([
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'buyer_name' => 'Buyer 2',
            'buyer_email' => 'buyer2@example.com',
            'buyer_whatsapp' => '081299988877',
            'kode_order' => 'NS-TEST-002',
            'harga' => $product->harga,
            'status' => 'menunggu_verifikasi',
            'payment_status' => 'menunggu_verifikasi',
        ]);

        // Admin melihat transaksi & mengubah status menjadi selesai
        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk()->assertSee('NS-TEST-002');
        $this->actingAs($admin)->patch(route('admin.orders.update', $order), [
            'status' => 'selesai',
            'payment_status' => 'dibayar',
        ])->assertRedirect();

        $this->assertSame('terjual', $product->fresh()->status);
        $this->assertSame(0, $product->fresh()->stok);
        $this->assertSame('dibayar', $order->fresh()->payment_status);

        // Akun terjual tidak bisa dibeli kembali
        $this->actingAs($buyer)
            ->get(route('checkout', $product->fresh()))
            ->assertRedirect(route('accounts.show', $product->slug))
            ->assertSessionHasErrors('product');

        // Admin membatalkan order yang sebelumnya selesai -> produk kembali tersedia
        $this->actingAs($admin)->patch(route('admin.orders.update', $order), [
            'status' => 'batal',
        ])->assertRedirect();

        $this->assertSame('tersedia', $product->fresh()->status);
        $this->assertSame(1, $product->fresh()->stok);
        $this->assertSame('dibatalkan', $order->fresh()->payment_status);
    }

    public function test_admin_can_archive_restore_filter_and_protect_products_with_orders(): void
    {
        $admin = $this->admin();
        $buyer = User::create(['name' => 'Buyer Archive', 'email' => 'archive-buyer@example.com', 'password' => 'password123']);

        $noOrderProduct = $this->product(['nama' => 'Akun FF Arsip Tanpa Order', 'game' => 'ff', 'harga' => 120000]);
        $withOrderProduct = $this->product(['nama' => 'Akun ML Arsip Dengan Order', 'game' => 'ml', 'harga' => 220000]);

        $order = Order::create([
            'user_id' => $buyer->id,
            'product_id' => $withOrderProduct->id,
            'buyer_name' => 'Buyer Archive',
            'buyer_email' => 'archive-buyer@example.com',
            'buyer_whatsapp' => '081234567890',
            'kode_order' => 'NS-ARC-001',
            'harga' => 220000,
            'status' => 'selesai',
            'payment_status' => 'dibayar',
        ]);

        // 1 & 2. Arsipkan produk tanpa pesanan & produk yang memiliki pesanan
        $this->actingAs($admin)->patch(route('admin.products.archive', $noOrderProduct))->assertRedirect();
        $this->actingAs($admin)->patch(route('admin.products.archive', $withOrderProduct))->assertRedirect();

        $this->assertTrue($noOrderProduct->fresh()->is_archived);
        $this->assertTrue($withOrderProduct->fresh()->is_archived);

        // 3. Keduanya hilang dari katalog publik (home, /accounts, /ff, /ml)
        $this->get(route('home'))->assertOk()->assertDontSee('Akun FF Arsip Tanpa Order')->assertDontSee('Akun ML Arsip Dengan Order');
        $this->get(route('accounts'))->assertOk()->assertDontSee('Akun FF Arsip Tanpa Order')->assertDontSee('Akun ML Arsip Dengan Order');
        $this->get(route('ff'))->assertOk()->assertDontSee('Akun FF Arsip Tanpa Order');
        $this->get(route('ml'))->assertOk()->assertDontSee('Akun ML Arsip Dengan Order');

        // 4. Keduanya tetap terlihat di Admin Dashboard & filter Diarsipkan
        $this->actingAs($admin)->get(route('admin.products.index'))->assertOk()
            ->assertSee('Akun FF Arsip Tanpa Order')
            ->assertSee('Akun ML Arsip Dengan Order');
        $this->actingAs($admin)->get(route('admin.products.index', ['status' => 'archived']))->assertOk()
            ->assertSee('Akun FF Arsip Tanpa Order')
            ->assertSee('Akun ML Arsip Dengan Order');
        $this->actingAs($admin)->get(route('admin.products.index', ['status' => 'active']))->assertOk()
            ->assertDontSee('Akun FF Arsip Tanpa Order')
            ->assertDontSee('Akun ML Arsip Dengan Order');

        // 7. Produk arsip tidak bisa diakses atau dibeli via URL detail / checkout langsung
        $this->get(route('accounts.show', $noOrderProduct->slug))->assertNotFound();
        $this->actingAs($buyer)->get(route('checkout', $noOrderProduct))->assertRedirect(route('accounts'))->assertSessionHasErrors('product');
        $this->actingAs($buyer)->post(route('checkout.store', $noOrderProduct), $this->buyerPayload())->assertRedirect(route('accounts'))->assertSessionHasErrors('product');

        // 8. Riwayat transaksi tetap utuh
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'kode_order' => 'NS-ARC-001', 'harga' => 220000]);
        $this->actingAs($buyer)->get(route('orders.index'))->assertOk()->assertSee('NS-ARC-001')->assertSee('Akun ML Arsip Dengan Order');
        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk()->assertSee('NS-ARC-001');

        // 5 & 6. Aktifkan kembali produk -> muncul lagi di katalog jika tersedia
        $this->actingAs($admin)->patch(route('admin.products.restore', $noOrderProduct))->assertRedirect();
        $this->assertFalse($noOrderProduct->fresh()->is_archived);
        $this->get(route('ff'))->assertOk()->assertSee('Akun FF Arsip Tanpa Order');
        $this->get(route('accounts.show', $noOrderProduct->slug))->assertOk();

        // 9. Penghapusan permanen ditolak untuk produk berpesanan selesai, diizinkan untuk produk tanpa pesanan
        $this->actingAs($admin)->delete(route('admin.products.destroy', $withOrderProduct))->assertSessionHasErrors('product');
        $this->assertDatabaseHas('products', ['id' => $withOrderProduct->id]);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $noOrderProduct))->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $noOrderProduct->id]);
    }

    public function test_flexible_product_deletion_rules_across_all_order_and_payment_statuses(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $buyer = User::create(['name' => 'Buyer Delete', 'email' => 'delete-buyer@example.com', 'password' => 'password123']);

        $uniqueImg = UploadedFile::fake()->image('unique.jpg')->store('products', 'public');
        $sharedImg = UploadedFile::fake()->image('shared.jpg')->store('products', 'public');

        // Produk lain yang ikut memakai $sharedImg dan memiliki transaksi sendiri (tidak boleh terhapus)
        $otherProduct = $this->product(['nama' => 'Akun Lain Aman', 'gambar' => $sharedImg]);
        $otherOrder = Order::create([
            'user_id' => $buyer->id,
            'product_id' => $otherProduct->id,
            'kode_order' => 'NS-OTHER-SAFE',
            'harga' => $otherProduct->harga,
            'status' => 'selesai',
            'payment_status' => 'dibayar',
        ]);

        // Kondisi 1: Belum pernah dipesan -> boleh dihapus
        $neverOrdered = $this->product(['nama' => 'Akun Belum Dipesan', 'status' => 'tersedia', 'gambar' => $uniqueImg]);
        $this->actingAs($admin)->delete(route('admin.products.destroy', $neverOrdered))->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $neverOrdered->id]);
        Storage::disk('public')->assertMissing($uniqueImg);

        // Kondisi 2: Pernah dipesan tetapi seluruh pesanan dibatalkan (termasuk arsip) -> produk, pesanan batal, testimoni terkait ikut dihapus;
        // gambar bersama, user, dan transaksi produk lain tetap utuh.
        $cancelledOnly = $this->product([
            'nama' => 'Akun Order Batal',
            'status' => 'tersedia',
            'is_archived' => true,
            'harga' => 175000,
            'gambar' => $sharedImg,
        ]);
        $cancelledOrder = Order::create([
            'user_id' => $buyer->id,
            'product_id' => $cancelledOnly->id,
            'buyer_name' => 'Buyer Delete',
            'buyer_email' => 'delete-buyer@example.com',
            'buyer_whatsapp' => '081234567890',
            'kode_order' => 'NS-DEL-CANCEL',
            'harga' => 175000,
            'status' => 'batal',
            'payment_status' => 'dibatalkan',
        ]);
        $cancelledTestimonial = \App\Models\Testimonial::create([
            'user_id' => $buyer->id,
            'order_id' => $cancelledOrder->id,
            'rating' => 5,
            'isi' => 'Testimoni pada order yang dibatalkan',
        ]);

        // Konfirmasi di halaman admin products mencantumkan jumlah pesanan & data terkait
        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('1 pesanan dibatalkan, 1 testimoni terkait, dan 1 file gambar');

        $this->actingAs($admin)->delete(route('admin.products.destroy', $cancelledOnly))->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $cancelledOnly->id]);
        $this->assertDatabaseMissing('orders', ['id' => $cancelledOrder->id]);
        $this->assertDatabaseMissing('testimonials', ['id' => $cancelledTestimonial->id]);

        // Data user, gambar yang masih dipakai produk lain, dan transaksi produk lain tetap aman
        $this->assertDatabaseHas('users', ['id' => $buyer->id]);
        $this->assertDatabaseHas('products', ['id' => $otherProduct->id]);
        $this->assertDatabaseHas('orders', ['id' => $otherOrder->id, 'kode_order' => 'NS-OTHER-SAFE']);
        Storage::disk('public')->assertExists($sharedImg);

        // Kondisi 3, 4, 5, 6: Menunggu pembayaran, Menunggu verifikasi, Dibayar/Diproses, Selesai/Terjual -> TIDAK boleh dihapus
        $blockingCases = [
            ['status' => 'menunggu', 'payment_status' => 'menunggu_pembayaran', 'product_status' => 'tersedia'],
            ['status' => 'menunggu_verifikasi', 'payment_status' => 'menunggu_verifikasi', 'product_status' => 'tersedia'],
            ['status' => 'dibayar', 'payment_status' => 'dibayar', 'product_status' => 'tersedia'],
            ['status' => 'diproses', 'payment_status' => 'dibayar', 'product_status' => 'tersedia'],
            ['status' => 'selesai', 'payment_status' => 'dibayar', 'product_status' => 'terjual'],
        ];

        foreach ($blockingCases as $idx => $case) {
            $blockedProduct = $this->product([
                'nama' => 'Akun Terkunci ' . $idx,
                'status' => $case['product_status'],
            ]);

            Order::create([
                'user_id' => $buyer->id,
                'product_id' => $blockedProduct->id,
                'kode_order' => 'NS-BLK-' . $idx,
                'harga' => $blockedProduct->harga,
                'status' => $case['status'],
                'payment_status' => $case['payment_status'],
            ]);

            $this->actingAs($admin)
                ->delete(route('admin.products.destroy', $blockedProduct))
                ->assertSessionHasErrors('product');

            $this->assertDatabaseHas('products', ['id' => $blockedProduct->id]);
        }

        // Produk berstatus terjual tanpa order aktif juga tidak boleh dihapus
        $soldProduct = $this->product(['nama' => 'Akun Sudah Terjual', 'status' => 'terjual', 'stok' => 0]);
        $this->actingAs($admin)
            ->delete(route('admin.products.destroy', $soldProduct))
            ->assertSessionHasErrors('product');
        $this->assertDatabaseHas('products', ['id' => $soldProduct->id]);
    }

    public function test_ff_and_ml_products_display_their_own_uploaded_images_gallery_and_fallback(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $buyer = User::create(['name' => 'Buyer Img', 'email' => 'img-buyer@example.com', 'password' => 'password123']);

        // Upload produk FF dengan 3 gambar
        $this->actingAs($admin)->post(route('admin.products.store'), [
            'nama' => 'Akun FF Khusus Gambar',
            'game' => 'ff',
            'harga' => 200000,
            'stok' => 1,
            'status' => 'tersedia',
            'gambar' => UploadedFile::fake()->image('ff-main.jpg'),
            'gambar2' => UploadedFile::fake()->image('ff-skin.jpg'),
            'gambar3' => UploadedFile::fake()->image('ff-vault.jpg'),
        ])->assertRedirect(route('admin.products.index'));

        // Upload produk ML dengan gambar berbeda
        $this->actingAs($admin)->post(route('admin.products.store'), [
            'nama' => 'Akun ML Khusus Gambar',
            'game' => 'ml',
            'harga' => 250000,
            'stok' => 1,
            'status' => 'tersedia',
            'gambar' => UploadedFile::fake()->image('ml-main.png'),
        ])->assertRedirect(route('admin.products.index'));

        $ff = Product::where('nama', 'Akun FF Khusus Gambar')->firstOrFail();
        $ml = Product::where('nama', 'Akun ML Khusus Gambar')->firstOrFail();

        $this->assertNotSame($ff->gambar, $ml->gambar);
        Storage::disk('public')->assertExists($ff->gambar);
        Storage::disk('public')->assertExists($ff->gambar2);
        Storage::disk('public')->assertExists($ff->gambar3);
        Storage::disk('public')->assertExists($ml->gambar);

        // Katalog /ff dan /ml menampilkan gambar masing-masing produk (bukan fallback)
        $this->get(route('ff'))->assertOk()
            ->assertSee('storage/' . $ff->gambar)
            ->assertDontSee('images/ff.png" alt="Akun FF Khusus Gambar"');

        $this->get(route('ml'))->assertOk()
            ->assertSee('storage/' . $ml->gambar)
            ->assertDontSee('images/mobileLegend.png" alt="Akun ML Khusus Gambar"');

        // Detail FF menampilkan galeri 3 foto
        $this->get(route('accounts.show', $ff->slug))->assertOk()
            ->assertSee('storage/' . $ff->gambar)
            ->assertSee('storage/' . $ff->gambar2)
            ->assertSee('storage/' . $ff->gambar3);

        // Checkout & Dashboard Admin konsisten memakai gambar produk masing-masing
        $this->actingAs($buyer)->get(route('checkout', $ff))->assertOk()->assertSee('storage/' . $ff->gambar);
        $this->actingAs($admin)->get(route('admin.products.index'))->assertOk()
            ->assertSee('storage/' . $ff->gambar)
            ->assertSee('storage/' . $ml->gambar);

        // Update gambar utama ML -> file baru tersimpan dan file lama dihapus setelah berhasil
        $oldMlPath = $ml->gambar;
        $this->actingAs($admin)->put(route('admin.products.update', $ml), [
            'nama' => $ml->nama,
            'game' => 'ml',
            'harga' => 250000,
            'stok' => 1,
            'status' => 'tersedia',
            'gambar' => UploadedFile::fake()->image('ml-new.png'),
        ])->assertRedirect(route('admin.products.index'));

        $ml->refresh();
        $this->assertNotSame($oldMlPath, $ml->gambar);
        Storage::disk('public')->assertMissing($oldMlPath);
        Storage::disk('public')->assertExists($ml->gambar);

        // Fallback jika file di DB hilang dari storage
        $missingFileProduct = $this->product([
            'nama' => 'Akun FF File Hilang',
            'game' => 'ff',
            'gambar' => 'products/tidak-ada.jpg',
        ]);
        $this->get(route('ff'))->assertOk()->assertSee('images/ff.png');
        $this->assertSame(asset('images/ff.png'), $missingFileProduct->primaryImageUrl());
    }

    public function test_configured_manual_payment_methods_private_proof_upload_and_access_control(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->resetPaymentMethodsConfig();

        $admin = $this->admin();
        $buyer = User::create(['name' => 'Buyer Proof', 'email' => 'proof-buyer@example.com', 'password' => 'password123']);
        $other = User::create(['name' => 'Other User', 'email' => 'proof-other@example.com', 'password' => 'password123']);
        $product = $this->product(['nama' => 'Akun FF Bukti Bayar', 'harga' => 180000]);

        // Konfigurasi DANA & Bank Jago; biarkan SeaBank kosong untuk menguji penyaringan metode belum lengkap
        config([
            'store.payment_methods.dana.account_number' => '081200001111',
            'store.payment_methods.dana.account_name' => 'Kurone Store Official',
            'store.payment_methods.bank_jago.account_number' => '100020003000',
            'store.payment_methods.bank_jago.account_name' => 'PT Kurone Test',
        ]);

        // Checkout menampilkan DANA & Bank Jago, tidak menampilkan SeaBank yang kosong
        $this->actingAs($buyer)
            ->get(route('checkout', $product))
            ->assertOk()
            ->assertSee('DANA')
            ->assertSee('Bank Jago')
            ->assertDontSee('SeaBank');

        // Metode tidak terkonfigurasi ditolak di backend
        $this->actingAs($buyer)
            ->post(route('checkout.store', $product), $this->buyerPayload(['payment_method' => 'seabank']))
            ->assertSessionHasErrors('payment_method');

        // Buat pesanan dengan DANA (manipulasi harga=1 diabaikan server)
        $this->actingAs($buyer)
            ->post(route('checkout.store', $product), $this->buyerPayload([
                'payment_method' => 'dana',
                'harga' => 1,
            ]))
            ->assertRedirect();

        $order = Order::where('product_id', $product->id)->firstOrFail();
        $this->assertSame(180000, $order->harga);
        $this->assertSame('dana', $order->payment_method);
        $this->assertSame('menunggu_pembayaran', $order->payment_status);

        // Halaman pembayaran menampilkan info penerima & rekening hanya untuk pemilik
        $this->actingAs($buyer)
            ->get(route('orders.payment', $order))
            ->assertOk()
            ->assertSee('081200001111')
            ->assertSee('Kurone Store Official');
        $this->actingAs($other)->get(route('orders.payment', $order))->assertForbidden();

        // Validasi format berbahaya (.php / .svg) dan ukuran (>3MB) ditolak
        $this->actingAs($buyer)
            ->post(route('orders.proof.upload', $order), [
                'payment_proof' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
            ])
            ->assertSessionHasErrors('payment_proof');

        $this->actingAs($buyer)
            ->post(route('orders.proof.upload', $order), [
                'payment_proof' => UploadedFile::fake()->image('huge.jpg')->size(4000),
            ])
            ->assertSessionHasErrors('payment_proof');

        // Upload bukti valid -> tersimpan di disk 'local' (bukan 'public'), status menjadi menunggu_verifikasi (bukan dibayar)
        $this->actingAs($buyer)
            ->post(route('orders.proof.upload', $order), [
                'payment_proof' => UploadedFile::fake()->image('bukti-1.jpg'),
            ])
            ->assertRedirect(route('orders.payment', $order));

        $order->refresh();
        $firstProof = $order->payment_proof;
        $this->assertNotNull($firstProof);
        $this->assertStringStartsWith('payment-proofs/', $firstProof);
        $this->assertSame('menunggu_verifikasi', $order->payment_status);
        $this->assertSame('menunggu_verifikasi', $order->status);
        Storage::disk('local')->assertExists($firstProof);
        Storage::disk('public')->assertMissing($firstProof);

        // Perlindungan akses file bukti: pemilik & admin bisa akses, user lain ditolak 403
        $this->actingAs($buyer)->get(route('orders.proof.show', $order))->assertOk();
        $this->actingAs($admin)->get(route('orders.proof.show', $order))->assertOk();
        $this->actingAs($other)->get(route('orders.proof.show', $order))->assertForbidden();

        // Upload ulang saat status masih menunggu_verifikasi / ditolak -> bukti baru disimpan, bukti lama dihapus
        $this->actingAs($buyer)
            ->post(route('orders.proof.upload', $order), [
                'payment_proof' => UploadedFile::fake()->image('bukti-2.png'),
            ])
            ->assertRedirect(route('orders.payment', $order));

        $order->refresh();
        $this->assertNotSame($firstProof, $order->payment_proof);
        Storage::disk('local')->assertMissing($firstProof);
        Storage::disk('local')->assertExists($order->payment_proof);

        // Setelah dibayar, upload bukti baru ditolak
        $order->payment_status = 'dibayar';
        $order->status = 'dibayar';
        $order->save();

        $this->actingAs($buyer)
            ->post(route('orders.proof.upload', $order), [
                'payment_proof' => UploadedFile::fake()->image('bukti-3.jpg'),
            ])
            ->assertSessionHasErrors('payment_proof');
    }

    public function test_admin_notifications_anti_duplication_and_payment_approve_reject_flows(): void
    {
        Storage::fake('local');

        $admin = $this->admin();
        $buyer = User::create(['name' => 'Buyer Notif', 'email' => 'notif-buyer@example.com', 'password' => 'password123']);
        $product = $this->product(['nama' => 'Akun ML Notif', 'game' => 'ml', 'harga' => 275000]);

        config([
            'store.payment_methods.seabank.account_number' => '901234567890',
            'store.payment_methods.seabank.account_name' => 'Kurone Store',
        ]);

        // Pembeli checkout menggunakan SeaBank
        $this->actingAs($buyer)
            ->post(route('checkout.store', $product), $this->buyerPayload(['payment_method' => 'seabank']))
            ->assertRedirect();

        $order = Order::where('product_id', $product->id)->firstOrFail();

        // Upload bukti pertama -> 1 notifikasi terkirim ke admin
        $this->actingAs($buyer)
            ->post(route('orders.proof.upload', $order), [
                'payment_proof' => UploadedFile::fake()->image('proof-1.jpg'),
            ])
            ->assertRedirect(route('orders.payment', $order));

        $this->assertSame(1, $admin->fresh()->notifications()->count());
        $this->assertSame(1, $admin->fresh()->unreadNotifications()->count());

        // Upload ulang saat masih menunggu_verifikasi -> TIDAK mengirim notifikasi ganda
        $this->actingAs($buyer)
            ->post(route('orders.proof.upload', $order), [
                'payment_proof' => UploadedFile::fake()->image('proof-1b.jpg'),
            ])
            ->assertRedirect(route('orders.payment', $order));

        $this->assertSame(1, $admin->fresh()->notifications()->count());

        // User biasa ditolak mengakses halaman notifikasi & verifikasi admin
        $this->actingAs($buyer)->get(route('admin.notifications.index'))->assertForbidden();
        $this->actingAs($buyer)->get(route('admin.orders.show', $order))->assertForbidden();
        $this->actingAs($buyer)->patch(route('admin.orders.approve', $order))->assertForbidden();
        $this->actingAs($buyer)->patch(route('admin.orders.reject', $order), ['reason' => 'Coba tolak'])->assertForbidden();

        // Admin membuka daftar notifikasi dan detail pesanan
        $this->actingAs($admin)->get(route('admin.notifications.index'))->assertOk()->assertSee($order->kode_order);
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee('Akun ML Notif');

        // Admin menolak bukti pembayaran dengan alasan
        $this->actingAs($admin)
            ->patch(route('admin.orders.reject', $order), ['reason' => 'Nominal pada bukti transfer terpotong.'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('ditolak', $order->payment_status);
        $this->assertSame('menunggu', $order->status);
        $this->assertSame('Nominal pada bukti transfer terpotong.', $order->payment_rejection_reason);
        $this->assertNull($order->payment_proof_notified_at);

        // Pembeli melihat alasan penolakan di halaman pembayaran
        $this->actingAs($buyer)
            ->get(route('orders.payment', $order))
            ->assertOk()
            ->assertSee('Nominal pada bukti transfer terpotong.');

        // Pembeli upload ulang setelah ditolak -> mengirim notifikasi baru ke admin (total jadi 2)
        $this->actingAs($buyer)
            ->post(route('orders.proof.upload', $order), [
                'payment_proof' => UploadedFile::fake()->image('proof-2.jpg'),
            ])
            ->assertRedirect(route('orders.payment', $order));

        $this->assertSame(2, $admin->fresh()->notifications()->count());
        $this->assertSame(1, $admin->fresh()->unreadNotifications()->count());

        // Admin menyetujui pembayaran -> status menjadi dibayar, verified_by tercatat, notifikasi ditandai dibaca
        $this->actingAs($admin)
            ->patch(route('admin.orders.approve', $order))
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('dibayar', $order->payment_status);
        $this->assertSame('dibayar', $order->status);
        $this->assertSame($admin->id, $order->verified_by);
        $this->assertNotNull($order->payment_verified_at);
        $this->assertNull($order->payment_rejection_reason);
        $this->assertSame(0, $admin->fresh()->unreadNotifications()->count());
    }

    public function test_stage3a_audit_fixes_idempotency_order_id_1_vs_10_status_consistency_and_safe_redirect(): void
    {
        Storage::fake('local');

        $admin1 = $this->admin();
        $admin2 = $this->admin();
        $buyer = User::create(['name' => 'Buyer 3A', 'email' => 'buyer3a@example.com', 'password' => 'password123']);

        // Buat 10 produk & 10 order agar ada order_id = 1 dan order_id = 10
        $orders = [];
        for ($i = 1; $i <= 10; $i++) {
            $p = $this->product(['nama' => 'Akun Audit ' . $i, 'harga' => 100000]);
            $proofPath = $i === 1
                ? UploadedFile::fake()->image('audit-proof-1.jpg')->store('payment-proofs', 'local')
                : null;
            $o = Order::create([
                'user_id' => $buyer->id,
                'product_id' => $p->id,
                'buyer_name' => $buyer->name,
                'buyer_email' => $buyer->email,
                'buyer_whatsapp' => '081234567890',
                'kode_order' => 'NS-3A-' . $i,
                'harga' => 100000,
                'payment_method' => 'dana',
                'payment_status' => 'menunggu_verifikasi',
                'status' => 'menunggu_verifikasi',
                'payment_proof_uploaded_at' => $proofPath ? now() : null,
            ]);
            if ($proofPath) {
                $o->payment_proof = $proofPath;
                $o->save();
            }
            $orders[$i] = $o;
        }

        $order1 = $orders[1];
        $order10 = $orders[10];
        $this->assertSame(1, $order1->id);
        $this->assertSame(10, $order10->id);

        // Order tanpa file bukti pembayaran (order10) harus ditolak saat approvePayment
        $this->actingAs($admin1)
            ->patch(route('admin.orders.approve', $order10))
            ->assertSessionHasErrors('order');
        $this->assertSame('menunggu_verifikasi', $order10->fresh()->payment_status);

        // Kirim notifikasi untuk order 1 dan order 10
        $admin1->notify(new \App\Notifications\PaymentProofSubmittedNotification($order1));
        $admin1->notify(new \App\Notifications\PaymentProofSubmittedNotification($order10));
        $this->assertSame(2, $admin1->fresh()->unreadNotifications()->count());

        // 1, 2, 3. Persetujuan pertama berhasil, persetujuan kedua oleh admin2 ditolak dan tidak menimpa data verifikasi
        $this->actingAs($admin1)->patch(route('admin.orders.approve', $order1))->assertRedirect();
        $order1->refresh();
        $firstVerifiedAt = $order1->payment_verified_at?->toIso8601String();
        $this->assertSame('dibayar', $order1->payment_status);
        $this->assertSame($admin1->id, $order1->verified_by);
        $this->assertNotNull($firstVerifiedAt);

        // 4. Menyetujui order 1 hanya menandai notifikasi order 1 terbaca, NOTIFIKASI ORDER 10 TETAP BELUM DIBACA
        $this->assertSame(1, $admin1->fresh()->unreadNotifications()->count());
        $unreadNotif10 = $admin1->fresh()->unreadNotifications()->first();
        $this->assertSame(10, (int) ($unreadNotif10->data['order_id'] ?? 0));

        // Simulasikan admin2 mencoba approve ulang order 1
        $this->travel(5)->minutes();
        $this->actingAs($admin2)
            ->patch(route('admin.orders.approve', $order1))
            ->assertSessionHasErrors('order');

        $order1->refresh();
        $this->assertSame($admin1->id, $order1->verified_by);
        $this->assertSame($firstVerifiedAt, $order1->payment_verified_at?->toIso8601String());

        // 6. Pembayaran yang sudah dibayar tidak bisa ditolak atau diturunkan statusnya
        $this->actingAs($admin2)
            ->patch(route('admin.orders.reject', $order1), ['reason' => 'Coba tolak setelah dibayar'])
            ->assertSessionHasErrors('order');
        $this->assertSame('dibayar', $order1->fresh()->payment_status);

        $this->actingAs($admin2)
            ->patch(route('admin.orders.update', $order1), [
                'status' => 'diproses',
                'payment_status' => 'menunggu_pembayaran',
            ])
            ->assertSessionHasErrors('payment_status');
        $this->assertSame('dibayar', $order1->fresh()->payment_status);

        // 5. Status selesai tidak dapat memiliki pembayaran belum dibayar
        $this->actingAs($admin1)
            ->patch(route('admin.orders.update', $order10), [
                'status' => 'selesai',
                'payment_status' => 'menunggu_pembayaran',
            ])
            ->assertSessionHasErrors('payment_status');
        $this->assertSame('menunggu_verifikasi', $order10->fresh()->status);
        $this->assertSame('tersedia', $order10->product->fresh()->status);
        $this->assertSame(1, $order10->product->fresh()->stok);

        // 7. Selesaikan order 1 dengan status dibayar -> stok produk konsisten 0 / terjual
        $this->actingAs($admin1)
            ->patch(route('admin.orders.update', $order1), [
                'status' => 'selesai',
                'payment_status' => 'dibayar',
            ])
            ->assertRedirect();
        $this->assertSame('terjual', $order1->product->fresh()->status);
        $this->assertSame(0, $order1->product->fresh()->stok);

        // 8. Redirect notifikasi hanya menuju route internal meski payload url dimanipulasi ke eksternal
        \Illuminate\Support\Facades\DB::table('notifications')
            ->where('id', $unreadNotif10->id)
            ->update(['data' => json_encode(['order_id' => $order10->id, 'url' => 'https://evil.example/phish'])]);

        $this->actingAs($admin1)
            ->patch(route('admin.notifications.read', $unreadNotif10->id))
            ->assertRedirect(route('admin.orders.show', $order10->id));

        // 9. Dashboard utama & pencarian/filter transaksi pada redesign Stage 3B berfungsi
        $this->actingAs($admin1)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Grafik Transaksi (7 Hari Terakhir)')
            ->assertSee('Pesanan Terbaru')
            ->assertSee('Aktivitas Verifikasi Admin');

        $this->actingAs($admin1)
            ->get(route('admin.orders.index', ['q' => 'NS-3A-1', 'status' => 'selesai', 'payment_status' => 'dibayar']))
            ->assertOk()
            ->assertSee('NS-3A-1')
            ->assertDontSee('NS-3A-2');
    }

    public function test_stage3c2_website_payment_flow_no_whatsapp_fallback_and_legacy_verify_hardening(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->resetPaymentMethodsConfig();

        $buyer = User::create(['name' => 'Buyer 3C', 'email' => 'buyer3c@example.com', 'password' => 'password123']);
        $product = $this->product(['nama' => 'Akun Website Flow', 'harga' => 190000]);

        // 1 & 4. Ketika belum ada metode pembayaran terkonfigurasi, checkout tidak memakai whatsapp_manual dan menolak order baru
        $this->actingAs($buyer)
            ->get(route('checkout', $product))
            ->assertOk()
            ->assertSee('Checkout belum tersedia')
            ->assertDontSee('value="whatsapp_manual"', false);

        $this->actingAs($buyer)
            ->post(route('checkout.store', $product), $this->buyerPayload(['payment_method' => 'whatsapp_manual']))
            ->assertRedirect(route('checkout', $product))
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('orders', 0);

        // 3. QRIS dengan path tidak valid / traversal tidak dianggap aktif; DANA aktif
        config([
            'store.payment_methods.qris.qris_image' => '../secret.php',
            'store.payment_methods.dana.account_number' => '081234567890',
            'store.payment_methods.dana.account_name' => 'Kurone Store Official',
        ]);

        $this->assertArrayNotHasKey('qris', Order::configuredPaymentMethods());
        $this->assertArrayHasKey('dana', Order::configuredPaymentMethods());

        // Request manipulatif memakai whatsapp_manual atau qris (tidak aktif) ditolak di server
        $this->actingAs($buyer)
            ->post(route('checkout.store', $product), $this->buyerPayload(['payment_method' => 'whatsapp_manual']))
            ->assertSessionHasErrors('payment_method');

        $this->actingAs($buyer)
            ->post(route('checkout.store', $product), $this->buyerPayload(['payment_method' => 'qris']))
            ->assertSessionHasErrors('payment_method');

        // 2. Checkout dengan metode aktif (dana) berhasil
        $this->actingAs($buyer)
            ->post(route('checkout.store', $product), $this->buyerPayload(['payment_method' => 'dana']))
            ->assertRedirect();

        $order = Order::where('product_id', $product->id)->firstOrFail();

        // 7. Endpoint legacy POST /pesanan/{order}/verifikasi tidak bisa mengubah status tanpa bukti pembayaran
        $this->actingAs($buyer)
            ->post(route('orders.verify', $order))
            ->assertRedirect(route('orders.payment', $order))
            ->assertSessionHasErrors('payment_proof');

        $order->refresh();
        $this->assertSame('menunggu', $order->status);
        $this->assertSame('menunggu_pembayaran', $order->payment_status);

        // 11. Halaman panduan pembelian & pembayaran tampil dengan alur website-first
        $this->get(route('how-to-buy'))
            ->assertOk()
            ->assertSee('Upload Bukti Pembayaran')
            ->assertSee('Bantuan WhatsApp Admin');

        $this->actingAs($buyer)
            ->get(route('orders.payment', $order))
            ->assertOk()
            ->assertSee('Upload Bukti Pembayaran')
            ->assertSee('Bantuan Admin via WhatsApp');

        // 12. Pesanan legacy whatsapp_manual yang sudah ada di DB tetap tampil aman
        $legacyProduct = $this->product(['nama' => 'Akun Legacy WA', 'harga' => 95000]);
        $legacyOrder = Order::create([
            'user_id' => $buyer->id,
            'product_id' => $legacyProduct->id,
            'kode_order' => 'NS-LEGACY-01',
            'harga' => 95000,
            'payment_method' => 'whatsapp_manual',
            'payment_status' => 'menunggu_pembayaran',
            'status' => 'menunggu',
        ]);

        $this->actingAs($buyer)
            ->get(route('orders.payment', $legacyOrder))
            ->assertOk()
            ->assertSee('NS-LEGACY-01')
            ->assertSee('Transfer Manual');
    }

    public function test_order_product_snapshot_and_null_product_fallbacks(): void
    {
        $this->resetPaymentMethodsConfig();
        config([
            'store.payment_methods.dana.account_number' => '081234567890',
            'store.payment_methods.dana.account_name' => 'Kurone Store Official',
        ]);

        $buyer = User::create(['name' => 'Snapshot Buyer', 'email' => 'snapshot@example.com', 'password' => 'password123']);
        $product = $this->product([
            'nama' => 'Akun Snapshot FF Sultan',
            'game' => 'ff',
            'harga' => 275000,
        ]);

        // 1. Order baru via checkout menyimpan snapshot product_name & product_game
        $this->actingAs($buyer)
            ->post(route('checkout.store', $product), $this->buyerPayload(['payment_method' => 'dana']))
            ->assertRedirect();

        $newOrder = Order::where('product_id', $product->id)->firstOrFail();
        $this->assertSame('Akun Snapshot FF Sultan', $newOrder->product_name);
        $this->assertSame('ff', $newOrder->product_game);
        $this->assertSame('Akun Snapshot FF Sultan', $newOrder->productName());
        $this->assertSame('ff', $newOrder->productGame());

        // 2. Relasi produk diprioritaskan di atas snapshot
        $product->update(['nama' => 'Akun Snapshot FF Updated', 'game' => 'ml']);
        $newOrder->refresh();
        $this->assertSame('Akun Snapshot FF Updated', $newOrder->productName());
        $this->assertSame('ml', $newOrder->productGame());

        // 3. Order tanpa relasi produk (product_id = null) memakai snapshot product_name & product_game
        $orphanWithSnapshot = Order::create([
            'user_id' => $buyer->id,
            'product_id' => null,
            'product_name' => 'Akun Arsip Lama ML',
            'product_game' => 'ml',
            'kode_order' => 'NS-SNAP-01',
            'harga' => 150000,
            'payment_method' => 'dana',
            'payment_status' => 'menunggu_pembayaran',
            'status' => 'menunggu',
        ]);

        $this->assertSame('Akun Arsip Lama ML', $orphanWithSnapshot->productName());
        $this->assertSame('ml', $orphanWithSnapshot->productGame());

        $this->actingAs($buyer)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Akun Arsip Lama ML');

        $this->actingAs($buyer)
            ->get(route('orders.payment', $orphanWithSnapshot))
            ->assertOk()
            ->assertSee('Akun Arsip Lama ML');

        // 4. Order tanpa relasi produk dan tanpa snapshot jatuh ke fallback default
        $orphanNoSnapshot = Order::create([
            'user_id' => $buyer->id,
            'product_id' => null,
            'kode_order' => 'NS-SNAP-02',
            'harga' => 100000,
            'payment_method' => 'dana',
            'payment_status' => 'menunggu_pembayaran',
            'status' => 'menunggu',
        ]);

        $this->assertSame('Akun Game', $orphanNoSnapshot->productName());
        $this->assertNull($orphanNoSnapshot->productGame());
    }

    public function test_pwa_manifest_service_worker_offline_page_and_layout_integration(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('name="theme-color"', false)
            ->assertSee('apple-touch-icon.png', false)
            ->assertSee('navigator.serviceWorker.register', false);

        $this->get(route('offline'))
            ->assertOk()
            ->assertSee('Koneksi Internet Terputus')
            ->assertSee('checkout, pembayaran');

        $manifestPath = public_path('manifest.webmanifest');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('/', $manifest['start_url'] ?? null);
        $this->assertSame('/', $manifest['scope'] ?? null);
        $this->assertNotEmpty($manifest['icons'] ?? []);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim((string) $icon['src'], '/')));
        }
        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));

        $swPath = public_path('sw.js');
        $this->assertFileExists($swPath);
        $swContent = (string) file_get_contents($swPath);

        foreach (['/login', '/register', '/logout', '/admin', '/checkout', '/pesanan', '/offline'] as $path) {
            $this->assertStringContainsString($path, $swContent);
        }
    }

    public function test_web_push_subscriptions_triggers_lock_screen_safety_and_https_guard(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->resetPaymentMethodsConfig();
        config([
            'store.payment_methods.dana.account_number' => '081234567890',
            'store.payment_methods.dana.account_name' => 'Kurone Store Official',
        ]);

        // Generate real ephemeral P-256 keys for VAPID & subscriber inside test
        $b64Url = fn (string $raw): string => rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
        $makeEcPair = function () use ($b64Url): array {
            $key = openssl_pkey_new(\App\Services\WebPushService::ecKeyOptions());
            $details = openssl_pkey_get_details($key);
            $pub = "\x04"
                . str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT)
                . str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);
            $priv = str_pad($details['ec']['d'], 32, "\x00", STR_PAD_LEFT);

            return ['public' => $b64Url($pub), 'private' => $b64Url($priv)];
        };

        $vapid = $makeEcPair();
        $adminKeys = $makeEcPair();
        $buyerKeys = $makeEcPair();
        $adminAuth = $b64Url(random_bytes(16));
        $buyerAuth = $b64Url(random_bytes(16));

        config([
            'webpush.vapid.subject' => 'mailto:admin@kuronestore.test',
            'webpush.vapid.public_key' => $vapid['public'],
            'webpush.vapid.private_key' => $vapid['private'],
        ]);

        $admin = $this->admin('admin-push@example.com');
        $buyer = User::create(['name' => 'Buyer Push', 'email' => 'buyer-push@example.com', 'password' => 'password123']);
        $otherUser = User::create(['name' => 'Other Push', 'email' => 'other-push@example.com', 'password' => 'password123']);

        // 1. Non-HTTPS endpoint ditolak
        $this->actingAs($buyer)
            ->postJson(route('push.subscribe'), [
                'endpoint' => 'http://push.example.test/sub/insecure',
                'keys' => ['p256dh' => $buyerKeys['public'], 'auth' => $buyerAuth],
            ])
            ->assertStatus(422);

        // 2. Admin & Buyer mendaftarkan perangkat masing-masing
        $adminEndpoint = 'https://push.example.test/admin-device-1';
        $buyerEndpoint = 'https://push.example.test/buyer-device-1';

        $this->actingAs($admin)
            ->postJson(route('push.subscribe'), [
                'endpoint' => $adminEndpoint,
                'keys' => ['p256dh' => $adminKeys['public'], 'auth' => $adminAuth],
                'device_name' => 'Admin Chrome',
            ])
            ->assertOk()
            ->assertJsonPath('is_active', true);

        $this->actingAs($buyer)
            ->postJson(route('push.subscribe'), [
                'endpoint' => $buyerEndpoint,
                'keys' => ['p256dh' => $buyerKeys['public'], 'auth' => $buyerAuth],
                'device_name' => 'Buyer Android',
            ])
            ->assertOk()
            ->assertJsonPath('is_active', true);

        $this->actingAs($buyer)
            ->getJson(route('push.status'))
            ->assertOk()
            ->assertJsonPath('configured', true)
            ->assertJsonPath('active_count', 1);

        // User lain tidak bisa menonaktifkan subscription milik buyer
        $buyerSub = \App\Models\PushSubscription::where('user_id', $buyer->id)->firstOrFail();
        $this->actingAs($otherUser)
            ->patchJson(route('push.toggle'), [
                'subscription_id' => $buyerSub->id,
                'is_active' => false,
            ])
            ->assertOk()
            ->assertJsonPath('updated', 0);
        $this->assertTrue($buyerSub->fresh()->is_active);

        // 3. Simulasi pengiriman Web Push selama alur order
        Http::fake([
            'https://push.example.test/*' => Http::response('', 201),
        ]);

        $product = $this->product(['nama' => 'Akun Push Test', 'harga' => 250000]);

        // 3a. Pesanan baru -> push dikirim ke Admin (1x), bukan ke Buyer
        $this->actingAs($buyer)
            ->post(route('checkout.store', $product), $this->buyerPayload(['payment_method' => 'dana']))
            ->assertRedirect();

        $order = Order::where('product_id', $product->id)->firstOrFail();

        Http::assertSentCount(1);
        Http::assertSent(fn ($req) => $req->url() === $adminEndpoint
            && str_starts_with($req->header('Authorization')[0] ?? '', 'vapid t=')
            && ($req->header('Content-Encoding')[0] ?? '') === 'aes128gcm');

        // 3b. Upload bukti pembayaran -> push dikirim ke Admin (1x) + in-app notification tetap dibuat
        Http::fake([
            'https://push.example.test/*' => Http::response('', 201),
        ]);
        $proof1 = UploadedFile::fake()->image('proof1.png', 400, 400);
        $this->actingAs($buyer)
            ->post(route('orders.proof.upload', $order), ['payment_proof' => $proof1])
            ->assertRedirect(route('orders.payment', $order));

        Http::assertSentCount(1);
        Http::assertSent(fn ($req) => $req->url() === $adminEndpoint);
        $this->assertSame(1, $admin->fresh()->unreadNotifications()->count());

        // Upload ulang saat masih menunggu_verifikasi tidak mengirim push duplikat
        $proof2 = UploadedFile::fake()->image('proof2.png', 400, 400);
        $this->actingAs($buyer)
            ->post(route('orders.proof.upload', $order), ['payment_proof' => $proof2])
            ->assertRedirect(route('orders.payment', $order));
        Http::assertSentCount(1);

        // 3c. Admin menolak -> push dikirim ke Buyer dengan alasan yang aman
        Http::fake([
            'https://push.example.test/*' => Http::response('', 201),
        ]);
        $this->actingAs($admin)
            ->patch(route('admin.orders.reject', $order), ['reason' => '<b>Nominal</b> transfer kurang Rp10.000'])
            ->assertRedirect();

        Http::assertSentCount(1);
        Http::assertSent(fn ($req) => $req->url() === $buyerEndpoint);
        $this->assertSame('Nominal transfer kurang Rp10.000', \App\Services\WebPushService::sanitizeReason('<b>Nominal</b> transfer kurang Rp10.000'));

        // Upload ulang setelah ditolak & approve -> push dikirim ke Admin saat upload, lalu ke Buyer saat approve
        Http::fake([
            'https://push.example.test/*' => Http::response('', 201),
        ]);
        $proof3 = UploadedFile::fake()->image('proof3.png', 400, 400);
        $this->actingAs($buyer)
            ->post(route('orders.proof.upload', $order), ['payment_proof' => $proof3])
            ->assertRedirect(route('orders.payment', $order));
        $this->actingAs($admin)
            ->patch(route('admin.orders.approve', $order))
            ->assertRedirect();

        Http::assertSentCount(2);
        Http::assertSent(fn ($req) => $req->url() === $adminEndpoint);
        Http::assertSent(fn ($req) => $req->url() === $buyerEndpoint);

        // 3d. Pesanan selesai -> push dikirim ke Buyer
        Http::fake([
            'https://push.example.test/*' => Http::response('', 201),
        ]);
        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => 'selesai'])
            ->assertRedirect();
        Http::assertSentCount(1);
        Http::assertSent(fn ($req) => $req->url() === $buyerEndpoint);

        // 4. Kontrol aktif/nonaktif perangkat
        $this->actingAs($buyer)
            ->postJson(route('push.unsubscribe'), ['endpoint' => $buyerEndpoint])
            ->assertOk()
            ->assertJsonPath('deactivated', 1);
        $this->assertFalse($buyerSub->fresh()->is_active);

        // 5. Subscription 410 Gone otomatis dinonaktifkan
        $buyerSub->update(['is_active' => true]);
        Http::fake([
            'https://push.example.test/*' => Http::response('', 410),
        ]);
        app(\App\Services\WebPushService::class)->sendToUser($buyer, [
            'title' => 'Tes 410',
            'body' => 'Status pesanan',
        ]);
        $this->assertFalse($buyerSub->fresh()->is_active);

        // 6. Halaman Pesanan Saya & Notifikasi Admin menampilkan kontrol izin push
        $this->actingAs($buyer)->get(route('orders.index'))->assertOk()->assertSee('webpushWidget', false);
        $this->actingAs($admin)->get(route('admin.notifications.index'))->assertOk()->assertSee('webpushWidget', false);

        // 7. Production wajib HTTPS untuk APP_URL
        $originalEnv = app()->environment();
        app()->detectEnvironment(fn () => 'production');
        config(['app.url' => 'http://kuronestore.test']);
        $this->assertFalse(app(\App\Services\WebPushService::class)->canSendInCurrentEnvironment());
        config(['app.url' => 'https://kuronestore.test']);
        $this->assertTrue(app(\App\Services\WebPushService::class)->canSendInCurrentEnvironment());
        app()->detectEnvironment(fn () => $originalEnv);
    }
}
