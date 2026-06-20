<x-layouts.app :title="__('Dashboard')">
    @php
        $currency    = \App\Services\SettingsService::currency();
        $totalRiders = \App\Models\Rider::count();
        $activeLoans = \App\Models\Loan::whereIn('status', ['active', 'overdue'])->count();
        $pendingLoans= \App\Models\Loan::where('status', 'pending')->count();
        $totalDisbursed = \App\Models\Loan::whereIn('status', ['active','overdue','paid','fuelled'])->sum('amount');
        $totalCollected = \App\Models\Payment::where('status', 'completed')->sum('amount');
        $overdueLoans   = \App\Models\Loan::where('status', 'overdue')->count();
        $recentLoans    = \App\Models\Loan::with('rider.user')->orderBy('created_at','desc')->limit(5)->get();
        $recentPayments = \App\Models\Payment::with('loan.rider.user')->orderBy('created_at','desc')->limit(5)->get();

        // Wallet balance from ioTec
        $walletBalance = null;
        $walletError   = null;
        try {
            $walletData    = app(\App\Services\IotecPayService::class)->walletBalance();
            $walletBalance = $walletData['balance'] ?? $walletData['availableBalance'] ?? null;
        } catch (\Exception $e) {
            $walletError = $e->getMessage();
        }

        // Chart data — last 30 days
        $days = collect(range(29, 0))->map(fn($i) => now()->subDays($i)->format('Y-m-d'));
        $dayLabels = $days->map(fn($d) => \Carbon\Carbon::parse($d)->format('M d'))->values();

        // Loans disbursed per day
        $loansByDay = \App\Models\Loan::select(\Illuminate\Support\Facades\DB::raw('DATE(created_at) as day'), \Illuminate\Support\Facades\DB::raw('SUM(amount) as total'))
            ->where('created_at', '>=', now()->subDays(29)->startOfDay())
            ->whereIn('status', ['active','disbursed','fuelled','paid','overdue'])
            ->groupBy('day')
            ->pluck('total', 'day');

        $loansChartData = $days->map(fn($d) => (float)($loansByDay[$d] ?? 0))->values();

        // Payments collected per day
        $paymentsByDay = \App\Models\Payment::select(\Illuminate\Support\Facades\DB::raw('DATE(payment_date) as day'), \Illuminate\Support\Facades\DB::raw('SUM(amount) as total'))
            ->where('payment_date', '>=', now()->subDays(29)->startOfDay())
            ->where('status', 'completed')
            ->groupBy('day')
            ->pluck('total', 'day');

        $paymentsChartData = $days->map(fn($d) => (float)($paymentsByDay[$d] ?? 0))->values();
    @endphp

    <div class="flex h-full w-full flex-1 flex-col gap-6">

        {{-- Welcome --}}
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">
                Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }},
                {{ auth()->user()->name }} 👋
            </h1>
            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                Here's what's happening with your fleet today, {{ now()->format('l, M d Y') }}.
            </p>
        </div>

        {{-- Stat Cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

            {{-- Wallet Balance --}}
            <div class="rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 p-5 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-sm font-medium text-neutral-500 dark:text-neutral-400">Wallet Balance</p>
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-orange-50 dark:bg-orange-900/30">
                        <svg class="h-4 w-4 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </div>
                </div>
                @if($walletBalance !== null)
                    <p class="text-2xl font-bold text-neutral-900 dark:text-white">{{ $currency }} {{ number_format($walletBalance) }}</p>
                    <p class="text-xs text-neutral-400 mt-1">QFL Wallet · ioTec Pay</p>
                @elseif($walletError)
                    <p class="text-sm text-neutral-500 dark:text-neutral-400">Unable to load</p>
                    <p class="text-xs text-neutral-400 mt-1 truncate">{{ Str::limit($walletError, 40) }}</p>
                @else
                    <p class="text-2xl font-bold text-neutral-900 dark:text-white">—</p>
                @endif
            </div>

            {{-- Active Loans --}}
            <div class="rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 p-5 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-sm font-medium text-neutral-500 dark:text-neutral-400">Active Loans</p>
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 dark:bg-blue-900/30">
                        <svg class="h-4 w-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </div>
                </div>
                <p class="text-2xl font-bold text-neutral-900 dark:text-white">{{ $activeLoans }}</p>
                @if($overdueLoans > 0)
                    <p class="text-xs text-red-500 mt-1">{{ $overdueLoans }} overdue</p>
                @else
                    <p class="text-xs text-emerald-500 mt-1">All on track</p>
                @endif
            </div>

            {{-- Total Disbursed --}}
            <div class="rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 p-5 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-sm font-medium text-neutral-500 dark:text-neutral-400">Total Disbursed</p>
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-purple-50 dark:bg-purple-900/30">
                        <svg class="h-4 w-4 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <p class="text-2xl font-bold text-neutral-900 dark:text-white">{{ $currency }} {{ number_format($totalDisbursed) }}</p>
                <p class="text-xs text-neutral-400 mt-1">Across all active loans</p>
            </div>

            {{-- Total Collected --}}
            <div class="rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 p-5 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-sm font-medium text-neutral-500 dark:text-neutral-400">Total Collected</p>
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 dark:bg-emerald-900/30">
                        <svg class="h-4 w-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <p class="text-2xl font-bold text-neutral-900 dark:text-white">{{ $currency }} {{ number_format($totalCollected) }}</p>
                <p class="text-xs text-neutral-400 mt-1">Completed payments</p>
            </div>
        </div>

        {{-- Secondary stats --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 p-5 shadow-sm">
                <p class="text-sm text-neutral-500 dark:text-neutral-400">Total Riders</p>
                <p class="text-3xl font-bold text-neutral-900 dark:text-white mt-1">{{ $totalRiders }}</p>
            </div>
            <div class="rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 p-5 shadow-sm">
                <p class="text-sm text-neutral-500 dark:text-neutral-400">Pending Approvals</p>
                <p class="text-3xl font-bold text-amber-600 dark:text-amber-400 mt-1">{{ $pendingLoans }}</p>
            </div>
            <div class="rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 p-5 shadow-sm">
                <p class="text-sm text-neutral-500 dark:text-neutral-400">Fuel Stations</p>
                <p class="text-3xl font-bold text-neutral-900 dark:text-white mt-1">{{ \App\Models\FuelStation::where('status','active')->count() }}</p>
            </div>
        </div>

        {{-- Charts --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

            {{-- Bar Chart: Loans Disbursed per Day --}}
            <div class="rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 shadow-sm p-5">
                <h3 class="text-base font-bold text-neutral-900 dark:text-white mb-1">Loans Disbursed per Day</h3>
                <p class="text-xs text-neutral-400 mb-4">Last 30 days · {{ $currency }}</p>
                <div class="relative h-56">
                    <canvas id="loansChart"></canvas>
                </div>
                <div class="flex items-center gap-2 mt-3 justify-center">
                    <span class="inline-block h-3 w-3 rounded-sm bg-orange-500"></span>
                    <span class="text-xs text-neutral-500 dark:text-neutral-400">Amount Disbursed ({{ $currency }})</span>
                </div>
            </div>

            {{-- Line Chart: Payments Collected per Day --}}
            <div class="rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 shadow-sm p-5">
                <h3 class="text-base font-bold text-neutral-900 dark:text-white mb-1">Payments Collected per Day</h3>
                <p class="text-xs text-neutral-400 mb-4">Last 30 days · {{ $currency }}</p>
                <div class="relative h-56">
                    <canvas id="paymentsChart"></canvas>
                </div>
                <div class="flex items-center gap-2 mt-3 justify-center">
                    <span class="inline-block h-3 w-3 rounded-sm bg-emerald-500"></span>
                    <span class="text-xs text-neutral-500 dark:text-neutral-400">Amount Collected ({{ $currency }})</span>
                </div>
            </div>
        </div>

        {{-- Recent activity --}}
        <div class="grid gap-6">

            {{-- Recent Loans --}}
            <div class="rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 shadow-sm overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-neutral-100 dark:border-neutral-800">
                    <h3 class="font-semibold text-neutral-900 dark:text-white">Recent Loans</h3>
                    <a href="{{ route('loans.index') }}" wire:navigate class="text-xs text-orange-600 dark:text-orange-400 hover:underline">View all</a>
                </div>
                <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                        <tr>
                            <th class="px-5 py-2 text-left text-xs font-semibold uppercase tracking-wider text-neutral-400">Rider / Loan</th>
                            <th class="px-5 py-2 text-left text-xs font-semibold uppercase tracking-wider text-neutral-400">Date</th>
                            <th class="px-5 py-2 text-left text-xs font-semibold uppercase tracking-wider text-neutral-400">Time</th>
                            <th class="px-5 py-2 text-left text-xs font-semibold uppercase tracking-wider text-neutral-400">Duration</th>
                            <th class="px-5 py-2 text-right text-xs font-semibold uppercase tracking-wider text-neutral-400">Amount</th>
                            <th class="px-5 py-2 text-right text-xs font-semibold uppercase tracking-wider text-neutral-400">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        @forelse($recentLoans as $loan)
                            <tr class="hover:bg-neutral-50 dark:hover:bg-zinc-800/30 transition-colors">
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <p class="text-sm font-medium text-neutral-900 dark:text-white">{{ $loan->rider?->user?->name ?? 'Unknown' }}</p>
                                    <p class="text-xs text-neutral-400">{{ $loan->loan_number }}</p>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <p class="text-xs text-neutral-600 dark:text-neutral-300">{{ $loan->created_at->format('M d, Y') }}</p>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <p class="text-xs text-neutral-600 dark:text-neutral-300">{{ $loan->created_at->format('h:i A') }}</p>
                                    <p class="text-xs text-neutral-400">:{{ $loan->created_at->format('s') }}s</p>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <p class="text-xs text-neutral-400">{{ $loan->created_at->diffForHumans() }}</p>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap text-right">
                                    <p class="text-sm font-semibold text-neutral-900 dark:text-white">{{ $currency }} {{ number_format($loan->amount) }}</p>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap text-right">
                                    @php
                                        $loanStatusClass = match($loan->status) {
                                            'active'    => 'bg-blue-50 text-blue-700',
                                            'pending'   => 'bg-amber-50 text-amber-700',
                                            'approved'  => 'bg-emerald-50 text-emerald-700',
                                            'paid'      => 'bg-green-50 text-green-700',
                                            'overdue'   => 'bg-red-50 text-red-700',
                                            'disbursed' => 'bg-purple-50 text-purple-700',
                                            default     => 'bg-neutral-100 text-neutral-600',
                                        };
                                    @endphp
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $loanStatusClass }}">
                                        {{ ucfirst($loan->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-6 text-sm text-center text-neutral-400">No loans yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>

            {{-- Recent Payments --}}
            <div class="rounded-2xl border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-zinc-900 shadow-sm overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-neutral-100 dark:border-neutral-800">
                    <h3 class="font-semibold text-neutral-900 dark:text-white">Recent Payments</h3>
                    <a href="{{ route('payments.index') }}" wire:navigate class="text-xs text-orange-600 dark:text-orange-400 hover:underline">View all</a>
                </div>
                <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-neutral-50 dark:bg-zinc-800/50">
                        <tr>
                            <th class="px-5 py-2 text-left text-xs font-semibold uppercase tracking-wider text-neutral-400">Rider / Reference</th>
                            <th class="px-5 py-2 text-left text-xs font-semibold uppercase tracking-wider text-neutral-400">Date</th>
                            <th class="px-5 py-2 text-left text-xs font-semibold uppercase tracking-wider text-neutral-400">Time</th>
                            <th class="px-5 py-2 text-left text-xs font-semibold uppercase tracking-wider text-neutral-400">Duration</th>
                            <th class="px-5 py-2 text-right text-xs font-semibold uppercase tracking-wider text-neutral-400">Amount</th>
                            <th class="px-5 py-2 text-right text-xs font-semibold uppercase tracking-wider text-neutral-400">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        @forelse($recentPayments as $payment)
                            <tr class="hover:bg-neutral-50 dark:hover:bg-zinc-800/30 transition-colors">
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <p class="text-sm font-medium text-neutral-900 dark:text-white">{{ $payment->loan?->rider?->user?->name ?? 'Unknown' }}</p>
                                    <p class="text-xs text-neutral-400">{{ $payment->payment_reference }}</p>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <p class="text-xs text-neutral-600 dark:text-neutral-300">{{ $payment->payment_date?->format('M d, Y') ?? '—' }}</p>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <p class="text-xs text-neutral-600 dark:text-neutral-300">{{ $payment->created_at?->format('h:i A') }}</p>
                                    <p class="text-xs text-neutral-400">:{{ $payment->created_at?->format('s') }}s</p>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <p class="text-xs text-neutral-400">{{ $payment->created_at?->diffForHumans() }}</p>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap text-right">
                                    <p class="text-sm font-semibold text-emerald-600 dark:text-emerald-400">+ {{ $currency }} {{ number_format($payment->amount) }}</p>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap text-right">
                                    @php
                                        $payStatusClass = match($payment->status) {
                                            'completed' => 'bg-emerald-50 text-emerald-700',
                                            'pending'   => 'bg-amber-50 text-amber-700',
                                            default     => 'bg-red-50 text-red-700',
                                        };
                                    @endphp
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $payStatusClass }}">
                                        {{ ucfirst($payment->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-6 text-sm text-center text-neutral-400">No payments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>
        </div>

    </div>

    {{-- Chart.js --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <script>
        const isDark = document.documentElement.classList.contains('dark');
        const gridColor  = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
        const labelColor = isDark ? '#a3a3a3' : '#737373';

        const labels = @json($dayLabels);

        // ── Bar chart: Loans disbursed ────────────────────────────────────────
        new Chart(document.getElementById('loansChart'), {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Amount Disbursed',
                    data: @json($loansChartData),
                    backgroundColor: '#f97316',
                    borderRadius: 3,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => ' {{ $currency }} ' + Number(ctx.raw).toLocaleString()
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: gridColor },
                        ticks: {
                            color: labelColor,
                            maxTicksLimit: 8,
                            maxRotation: 45,
                            font: { size: 11 }
                        }
                    },
                    y: {
                        grid: { color: gridColor },
                        ticks: {
                            color: labelColor,
                            font: { size: 11 },
                            callback: v => Number(v).toLocaleString()
                        },
                        beginAtZero: true
                    }
                }
            }
        });

        // ── Line chart: Payments collected ────────────────────────────────────
        new Chart(document.getElementById('paymentsChart'), {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Amount Collected',
                    data: @json($paymentsChartData),
                    borderColor: '#22c55e',
                    backgroundColor: 'rgba(34,197,94,0.08)',
                    borderWidth: 2,
                    pointRadius: 3,
                    pointBackgroundColor: '#22c55e',
                    fill: true,
                    tension: 0,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => ' {{ $currency }} ' + Number(ctx.raw).toLocaleString()
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: gridColor },
                        ticks: {
                            color: labelColor,
                            maxTicksLimit: 8,
                            maxRotation: 45,
                            font: { size: 11 }
                        }
                    },
                    y: {
                        grid: { color: gridColor },
                        ticks: {
                            color: labelColor,
                            font: { size: 11 },
                            callback: v => Number(v).toLocaleString()
                        },
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</x-layouts.app>
