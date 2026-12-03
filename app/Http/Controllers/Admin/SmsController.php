<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\BeemSmsService;
use App\Services\SmsGateway;
use App\Services\SoscomSmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SmsController extends Controller
{
    public function index(Request $request, BeemSmsService $beem, SoscomSmsService $soscom, SmsGateway $gateway)
    {
        $this->authorizeStaff();

        $accountInfo = $beem->getSmsAccountInfo();
        $remainingCredits = $beem->getSmsBalance();

        $analytics = [
            'remaining' => $remainingCredits,
            'used_total' => SmsLog::query()->sent()->count(),
            'used_segments' => (int) SmsLog::query()->sent()->sum('segments'),
            'failed_total' => SmsLog::query()->failed()->count(),
            'used_today' => SmsLog::query()->sent()->whereDate('sent_at', today())->count(),
            'used_this_month' => SmsLog::query()
                ->sent()
                ->whereBetween('sent_at', [now()->copy()->startOfMonth(), now()->copy()->endOfMonth()])
                ->count(),
            'used_last_7_days' => SmsLog::query()
                ->sent()
                ->where('sent_at', '>=', now()->subDays(7))
                ->count(),
        ];

        $daily = SmsLog::query()
            ->sent()
            ->where('sent_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(sent_at) as day, COUNT(*) as total, COALESCE(SUM(segments), 0) as segments')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $dailySeries = collect(range(0, 13))->map(function (int $offset) use ($daily) {
            $date = now()->subDays(13 - $offset)->toDateString();
            $row = $daily->get($date);

            return [
                'day' => $date,
                'label' => now()->subDays(13 - $offset)->format('M j'),
                'total' => (int) ($row->total ?? 0),
                'segments' => (int) ($row->segments ?? 0),
            ];
        });

        $byContext = SmsLog::query()
            ->sent()
            ->select('context_type', DB::raw('COUNT(*) as total'))
            ->groupBy('context_type')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'label' => $row->context_type
                    ? class_basename($row->context_type)
                    : 'Uncategorized',
                'total' => (int) $row->total,
            ]);

        $query = SmsLog::query()->with('user')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($builder) use ($search) {
                $builder->where('phone', 'like', '%'.$search.'%')
                    ->orWhere('message', 'like', '%'.$search.'%')
                    ->orWhere('request_id', 'like', '%'.$search.'%');
            });
        }

        $logs = $query->paginate(20)->withQueryString();

        return view('admin.sms.index', [
            'configured' => $beem->isConfigured(),
            'soscomConfigured' => $soscom->isConfigured(),
            'senderId' => config('beem.sender_id'),
            'soscomSenderId' => $soscom->senderId(),
            'soscomBalance' => $soscom->getSmsBalance(),
            'activeProvider' => $gateway->activeProvider(),
            'defaultProvider' => $gateway->defaultProvider(),
            'accountInfo' => $accountInfo,
            'analytics' => $analytics,
            'dailySeries' => $dailySeries,
            'byContext' => $byContext,
            'logs' => $logs,
            'filters' => $request->only(['status', 'search']),
            'maxDaily' => max(1, (int) $dailySeries->max('total')),
        ]);
    }

    public function updateDefaultProvider(Request $request, SmsGateway $gateway): RedirectResponse
    {
        $this->authorizeStaff();

        $validated = $request->validate([
            'provider' => ['required', 'in:soscom,beem'],
        ]);

        $gateway->setDefaultProvider($validated['provider'], $request->user()?->id);

        return back()->with('success', 'Default SMS service set to '.$gateway->label($validated['provider']).'.');
    }

    protected function authorizeStaff(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->isPlatformStaff(), 403);
    }
}
