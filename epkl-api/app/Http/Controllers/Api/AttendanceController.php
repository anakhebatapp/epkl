<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\CompanyLocation;
use App\Models\PermissionPkl;
use App\Models\AppSetting;
use App\Models\ActivityPoint;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;
use App\Exports\AttendanceMonthlyExport;
use Maatwebsite\Excel\Facades\Excel;

class AttendanceController extends Controller
{
    /**
     * One-tap attendance (check-in or check-out automatically)
     */
    public function checkIn(Request $request): JsonResponse
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'photo' => 'required|image|max:5120', // max 5MB
        ]);

        $user = $request->user();

        if (!$user->isSiswa()) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya siswa yang dapat melakukan presensi.',
            ], 403);
        }

        // Validate GPS location against company locations
        if (!$user->is_demo) {
            $isValid = $this->validateLocation(
                $user->company_id,
                $request->latitude,
                $request->longitude
            );

            if (!$isValid) {
                return response()->json([
                    'success' => false,
                    'message' => 'Lokasi Anda tidak berada dalam radius perusahaan PKL. Pastikan GPS aktif dan Anda berada di lokasi PKL.',
                ], 422);
            }
        }

        // Compress and store photo
        $photoPath = $this->storeCompressedPhoto($request->file('photo'), $user->id);

        $today = Carbon::today()->toDateString();
        $now = Carbon::now()->format('H:i:s');
        $toleranceMinutes = (int) AppSetting::getValue('attendance_tolerance_minutes', 60);

        // Check existing attendance
        $attendance = Attendance::where('user_id', $user->id)
            ->where('date', $today)
            ->first();

        if (!$attendance) {
            // First scan of the day → CHECK IN
            $attendance = Attendance::create([
                'user_id' => $user->id,
                'date' => $today,
                'check_in_time' => $now,
                'check_in_lat' => $request->latitude,
                'check_in_lng' => $request->longitude,
                'check_in_photo' => $photoPath,
                'jp_earned' => 0,
            ]);

            // Add activity points for attendance
            ActivityPoint::create([
                'user_id' => $user->id,
                'type' => 'presensi',
                'points' => 10,
                'date' => $today,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Presensi MASUK berhasil dicatat!',
                'data' => [
                    'type' => 'check_in',
                    'time' => $now,
                    'attendance' => $attendance,
                    'wa_group_link' => $user->wa_group_link,
                    'photo_url' => Storage::url($photoPath),
                ],
            ]);
        }

        // Check tolerance: if within tolerance of check_in, ignore (keep first)
        $checkInTime = Carbon::parse($attendance->check_in_time);
        $minutesSinceCheckIn = abs(Carbon::now()->diffInMinutes($checkInTime));

        if ($minutesSinceCheckIn < $toleranceMinutes) {
            return response()->json([
                'success' => true,
                'message' => "Presensi masuk sudah tercatat pada {$attendance->check_in_time}. Presensi pulang bisa dilakukan setelah {$toleranceMinutes} menit.",
                'data' => [
                    'type' => 'duplicate_checkin',
                    'attendance' => $attendance,
                ],
            ]);
        }

        // After tolerance → CHECK OUT (update, keep last)
        $attendance->update([
            'check_out_time' => $now,
            'check_out_lat' => $request->latitude,
            'check_out_lng' => $request->longitude,
            'check_out_photo' => $photoPath,
        ]);

        // Recalculate JP
        $attendance->jp_earned = $attendance->calculateJp();
        $attendance->save();

        return response()->json([
            'success' => true,
            'message' => "Presensi PULANG berhasil! JP hari ini: {$attendance->jp_earned}",
            'data' => [
                'type' => 'check_out',
                'time' => $now,
                'jp_earned' => $attendance->jp_earned,
                'attendance' => $attendance,
                'wa_group_link' => $user->wa_group_link,
                'photo_url' => Storage::url($photoPath),
            ],
        ]);
    }

    /**
     * List attendances with filters
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Attendance::with(['user:id,name,nis_nip,class_id,company_id', 'user.kelas:id,name']);

        // Role-based filtering
        if ($user->isSiswa()) {
            $query->where('user_id', $user->id);
        } elseif ($user->isGuru()) {
            $studentIds = $user->siswaBimbingan()->pluck('id');
            $query->whereIn('user_id', $studentIds);
        } elseif ($user->isPerusahaan()) {
            $studentIds = \App\Models\User::where('company_id', $user->company_id)->pluck('id');
            $query->whereIn('user_id', $studentIds);
        }
        // Admin sees all

        // Filters
        if ($request->filled('month')) {
            $query->whereMonth('date', $request->month);
        }
        if ($request->filled('year')) {
            $query->whereYear('date', $request->year);
        }
        if ($request->filled('user_id') && ($user->isAdmin() || $user->isGuru())) {
            $query->where('user_id', $request->user_id);
        }

        $attendances = $query->orderBy('date', 'desc')->paginate(31);

        return response()->json([
            'success' => true,
            'data' => $attendances,
        ]);
    }

    /**
     * Monthly grid view for attendance monitoring
     */
    public function monthlyGrid(Request $request): JsonResponse
    {
        $user = $request->user();
        $month = $request->input('month', Carbon::now()->month);
        $year = $request->input('year', Carbon::now()->year);
        $daysInMonth = Carbon::create($year, $month)->daysInMonth;

        // Get student IDs based on role
        $studentQuery = \App\Models\User::siswa()->active();

        if ($user->isGuru()) {
            $studentQuery->where('guru_pembimbing_id', $user->id);
        } elseif ($user->isPerusahaan()) {
            $studentQuery->where('company_id', $user->company_id);
        } elseif ($user->isSiswa()) {
            $studentQuery->where('id', $user->id);
        }

        // Apply filters
        if ($request->filled('class_id')) {
            $studentQuery->where('class_id', $request->class_id);
        }
        if ($request->filled('jurusan')) {
            $studentQuery->where('jurusan', $request->jurusan);
        }
        if ($request->filled('company_id') && !$user->isPerusahaan()) {
            $studentQuery->where('company_id', $request->company_id);
        }
        if ($request->filled('guru_id') && $user->isAdmin()) {
            $studentQuery->where('guru_pembimbing_id', $request->guru_id);
        }
        if ($request->filled('search')) {
            $studentQuery->where('name', 'like', "%{$request->search}%");
        }

        $studentsPaginated = $studentQuery->orderBy('name')->with('kelas:id,name')->paginate(20);
        $students = $studentsPaginated->items();
        $studentIds = collect($students)->pluck('id');

        // Get attendances for the month
        $attendances = Attendance::whereIn('user_id', $studentIds)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->get()
            ->groupBy('user_id');

        // Get permissions for the month
        $permissions = PermissionPkl::whereIn('user_id', $studentIds)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->get()
            ->groupBy('user_id');

        // Build grid data
        $grid = [];
        foreach ($students as $student) {
            $row = [
                'student' => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'nis' => $student->nis_nip,
                    'class' => $student->kelas?->name,
                ],
                'days' => [],
                'total_jp' => 0,
                'total_hadir' => 0,
                'total_sakit' => 0,
                'total_ijin' => 0,
                'total_tpp' => 0,
            ];

            $userAttendances = $attendances->get($student->id, collect());
            $userPermissions = $permissions->get($student->id, collect());

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $date = Carbon::create($year, $month, $day)->toDateString();
                $att = $userAttendances->first(fn($a) => $a->date->toDateString() === $date);
                $perm = $userPermissions->first(fn($p) => $p->date->toDateString() === $date);

                if ($perm) {
                    $status = $perm->type === 'sakit' ? 'S' : 'I';
                    $row['total_' . ($perm->type === 'sakit' ? 'sakit' : 'ijin')]++;
                } elseif ($att) {
                    if ($att->check_in_time && $att->check_out_time) {
                        $status = 'H';
                        $row['total_hadir']++;
                        $row['total_jp'] += $att->jp_earned;
                    } elseif ($att->check_in_time) {
                        $status = 'TPP';
                        $row['total_tpp']++;
                    } else {
                        $status = '-';
                    }
                } else {
                    $status = '-';
                }

                $row['days'][$day] = [
                    'status' => $status,
                    'jp' => $att?->jp_earned ?? 0,
                    'attendance_id' => $att?->id,
                    'permission_id' => $perm?->id,
                ];
            }

            $grid[] = $row;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'month' => $month,
                'year' => $year,
                'days_in_month' => $daysInMonth,
                'grid' => $grid,
                'current_page' => $studentsPaginated->currentPage(),
                'last_page' => $studentsPaginated->lastPage(),
                'total' => $studentsPaginated->total(),
                'per_page' => $studentsPaginated->perPage(),
            ],
        ]);
    }

    /**
     * Get attendance detail
     */
    public function show(int $id): JsonResponse
    {
        $attendance = Attendance::with(['user:id,name,nis_nip', 'manualEditor:id,name'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $attendance,
        ]);
    }

    /**
     * Manual edit attendance (guru/admin only)
     */
    public function manualEdit(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'check_in_time' => 'nullable|date_format:H:i',
            'check_out_time' => 'nullable|date_format:H:i',
        ]);

        $attendance = Attendance::findOrFail($id);
        $user = $request->user();

        // Guru can only edit their students
        if ($user->isGuru()) {
            $studentIds = $user->siswaBimbingan()->pluck('id')->toArray();
            if (!in_array($attendance->user_id, $studentIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda hanya bisa mengedit presensi siswa bimbingan.',
                ], 403);
            }
        }

        $attendance->update([
            'check_in_time' => $request->check_in_time ?? $attendance->check_in_time,
            'check_out_time' => $request->check_out_time ?? $attendance->check_out_time,
            'is_manual' => true,
            'manual_by' => $user->id,
            'manual_note' => $request->input('note', 'Edit manual oleh ' . $user->name),
        ]);

        $attendance->jp_earned = $attendance->calculateJp();
        $attendance->save();

        return response()->json([
            'success' => true,
            'message' => 'Presensi berhasil diperbarui.',
            'data' => $attendance,
        ]);
    }

    private function validateLocation(?int $companyId, float $lat, float $lng): bool
    {
        if (!$companyId) return false;

        $company = \App\Models\Company::find($companyId);
        if (!$company) return false;

        $radius = (float) AppSetting::getValue('gps_radius_meters', 100);

        $pairs = [
            [$company->latitude, $company->longitude],
            [$company->latitude_2, $company->longitude_2],
            [$company->latitude_3, $company->longitude_3],
            [$company->latitude_4, $company->longitude_4],
        ];

        foreach ($pairs as $pair) {
            $cLat = $pair[0];
            $cLng = $pair[1];
            if ($cLat !== null && $cLng !== null) {
                // Haversine formula
                $earthRadius = 6371000;
                $latFrom = deg2rad((float)$cLat);
                $lonFrom = deg2rad((float)$cLng);
                $latTo = deg2rad($lat);
                $lonTo = deg2rad($lng);

                $latDelta = $latTo - $latFrom;
                $lonDelta = $lonTo - $lonFrom;

                $a = sin($latDelta / 2) * sin($latDelta / 2) +
                    cos($latFrom) * cos($latTo) *
                    sin($lonDelta / 2) * sin($lonDelta / 2);
                $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
                $distance = $earthRadius * $c;

                if ($distance <= $radius) {
                    return true;
                }
            }
        }

        // Check fallback table if needed
        $locations = CompanyLocation::where('company_id', $companyId)->get();
        foreach ($locations as $location) {
            if ($location->isWithinRadius($lat, $lng)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Compress and store attendance photo
     */
    private function storeCompressedPhoto($file, int $userId): string
    {
        try {
            // Try compressed WebP using Intervention/Image
            $filename = "attendance/{$userId}/" . Carbon::now()->format('Y-m-d_His') . '.webp';
            $image = Image::read($file);
            $image->scale(width: 640);
            $encoded = $image->toWebp(75);
            Storage::disk('public')->put($filename, (string) $encoded);
            return $filename;
        } catch (\Throwable $e) {
            // Fallback: simpan file asli tanpa kompresi
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $filename = "attendance/{$userId}/" . Carbon::now()->format('Y-m-d_His') . '.' . $ext;
            Storage::disk('public')->put($filename, file_get_contents($file));
            return $filename;
        }
    }

    /**
     * Export monthly attendance recap as Excel
     */
    public function exportMonthly(Request $request)
    {
        $user = $request->user();
        $month = (int) $request->input('month', Carbon::now()->month);
        $year = (int) $request->input('year', Carbon::now()->year);
        $search = $request->input('search');
        $classId = $request->input('class_id');

        $monthNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $filename = "Rekap_Presensi_{$monthNames[$month]}_{$year}.xlsx";

        return Excel::download(
            new AttendanceMonthlyExport($user, $month, $year, $search, $classId),
            $filename
        );
    }
}
