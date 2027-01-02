<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Notifications\ReturnBookReminder;
use Carbon\Carbon;

class SendReturnReminders extends Command
{
    protected $signature = 'app:send-return-reminders';

    protected $description = 'Send book return reminders';

    public function handle()
    {
        $today = Carbon::today();
        $count = 0;

        $items = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('books', 'books.id', '=', 'order_items.book_id')
            ->where('orders.status', 'received')
            ->whereDate('order_items.return_date', '>', $today)
            ->whereNull('order_items.returned_at')
            ->whereDate('order_items.return_date', '<=', $today->copy()->addDays(3))
            ->select(
                'orders.id as order_id',
                'orders.user_id',
                'books.id as book_id',
                'books.title',
                'order_items.return_date'
            )
            ->get();

        foreach ($items as $item) {

            $returnDate = Carbon::parse($item->return_date)
                ->startOfDay();

            $days = (int) $today->diffInDays($returnDate);

            $user = User::find($item->user_id);

            if (!$user) {
                continue;
            }

            $exists = $user->notifications()
                ->where('type', ReturnBookReminder::class)
                ->where('data->order_id', $item->order_id)
                ->where('data->book_id', $item->book_id)
                ->where('data->return_date', $returnDate->toDateString())
                ->where('data->days_remaining', $days)
                ->exists();

            if (!$exists) {
                $user->notify(new ReturnBookReminder(
                    $item->order_id,
                    $item->title,
                    $returnDate->toDateString(),
                    $days,
                    $item->book_id
                ));

                $count++;
            }
        }

        $this->info("Reminders sent: $count");

        return 0;
    }
}