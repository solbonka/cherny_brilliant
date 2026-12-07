<?php

use App\Mail\ProductQuestionMail;
use App\Models\Product;
use Illuminate\Support\Facades\Mail;

it('sends a product question email', function () {
    Mail::fake();
    $product = Product::query()->create([
        'title' => 'Тестовое пальто',
        'price' => 100,
        'is_published' => true,
    ]);

    $this->postJson(route('product-questions.store'), [
        'product_id' => $product->id,
        'name' => 'Иван',
        'phone' => '+79001234567',
        'message' => 'Подходит ли размер M?',
        'details' => 'размер M',
    ])->assertOk()->assertJsonPath('message', 'Вопрос отправлен. Мы ответим вам в ближайшее время.');

    Mail::assertSent(ProductQuestionMail::class, function (ProductQuestionMail $mail) use ($product) {
        return $mail->productTitle === $product->title
            && $mail->message === 'Подходит ли размер M?'
            && $mail->customerName === 'Иван'
            && $mail->details === 'размер M';
    });
});

it('validates the product question payload', function () {
    Mail::fake();

    $this->postJson(route('product-questions.store'), [
        'product_id' => 999999,
        'message' => '',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['product_id', 'message']);

    Mail::assertNothingSent();
});
