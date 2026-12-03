@php
  use Axcore\CoreSaas\Support\Currencies;
  use Axcore\CoreSaas\Support\Locales;
  $loc = Locales::current();
  $cur = Currencies::normalize(request()->attributes->get('display_currency'));
  $price = Currencies::price($cur);
  $usd = Currencies::PRICES['USD'];
  $faq = [
    [__('Do my clients need an account to book?'), __('No. They pick services, a time, enter their name and phone, and they are booked. They get an email with a link to view or cancel.')],
    [__('Can clients pay online?'), __('You choose what you accept: pay at the salon, online, or both. Connect your own Stripe or PayPal account and ask for a deposit (1 to 99 percent), the full amount, or let the client pick. Online payments work in USD, EUR and GBP.')],
    [__('What happens when someone cancels?'), __('You set the rules once: how many hours before the appointment cancelling is free, and any late fee, as a fixed amount or a percentage of the total or of what was paid. Clients see exactly what they get back before they confirm, and online refunds are issued automatically. Reception and staff can override the refund when they cancel.')],
    [__('Can each stylist have their own login?'), __('Yes. Staff only see their own calendar and appointments and can check clients in and take payments. A front desk login sees everything except accounting, settings and billing.')],
    [__('Is it available in my language?'), __('Salapp is available in English, Italian, German and Portuguese, and shows prices in your currency.')],
    [__('How do I get started?'), __('Start your free trial: sign up in a minute, no credit card needed, and everything is included for 14 days. Prefer a guided tour? Request a demo and we set up your salon with your own menu and team. Subscriptions are billed monthly or yearly through the Axcore billing portal.')],
  ];
  $ldFaq = collect($faq)->map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]])->all();
  $ldApp = ['@context' => 'https://schema.org', '@type' => 'SoftwareApplication', 'name' => 'Salapp', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'url' => 'https://salapp.axcore.org/', 'inLanguage' => Locales::htmlLang(), 'description' => __('Online booking and salon management for salons and barber shops.'), 'publisher' => ['@type' => 'Organization', 'name' => 'Axcore Solutions', 'url' => 'https://axcore.org'], 'offers' => [['@type' => 'Offer', 'name' => __('Monthly'), 'price' => (string) $usd[0], 'priceCurrency' => 'USD'], ['@type' => 'Offer', 'name' => __('Yearly'), 'price' => (string) $usd[1], 'priceCurrency' => 'USD']]];
  $ldFaqDoc = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'inLanguage' => Locales::htmlLang(), 'mainEntity' => $ldFaq];
  $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
@endphp
<!DOCTYPE html>
<html lang="{{ Locales::htmlLang() }}" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@include('partials.theme-head')
<title>{{ __('Salapp: online booking and management for salons and barber shops') }}</title>
<meta name="description" content="{{ __('Online booking, a team calendar, deposits and refunds, client files and accounting for salons and barber shops. From :price a month.', ['price' => $price['monthly']]) }}">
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
<meta property="og:image" content="https://salapp.axcore.org/assets/brand/og-image.png">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="https://salapp.axcore.org/assets/brand/og-image.png">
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

<section>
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
    <div class="fgrid">
      @php
        $feat = [
          ['calendar', __('A calendar that looks great'), __('Day, week, month and one column per stylist. Hover for the full picture, drag to reschedule, works as an agenda on phones.')],
          ['link', __('Your own booking page'), __('Clients pick services, a stylist and a time on your page. Several services in one visit, no double bookings.')],
          ['credit-card', __('Deposits and online payments'), __('Take a deposit or the full amount with Stripe or PayPal into your own account. Or let clients simply pay at the salon.')],
          ['refresh', __('Refund rules that apply themselves'), __('Set your cancellation window and late fee once. Clients see exactly what they get back before they cancel.')],
          ['users', __('A file for every client'), __('Visit history, spend, allergies and preferences. The same phone number is always the same client.')],
          ['scissors', __('Your menu, your prices'), __('Categories, services, durations, even a different price per stylist.')],
          ['user-check', __('Team and hours'), __('Working hours, holidays and the services each person performs. Staff see only their own diary.')],
          ['wallet', __('Accounting that makes sense'), __('Income, expenses, deposits held versus earned, and profit by stylist and service. Export to Excel, PDF or print.')],
          ['mail', __('Reminders that cut no-shows'), __('Confirmations with a calendar file and a reminder the day before, in your clients\' language.')],
        ];
      @endphp
      @foreach ($feat as [$ic, $t, $d])
        <div class="fc rv"><div class="fi">{!! \App\Support\Icons::svg($ic, 22) !!}</div><h3>{{ $t }}</h3><p>{{ $d }}</p></div>
      @endforeach
    </div>
  </div>
</section>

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
        <a class="by" href="https://axcore.org" target="_blank" rel="noopener"><img src="/assets/brand/axcore-mark-white.png" alt="" width="22" height="22"><span>{{ __('Built by Axcore Solutions') }}</span></a></div>
      <div><h4>{{ __('Product') }}</h4><ul><li><a href="#features">{{ __('Features') }}</a></li><li><a href="#pricing">{{ __('Pricing') }}</a></li><li><a href="#faq">{{ __('FAQ') }}</a></li><li><a href="{{ route('signup') }}">{{ __('Start free trial') }}</a></li><li><a href="#demo">{{ __('Request a demo') }}</a></li><li><a href="/login">{{ __('Log in') }}</a></li></ul></div>
      <div><h4>{{ __('Contact') }}</h4><ul><li><a href="mailto:mail@axcore.org">mail@axcore.org</a></li><li><a href="https://wa.me/393522011812" target="_blank" rel="noopener">WhatsApp</a></li><li><a href="https://axcore.org" target="_blank" rel="noopener">axcore.org</a></li></ul></div>
    </div>
    <div class="copy"><span>&copy; {{ date('Y') }} Axcore Solutions</span><span><a href="https://axcore.org/privacy-policy/" target="_blank" rel="noopener">{{ __('Privacy') }}</a> &nbsp;&middot;&nbsp; <a href="https://axcore.org/terms-conditions/" target="_blank" rel="noopener">{{ __('Terms') }}</a> &nbsp;&middot;&nbsp; <a href="https://db-ip.com" target="_blank" rel="noopener">IP Geolocation by DB-IP</a></span></div>
  </div>
</footer>

<script type="application/ld+json">{!! json_encode($ldApp, $jsonFlags) !!}</script>
<script type="application/ld+json">{!! json_encode($ldFaqDoc, $jsonFlags) !!}</script>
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
  var g = document.querySelector('[data-goto]'); if (g) { setTimeout(function () { g.scrollIntoView(); }, 50); }
})();
</script>
</body>
</html>
