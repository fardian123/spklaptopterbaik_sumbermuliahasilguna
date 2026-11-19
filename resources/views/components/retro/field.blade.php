@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'required' => false, 'min' => null, 'step' => null, 'maxlength' => null, 'list' => null])

<div {{ $attributes->class(['mb-3']) }}>
    <label for="f-{{ $name }}" class="form-label">{{ $label }}@if ($required) <span aria-hidden="true">*</span>@endif</label>
    <input type="{{ $type }}" id="f-{{ $name }}" name="{{ $name }}" value="{{ old($name, $value) }}"
           class="form-control @error($name) is-invalid @enderror"
           @if ($required) required @endif
           @if (! is_null($min)) min="{{ $min }}" @endif
           @if (! is_null($step)) step="{{ $step }}" @endif
           @if ($maxlength) maxlength="{{ $maxlength }}" @endif
           @if ($list) list="{{ $list }}" autocomplete="off" @endif
           @if ($help) aria-describedby="h-{{ $name }}" @endif>
    @if ($help)
        <div id="h-{{ $name }}" class="form-text">{{ $help }}</div>
    @endif
    @error($name)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>