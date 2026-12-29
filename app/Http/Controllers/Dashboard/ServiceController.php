<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;

/** Prestations proposées à la réservation (nom, durée, prix). */
class ServiceController extends Controller
{
    public function index(Request $request)
    {
        return view('dashboard.services', ['services' => $request->attributes->get('salon')->services()->get()]);
    }

    public function store(Request $request)
    {
        $salon = $request->attributes->get('salon');
        $salon->services()->create($this->validated($request) + ['position' => (int) $salon->services()->max('position') + 1]);

        return back()->with('status', __('Prestation ajoutée.'));
    }

    public function update(Request $request, Service $service)
    {
        $this->own($request, $service);
        $service->update($this->validated($request));

        return back()->with('status', __('Prestation enregistrée.'));
    }

    public function destroy(Request $request, Service $service)
    {
        $this->own($request, $service);
        $service->delete();

        return back()->with('status', __('Prestation supprimée.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'duration' => ['required', 'integer', 'min:5', 'max:600'],
            'price' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ], [], ['name' => __('nom'), 'duration' => __('durée'), 'price' => __('prix')]);

        return $data + ['active' => $request->boolean('active', true)];
    }

    private function own(Request $request, Service $service): void
    {
        abort_unless($service->salon_id === $request->attributes->get('salon')->id, 404);
    }
}
