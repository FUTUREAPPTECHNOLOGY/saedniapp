<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Report\RespondToReport;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Report\RespondToReportRequest;
use App\Http\Resources\ReportResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends BaseApiController
{
    public function __construct(
        private readonly RespondToReport $respondToReport,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $reports = $request->user()
            ->reports()
            ->with(['items', 'payments'])
            ->latest()
            ->get();

        return $this->success(ReportResource::collection($reports));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $report = $request->user()
            ->reports()
            ->with(['items', 'booking', 'payments'])
            ->findOrFail($id);

        return $this->success(new ReportResource($report));
    }

    public function respond(RespondToReportRequest $request, int $id): JsonResponse
    {
        $report = $request->user()
            ->reports()
            ->where('status', 'sent')
            ->findOrFail($id);

        $result = $this->respondToReport->execute(
            $report,
            (bool) $request->validated('approved'),
            $request->validated('rejection_reason'),
        );

        $data = ['report' => new ReportResource($result['report']->load(['items', 'booking', 'payments']))];

        if ($result['payment_info']) {
            $data['payment_info'] = $result['payment_info'];
        }

        $message = $request->validated('approved') ? 'تم الموافقة على التقرير' : 'تم رفض التقرير';

        return $this->success($data, $message);
    }
}
