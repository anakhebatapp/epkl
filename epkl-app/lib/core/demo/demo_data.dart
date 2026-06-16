/// Hardcoded demo data for Google Play reviewer access.
/// When the API is unreachable (e.g. blocked by security firewalls),
/// the app uses this data so reviewers can explore all features.
class DemoData {
  // Demo credentials
  static const String demoUsername = 'reviewer';
  static const String demoPassword = 'reviewer123';

  static Map<String, dynamic> get demoUser => {
    'id': 9999,
    'name': 'Demo Reviewer',
    'username': demoUsername,
    'nis_nip': '0012345678',
    'role': 'siswa',
    'jurusan': 'Teknik Komputer & Jaringan',
    'wa_group_link': null,
    'is_demo': true,
    'is_active': true,
    'company': {
      'id': 1,
      'name': 'PT Demo Indonesia',
      'address': 'Jl. Merdeka No. 1, Jakarta',
      'owner_name': 'Budi Santoso',
      'latitude': '-7.4300',
      'longitude': '109.2400',
      'latitude_2': null,
      'longitude_2': null,
      'latitude_3': null,
      'longitude_3': null,
      'latitude_4': null,
      'longitude_4': null,
    },
    'guru_pembimbing': {
      'id': 100,
      'name': 'Drs. Ahmad Sudrajat, M.Pd',
    },
    'pembimbing_industri': 'Ir. Siti Nurhaliza',
    'avatar': null,
  };

  static Map<String, dynamic> get dashboardStats => {
    'today_status': 'sudah_masuk',
    'has_journal_today': false,
    'total_jp': 234,
    'total_hadir': 45,
    'total_jurnal': 38,
    'total_points': 180,
    'quote': {
      'text': 'Pendidikan adalah senjata paling ampuh yang bisa kamu gunakan untuk mengubah dunia.',
      'author': 'Nelson Mandela',
    },
  };

  static List<Map<String, dynamic>> get attendanceHistory {
    final now = DateTime.now();
    final List<Map<String, dynamic>> list = [];

    for (int i = 0; i < 20; i++) {
      final date = now.subtract(Duration(days: i));
      // Skip weekends
      if (date.weekday == DateTime.saturday || date.weekday == DateTime.sunday) continue;

      final dateStr = '${date.year}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}';

      if (i == 0) {
        // Today: only check-in
        list.add({
          'id': 1000 + i,
          'user_id': 9999,
          'date': dateStr,
          'check_in_time': '07:15:00',
          'check_out_time': null,
          'check_in_lat': '-7.4300',
          'check_in_lng': '109.2400',
          'check_out_lat': null,
          'check_out_lng': null,
          'check_in_photo': null,
          'check_out_photo': null,
          'is_manual': false,
          'manual_by': null,
          'manual_note': null,
          'jp_earned': 0,
          'user': {'id': 9999, 'name': 'Demo Reviewer', 'nis_nip': '0012345678'},
        });
      } else {
        // Past days: full attendance
        final checkInMinute = (7 + (i % 3)).toString().padLeft(2, '0');
        final checkOutHour = (15 + (i % 2)).toString().padLeft(2, '0');
        list.add({
          'id': 1000 + i,
          'user_id': 9999,
          'date': dateStr,
          'check_in_time': '07:$checkInMinute:00',
          'check_out_time': '$checkOutHour:30:00',
          'check_in_lat': '-7.4300',
          'check_in_lng': '109.2400',
          'check_out_lat': '-7.4300',
          'check_out_lng': '109.2400',
          'check_in_photo': null,
          'check_out_photo': null,
          'is_manual': i == 3,
          'manual_by': i == 3 ? 100 : null,
          'manual_note': i == 3 ? 'Edit manual oleh Drs. Ahmad Sudrajat' : null,
          'jp_earned': 8 + (i % 3),
          'user': {'id': 9999, 'name': 'Demo Reviewer', 'nis_nip': '0012345678'},
        });
      }
    }
    return list;
  }

  static List<Map<String, dynamic>> get journalList {
    final now = DateTime.now();
    final List<Map<String, dynamic>> list = [];

    final activities = [
      {'kegiatan': 'Instalasi Jaringan LAN', 'deskripsi': 'Melakukan instalasi kabel jaringan LAN di ruang kantor lantai 2. Memasang konektor RJ-45 dan melakukan crimping kabel UTP Cat 6.'},
      {'kegiatan': 'Konfigurasi Router MikroTik', 'deskripsi': 'Mengkonfigurasi router MikroTik untuk koneksi internet kantor, setting DHCP server, firewall rules, dan bandwidth management.'},
      {'kegiatan': 'Troubleshooting Printer', 'deskripsi': 'Memperbaiki printer Canon yang mengalami paper jam dan melakukan pembersihan head printer serta test print.'},
      {'kegiatan': 'Maintenance Server', 'deskripsi': 'Melakukan maintenance rutin server, update software, backup database, dan pengecekan kapasitas storage.'},
      {'kegiatan': 'Perakitan Komputer', 'deskripsi': 'Merakit 3 unit komputer baru untuk ruang lab. Instalasi hardware, OS Windows 11, dan software pendukung.'},
      {'kegiatan': 'Setting CCTV', 'deskripsi': 'Melakukan instalasi dan konfigurasi 4 kamera CCTV di area parkir dan lobby kantor. Setting NVR dan remote viewing.'},
      {'kegiatan': 'Instalasi Software', 'deskripsi': 'Menginstall Microsoft Office, Adobe Suite, dan software antivirus di 10 komputer karyawan baru.'},
      {'kegiatan': 'Perbaikan Jaringan WiFi', 'deskripsi': 'Mendiagnosa dan memperbaiki masalah koneksi WiFi di lantai 3. Mengganti access point yang rusak dan optimasi channel WiFi.'},
    ];

    for (int i = 0; i < 15; i++) {
      final date = now.subtract(Duration(days: i + 1));
      if (date.weekday == DateTime.saturday || date.weekday == DateTime.sunday) continue;

      final dateStr = '${date.year}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}';
      final activity = activities[i % activities.length];

      list.add({
        'id': 2000 + i,
        'user_id': 9999,
        'date': dateStr,
        'kegiatan': activity['kegiatan'],
        'deskripsi': activity['deskripsi'],
        'photos': null,
        'reviewed_guru': i > 2,
        'reviewed_perusahaan': i > 4,
      });
    }
    return list;
  }

  /// Options data for profile settings
  static List<Map<String, dynamic>> get companies => [
    {'id': 1, 'name': 'PT Demo Indonesia'},
    {'id': 2, 'name': 'CV Maju Jaya'},
    {'id': 3, 'name': 'UD Teknologi Nusantara'},
  ];

  static List<Map<String, dynamic>> get gurus => [
    {'id': 100, 'name': 'Drs. Ahmad Sudrajat, M.Pd'},
    {'id': 101, 'name': 'Hj. Sri Wahyuni, S.Pd'},
    {'id': 102, 'name': 'Ir. Bambang Prasetyo'},
  ];
}
