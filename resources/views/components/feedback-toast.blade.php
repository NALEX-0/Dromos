@if ($errors->any() || session('status'))
    <div class="app-toast {{ $errors->any() ? 'is-error' : '' }}"
        role="{{ $errors->any() ? 'alert' : 'status' }}" data-feedback-toast>
        {{ $errors->first() ?: session('status') }}
    </div>
@endif
