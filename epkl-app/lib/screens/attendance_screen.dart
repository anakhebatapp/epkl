import 'dart:io';
import 'package:camera/camera.dart';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:geolocator/geolocator.dart';
import 'package:share_plus/share_plus.dart';
import '../core/api/api_client.dart';
import '../core/demo/demo_data.dart';
import '../core/theme/app_theme.dart';
import '../providers/auth_provider.dart';
import '../services/camera_service.dart';
import '../services/location_service.dart';

class AttendanceScreen extends StatefulWidget {
  const AttendanceScreen({super.key});

  @override
  State<AttendanceScreen> createState() => _AttendanceScreenState();
}

class _AttendanceScreenState extends State<AttendanceScreen> {
  final CameraService _cameraService = CameraService();
  final LocationService _locationService = LocationService();
  final ApiClient _apiClient = ApiClient();

  bool _isInitializing = true;
  bool _isSubmitting = false;
  bool _cameraOff = false;
  String? _error;

  Position? _currentPosition;
  double? _companyLat;
  double? _companyLng;
  double? _distanceInMeters;

  @override
  void initState() {
    super.initState();
    _initServices();
  }

  Future<void> _initServices() async {
    try {
      await _cameraService.initialize();
      
      // Get location
      final position = await _locationService.getCurrentLocation();
      
      // Refresh user data to get latest company coordinates
      final authProvider = Provider.of<AuthProvider>(context, listen: false);
      await authProvider.fetchMe();
      final company = authProvider.user?.company;

      double? cLat;
      double? cLng;
      double? distance;

      if (company != null) {
        List<Map<String, dynamic>> coords = [
          {'lat': company['latitude'], 'lng': company['longitude']},
          {'lat': company['latitude_2'], 'lng': company['longitude_2']},
          {'lat': company['latitude_3'], 'lng': company['longitude_3']},
          {'lat': company['latitude_4'], 'lng': company['longitude_4']},
        ];

        for (var coord in coords) {
          if (coord['lat'] != null && coord['lng'] != null) {
            double? lat = double.tryParse(coord['lat'].toString());
            double? lng = double.tryParse(coord['lng'].toString());
            
            if (lat != null && lng != null) {
              double dist = Geolocator.distanceBetween(
                position.latitude, 
                position.longitude, 
                lat, 
                lng
              );
              
              if (distance == null || dist < distance) {
                distance = dist;
                cLat = lat;
                cLng = lng;
              }
            }
          }
        }
      }

      setState(() {
        _currentPosition = position;
        _companyLat = cLat;
        _companyLng = cLng;
        _distanceInMeters = distance;
        _isInitializing = false;
      });
    } catch (e) {
      setState(() {
        _error = 'Gagal memuat kamera/lokasi: $e';
        _isInitializing = false;
      });
    }
  }

  @override
  void dispose() {
    _cameraService.dispose();
    super.dispose();
  }

  Future<void> _submitAttendance() async {
    if (_isSubmitting) return;

    final authProvider = Provider.of<AuthProvider>(context, listen: false);
    final user = authProvider.user;
    final isDemoSiswa = user?.username == 'demo.siswa' || user?.isDemo == true;

    // Demo mode: simulate attendance without API call
    if (authProvider.isDemoMode) {
      setState(() => _isSubmitting = true);
      await Future.delayed(const Duration(seconds: 1)); // Simulate network delay

      if (!mounted) return;

      final now = DateTime.now();
      final timeStr = '${now.hour.toString().padLeft(2, '0')}:${now.minute.toString().padLeft(2, '0')}:${now.second.toString().padLeft(2, '0')}';

      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('(Demo) Presensi MASUK berhasil dicatat!'), backgroundColor: AppTheme.success),
      );

      final shareText = 'Laporan Presensi PKL\nNama: ${user?.name ?? 'Demo'}\nStatus: Masuk\nWaktu: $timeStr\nValidasi Sistem: ePKL v3';

      Navigator.of(context).pop({
        'photoPath': null,
        'shareText': shareText,
      });
      return;
    }

    if (!isDemoSiswa && _distanceInMeters != null && _distanceInMeters! > 100) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Anda berada di luar radius presensi (>100 meter)!'), 
          backgroundColor: AppTheme.danger
        ),
      );
      return;
    }

    setState(() {
      _isSubmitting = true;
      _error = null;
    });

    try {
      // 1. Get Location (use already fetched if available)
      final position = _currentPosition ?? await _locationService.getCurrentLocation();

      // 2. Take Photo
      final photoFile = await _cameraService.takePhotoAndCompress();
      if (photoFile == null) throw Exception('Gagal mengambil foto');

      // 3. Send to API
      final formData = FormData.fromMap({
        'latitude': position.latitude,
        'longitude': position.longitude,
        'photo': await MultipartFile.fromFile(
          photoFile.path,
          filename: 'selfie.webp',
        ),
      });

      final response = await _apiClient.dio.post(
        '/attendances/check-in',
        data: formData,
      );

      if (response.data['success']) {
        final data = response.data['data'];
        final message = response.data['message'];

        if (!mounted) return;

        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(message), backgroundColor: AppTheme.success),
        );

        // Prepare share data
        final sharePhotoPath = photoFile.path;
        final userName = authProvider.user?.name ?? '';
        final shareType = data['type'] == 'check_in' ? 'Masuk' : 'Pulang';
        final shareTime = data['time']?.toString() ?? '';
        final shareText =
            "Laporan Presensi PKL\nNama: $userName\nStatus: $shareType\nWaktu: $shareTime\nValidasi Sistem: ePKL v3";

        if (!mounted) return;

        // Return share data to calling screen.
        // Camera will be naturally disposed via widget lifecycle (no GPU conflict).
        Navigator.of(context).pop({
          'photoPath': sharePhotoPath,
          'shareText': shareText,
        });
      }
    } on DioException catch (e) {
      setState(() {
        _error = e.response?.data['message'] ?? 'Gagal menghubungi server';
      });
    } catch (e) {
      setState(() {
        _error = e.toString();
      });
    } finally {
      if (mounted) {
        setState(() => _isSubmitting = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_isInitializing) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    if (_error != null && _cameraService.controller == null) {
      return Scaffold(
        appBar: AppBar(title: const Text('Presensi')),
        body: Center(
          child: Padding(
            padding: const EdgeInsets.all(24.0),
            child: Text(
              _error!,
              style: const TextStyle(color: AppTheme.danger),
              textAlign: TextAlign.center,
            ),
          ),
        ),
      );
    }

    return Scaffold(
      appBar: AppBar(title: const Text('Presensi Selfie')),
      body: Column(
        children: [
          // Camera Preview — aspect ratio preserved
          Expanded(
            child: Container(
              width: double.infinity,
              color: Colors.black,
              child: _cameraOff
                  ? const Center(
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(Icons.check_circle, color: Colors.green, size: 64),
                          SizedBox(height: 16),
                          Text('Presensi berhasil!', style: TextStyle(color: Colors.white, fontSize: 18)),
                        ],
                      ),
                    )
                  : _cameraService.controller != null &&
                        _cameraService.controller!.value.isInitialized
                    ? ClipRect(
                        child: OverflowBox(
                          alignment: Alignment.center,
                          child: FittedBox(
                            fit: BoxFit.cover,
                            child: SizedBox(
                              width: _cameraService.controller!.value.previewSize!.height,
                              height: _cameraService.controller!.value.previewSize!.width,
                              child: CameraPreview(_cameraService.controller!),
                            ),
                          ),
                        ),
                      )
                    : const Center(child: Text('Kamera tidak tersedia', style: TextStyle(color: Colors.white))),
            ),
          ),

          // Controls
          Container(
            padding: const EdgeInsets.all(24.0),
            decoration: const BoxDecoration(
              color: AppTheme.bgSecondary,
              borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (_error != null)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 16),
                    child: Text(
                      _error!,
                      style: const TextStyle(
                        color: AppTheme.danger,
                        fontSize: 13,
                      ),
                      textAlign: TextAlign.center,
                    ),
                  ),
                const Text(
                  'Pastikan wajah terlihat jelas dan Anda berada di lokasi perusahaan PKL.',
                  style: TextStyle(color: AppTheme.textSecondary, fontSize: 13),
                  textAlign: TextAlign.center,
                ),
                if (_currentPosition != null) ...[
                  const SizedBox(height: 12),
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: AppTheme.border),
                    ),
                    child: Column(
                      children: [
                        Row(
                          children: [
                            const Icon(Icons.my_location, size: 16, color: AppTheme.primary),
                            const SizedBox(width: 8),
                            Expanded(child: Text('Anda: ${_currentPosition!.latitude.toStringAsFixed(6)}, ${_currentPosition!.longitude.toStringAsFixed(6)}', style: const TextStyle(fontSize: 12))),
                          ],
                        ),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            const Icon(Icons.business, size: 16, color: AppTheme.secondary),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                _companyLat != null 
                                  ? 'DUDI: ${_companyLat!.toStringAsFixed(6)}, ${_companyLng!.toStringAsFixed(6)}'
                                  : 'DUDI: Koordinat belum diatur admin', 
                                style: const TextStyle(fontSize: 12)
                              )
                            ),
                          ],
                        ),
                        if (_distanceInMeters != null) ...[
                          const Divider(height: 16),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(
                                _distanceInMeters! <= 100 ? Icons.check_circle : Icons.warning,
                                size: 16,
                                color: _distanceInMeters! <= 100 ? AppTheme.success : AppTheme.warning,
                              ),
                              const SizedBox(width: 6),
                              Text(
                                'Jarak: ${_distanceInMeters!.toStringAsFixed(1)} meter',
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: _distanceInMeters! <= 100 ? AppTheme.success : AppTheme.warning,
                                ),
                              ),
                            ],
                          ),
                        ]
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 16),
                ElevatedButton(
                  onPressed: _isSubmitting ? null : _submitAttendance,
                  style: ElevatedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 16),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(16),
                    ),
                  ),
                  child: _isSubmitting
                      ? const SizedBox(
                          height: 20,
                          width: 20,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: Colors.white,
                          ),
                        )
                      : const Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(Icons.camera_alt),
                            SizedBox(width: 8),
                            Text('1-Tap Presensi Sekarang'),
                          ],
                        ),
                ),
                const SizedBox(height: 16),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
