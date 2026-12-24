<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use App\Models\Order;

class NewOrderNotification extends Notification
{
    protected $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New Borrowing Order',
            'message' => 'A new borrowing order has been created.',
            'order_id' => $this->order->id,
            'user_id' => $this->order->user_id,
        ];
    }
}