<?php

namespace App\Http\Controllers;

use App\Models\ApiRequestLog;
use App\Models\RoutePlan;
use App\Models\Stop;
use App\Models\StopNotification;
use App\Models\User;
use App\Support\SmsMessage;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $smsEnabled = (bool) config('services.sms.enabled');
        $today = now('Europe/Athens')->startOfDay();
        $deliveryByDay = collect(range(6, 0))->map(function ($daysAgo) use ($today) {
            $date = $today->copy()->subDays($daysAgo);
            $counts = Stop::query()
                ->where('type', 'visit')
                ->where('created_at', '>=', $date->copy()->utc())
                ->where('created_at', '<', $date->copy()->addDay()->utc())
                ->selectRaw('delivery_status, COUNT(*) AS total')
                ->groupBy('delivery_status')
                ->pluck('total', 'delivery_status');
            $total = (int) $counts->sum();
            $delivered = (int) $counts->get('delivered', 0);
            $notDelivered = (int) $counts->get('not_delivered', 0);

            return [
                'label' => $date->format('d/m'),
                'total' => $total,
                'delivered' => $delivered,
                'notDelivered' => $notDelivered,
                'unmarked' => $total - $delivered - $notDelivered,
            ];
        });

        return view('admin.dashboard', [
            'routeCount' => RoutePlan::count(),
            'userCount' => User::where('role', 'user')->count(),
            'smsEnabled' => $smsEnabled,
            'smsToday' => $smsEnabled ? StopNotification::whereDate('created_at', today())->count() : 0,
            'smsAccepted' => $smsEnabled ? StopNotification::whereIn('status', ['accepted', 'delivered'])->count() : 0,
            'smsFailed' => $smsEnabled ? StopNotification::where('status', 'failed')->count() : 0,
            'deliveryByDay' => $deliveryByDay,
            'googleCallsToday' => ApiRequestLog::whereDate('requested_at', today())->where('cache_hit', false)->count(),
            'googleFailuresToday' => ApiRequestLog::whereDate('requested_at', today())->where('status', 'failed')->count(),
            'googleAverageMsToday' => (int) round(ApiRequestLog::whereDate('requested_at', today())->where('cache_hit', false)->avg('duration_ms') ?? 0),
            'geocodeCacheHitsToday' => ApiRequestLog::whereDate('requested_at', today())->where('cache_hit', true)->count(),
        ]);
    }

    public function routes(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'mode' => ['nullable', 'in:optimized,ordered'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $routes = RoutePlan::query()
            ->with(['user', 'stops' => fn ($query) => $query->where('type', 'start')])
            ->withCount(['stops as stops_count' => fn ($query) => $query->where('type', 'visit')])
            ->when($filters['q'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($users) => $users->where('email', 'like', "%{$search}%"))
                        ->orWhereHas('stops', fn ($stops) => $stops->where('address', 'like', "%{$search}%"));
                });
            })
            ->when($filters['mode'] ?? null, fn ($query, $mode) => $query->where('route_mode', $mode))
            ->when($filters['date'] ?? null, function ($query, $date) {
                $day = \Illuminate\Support\Carbon::parse($date, 'Europe/Athens')->startOfDay();

                $query->where('updated_at', '>=', $day->copy()->utc())
                    ->where('updated_at', '<', $day->copy()->addDay()->utc());
            })
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.routes', compact('routes'));
    }

    public function sms(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:queued,sending,retrying,accepted,delivered,failed'],
            'q' => ['nullable', 'string', 'max:120'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $notifications = StopNotification::query()
            ->with(['user', 'stop.routePlan'])
            ->when($filters['date'] ?? null, function ($query, $date) {
                $day = \Illuminate\Support\Carbon::parse($date, 'Europe/Athens')->startOfDay();

                $query->where('created_at', '>=', $day->copy()->utc())
                    ->where('created_at', '<', $day->copy()->addDay()->utc());
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, function ($query, $search) {
                $digits = preg_replace('/\D+/', '', $search);
                $query->where(function ($query) use ($search, $digits) {
                    $query->where('provider_message_id', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($users) => $users->where('email', 'like', "%{$search}%"))
                        ->orWhereHas('stop.routePlan', fn ($routes) => $routes->where('name', 'like', "%{$search}%"));

                    if ($digits !== '') {
                        $query->orWhere('phone', 'like', "%{$digits}%");
                    }
                });
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.sms', compact('notifications'));
    }

    public function editSmsMessage()
    {
        return view('admin.sms-message', [
            'smsMessage' => SmsMessage::template(),
            'smsMessageMaxLength' => SmsMessage::MAX_LENGTH,
        ]);
    }

    public function updateSmsMessage(Request $request)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:'.SmsMessage::MAX_LENGTH],
        ]);

        SmsMessage::save($data['message']);

        return back()->with('status', 'Το μήνυμα SMS ενημερώθηκε.');
    }

    public function apiUsage(Request $request)
    {
        $filters = $request->validate([
            'service' => ['nullable', 'in:geocoding,routes'],
            'status' => ['nullable', 'in:success,failed'],
        ]);

        $baseQuery = ApiRequestLog::query()
            ->when($filters['service'] ?? null, fn ($query, $service) => $query->where('service', $service))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status));

        $logs = (clone $baseQuery)
            ->with('user')
            ->latest('requested_at')
            ->paginate(30)
            ->withQueryString();

        $todayQuery = (clone $baseQuery)->whereDate('requested_at', today());
        $monthStart = now('Europe/Athens')->startOfMonth();
        $monthlyCalls = ApiRequestLog::query()
            ->whereIn('service', ['routes', 'geocoding'])
            ->where('cache_hit', false)
            ->where('requested_at', '>=', $monthStart->copy()->utc())
            ->where('requested_at', '<', $monthStart->copy()->addMonth()->utc())
            ->selectRaw('service, COUNT(*) AS total')
            ->groupBy('service')
            ->pluck('total', 'service');

        return view('admin.api-usage', [
            'logs' => $logs,
            'monthLabel' => $monthStart->locale('el')->translatedFormat('F Y'),
            'routesThisMonth' => $monthlyCalls->get('routes', 0),
            'geocodingThisMonth' => $monthlyCalls->get('geocoding', 0),
            'failuresToday' => (clone $todayQuery)->where('status', 'failed')->count(),
            'cacheHitsToday' => (clone $todayQuery)->where('cache_hit', true)->count(),
        ]);
    }
}
