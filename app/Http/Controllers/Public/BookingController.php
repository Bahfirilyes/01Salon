<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Salon;
use App\Models\Service;
use App\Services\Availability;
use App\Services\Push;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Prise de rendez-vous, côté client : prestation → coiffeur → jour → heure → prénom et téléphone. */
class BookingController extends Controller
{
    public function create(Salon $salon, Availability $availability)
    {
        abort_unless($salon->hasBooking() && $salon->is_active, 404);
        if ($salon->fideliteOn()) {
            return redirect()->away($salon->clientUrl()); // les rendez-vous se prennent dans la carte unique
        }

        return view('public.booking', [
            'salon' => $salon,
            'available' => $salon->bookingAvailable(),
            'services' => $salon->services()->where('active', true)->get(),
            'staff' => $salon->staff()->where('active', true)->get(),
            'days' => $availability->days($salon),
            'client' => session('client', []),
        ]);
    }

    public function slots(Request $request, Salon $salon, Availability $availability)
    {
        abort_unless($salon->bookingAvailable(), 404);
        $data = $request->validate([
            'service' => ['required', 'integer'],
            'staff' => ['nullable', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);
        $service = $salon->services()->where('active', true)->findOrFail($data['service']);
        $slots = $availability->slots($salon, $service, $data['staff'] ?? null, CarbonImmutable::parse($data['date']));

        return response()->json(['slots' => array_keys($slots)]);
    }

    public function store(Request $request, Salon $salon, Availability $availability)
    {
        abort_unless($salon->bookingAvailable(), 404);
        $data = $request->validate([
            'service' => ['required', Rule::exists('services', 'id')->where('salon_id', $salon->id)->where('active', true)],
            'staff' => ['nullable', Rule::exists('staff', 'id')->where('salon_id', $salon->id)->where('active', true)],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:20', fn ($a, $v, $fail) => Phone::valid($v) || $fail(__('Numéro de téléphone invalide.'))],
            'note' => ['nullable', 'string', 'max:190'],
        ], [], ['name' => __('prénom'), 'phone' => __('téléphone'), 'time' => __('heure'), 'service' => __('prestation')]);

        $booking = $availability->book($salon, Service::find($data['service']), $data['staff'] ?? null, CarbonImmutable::parse($data['date']), $data['time'], [
            'name' => $data['name'],
            'phone' => Phone::normalize($data['phone']),
            'note' => $data['note'] ?? null,
            'locale' => app()->getLocale(),
        ]);
        $request->session()->put('client', ['name' => $data['name'], 'phone' => Phone::display($data['phone'])]);

        // alerte sur le téléphone du salon
        Push::send($salon->owner, __('Nouveau rendez-vous', [], $salon->owner->locale), $booking->starts_at->format('d/m H:i').' · '.$booking->name.' · '.$booking->service_name, route('bookings.index', ['date' => $booking->starts_at->toDateString()]));

        return redirect()->route('booking.show', [$salon->slug, $booking->token])->with('booked', true);
    }

    public function show(Salon $salon, string $token)
    {
        return view('public.booking-show', ['salon' => $salon, 'booking' => $this->booking($salon, $token)]);
    }

    public function cancel(Salon $salon, string $token)
    {
        $booking = $this->booking($salon, $token);
        if ($booking->cancellable()) {
            $booking->forceFill(['status' => 'cancelled', 'cancelled_by' => 'client'])->save();
            Push::send($salon->owner, __('Rendez-vous annulé', [], $salon->owner->locale), $booking->starts_at->format('d/m H:i').' · '.$booking->name, route('bookings.index', ['date' => $booking->starts_at->toDateString()]));
        }

        return redirect()->route('booking.show', [$salon->slug, $booking->token])->with('status', __('Votre rendez-vous est annulé.'));
    }

    public function subscribe(Request $request, Salon $salon, string $token)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:1000'],
            'keys.p256dh' => ['required', 'string', 'max:200'],
            'keys.auth' => ['required', 'string', 'max:100'],
        ]);
        Push::subscribe($this->booking($salon, $token), $data);

        return response()->json(['ok' => true]);
    }

    private function booking(Salon $salon, string $token): Booking
    {
        return Booking::where('salon_id', $salon->id)->where('token', $token)->firstOrFail()->setRelation('salon', $salon);
    }
}
