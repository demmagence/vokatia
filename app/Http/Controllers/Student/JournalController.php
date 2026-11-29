<?php

namespace App\Http\Controllers\Student;

use App\Enums\JournalStatus;
use App\Http\Requests\Student\StoreJournalRequest;
use App\Http\Requests\Student\UpdateJournalRequest;
use App\Models\Competency;
use App\Models\Journal;
use App\Services\JournalService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalController extends StudentController
{
    public function __construct(private readonly JournalService $journals) {}

    /**
     * Daftar jurnal siswa dengan filter status (tab).
     */
    public function index(Request $request): View
    {
        $internship = $this->internship($request);
        $status = JournalStatus::tryFrom((string) $request->query('status'));

        return view('student.journals.index', [
            'journals' => $internship->journals()
                ->with('competencies:id,code')
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest('date')
                ->paginate(10)
                ->withQueryString(),
            'status' => $status,
            'window' => $this->journals->submissionWindow($internship),
        ]);
    }

    /**
     * Form jurnal baru. Hanya tanggal yang masih terbuka (H, H-1, H-2) yang dapat dipilih.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $internship = $this->internship($request);
        $window = $this->journals->submissionWindow($internship)->where('can_submit', true)->values();

        if ($window->isEmpty()) {
            return redirect()->route('student.journals.index')
                ->with('warning', 'Tidak ada tanggal yang dapat diisi saat ini. Pastikan Anda sudah presensi pada hari tersebut.');
        }

        return view('student.journals.form', [
            'journal' => new Journal(['date' => $request->query('date', $window->first()['date']->toDateString())]),
            'window' => $window,
            'competencies' => $this->competencies($request),
            'allocations' => [],
        ]);
    }

    /**
     * Menyimpan jurnal baru melalui JournalService (aturan Anti-Rapel & alokasi jam CP).
     */
    public function store(StoreJournalRequest $request): RedirectResponse
    {
        $this->journals->submit($this->internship($request), $request->validated(), $request->file('evidence'));

        return redirect()->route('student.journals.index')
            ->with('success', 'Jurnal berhasil dikirim dan menunggu validasi Mentor Industri.');
    }

    /**
     * Detail jurnal beserta umpan balik mentor.
     */
    public function show(Journal $journal): View
    {
        $this->authorize('view', $journal);

        $journal->load(['competencies', 'reviewer:id,name']);

        return view('student.journals.show', [
            'journal' => $journal,
            'canEdit' => $this->journals->canEdit($journal),
            'revisionDeadline' => $this->journals->revisionDeadline($journal),
        ]);
    }

    /**
     * Form ubah jurnal (pending dalam jendela H+2, atau revisi dalam batas waktu revisi).
     */
    public function edit(Request $request, Journal $journal): View|RedirectResponse
    {
        $this->authorize('update', $journal);

        if (! $this->journals->canEdit($journal)) {
            return redirect()->route('student.journals.show', $journal)
                ->with('warning', 'Jurnal ini sudah terkunci dan tidak dapat diubah.');
        }

        $journal->load('competencies:id');

        return view('student.journals.form', [
            'journal' => $journal,
            'window' => collect(),
            'competencies' => $this->competencies($request),
            'allocations' => $journal->competencies
                ->map(fn (Competency $competency) => ['id' => $competency->id, 'hours' => (float) $competency->pivot->hours])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Memperbarui jurnal dan mengembalikannya ke antrean validasi Mentor.
     */
    public function update(UpdateJournalRequest $request, Journal $journal): RedirectResponse
    {
        $this->journals->update($journal, $request->validated(), $request->file('evidence'));

        return redirect()->route('student.journals.show', $journal)
            ->with('success', 'Jurnal berhasil diperbarui dan dikirim ulang ke Mentor Industri.');
    }

    /**
     * Daftar CP milik jurusan siswa.
     *
     * @return Collection<int, Competency>
     */
    private function competencies(Request $request): Collection
    {
        $departmentId = $request->user()->studentProfile()->value('department_id');

        return Competency::query()
            ->where('department_id', $departmentId)
            ->orderBy('code')
            ->get(['id', 'code', 'title', 'target_hours']);
    }
}
