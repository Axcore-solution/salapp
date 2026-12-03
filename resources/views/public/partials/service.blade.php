<label class="svc">
  <input type="checkbox" name="services[]" value="{{ $s->id }}" @checked(in_array($s->id, $oldServices))>
  <span class="tick" aria-hidden="true"><x-icon name="check" :size="14" :stroke="3" /></span>
  <span class="nm"><b>{{ $s->name }}</b><small>{{ \App\Models\Service::durationLabel($s->duration_minutes) }}@if ($s->description) · {{ \Illuminate\Support\Str::limit($s->description, 90) }}@endif</small></span>
  <span class="pr">{{ $money($s->price_cents) }}</span>
</label>
