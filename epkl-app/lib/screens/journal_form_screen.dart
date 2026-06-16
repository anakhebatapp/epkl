import 'dart:io';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:flutter_image_compress/flutter_image_compress.dart';
import 'package:path_provider/path_provider.dart';
import 'package:provider/provider.dart';
import '../core/api/api_client.dart';
import '../core/theme/app_theme.dart';
import '../providers/auth_provider.dart';

class JournalFormScreen extends StatefulWidget {
  const JournalFormScreen({super.key});

  @override
  State<JournalFormScreen> createState() => _JournalFormScreenState();
}

class _JournalFormScreenState extends State<JournalFormScreen> {
  final ApiClient _apiClient = ApiClient();
  final _formKey = GlobalKey<FormState>();
  final _kegiatanController = TextEditingController();
  final _deskripsiController = TextEditingController();
  DateTime _selectedDate = DateTime.now();
  
  final ImagePicker _picker = ImagePicker();
  final List<File> _selectedPhotos = [];
  bool _isSubmitting = false;
  String? _error;

  @override
  void dispose() {
    _kegiatanController.dispose();
    _deskripsiController.dispose();
    super.dispose();
  }

  Future<void> _pickImage(ImageSource source) async {
    if (_selectedPhotos.length >= 5) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Maksimal 5 foto per jurnal.')),
      );
      return;
    }

    try {
      final XFile? image = await _picker.pickImage(source: source);
      if (image == null) return;

      // Compress
      final dir = await getTemporaryDirectory();
      final targetPath = '${dir.absolute.path}/jurnal_temp_${DateTime.now().millisecondsSinceEpoch}.webp';

      final result = await FlutterImageCompress.compressAndGetFile(
        image.path, 
        targetPath,
        quality: 70,
        format: CompressFormat.webp,
        minWidth: 800,
        minHeight: 800,
      );

      if (result != null) {
        setState(() {
          _selectedPhotos.add(File(result.path));
        });
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Gagal mengambil foto: $e')),
      );
    }
  }

  Future<void> _submitJournal() async {
    if (!_formKey.currentState!.validate()) return;
    
    setState(() {
      _isSubmitting = true;
      _error = null;
    });

    final authProvider = Provider.of<AuthProvider>(context, listen: false);

    // Demo mode: simulate save
    if (authProvider.isDemoMode) {
      await Future.delayed(const Duration(seconds: 1)); // Simulate network delay
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('(Demo) Jurnal berhasil disimpan!'), backgroundColor: AppTheme.success),
      );
      Navigator.of(context).pop(true);
      return;
    }

    try {
      final formData = FormData.fromMap({
        'date': _selectedDate.toIso8601String().split('T')[0],
        'kegiatan': _kegiatanController.text.trim(),
        'deskripsi': _deskripsiController.text.trim(),
      });

      for (int i = 0; i < _selectedPhotos.length; i++) {
        formData.files.add(MapEntry(
          'photos[$i]',
          await MultipartFile.fromFile(_selectedPhotos[i].path, filename: 'jurnal_$i.webp'),
        ));
      }

      final response = await _apiClient.dio.post(
        '/journals',
        data: formData,
      );

      if (response.data['success']) {
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Jurnal berhasil disimpan!'), backgroundColor: AppTheme.success),
        );
        Navigator.of(context).pop(true); // Return true to trigger refresh
      }
    } on DioException catch (e) {
      setState(() {
        _error = e.response?.data['message'] ?? 'Gagal menyimpan jurnal';
      });
    } catch (e) {
      setState(() {
        _error = 'Terjadi kesalahan sistem';
      });
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Isi Jurnal Baru')),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(24.0),
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (_error != null)
                Container(
                  padding: const EdgeInsets.all(12),
                  margin: const EdgeInsets.only(bottom: 16),
                  decoration: BoxDecoration(
                    color: AppTheme.danger.withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(_error!, style: const TextStyle(color: AppTheme.danger)),
                ),

              // Date Picker
              ListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text('Tanggal Kegiatan'),
                subtitle: Text(
                  '${_selectedDate.day}/${_selectedDate.month}/${_selectedDate.year}',
                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                ),
                trailing: const Icon(Icons.calendar_today, color: AppTheme.primary),
                onTap: () async {
                  final picked = await showDatePicker(
                    context: context,
                    initialDate: _selectedDate,
                    firstDate: DateTime.now().subtract(const Duration(days: 30)),
                    lastDate: DateTime.now(),
                  );
                  if (picked != null) {
                    setState(() => _selectedDate = picked);
                  }
                },
              ),
              const Divider(),
              const SizedBox(height: 16),

              TextFormField(
                controller: _kegiatanController,
                decoration: const InputDecoration(
                  labelText: 'Ringkasan Kegiatan',
                  hintText: 'Cth: Memperbaiki mesin, Membuat desain...',
                ),
                validator: (value) => value!.isEmpty ? 'Kegiatan harus diisi' : null,
              ),
              const SizedBox(height: 16),

              TextFormField(
                controller: _deskripsiController,
                maxLines: 5,
                decoration: const InputDecoration(
                  labelText: 'Deskripsi Detail',
                  hintText: 'Jelaskan apa saja yang Anda lakukan hari ini...',
                  alignLabelWithHint: true,
                ),
                validator: (value) => value!.isEmpty ? 'Deskripsi harus diisi' : null,
              ),
              const SizedBox(height: 24),

              const Text('Lampiran Foto (Opsional, Maks. 5)', style: TextStyle(fontWeight: FontWeight.bold)),
              const SizedBox(height: 8),

              // Photos Grid
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  ..._selectedPhotos.asMap().entries.map((entry) {
                    return Stack(
                      children: [
                        ClipRRect(
                          borderRadius: BorderRadius.circular(8),
                          child: Image.file(
                            entry.value,
                            width: 80,
                            height: 80,
                            fit: BoxFit.cover,
                          ),
                        ),
                        Positioned(
                          top: -4,
                          right: -4,
                          child: IconButton(
                            icon: const Icon(Icons.remove_circle, color: AppTheme.danger),
                            onPressed: () {
                              setState(() => _selectedPhotos.removeAt(entry.key));
                            },
                          ),
                        ),
                      ],
                    );
                  }),
                  if (_selectedPhotos.length < 5)
                    InkWell(
                      onTap: () {
                        showModalBottomSheet(
                          context: context,
                          builder: (context) => Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              ListTile(
                                leading: const Icon(Icons.camera_alt),
                                title: const Text('Kamera'),
                                onTap: () {
                                  Navigator.pop(context);
                                  _pickImage(ImageSource.camera);
                                },
                              ),
                              ListTile(
                                leading: const Icon(Icons.photo_library),
                                title: const Text('Galeri'),
                                onTap: () {
                                  Navigator.pop(context);
                                  _pickImage(ImageSource.gallery);
                                },
                              ),
                            ],
                          ),
                        );
                      },
                      child: Container(
                        width: 80,
                        height: 80,
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.05),
                          border: Border.all(color: AppTheme.border),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(Icons.add_a_photo, color: AppTheme.textSecondary),
                      ),
                    ),
                ],
              ),
              const SizedBox(height: 32),

              ElevatedButton(
                onPressed: _isSubmitting ? null : _submitJournal,
                child: _isSubmitting
                    ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                    : const Text('Simpan Jurnal'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
