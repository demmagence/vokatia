<?php

namespace App\Http\Controllers\Mentor;

use App\Enums\JournalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mentor\ApproveJournalsRequest;
use App\Http\Requests\Mentor\RevisionRequest;
use App\Models\Internship;
use App\Models\Journal;
use App\Services\JournalReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalReviewController extends Controller
{
    public function __construct(private readonly JournalReviewService $reviews) {}

    /**
     * Antrean jurnal pending dari siswa bimbingan (dengan filter per siswa) + riwayat validasi terakhir.
     */
    public function index(Request $request): View
    {
        $mentor = $request->user();
        $internshipIds = Internship::query()->forMentor($mentor)->pluck('id');
        $selected = $request->integer('internship') ?: null;

        $relations = [
            'internship:id,student_id',
            'internship.student:id,name,avatar_path',
            'competencies:id,code,title',
        ];

        return view('mentor.journals', [
            'journals' => Journal::query()
                ->pending()
                ->whereIn('internship_id', $selected ? [$selected] : $internshipIds)
                ->whereIn('internship_id', $internshipIds)
                ->with($relations)
                ->oldest('date')
                ->paginate(15)
                ->withQueryString(),
            'history' => Journal::query()
                ->whereIn('internship_id', $internshipIds)
                ->whereIn('status', [JournalStatus::Approved, JournalStatus::Revision])
                ->whereNotNull('reviewed_at')
                ->with($relations)
                ->latest('reviewed_at')
                ->limit(8)
                ->get(),
            'students' => Internship::query()
                ->forMentor($mentor)
                ->active()
                ->with('student:id,name')
                ->get(['id', 'student_id']),
            'selected' => $selected,
        ]);
    }

    /**
     * Bulk-approve jurnal terpilih (DB::transaction + lockForUpdate di dalam service).
     */
    public function approve(ApproveJournalsRequest $request): RedirectResponse
    {
        $count = $this->reviews->approve(
            $request->user(),
            $request->validated('journal_ids'),
            $request->validated('feedback'),
        );

        return back()->with(
            $count > 0 ? 'success' : 'warning',
            $count > 0
                ? "{$count} jurnal berhasil disetujui. Progres kompetensi siswa telah diperbarui."
                : 'Tidak ada jurnal yang disetujui (mungkin sudah divalidasi sebelumnya).',
        );
    }

    /**
     * Mengembalikan jurnal untuk direvisi beserta catatan mentor.
     */
    public function revision(RevisionRequest $request, Journal $journal): RedirectResponse
    {
        $this->reviews->requestRevision($request->user(), $journal, $request->validated('feedback'));

        return back()->with('success', 'Jurnal dikembalikan ke siswa untuk direvisi.');
    }
}
