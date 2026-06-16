<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PermissionPkl;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PermissionPklController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'date' => 'required|date',
            'type' => 'required|in:sakit,ijin',
            'keterangan' => 'nullable|string|max:500',
        ]);

        $user = $request->user();
        $student = User::findOrFail($request->user_id);

        if ($user->isGuru() && $student->guru_pembimbing_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Bukan siswa bimbingan Anda.'], 403);
        }

        $existing = PermissionPkl::where('user_id', $request->user_id)->where('date', $request->date)->first();
        if ($existing) {
            return response()->json(['success' => false, 'message' => 'Sudah ada ijin pada tanggal tersebut.'], 422);
        }

        $permission = PermissionPkl::create([
            'user_id' => $request->user_id,
            'input_by' => $user->id,
            'date' => $request->date,
            'type' => $request->type,
            'keterangan' => $request->keterangan,
        ]);

        return response()->json(['success' => true, 'message' => 'Ijin berhasil dicatat.', 'data' => $permission]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = PermissionPkl::with(['user:id,name', 'inputtedBy:id,name']);

        if ($user->isSiswa()) $query->where('user_id', $user->id);
        elseif ($user->isGuru()) $query->whereIn('user_id', $user->siswaBimbingan()->pluck('id'));
        elseif ($user->isPerusahaan()) $query->whereIn('user_id', User::where('company_id', $user->company_id)->pluck('id'));

        if ($request->filled('month')) $query->whereMonth('date', $request->month);
        if ($request->filled('year')) $query->whereYear('date', $request->year);

        return response()->json(['success' => true, 'data' => $query->orderBy('date', 'desc')->paginate(30)]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $permission = PermissionPkl::findOrFail($id);
        $permission->delete();
        return response()->json(['success' => true, 'message' => 'Data berhasil dihapus.']);
    }
}
