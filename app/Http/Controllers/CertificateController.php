<?php

namespace App\Http\Controllers;

use App\Models\Internship;
use App\Services\AssessmentService;
use App\Services\CertificateService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function __construct(private readonly CertificateService $certificates) {}

    /**
     * Mengunduh sertifikat kompetensi (hanya bila penilaian akhir sudah diberikan).
     */
    public function download(Internship $internship): Response
    {
        $this->authorize('downloadCertificate', $internship);

        return $this->certificates->download($internship);
    }

    /**
     * Halaman publik verifikasi keaslian sertifikat (tujuan scan QR code).
     * Hanya menampilkan data minimum untuk melindungi privasi siswa.
     */
    public function verify(string $code, AssessmentService $assessments): View
    {
        $internship = $this->certificates->findByCode($code);

        return view('certificates.verify', [
            'internship' => $internship,
            'summary' => $internship ? $assessments->summary($internship) : null,
            'schoolName' => config('vokatia.school_name'),
        ]);
    }
}
