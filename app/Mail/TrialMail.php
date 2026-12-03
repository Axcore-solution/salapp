<?php

namespace App\Mail;

use App\Support\Fmt;
use Axcore\CoreSaas\Mail\BrandedMailable;
use Axcore\CoreSaas\Models\Organization;

/** Free-trial emails to the salon owner: welcome after signup and the two "trial ends" reminders. */
class TrialMail extends BrandedMailable
{
    private static function button(Organization $org, string $url, string $label): string
    {
        return '<p style="margin:20px 0"><a href="'.e($url).'" style="display:inline-block;background:'.e($org->brandColor()).';color:#fff;padding:12px 20px;border-radius:9px;text-decoration:none;font-weight:bold">'.e($label).'</a></p>';
    }

    public static function welcome(Organization $org, string $ownerName): self
    {
        return Fmt::in(Fmt::orgLocale($org), function () use ($org, $ownerName) {
            $ends = Fmt::longDate($org->activeSubscription?->trial_ends_at ?? now()->addDays(14));
            $html = '<p>'.e(__('Hi :name,', ['name' => $ownerName])).'</p>'
                .'<p>'.__('Welcome to Salapp! Your 14-day free trial of :salon has started. Everything is included and no credit card is needed.', ['salon' => '<b>'.e($org->name).'</b>']).'</p>'
                .'<p>'.e(__('Your trial runs until :date.', ['date' => $ends])).'</p>'
                .'<p><b>'.e(__('What to do first')).'</b></p><ol style="padding-left:20px;line-height:1.8"><li>'.e(__('Build your services menu')).'</li><li>'.e(__('Add your team and their hours')).'</li><li>'.e(__('Share your booking link:')).' <a href="'.e(url('/s/'.$org->slug)).'" style="color:'.e($org->brandColor()).'">'.e(url('/s/'.$org->slug)).'</a></li></ol>'
                .self::button($org, route('login'), __('Log in to Salapp'))
                .'<p style="font-size:13px;color:#6b5a65">'.e(__('Questions? Just reply to this email or write to mail@axcore.org.')).'</p>';

            return new self($org, __('Welcome to Salapp: your free trial has started'), $html);
        });
    }

    /** $ended: the trial is over (or ends today); otherwise it ends in a few days. */
    public static function reminder(Organization $org, string $ownerName, bool $ended): self
    {
        return Fmt::in(Fmt::orgLocale($org), function () use ($org, $ownerName, $ended) {
            $date = Fmt::longDate($org->activeSubscription?->trial_ends_at ?? now());
            $html = '<p>'.e(__('Hi :name,', ['name' => $ownerName])).'</p>'
                .'<p>'.e($ended ? __('Your Salapp free trial for :salon ends today.', ['salon' => $org->name]) : __('Your Salapp free trial for :salon ends on :date.', ['salon' => $org->name, 'date' => $date])).'</p>'
                .'<p>'.e(__('Your data is safe: nothing is deleted. Choose a plan to keep your online booking page and calendar running.')).'</p>'
                .self::button($org, route('billing.index'), __('Choose a plan'));

            return new self($org, $ended ? __('Your Salapp trial ends today') : __('Your Salapp trial ends soon'), $html);
        });
    }
}
