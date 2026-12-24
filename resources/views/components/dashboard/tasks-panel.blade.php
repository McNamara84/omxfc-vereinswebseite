@props(['tasks'])
<section aria-labelledby="dashboard-tasks-title" data-testid="dashboard-tasks">
    <div class="mx-heading">
        <h2 class="mx-title" id="dashboard-tasks-title">Zu erledigen</h2>
        <a href="{{ route('todos.index') }}" wire:navigate>Alle Challenges →</a>
    </div>
    <div class="mx-tile">
        @forelse ($tasks as $task)
            @php($tag = $task['href'] ? 'a' : 'div')
            <{{ $tag }} class="mx-task" data-testid="dashboard-task-{{ $task['key'] }}"
                @if($task['href'])
                    href="{{ $task['href'] }}" @unless(str_starts_with($task['href'], '#')) wire:navigate @endunless
                @endif>
                <x-icon :name="$task['icon']" class="size-6" />
                <span>
                    <strong>{{ $task['title'] }}</strong>
                    <span>{{ $task['description'] }}</span>
                </span>
                @if ($task['href'])
                    <img src="{{ asset('images/einschlag/icons/arrow.svg') }}" alt="">
                @endif
            </{{ $tag }}>
        @empty
            <p>Aktuell nichts offen.</p>
        @endforelse
    </div>
</section>
