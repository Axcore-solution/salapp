<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Staff;
use App\Models\StaffTimeOff;
use App\Models\User;
use App\Support\ImageStore;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/** Team members who take appointments (owner only): profile, weekly hours, days off, services, optional login. */
class StaffController extends Controller
{
    public const SWATCHES = ['#7a1f56', '#b05e45', '#2f6f8f', '#3d8a5f', '#c0392b', '#8e6bbf', '#d68910', '#1f3a5f'];

    public function index(): View
    {
        return view('staff.index', ['staffList' => Staff::with(['services', 'user', 'timeOff'])->orderBy('sort')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return $this->form(new Staff(['active' => true, 'color' => self::SWATCHES[Staff::count() % count(self::SWATCHES)], 'working_hours' => Staff::defaultHours()]));
    }

    public function edit(Staff $staff): View
    {
        return $this->form($staff->load('services', 'user', 'timeOff'));
    }

    private function form(Staff $staff): View
    {
        return view('staff.form', [
            'staff' => $staff, 'services' => Service::with('category')->orderBy('sort')->orderBy('name')->get(), 'swatches' => self::SWATCHES,
            'overrides' => $staff->exists ? $staff->services->mapWithKeys(fn ($s) => [$s->id => $s->pivot->price_cents]) : collect(),
        ]);
    }

    private function rules(?Staff $staff): array
    {
        return [
            'name' => ['required', 'string', 'max:120'], 'title' => ['nullable', 'string', 'max:120'], 'bio' => ['nullable', 'string', 'max:2000'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'photo' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096', 'dimensions:min_width=40,min_height=40,max_width=6000,max_height=6000'],
            'hours' => ['nullable', 'array'], 'hours.*.*.*' => ['nullable', 'date_format:H:i'],
            'services' => ['nullable', 'array'], 'services.*' => ['integer'],
            'login_email' => ['nullable', 'email', 'max:160', Rule::unique('users', 'email')->ignore($staff?->user_id)],
            'login_password' => ['nullable', 'string', 'min:8', 'max:100'],
        ];
    }

    private function hours(Request $request): array
    {
        $out = [];
        foreach (array_keys(Staff::DAYS) as $day) {
            $out[$day] = [];
            foreach ((array) $request->input("hours.$day", []) as $range) {
                $from = $range[0] ?? null;
                $to = $range[1] ?? null;
                if ($from && $to && $from < $to) {
                    $out[$day][] = [$from, $to];
                }
            }
        }

        return $out;
    }

    private function save(Request $request, Staff $staff, array $data): void
    {
        $staff->fill([
            'name' => $data['name'], 'title' => $data['title'] ?? null, 'bio' => $data['bio'] ?? null, 'color' => $data['color'], 'sort' => $data['sort'] ?? 0,
            'active' => $request->boolean('active'), 'working_hours' => $this->hours($request),
        ]);
        if ($request->hasFile('photo')) {
            $path = ImageStore::png($request->file('photo'), 'staff', (string) Tenant::id(), 600);
            if ($path) {
                ImageStore::delete($staff->photo_path, 'staff');
                $staff->photo_path = $path;
            }
        } elseif ($request->boolean('remove_photo')) {
            ImageStore::delete($staff->photo_path, 'staff');
            $staff->photo_path = null;
        }
        $staff->organization_id ??= Tenant::id();
        $staff->save();

        $sync = [];
        foreach (Service::whereIn('id', $data['services'] ?? [])->pluck('id') as $id) {
            $o = $request->input("override.$id");
            $sync[$id] = ['price_cents' => is_numeric($o) && $o !== '' ? (int) round($o * 100) : null];
        }
        $staff->services()->sync($sync);

        // Optional login (role staff)
        if ($request->boolean('remove_login') && $staff->user) {
            $user = $staff->user;
            $staff->update(['user_id' => null]);
            if (! $user->hasAnyRole(['owner', 'reception'])) {
                $user->delete();
            }
        } elseif (! empty($data['login_email'])) {
            if ($staff->user) {
                $staff->user->update(array_filter(['email' => $data['login_email'], 'name' => $staff->name, 'password' => $data['login_password'] ?? null]));
            } elseif (! empty($data['login_password'])) {
                $user = User::create(['organization_id' => Tenant::id(), 'name' => $staff->name, 'email' => $data['login_email'], 'password' => $data['login_password']]);
                $user->assignRole(Role::findOrCreate('staff', 'web'));
                $staff->update(['user_id' => $user->id]);
            }
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(null));
        if (! empty($data['login_email']) && empty($data['login_password'])) {
            return back()->withInput()->withErrors(['login_password' => __('Choose a password (at least 8 characters) for the new login.')]);
        }
        $staff = new Staff;
        $this->save($request, $staff, $data);

        return redirect()->route('staff.edit', $staff)->with('status', __('Staff member added'))->with('status_detail', __('Now choose the services they perform and their hours.'));
    }

    public function update(Request $request, Staff $staff): RedirectResponse
    {
        $this->save($request, $staff, $request->validate($this->rules($staff)));

        return redirect()->route('staff.index')->with('status', __('Staff member saved'));
    }

    /** Hides (or shows again) a staff member. Their past appointments stay. */
    public function destroy(Staff $staff): RedirectResponse
    {
        $staff->update(['active' => ! $staff->active]);

        return back()->with('status', $staff->active ? __('Staff member is visible again') : __('Staff member hidden from booking'));
    }

    public function addTimeOff(Request $request, Staff $staff): RedirectResponse
    {
        $data = $request->validate(['starts_on' => ['required', 'date_format:Y-m-d'], 'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'], 'note' => ['nullable', 'string', 'max:160']]);
        StaffTimeOff::create($data + ['staff_id' => $staff->id, 'organization_id' => Tenant::id()]);

        return redirect()->route('staff.edit', $staff)->withFragment('time-off')->with('status', __('Days off saved'));
    }

    public function removeTimeOff(StaffTimeOff $timeOff): RedirectResponse
    {
        $staffId = $timeOff->staff_id;
        $timeOff->delete();

        return redirect()->route('staff.edit', $staffId)->withFragment('time-off')->with('status', __('Days off removed'));
    }
}
