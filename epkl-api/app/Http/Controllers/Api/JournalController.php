<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\ActivityPoint;
use App\Models\User;
use App\Models\AppSetting;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

class JournalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Journal::with('user:id,name,nis_nip,class_id');

        if ($user->isSiswa()) $query->where('user_id', $user->id);
        elseif ($user->isGuru()) $query->whereIn('user_id', $user->siswaBimbingan()->pluck('id'));
        elseif ($user->isPerusahaan()) $query->whereIn('user_id', User::where('company_id', $user->company_id)->pluck('id'));

        if ($request->filled('month')) $query->whereMonth('date', $request->month);
        if ($request->filled('year')) $query->whereYear('date', $request->year);
        if ($request->filled('date')) $query->where('date', $request->date);
        
        if ($request->filled('search')) {
            $query->whereHas('user', function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('nis_nip', 'like', "%{$request->search}%");
            });
        }
        
        if ($request->filled('class_id')) {
            $query->whereHas('user', function($q) use ($request) {
                $q->where('class_id', $request->class_id);
            });
        }

        return response()->json(['success' => true, 'data' => $query->orderBy('date', 'desc')->paginate(31)]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'date' => 'required|date',
            'kegiatan' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'photos' => 'nullable|array|max:5',
            'photos.*' => 'image|max:5120',
        ]);

        $user = $request->user();
        $existing = Journal::where('user_id', $user->id)->where('date', $request->date)->first();
        if ($existing) {
            return response()->json(['success' => false, 'message' => 'Jurnal tanggal ini sudah ada.'], 422);
        }

        $photoPaths = [];
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $photo) {
                $photoPaths[] = $this->storeCompressedPhoto($photo, $user->id);
            }
        }

        $journal = Journal::create([
            'user_id' => $user->id,
            'date' => $request->date,
            'kegiatan' => $request->kegiatan,
            'deskripsi' => $request->deskripsi,
            'photos' => $photoPaths,
        ]);

        ActivityPoint::create(['user_id' => $user->id, 'type' => 'jurnal', 'points' => 5, 'date' => $request->date]);

        return response()->json(['success' => true, 'message' => 'Jurnal berhasil disimpan.', 'data' => $journal], 201);
    }

    public function show(int $id): JsonResponse
    {
        $journal = Journal::with('user:id,name,nis_nip')->findOrFail($id);
        return response()->json(['success' => true, 'data' => $journal]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $journal = Journal::findOrFail($id);
        $user = $request->user();

        if ($user->isSiswa() && $journal->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Bukan jurnal Anda.'], 403);
        }

        $request->validate([
            'kegiatan' => 'sometimes|string|max:255',
            'deskripsi' => 'sometimes|string',
            'photos' => 'nullable|array|max:5',
            'photos.*' => 'image|max:5120',
        ]);

        $journal->update($request->only(['kegiatan', 'deskripsi']));

        if ($request->hasFile('photos')) {
            $photoPaths = $journal->photos ?? [];
            foreach ($request->file('photos') as $photo) {
                $photoPaths[] = $this->storeCompressedPhoto($photo, $user->id);
            }
            $journal->update(['photos' => $photoPaths]);
        }

        return response()->json(['success' => true, 'message' => 'Jurnal berhasil diperbarui.', 'data' => $journal]);
    }


    public function destroy(Request $request, int $id): JsonResponse
    {
        $journal = Journal::findOrFail($id);
        if ($request->user()->isSiswa() && $journal->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Bukan jurnal Anda.'], 403);
        }

        // Delete photo files
        if ($journal->photos) {
            foreach ($journal->photos as $path) {
                Storage::disk('public')->delete($path);
            }
        }
        $journal->delete();

        return response()->json(['success' => true, 'message' => 'Jurnal berhasil dihapus.']);
    }

    public function review(Request $request, int $id): JsonResponse
    {
        $journal = Journal::findOrFail($id);
        $user = $request->user();

        if ($user->isAdmin() || $user->isGuru()) {
            $journal->update(['reviewed_guru' => true]);
        }
        if ($user->isAdmin() || $user->isPerusahaan()) {
            $journal->update(['reviewed_perusahaan' => true]);
        }

        return response()->json(['success' => true, 'message' => 'Jurnal sudah direview.', 'data' => $journal->fresh()]);
    }

    /**
     * Monthly grid: all students × all days in month.
     * Each cell: has=1 (journal exists) or has=0 (no journal).
     */
    public function monthlyGrid(Request $request): JsonResponse
    {
        $user = $request->user();
        $month = $request->input('month', Carbon::now()->month);
        $year = $request->input('year', Carbon::now()->year);
        $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;

        $studentQuery = User::siswa();

        if ($user->isGuru()) {
            $studentQuery->where('guru_pembimbing_id', $user->id);
        } elseif ($user->isPerusahaan()) {
            $studentQuery->where('company_id', $user->company_id);
        } elseif ($user->isSiswa()) {
            $studentQuery->where('id', $user->id);
        }
        // Admin sees all students

        if ($request->filled('class_id')) {
            $studentQuery->where('class_id', $request->class_id);
        }
        if ($request->filled('search')) {
            $studentQuery->where('name', 'like', "%{$request->search}%");
        }

        // Siswa: flat calendar view
        if ($user->isSiswa()) {
            $journals = Journal::where('user_id', $user->id)
                ->whereMonth('date', $month)->whereYear('date', $year)->get();
            $lookup = [];
            foreach ($journals as $j) {
                $lookup[(int) $j->date->format('d')] = $j;
            }
            $days = [];
            $today = Carbon::today();
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $date = Carbon::createFromDate($year, $month, $d);
                $isWeekend = $date->isWeekend();
                if (isset($lookup[$d])) {
                    $j = $lookup[$d];
                    $days[$d] = ($j->reviewed_guru || $j->reviewed_perusahaan) ? 'reviewed' : 'pending';
                } elseif ($date->gt($today)) {
                    $days[$d] = $isWeekend ? 'weekend' : 'future';
                } elseif ($isWeekend) {
                    $days[$d] = 'weekend';
                } else {
                    $days[$d] = 'missing';
                }
            }
            return response()->json(['success' => true, 'data' => [
                'month' => (int) $month, 'year' => (int) $year,
                'days_in_month' => $daysInMonth, 'days' => $days,
            ]]);
        }

        // Admin/Guru/Perusahaan: grid view
        $studentsPaginated = $studentQuery->with('kelas:id,name')->orderBy('name')->paginate(20);
        $students = $studentsPaginated->items();
        $studentIds = collect($students)->pluck('id')->toArray();

        $journals = Journal::whereIn('user_id', $studentIds)
            ->whereMonth('date', $month)->whereYear('date', $year)->get();

        // Build lookup: user_id => [day => journal]
        $lookup = [];
        foreach ($journals as $j) {
            $day = (int) $j->date->format('d');
            $lookup[$j->user_id][$day] = $j;
        }

        $grid = [];
        foreach ($students as $student) {
            $row = [
                'student' => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'nis' => $student->nis_nip,
                    'class' => $student->kelas?->name ?? '-',
                ],
                'days' => [],
                'total' => 0,
            ];

            for ($d = 1; $d <= $daysInMonth; $d++) {
                if (isset($lookup[$student->id][$d])) {
                    $j = $lookup[$student->id][$d];
                    $reviewed = $j->reviewed_guru || $j->reviewed_perusahaan;
                    $row['days'][$d] = [
                        'has' => 1,
                        'journal_id' => $j->id,
                        'reviewed' => $reviewed,
                    ];
                    $row['total']++;
                } else {
                    $row['days'][$d] = ['has' => 0];
                }
            }
            $grid[] = $row;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'month' => (int) $month,
                'year' => (int) $year,
                'days_in_month' => $daysInMonth,
                'grid' => $grid,
                'current_page' => $studentsPaginated->currentPage(),
                'last_page' => $studentsPaginated->lastPage(),
            ]
        ]);
    }

    /**
     * Bulk-review all accessible pending journals for the current month.
     */
    public function reviewAll(Request $request): JsonResponse
    {
        $user = $request->user();
        $month = $request->input('month', Carbon::now()->month);
        $year = $request->input('year', Carbon::now()->year);

        $query = Journal::query();

        // Scope by role
        if ($user->isGuru()) {
            $studentIds = $user->siswaBimbingan()->pluck('id');
            $query->whereIn('user_id', $studentIds);
        } elseif ($user->isPerusahaan()) {
            $studentIds = User::where('company_id', $user->company_id)->pluck('id');
            $query->whereIn('user_id', $studentIds);
        }
        // Admin can review all

        $query->whereMonth('date', $month)->whereYear('date', $year);

        // Update based on role
        if ($user->isGuru() || $user->isAdmin()) {
            $updated = $query->where('reviewed_guru', false)->update(['reviewed_guru' => true]);
        } elseif ($user->isPerusahaan()) {
            $updated = $query->where('reviewed_perusahaan', false)->update(['reviewed_perusahaan' => true]);
        } else {
            $updated = 0;
        }

        return response()->json([
            'success' => true,
            'message' => "{$updated} jurnal berhasil ditandai sudah diperiksa."
        ]);
    }

    private function storeCompressedPhoto($file, int $userId): string
    {
        try {
            // Try compressed WebP using Intervention/Image
            $filename = "journals/{$userId}/" . Carbon::now()->format('Y-m-d_His') . '_' . uniqid() . '.webp';
            $image = Image::read($file);
            $image->scale(width: 800);
            $encoded = $image->toWebp(75);
            Storage::disk('public')->put($filename, (string) $encoded);
            return $filename;
        } catch (\Throwable $e) {
            // Fallback: simpan file asli tanpa kompresi (jika GD/Imagick tidak tersedia)
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $filename = "journals/{$userId}/" . Carbon::now()->format('Y-m-d_His') . '_' . uniqid() . '.' . $ext;
            Storage::disk('public')->put($filename, file_get_contents($file));
            return $filename;
        }
    }
}
