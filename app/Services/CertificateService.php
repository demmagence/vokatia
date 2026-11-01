<?php

namespace App\Services;

use App\Models\Internship;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Penerbitan sertifikat kompetensi PKL dengan QR code verifikasi keaslian.
 */
class CertificateService
{
    public function __construct(
        private readonly CompetencyAnalyticsService $analytics,
        private readonly AssessmentService $assessments,
    ) {}

    /**
     * Mencari penempatan berdasarkan kode sertifikat untuk halaman verifikasi publik.
     */
    public function findByCode(string $code): ?Internship
    {
        return Internship::query()
            ->where('certificate_code', $code)
            ->whereNotNull('assessed_at')
            ->with(['student:id,name', 'student.studentProfile.department', 'company:id,name,city', 'mentor:id,name'])
            ->first();
    }

    /**
     * Membuat QR code (PNG base64 data URI) berisi URL verifikasi sertifikat.
     *
     * Dirender dengan ekstensi GD bawaan PHP sehingga tidak membutuhkan Imagick.
     */
    public function qrDataUri(Internship $internship): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => 6,
            'quietzoneSize' => 1,
        ]);

        return (new QRCode($options))->render($this->verificationUrl($internship));
    }

    /**
     * URL publik untuk memverifikasi keaslian sertifikat.
     */
    public function verificationUrl(Internship $internship): string
    {
        return route('certificates.verify', $internship->certificate_code);
    }

    /**
     * Mengunduh sertifikat kompetensi dalam format PDF (A4 lanskap).
     */
    public function download(Internship $internship): Response
    {
        $internship->loadMissing(['student.studentProfile.department', 'company', 'mentor', 'teacher', 'assessments.competency']);

        return Pdf::loadView('certificates.pdf', [
            'internship' => $internship,
            'schoolName' => config('vokatia.school_name'),
            'summary' => $this->assessments->summary($internship),
            'progress' => $this->analytics->progressFor($internship),
            'qrCode' => $this->qrDataUri($internship),
            'verificationUrl' => $this->verificationUrl($internship),
        ])
            ->setPaper('a4', 'landscape')
            ->download('sertifikat-pkl-'.Str::slug($internship->student->name).'.pdf');
    }
}
