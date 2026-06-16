class User {
  final int id;
  final String name;
  final String username;
  final String? nisNip;
  final String role;
  final String? jurusan;
  final String? waGroupLink;
  final bool isDemo;
  final Map<String, dynamic>? company;
  final Map<String, dynamic>? guruPembimbing;
  final String? pembimbingIndustri;

  User({
    required this.id,
    required this.name,
    required this.username,
    this.nisNip,
    required this.role,
    this.jurusan,
    this.waGroupLink,
    required this.isDemo,
    this.company,
    this.guruPembimbing,
    this.pembimbingIndustri,
  });

  factory User.fromJson(Map<String, dynamic> json) {
    return User(
      id: json['id'] is int ? json['id'] : int.parse(json['id'].toString()),
      name: json['name']?.toString() ?? '',
      username: json['username']?.toString() ?? '',
      nisNip: json['nis_nip']?.toString(),
      role: json['role']?.toString() ?? 'siswa',
      jurusan: json['jurusan']?.toString(),
      waGroupLink: json['wa_group_link']?.toString(),
      isDemo: json['is_demo'] == true || json['is_demo'] == 1,
      company: json['company'] != null ? Map<String, dynamic>.from(json['company']) : null,
      guruPembimbing: json['guru_pembimbing'] != null ? Map<String, dynamic>.from(json['guru_pembimbing']) : null,
      pembimbingIndustri: json['pembimbing_industri']?.toString(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'username': username,
      'nis_nip': nisNip,
      'role': role,
      'jurusan': jurusan,
      'wa_group_link': waGroupLink,
      'is_demo': isDemo,
      'company': company,
      'guru_pembimbing': guruPembimbing,
      'pembimbing_industri': pembimbingIndustri,
    };
  }
}
