<?php

namespace App\Exports;

use App\Models\Attendance;
use App\Models\PermissionPkl;
use App\Models\User;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class AttendanceMonthlyExport implements FromArray, WithStyles, WithTitle, ShouldAutoSize
{
    protected int $month;
    protected int $year;
    protected $user;
    protected ?string $search;
    protected ?string $classId;

    public function __construct($user, int $month, int $year, ?string $search = null, ?string $classId = null)
    {
        $this->user = $user;
        $this->month = $month;
        $this->year = $year;
        $this->search = $search;
        $this->classId = $classId;
    }

    public function title(): string
    {
        $monthNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        return "{$monthNames[$this->month]} {$this->year}";
    }

    public function array(): array
    {
        $daysInMonth = Carbon::create($this->year, $this->month)->daysInMonth;

        // Build student query
        $studentQuery = User::siswa()->active()->with('kelas:id,name')->orderBy('name');

        if ($this->user->isGuru()) {
            $studentQuery->where('guru_pembimbing_id', $this->user->id);
        } elseif ($this->user->isPerusahaan()) {
            $studentQuery->where('company_id', $this->user->company_id);
        }

        if ($this->classId) {
            $studentQuery->where('class_id', $this->classId);
        }
        if ($this->search) {
            $studentQuery->where('name', 'like', "%{$this->search}%");
        }

        $students = $studentQuery->get();
        $studentIds = $students->pluck('id');

        // Fetch data
        $attendances = Attendance::whereIn('user_id', $studentIds)
            ->whereMonth('date', $this->month)->whereYear('date', $this->year)
            ->get()->groupBy('user_id');

        $permissions = PermissionPkl::whereIn('user_id', $studentIds)
            ->whereMonth('date', $this->month)->whereYear('date', $this->year)
            ->get()->groupBy('user_id');

        // Build header rows
        $headerRow1 = ['No', 'Nama', 'Kelas'];
        $headerRow2 = ['', '', ''];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $headerRow1[] = "Tgl {$d}";
            $headerRow1[] = '';
            $headerRow1[] = '';
            $headerRow2[] = 'Masuk';
            $headerRow2[] = 'Pulang';
            $headerRow2[] = 'Ket';
        }
        $headerRow1[] = 'Total JP';
        $headerRow2[] = '';

        $rows = [$headerRow1, $headerRow2];

        // Build data rows
        $no = 1;
        foreach ($students as $student) {
            $row = [$no++, $student->name, $student->kelas?->name ?? '-'];
            $totalJp = 0;

            $userAtt = $attendances->get($student->id, collect());
            $userPerm = $permissions->get($student->id, collect());

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $date = Carbon::create($this->year, $this->month, $d)->toDateString();
                $att = $userAtt->first(fn($a) => $a->date->toDateString() === $date);
                $perm = $userPerm->first(fn($p) => $p->date->toDateString() === $date);

                if ($perm) {
                    $row[] = '-';
                    $row[] = '-';
                    $row[] = $perm->type === 'sakit' ? 'S' : 'I';
                } elseif ($att) {
                    $row[] = $att->check_in_time ? substr($att->check_in_time, 0, 5) : '-';
                    $row[] = $att->check_out_time ? substr($att->check_out_time, 0, 5) : '-';
                    if ($att->check_in_time && $att->check_out_time) {
                        $row[] = 'H';
                        $totalJp += $att->jp_earned;
                    } elseif ($att->check_in_time) {
                        $row[] = 'TPP';
                    } else {
                        $row[] = '-';
                    }
                } else {
                    $row[] = '-';
                    $row[] = '-';
                    $row[] = '-';
                }
            }

            $row[] = $totalJp;
            $rows[] = $row;
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $daysInMonth = Carbon::create($this->year, $this->month)->daysInMonth;
        $lastCol = 3 + ($daysInMonth * 3) + 1; // No + Nama + Kelas + (days*3) + TotalJP
        $lastRow = count($this->array());
        $lastColLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastCol);

        // Merge header cells for each day (3 sub-columns)
        for ($d = 0; $d < $daysInMonth; $d++) {
            $startCol = 4 + ($d * 3); // Column D onwards
            $endCol = $startCol + 2;
            $startLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startCol);
            $endLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($endCol);
            $sheet->mergeCells("{$startLetter}1:{$endLetter}1");
        }

        // Merge No, Nama, Kelas headers vertically
        $sheet->mergeCells('A1:A2');
        $sheet->mergeCells('B1:B2');
        $sheet->mergeCells('C1:C2');
        // Merge Total JP header
        $sheet->mergeCells("{$lastColLetter}1:{$lastColLetter}2");

        return [
            // Header row 1 style
            1 => [
                'font' => ['bold' => true, 'size' => 10],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
            // Header row 2 style  
            2 => [
                'font' => ['bold' => true, 'size' => 9],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9E2F3']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ],
        ];
    }
}
