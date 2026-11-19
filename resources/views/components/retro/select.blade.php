@props(['name', 'label', 'options', 'value' => null, 'required' => false, 'placeholder' => null])

<div {{ $attributes->class(['mb-3']) }}>
    <label for="f-{{ $name }}" class="form-label">{{ $label }}@if ($required) <span aria-hidden="true">*</span>@endif</label>
    <select id="f-{{ $name }}" name="{{ $name }}" class="form-select @error($name) is-invalid @enderror" @if ($required) required @endif>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) old($name, $value) === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @error($name)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>