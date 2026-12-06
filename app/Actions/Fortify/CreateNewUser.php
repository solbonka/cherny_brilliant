<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Fortify\Features;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        abort_unless(SiteSetting::bool('customer_registration_enabled', Features::enabled(Features::registration())), 403);

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'phone' => ['nullable', 'string', 'max:24', 'regex:/^(?:\+?7|8)[0-9\s()\-]{10,20}$/'],
            'password' => $this->passwordRules(),
        ])->validate();

        $phone = isset($input['phone']) ? preg_replace('/\D/', '', $input['phone']) : null;
        if ($phone && str_starts_with($phone, '8')) {
            $phone = '7'.substr($phone, 1);
        }

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $phone,
            'password' => $input['password'],
        ]);
    }
}
