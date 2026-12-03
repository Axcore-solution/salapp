@if ($paginator->hasPages())
  <nav class="toolbar" style="border-bottom:0;border-top:1px solid var(--ink-100)" aria-label="{{ __('Pagination') }}">
    <span class="muted" style="font-size:13px">{{ __('Showing :from to :to of :total', ['from' => \App\Support\Fmt::number($paginator->firstItem()), 'to' => \App\Support\Fmt::number($paginator->lastItem()), 'total' => \App\Support\Fmt::number($paginator->total())]) }}</span>
    <div class="page-actions">
      @if ($paginator->onFirstPage())
        <span class="btn btn-secondary btn-sm disabled">{!! \App\Support\Icons::svg('arrow-left', 15) !!} {{ __('Previous') }}</span>
      @else
        <a class="btn btn-secondary btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">{!! \App\Support\Icons::svg('arrow-left', 15) !!} {{ __('Previous') }}</a>
      @endif
      @if ($paginator->hasMorePages())
        <a class="btn btn-secondary btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Next') }} {!! \App\Support\Icons::svg('arrow-right', 15) !!}</a>
      @else
        <span class="btn btn-secondary btn-sm disabled">{{ __('Next') }} {!! \App\Support\Icons::svg('arrow-right', 15) !!}</span>
      @endif
    </div>
  </nav>
@endif
