<?php

namespace App\Http\Controllers\Web;

use App\Actions\Report\SendReport;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class ReportController extends BaseWebController
{
    public function __construct(
        private readonly SendReport $sendReport,
    ) {}

    public function index(Request $request): View
    {
        $reports = Report::with(['user', 'booking.user'])
            ->when($request->query('status'),    fn($q, $s) => $q->where('status', $s))
            ->when($request->query('date_from'), fn($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('date_to'),   fn($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('reports.index', compact('reports'));
    }

    public function show(Report $report): View
    {
        $report->load([
            'booking.user',
            'booking.subscription.vehicle.brand',
            'booking.subscription.vehicle.carModel',
            'items',
            'payments',
        ]);
        return view('reports.show', compact('report'));
    }

    public function send(Request $request, Report $report): RedirectResponse
    {
        $validated = $request->validate([
            'notes'                    => ['nullable', 'string', 'max:1000'],
            'amount'                   => ['nullable', 'numeric', 'min:0'],
            'file'                     => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'items'                    => ['nullable', 'array'],
            'items.*.name_ar'          => ['nullable', 'string', 'max:100'],
            'items.*.name_en'          => ['nullable', 'string', 'max:100'],
            'items.*.condition'        => ['nullable', 'in:good,needs_attention,replaced'],
            'items.*.notes'            => ['nullable', 'string', 'max:255'],
        ]);

        $items = collect($validated['items'] ?? [])
            ->filter(fn (array $item): bool => collect(Arr::only($item, ['name_ar', 'name_en', 'notes']))
                ->filter(fn ($value): bool => filled($value))
                ->isNotEmpty())
            ->values()
            ->all();

        $hasReportContent = filled($validated['notes'] ?? null)
            || $request->hasFile('file')
            || (float) ($validated['amount'] ?? 0) > 0
            || count($items) > 0;

        if (!$hasReportContent) {
            return back()
                ->withErrors(['report' => __('messages.report_content_required')])
                ->withInput();
        }

        $updatedReport = $this->sendReport->execute(
            $report,
            $validated['notes'] ?? '',
            $items,
            (float) ($validated['amount'] ?? 0),
            $request->file('file'),
        );

        $payment = $updatedReport->payments
            ->sortByDesc('id')
            ->first();

        if ($payment) {
            return redirect()->route('payments.show', $payment)
                ->with('success', 'تم إرسال التقرير وإنشاء دفعة الصيانة');
        }

        return redirect()->route('reports.show', $report)
            ->with('success', 'تم إرسال التقرير للمستخدم');
    }
}
