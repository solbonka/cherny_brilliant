<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::latest()
            ->paginate(20)
            ->through(function ($order) {
                return [
                    'id' => $order->id,
                    'phone' => $order->phone,
                    'status' => $order->status,
                    'total_price' => number_format($order->total_price, 0, '', ' '),
                    'total_items' => $order->total_items,
                    'items' => $order->items,
                    'created_at' => $order->created_at->format('d.m.Y H:i'),
                    'updated_at' => $order->updated_at->format('d.m.Y H:i'),
                ];
            });

        return Inertia::render('Orders', [
            'orders' => $orders,
            'stats' => [
                'total' => Order::count(),
                'new' => Order::where('status', 'new')->count(),
                'processing' => Order::where('status', 'processing')->count(),
                'completed' => Order::where('status', 'completed')->count(),
                'cancelled' => Order::where('status', 'cancelled')->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'phone' => 'required|string|size:11',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer',
            'items.*.title' => 'required|string',
            'items.*.price' => 'required|numeric',
            'items.*.old_price' => 'nullable|numeric',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.image' => 'required|url',
            'total_price' => 'required|numeric|min:1',
            'total_items' => 'required|integer|min:1',
        ]);

        $items = collect($data['items'])->map(function ($item) {
            return [
                'id' => (int) $item['id'],
                'title' => $item['title'],
                'price' => (int) round((float) $item['price']),
                'old_price' => $item['old_price'] ? (int) round((float) $item['old_price']) : null,
                'quantity' => (int) $item['quantity'],
                'image' => $item['image'],
            ];
        })->toArray();

        $totalPrice = (int) round((float) $data['total_price']);

        // Защита от подмены цены
        $calculatedTotal = collect($items)->sum(fn ($item) => $item['price'] * $item['quantity']);

        if ($calculatedTotal !== $totalPrice) {
            return response()->json([
                'errors' => ['total_price' => ['Неверная сумма заказа']],
            ], 422);
        }

        $order = Order::create([
            'phone' => $data['phone'],
            'items' => $items,
            'total_price' => $totalPrice,
            'total_items' => (int) $data['total_items'],
            'status' => 'new',
        ]);

        // ✅ ИСПРАВЛЕНИЕ: Используем env() правильно
        $botToken = config('services.telegram.bot_token');
        $chatId = config('services.telegram.admin_chat_id');

        if ($botToken && $chatId) {
            $itemsText = collect($items)
                ->map(fn ($item) => "• {$item['title']} — {$item['quantity']} шт. × ".number_format($item['price'], 0, '', ' ').' ₽')
                ->join("\n");

            $message = "🛍 Новый заказ #{$order->id}\n\n".
                "📞 Телефон: +{$data['phone']}\n".
                '💰 Сумма: '.number_format($totalPrice, 0, '', ' ')." ₽\n\n".
                "📦 Товары:\n{$itemsText}\n\n".
                '🕐 '.now()->format('d.m.Y H:i');

            try {
                $response = Http::timeout(5)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $message,
                    'parse_mode' => 'HTML',
                ]);

                if (! $response->successful()) {
                    Log::error('Telegram notification failed', [
                        'order_id' => $order->id,
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Telegram exception', [
                    'order_id' => $order->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return back();
    }

    /**
     * Обновление статуса заказа
     */
    public function update(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:new,processing,completed,cancelled',
        ]);

        $oldStatus = $order->status;
        $newStatus = $request->status;

        $order->update([
            'status' => $newStatus,
        ]);

        // Отправка уведомления в Telegram при изменении статуса
        $botToken = config('services.telegram.bot_token');
        $chatId = config('services.telegram.admin_chat_id');

        if ($botToken && $chatId && $oldStatus !== $newStatus) {
            $statusLabels = [
                'new' => '🆕 Новый',
                'processing' => '🔄 В обработке',
                'completed' => '✅ Завершен',
                'cancelled' => '❌ Отменен',
            ];

            $message = "🔄 Статус заказа обновлен\n\n".
                "📦 Заказ #{$order->id}\n".
                "📞 Телефон: +{$order->phone}\n".
                '💰 Сумма: '.number_format($order->total_price, 0, '', ' ')." ₽\n".
                "📊 Статус: {$statusLabels[$oldStatus]} → {$statusLabels[$newStatus]}\n\n".
                '🕐 '.now()->format('d.m.Y H:i');

            try {
                $response = Http::timeout(5)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $message,
                    'parse_mode' => 'HTML',
                ]);

                if (! $response->successful()) {
                    Log::error('Telegram status notification failed', [
                        'order_id' => $order->id,
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Telegram status exception', [
                    'order_id' => $order->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return redirect()->route('orders.index')->with('success', 'Статус заказа обновлен');
    }

    /**
     * Удаление заказа
     */
    public function destroy(Order $order)
    {
        $orderId = $order->id;
        $orderPhone = $order->phone;
        $orderTotal = $order->total_price;

        $order->delete();

        // Отправка уведомления в Telegram об удалении заказа
        $botToken = config('services.telegram.bot_token');
        $chatId = config('services.telegram.admin_chat_id');

        if ($botToken && $chatId) {
            $message = "🗑 Заказ удален\n\n".
                "📦 Заказ #{$orderId}\n".
                "📞 Телефон: +{$orderPhone}\n".
                '💰 Сумма: '.number_format($orderTotal, 0, '', ' ')." ₽\n\n".
                '🕐 '.now()->format('d.m.Y H:i');

            try {
                $response = Http::timeout(5)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $message,
                    'parse_mode' => 'HTML',
                ]);

                if (! $response->successful()) {
                    Log::error('Telegram delete notification failed', [
                        'order_id' => $orderId,
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Telegram delete exception', [
                    'order_id' => $orderId,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return redirect()->route('orders.index')->with('success', 'Заказ удален');
    }

    /**
     * Получение статистики по заказам (для API, если нужно)
     */
    public function stats()
    {
        return response()->json([
            'total' => Order::count(),
            'new' => Order::where('status', 'new')->count(),
            'processing' => Order::where('status', 'processing')->count(),
            'completed' => Order::where('status', 'completed')->count(),
            'cancelled' => Order::where('status', 'cancelled')->count(),
            'total_revenue' => Order::where('status', 'completed')->sum('total_price'),
            'average_order_value' => Order::where('status', 'completed')->avg('total_price'),
        ]);
    }
}
