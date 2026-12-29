<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\Availability;
use App\Services\Fidelite;
use App\Services\Push;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Agenda des rendez-vous, jour par jour et par coiffeur. */
class BookingController extends Controller
{
    public function index(Request $request, Availability $availability)
    {
        $salon = $request->attributes->get('salon');
        $date = rescue(fn () => CarbonImmutable::parse((string) $request->query('date', today()->toDateString()))->startOfDay(), CarbonImmutable::today(), false);

        $bookings = $salon->bookings()->with('staff')
            ->where('starts_at', '>=', $date)->where('starts_at', '<', $date->addDay())
            ->orderBy('starts_at')->get();

        return view('dashboard.bookings', [
            'date' => $date,
            'bookings' => $bookings,
            'staff' => $salon->staff()->where('active', true)->get(),
            'services' => $salon->services()->where('active', true)->get(),
            'upcoming' => $salon->bookings()->where('status', 'confirmed')->where('starts_at', '>=', now())->count(),
        ]);
    }

    /** Heures libres pour un rendez-vous pris par le salon (sans délai minimum). */
    public function slots(Request $request, Availability $availability)
    {
        $salon = $request->attributes->get('salon');
        $data = $request->validate(['service' => ['required', 'integer'], 'staff' => ['nullable', 'integer'], 'date' => ['required', 'date_format:Y-m-d']]);
        $service = $salon->services()->findOrFail($data['service']);

        return response()->json(['slots' => array_keys($availability->slots($salon, $service, $data['staff'] ?? null, CarbonImmutable::parse($data['date']), bySalon: true))]);
    }

    /** Rendez-vous pris par téléphone ou au comptoir. */
    public function store(Request $request, Availability $availability)
    {
        $salon = $request->attributes->get('salon');
        $data = $request->validate([
            'service' => ['required', Rule::exists('services', 'id')->where('salon_id', $salon->id)],
            'staff' => ['nullable', Rule::exists('staff', 'id')->where('salon_id', $salon->id)],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:20', fn ($a, $v, $fail) => Phone::valid($v) || $fail(__('Numéro de téléphone invalide.'))],
        ]);
        $service = $salon->services()->findOrFail($data['service']);
        $booking = $availability->book($salon, $service, $data['staff'] ?? null, CarbonImmutable::parse($data['date']), $data['time'], [
            'name' => $data['name'],
            'phone' => Phone::normalize($data['phone']),
            'locale' => $salon->default_locale,
        ], bySalon: true);

        return redirect()->route('bookings.index', ['date' => $booking->starts_at->toDateString()])
            ->with('status', __('Rendez-vous ajouté : :time, :name.', ['time' => $booking->starts_at->format('H:i'), 'name' => $booking->name]))
            ->with('share', $booking->url());
    }

    public function update(Request $request, Booking $booking, string $action, Fidelite $fidelite)
    {
        $salon = $request->attributes->get('salon');
        abort_unless($booking->salon_id === $salon->id, 404);
        $booking->setRelation('salon', $salon);

        if ($action === 'cancel' && $booking->status === 'confirmed') {
            $booking->forceFill(['status' => 'cancelled', 'cancelled_by' => 'salon'])->save();
            Push::send($booking, __('Rendez-vous annulé', [], $booking->locale), __(':salon a annulé votre rendez-vous du :date. Contactez le salon pour en choisir un autre.', ['salon' => $salon->name, 'date' => $booking->starts_at->format('d/m H:i')], $booking->locale), $booking->url());
        } elseif (in_array($action, ['done', 'no_show'], true) && in_array($booking->status, ['confirmed', 'done', 'no_show'], true)) {
            $booking->forceFill(['status' => $action])->save();
            if ($action === 'done') {
                $fidelite->stamp($booking);
            }
        }

        return back();
    }
}
