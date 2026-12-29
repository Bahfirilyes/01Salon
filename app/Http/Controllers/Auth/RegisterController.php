<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SalonFactory;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function __construct()
    {
        abort_unless(config('salon.registration'), 404);
    }

    public function show()
    {
        return view('auth.register');
    }

    public function store(Request $request, SalonFactory $factory)
    {
        $data = $request->validate([
            'salon' => ['required', 'string', 'max:120'],
            'kind' => ['required', Rule::in(['men', 'women'])],
            'name' => ['required', 'string', 'max:120'],
            'whatsapp' => ['required', 'string', 'max:20', fn ($a, $v, $fail) => Phone::valid($v) || $fail(__('Numéro de téléphone invalide.'))],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [], ['salon' => __('nom du salon'), 'name' => __('votre nom'), 'whatsapp' => __('numéro WhatsApp')]);

        $salon = $factory->create($data);
        Auth::login($salon->owner);
        $request->session()->regenerate();

        return redirect()->route('settings.edit')->with('status', __('Bienvenue ! Vérifiez vos horaires, vos prestations et votre équipe, puis imprimez votre affiche QR.'));
    }
}
