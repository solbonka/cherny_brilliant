<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Mail\ProductQuestionMail;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class ProductQuestionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_published', true)],
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'message' => ['required', 'string', 'min:3', 'max:2000'],
            'details' => ['nullable', 'string', 'max:255'],
        ]);

        $product = Product::query()->findOrFail($data['product_id']);
        $recipient = config('mail.question_to') ?: config('mail.from.address');

        if (! $recipient) {
            return response()->json(['message' => 'Не удалось отправить вопрос. Попробуйте позже.'], 500);
        }

        Mail::to($recipient)->send(new ProductQuestionMail(
            productTitle: $product->title,
            message: $data['message'],
            customerName: $data['name'] ?? null,
            customerPhone: $data['phone'] ?? null,
            details: $data['details'] ?? null,
        ));

        return response()->json(['message' => 'Вопрос отправлен. Мы ответим вам в ближайшее время.']);
    }
}
