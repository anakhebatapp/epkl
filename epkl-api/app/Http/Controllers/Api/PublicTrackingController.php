<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Models\Journal;
use App\Models\Attendance;
use App\Models\PermissionPkl;
use Carbon\Carbon;

class PublicTrackingController extends Controller
{
    public function track(Request $request): JsonResponse
    {
        $request->validate([
            'query' => 'required|string|min:3',
            'month' => 'nullable|integer|between:1,12',
            'year' => 'nullable|integer',
        ]);

        $query = $request->input('query');
        $month = $request->input('month', Carbon::now()->month);
        $year = $request->input('year', Carbon::now()->year);

        $student = User::siswa()
            ->where(function ($q) use ($query) {
                $q->where('nis_nip', $query)
                  ->orWhere('name', 'like', '%' . $query . '%');
            })
            ->with(['kelas', 'company', 'guruPembimbing'])
            ->first();

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Data siswa tidak ditemukan. Periksa kembali NIS atau Nama siswa.',
            ], 404);
        }

        $attendances = Attendance::where('user_id', $student->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->get();

        $permissions = PermissionPkl::where('user_id', $student->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->get();

        $journals = Journal::where('user_id', $student->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->get();

        $hadir = $attendances->count();
        $sakit = $permissions->where('type', 'sakit')->count();
        $izin = $permissions->where('type', 'ijin')->count();
        // Calculate alpa (very simple proxy)
        $daysPassed = ($month == Carbon::now()->month && $year == Carbon::now()->year) 
            ? Carbon::now()->day 
            : Carbon::create($year, $month)->daysInMonth;
        
        // Subtract weekends
        $workingDays = 0;
        for ($i = 1; $i <= $daysPassed; $i++) {
            $dt = Carbon::create($year, $month, $i);
            if (!$dt->isWeekend()) {
                $workingDays++;
            }
        }
        $alpa = max(0, $workingDays - ($hadir + $sakit + $izin));

        // Merge attendances and permissions for display
        $attendanceList = [];
        foreach ($attendances as $a) {
            $attendanceList[] = [
                'date' => $a->date->format('Y-m-d'),
                'status' => 'hadir',
                'check_in' => $a->check_in_time,
                'check_out' => $a->check_out_time,
                'photo' => $a->check_in_photo, // Return raw path
            ];
        }
        foreach ($permissions as $p) {
            $attendanceList[] = [
                'date' => $p->date->format('Y-m-d'),
                'status' => $p->type, // 'sakit' or 'ijin'
                'check_in' => null,
                'check_out' => null,
                'photo' => null,
            ];
        }
        usort($attendanceList, function ($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });

        return response()->json([
            'success' => true,
            'data' => [
                'student' => [
                    'name' => $student->name,
                    'nis' => $student->nis_nip,
                    'class' => $student->kelas?->name ?? '-',
                    'company' => $student->company?->name ?? 'Belum ada tempat PKL',
                    'guru' => $student->guruPembimbing?->name ?? '-',
                ],
                'summary' => [
                    'hadir' => $hadir,
                    'sakit' => $sakit,
                    'izin' => $izin,
                    'alpa' => $alpa,
                    'journals_count' => $journals->count(),
                ],
                'attendances' => $attendanceList,
                'journals' => $journals->map(function ($j) {
                    return [
                        'date' => $j->date->format('Y-m-d'),
                        'kegiatan' => $j->kegiatan,
                        'reviewed' => $j->reviewed_guru || $j->reviewed_perusahaan,
                        'photos' => $j->photos ? $j->photos : [], // Return raw array of paths
                    ];
                })->sortByDesc('date')->values(),
            ]
        ]);
    }
}
