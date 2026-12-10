<?php
namespace App\Policies;
use App\Models\{Order,Testimonial,User};
class TestimonialPolicy { public function create(User $user, Order $order): bool { return $order->user_id===$user->id && $order->status==='selesai' && ! $order->testimonial()->exists(); } }
