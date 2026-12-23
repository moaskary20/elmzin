@php
    use App\Filament\Resources\UserResource;
    use App\Enums\UserRole;

    $current = $this->data['role'] ?? UserRole::Customer->value;
    $currentLabel = UserResource::roleLabelFor($current);
@endphp

<div class="mz-role-picker" wire:key="role-picker-{{ $current }}">
    <p class="mz-role-picker-current">
        النوع المحدد:
        <strong>{{ $currentLabel }}</strong>
    </p>
    <div class="mz-role-picker-buttons">
        @foreach ($roles as $value => $label)
            <button
                type="button"
                wire:click="assignRoleFromUi('{{ $value }}')"
                @class([
                    'mz-role-btn',
                    'is-active' => $current === $value,
                ])
            >
                {{ $label }}
            </button>
        @endforeach
    </div>
</div>