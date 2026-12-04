{{-- The work waiting for this viewer (App\Support\Attention), each item a link to where it is done. --}}
@if($attention)
    <ul class="todo-list">
        @foreach($attention as $item)
            <li>
                <a class="todo-item todo-{{ $item['tone'] }}" href="{{ $item['href'] }}">
                    <span class="todo-count">{{ $item['count'] }}</span>
                    <span class="todo-text">{{ trans_choice('views.admin.dashboard.todo.'.$item['key'], $item['count'], ['count' => $item['count']]) }}</span>
                    <x-icon name="chevron" class="todo-go" />
                </a>
            </li>
        @endforeach
    </ul>
@else
    <p class="todo-clear"><x-icon name="check" /> {{ __('views.admin.dashboard.todo.all_clear') }}</p>
@endif
