<?php

namespace App\Jobs;

use App\Models\StudentCertificate;
use App\Services\CertificatePdfService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateCertificatePdfJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 60;

    public function __construct(public readonly int $certificateId)
    {
    }

    public function handle(CertificatePdfService $service): void
    {
        $certificate = StudentCertificate::with(['template', 'student', 'teacher:id,name', 'subject:id,name'])
            ->find($this->certificateId);

        if (! $certificate) {
            return;
        }

        $service->generateAndStore($certificate);
    }
}
