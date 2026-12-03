<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    public static function search(string $q)
    {
        $query = Client::query();
        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
            $digits = Client::phoneKey($q);
            $query->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like)
                ->when($digits !== '', fn ($x) => $x->orWhere('phone_key', 'like', '%'.$digits.'%')));
        }

        return $query;
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $clients = self::search($q)->withCount(['appointments as visits_count' => fn ($x) => $x->where('status', 'completed')])
            ->withMax(['appointments as last_visit' => fn ($x) => $x->whereIn('status', ['completed', 'confirmed', 'checked_in'])], 'starts_at')
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('clients.index', ['clients' => $clients, 'q' => $q]);
    }

    public function show(Client $client): View
    {
        $appointments = $client->appointments()->with(['staff', 'lines', 'payments'])->get();
        $spent = $appointments->sum(fn ($a) => max(0, $a->paidCents())) / 100;

        return view('clients.show', [
            'client' => $client, 'appointments' => $appointments, 'spent' => $spent,
            'visits' => $appointments->where('status', 'completed')->count(),
            'noShows' => $appointments->where('status', 'no_show')->count(),
            'next' => $appointments->filter(fn ($a) => in_array($a->status, ['confirmed', 'pending_payment'], true) && $a->starts_at->gt(now()))->sortBy('starts_at')->first(),
        ]);
    }

    public function edit(Client $client): View
    {
        return view('clients.edit', ['client' => $client]);
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'email' => ['nullable', 'email', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'], 'allergies' => ['nullable', 'string', 'max:1000'], 'preferences' => ['nullable', 'string', 'max:1000'],
        ]);
        $client->update($data);

        return redirect()->route('clients.show', $client)->with('status', __('Client saved'));
    }
}
