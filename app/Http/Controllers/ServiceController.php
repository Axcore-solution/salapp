<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Staff;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The salon's menu: categories and services (owner only). */
class ServiceController extends Controller
{
    public function index(): View
    {
        return view('services.index', [
            'categories' => ServiceCategory::with(['services.staff'])->orderBy('sort')->orderBy('name')->get(),
            'loose' => Service::whereNull('category_id')->with('staff')->orderBy('sort')->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(new Service(['active' => true, 'duration_minutes' => 30, 'category_id' => $request->query('category')]));
    }

    public function edit(Service $service): View
    {
        return $this->form($service);
    }

    private function form(Service $service): View
    {
        return view('services.form', ['service' => $service, 'categories' => ServiceCategory::orderBy('sort')->orderBy('name')->get(), 'staffList' => Staff::orderBy('name')->get(), 'selected' => $service->exists ? $service->staff()->pluck('staff.id')->all() : []]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'category_id' => ['nullable', 'integer'], 'description' => ['nullable', 'string', 'max:1000'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:720'], 'price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'], 'active' => ['nullable', 'boolean'],
            'staff' => ['nullable', 'array'], 'staff.*' => ['integer'],
        ]);
        if (! empty($data['category_id']) && ! ServiceCategory::whereKey($data['category_id'])->exists()) {
            $data['category_id'] = null;
        }

        return $data;
    }

    private function fill(Service $service, array $data, Request $request): void
    {
        $service->fill([
            'name' => $data['name'], 'category_id' => $data['category_id'] ?? null, 'description' => $data['description'] ?? null, 'duration_minutes' => $data['duration_minutes'],
            'price_cents' => (int) round($data['price'] * 100), 'sort' => $data['sort'] ?? 0, 'active' => $request->boolean('active'),
        ])->save();
        $ids = Staff::whereIn('id', $data['staff'] ?? [])->pluck('id');
        // Keep per-staff price overrides of people who still perform the service.
        $existing = $service->staff()->get()->keyBy('id');
        $service->staff()->sync($ids->mapWithKeys(fn ($id) => [$id => ['price_cents' => $existing->get($id)?->pivot?->price_cents]])->all());
        foreach ((array) $request->input('override', []) as $staffId => $price) {
            if ($ids->contains((int) $staffId)) {
                $service->staff()->updateExistingPivot((int) $staffId, ['price_cents' => is_numeric($price) && $price !== '' ? (int) round($price * 100) : null]);
            }
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $service = new Service(['organization_id' => Tenant::id()]);
        $this->fill($service, $data, $request);

        return redirect()->route('services.index')->with('status', __('Service added'))->with('status_detail', $service->name);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $this->fill($service, $this->validated($request), $request);

        return redirect()->route('services.index')->with('status', __('Service saved'));
    }

    public function destroy(Service $service): RedirectResponse
    {
        // Past appointments keep their own copy of the name, duration and price, so deleting is safe.
        $service->delete();

        return redirect()->route('services.index')->with('status', __('Service deleted'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);
        ServiceCategory::create(['name' => $data['name'], 'sort' => (int) ServiceCategory::max('sort') + 1]);

        return redirect()->route('services.index')->with('status', __('Category added'));
    }

    public function updateCategory(Request $request, ServiceCategory $category): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'sort' => ['nullable', 'integer', 'min:0', 'max:9999']]);
        $category->update(['name' => $data['name'], 'sort' => $data['sort'] ?? $category->sort, 'active' => $request->boolean('active', true)]);

        return redirect()->route('services.index')->with('status', __('Category saved'));
    }

    public function destroyCategory(ServiceCategory $category): RedirectResponse
    {
        $category->delete(); // its services stay, uncategorised

        return redirect()->route('services.index')->with('status', __('Category deleted'));
    }
}
