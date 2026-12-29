@php
	$defaultPlaceholder = isset($options['']) && trim((string) $options['']) !== ''
		? trim((string) $options[''])
		: 'Seleccione una opción';
	$placeholderText = $placeholder ?? $defaultPlaceholder;
@endphp

<div class="col-lg-{{ $col }}">
	<div class="form-group mb-4">
		<label class="label text-secondary">{{ $label }}</label>
		<div class="form-group position-relative">
			
			@php
				$esMultiple = !empty($multiple);
				$valoresSel = is_array($value)
					? array_map(fn($v) => trim((string) $v), $value)
					: [trim((string) ($value ?? ''))];
			@endphp
			<select 
				name="{{ $name }}" 
				id="{{ $id ?? 'selectcampo' }}"
				class="form-select form-control ps-5 h-55 custom-select-{{ preg_replace('/[^a-zA-Z0-9_\-]/', '', $name) }}"
				data-placeholder="{{ $esMultiple ? 'Seleccione una o más opciones' : $placeholderText }}"
				{{ $esMultiple ? 'multiple' : '' }}
				{{ $required ?? '' }}
				{{ !empty($disabled) ? 'disabled' : '' }}
			>
				@foreach($options as $key => $text)
					<option 
						value="{{ $key }}" 
						{{ in_array(trim((string) $key), $valoresSel, true) ? 'selected' : '' }}
					>
						{{ $text }}
					</option>
				@endforeach
			</select>
			@if($icon)
				<i class="{{ $icon }} position-absolute top-50 start-0 translate-middle-y fs-20 ps-20"></i>
			@endif
		</div>
	</div>
</div>

{{-- <div class="col-lg-{{ $col ?? 6 }}">
    <div class="form-group mb-4">
        <label class="label text-secondary">{{ $label }}</label>

        <div class="form-group position-relative">
            <select 
                name="{{ $name }}"
                class="form-select form-control ps-5 h-55 {{ $class ?? '' }}"
            >
                @foreach($options as $key => $text)
                    <option value="{{ $key }}" {{ ($value == $key) ? 'selected' : '' }}>
                        {{ $text }}
                    </option>
                @endforeach
            </select>

            @if($icon)
                <i class="{{ $icon }} position-absolute top-50 start-0 translate-middle-y fs-20 ps-20"></i>
            @endif
        </div>
    </div>
</div> --}}

{{-- 	<div class="col-lg-{{ $col }}">
		<div class="form-group mb-4">
			<label class="label text-secondary">{{ $label }}</label>
			<div class="form-group position-relative">
				<select 
					name="{{ $name }}" 
					class="form-select form-control ps-5 h-55 select2-input text-dark input-lg"
				>
					@foreach($options as $key => $text)
						<option 
							value="{{ $key }}" 
							{{ $value == $key ? 'selected' : '' }}
						>
							{{ $text }}
						</option>
					@endforeach
				</select>
			</div>
		</div>
	</div>
 --}}