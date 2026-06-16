<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\BeforeSheet;

class StudentsImport implements ToModel, WithHeadingRow, WithValidation, SkipsOnFailure
{
    use SkipsFailures;

    private $successCount = 0;
    private $failedRows = [];

    /**
    * Normalize row keys to handle invisible characters, BOM, extra spaces
    */
    private function normalizeRow(array $row): array
    {
        $normalized = [];
        foreach ($row as $key => $value) {
            // Remove BOM, invisible chars, trim, lowercase
            $cleanKey = preg_replace('/[\x00-\x1F\x7F\xEF\xBB\xBF]/u', '', $key);
            $cleanKey = strtolower(trim($cleanKey));
            $cleanKey = preg_replace('/\s+/', '_', $cleanKey);
            $normalized[$cleanKey] = is_string($value) ? trim($value) : $value;
        }
        return $normalized;
    }

    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        $row = $this->normalizeRow($row);

        $name     = $row['nama'] ?? '';
        $username = $row['username'] ?? '';
        $nisn     = $row['nisn'] ?? '';

        // Skip completely empty rows
        if (empty($name) && empty($username) && empty($nisn)) {
            return null;
        }

        $classId   = isset($row['class_id']) && $row['class_id'] !== '' ? (int) $row['class_id'] : null;
        $companyId = isset($row['company_id']) && $row['company_id'] !== '' ? (int) $row['company_id'] : null;
        $guruId    = isset($row['guru_id']) && $row['guru_id'] !== '' ? (int) $row['guru_id'] : null;

        $this->successCount++;

        return new User([
            'name'     => $name,
            'username' => $username,
            'nis_nip'  => (string) $nisn,
            'role'     => 'siswa',
            'password' => Hash::make((string) $nisn),
            'class_id' => $classId,
            'company_id' => $companyId,
            'guru_pembimbing_id' => $guruId,
        ]);
    }

    /**
    * Also normalize keys before validation runs
    */
    public function prepareForValidation($data, $index)
    {
        $normalized = [];
        foreach ($data as $key => $value) {
            $cleanKey = preg_replace('/[\x00-\x1F\x7F\xEF\xBB\xBF]/u', '', $key);
            $cleanKey = strtolower(trim($cleanKey));
            $cleanKey = preg_replace('/\s+/', '_', $cleanKey);
            $normalized[$cleanKey] = is_string($value) ? trim($value) : $value;
        }
        return $normalized;
    }

    public function rules(): array
    {
        return [
            'nama' => 'required',
            'username' => 'required|unique:users,username',
            'nisn' => 'required|unique:users,nis_nip',
        ];
    }

    public function customValidationMessages()
    {
        return [
            'nama.required' => 'Kolom nama wajib diisi',
            'username.required' => 'Kolom username wajib diisi',
            'username.unique' => 'Username :input sudah terdaftar',
            'nisn.required' => 'Kolom NISN wajib diisi',
            'nisn.unique' => 'NISN :input sudah terdaftar',
        ];
    }

    public function getSuccessCount(): int
    {
        return $this->successCount;
    }
}
