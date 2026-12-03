@if ($rows->isEmpty())
  <x-empty-state icon="scissors" :title="__('No services in this category')" :text="__('Add your first one.')" />
@else
  <div class="table-wrap"><table class="table responsive">
    <thead><tr><th>{{ __('Service') }}</th><th>{{ __('Duration') }}</th><th>{{ __('Price') }}</th><th>{{ __('Performed by') }}</th><th>{{ __('Status') }}</th><th><span class="sr-only">{{ __('Actions') }}</span></th></tr></thead>
    <tbody>
      @foreach ($rows as $s)
        <tr style="{{ $s->active ? '' : 'opacity:.6' }}">
          <td class="primary"><b>{{ $s->name }}</b>@if ($s->description)<small class="muted" style="display:block">{{ \Illuminate\Support\Str::limit($s->description, 70) }}</small>@endif</td>
          <td data-label="{{ __('Duration') }}" class="nowrap">{{ \App\Models\Service::durationLabel($s->duration_minutes) }}</td>
          <td data-label="{{ __('Price') }}" class="nowrap"><b>{{ \App\Support\Money::format($s->price()) }}</b></td>
          <td data-label="{{ __('Performed by') }}">@if ($s->staff->isEmpty())<span class="badge plain badge-warning">{{ __('Nobody yet') }}</span>@else{{ $s->staff->pluck('name')->implode(', ') }}@endif</td>
          <td data-label="{{ __('Status') }}"><span class="badge plain {{ $s->active ? 'badge-success' : 'badge-neutral' }}">{{ $s->active ? __('Bookable') : __('Hidden') }}</span></td>
          <td><div class="row-actions">
            <a class="btn btn-secondary btn-sm" href="{{ route('services.edit', $s) }}"><x-icon name="edit" :size="15" /> {{ __('Edit') }}</a>
            <form method="POST" action="{{ route('services.destroy', $s) }}" data-confirm="{{ __('Past appointments keep their own copy of this service.') }}" data-confirm-title="{{ __('Delete this service?') }}" data-confirm-label="{{ __('Delete') }}">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm btn-icon" type="submit" aria-label="{{ __('Delete service') }}"><x-icon name="trash" :size="16" /></button></form>
          </div></td>
        </tr>
      @endforeach
    </tbody>
  </table></div>
@endif
