{{-- Error no asociado a un campo concreto (clave "general") --}}
@if ($errors->has('general'))
    <div class="form-error" role="alert" style="margin-bottom: 16px">
        <x-icon name="alert" :size="18" />
        <span>{{ $errors->first('general') }}</span>
    </div>
@endif
