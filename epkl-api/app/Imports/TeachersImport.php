<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class TeachersImport implements ToModel, WithHeadingRow, WithValidation
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        // Expected headers: nama, username, nip
        return new User([
            'name'     => $row['nama'],
            'username' => $row['username'],
            'nis_nip'  => $row['nip'],
            'role'     => 'guru',
            'password' => Hash::make($row['nip']), // default password is NIP
        ]);
    }

    public function rules(): array
    {
        return [
            'nama' => 'required',
            'username' => 'required|unique:users,username',
            'nip' => 'required|unique:users,nis_nip',
        ];
    }
}
