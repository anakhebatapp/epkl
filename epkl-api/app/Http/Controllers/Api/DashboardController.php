<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Journal;
use App\Models\PermissionPkl;
use App\Models\ActivityPoint;
use App\Models\MotivationalQuote;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function student(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = Carbon::today()->toDateString();

        // Total JP
        $totalJp = Attendance::where('user_id', $user->id)->sum('jp_earned');

        // Total hari hadir
        $totalHadir = Attendance::where('user_id', $user->id)
            ->whereNotNull('check_in_time')
            ->whereNotNull('check_out_time')
            ->count();

        // Total jurnal
        $totalJurnal = Journal::where('user_id', $user->id)->count();

        // Total sakit & ijin
        $totalSakit = PermissionPkl::where('user_id', $user->id)->where('type', 'sakit')->count();
        $totalIjin = PermissionPkl::where('user_id', $user->id)->where('type', 'ijin')->count();

        // Activity points
        $totalPoints = ActivityPoint::where('user_id', $user->id)->sum('points');

        // Today's status
        $todayAttendance = Attendance::where('user_id', $user->id)->where('date', $today)->first();
        $todayPermission = PermissionPkl::where('user_id', $user->id)->where('date', $today)->first();
        $todayJournal = Journal::where('user_id', $user->id)->where('date', $today)->first();

        $todayStatus = 'belum_absen';
        if ($todayPermission) {
            $todayStatus = $todayPermission->type;
        } elseif ($todayAttendance) {
            $todayStatus = $todayAttendance->check_out_time ? 'sudah_pulang' : 'sudah_masuk';
        }

        // Missing journals (last 30 days without journal)
        $missingJournals = [];
        $startDate = Carbon::now()->subDays(30);
        for ($d = $startDate->copy(); $d->lt(Carbon::today()); $d->addDay()) {
            $dateStr = $d->toDateString();
            $hasJournal = Journal::where('user_id', $user->id)->where('date', $dateStr)->exists();
            $hasPermission = PermissionPkl::where('user_id', $user->id)->where('date', $dateStr)->exists();
            $hasAttendance = Attendance::where('user_id', $user->id)->where('date', $dateStr)->exists();

            if (!$hasJournal && !$hasPermission && $hasAttendance) {
                $missingJournals[] = $d->format('d M');
            }
        }

        // Random quote
        $quote = MotivationalQuote::active()->inRandomOrder()->first();

        return response()->json([
            'success' => true,
            'data' => [
                'total_jp' => $totalJp,
                'total_hadir' => $totalHadir,
                'total_jurnal' => $totalJurnal,
                'total_sakit' => $totalSakit,
                'total_ijin' => $totalIjin,
                'total_points' => $totalPoints,
                'today_status' => $todayStatus,
                'today_attendance' => $todayAttendance,
                'has_journal_today' => (bool) $todayJournal,
                'missing_journals' => array_slice($missingJournals, 0, 10),
                'quote' => $quote ? ['text' => $quote->quote, 'author' => $quote->author] : null,
            ],
        ]);
    }

    public function admin(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'total_siswa' => User::siswa()->active()->count(),
                'total_guru' => User::guru()->active()->count(),
                'total_perusahaan' => \App\Models\Company::where('is_active', true)->count(),
                'today_hadir' => Attendance::where('date', Carbon::today())->whereNotNull('check_in_time')->count(),
                'today_sakit' => PermissionPkl::where('date', Carbon::today())->where('type', 'sakit')->count(),
                'today_ijin' => PermissionPkl::where('date', Carbon::today())->where('type', 'ijin')->count(),
                'today_jurnal' => Journal::where('date', Carbon::today())->count(),
            ],
        ]);
    }

    /**
     * Teacher monitoring: ranking guru by journal verification activity
     */
    public function teacherMonitoring(Request $request): JsonResponse
    {
        $month = (int) $request->input('month', Carbon::now()->month);
        $year = (int) $request->input('year', Carbon::now()->year);
        $daysInMonth = Carbon::create($year, $month)->daysInMonth;

        // Count weekdays in the month (for expected journal count)
        $workdays = 0;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $date = Carbon::create($year, $month, $d);
            if (!$date->isWeekend()) $workdays++;
        }

        $gurus = User::guru()->active()->with('siswaBimbingan')->orderBy('name')->get();

        $rankings = [];

        foreach ($gurus as $guru) {
            $studentIds = $guru->siswaBimbingan->pluck('id')->toArray();
            $totalSiswa = count($studentIds);

            if ($totalSiswa === 0) {
                $rankings[] = [
                    'guru_id' => $guru->id,
                    'guru_name' => $guru->name,
                    'total_siswa' => 0,
                    'jurnal_pending' => 0,
                    'jurnal_verified' => 0,
                    'siswa_aktif' => 0,
                    'expected_journals' => 0,
                    'actual_journals' => 0,
                    'persen_keaktifan' => 0,
                ];
                continue;
            }

            // Journals this month for this guru's students
            $journals = Journal::whereIn('user_id', $studentIds)
                ->whereMonth('date', $month)->whereYear('date', $year)->get();

            $jurnalPending = $journals->filter(fn($j) => !$j->reviewed_guru)->count();
            $jurnalVerified = $journals->filter(fn($j) => $j->reviewed_guru)->count();

            // Students who created at least 1 journal this month
            $siswaAktif = $journals->pluck('user_id')->unique()->count();

            // Expected = students * workdays, actual = total journals created
            $expectedJournals = $totalSiswa * $workdays;
            $actualJournals = $journals->count();
            $persenKeaktifan = $expectedJournals > 0
                ? round(($actualJournals / $expectedJournals) * 100, 1)
                : 0;

            $rankings[] = [
                'guru_id' => $guru->id,
                'guru_name' => $guru->name,
                'total_siswa' => $totalSiswa,
                'jurnal_pending' => $jurnalPending,
                'jurnal_verified' => $jurnalVerified,
                'siswa_aktif' => $siswaAktif,
                'expected_journals' => $expectedJournals,
                'actual_journals' => $actualJournals,
                'persen_keaktifan' => $persenKeaktifan,
            ];
        }

        // Sort by persen_keaktifan descending
        usort($rankings, fn($a, $b) => $b['persen_keaktifan'] <=> $a['persen_keaktifan']);

        // Add rank
        foreach ($rankings as $i => &$r) {
            $r['rank'] = $i + 1;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'month' => $month,
                'year' => $year,
                'workdays' => $workdays,
                'rankings' => $rankings,
            ],
        ]);
    }
}
