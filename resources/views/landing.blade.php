@php
  use Axcore\CoreSaas\Support\Currencies;
  use Axcore\CoreSaas\Support\Locales;
  $loc = Locales::current();
  $cur = Currencies::normalize(request()->attributes->get('display_currency'));
  $price = Currencies::price($cur);
  $usd = Currencies::PRICES['USD'];
  $m = fn ($v) => Currencies::format($v, $cur, $loc);
  $faq = [
    [__('Do my clients need an account to book?'), __('No. They pick services, a time, enter their name and phone, and they are booked. They get an email with a link to view or cancel.')],
    [__('Can clients pay online?'), __('You choose what you accept: pay at the salon, online, or both. Connect your own Stripe or PayPal account and ask for a deposit (1 to 99 percent), the full amount, or let the client pick. Online payments work in USD, EUR and GBP.')],
    [__('How do deposits work?'), __('You set a deposit of 1 to 99 percent, or ask for the full amount, and clients pay it online when they book. Bookings paid at the salon have no deposit. Your accounting shows deposits held and deposits earned separately.')],
    [__('What happens when someone cancels?'), __('You set the rules once: how many hours before the appointment cancelling is free, and any late fee, as a fixed amount or a percentage of the total or of what was paid. Clients see exactly what they get back before they confirm, and online refunds are issued automatically. Reception and staff can override the refund when they cancel.')],
    [__('Can each stylist have their own login?'), __('Yes. Staff only see their own calendar and appointments and can check clients in and take payments. A front desk login sees everything except accounting, settings and billing.')],
    [__('Does it work on tablets and phones?'), __('Yes. Salapp is built for touch: tap a booking for details, tap an empty time to book, and on phones the calendar becomes an agenda. It runs in the browser, with a light and a dark mode.')],
    [__('Can I export my data?'), __('Yes. Clients, appointments, payments, services, staff, expenses and your books can be exported as CSV or PDF, or printed, whenever you like.')],
    [__('Is my salon data kept private?'), __('Yes. Every salon is kept completely separate from the others, and staff only see what their role allows.')],
    [__('Is it available in my language?'), __('Salapp is available in English, Italian, German and Portuguese, and shows prices in your currency.')],
    [__('What happens after the 14-day trial?'), __('You choose a monthly or yearly plan to continue. No card is needed to start, so nothing is charged by surprise, and all your salon data is kept.')],
    [__('Do you take a commission on bookings?'), __('No. You pay only the subscription. Stripe or PayPal charge their own processing fees on online payments.')],
    [__('How do I get started?'), __('Start your free trial: sign up in a minute, no credit card needed, and everything is included for 14 days. Prefer a guided tour? Request a demo and we set up your salon with your own menu and team. Subscriptions are billed monthly or yearly through the Axcore billing portal.')],
  ];
  $ldFaq = collect($faq)->map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]])->all();
  $ldApp = ['@context' => 'https://schema.org', '@type' => 'SoftwareApplication', 'name' => 'Salapp', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'url' => 'https://salapp.axcore.org/', 'image' => 'https://salapp.axcore.org/assets/landing/salapp-og.png', 'inLanguage' => Locales::htmlLang(), 'description' => __('Online booking and salon management for salons and barber shops.').' '.__('14-day free trial, no credit card required.'), 'publisher' => ['@type' => 'Organization', 'name' => 'Axcore Solutions', 'url' => 'https://axcore.org'], 'offers' => [['@type' => 'Offer', 'name' => __('Monthly'), 'price' => (string) $usd[0], 'priceCurrency' => 'USD', 'url' => 'https://salapp.axcore.org/signup', 'availability' => 'https://schema.org/InStock'], ['@type' => 'Offer', 'name' => __('Yearly'), 'price' => (string) $usd[1], 'priceCurrency' => 'USD', 'url' => 'https://salapp.axcore.org/signup', 'availability' => 'https://schema.org/InStock']]];
  $ldFaqDoc = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'inLanguage' => Locales::htmlLang(), 'mainEntity' => $ldFaq];
  $ldOrg = ['@context' => 'https://schema.org', '@type' => 'Organization', 'name' => 'Axcore Solutions', 'url' => 'https://axcore.org', 'logo' => 'https://salapp.axcore.org/assets/brand/axcore-mark.png', 'email' => 'mail@axcore.org'];
  $ldCrumb = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Salapp', 'item' => 'https://salapp.axcore.org/']]];
  $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
@endphp
<!DOCTYPE html>
<html lang="{{ Locales::htmlLang() }}" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@include('partials.theme-head')
<title>{{ __('Salon Booking Software with Deposits | Salapp') }}</title>
<meta name="description" content="{{ __('Online booking, team calendar, deposits and refund rules for salons and barber shops. Start your 14-day free trial, no credit card.') }}">
<link rel="canonical" href="https://salapp.axcore.org/">
@foreach (Locales::ALL as $code => $row)
<link rel="alternate" hreflang="{{ $row[2] }}" href="https://salapp.axcore.org/?lang={{ $code }}">
@endforeach
<link rel="alternate" hreflang="x-default" href="https://salapp.axcore.org/">
<meta name="theme-color" content="#2a041c">
<link rel="icon" href="/assets/brand/favicon.ico" sizes="any">
<link rel="apple-touch-icon" href="/assets/brand/apple-touch-icon.png">
<link rel="manifest" href="/manifest.webmanifest">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Salapp">
<meta property="og:locale" content="{{ $loc }}">
<meta property="og:title" content="{{ __('Salapp: fill every chair, lose no-shows') }}">
<meta property="og:description" content="{{ __('Online booking, deposits and refunds, a team calendar and accounting for salons and barber shops.') }}">
<meta property="og:url" content="https://salapp.axcore.org/">
<meta property="og:image" content="https://salapp.axcore.org/assets/landing/salapp-og.png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ __('Salapp: fill every chair, lose no-shows') }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ __('Salapp: fill every chair, lose no-shows') }}">
<meta name="twitter:description" content="{{ __('Online booking, deposits and refunds, a team calendar and accounting for salons and barber shops.') }}">
<meta name="twitter:image" content="https://salapp.axcore.org/assets/landing/salapp-og.png">
<link rel="preload" href="/assets/fonts/inter-latin-wght.woff2" as="font" type="font/woff2" crossorigin>
<style>
@font-face{font-family:'Inter';font-weight:100 900;font-display:swap;src:url('/assets/fonts/inter-latin-wght.woff2') format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}
@font-face{font-family:'Inter';font-weight:100 900;font-display:swap;src:url('/assets/fonts/inter-latin-ext-wght.woff2') format('woff2');unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+1E00-1E9F,U+20A0-20AB,U+20AD-20C0,U+2C60-2C7F,U+A720-A7FF}
@font-face{font-family:'Poppins';font-weight:500;font-display:swap;src:url('/assets/fonts/poppins-latin-500.woff2') format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}
@font-face{font-family:'Poppins';font-weight:600;font-display:swap;src:url('/assets/fonts/poppins-latin-600.woff2') format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}
@font-face{font-family:'Poppins';font-weight:700;font-display:swap;src:url('/assets/fonts/poppins-latin-700.woff2') format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}
@font-face{font-family:'Poppins';font-weight:600;font-display:swap;src:url('/assets/fonts/poppins-latin-ext-600.woff2') format('woff2');unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+1E00-1E9F,U+20A0-20AB,U+20AD-20C0,U+2C60-2C7F,U+A720-A7FF}
:root{--teal:#7a1f56;--teal-d:#5e0f41;--teal-l:#9b3a74;--teal-50:#fbf1f6;--teal-100:#f3dce8;--blue:#b05e45;--blue-50:#fbf1ec;--navy:#2a041c;--navy-2:#3a0828;--ink:#1c0a16;--ink-5:#6b5a65;--ink-4:#9a8a94;--line:#eee4ea;--bg:#faf6f8;--white:#fff;--red:#e5484d;--amber:#f2a516;--green:#20b26b;--ease:cubic-bezier(.2,.7,.2,1);--sh:0 10px 30px -14px rgba(42,4,28,.25)}
*,*::before,*::after{box-sizing:border-box}
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{margin:0;font:400 16px/1.6 'Inter',system-ui,sans-serif;color:var(--ink);background:var(--white);-webkit-font-smoothing:antialiased;overflow-x:hidden}
h1,h2,h3,h4{font-family:'Poppins','Inter',sans-serif;font-weight:600;letter-spacing:-.02em;line-height:1.15;margin:0;color:var(--ink)}
p{margin:0}a{color:inherit;text-decoration:none}img{display:block;max-width:100%}
:focus-visible{outline:2px solid var(--blue);outline-offset:3px;border-radius:6px}
.wrap{width:100%;max-width:1160px;margin:0 auto;padding:0 20px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:46px;padding:0 22px;border-radius:12px;border:1px solid transparent;font:600 15px 'Inter',sans-serif;cursor:pointer;white-space:nowrap;transition:transform .2s var(--ease),box-shadow .25s var(--ease),background .2s}
.btn:hover{transform:translateY(-2px)}
.btn-p{background:linear-gradient(180deg,var(--teal-l),var(--teal));color:#fff;box-shadow:0 8px 20px -8px rgba(122,31,86,.8)}
.btn-p:hover{box-shadow:0 14px 28px -10px rgba(122,31,86,.9)}
.btn-g{background:rgba(255,255,255,.08);color:#fff;border-color:rgba(255,255,255,.2)}
.btn-g:hover{background:rgba(255,255,255,.14)}
.btn-o{background:#fff;color:var(--ink);border-color:var(--line)}
.btn-lg{height:54px;padding:0 28px;font-size:16px;border-radius:14px}
/* header */
.hdr{position:sticky;top:0;z-index:50;background:rgba(42,4,28,.82);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border-bottom:1px solid rgba(255,255,255,.06);transition:background .3s,box-shadow .3s}
.hdr.sc{background:rgba(42,4,28,.96);box-shadow:0 8px 24px -12px rgba(0,0,0,.5)}
.hdr-in{display:flex;align-items:center;justify-content:space-between;height:76px;transition:height .3s}
.hdr.sc .hdr-in{height:64px}
.hdr img.logo{height:42px;width:auto}
.nav{display:none;gap:4px}
.nav a{white-space:nowrap;padding:9px 13px;border-radius:10px;font-size:14px;font-weight:500;color:rgba(255,255,255,.75);transition:color .2s,background .2s}
.nav a:hover{color:#fff;background:rgba(255,255,255,.07)}
.hdr-cta{display:flex;gap:8px;align-items:center}
.hdr-cta .btn{height:40px;padding:0 16px;font-size:14px}
.burger{width:42px;height:42px;border-radius:11px;border:1px solid rgba(255,255,255,.18);background:transparent;color:#fff;display:inline-grid;place-items:center;cursor:pointer}
.mnav{display:none;flex-direction:column;gap:2px;padding:10px 20px 18px;background:var(--navy);border-bottom:1px solid rgba(255,255,255,.08)}
.mnav.open{display:flex;animation:down .25s var(--ease)}
.mnav a{padding:13px 12px;border-radius:10px;color:rgba(255,255,255,.85);font-weight:500}
.mnav a:hover{background:rgba(255,255,255,.07)}
@keyframes down{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:none}}
@media (min-width:1180px){.nav{display:flex}.burger,.mnav{display:none!important}}
@media (max-width:1179px){.hdr-cta .btn-g{display:none}}
@media (max-width:640px){.sws{display:none}}
@media (max-width:440px){.hdr-cta .btn-p{display:none}}
/* language + currency switchers */
.sws{display:flex;gap:6px;align-items:center}@media (max-width:640px){.sws{display:none}}
.sw,.sw[open]{position:relative;background:none;border:0;border-radius:0;margin:0}
.sw summary{list-style:none;cursor:pointer;display:inline-flex;align-items:center;gap:6px;height:40px;padding:0 12px;border-radius:10px;border:1px solid rgba(255,255,255,.18);color:rgba(255,255,255,.85);font-size:13px;font-weight:600;white-space:nowrap;display:inline-flex;justify-content:flex-start}
.sw summary:after{content:"";width:6px;height:6px;border-right:2px solid currentColor;border-bottom:2px solid currentColor;transform:rotate(45deg) translateY(-2px);margin-left:2px;padding:0;font-size:0}
.sw[open] summary:after{transform:rotate(-135deg)}
.sw summary:hover{background:rgba(255,255,255,.08);color:#fff}
.swm{position:absolute;right:0;top:calc(100% + 8px);min-width:170px;padding:6px;border-radius:14px;background:var(--navy-2);border:1px solid rgba(255,255,255,.12);box-shadow:0 20px 40px -16px rgba(0,0,0,.6);display:grid;gap:2px;z-index:70}
.swm a{padding:9px 12px;border-radius:9px;font-size:13.5px;font-weight:500;color:rgba(255,255,255,.8)}
.swm a:hover{background:rgba(255,255,255,.08);color:#fff}
.swm a.cur,.mrow a.cur{color:#e9a58a;font-weight:700}
.mnav .mdemo{background:var(--teal);color:#fff;text-align:center;font-weight:600;margin-bottom:6px}
.mnav .mdemo:hover{background:var(--teal-d)}
.mrow{padding:10px 12px 4px;border-top:1px solid rgba(255,255,255,.08);margin-top:6px}
.mrow>span{display:block;font-size:11.5px;letter-spacing:.08em;text-transform:uppercase;color:rgba(255,255,255,.5);margin-bottom:6px}
.mrow>div{display:flex;flex-wrap:wrap;gap:6px}
.mrow a{padding:8px 12px;border:1px solid rgba(255,255,255,.16);border-radius:10px;font-size:13.5px}
/* long translations must wrap, never overflow */
body{overflow-wrap:break-word;hyphens:auto}
.hdr-cta,.wrap>*,.fc,.step,.pc,.vs>div,.form,.toast{min-width:0}
.hero h1,h2,h3,.amt{overflow-wrap:anywhere}
.amt{font-size:clamp(32px,9vw,44px)}
.hero-btns .btn{white-space:normal;height:auto;min-height:54px;padding-top:10px;padding-bottom:10px;text-align:center}
.copy>span{min-width:0}
@media (max-width:640px){.copy{flex-direction:column}}
/* hero */
.hero{position:relative;overflow:hidden;color:#fff;background:radial-gradient(70% 60% at 10% 0%,rgba(122,31,86,.5),transparent 60%),radial-gradient(60% 50% at 100% 20%,rgba(176,94,69,.32),transparent 60%),var(--navy);padding:60px 0 84px}
.hero:before{content:"";position:absolute;inset:0;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='32' height='32'%3E%3Ccircle cx='2' cy='2' r='1' fill='%23fff' fill-opacity='.06'/%3E%3C/svg%3E");mask-image:linear-gradient(180deg,#000,transparent 85%);-webkit-mask-image:linear-gradient(180deg,#000,transparent 85%)}
.orb{position:absolute;border-radius:50%;filter:blur(70px);opacity:.5;animation:float 12s ease-in-out infinite}
.orb.a{width:340px;height:340px;background:var(--teal);left:-120px;top:20px}.orb.b{width:280px;height:280px;background:var(--blue);right:-80px;bottom:-60px;animation-delay:-5s}
@keyframes float{0%,100%{transform:translate(0,0)}50%{transform:translate(24px,-28px)}}
.hero-grid{position:relative;display:grid;gap:44px;align-items:center}
.pill{display:inline-flex;align-items:center;gap:8px;padding:7px 14px;border-radius:999px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.14);font-size:13px;font-weight:500;color:rgba(255,255,255,.88)}
.pill i{width:7px;height:7px;border-radius:50%;background:#e9a58a;box-shadow:0 0 10px #e9a58a}
.hero h1{color:#fff;font-size:clamp(32px,6vw,54px);margin:20px 0 18px}
.hero h1 span{background:linear-gradient(90deg,#e9a58a,#f3c8b4);-webkit-background-clip:text;background-clip:text;color:transparent}
.hero .lead{font-size:18px;color:rgba(255,255,255,.72);max-width:560px}
.hero-btns{display:flex;gap:12px;flex-wrap:wrap;margin:28px 0 20px}
.hero-trial{margin:-6px 0 18px;font-size:13.5px;font-weight:600;color:#f3c8b4}
.ptrial{font-size:13px;font-weight:600;color:var(--teal);margin:0 0 14px}
.pdemo{display:block;text-align:center;margin-top:12px;font-size:14px;font-weight:600;color:var(--ink-5)}
.pdemo:hover{color:var(--teal)}
.hero-note{display:flex;gap:10px;font-size:13.5px;color:rgba(255,255,255,.62);max-width:520px}
.ticks{display:flex;gap:10px 22px;flex-wrap:wrap;margin-top:22px;font-size:13.5px;color:rgba(255,255,255,.8)}
.ticks span:before{content:"\2713";color:#e9a58a;font-weight:700;margin-right:7px}
@media (min-width:980px){.hero{padding:84px 0 110px}.hero-grid{grid-template-columns:1.02fr 1fr}}
/* phone mock */
.stage{position:relative;display:flex;justify-content:center;perspective:1200px;padding-bottom:40px}
.phone{width:min(330px,100%);background:#fff;border-radius:30px;padding:10px;box-shadow:0 40px 80px -30px rgba(0,0,0,.7),0 0 0 1px rgba(255,255,255,.1);transform:rotateY(-8deg) rotateX(3deg);animation:tilt 8s ease-in-out infinite}
@keyframes tilt{0%,100%{transform:rotateY(-8deg) rotateX(3deg) translateY(0)}50%{transform:rotateY(-4deg) rotateX(1deg) translateY(-8px)}}
.scr{background:var(--bg);border-radius:22px;overflow:hidden;color:var(--ink)}
.scr-top{display:flex;align-items:center;gap:6px;padding:9px 12px;background:#fff;border-bottom:1px solid var(--line);font-size:10.5px;color:var(--ink-4)}
.scr-top b{flex:1;text-align:center;font-weight:500;background:var(--bg);border-radius:6px;padding:3px 0}
.scr-top i{width:7px;height:7px;border-radius:50%;background:#dbe3e9}
.dr{display:flex;gap:12px;align-items:center;padding:14px 14px 10px;background:#fff}
.dr .ph{width:54px;height:54px;border-radius:16px;background:linear-gradient(135deg,var(--teal-l),var(--blue));display:grid;place-items:center;color:#fff;font:700 20px 'Poppins'}
.dr b{display:block;font:600 14px 'Poppins'}.dr small{display:block;font-size:11.5px;color:var(--ink-5);line-height:1.4}
.chips{display:flex;gap:6px;flex-wrap:wrap;padding:0 14px 12px;background:#fff}
.chips span{font-size:10.5px;font-weight:600;padding:3px 9px;border-radius:99px;background:var(--teal-50);color:var(--teal-d)}
.days{display:flex;gap:6px;padding:12px 14px 4px}
.days div{flex:1;text-align:center;padding:7px 0;border-radius:11px;border:1.5px solid var(--line);background:#fff;font-size:10px;color:var(--ink-4);font-weight:600}
.days div b{display:block;font:600 15px 'Poppins';color:var(--ink)}
.days div.on{background:var(--teal);border-color:var(--teal);color:rgba(255,255,255,.85)}.days div.on b{color:#fff}
.slots{display:grid;grid-template-columns:repeat(3,1fr);gap:6px;padding:8px 14px 12px}
.slots div{padding:8px 0;text-align:center;font-size:11.5px;font-weight:600;border-radius:9px;border:1.5px solid var(--line);background:#fff;transition:all .4s}
.slots div.off{opacity:.38;text-decoration:line-through}
.slots div.pick{background:var(--teal);color:#fff;border-color:var(--teal);box-shadow:0 8px 16px -8px rgba(122,31,86,.8);animation:pick 6s infinite}
@keyframes pick{0%,35%{background:#fff;color:var(--ink);border-color:var(--line);box-shadow:none}45%,100%{background:var(--teal);color:#fff;border-color:var(--teal)}}
.book{margin:0 14px 14px;padding:11px;border-radius:12px;background:linear-gradient(180deg,var(--teal-l),var(--teal));color:#fff;text-align:center;font-size:12.5px;font-weight:600}
.toast{position:absolute;display:flex;gap:10px;align-items:center;background:#fff;color:var(--ink);padding:10px 13px;border-radius:14px;box-shadow:0 18px 40px -16px rgba(0,0,0,.55);font-size:12px;line-height:1.35;animation:bob 6s ease-in-out infinite}
.toast b{display:block;font-weight:600;font-size:12.5px}.toast small{color:var(--ink-5)}
.toast .ic{width:30px;height:30px;border-radius:9px;display:grid;place-items:center;flex:none}
.t1{left:-34px;bottom:-50px}.t1 .ic{background:var(--teal-50);color:var(--teal)}
.t2{right:-18px;top:-12px;animation-delay:-3s}.t2 .ic{background:var(--blue-50);color:var(--blue)}
@keyframes bob{0%,100%{transform:translateY(0)}50%{transform:translateY(-9px)}}
@media (max-width:520px){.t1{left:-4px;bottom:-46px}.t2{right:-4px;top:-22px}.toast{font-size:11px;padding:8px 10px}.stage{padding:26px 0 52px}}
/* sections */
section{padding:78px 0}
.eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:12.5px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--teal)}
.eyebrow:before{content:"";width:22px;height:2px;background:var(--teal)}
.sh{max-width:700px;margin:0 auto 44px;text-align:center}.sh .eyebrow{margin-bottom:12px}
h2{font-size:clamp(26px,4.4vw,40px)}
.sh p{margin-top:14px;color:var(--ink-5);font-size:17px}
.split{display:grid;gap:40px;align-items:center}
@media (min-width:900px){.split{grid-template-columns:1fr 1fr}}
.problem p{color:var(--ink-5);font-size:17px;margin-top:16px}
.vs{display:grid;gap:14px}@media (min-width:560px){.vs{grid-template-columns:1fr 1fr}}
.vs>div{border-radius:20px;padding:20px;border:1px solid var(--line);background:var(--bg)}
.vs>div.good{background:#fff;border-color:var(--teal-100);box-shadow:var(--sh)}
.vs h4{font-size:14px;margin-bottom:12px}.vs ul{list-style:none;margin:0;padding:0;display:grid;gap:11px;font-size:14px;color:var(--ink-5)}
.vs li{padding-left:24px;position:relative}.vs li:before{position:absolute;left:0;font-weight:700}
.vs .bad li:before{content:"\2715";color:var(--red)}.vs .good li:before{content:"\2713";color:var(--teal)}
.feats{background:var(--bg)}
.fgrid{display:grid;gap:16px}
@media (min-width:640px){.fgrid{grid-template-columns:1fr 1fr}}@media (min-width:1000px){.fgrid{grid-template-columns:repeat(3,1fr)}}
.fc{background:#fff;border:1px solid var(--line);border-radius:20px;padding:24px;transition:transform .3s var(--ease),box-shadow .3s var(--ease),border-color .3s}
.fc:hover{transform:translateY(-4px);box-shadow:var(--sh);border-color:var(--teal-100)}
.fi{width:46px;height:46px;border-radius:14px;display:grid;place-items:center;background:var(--teal-50);color:var(--teal);margin-bottom:16px}
.fc:nth-child(3n+2) .fi{background:var(--blue-50);color:var(--blue)}
.fc h3{font-size:17px;margin-bottom:8px}.fc p{font-size:14.5px;color:var(--ink-5)}
.steps{display:grid;gap:16px;counter-reset:s}
@media (min-width:760px){.steps{grid-template-columns:repeat(4,1fr)}}
.step{position:relative;background:#fff;border:1px solid var(--line);border-radius:20px;padding:26px 22px}
.step:before{counter-increment:s;content:counter(s);display:grid;place-items:center;width:36px;height:36px;border-radius:11px;background:linear-gradient(135deg,var(--teal-l),var(--blue));color:#fff;font:700 15px 'Poppins';margin-bottom:14px}
.step h3{font-size:16.5px;margin-bottom:6px}.step p{font-size:14.5px;color:var(--ink-5)}
.price-wrap{background:radial-gradient(60% 80% at 100% 0%,rgba(176,94,69,.12),transparent 60%),radial-gradient(60% 80% at 0% 100%,rgba(122,31,86,.12),transparent 60%),var(--bg)}
.pgrid{display:grid;gap:18px;max-width:820px;margin:0 auto}@media (min-width:700px){.pgrid{grid-template-columns:1fr 1fr}}
.pc{background:#fff;border:1px solid var(--line);border-radius:24px;padding:30px;position:relative}
.pc.best{border:2px solid var(--teal);box-shadow:0 24px 50px -28px rgba(122,31,86,.7)}
.pc .rib{position:absolute;top:-13px;right:22px;background:var(--teal);color:#fff;font-size:12px;font-weight:700;padding:4px 12px;border-radius:99px}
.pc h3{font-size:18px}.amt{font:700 44px/1.1 'Poppins';letter-spacing:-.03em;margin:12px 0 4px}.amt small{margin-left:6px;font:500 15px 'Inter';color:var(--ink-5);letter-spacing:0}
.pc>p{color:var(--ink-5);font-size:14px}.pc ul{list-style:none;margin:20px 0 24px;padding:0;display:grid;gap:10px;font-size:14.5px}
.pc li{padding-left:26px;position:relative}.pc li:before{content:"\2713";position:absolute;left:0;color:var(--teal);font-weight:700}
.pnote{max-width:820px;margin:26px auto 0;text-align:center;color:var(--ink-5);font-size:14.5px}
.faq{max-width:780px;margin:0 auto}
details{border:1px solid var(--line);border-radius:16px;margin-bottom:12px;background:#fff;transition:border-color .2s}
details[open]{border-color:var(--teal-100)}
summary{cursor:pointer;list-style:none;padding:18px 22px;font-weight:600;font-size:16px;display:flex;justify-content:space-between;gap:14px;align-items:center}
summary::-webkit-details-marker{display:none}summary:after{content:"+";font-size:22px;color:var(--teal);transition:transform .25s}details[open] summary:after{transform:rotate(45deg)}
details p{padding:0 22px 20px;color:var(--ink-5);font-size:15px}
.cta{color:#fff;background:radial-gradient(60% 70% at 0% 0%,rgba(122,31,86,.5),transparent 60%),radial-gradient(50% 60% at 100% 100%,rgba(176,94,69,.35),transparent 60%),var(--navy)}
.cta-grid{display:grid;gap:36px;align-items:center}@media (min-width:900px){.cta-grid{grid-template-columns:1fr 440px}}
.cta h2{color:#fff}.cta .t p{color:rgba(255,255,255,.72);font-size:17px;margin-top:14px}.cta .fine{font-size:13.5px;margin-top:14px;color:rgba(255,255,255,.55)}
.form{background:#fff;color:var(--ink);border-radius:22px;padding:26px;box-shadow:0 30px 70px -30px rgba(0,0,0,.7)}
.form h3{font-size:19px}.form .sub{font-size:13.5px;color:var(--ink-5);margin:4px 0 12px}
.form label{display:block;font-size:12.5px;font-weight:600;color:#3a2634;margin:12px 0 5px}
.form input,.form textarea{width:100%;padding:11px 13px;border-radius:11px;border:1px solid #e0d2db;background:var(--bg);font:400 14.5px 'Inter',sans-serif;color:var(--ink);transition:border-color .2s,box-shadow .2s}
.form input:focus,.form textarea:focus{outline:none;border-color:var(--teal-l);box-shadow:0 0 0 4px rgba(122,31,86,.15);background:#fff}
.form .err{color:#c23b3b;font-size:12.5px;margin-top:4px}
.form .ok{background:var(--teal-50);color:var(--teal-d);border-radius:12px;padding:12px 14px;font-size:14px;font-weight:600;margin-bottom:10px}
.form button{width:100%;margin-top:18px}
footer{background:#1a0212;color:rgba(255,255,255,.62);padding:48px 0 30px;font-size:14px}
.fgrid2{display:grid;gap:28px}@media (min-width:760px){.fgrid2{grid-template-columns:1.4fr 1fr 1fr}}
footer img.logo{height:40px;width:auto;max-width:100%;margin-bottom:16px}
footer h4{color:#fff;font-size:13px;letter-spacing:.08em;text-transform:uppercase;margin-bottom:12px;font-family:'Inter'}
footer a:hover{color:#fff}footer li{margin-bottom:8px;list-style:none}footer ul{padding:0;margin:0}
.by{display:flex;align-items:center;gap:9px;margin-top:16px;color:rgba(255,255,255,.8)}.by img{height:22px;width:22px;margin:0}
.copy{margin-top:34px;padding-top:20px;border-top:1px solid rgba(255,255,255,.08);display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;font-size:13px}
.rv{opacity:0;transform:translateY(18px);transition:opacity .7s var(--ease),transform .7s var(--ease)}
.rv.in{opacity:1;transform:none}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}.rv{opacity:1;transform:none}html{scroll-behavior:auto}.phone{transform:none}.slots div.pick{background:var(--teal);color:#fff;border-color:var(--teal)}}

/* theme toggle + dark mode */
.tt{display:inline-grid !important}.tt .i-moon{display:none}
html[data-theme="dark"] .tt .i-sun{display:none}html[data-theme="dark"] .tt .i-moon{display:block}
.burger,.tt{min-width:44px;min-height:44px}
@media (max-width:1179px){.nav a,.mnav a{min-height:44px}}
html[data-theme="dark"]{color-scheme:dark;--white:#150a12;--bg:#1b0f17;--ink:#f6f0f4;--ink-5:#c1b0ba;--ink-4:#a2909a;--line:#3a2733;--teal:#e6a3c6;--teal-d:#f0b9d3;--teal-l:#d98db5;--teal-50:#2e1424;--teal-100:#43203a;--blue:#e0957a;--blue-50:#2c1a14;--sh:0 10px 30px -14px rgba(0,0,0,.7)}
html[data-theme="dark"] .fc,html[data-theme="dark"] .step,html[data-theme="dark"] .pc,html[data-theme="dark"] details,html[data-theme="dark"] .vs>div.good{background:#1f1119}
html[data-theme="dark"] .vs>div{background:#1b0f17}
html[data-theme="dark"] .btn-o{background:#1f1119;color:var(--ink)}
html[data-theme="dark"] .btn-p,html[data-theme="dark"] .mnav .mdemo{background:linear-gradient(180deg,#8f2a66,#7a1f56);color:#fff}
html[data-theme="dark"] .pc .rib{background:#7a1f56;color:#fff}
html[data-theme="dark"] .step:before{background:linear-gradient(135deg,#8f2a66,#b05e45);color:#fff}
html[data-theme="dark"] .fc:hover,html[data-theme="dark"] details[open]{border-color:var(--teal-100)}
html[data-theme="dark"] .price-wrap{background:radial-gradient(60% 80% at 100% 0%,rgba(176,94,69,.14),transparent 60%),radial-gradient(60% 80% at 0% 100%,rgba(122,31,86,.2),transparent 60%),#1b0f17}
html[data-theme="dark"] .phone,html[data-theme="dark"] .toast,html[data-theme="dark"] .form{color-scheme:light;--bg:#faf6f8;--ink:#1c0a16;--ink-5:#6b5a65;--ink-4:#9a8a94;--line:#eee4ea;--teal:#7a1f56;--teal-d:#5e0f41;--teal-l:#9b3a74;--teal-50:#fbf1f6;--teal-100:#f3dce8;--blue:#b05e45;--blue-50:#fbf1ec}
html[data-theme="dark"] .form .ok{background:#fbf1f6;color:#5e0f41}
html[data-theme="dark"] footer{border-top:1px solid rgba(255,255,255,.06)}
html[data-theme="dark"] .eyebrow:before{background:var(--teal)}

/* ===== richer landing: mocks, bento, dark showcase, roles, devices, bands ===== */
:root{--fill:#7a1f56;--fill-l:#9b3a74}
html[data-theme="dark"]{--fill:#8f2a66;--fill-l:#a63d78}
.vgrid .viz,.cmini{pointer-events:none;user-select:none;-webkit-user-select:none}
/* hero composition: team calendar card behind the booking phone */
.stage{align-items:flex-start;min-height:500px}
.stage .phone{margin-left:auto;margin-right:0;width:min(300px,100%);position:relative;z-index:2}
.cmini{position:absolute;left:0;top:64px;width:min(290px,56%);background:#fff;color:var(--ink);border-radius:20px;padding:12px;box-shadow:0 30px 60px -28px rgba(0,0,0,.7),0 0 0 1px rgba(255,255,255,.1);z-index:1;--ink:#1c0a16;--ink-5:#6b5a65;--line:#eee4ea;--bg:#faf6f8}
.cm-h{display:flex;justify-content:space-between;align-items:center;font-size:12px;margin-bottom:8px}.cm-h b{font:600 13px 'Poppins'}.cm-h span{color:var(--ink-5);font-weight:600}
.cm-cols,.cm-body{display:grid;grid-template-columns:repeat(2,1fr);gap:4px}
.cm-cols span{display:flex;align-items:center;gap:5px;font-size:11px;font-weight:600;padding:0 2px 6px}
.cm-cols i,.fc-h i{width:8px;height:8px;border-radius:50%;background:var(--c);flex:none;display:inline-block}
.cm-col{position:relative;height:160px;background:repeating-linear-gradient(180deg,transparent 0 39px,var(--line) 39px 40px),var(--bg);border-radius:10px;overflow:hidden}
.ev{position:absolute;left:3px;right:3px;border-radius:6px;border-left:3px solid var(--c);background:color-mix(in srgb,var(--c) 16%,#fff);color:#2a1822;font-size:10.5px;line-height:1.25;padding:2px 5px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.ev b{font-weight:700;margin-right:3px}
@media (max-width:759px){.cmini{display:none}.stage{min-height:0}.stage .phone{margin:0 auto}}
@media (min-width:760px) and (max-width:979px){.stage{max-width:620px;margin:0 auto;width:100%}}
/* benefit strip */
.bstrip-s{padding:0;margin-top:-34px;position:relative;z-index:3}
.bstrip{display:grid;gap:12px}
@media (min-width:640px){.bstrip{grid-template-columns:1fr 1fr}}@media (min-width:1000px){.bstrip{grid-template-columns:repeat(4,1fr)}}
.bi{display:flex;gap:14px;align-items:flex-start;background:var(--white);border:1px solid var(--line);border-radius:18px;padding:18px;box-shadow:var(--sh)}
.bi .fi{margin:0;flex:none;width:42px;height:42px}
.bi h3{font-size:15.5px;margin-bottom:5px}.bi p{font-size:13.5px;color:var(--ink-5);line-height:1.5}
.bi:nth-child(even) .fi{background:var(--blue-50);color:var(--blue)}
.sec-tight{padding:64px 0 70px}
/* visual feature cards */
.vgrid{display:grid;gap:16px}
@media (min-width:640px){.vgrid{grid-template-columns:1fr 1fr}.g-cal,.g-acc{grid-column:span 2}}
@media (min-width:1000px){.vgrid{grid-template-columns:repeat(3,1fr)}.g-cal,.g-acc{grid-column:span 2}}
.vc{background:var(--white);border:1px solid var(--line);border-radius:22px;padding:22px;display:flex;flex-direction:column;min-width:0;transition:transform .3s var(--ease),box-shadow .3s var(--ease),border-color .3s}
.vc:hover{transform:translateY(-4px);box-shadow:var(--sh);border-color:var(--teal-100)}
.vh{display:flex;align-items:center;gap:12px;margin-bottom:10px}.vh .fi{margin:0;flex:none}
.vh h3{font-size:17px}
.vc>p{font-size:14.5px;color:var(--ink-5);margin-bottom:16px}
.viz{margin-top:auto;background:var(--bg);border:1px solid var(--line);border-radius:16px;padding:14px;font-size:12.5px;color:var(--ink);min-width:0;overflow:hidden}
.viz small{display:block;font-size:11px;color:var(--ink-5);font-weight:500}
.viz b{font-weight:600}
.chp{display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:600;padding:4px 10px;border-radius:99px;background:var(--white);border:1px solid var(--line);color:var(--ink-5);white-space:nowrap}
.chp.on{background:var(--fill);border-color:var(--fill);color:#fff}
.chp.warn{background:#fff4dc;border-color:#f2d9a0;color:#7a4b00}
html[data-theme="dark"] .chp.warn{background:#3a2a0c;border-color:#6b4c14;color:#f7d58b}
.av{display:grid;place-items:center;width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--fill-l),#b05e45);color:#fff;font:600 13px 'Poppins';flex:none}.av.sm{width:30px;height:30px;font-size:12px;border-radius:9px}
/* booking mock */
.sv{display:flex;align-items:center;gap:10px;padding:9px 10px;border-radius:11px;border:1.5px solid var(--line);background:var(--white);margin-bottom:6px}
.sv.on{border-color:var(--fill)}
.sv .sn{flex:1;min-width:0;font-weight:600;font-size:12.5px}.sv b{font-size:12.5px}
.cb{width:16px;height:16px;border-radius:5px;border:1.5px solid var(--ink-4);flex:none;position:relative}
.sv.on .cb{background:var(--fill);border-color:var(--fill)}.sv.on .cb:after{content:"";position:absolute;left:4px;top:1px;width:4px;height:8px;border:solid #fff;border-width:0 2px 2px 0;transform:rotate(45deg)}
.who{display:flex;gap:6px;flex-wrap:wrap;margin:10px 0}
.sg{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}
.sg span{text-align:center;padding:7px 0;border-radius:9px;border:1.5px solid var(--line);background:var(--white);font-weight:600;font-size:12px}
.sg .off{opacity:.4;text-decoration:line-through}.sg .on{background:var(--fill);border-color:var(--fill);color:#fff}
/* big calendar mock */
.fcal{min-width:0}
.fc-t{display:flex;justify-content:flex-end;margin-bottom:10px}
.seg{display:inline-flex;background:var(--white);border:1px solid var(--line);border-radius:10px;padding:3px;gap:2px}
.seg b,.seg i{font-style:normal;font-size:11px;padding:4px 10px;border-radius:7px;color:var(--ink-5);font-weight:600}.seg b{background:var(--fill);color:#fff}
.fc-h,.fc-b{display:grid;grid-template-columns:26px repeat(4,1fr);gap:4px}
.fc-h b{display:flex;align-items:center;gap:6px;font-size:12px;padding:0 3px 8px}
.fc-time{display:grid;grid-template-rows:repeat(7,40px);font-size:10px;color:var(--ink-4);font-weight:600}
.fc-col{position:relative;height:280px;background:repeating-linear-gradient(180deg,transparent 0 39px,var(--line) 39px 40px),var(--white);border-radius:10px;overflow:hidden}
html[data-theme="dark"] .ev{background:color-mix(in srgb,var(--c) 30%,#1f1119);color:#f6f0f4}
html[data-theme="dark"] .cmini .ev{background:color-mix(in srgb,var(--c) 16%,#fff);color:#2a1822}
html[data-theme="dark"] .cmini{color-scheme:light}
/* policy mock */
.pol-t{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:12px}.pol-t b{font-size:13px}
.pol-bar{display:grid;grid-template-columns:1.2fr 1fr;gap:3px;font-size:11px;font-weight:700;color:#fff}
.pol-bar span{padding:9px 10px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.pol-bar .ok{background:#20915c;border-radius:10px 4px 4px 10px}.pol-bar .late{background:#b05e45;border-radius:4px 10px 10px 4px}
.pol-l{display:grid;grid-template-columns:1.2fr 1fr;gap:3px;font-size:10.5px;color:var(--ink-5);margin:6px 0 12px}
.pol-ex{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}
.pol-ex>div{background:var(--white);border:1px solid var(--line);border-radius:11px;padding:8px 9px}
.pol-ex b{font-size:13.5px}.pol-ex .k{color:#b05e45}.pol-ex .g{color:#20915c}
html[data-theme="dark"] .pol-ex .k{color:#e8a58b}html[data-theme="dark"] .pol-ex .g{color:#5fd49b}
/* client mock */
.cl-h{display:flex;gap:11px;align-items:center}.cl-h b{font-size:13.5px}
.cl-tags{display:flex;gap:6px;flex-wrap:wrap;margin:12px 0}
.cl-hist{list-style:none;margin:0;padding:0;display:grid;gap:6px}
.cl-hist li{display:flex;justify-content:space-between;gap:8px;padding:8px 10px;background:var(--white);border:1px solid var(--line);border-radius:10px;font-size:12px}.cl-hist li span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--ink-5)}
/* email mock */
.em{background:var(--white);border:1px solid var(--line);border-radius:12px;padding:12px}
.em-h{display:flex;gap:10px;align-items:center;padding-bottom:10px;border-bottom:1px solid var(--line);margin-bottom:10px}.em-h b{font-size:12.5px}
.em p{font-size:13px;line-height:1.55;margin-bottom:12px}
.em-b{display:flex;gap:6px;flex-wrap:wrap}.em-b span{font-size:11px;font-weight:700;padding:7px 12px;border-radius:9px}.em-b .b1{background:var(--fill);color:#fff}.em-b .b2{border:1px solid var(--line);color:var(--ink-5)}
/* accounting mock */
.kp{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.kp>div{background:var(--white);border:1px solid var(--line);border-radius:12px;padding:9px 10px;min-width:0}.kp b{font:600 15px 'Poppins';white-space:nowrap}@media (max-width:480px){.kp b{font-size:12.5px}.kp{gap:6px}.kp>div{padding:8px}}
.bars{display:flex;align-items:flex-end;gap:10px;height:110px;margin:14px 0 8px;padding:0 4px;border-bottom:1px solid var(--line)}
.bars>div{flex:1;height:100%;display:flex;align-items:flex-end;gap:3px}.bars i{flex:1;border-radius:4px 4px 0 0;display:block}
.bars .in,.lg .in{background:var(--fill)}.bars .out,.lg .out{background:#e0987a}
.lg{display:flex;gap:14px;font-size:11px;color:var(--ink-5)}.lg span{display:flex;align-items:center;gap:6px}.lg i{width:9px;height:9px;border-radius:3px;display:inline-block}
/* staff diary mock */
.sd-h{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px}.sd-h b{font-size:13px}
.sd{display:flex;align-items:center;gap:10px;padding:9px 10px;margin-bottom:6px;background:var(--white);border:1px solid var(--line);border-left:4px solid var(--c);border-radius:10px}
.sd time{font-weight:700;font-size:12px;width:38px;flex:none}.sd span{flex:1;min-width:0;font-weight:600}
.sd em{font-style:normal;font-size:10.5px;font-weight:700;background:var(--fill);color:#fff;padding:5px 9px;border-radius:8px;flex:none}
/* also strip */
.also{list-style:none;margin:22px 0 0;padding:0;display:grid;gap:12px}
@media (min-width:640px){.also{grid-template-columns:1fr 1fr}}@media (min-width:1000px){.also{grid-template-columns:repeat(4,1fr)}}
.also li{display:flex;gap:12px;align-items:flex-start;padding:16px;border:1px dashed var(--teal-100);border-radius:16px;color:var(--teal);font-size:14px;font-weight:600}
.also li svg{flex:none;margin-top:2px}.also li span{color:var(--ink);min-width:0}.also small{display:block;font-weight:400;color:var(--ink-5);font-size:13px;margin-top:3px;line-height:1.5}
/* CTA bands */
.band-s{padding:0 0 70px}.feats+.band-s{padding-top:70px}
.band{display:flex;flex-wrap:wrap;gap:18px 28px;align-items:center;justify-content:space-between;background:linear-gradient(120deg,#42052d,#7a1f56 70%,#9b3a74);color:#fff;border-radius:26px;padding:30px 34px;box-shadow:0 30px 60px -34px rgba(66,5,45,.9)}
.band h2{color:#fff;font-size:clamp(22px,3.4vw,30px)}.band p{margin-top:6px;color:rgba(255,255,255,.78);font-size:14.5px}
.band-b{display:flex;gap:16px;align-items:center;flex-wrap:wrap}
.band .btn-p{background:#fff;color:#42052d;box-shadow:0 10px 26px -10px rgba(0,0,0,.6)}
.band-l{font-weight:600;font-size:14.5px;color:#f3c8b4;text-decoration:underline;text-underline-offset:4px;min-height:44px;display:inline-flex;align-items:center}
@media (max-width:640px){.band{padding:24px 20px}.band-b .btn{width:100%}}
/* dark showcase */
.dk{color:#fff;background:radial-gradient(60% 70% at 0% 0%,rgba(122,31,86,.55),transparent 60%),radial-gradient(50% 60% at 100% 100%,rgba(176,94,69,.3),transparent 60%),#2a041c}
.dk h2{color:#fff}.dk .eyebrow{color:#f3c8b4}.dk .eyebrow:before{background:#f3c8b4}
.dk-grid{display:grid;gap:44px;align-items:center}@media (min-width:980px){.dk-grid{grid-template-columns:.9fr 1.1fr}}
.dk-t h2{margin:12px 0 16px}.dk-t>p{color:rgba(255,255,255,.76);font-size:17px}
.flow{list-style:none;counter-reset:f;margin:26px 0 0;padding:0;display:grid;gap:16px}
.flow li{counter-increment:f;position:relative;padding-left:52px;min-height:40px}
.flow li:before{content:counter(f);position:absolute;left:0;top:0;width:36px;height:36px;border-radius:11px;display:grid;place-items:center;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);font:700 15px 'Poppins';color:#f3c8b4}
.flow b{display:block;font-size:15.5px}.flow span{display:block;color:rgba(255,255,255,.68);font-size:14px;margin-top:2px}
.frame{border-radius:16px;overflow:hidden;background:#fff;box-shadow:0 40px 80px -30px rgba(0,0,0,.8),0 0 0 1px rgba(255,255,255,.12)}
.fb{display:flex;gap:6px;padding:10px 12px;background:#f1e8ee}.fb i{width:9px;height:9px;border-radius:50%;background:#d7c6d0}
.frame img{width:100%;height:auto}
.dk-f{margin:0;min-width:0}.dk-f figcaption{margin-top:14px;font-size:13.5px;color:rgba(255,255,255,.65);text-align:center}
/* roles */
.roles-s{background:var(--bg)}
.rgrid{display:grid;gap:16px}@media (min-width:640px){.rgrid{grid-template-columns:1fr 1fr}}@media (min-width:1000px){.rgrid{grid-template-columns:repeat(4,1fr)}}
.rc{background:var(--white);border:1px solid var(--line);border-radius:20px;padding:24px;min-width:0}
.rc:nth-child(even) .fi{background:var(--blue-50);color:var(--blue)}
.rc h3{font-size:18px;margin-bottom:12px}.rc ul{list-style:none;margin:0;padding:0;display:grid;gap:10px;font-size:14.5px;color:var(--ink-5)}
.rc li{padding-left:24px;position:relative}.rc li:before{content:"\2713";position:absolute;left:0;color:var(--teal);font-weight:700}
/* devices */
.dv{display:grid;grid-template-columns:repeat(2,1fr);gap:18px;align-items:end;max-width:1000px;margin:0 auto}
.dv-d{grid-column:1/-1}
.dv-t img,.dv-p img{width:100%;height:auto;border-radius:18px;border:6px solid #1c0a16;box-shadow:0 30px 60px -30px rgba(42,4,28,.6);background:#fff}
.dv-p{max-width:210px;justify-self:start}.dv-t{max-width:340px;justify-self:end}
.dv-d .frame{box-shadow:0 30px 70px -34px rgba(42,4,28,.55),0 0 0 1px var(--line)}
@media (min-width:860px){.dv{display:block;position:relative;padding-bottom:70px;padding-right:140px;padding-left:0}.dv-d{width:84%}.dv-t{position:absolute;right:130px;bottom:0;width:26%;max-width:none}.dv-p{position:absolute;right:0;bottom:30px;width:17%;max-width:none}}
.dchips{list-style:none;display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin:34px 0 0;padding:0}
.dchips li{display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 16px;border:1px solid var(--line);border-radius:99px;background:var(--white);font-size:14px;font-weight:600;color:var(--ink-5)}.dchips svg{color:var(--teal)}
/* sticky mobile CTA */
.sb{display:none}
@media (max-width:759px){
  body{padding-bottom:78px}
  .sb{display:flex;position:fixed;left:0;right:0;bottom:0;z-index:60;gap:12px;align-items:center;padding:10px 16px calc(10px + env(safe-area-inset-bottom));background:rgba(42,4,28,.96);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border-top:1px solid rgba(255,255,255,.1);transform:translateY(110%);transition:transform .3s var(--ease)}
  .sb.show{transform:none}.sb .btn{flex:none;height:48px}.sb span{font-size:12.5px;line-height:1.35;color:rgba(255,255,255,.78)}
}
html[data-theme="dark"] .bi,html[data-theme="dark"] .vc,html[data-theme="dark"] .rc,html[data-theme="dark"] .also li,html[data-theme="dark"] .dchips li{background:#1f1119}
html[data-theme="dark"] .viz{background:#1b0f17}
html[data-theme="dark"] .sv,html[data-theme="dark"] .sg span,html[data-theme="dark"] .chp,html[data-theme="dark"] .pol-ex>div,html[data-theme="dark"] .cl-hist li,html[data-theme="dark"] .em,html[data-theme="dark"] .kp>div,html[data-theme="dark"] .sd,html[data-theme="dark"] .seg,html[data-theme="dark"] .fc-col{background-color:#26161f}
html[data-theme="dark"] .chp.on{background:var(--fill)}
html[data-theme="dark"] .fc-col{background-image:repeating-linear-gradient(180deg,transparent 0 39px,#3a2733 39px 40px)}
html[data-theme="dark"] .band .btn-p{background:#fff;color:#42052d}
html[data-theme="dark"] .dv-d .frame{background:#150a12}
</style>
</head>
<body>
<header class="hdr" id="hdr">
  <div class="wrap hdr-in">
    <a href="/" aria-label="{{ __('Salapp home') }}"><img class="logo" src="/assets/brand/salapp-logo-white.png" alt="Salapp" width="190" height="42"></a>
    <nav class="nav" aria-label="{{ __('Main navigation') }}"><a href="#features">{{ __('Features') }}</a><a href="#how">{{ __('How it works') }}</a><a href="#pricing">{{ __('Pricing') }}</a><a href="#faq">{{ __('FAQ') }}</a></nav>
    <div class="hdr-cta">
      <div class="sws">
        <details class="sw">
          <summary aria-label="{{ __('Language') }}"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>{{ Locales::ALL[$loc][1] }}</summary>
          <div class="swm">@foreach (Locales::ALL as $code => $row)<a href="{{ route('locale.set', $code) }}" hreflang="{{ $row[2] }}" lang="{{ $row[2] }}" @if ($code === $loc) class="cur" aria-current="true" @endif>{{ $row[0] }}</a>@endforeach</div>
        </details>
        <details class="sw">
          <summary aria-label="{{ __('Currency') }}">{{ $cur }} {{ Currencies::symbol($cur) }}</summary>
          <div class="swm">@foreach (Currencies::codes() as $code)<a href="{{ route('currency.set', $code) }}" @if ($code === $cur) class="cur" aria-current="true" @endif>{{ $code }} {{ Currencies::symbol($code) }}</a>@endforeach</div>
        </details>
      </div>
      <a href="/login" class="btn btn-g hdr-login">{{ __('Log in') }}</a>
      <a href="{{ route('signup') }}" class="btn btn-p">{{ __('Start free trial') }}</a>
      <button class="burger tt" type="button" data-theme-quick aria-label="{{ __('Switch theme') }}" title="{{ __('Switch theme') }}"><svg class="i-sun" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg><svg class="i-moon" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg></button>
      <button class="burger" id="burger" type="button" aria-label="{{ __('Open menu') }}" aria-expanded="false"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
    </div>
  </div>
  <div class="mnav" id="mnav">
    <a href="{{ route('signup') }}" class="mdemo">{{ __('Start free trial') }}</a><a href="#demo">{{ __('Request a demo') }}</a><a href="#features">{{ __('Features') }}</a><a href="#how">{{ __('How it works') }}</a><a href="#pricing">{{ __('Pricing') }}</a><a href="#faq">{{ __('FAQ') }}</a><a href="/login">{{ __('Log in') }}</a>
    <div class="mrow"><span>{{ __('Language') }}</span><div>@foreach (Locales::ALL as $code => $row)<a href="{{ route('locale.set', $code) }}" hreflang="{{ $row[2] }}" lang="{{ $row[2] }}" @if ($code === $loc) class="cur" aria-current="true" @endif>{{ $row[0] }}</a>@endforeach</div></div>
    <div class="mrow"><span>{{ __('Currency') }}</span><div>@foreach (Currencies::codes() as $code)<a href="{{ route('currency.set', $code) }}" @if ($code === $cur) class="cur" aria-current="true" @endif>{{ $code }} {{ Currencies::symbol($code) }}</a>@endforeach</div></div>
  </div>
</header>

<main>
<section class="hero">
  <span class="orb a"></span><span class="orb b"></span>
  <div class="wrap hero-grid">
    <div>
      <span class="pill"><i></i> {{ __('Booking software for salons and barber shops') }}</span>
      <h1>{{ __('Fill every chair.') }} <span>{{ __('Lose no-shows.') }}</span></h1>
      <p class="lead">{{ __('Salapp gives your salon an online booking page, a calendar your whole team loves, and deposits and refunds that run themselves.') }}</p>
      <div class="hero-btns"><a href="{{ route('signup') }}" class="btn btn-p btn-lg">{{ __('Start free trial') }}</a><a href="#demo" class="btn btn-g btn-lg">{{ __('Request a demo') }}</a></div>
      <p class="hero-trial">{{ __('14 days free · full access · no credit card required') }}</p>
      <div class="ticks"><span>{{ __('Pay-at-salon or online deposits') }}</span><span>{{ __('Reminders by email') }}</span><span>{{ __('Your logo and colours') }}</span></div>
    </div>
    <div class="stage" aria-hidden="true">
      <div class="cmini">
        <div class="cm-h"><b>{{ __('Team calendar') }}</b><span>{{ __('Tue') }} 15</span></div>
        <div class="cm-cols"><span><i style="--c:#b05e45"></i>Maya</span><span><i style="--c:#2f6f8f"></i>Leo</span></div>
        <div class="cm-body">
          <div class="cm-col"><div class="ev" style="--c:#b05e45;top:0;height:60px"><b>9:00</b> Sofia</div><div class="ev" style="--c:#b05e45;top:80px;height:40px"><b>11:00</b> Aisha</div></div>
          <div class="cm-col"><div class="ev" style="--c:#2f6f8f;top:20px;height:20px"><b>9:30</b> Noah</div><div class="ev" style="--c:#2f6f8f;top:60px;height:40px"><b>10:30</b> Lucas</div></div>
        </div>
      </div>
      <div class="phone"><div class="scr">
        <div class="scr-top"><i></i><i></i><i></i><b>salapp.axcore.org/s/bella-studio</b></div>
        <div class="dr"><span class="ph">B</span><div><b>Bella Studio</b><small>{{ __('Hair, beard and nails') }}</small></div></div>
        <div class="chips"><span>{{ __("Women's haircut") }}</span><span>{{ __('Blow-dry') }}</span><span>1 h 30</span></div>
        <div class="days"><div>{{ __('Mon') }}<b>14</b></div><div class="on">{{ __('Tue') }}<b>15</b></div><div>{{ __('Wed') }}<b>16</b></div><div>{{ __('Thu') }}<b>17</b></div></div>
        <div class="slots"><div class="off">9:00</div><div>9:30</div><div class="off">10:00</div><div>10:30</div><div class="pick">11:00</div><div>11:30</div></div>
        <div class="book">{{ __('Pay 30% deposit and confirm') }}</div>
      </div>
      <div class="toast t1"><span class="ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span><div><b>{{ __('New booking') }}</b><small>{{ __('Sofia, 11:00 with Maya') }}</small></div></div>
      <div class="toast t2"><span class="ic"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/></svg></span><div><b>{{ __('Deposit received') }}</b><small>{{ __(':amount paid online', ['amount' => Currencies::format(22.5, $cur, $loc)]) }}</small></div></div>
      </div>
    </div>
  </div>
</section>

<section class="bstrip-s" aria-label="{{ __('Benefits') }}">
  <div class="wrap bstrip">
    @foreach ([
      ['shield', __('No more no-shows'), __('Deposits taken online hold the slot, so empty chairs become rare.')],
      ['globe', __('One link for bookings'), __('Share it in your Instagram bio, on Google or at the door. Clients book at midnight.')],
      ['refresh', __('Your rules for cancellations'), __('Set the window and the late fee once. Refunds follow your policy by themselves.')],
      ['user-check', __('Every stylist sees their own diary'), __('Own login, own calendar, and nothing from the rest of the salon.')],
    ] as [$ic, $t, $d])
      <div class="bi rv"><span class="fi">{!! \App\Support\Icons::svg($ic, 22) !!}</span><div><h3>{{ $t }}</h3><p>{{ $d }}</p></div></div>
    @endforeach
  </div>
</section>

<section class="sec-tight">
  <div class="wrap split">
    <div class="problem rv"><span class="eyebrow">{{ __('Why salons switch') }}</span><h2 style="margin-top:12px">{{ __('Stop booking by phone, text and paper.') }}</h2>
      <p>{{ __('Missed calls are missed money. Clients who book at midnight, no-shows that leave a chair empty, a diary nobody can read: Salapp fixes all of it in one place.') }}</p></div>
    <div class="vs rv">
      <div class="bad"><h4>{{ __('Before') }}</h4><ul><li>{{ __('Bookings by phone and DM') }}</li><li>{{ __('No-shows and last minute gaps') }}</li><li>{{ __('Paper diary and spreadsheets') }}</li><li>{{ __('Chasing balances and refunds') }}</li></ul></div>
      <div class="good"><h4>{{ __('With Salapp') }}</h4><ul><li>{{ __('24/7 online booking page') }}</li><li>{{ __('Deposits and reminders') }}</li><li>{{ __('One live calendar per chair') }}</li><li>{{ __('Receipts, refunds and books done for you') }}</li></ul></div>
    </div>
  </div>
</section>

<section class="feats" id="features">
  <div class="wrap">
    <div class="sh rv"><span class="eyebrow">{{ __('Features') }}</span><h2>{{ __('Everything a busy salon needs') }}</h2><p>{{ __('Built with salon owners, simple enough for the whole team on day one.') }}</p></div>
    <div class="vgrid">

      <article class="vc rv g-book">
        <div class="vh"><span class="fi">{!! \App\Support\Icons::svg('globe', 22) !!}</span><h3>{{ __('Your own booking page') }}</h3></div>
        <p>{{ __('Clients pick services, a stylist and a time on your page. Several services in one visit, no double bookings.') }}</p>
        <div class="viz" aria-hidden="true">
          <div class="sv on"><span class="cb"></span><span class="sn">{{ __("Women's haircut") }}<small>1 h</small></span><b>{{ $m(55) }}</b></div>
          <div class="sv"><span class="cb"></span><span class="sn">{{ __("Men's haircut") }}<small>30 {{ __('min') }}</small></span><b>{{ $m(30) }}</b></div>
          <div class="sv on"><span class="cb"></span><span class="sn">{{ __('Blow-dry') }}<small>30 {{ __('min') }}</small></span><b>{{ $m(35) }}</b></div>
          <div class="who"><span class="chp on">{{ __('Any available') }}</span><span class="chp">Maya</span><span class="chp">Leo</span></div>
          <div class="sg"><span class="off">9:00</span><span>9:30</span><span class="off">10:00</span><span>10:30</span><span class="on">11:00</span><span>11:30</span></div>
        </div>
      </article>

      <article class="vc rv g-cal">
        <div class="vh"><span class="fi">{!! \App\Support\Icons::svg('calendar', 22) !!}</span><h3>{{ __('A calendar that looks great') }}</h3></div>
        <p>{{ __('Day, week, month and one column per stylist. Hover for the full picture, drag to reschedule, works as an agenda on phones.') }}</p>
        <div class="viz" aria-hidden="true">
          <div class="fcal">
            <div class="fc-t"><span class="seg"><b>{{ __('By staff') }}</b><i>{{ __('Day') }}</i><i>{{ __('Week') }}</i><i>{{ __('Month') }}</i></span></div>
            <div class="fc-h"><span></span><b><i style="--c:#b05e45"></i>Maya</b><b><i style="--c:#2f6f8f"></i>Leo</b><b><i style="--c:#2f8f5b"></i>Nina</b><b><i style="--c:#7a1f56"></i>Ana</b></div>
            <div class="fc-b">
              <div class="fc-time"><span>9</span><span>10</span><span>11</span><span>12</span><span>13</span><span>14</span><span>15</span></div>
              <div class="fc-col"><div class="ev" style="--c:#b05e45;top:0;height:60px"><b>9:00</b> Sofia</div><div class="ev" style="--c:#b05e45;top:80px;height:40px"><b>11:00</b> Aisha</div><div class="ev" style="--c:#b05e45;top:180px;height:80px"><b>13:30</b> Zoe</div></div>
              <div class="fc-col"><div class="ev" style="--c:#2f6f8f;top:20px;height:20px"><b>9:30</b> Noah</div><div class="ev" style="--c:#2f6f8f;top:60px;height:20px"><b>10:30</b> Lucas</div><div class="ev" style="--c:#2f6f8f;top:120px;height:20px"><b>12:00</b> Omar</div><div class="ev" style="--c:#2f6f8f;top:200px;height:40px"><b>14:00</b> Ben</div></div>
              <div class="fc-col"><div class="ev" style="--c:#2f8f5b;top:40px;height:40px"><b>10:00</b> Emma</div><div class="ev" style="--c:#2f8f5b;top:120px;height:60px"><b>12:00</b> Mia</div><div class="ev" style="--c:#2f8f5b;top:240px;height:40px"><b>15:00</b> Ivy</div></div>
              <div class="fc-col"><div class="ev" style="--c:#7a1f56;top:0;height:80px"><b>9:00</b> Eli</div><div class="ev" style="--c:#7a1f56;top:100px;height:20px"><b>11:30</b> Ola</div><div class="ev" style="--c:#7a1f56;top:200px;height:60px"><b>14:00</b> Rita</div></div>
            </div>
          </div>
        </div>
      </article>

      <article class="vc rv g-pol">
        <div class="vh"><span class="fi">{!! \App\Support\Icons::svg('credit-card', 22) !!}</span><h3>{{ __('Deposits and refund rules') }}</h3></div>
        <p>{{ __('Take a deposit or the full amount online, or let clients pay at the salon. Cancellation window and late fee are yours to set.') }}</p>
        <div class="viz" aria-hidden="true">
          <div class="pol-t"><b>{{ __('Cancellation policy') }}</b><span class="chp on">{{ __('Deposit 30%') }}</span></div>
          <div class="pol-bar"><span class="ok">{{ __('Full refund') }}</span><span class="late">{{ __('Late fee') }}</span></div>
          <div class="pol-l"><span>{{ __('More than 24 h before') }}</span><span>{{ __('Less than 24 h before') }}</span></div>
          <div class="pol-ex">
            <div><small>{{ __('Deposit paid') }}</small><b>{{ $m(16.5) }}</b></div>
            <div><small>{{ __('Salon keeps') }}</small><b class="k">{{ $m(4.95) }}</b></div>
            <div><small>{{ __('Refunded') }}</small><b class="g">{{ $m(11.55) }}</b></div>
          </div>
        </div>
      </article>

      <article class="vc rv g-cli">
        <div class="vh"><span class="fi">{!! \App\Support\Icons::svg('users', 22) !!}</span><h3>{{ __('A file for every client') }}</h3></div>
        <p>{{ __('Visit history, spend, allergies and preferences. The same phone number is always the same client.') }}</p>
        <div class="viz" aria-hidden="true">
          <div class="cl-h"><span class="av">SR</span><div><b>Sofia Rossi</b><small>+1 555 0142</small></div></div>
          <div class="cl-tags"><span class="chp warn">{{ __('Allergy: hair dye (PPD)') }}</span><span class="chp">{{ __('Prefers mornings') }}</span></div>
          <ul class="cl-hist"><li><span>Dec 4 · {{ __('Colour & tone') }}</span><b>{{ $m(120) }}</b></li><li><span>Nov 12 · {{ __("Women's haircut") }}</span><b>{{ $m(55) }}</b></li><li><span>Oct 3 · {{ __('Blow-dry') }}</span><b>{{ $m(35) }}</b></li></ul>
        </div>
      </article>

      <article class="vc rv g-mail">
        <div class="vh"><span class="fi">{!! \App\Support\Icons::svg('mail', 22) !!}</span><h3>{{ __('Reminders that cut no-shows') }}</h3></div>
        <p>{{ __('Confirmations with a calendar file and a reminder the day before, in your clients\' language.') }}</p>
        <div class="viz" aria-hidden="true">
          <div class="em">
            <div class="em-h"><span class="av sm">B</span><div><b>Bella Studio</b><small>{{ __('Your appointment is confirmed') }}</small></div></div>
            <p>{{ __('Tue') }} 15 · 11:00<br><strong>{{ __("Women's haircut") }}</strong> · Maya</p>
            <div class="em-b"><span class="b1">{{ __('Add to calendar') }}</span><span class="b2">{{ __('Cancel or change') }}</span></div>
          </div>
        </div>
      </article>

      <article class="vc rv g-acc">
        <div class="vh"><span class="fi">{!! \App\Support\Icons::svg('wallet', 22) !!}</span><h3>{{ __('Accounting that makes sense') }}</h3></div>
        <p>{{ __('Income, expenses, deposits held versus earned, and profit by stylist and service. Export to Excel, PDF or print.') }}</p>
        <div class="viz" aria-hidden="true">
          <div class="kp"><div><small>{{ __('Income') }}</small><b>{{ $m(4320) }}</b></div><div><small>{{ __('Expenses') }}</small><b>{{ $m(1180) }}</b></div><div><small>{{ __('Deposits held') }}</small><b>{{ $m(640) }}</b></div></div>
          <div class="bars">
            @foreach ([[62,30],[48,28],[74,34],[58,26],[88,40],[96,36],[70,32]] as [$a, $b])
              <div><i class="in" style="height:{{ $a }}%"></i><i class="out" style="height:{{ $b }}%"></i></div>
            @endforeach
          </div>
          <div class="lg"><span><i class="in"></i>{{ __('Income') }}</span><span><i class="out"></i>{{ __('Expenses') }}</span></div>
        </div>
      </article>

      <article class="vc rv g-staff">
        <div class="vh"><span class="fi">{!! \App\Support\Icons::svg('user-check', 22) !!}</span><h3>{{ __('Team, hours and private diaries') }}</h3></div>
        <p>{{ __('Working hours, holidays and the services each person performs. Staff see only their own diary.') }}</p>
        <div class="viz" aria-hidden="true">
          <div class="sd-h"><b>{{ __("Maya's diary") }}</b><span class="chp"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>{{ __('Only you') }}</span></div>
          <div class="sd" style="--c:#b05e45"><time>9:00</time><span>Sofia<small>{{ __("Women's haircut") }}</small></span></div>
          <div class="sd" style="--c:#b05e45"><time>11:00</time><span>Aisha<small>{{ __('Colour & tone') }}</small></span></div>
          <div class="sd now" style="--c:#b05e45"><time>13:30</time><span>Zoe<small>{{ __('Blow-dry') }}</small></span><em>{{ __('Check in') }}</em></div>
        </div>
      </article>
    </div>

    <ul class="also rv">
      <li>{!! \App\Support\Icons::svg('scissors', 18) !!}<span>{{ __('Your menu, your prices') }}<small>{{ __('Categories, services, durations, even a different price per stylist.') }}</small></span></li>
      <li>{!! \App\Support\Icons::svg('credit-card', 18) !!}<span>{{ __('Stripe or PayPal') }}<small>{{ __('Online payments go straight to your own account.') }}</small></span></li>
      <li>{!! \App\Support\Icons::svg('globe', 18) !!}<span>{{ __('Speaks your language') }}<small>{{ __('English, Italian, German and Portuguese, with prices in your currency.') }}</small></span></li>
      <li>{!! \App\Support\Icons::svg('lock', 18) !!}<span>{{ __('Your data stays yours') }}<small>{{ __('Every salon is kept completely separate from the others.') }}</small></span></li>
    </ul>
  </div>
</section>

<section class="band-s"><div class="wrap band rv">
  <div><h2>{{ __('Ready to fill every chair?') }}</h2><p>{{ __('14 days free · no credit card') }}</p></div>
  <div class="band-b"><a href="{{ route('signup') }}" class="btn btn-p btn-lg">{{ __('Start free trial') }}</a><a href="#demo" class="band-l">{{ __('Or request a demo') }}</a></div>
</div></section>

<section class="dk" id="rules">
  <div class="wrap dk-grid">
    <div class="dk-t rv">
      <span class="eyebrow">{{ __('Deposits and refunds') }}</span>
      <h2>{{ __('Your cancellation rules, applied for you') }}</h2>
      <p>{{ __('Clients see exactly what they get back before they confirm. Online refunds are issued automatically, and cash payments are flagged for you to settle at the salon.') }}</p>
      <ol class="flow">
        <li><b>{{ __('Client books and pays a deposit') }}</b><span>{{ __('Services, stylist, time and the deposit you chose, in one page.') }}</span></li>
        <li><b>{{ __('A reminder goes out') }}</b><span>{{ __('An email the day before, with a link to view or cancel.') }}</span></li>
        <li><b>{{ __('Plans change') }}</b><span>{{ __('Inside your window: a full refund. After it: your late fee, and the rest goes back.') }}</span></li>
      </ol>
    </div>
    <figure class="dk-f rv">
      <div class="frame"><div class="fb"><i></i><i></i><i></i></div>
        <img src="/assets/landing/salapp-calendar.webp" width="1280" height="800" loading="lazy" decoding="async" alt="{{ __('Salapp team calendar with bookings per staff member') }}">
      </div>
      <figcaption>{{ __('The whole team on one calendar. Tap a booking for details, drag it to move it.') }}</figcaption>
    </figure>
  </div>
</section>

<section class="roles-s" id="roles">
  <div class="wrap">
    <div class="sh rv"><span class="eyebrow">{{ __('For everyone in the salon') }}</span><h2>{{ __('A better day for every role') }}</h2></div>
    <div class="rgrid">
      @foreach ([
        ['chart', __('Owner'), [__('Income, expenses and deposits at a glance'), __('Prices, hours and refund rules set once'), __('Books you can export to CSV or PDF')]],
        ['phone', __('Reception'), [__('Book walk-ins and phone calls in seconds'), __('Check clients in and take payments'), __('Sees everything except accounting and settings')]],
        ['scissors', __('Stylist'), [__('Own login and own diary'), __('Working hours and days off in one place'), __('Check in clients, take payments')]],
        ['users', __('Client'), [__('Books any time, no account needed'), __('Chooses a stylist or any available'), __('Sees the refund before cancelling')]],
      ] as [$ic, $t, $ls])
        <div class="rc rv"><span class="fi">{!! \App\Support\Icons::svg($ic, 22) !!}</span><h3>{{ $t }}</h3><ul>@foreach ($ls as $l)<li>{{ $l }}</li>@endforeach</ul></div>
      @endforeach
    </div>
  </div>
</section>

<section class="devs-s" id="devices">
  <div class="wrap">
    <div class="sh rv"><span class="eyebrow">{{ __('Any screen') }}</span><h2>{{ __('Built for the desk tablet and the phone in your pocket') }}</h2><p>{{ __('Large touch targets, an agenda view on phones, and a dark mode that is easy on the eyes at the end of the day.') }}</p></div>
    <div class="dv rv">
      <div class="dv-d"><div class="frame"><div class="fb"><i></i><i></i><i></i></div><img src="/assets/landing/salapp-dashboard.webp" width="1280" height="800" loading="lazy" decoding="async" alt="{{ __('Salapp dashboard on desktop') }}"></div></div>
      <div class="dv-t"><img src="/assets/landing/salapp-tablet.webp" width="820" height="1180" loading="lazy" decoding="async" alt="{{ __('Salapp tablet app dashboard') }}"></div>
      <div class="dv-p"><img src="/assets/landing/salapp-mobile.webp" width="780" height="1688" loading="lazy" decoding="async" alt="{{ __('Salapp mobile app dashboard') }}"></div>
    </div>
    <ul class="dchips rv"><li>{!! \App\Support\Icons::svg('moon', 16) !!}{{ __('Light and dark mode') }}</li><li>{!! \App\Support\Icons::svg('monitor', 16) !!}{{ __('Works on tablets and phones') }}</li><li>{!! \App\Support\Icons::svg('globe', 16) !!}{{ __('English, Italian, German, Portuguese') }}</li></ul>
  </div>
</section>

<section class="band-s"><div class="wrap band rv">
  <div><h2>{{ __('See it with your own salon') }}</h2><p>{{ __('14 days free · no credit card') }}</p></div>
  <div class="band-b"><a href="{{ route('signup') }}" class="btn btn-p btn-lg">{{ __('Start free trial') }}</a><a href="/s/salapp-demo-salon" class="band-l">{{ __('Try the demo booking page') }}</a></div>
</div></section>

<section id="how">
  <div class="wrap">
    <div class="sh rv"><span class="eyebrow">{{ __('How it works') }}</span><h2>{{ __('Live in an afternoon') }}</h2></div>
    <div class="steps">
      <div class="step rv"><h3>{{ __('Build your menu') }}</h3><p>{{ __('Add categories, services, durations and prices.') }}</p></div>
      <div class="step rv"><h3>{{ __('Add your team') }}</h3><p>{{ __('Hours, days off and who does what.') }}</p></div>
      <div class="step rv"><h3>{{ __('Share your link') }}</h3><p>{{ __('Put your booking page in your Instagram bio and on Google.') }}</p></div>
      <div class="step rv"><h3>{{ __('Run the day') }}</h3><p>{{ __('Check in, take payment, send receipts. The books keep themselves.') }}</p></div>
    </div>
  </div>
</section>

<section class="price-wrap" id="pricing">
  <div class="wrap">
    <div class="sh rv"><span class="eyebrow">{{ __('Pricing') }}</span><h2>{{ __('One simple price') }}</h2><p>{{ __('Unlimited staff, clients and bookings. No setup fee, no commission on your bookings.') }}</p></div>
    <div class="pgrid">
      <div class="pc rv"><h3>{{ __('Monthly') }}</h3><div class="amt">{{ $price['monthly'] }}<small>{{ __('per month') }}</small></div><p>{{ __('Flexible, cancel any time.') }}</p>
        <ul><li>{{ __('Unlimited staff, services and clients') }}</li><li>{{ __('Online booking with deposits and refunds') }}</li><li>{{ __('Calendar, reminders and receipts') }}</li><li>{{ __('Accounting, reports and exports') }}</li></ul><p class="ptrial">{{ __('14-day free trial · everything included · no credit card') }}</p><a href="{{ route('signup') }}" class="btn btn-o btn-block" style="width:100%">{{ __('Start free trial') }}</a><a href="#demo" class="pdemo">{{ __('Request a demo') }}</a></div>
      <div class="pc best rv"><span class="rib">{{ __('Best value') }}</span><h3>{{ __('Yearly') }}</h3><div class="amt">{{ $price['yearly'] }}<small>{{ __('per year') }}</small></div><p>{{ __('Two months free compared to monthly.') }}</p>
        <ul><li>{{ __('Unlimited staff, services and clients') }}</li><li>{{ __('Online booking with deposits and refunds') }}</li><li>{{ __('Calendar, reminders and receipts') }}</li><li>{{ __('Accounting, reports and exports') }}</li></ul><p class="ptrial">{{ __('14-day free trial · everything included · no credit card') }}</p><a href="{{ route('signup') }}" class="btn btn-p" style="width:100%">{{ __('Start free trial') }}</a><a href="#demo" class="pdemo">{{ __('Request a demo') }}</a></div>
    </div>
    <p class="pnote">{{ __('Subscriptions are billed in USD, EUR or GBP; other currencies show an indicative price.') }}</p>
    <p class="pnote" style="margin-top:12px"><strong>{{ __('See it first.') }}</strong> {{ __('Request a demo and we set up your salon for you.') }}</p>
  </div>
</section>

<section id="faq">
  <div class="wrap">
    <div class="sh rv"><span class="eyebrow">{{ __('FAQ') }}</span><h2>{{ __('Questions salon owners ask') }}</h2></div>
    <div class="faq rv">
      @foreach ($faq as [$q, $a])
        <details><summary>{{ $q }}</summary><p>{{ $a }}</p></details>
      @endforeach
    </div>
  </div>
</section>

<section class="cta" id="demo" @if (session('status') || $errors->any()) data-goto="demo" @endif>
  <div class="wrap cta-grid">
    <div class="t rv">
      <h2>{{ __('See Salapp with your own menu') }}</h2>
      <p>{{ __('Tell us about your salon. We will set up a demo with your services and walk you through it.') }}</p>
      <p class="fine">{{ __('We reply within one working day. No spam, no obligation.') }}</p>
    </div>
    <form class="form rv" method="POST" action="{{ route('demo-requests.store') }}" novalidate>
      @csrf
      <h3>{{ __('Request a demo') }}</h3>
      <p class="sub">{{ __('Takes less than a minute.') }}</p>
      @if (session('status'))<div class="ok" role="status">{{ __('Thank you! We will be in touch shortly.') }}</div>@endif
      <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
      <label for="d_name">{{ __('Your name') }}</label>
      <input id="d_name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name">
      @error('name')<div class="err">{{ $message }}</div>@enderror
      <label for="d_salon">{{ __('Salon name') }}</label>
      <input id="d_salon" type="text" name="salon_name" value="{{ old('salon_name') }}" required>
      @error('salon_name')<div class="err">{{ $message }}</div>@enderror
      <label for="d_email">{{ __('Email') }}</label>
      <input id="d_email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
      @error('email')<div class="err">{{ $message }}</div>@enderror
      <label for="d_phone">{{ __('Phone (optional)') }}</label>
      <input id="d_phone" type="text" name="phone" value="{{ old('phone') }}" autocomplete="tel">
      <label for="d_msg">{{ __('Anything we should know? (optional)') }}</label>
      <textarea id="d_msg" name="message" rows="3">{{ old('message') }}</textarea>
      <button type="submit" class="btn btn-p btn-lg">{{ __('Request a demo') }}</button>
    </form>
  </div>
</section>
</main>

<footer>
  <div class="wrap">
    <div class="fgrid2">
      <div><a href="/" aria-label="{{ __('Salapp home') }}" style="display:inline-block"><img class="logo" src="/assets/brand/salapp-logo-white.png" alt="Salapp" width="181" height="40"></a><p style="max-width:340px">{{ __('Online booking and salon management for salons and barber shops.') }}</p>
        <a class="by" href="https://axcore.org" target="_blank" rel="noopener"><img src="/assets/brand/axcore-mark-white.png" alt="" width="22" height="22"><span>{{ __('Built by Axcore Solutions') }}</span></a>
        <a class="by" href="https://axcore.org/salapp/" target="_blank" rel="noopener"><span>{{ __('Salapp by Axcore') }} &rarr; axcore.org/salapp</span></a></div>
      <div><h4>{{ __('Product') }}</h4><ul><li><a href="#features">{{ __('Features') }}</a></li><li><a href="#pricing">{{ __('Pricing') }}</a></li><li><a href="#faq">{{ __('FAQ') }}</a></li><li><a href="/s/salapp-demo-salon">{{ __('Demo booking page') }}</a></li><li><a href="{{ route('signup') }}">{{ __('Start free trial') }}</a></li><li><a href="#demo">{{ __('Request a demo') }}</a></li><li><a href="/login">{{ __('Log in') }}</a></li></ul></div>
      <div><h4>{{ __('Contact') }}</h4><ul><li><a href="mailto:mail@axcore.org">mail@axcore.org</a></li><li><a href="https://wa.me/393522011812" target="_blank" rel="noopener">WhatsApp</a></li><li><a href="https://axcore.org" target="_blank" rel="noopener">axcore.org</a></li></ul></div>
    </div>
    <div class="copy"><span>&copy; {{ date('Y') }} Axcore Solutions</span><span><a href="https://axcore.org/privacy-policy/" target="_blank" rel="noopener">{{ __('Privacy') }}</a> &nbsp;&middot;&nbsp; <a href="https://axcore.org/terms-conditions/" target="_blank" rel="noopener">{{ __('Terms') }}</a> &nbsp;&middot;&nbsp; <a href="https://db-ip.com" target="_blank" rel="noopener">IP Geolocation by DB-IP</a></span></div>
  </div>
</footer>

<div class="sb" id="sb"><a href="{{ route('signup') }}" class="btn btn-p">{{ __('Start free trial') }}</a><span>{{ __('14 days free · no credit card') }}</span></div>

<script type="application/ld+json">{!! json_encode($ldApp, $jsonFlags) !!}</script>
<script type="application/ld+json">{!! json_encode($ldFaqDoc, $jsonFlags) !!}</script>
<script type="application/ld+json">{!! json_encode($ldOrg, $jsonFlags) !!}</script>
<script type="application/ld+json">{!! json_encode($ldCrumb, $jsonFlags) !!}</script>
<script>
(function () {
  var h = document.getElementById('hdr'), b = document.getElementById('burger'), m = document.getElementById('mnav');
  function s() { h.classList.toggle('sc', window.scrollY > 20); }
  window.addEventListener('scroll', s, { passive: true }); s();
  b.addEventListener('click', function () { var o = m.classList.toggle('open'); b.setAttribute('aria-expanded', o ? 'true' : 'false'); });
  [].forEach.call(m.querySelectorAll('a[href^="#"]'), function (a) { a.addEventListener('click', function () { m.classList.remove('open'); b.setAttribute('aria-expanded', 'false'); }); });
  var sw = document.querySelectorAll('.sw');
  document.addEventListener('click', function (e) { [].forEach.call(sw, function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); }); });
  [].forEach.call(sw, function (d) { d.addEventListener('toggle', function () { if (d.open) [].forEach.call(sw, function (o) { if (o !== d) o.removeAttribute('open'); }); }); });
  var root = document.documentElement, mq = window.matchMedia ? matchMedia('(prefers-color-scheme: dark)') : null;
  function pref() { var p = root.getAttribute('data-theme-pref'); return p === 'light' || p === 'dark' ? p : 'system'; }
  function setT(p, save) { var eff = p === 'dark' || (p === 'system' && mq && mq.matches) ? 'dark' : 'light'; root.setAttribute('data-theme', eff); root.setAttribute('data-theme-pref', p); if (save) { try { localStorage.setItem('salapp-theme', p); } catch (e) {} } [].forEach.call(document.querySelectorAll('[data-theme-quick]'), function (x) { x.setAttribute('aria-label', eff === 'dark' ? @json(__('Switch to light mode')) : @json(__('Switch to dark mode'))); }); }
  [].forEach.call(document.querySelectorAll('[data-theme-quick]'), function (x) { x.addEventListener('click', function () { setT(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark', true); }); });
  if (mq) { var oc = function () { if (pref() === 'system') setT('system', false); }; if (mq.addEventListener) mq.addEventListener('change', oc); }
  setT(pref(), false);
  var els = document.querySelectorAll('.rv');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }); }, { threshold: .12 });
    [].forEach.call(els, function (e, i) { e.style.transitionDelay = ((i % 3) * 70) + 'ms'; io.observe(e); });
  } else { [].forEach.call(els, function (e) { e.classList.add('in'); }); }
  var sb = document.getElementById('sb');
  if (sb && 'IntersectionObserver' in window) {
    var vis = {}, upd = function () { sb.classList.toggle('show', !vis.a && !vis.b); };
    var io2 = new IntersectionObserver(function (es) { es.forEach(function (e) { vis[e.target.dataset.k] = e.isIntersecting; }); upd(); });
    var ha = document.querySelector('.hero-btns'), hb = document.getElementById('demo');
    ha.dataset.k = 'a'; hb.dataset.k = 'b'; io2.observe(ha); io2.observe(hb);
  }
  var g = document.querySelector('[data-goto]'); if (g) { setTimeout(function () { g.scrollIntoView(); }, 50); }
})();
</script>
<script src="https://axcore.org/wp-content/plugins/axcore-sales-bot/assets/axb-widget.js" data-axb-rest="https://axcore.org/wp-json/axcore-bot/v1/" data-axb-product="salapp" data-axb-name="Salapp assistant" defer></script>
</body>
</html>
