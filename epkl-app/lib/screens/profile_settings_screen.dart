import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../core/api/api_client.dart';
import '../core/demo/demo_data.dart';
import '../core/theme/app_theme.dart';
import '../providers/auth_provider.dart';

class ProfileSettingsScreen extends StatefulWidget {
  const ProfileSettingsScreen({super.key});

  @override
  State<ProfileSettingsScreen> createState() => _ProfileSettingsScreenState();
}

class _ProfileSettingsScreenState extends State<ProfileSettingsScreen> {
  final ApiClient _apiClient = ApiClient();
  final _formKey = GlobalKey<FormState>();

  final _nameCtrl = TextEditingController();
  final _usernameCtrl = TextEditingController();
  final _passwordCtrl = TextEditingController();
  final _pembimbingIndustriCtrl = TextEditingController();

  int? _selectedCompanyId;
  int? _selectedGuruId;
  List<Map<String, dynamic>> _companies = [];
  List<Map<String, dynamic>> _gurus = [];
  bool _isLoading = false;
  bool _isLoadingOptions = true;

  @override
  void initState() {
    super.initState();
    _loadCurrentData();
    _loadOptions();
  }

  void _loadCurrentData() {
    final user = Provider.of<AuthProvider>(context, listen: false).user;
    if (user != null) {
      _nameCtrl.text = user.name;
      _usernameCtrl.text = user.username;
      _selectedCompanyId = user.company?['id'];
      _selectedGuruId = user.guruPembimbing?['id'];
      _pembimbingIndustriCtrl.text = user.pembimbingIndustri ?? '';
    }
  }

  Future<void> _loadOptions() async {
    final authProvider = Provider.of<AuthProvider>(context, listen: false);

    // Demo mode: use hardcoded options
    if (authProvider.isDemoMode) {
      setState(() {
        _companies = DemoData.companies;
        _gurus = DemoData.gurus;
        _isLoadingOptions = false;
      });
      return;
    }

    try {
      final companiesRes = await _apiClient.dio.get('/options/companies');
      final gurusRes = await _apiClient.dio.get('/options/gurus');

      setState(() {
        _companies = List<Map<String, dynamic>>.from(companiesRes.data['data']);
        _gurus = List<Map<String, dynamic>>.from(gurusRes.data['data']);
        _isLoadingOptions = false;
      });
    } catch (e) {
      setState(() => _isLoadingOptions = false);
    }
  }

  Future<void> _saveProfile() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isLoading = true);

    final authProvider = Provider.of<AuthProvider>(context, listen: false);

    // Demo mode: simulate save
    if (authProvider.isDemoMode) {
      await Future.delayed(const Duration(milliseconds: 500));
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('(Demo) Profil berhasil diperbarui!'),
            backgroundColor: AppTheme.success,
          ),
        );
        Navigator.pop(context);
      }
      return;
    }

    try {
      final data = <String, dynamic>{
        'name': _nameCtrl.text,
        'username': _usernameCtrl.text,
      };

      if (_passwordCtrl.text.isNotEmpty) data['password'] = _passwordCtrl.text;
      if (_selectedCompanyId != null) data['company_id'] = _selectedCompanyId;
      if (_selectedGuruId != null) data['guru_pembimbing_id'] = _selectedGuruId;
      if (_pembimbingIndustriCtrl.text.isNotEmpty) {
        data['pembimbing_industri'] = _pembimbingIndustriCtrl.text;
      }

      await _apiClient.dio.post('/auth/update-profile', data: data);

      if (mounted) {
        await Provider.of<AuthProvider>(context, listen: false).fetchMe();

        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Profil berhasil diperbarui!'),
            backgroundColor: AppTheme.success,
          ),
        );
        Navigator.pop(context);
      }
    } on DioException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(e.response?.data['message'] ?? 'Gagal memperbarui profil'),
            backgroundColor: AppTheme.danger,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _usernameCtrl.dispose();
    _passwordCtrl.dispose();
    _pembimbingIndustriCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Pengaturan Profil')),
      body: _isLoadingOptions
          ? const Center(child: CircularProgressIndicator())
          : SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    // Header
                    Container(
                      padding: const EdgeInsets.all(20),
                      decoration: BoxDecoration(
                        gradient: LinearGradient(
                          colors: [AppTheme.primary.withValues(alpha: 0.3), AppTheme.secondary.withValues(alpha: 0.2)],
                          begin: Alignment.topLeft,
                          end: Alignment.bottomRight,
                        ),
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: AppTheme.primary.withValues(alpha: 0.3)),
                      ),
                      child: const Column(
                        children: [
                          Icon(Icons.settings, size: 40, color: AppTheme.primary),
                          SizedBox(height: 8),
                          Text('Ubah Data Profil', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                          SizedBox(height: 4),
                          Text('Perbarui informasi akun dan data PKL kamu', style: TextStyle(color: AppTheme.textSecondary, fontSize: 13)),
                        ],
                      ),
                    ),
                    const SizedBox(height: 24),

                    // Name
                    _buildSectionTitle('Data Akun'),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: _nameCtrl,
                      decoration: const InputDecoration(labelText: 'Nama Lengkap', prefixIcon: Icon(Icons.person)),
                      validator: (v) => v == null || v.isEmpty ? 'Nama wajib diisi' : null,
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: _usernameCtrl,
                      decoration: const InputDecoration(labelText: 'Username', prefixIcon: Icon(Icons.alternate_email)),
                      validator: (v) => v == null || v.isEmpty ? 'Username wajib diisi' : null,
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: _passwordCtrl,
                      decoration: const InputDecoration(
                        labelText: 'Password Baru (kosongkan jika tidak ubah)',
                        prefixIcon: Icon(Icons.lock),
                      ),
                      obscureText: true,
                    ),
                    const SizedBox(height: 24),

                    // PKL Data
                    _buildSectionTitle('Data PKL'),
                    const SizedBox(height: 12),
                    DropdownButtonFormField<int>(
                      value: _companies.any((c) => c['id'] == _selectedCompanyId) ? _selectedCompanyId : null,
                      decoration: const InputDecoration(labelText: 'Perusahaan / DUDI', prefixIcon: Icon(Icons.business)),
                      isExpanded: true,
                      items: _companies.map((c) => DropdownMenuItem<int>(value: c['id'], child: Text(c['name'], overflow: TextOverflow.ellipsis))).toList(),
                      onChanged: (v) => setState(() => _selectedCompanyId = v),
                    ),
                    const SizedBox(height: 12),
                    DropdownButtonFormField<int>(
                      value: _gurus.any((g) => g['id'] == _selectedGuruId) ? _selectedGuruId : null,
                      decoration: const InputDecoration(labelText: 'Guru Pembimbing', prefixIcon: Icon(Icons.school)),
                      isExpanded: true,
                      items: _gurus.map((g) => DropdownMenuItem<int>(value: g['id'], child: Text(g['name'], overflow: TextOverflow.ellipsis))).toList(),
                      onChanged: (v) => setState(() => _selectedGuruId = v),
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: _pembimbingIndustriCtrl,
                      decoration: const InputDecoration(labelText: 'Pembimbing Industri', prefixIcon: Icon(Icons.engineering)),
                    ),
                    const SizedBox(height: 32),

                    // Save
                    ElevatedButton.icon(
                      onPressed: _isLoading ? null : _saveProfile,
                      icon: _isLoading ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white)) : const Icon(Icons.save),
                      label: Text(_isLoading ? 'Menyimpan...' : 'Simpan Perubahan'),
                      style: ElevatedButton.styleFrom(padding: const EdgeInsets.symmetric(vertical: 16)),
                    ),
                  ],
                ),
              ),
            ),
    );
  }

  Widget _buildSectionTitle(String title) {
    return Row(
      children: [
        Container(width: 4, height: 20, decoration: BoxDecoration(color: AppTheme.primary, borderRadius: BorderRadius.circular(2))),
        const SizedBox(width: 8),
        Text(title, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
      ],
    );
  }
}
