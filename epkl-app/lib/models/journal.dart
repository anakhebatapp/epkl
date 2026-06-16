class Journal {
  final int id;
  final int userId;
  final String date;
  final String kegiatan;
  final String deskripsi;
  final List<String>? photos;
  final bool reviewedGuru;
  final bool reviewedPerusahaan;

  Journal({
    required this.id,
    required this.userId,
    required this.date,
    required this.kegiatan,
    required this.deskripsi,
    this.photos,
    required this.reviewedGuru,
    required this.reviewedPerusahaan,
  });

  factory Journal.fromJson(Map<String, dynamic> json) {
    List<String>? photoPaths;
    if (json['photos'] != null) {
      photoPaths = List<String>.from(json['photos']);
    }

    return Journal(
      id: json['id'],
      userId: json['user_id'],
      date: json['date'],
      kegiatan: json['kegiatan'],
      deskripsi: json['deskripsi'],
      photos: photoPaths,
      reviewedGuru: json['reviewed_guru'] == 1 || json['reviewed_guru'] == true,
      reviewedPerusahaan: json['reviewed_perusahaan'] == 1 || json['reviewed_perusahaan'] == true,
    );
  }
}
