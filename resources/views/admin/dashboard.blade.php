@extends('layouts.app')

@section('title', 'Διαχείριση — Dromos')

@section('content')
    <div class="admin-page">
        <header class="admin-header">
            <div>
                <span class="eyebrow">Dromos Admin</span>
                <h1>Πίνακας διαχείρισης</h1>
                <p>Συνολική εικόνα διαδρομών και χρήσης υπηρεσιών.</p>
            </div>
            <nav class="admin-tabs" aria-label="Ενότητες διαχείρισης">
                <a href="{{ route('admin.routes') }}">Όλες οι διαδρομές</a>
                @if ($smsEnabled)
                    <a href="{{ route('admin.sms') }}">Αρχείο SMS</a>
                    <a href="{{ route('admin.sms.message.edit') }}">Μήνυμα SMS</a>
                @endif
                <a href="{{ route('admin.api-usage') }}">Google API</a>
            </nav>
        </header>

        <div class="admin-stats">
            <article><span>Χρήστες</span><strong>{{ $userCount }}</strong></article>
            <article><span>Διαδρομές</span><strong>{{ $routeCount }}</strong></article>
            @if ($smsEnabled)
                <article><span>SMS σήμερα</span><strong>{{ $smsToday }}</strong></article>
                <article><span>SMS αποδεκτά</span><strong>{{ $smsAccepted }}</strong></article>
                <article><span>SMS αποτυχημένα</span><strong>{{ $smsFailed }}</strong></article>
            @endif
        </div>

        <section class="admin-panel">
            <div class="admin-panel-heading">
                <div>
                    <span class="eyebrow">Τελευταίες 7 ημέρες</span>
                    <h2>Παραδόσεις ανά ημέρα</h2>
                </div>
            </div>

            @php
                $chartMax = max(1, $deliveryByDay->max('delivered'), $deliveryByDay->max('notDelivered'), $deliveryByDay->max('unmarked'));
                $outcomes = [
                    'delivered' => 'Παραδόθηκαν',
                    'notDelivered' => 'Δεν παραδόθηκαν',
                    'unmarked' => 'Χωρίς καταχώριση',
                ];
            @endphp
            <ol class="delivery-chart" aria-label="Παραδόσεις τελευταίων 7 ημερών">
                @foreach ($deliveryByDay as $day)
                    <li class="delivery-chart-day">
                        <div class="delivery-chart-track">
                            <div class="delivery-chart-group">
                                @foreach ($outcomes as $key => $label)
                                    @if ($day[$key] > 0)
                                        <span class="delivery-chart-{{ $key }}" style="height: {{ 100 * $day[$key] / $chartMax }}%" role="img" aria-label="{{ $label }}: {{ $day[$key] }}">
                                            <strong class="delivery-chart-value">{{ $day[$key] }}</strong>
                                        </span>
                                    @else
                                        <span aria-hidden="true"></span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                        <span>{{ $day['label'] }}</span>
                    </li>
                @endforeach
            </ol>
            <div class="delivery-chart-counts" aria-label="Υπόμνημα">
                @foreach ($outcomes as $key => $label)
                    <span><i class="delivery-chart-{{ $key }}" aria-hidden="true"></i>{{ $label }}</span>
                @endforeach
            </div>
        </section>
    </div>
@endsection
