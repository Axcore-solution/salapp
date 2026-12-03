<?php

namespace App\Http\Controllers;

use App\Mail\NewDemoRequest;
use App\Models\DemoRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class DemoRequestController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'salon_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'message' => ['nullable', 'string', 'max:2000'],
            'website' => ['nullable', 'max:0'], // honeypot
        ]);

        $demoRequest = DemoRequest::create(collect($data)->except('website')->all());

        try {
            Mail::to(config('mail.demo_requests_to', 'perfect.fahad@gmail.com'))->send(new NewDemoRequest($demoRequest));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('status', 'ok')->withFragment('demo');
    }
}
