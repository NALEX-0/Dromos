@extends('layouts.app')

@section('title', 'Μήνυμα SMS — Dromos')

@section('content')
    <div class="admin-page">
        <header class="admin-header">
            <div>
                <span class="eyebrow">Διαχείριση</span>
                <h1>Μήνυμα SMS</h1>
                <p>Ορίστε το κείμενο που λαμβάνουν οι παραλήπτες όταν ο οδηγός πατά «Ειδοποίηση SMS».</p>
            </div>
            <a class="admin-back" href="{{ route('admin.dashboard') }}">← Πίνακας διαχείρισης</a>
        </header>

        <form method="post" action="{{ route('admin.sms.message.update') }}" class="admin-sms-message">
            @csrf
            @method('PATCH')
            <label for="sms-arrival-template">Κείμενο ειδοποίησης</label>
            <div class="sms-template-field">
                <div class="sms-template-highlight" aria-hidden="true"></div>
                <textarea id="sms-arrival-template" name="message" rows="4" maxlength="{{ $smsMessageMaxLength }}" aria-describedby="sms-arrival-help" required>{{ old('message', $smsMessage) }}</textarea>
            </div>
            <small id="sms-arrival-help">Έως {{ $smsMessageMaxLength }} χαρακτήρες. Προσθέστε <code>{minutes}</code> για τα λεπτά ή <code>{time}</code> για την ώρα.</small>
            <button type="submit" class="button">Αποθήκευση μηνύματος</button>
        </form>
    </div>
@endsection
