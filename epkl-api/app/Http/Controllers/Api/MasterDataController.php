<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Company;
use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\StudentsImport;
use App\Imports\TeachersImport;
use App\Imports\CompaniesImport;
use App\Models\AppSetting;

class MasterDataController extends Controller
{
    // ==========================================
    // STUDENTS
    // ==========================================
    public function getStudents(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = User::siswa()->with(['kelas', 'company', 'guruPembimbing']);

        if ($user && $user->isGuru()) {
            $query->where('guru_pembimbing_id', $user->id);
        } elseif ($user && $user->isPerusahaan()) {
            $query->where('company_id', $user->company_id);
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%")
                  ->orWhere('nis_nip', 'like', "%{$request->search}%");
        }
        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }

        return response()->json([
            'success' => true,
            'data' => $query->orderBy('name')->paginate(20)
        ]);
    }

    public function storeStudent(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|unique:users',
            'nis_nip' => 'required|string|unique:users',
            'class_id' => 'required|exists:classes,id',
            'company_id' => 'nullable|exists:companies,id',
            'guru_pembimbing_id' => 'nullable|exists:users,id',
        ]);

        $student = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'nis_nip' => $request->nis_nip,
            'role' => 'siswa',
            'password' => Hash::make($request->nis_nip), // Default password is NIS
            'class_id' => $request->class_id,
            'company_id' => $request->company_id,
            'guru_pembimbing_id' => $request->guru_pembimbing_id,
        ]);

        return response()->json(['success' => true, 'message' => 'Siswa berhasil ditambahkan', 'data' => $student]);
    }

    public function updateStudent(Request $request, $id): JsonResponse
    {
        $student = User::siswa()->findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'username' => 'sometimes|string|unique:users,username,'.$id,
            'nis_nip' => 'sometimes|string|unique:users,nis_nip,'.$id,
            'class_id' => 'sometimes|exists:classes,id',
            'company_id' => 'nullable|exists:companies,id',
            'guru_pembimbing_id' => 'nullable|exists:users,id',
            'is_active' => 'sometimes|boolean',
        ]);

        $student->update($request->all());

        return response()->json(['success' => true, 'message' => 'Data siswa berhasil diubah', 'data' => $student]);
    }

    public function destroyUser($id): JsonResponse
    {
        $user = User::findOrFail($id);
        $user->delete();
        return response()->json(['success' => true, 'message' => 'Pengguna berhasil dihapus']);
    }

    public function importStudents(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|extensions:xlsx,csv,xls'
        ]);

        try {
            $import = new StudentsImport;
            Excel::import($import, $request->file('file'));

            $failures = $import->failures();
            $successCount = $import->getSuccessCount();

            if ($failures->isNotEmpty()) {
                $errorMessages = [];
                foreach ($failures as $failure) {
                    $errorMessages[] = "Baris {$failure->row()}: " . implode(', ', $failure->errors());
                }
                $msg = "Berhasil import {$successCount} siswa.";
                if (count($errorMessages) > 0) {
                    $msg .= " Gagal " . count($errorMessages) . " baris: " . implode(' | ', array_slice($errorMessages, 0, 5));
                }
                return response()->json(['success' => true, 'message' => $msg]);
            }

            return response()->json(['success' => true, 'message' => "Data siswa berhasil diimport ({$successCount} siswa)"]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal mengimport data: ' . $e->getMessage()], 500);
        }
    }

    // ==========================================
    // TEACHERS
    // ==========================================
    public function getTeachers(Request $request): JsonResponse
    {
        $query = User::guru();
        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }
        return response()->json([
            'success' => true,
            'data' => $query->orderBy('name')->paginate(20)
        ]);
    }

    public function storeTeacher(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|unique:users',
            'nis_nip' => 'required|string|unique:users', // NIP
        ]);

        $teacher = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'nis_nip' => $request->nis_nip,
            'role' => 'guru',
            'password' => Hash::make($request->nis_nip),
        ]);

        return response()->json(['success' => true, 'message' => 'Guru berhasil ditambahkan', 'data' => $teacher]);
    }

    public function updateTeacher(Request $request, $id): JsonResponse
    {
        $teacher = User::guru()->findOrFail($id);
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'username' => 'sometimes|string|unique:users,username,'.$id,
            'nis_nip' => 'sometimes|string|unique:users,nis_nip,'.$id,
        ]);
        $teacher->update($request->all());
        return response()->json(['success' => true, 'message' => 'Data guru berhasil diubah']);
    }

    public function importTeachers(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|extensions:xlsx,csv,xls'
        ]);

        try {
            Excel::import(new TeachersImport, $request->file('file'));
            return response()->json(['success' => true, 'message' => 'Data guru berhasil diimport']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal mengimport data: ' . $e->getMessage()], 500);
        }
    }

    // ==========================================
    // COMPANIES
    // ==========================================
    public function getCompanies(Request $request): JsonResponse
    {
        $query = Company::query();
        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        // Append the industry user username to each company
        $paginated = $query->orderBy('name')->paginate(20);
        $companyIds = $paginated->pluck('id');
        $industryUsers = User::where('role', 'perusahaan')
            ->whereIn('company_id', $companyIds)
            ->get()
            ->keyBy('company_id');

        $paginated->getCollection()->transform(function ($company) use ($industryUsers) {
            $company->industry_username = $industryUsers[$company->id]->username ?? null;
            return $company;
        });

        return response()->json([
            'success' => true,
            'data' => $paginated
        ]);
    }

    public function storeCompany(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string',
            'owner_name' => 'nullable|string|max:255',
            'username' => 'nullable|string|unique:users,username',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'latitude_2' => 'nullable|numeric',
            'longitude_2' => 'nullable|numeric',
            'latitude_3' => 'nullable|numeric',
            'longitude_3' => 'nullable|numeric',
            'latitude_4' => 'nullable|numeric',
            'longitude_4' => 'nullable|numeric',
        ]);

        $companyData = [
            'name' => $request->name,
            'alamat' => $request->address,
            'bidang_usaha' => $request->description,
            'owner_name' => $request->owner_name,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'latitude_2' => $request->latitude_2,
            'longitude_2' => $request->longitude_2,
            'latitude_3' => $request->latitude_3,
            'longitude_3' => $request->longitude_3,
            'latitude_4' => $request->latitude_4,
            'longitude_4' => $request->longitude_4,
        ];

        // Save username & password to companies table too
        if ($request->filled('username')) {
            $companyData['username'] = $request->username;
            $companyData['password'] = Hash::make($request->username);
        }

        $company = Company::create($companyData);

        // Create industry user account if username is provided
        if ($request->filled('username')) {
            User::create([
                'name' => $company->name,
                'username' => $request->username,
                'nis_nip' => 'DUDI-' . $company->id,
                'role' => 'perusahaan',
                'password' => Hash::make($request->username),
                'company_id' => $company->id,
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Perusahaan berhasil ditambahkan', 'data' => $company]);
    }

    public function updateCompany(Request $request, $id): JsonResponse
    {
        $company = Company::findOrFail($id);

        // Find existing industry user to allow unique check excluding self
        $existingUser = User::where('company_id', $company->id)->where('role', 'perusahaan')->first();
        $usernameRule = 'nullable|string|unique:users,username';
        if ($existingUser) {
            $usernameRule = 'nullable|string|unique:users,username,' . $existingUser->id;
        }

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'address' => 'sometimes|string',
            'owner_name' => 'nullable|string|max:255',
            'username' => $usernameRule,
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'latitude_2' => 'nullable|numeric',
            'longitude_2' => 'nullable|numeric',
            'latitude_3' => 'nullable|numeric',
            'longitude_3' => 'nullable|numeric',
            'latitude_4' => 'nullable|numeric',
            'longitude_4' => 'nullable|numeric',
        ]);
        $updateData = [
            'name' => $request->name,
            'alamat' => $request->address,
            'bidang_usaha' => $request->description,
            'owner_name' => $request->owner_name,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'latitude_2' => $request->latitude_2,
            'longitude_2' => $request->longitude_2,
            'latitude_3' => $request->latitude_3,
            'longitude_3' => $request->longitude_3,
            'latitude_4' => $request->latitude_4,
            'longitude_4' => $request->longitude_4,
        ];

        // Update username & password in companies table too
        if ($request->filled('username')) {
            $updateData['username'] = $request->username;
            $updateData['password'] = Hash::make($request->username);
        }

        $company->update($updateData);

        // Create or update industry user account if username is provided
        if ($request->filled('username')) {
            if ($existingUser) {
                $existingUser->update(['username' => $request->username, 'name' => $company->name]);
            } else {
                User::create([
                    'name' => $company->name,
                    'username' => $request->username,
                    'nis_nip' => 'DUDI-' . $company->id,
                    'role' => 'perusahaan',
                    'password' => Hash::make($request->username),
                    'company_id' => $company->id,
                ]);
            }
        }

        return response()->json(['success' => true, 'message' => 'Perusahaan berhasil diubah']);
    }

    public function destroyCompany($id): JsonResponse
    {
        $company = Company::findOrFail($id);
        $company->delete();
        return response()->json(['success' => true, 'message' => 'Perusahaan berhasil dihapus']);
    }

    public function importCompanies(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|extensions:xlsx,csv,xls'
        ]);

        try {
            Excel::import(new CompaniesImport, $request->file('file'));
            return response()->json(['success' => true, 'message' => 'Data perusahaan berhasil diimport']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal mengimport data: ' . $e->getMessage()], 500);
        }
    }

    // ==========================================
    // CLASSES
    // ==========================================
    public function getClasses(Request $request): JsonResponse
    {
        $query = SchoolClass::query();
        if ($request->filled('search')) {
            $query->where('name', 'like', "%{$request->search}%");
        }
        // Return without pagination for dropdowns
        if ($request->query('all') === 'true') {
            return response()->json(['success' => true, 'data' => $query->orderBy('name')->get()]);
        }
        return response()->json([
            'success' => true,
            'data' => $query->orderBy('name')->paginate(20)
        ]);
    }

    public function storeClass(Request $request): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:255']);
        $class = SchoolClass::create($request->only('name'));
        return response()->json(['success' => true, 'message' => 'Kelas berhasil ditambahkan', 'data' => $class]);
    }

    public function updateClass(Request $request, $id): JsonResponse
    {
        $class = SchoolClass::findOrFail($id);
        $request->validate(['name' => 'required|string|max:255']);
        $class->update($request->only('name'));
        return response()->json(['success' => true, 'message' => 'Kelas berhasil diubah']);
    }

    public function destroyClass($id): JsonResponse
    {
        $class = SchoolClass::findOrFail($id);
        $class->delete();
        return response()->json(['success' => true, 'message' => 'Kelas berhasil dihapus']);
    }

    // ==========================================
    // OPTIONS (for dropdowns in mobile app)
    // ==========================================
    public function getCompanyOptions(): JsonResponse
    {
        $companies = Company::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        return response()->json(['success' => true, 'data' => $companies]);
    }

    public function getGuruOptions(): JsonResponse
    {
        $gurus = User::guru()->active()->orderBy('name')->get(['id', 'name']);
        return response()->json(['success' => true, 'data' => $gurus]);
    }

    // ==========================================
    // SETTINGS
    // ==========================================
    public function getSettings(): JsonResponse
    {
        $settings = AppSetting::all()->pluck('value', 'key');
        
        // Return default values if not set
        return response()->json([
            'success' => true,
            'data' => [
                'jp_divisor' => $settings['jp_divisor'] ?? env('JP_DIVISOR', 30),
            ]
        ]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $request->validate([
            'jp_divisor' => 'required|numeric|min:1',
        ]);

        AppSetting::setValue('jp_divisor', $request->jp_divisor);

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan berhasil diperbarui'
        ]);
    }
}
