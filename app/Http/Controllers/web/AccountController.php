<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $addressesEnabled = SiteSetting::bool('customer_addresses_enabled', false);

        return Inertia::render('Account/Index', [
            'customer' => $user->only('name', 'email', 'phone'),
            'addressesEnabled' => $addressesEnabled,
            'addresses' => $addressesEnabled
                ? $user->addresses()->orderByDesc('is_default')->orderByDesc('created_at')->get()
                : [],
            'orders' => $user->orders()->latest()->limit(30)->get(),
            'favoriteProductIds' => $user->favoriteProducts()->pluck('products.id')->map(fn ($id): int => (int) $id),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:24', 'regex:/^(?:\+?7|8)[0-9\s()\-]{10,20}$/'],
        ]);

        if (filled($data['phone'] ?? null)) {
            $data['phone'] = $this->normalizePhone($data['phone']);
        }

        $user->fill($data);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return back()->with('status', 'Данные профиля сохранены.');
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $this->ensureAddressBookEnabled();
        $data = $this->validatedAddress($request);
        $user = $request->user();
        $data['is_default'] = (bool) ($data['is_default'] ?? false) || ! $user->addresses()->exists();

        if ($data['is_default']) {
            $user->addresses()->update(['is_default' => false]);
        }

        $user->addresses()->create($data);

        return back()->with('status', 'Адрес сохранён.');
    }

    public function updateAddress(Request $request, int $address): RedirectResponse
    {
        $this->ensureAddressBookEnabled();
        $address = $request->user()->addresses()->findOrFail($address);
        $data = $this->validatedAddress($request);
        $wasDefault = $address->is_default;

        if (! empty($data['is_default'])) {
            $request->user()->addresses()->update(['is_default' => false]);
        } elseif ($wasDefault) {
            $replacement = $request->user()->addresses()
                ->where('id', '!=', $address->id)
                ->latest()
                ->first();

            if ($replacement) {
                $replacement->update(['is_default' => true]);
            } else {
                $data['is_default'] = true;
            }
        }

        $address->update($data);

        return back()->with('status', 'Адрес обновлён.');
    }

    public function destroyAddress(Request $request, int $address): RedirectResponse
    {
        $this->ensureAddressBookEnabled();
        $addresses = $request->user()->addresses();
        $address = $addresses->findOrFail($address);
        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault && $addresses->exists()) {
            $addresses->latest()->first()?->update(['is_default' => true]);
        }

        return back()->with('status', 'Адрес удалён.');
    }

    private function validatedAddress(Request $request): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:24', 'regex:/^(?:\+?7|8)[0-9\s()\-]{10,20}$/'],
            'city' => ['required', 'string', 'max:255'],
            'street' => ['required', 'string', 'max:255'],
            'house' => ['required', 'string', 'max:80'],
            'apartment' => ['nullable', 'string', 'max:80'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $data['phone'] = $this->normalizePhone($data['phone']);

        return $data;
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        return str_starts_with($digits, '8') ? '7'.substr($digits, 1) : $digits;
    }

    private function ensureAddressBookEnabled(): void
    {
        abort_unless(SiteSetting::bool('customer_addresses_enabled', false), 404);
    }
}
