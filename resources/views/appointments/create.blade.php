@extends('layouts.app')
@section('title', __('New booking'))
@section('content')
@php
  $sel = old('services', array_filter([(int) ($prefill['service'] ?? 0)]));
  $svcData = $services->map(fn ($s) => ['id' => $s->id, 'staff' => $staffList->filter(fn ($st) => $st->services->contains('id', $s->id))->pluck('id')->values()])->values();
@endphp
<a href="{{ url()->previous() === url()->current() ? route('calendar') : url()->previous() }}" class="back-link"><x-icon name="arrow-left" :size="15" /> {{ __('Back') }}</a>
<div class="page-head" data-animate><div><h1>{{ __('New booking') }}</h1><p>{{ __('Book a client in for a walk-in or a phone call.') }}</p></div></div>

@if ($services->isEmpty() || $staffList->isEmpty())
  <div class="card"><x-empty-state icon="scissors" :title="__('Set up your menu first')" :text="__('Add at least one service and one staff member who performs it.')"><a class="btn btn-primary" href="{{ route('services.index') }}">{{ __('Open services') }}</a></x-empty-state></div>
@else
<form method="POST" action="{{ route('appointments.store') }}" class="card form-card" style="max-width:860px" data-animate id="booking-form" novalidate>
  @csrf
  <div class="form-section">
    <h3>{{ __('Services') }}</h3>
    <div class="choice-grid" id="svc-grid">
      @foreach ($services as $s)
        <label class="choice"><input type="checkbox" name="services[]" value="{{ $s->id }}" data-minutes="{{ $s->duration_minutes }}" @checked(in_array($s->id, $sel))>
          <span class="box"><b>{{ $s->name }}</b><small>{{ \App\Models\Service::durationLabel($s->duration_minutes) }}</small><span class="price">{{ \App\Support\Money::format($s->price()) }}</span></span></label>
      @endforeach
    </div>
    @error('services')<span class="error">{{ $message }}</span>@enderror
  </div>
  <div class="form-section">
    <h3>{{ __('When and with whom') }}</h3>
    <div class="fields">
      <div class="field"><label class="label" for="staff_id">{{ __('Staff') }}</label>
        <select class="select" id="staff_id" name="staff_id" required>
          @foreach ($staffList as $s)<option value="{{ $s->id }}" @selected((int) old('staff_id', $prefill['staff']) === $s->id)>{{ $s->name }}</option>@endforeach
        </select></div>
      <div class="field @error('date') has-error @enderror"><label class="label" for="date">{{ __('Date') }}</label><input class="input" id="date" type="date" name="date" value="{{ old('date', $prefill['date']) }}" required>@error('date')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field @error('time') has-error @enderror"><label class="label" for="time">{{ __('Time') }}</label><input class="input" id="time" type="time" name="time" value="{{ old('time', $prefill['time']) }}" required>@error('time')<span class="error">{{ $message }}</span>@enderror
        <span class="help">{{ __('Pick a suggested time or type your own.') }}</span></div>
    </div>
    <div id="suggest" class="hero-chips" style="margin-top:6px;gap:8px;flex-wrap:wrap" aria-live="polite"></div>
  </div>
  <div class="form-section">
    <h3>{{ __('Client') }}</h3>
    <div class="fields">
      <div class="field @error('name') has-error @enderror"><label class="label" for="name">{{ __('Name') }}</label><input class="input" id="name" name="name" value="{{ old('name', $prefill['name']) }}" required maxlength="120">@error('name')<span class="error">{{ $message }}</span>@enderror</div>
      <div class="field @error('phone') has-error @enderror"><label class="label" for="phone">{{ __('Phone') }}</label><input class="input" id="phone" type="tel" name="phone" value="{{ old('phone', $prefill['phone']) }}" required>@error('phone')<span class="error">{{ $message }}</span>@enderror<span class="help">{{ __('The same phone number always opens the same client file.') }}</span></div>
      <div class="field"><label class="label" for="email">{{ __('Email') }} <span class="opt">{{ __('(optional)') }}</span></label><input class="input" id="email" type="email" name="email" value="{{ old('email', $prefill['email']) }}"></div>
      <div class="field full"><label class="label" for="notes">{{ __('Notes') }} <span class="opt">{{ __('(optional)') }}</span></label><textarea class="textarea" id="notes" name="notes" rows="2" maxlength="500">{{ old('notes') }}</textarea></div>
    </div>
  </div>
  <div class="form-actions sticky"><a href="{{ route('calendar') }}" class="btn btn-secondary">{{ __('Cancel') }}</a><button class="btn btn-primary" type="submit"><x-icon name="check" :size="17" /> {{ __('Create booking') }}</button></div>
</form>
@push('scripts')
<script>
(function(){
  var form=document.getElementById('booking-form'); if(!form) return;
  var url=@json($slotsUrl), box=document.getElementById('suggest'), timer;
  var staffSel=form.querySelector('#staff_id'), dateIn=form.querySelector('#date'), timeIn=form.querySelector('#time');
  function load(){
    clearTimeout(timer); timer=setTimeout(function(){
      var svc=[].slice.call(form.querySelectorAll('input[name="services[]"]:checked')).map(function(i){return i.value});
      box.innerHTML='';
      if(!svc.length||!dateIn.value) return;
      var q=new URLSearchParams(); svc.forEach(function(s){q.append('services[]',s)}); q.set('staff',staffSel.value); q.set('date',dateIn.value);
      fetch(url+'?'+q.toString(),{headers:{'Accept':'application/json'},credentials:'same-origin'}).then(function(r){return r.json()}).then(function(d){
        box.innerHTML='';
        (d.slots||[]).slice(0,24).forEach(function(s){
          var b=document.createElement('button'); b.type='button'; b.className='hero-chip'; b.style.cssText='cursor:pointer;background:var(--indigo-50);color:var(--indigo-700);border:1px solid var(--indigo-100)'; b.textContent=s.label;
          b.addEventListener('click',function(){timeIn.value=s.time;[].forEach.call(box.children,function(x){x.style.outline=''});b.style.outline='2px solid var(--indigo-500)'}); box.appendChild(b);
        });
      }).catch(function(){});
    },200);
  }
  form.addEventListener('change',function(e){ if(e.target.matches('input[name="services[]"],#staff_id,#date')) load(); });
  load();
})();
</script>
@endpush
@endif
@endsection
