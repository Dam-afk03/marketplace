<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/accounts', [StorefrontController::class, 'catalog'])->name('accounts');
Route::get('/ff', fn (Request $request) => app(StorefrontController::class)->catalog($request, 'ff'))->name('ff');
Route::get('/ml', fn (Request $request) => app(StorefrontController::class)->catalog($request, 'ml'))->name('ml');
Route::get('/akun/{product:slug}', [StorefrontController::class, 'detail'])->name('accounts.show');

Route::view('/how-to-buy', 'pages.how-to-buy')->name('how-to-buy');
Route::view('/offline', 'pages.offline')->name('offline');
Route::get('/testimonials', [StorefrontController::class, 'testimonials'])->name('testimonials');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:3,1')->name('contact.store');

Route::middleware('auth')->group(function () {
    Route::get('/checkout/{product}', [OrderController::class, 'checkout'])->name('checkout');
    Route::post('/checkout/{product}', [OrderController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
    Route::get('/pesanan-saya', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}/pembayaran', [OrderController::class, 'payment'])->name('orders.payment');
    Route::post('/pesanan/{order}/bukti-pembayaran', [OrderController::class, 'uploadProof'])->middleware('throttle:10,1')->name('orders.proof.upload');
    Route::get('/pesanan/{order}/bukti-pembayaran', [OrderController::class, 'showProof'])->name('orders.proof.show');
    Route::post('/pesanan/{order}/verifikasi', [OrderController::class, 'verifyPayment'])->middleware('throttle:5,1')->name('orders.verify');
    Route::get('/pesanan/{order}/sukses', [OrderController::class, 'success'])->name('orders.success');
    Route::post('/pesanan/{order}/testimoni', [OrderController::class, 'testimonial'])->middleware('throttle:5,1')->name('orders.testimonial');

    Route::get('/push/status', [PushSubscriptionController::class, 'status'])->name('push.status');
    Route::post('/push/subscribe', [PushSubscriptionController::class, 'subscribe'])->middleware('throttle:20,1')->name('push.subscribe');
    Route::post('/push/unsubscribe', [PushSubscriptionController::class, 'unsubscribe'])->middleware('throttle:20,1')->name('push.unsubscribe');
    Route::patch('/push/toggle', [PushSubscriptionController::class, 'toggle'])->middleware('throttle:20,1')->name('push.toggle');
});

// Jalur khusus autentikasi administrator.
Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'adminLogin'])->middleware('throttle:5,1')->name('admin.login.store');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('home');
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::resource('products', ProductController::class)->except(['show']);
    Route::patch('/products/{product}/archive', [ProductController::class, 'archive'])->name('products.archive');
    Route::patch('/products/{product}/restore', [ProductController::class, 'restore'])->name('products.restore');
    Route::get('/orders', [AdminController::class, 'orders'])->name('orders.index');
    Route::get('/orders/{order}', [AdminController::class, 'showOrder'])->name('orders.show');
    Route::patch('/orders/{order}', [AdminController::class, 'updateOrder'])->name('orders.update');
    Route::patch('/orders/{order}/approve', [AdminController::class, 'approvePayment'])->name('orders.approve');
    Route::patch('/orders/{order}/reject', [AdminController::class, 'rejectPayment'])->name('orders.reject');
    Route::get('/notifications', [AdminController::class, 'notifications'])->name('notifications.index');
    Route::patch('/notifications/read-all', [AdminController::class, 'markAllNotificationsRead'])->name('notifications.readAll');
    Route::patch('/notifications/{id}/read', [AdminController::class, 'markNotificationRead'])->name('notifications.read');
    Route::get('/testimonials', [AdminController::class, 'testimonials'])->name('testimonials.index');
    Route::patch('/testimonials/{testimonial}/toggle', [AdminController::class, 'toggleTestimonial'])->name('testimonials.toggle');
    Route::delete('/testimonials/{testimonial}', [AdminController::class, 'deleteTestimonial'])->name('testimonials.destroy');
    Route::get('/messages', [AdminController::class, 'messages'])->name('messages.index');
    Route::get('/users', [AdminController::class, 'users'])->name('users.index');
});
