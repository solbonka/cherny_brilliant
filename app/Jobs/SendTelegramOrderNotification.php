<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendTelegramOrderNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 60, 300];

    public int $timeout = 15;

    public function __construct(public int $orderId) {}

    /**
     * @throws RequestException
     */
    public function handle(): void
    {
        $token = config('services.telegram.token');
        $chatId = config('services.telegram.admin_chat_id');
        $order = Order::find($this->orderId);

        if (! $order || ! $token || ! $chatId) {
            return;
        }

        $itemLines = collect($order->items)
            ->map(fn (array $item) => sprintf(
                '• %s%s — %s × %d',
                $item['title'],
                filled($item['variant_name'] ?? null) ? ' ('.$item['variant_name'].')' : '',
                number_format((int) $item['price'], 0, '', ' ').' ₽',
                (int) $item['quantity'],
            ))
            ->implode("\n");

        $message = sprintf(
            "Новый заказ #%d\nТелефон: %s\nТоваров: %d\nСумма: %s ₽\n\n%s",
            $order->id,
            $order->phone,
            $order->total_items,
            number_format($order->total_price, 0, '', ' '),
            $itemLines,
        );

        Http::timeout(5)
            ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $message,
            ])
            ->throw();
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Не удалось отправить уведомление о заказе в Telegram.', [
            'order_id' => $this->orderId,
            'exception' => $exception::class,
        ]);
    }
}
