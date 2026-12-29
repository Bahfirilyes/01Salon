<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use Illuminate\Http\Request;

/** Équipe : chaque coiffeur a son propre agenda de rendez-vous. */
class StaffController extends Controller
{
    public function index(Request $request)
    {
        return view('dashboard.staff', ['members' => $request->attributes->get('salon')->staff()->get()]);
    }

    public function store(Request $request)
    {
        $salon = $request->attributes->get('salon');
        if (! $salon->canAddStaff()) {
            return back()->with('error', __('Votre formule :plan est limitée à :n coiffeurs. Passez au Pro pour en ajouter.', ['plan' => $salon->planName(), 'n' => $salon->limit('max_staff')]));
        }
        $data = $request->validate(['name' => ['required', 'string', 'max:80']], [], ['name' => __('nom')]);
        $salon->staff()->create($data + ['position' => (int) $salon->staff()->max('position') + 1]);

        return back()->with('status', __('Coiffeur ajouté.'));
    }

    public function update(Request $request, Staff $staff)
    {
        $this->own($request, $staff);
        $data = $request->validate(['name' => ['required', 'string', 'max:80']], [], ['name' => __('nom')]);
        $staff->update($data + ['active' => $request->boolean('active')]);

        return back()->with('status', __('Enregistré.'));
    }

    public function destroy(Request $request, Staff $staff)
    {
        $this->own($request, $staff);
        if ($staff->bookings()->where('status', 'confirmed')->where('starts_at', '>=', now())->exists()) {
            return back()->with('error', __(':name a des rendez-vous à venir : désactivez-le plutôt, ou annulez ses rendez-vous.', ['name' => $staff->name]));
        }
        $staff->delete();

        return back()->with('status', __('Coiffeur supprimé.'));
    }

    private function own(Request $request, Staff $staff): void
    {
        abort_unless($staff->salon_id === $request->attributes->get('salon')->id, 404);
    }
}
