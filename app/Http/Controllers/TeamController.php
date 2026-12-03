<?php

namespace App\Http\Controllers;

use App\Models\User;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/** Logins of the salon: front desk (reception) accounts. Staff logins are created from the staff profile. */
class TeamController extends Controller
{
    public function index(): View
    {
        return view('team.index', ['users' => User::where('organization_id', Tenant::id())->with('roles')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:160', 'unique:users,email'], 'password' => ['required', 'string', 'min:8', 'max:100']]);
        $user = User::create(['organization_id' => Tenant::id(), 'name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->assignRole(Role::findOrCreate('reception', 'web'));

        return redirect()->route('team.index')->with('status', __('Front desk login created'))->with('status_detail', $data['email']);
    }

    public function destroy(Request $request, int $user): RedirectResponse
    {
        $target = User::where('organization_id', Tenant::id())->findOrFail($user);
        abort_if($target->id === $request->user()->id || $target->hasRole('owner'), 403);
        $target->delete();

        return redirect()->route('team.index')->with('status', __('Login removed'));
    }
}
