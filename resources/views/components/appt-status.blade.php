@props(["a"])
<span class="badge badge-{{ $a->statusTone() }}">{{ $a->statusLabel() }}</span>
