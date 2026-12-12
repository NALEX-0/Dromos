<dialog id="sms-arrival-dialog" class="stop-dialog" aria-labelledby="sms-arrival-title">
    <form method="dialog">
        <h2 id="sms-arrival-title">Σε πόση ώρα θα φτάσετε;</h2>
        <div class="sms-arrival-options">
            @foreach (\App\Support\SmsMessage::ARRIVAL_OPTIONS as $minutes)
                <button class="button" value="{{ $minutes }}">{{ $minutes }} λεπτά</button>
            @endforeach
        </div>
        <div class="dialog-actions">
            <button class="dialog-cancel" value="cancel">Ακύρωση</button>
        </div>
    </form>
</dialog>
