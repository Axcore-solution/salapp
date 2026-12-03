<?php

namespace App\Http\Controllers;

use App\Models\SalonSettings;
use App\Support\ImageStore;
use Axcore\CoreSaas\Models\Organization;
use Axcore\CoreSaas\Support\Color;
use Axcore\CoreSaas\Support\Currencies;
use Axcore\CoreSaas\Support\Locales;
use Axcore\CoreSaas\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public const SWATCHES = ['#42052d', '#7a1f56', '#b05e45', '#1f3a5f', '#2f6f8f', '#3d8a5f', '#c0392b', '#d68910', '#111827'];

    public function edit(): View
    {
        $org = Tenant::current();

        return view('settings.edit', [
            'organization' => $org, 'settings' => SalonSettings::for($org), 'swatches' => self::SWATCHES,
            'zones' => collect(\DateTimeZone::listIdentifiers())->groupBy(fn ($z) => explode('/', $z)[0]),
            'onlineCurrency' => in_array(strtoupper((string) $org->currency), ['USD', 'EUR', 'GBP'], true),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $org = Tenant::current();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('organizations', 'slug')->ignore($org->id)],
            'billing_email' => ['nullable', 'email', 'max:160'], 'notify_email' => ['nullable', 'email', 'max:160'],
            'address' => ['nullable', 'string', 'max:255'], 'phone' => ['nullable', 'string', 'max:40'],
            'brand_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'locale' => ['required', Rule::in(Locales::codes())], 'currency' => ['required', Rule::in(Currencies::codes())],
            'timezone' => ['required', Rule::in(\DateTimeZone::listIdentifiers())],
            'logo' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096', 'dimensions:min_width=40,min_height=40,max_width=6000,max_height=6000'],
            'slot_step' => ['required', 'integer', Rule::in([5, 10, 15, 20, 30, 45, 60])],
            'lead_hours' => ['required', 'integer', 'min:0', 'max:720'], 'max_days' => ['required', 'integer', 'min:1', 'max:365'], 'buffer_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'deposit_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'refund_window_hours' => ['required', 'integer', 'min:0', 'max:2160'],
            'late_cancel_fee_type' => ['required', Rule::in(['none', 'percent', 'fixed'])],
            'late_cancel_fee_percent' => ['nullable', 'integer', 'min:0', 'max:100'], 'late_cancel_fee_amount' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'refund_policy_text' => ['nullable', 'string', 'max:1500'],
        ]);

        $update = [
            'name' => $data['name'], 'slug' => $data['slug'], 'billing_email' => $data['billing_email'] ?? null, 'address' => $data['address'] ?? null, 'phone' => $data['phone'] ?? null,
            'locale' => $data['locale'], 'currency' => $data['currency'],
            'brand_color' => isset($data['brand_color']) ? Color::normalize($data['brand_color'], $org->brandColor()) : $org->brand_color,
        ];

        if ($request->hasFile('logo')) {
            $path = ImageStore::png($request->file('logo'), 'logos', (string) $org->id);
            if (! $path) {
                return back()->withInput()->with('error', __('That image could not be read. Please upload a PNG or JPG.'));
            }
            ImageStore::delete($org->logoDiskPath(), 'logos');
            $update['logo_path'] = $path;
        } elseif ($request->boolean('remove_logo')) {
            ImageStore::delete($org->logoDiskPath(), 'logos');
            $update['logo_path'] = null;
        }
        $org->update($update);

        $fee = match ($data['late_cancel_fee_type']) {
            'percent' => (int) ($data['late_cancel_fee_percent'] ?? 0),
            'fixed' => (int) round(((float) ($data['late_cancel_fee_amount'] ?? 0)) * 100),
            default => 0,
        };
        SalonSettings::for($org)->update([
            'timezone' => $data['timezone'], 'slot_step' => $data['slot_step'], 'lead_hours' => $data['lead_hours'], 'max_days' => $data['max_days'], 'buffer_minutes' => $data['buffer_minutes'],
            'deposit_percent' => $data['deposit_percent'], 'public_enabled' => $request->boolean('public_enabled'), 'refunds_enabled' => $request->boolean('refunds_enabled'),
            'refund_window_hours' => $data['refund_window_hours'], 'late_cancel_fee_type' => $data['late_cancel_fee_type'], 'late_cancel_fee_value' => $fee,
            'no_show_keeps_deposit' => $request->boolean('no_show_keeps_deposit'), 'refund_policy_text' => $data['refund_policy_text'] ?? null, 'notify_email' => $data['notify_email'] ?? null,
        ]);

        return redirect()->route('settings.edit')->with('status', __('Settings saved'))->with('status_detail', __('Your public booking page and emails now use the new settings.'))
            ->withCookie(cookie('lang', $data['locale'], 60 * 24 * 365));
    }
}
