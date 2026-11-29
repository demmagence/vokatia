<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Internship;
use Illuminate\Http\Request;

/**
 * Kelas dasar controller Siswa: menyediakan penempatan PKL aktif milik siswa yang login.
 */
abstract class StudentController extends Controller
{
    /**
     * Mengambil penempatan PKL aktif siswa beserta relasi yang hampir selalu dibutuhkan halaman siswa.
     *
     * Query selalu difilter berdasarkan ID siswa yang login, sehingga siswa tidak mungkin
     * mengakses penempatan milik siswa lain (anti-IDOR).
     */
    protected function internship(Request $request): Internship
    {
        $internship = Internship::query()
            ->active()
            ->where('student_id', $request->user()->id)
            ->with(['company', 'mentor:id,name,phone', 'teacher:id,name,phone'])
            ->latest('start_date')
            ->first();

        abort_if($internship === null, 403, 'Anda belum memiliki penempatan PKL aktif. Hubungi Admin Pokja PKL.');

        return $internship;
    }
}
