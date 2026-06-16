import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';
import '../core/api/api_client.dart';
import '../core/demo/demo_data.dart';
import '../providers/auth_provider.dart';
import '../core/theme/app_theme.dart';

class AttendanceHistoryScreen extends StatefulWidget {
  const AttendanceHistoryScreen({super.key});

  @override
  State<AttendanceHistoryScreen> createState() => _AttendanceHistoryScreenState();
}

class _AttendanceHistoryScreenState extends State<AttendanceHistoryScreen> {
  final ApiClient _apiClient = ApiClient();
  List<dynamic> _attendances = [];
  bool _isLoading = true;
  String? _error;

  int _selectedMonth = DateTime.now().month;
  int _selectedYear = DateTime.now().year;

  static const _months = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
  ];

  @override
  void initState() {
    super.initState();
    _fetchHistory();
  }

  Future<void> _fetchHistory() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    final authProvider = Provider.of<AuthProvider>(context, listen: false);

    // Demo mode: use hardcoded data
    if (authProvider.isDemoMode) {
      final allDemo = DemoData.attendanceHistory;
      setState(() {
        _attendances = allDemo.where((a) {
          final date = DateTime.parse(a['date']);
          return date.month == _selectedMonth && date.year == _selectedYear;
        }).toList();
        _isLoading = false;
      });
      return;
    }

    try {
      final response = await _apiClient.dio.get('/attendances', queryParameters: {
        'month': _selectedMonth,
        'year': _selectedYear,
      });
      if (response.data['success']) {
        setState(() {
          _attendances = response.data['data']['data'];
        });
      }
    } on DioException catch (e) {
      setState(() {
        _error = e.response?.data['message'] ?? 'Gagal mengambil riwayat presensi';
      });
    } catch (e) {
      setState(() {
        _error = 'Terjadi kesalahan sistem';
      });
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  String _formatDate(String dateString) {
    try {
      final date = DateTime.parse(dateString);
      return DateFormat('dd MMM yyyy').format(date);
    } catch (e) {
      return dateString;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Riwayat Presensi'),
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _fetchHistory),
        ],
      ),
      body: Column(
        children: [
          // Month/Year Filter
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
            color: AppTheme.bgSecondary,
            child: Row(
              children: [
                Expanded(
                  child: DropdownButtonFormField<int>(
                    value: _selectedMonth,
                    decoration: const InputDecoration(
                      labelText: 'Bulan',
                      contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                      isDense: true,
                    ),
                    items: List.generate(12, (i) => DropdownMenuItem(value: i + 1, child: Text(_months[i], style: const TextStyle(fontSize: 13)))),
                    onChanged: (v) {
                      setState(() => _selectedMonth = v!);
                      _fetchHistory();
                    },
                  ),
                ),
                const SizedBox(width: 12),
                SizedBox(
                  width: 100,
                  child: DropdownButtonFormField<int>(
                    value: _selectedYear,
                    decoration: const InputDecoration(
                      labelText: 'Tahun',
                      contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                      isDense: true,
                    ),
                    items: [2025, 2026, 2027].map((y) => DropdownMenuItem(value: y, child: Text('$y', style: const TextStyle(fontSize: 13)))).toList(),
                    onChanged: (v) {
                      setState(() => _selectedYear = v!);
                      _fetchHistory();
                    },
                  ),
                ),
              ],
            ),
          ),

          // List
          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(child: Text(_error!, style: const TextStyle(color: AppTheme.danger)))
                    : _attendances.isEmpty
                        ? Center(child: Text('Belum ada data presensi bulan ${_months[_selectedMonth - 1]}.', style: const TextStyle(color: AppTheme.textMuted)))
                        : ListView.separated(
                            padding: const EdgeInsets.all(16),
                            itemCount: _attendances.length,
                            separatorBuilder: (_, __) => const SizedBox(height: 12),
                            itemBuilder: (context, index) {
                              final item = _attendances[index];
                              final date = _formatDate(item['date']);
                              final checkIn = item['check_in_time']?.substring(0, 5) ?? '--:--';
                              final checkOut = item['check_out_time']?.substring(0, 5) ?? '--:--';
                              final isManual = item['is_manual'] == true || item['is_manual'] == 1;

                              return Card(
                                child: Padding(
                                  padding: const EdgeInsets.all(16.0),
                                  child: Row(
                                    children: [
                                      Container(
                                        padding: const EdgeInsets.all(12),
                                        decoration: BoxDecoration(
                                          color: AppTheme.primary.withValues(alpha: 0.1),
                                          borderRadius: BorderRadius.circular(12),
                                        ),
                                        child: const Icon(Icons.calendar_today, color: AppTheme.primary),
                                      ),
                                      const SizedBox(width: 16),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text(date, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                                            const SizedBox(height: 8),
                                            Row(
                                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                              children: [
                                                Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                                                  const Text('Masuk', style: TextStyle(fontSize: 12, color: AppTheme.textSecondary)),
                                                  Text(checkIn, style: const TextStyle(fontWeight: FontWeight.w600, color: AppTheme.success)),
                                                ]),
                                                Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                                                  const Text('Pulang', style: TextStyle(fontSize: 12, color: AppTheme.textSecondary)),
                                                  Text(checkOut, style: TextStyle(fontWeight: FontWeight.w600, color: checkOut == '--:--' ? AppTheme.warning : AppTheme.primary)),
                                                ]),
                                                Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
                                                  const Text('Poin', style: TextStyle(fontSize: 12, color: AppTheme.textSecondary)),
                                                  Text('${item['jp_earned'] ?? 0} JP', style: const TextStyle(fontWeight: FontWeight.bold)),
                                                ]),
                                              ],
                                            ),
                                            if (isManual) ...[
                                              const SizedBox(height: 8),
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                                decoration: BoxDecoration(
                                                  color: AppTheme.warning.withValues(alpha: 0.2),
                                                  borderRadius: BorderRadius.circular(4),
                                                ),
                                                child: const Text('Diedit Manual', style: TextStyle(fontSize: 11, color: AppTheme.warning)),
                                              )
                                            ]
                                          ],
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              );
                            },
                          ),
          ),
        ],
      ),
    );
  }
}
