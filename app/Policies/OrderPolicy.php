<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $order->user_id === $user->id || $user->isAdmin();
    }

    public function downloadFile(User $user, Order $order): bool
    {
        return $order->user_id === $user->id || $user->isAdmin();
    }

    public function uploadFile(User $user, Order $order): bool
    {
        return $order->user_id === $user->id
            && in_array($order->status, [Order::STATUS_WAITING_FILE, Order::STATUS_WAITING_PAYMENT, Order::STATUS_QUEUED], true);
    }

    public function pay(User $user, Order $order): bool
    {
        return $order->user_id === $user->id;
    }

    public function downloadReceipt(User $user, Order $order): bool
    {
        return $order->user_id === $user->id
            && $order->payment_status === Order::PAYMENT_PAID;
    }
}
