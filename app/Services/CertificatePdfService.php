<?php

namespace App\Services;

use App\Models\StudentCertificate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class CertificatePdfService
{
    public function generateAndStore(StudentCertificate $certificate): string
    {
        $certificate->loadMissing(['template', 'student', 'teacher:id,name', 'subject:id,name']);

        $template = $certificate->template;
        $studentName = $this->shapeArabicIfNeeded((string) $certificate->student->full_name);
        $teacherRaw = $template?->teacher_label ?: ($certificate->teacher?->name ?? '');
        $teacherName = $teacherRaw !== '' ? $this->shapeArabicIfNeeded((string) $teacherRaw) : null;
        $scoreText = $certificate->score_text
            ? $this->shapeArabicIfNeeded((string) $certificate->score_text)
            : null;
        $dateFormat = $template?->date_format ?: 'd / m / Y';
        $dateText = ($certificate->issued_at ?? now())->format($dateFormat);

        $activeFont = trim((string) ($template?->custom_google_font ?: $template?->font_family ?: 'DejaVu Sans'));
        $builtInFonts = ['DejaVu Sans', 'DejaVu Serif', 'Courier'];
        $googleFontUrl = !in_array($activeFont, $builtInFonts, true)
            ? 'https://fonts.googleapis.com/css2?family=' . str_replace(' ', '+', $activeFont) . ':wght@400;700&display=swap'
            : null;

        $backgroundDataUri = null;
        if ($template && Storage::disk('local')->exists($template->background_path)) {
            $fullPath = Storage::disk('local')->path($template->background_path);
            $mime = mime_content_type($fullPath) ?: 'image/png';
            $bytes = Storage::disk('local')->get($template->background_path);
            $backgroundDataUri = 'data:' . $mime . ';base64,' . base64_encode($bytes);
        }

        $orientation = ($template?->orientation === 'portrait') ? 'portrait' : 'landscape';

        $pdf = Pdf::loadView('certificates.pdf', [
            'certificate' => $certificate,
            'template' => $template,
            'studentName' => $studentName,
            'teacherName' => $teacherName,
            'scoreText' => $scoreText,
            'dateText' => $dateText,
            'activeFont' => $activeFont,
            'googleFontUrl' => $googleFontUrl,
            'backgroundDataUri' => $backgroundDataUri,
        ])->setPaper('a4', $orientation)->setOption(['isRemoteEnabled' => true]);

        $path = "certificates/pdf/{$certificate->issued_code}.pdf";
        Storage::disk('local')->put($path, $pdf->output());

        $certificate->update(['pdf_path' => $path]);

        return $path;
    }

    public function ensurePdfExists(StudentCertificate $certificate): string
    {
        if ($certificate->pdf_path && Storage::disk('local')->exists($certificate->pdf_path)) {
            return $certificate->pdf_path;
        }

        return $this->generateAndStore($certificate);
    }

    public function shapeArabicIfNeeded(string $text): string
    {
        if (! preg_match('/\p{Arabic}/u', $text)) {
            return $text;
        }

        if (class_exists(\ArPHP\I18N\Arabic::class)) {
            try {
                $arabic = new \ArPHP\I18N\Arabic();
                return $arabic->utf8Glyphs($text, 1000, true, true);
            } catch (\Throwable) {
                return $text;
            }
        }

        return $text;
    }
}
