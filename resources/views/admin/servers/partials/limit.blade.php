@php($value = old($name, $default ?? null))
<div class="field limit-field">
    <div class="limit-heading">
        <label for="{{ $id }}">{{ $label }}</label>
        <label class="limit-switch">
            <input type="checkbox" role="switch" aria-label="Unlimited {{ $label }}" data-limit="{{ $id }}" value="{{ $unlimited ?? 0 }}"
                @checked((string) $value === (string) ($unlimited ?? 0))>
            Unlimited
        </label>
    </div>
    <div class="input-group">
        <input type="text" inputmode="numeric" id="{{ $id }}" name="{{ $name }}" class="control" value="{{ $value }}" required>
        <span class="input-group-addon">{{ $unit ?? 'MiB' }}</span>
    </div>
    <p>{{ $hint }}</p>
</div>
