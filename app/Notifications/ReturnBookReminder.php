<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class ReturnBookReminder extends Notification
{
    protected $orderId;
    protected $bookTitle;
    protected $returnDate;
    protected $daysRemaining;

    public function __construct(
        $orderId,
        $bookTitle,
        $returnDate,
        $daysRemaining,
        protected $bookId

    ) {
        $this->orderId = $orderId;
        $this->bookTitle = $bookTitle;
        $this->returnDate = $returnDate;
        $this->daysRemaining = $daysRemaining;
        $this->bookId=$bookId;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Book Return Reminder',
            'message' => 'You have ' .
                $this->daysRemaining .
                ' day(s) remaining to return ' .
                $this->bookTitle,
            'order_id' => $this->orderId,
            'book_title' => $this->bookTitle,
            'return_date' => $this->returnDate,
            'days_remaining' => $this->daysRemaining,
            'book_id'=>$this->bookId
        ];
    }
}