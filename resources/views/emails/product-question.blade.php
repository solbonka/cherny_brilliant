<x-mail::message>
# Вопрос о товаре

**Товар:** {{ $productTitle }}

@if ($details)
**Вариант:** {{ $details }}
@endif

@if ($customerName)
**Имя:** {{ $customerName }}
@endif

@if ($customerPhone)
**Телефон:** {{ $customerPhone }}
@endif

**Сообщение:**

{{ $message }}

С уважением,<br>
{{ config('app.name') }}
</x-mail::message>
