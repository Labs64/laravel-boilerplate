{{-- A labelled input with its validation message. Extra attributes go to the input. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null])
<div class="form-group">
    <label class="form-label" for="{{ $name }}">{{ $label }}@if($attributes->has('required') && $attributes->has('data-mark-required')) <span class="required">*</span>@endif</label>
    <input {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}
           id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
           @if($type !== 'password') value="{{ old($name, $value) }}" @endif
           @if($help) aria-describedby="{{ $name }}-help" @endif>
    @if($help) <div class="form-help" id="{{ $name }}-help">{{ $help }}</div> @endif
    @error($name) <div class="form-error">{{ $message }}</div> @enderror
</div>
