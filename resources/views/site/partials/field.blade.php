{{-- Generic accessible field. Params: name, label, type, required, help, options, value, autocomplete, dir --}}
@php
    $id = 'f-' . str_replace(['.', '[', ']'], '-', $name);
    $errKey = str_replace(['[', ']'], ['.', ''], $name);
    $old = old($errKey, $value ?? null);
    $type = $type ?? 'text';
    $describedBy = trim(($help ?? null ? $id . '-help ' : '') . ($errors->has($errKey) ? $id . '-error' : ''));
@endphp
<div>
    @if ($type === 'checkbox')
        <div class="flex items-start gap-3">
            <input type="hidden" name="{{ $name }}" value="0">
            <input type="checkbox" id="{{ $id }}" name="{{ $name }}" value="1" @checked($old) @required($required ?? false)
                class="mt-1 h-6 w-6 shrink-0 rounded border-line text-primary focus:ring-primary" @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @if($errors->has($errKey)) aria-invalid="true" @endif>
            <label for="{{ $id }}" class="leading-7">{{ $label }} @if($required ?? false)<span class="text-red-700" aria-hidden="true">*</span>@endif</label>
        </div>
    @else
        <label for="{{ $id }}" class="field-label">{{ $label }} @if($required ?? false)<span class="text-red-700" aria-hidden="true">*</span><span class="sr-only">({{ __('site.form.required') }})</span>@endif</label>
        @if ($type === 'select')
            <select id="{{ $id }}" name="{{ $name }}" class="field-input" @required($required ?? false) @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @if($errors->has($errKey)) aria-invalid="true" @endif>
                <option value="">{{ __('site.form.choose') }}</option>
                @foreach ($options as $v => $l)<option value="{{ $v }}" @selected((string) $old === (string) $v)>{{ $l }}</option>@endforeach
            </select>
        @elseif ($type === 'multiselect')
            <fieldset class="space-y-2" @if($describedBy) aria-describedby="{{ $describedBy }}" @endif>
                <legend class="sr-only">{{ $label }}</legend>
                @foreach ($options as $v => $l)
                    <label class="flex items-center gap-3"><input type="checkbox" name="{{ $name }}[]" value="{{ $v }}" @checked(in_array((string) $v, array_map('strval', (array) $old), true)) class="h-5 w-5 rounded border-line text-primary"> {{ $l }}</label>
                @endforeach
            </fieldset>
        @elseif ($type === 'textarea')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="4" class="field-input" @required($required ?? false) @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @if($errors->has($errKey)) aria-invalid="true" @endif>{{ $old }}</textarea>
        @else
            <input id="{{ $id }}" name="{{ $name }}" type="{{ $type === 'phone' ? 'tel' : $type }}" value="{{ $old }}" class="field-input"
                @if($type === 'phone') inputmode="tel" dir="ltr" placeholder="05xxxxxxxx" @endif
                @if($type === 'email') dir="ltr" inputmode="email" @endif
                @if(isset($autocomplete)) autocomplete="{{ $autocomplete }}" @endif
                @required($required ?? false) @if($describedBy) aria-describedby="{{ $describedBy }}" @endif @if($errors->has($errKey)) aria-invalid="true" @endif>
        @endif
    @endif
    @if ($help ?? null)<p id="{{ $id }}-help" class="mt-1 text-sm text-muted">{{ $help }}</p>@endif
    @error($errKey)<p id="{{ $id }}-error" class="field-error">{{ $message }}</p>@enderror
</div>
