<?php

namespace App\Imports;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Row;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class CompaniesImport implements OnEachRow, WithHeadingRow, WithValidation
{
    public function onRow(Row $row)
    {
        $data = $row->toArray();

        // Helper to parse "lat, lng" string
        $parseGps = function($str) {
            if (!$str) return ['lat' => null, 'lng' => null];
            $parts = explode(',', $str);
            if (count($parts) === 2 && is_numeric(trim($parts[0])) && is_numeric(trim($parts[1]))) {
                return ['lat' => trim($parts[0]), 'lng' => trim($parts[1])];
            }
            return ['lat' => null, 'lng' => null];
        };

        $g1 = $parseGps($data['gps1'] ?? null);
        $g2 = $parseGps($data['gps2'] ?? null);
        $g3 = $parseGps($data['gps3'] ?? null);
        $g4 = $parseGps($data['gps4'] ?? null);

        $company = Company::create([
            'name'       => $data['nama'],
            'address'    => $data['alamat'] ?? '',
            'owner_name' => $data['pemilik'] ?? null,
            'latitude'   => $g1['lat'], 'longitude'   => $g1['lng'],
            'latitude_2' => $g2['lat'], 'longitude_2' => $g2['lng'],
            'latitude_3' => $g3['lat'], 'longitude_3' => $g3['lng'],
            'latitude_4' => $g4['lat'], 'longitude_4' => $g4['lng'],
        ]);

        if (!empty($data['username'])) {
            User::create([
                'name'       => $company->name,
                'username'   => $data['username'],
                'nis_nip'    => 'DUDI-' . $company->id,
                'role'       => 'perusahaan',
                'password'   => Hash::make($data['username']),
                'company_id' => $company->id,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'nama' => 'required',
            'alamat' => 'required',
        ];
    }
}
