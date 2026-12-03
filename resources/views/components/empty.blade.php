@props(['icon' => 'bi-basket', 'title' => 'Nothing here yet', 'text' => null, 'action' => null, 'actionLabel' => 'Get started', 'actionRoute' => null])

<div class="empty-state">
    <span class="emoji">{{ $icon }}</span>
    <h5 class="mb-1">{{ $title }}</h5>
    @if ($text)
        <p class="text-muted-2 mb-3">{{ $text }}</p>
    @endif
    @if ($actionRoute)
        <a href="{{ $actionRoute }}" class="btn btn-rb btn-sm">{{ $actionLabel }}</a>
    @elseif ($action)
        {{ $action }}
    @endif
</div>
