<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Salon;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string'],
        ]);
        if (! $this->attempt($data['login'], $data['password'], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['login' => __('Identifiant ou mot de passe incorrect.')]);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /** Connexion par e-mail, ou par le numéro de téléphone / WhatsApp du salon (« 0555 12 34 56 », « +213… »). */
    private function attempt(string $login, string $password, bool $remember): bool
    {
        if (str_contains($login, '@')) {
            return Auth::attempt(['email' => $login, 'password' => $password], $remember);
        }
        $number = Phone::normalize($login);
        if (! $number || strlen($number) < 9) {
            return false;
        }
        $last9 = substr($number, -9);
        $emails = Salon::with('owner:id,email')
            ->where(fn ($q) => $q->where('whatsapp', 'like', "%$last9")->orWhereRaw("REPLACE(REPLACE(REPLACE(phone, ' ', ''), '.', ''), '-', '') LIKE ?", ["%$last9"]))
            ->get(['id', 'user_id', 'whatsapp', 'phone'])
            ->filter(fn (Salon $s) => Phone::normalize($s->whatsapp) === $number || Phone::normalize($s->phone) === $number)
            ->map(fn (Salon $s) => $s->owner?->email)->filter()->unique();

        foreach ($emails as $email) {
            if (Auth::attempt(['email' => $email, 'password' => $password], $remember)) {
                return true;
            }
        }

        return false;
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
