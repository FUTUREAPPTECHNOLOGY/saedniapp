<?php

namespace Database\Factories;

use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReportFactory extends Factory
{
    protected $model = Report::class;

    public function definition(): array
    {
        $status = fake()->randomElement(ReportStatus::cases());

        return [
            'status'           => $status->value,
            'notes'            => fake()->optional(0.7)->paragraph(),
            'rejection_reason' => $status === ReportStatus::REJECTED ? fake()->sentence() : null,
            'sent_at'          => in_array($status, [ReportStatus::SENT, ReportStatus::APPROVED, ReportStatus::REJECTED])
                                    ? fake()->dateTimeBetween('-1 month', 'now')
                                    : null,
            'approved_at'      => $status === ReportStatus::APPROVED ? now() : null,
            'rejected_at'      => $status === ReportStatus::REJECTED ? now() : null,
        ];
    }

    public function sent(): static
    {
        return $this->state(fn() => [
            'status'      => ReportStatus::SENT->value,
            'sent_at'     => now()->subDays(2),
            'approved_at' => null,
            'rejected_at' => null,
        ]);
    }
}
