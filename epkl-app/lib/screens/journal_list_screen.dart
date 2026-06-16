import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../core/api/api_client.dart';
import '../core/demo/demo_data.dart';
import '../core/theme/app_theme.dart';
import '../models/journal.dart';
import '../providers/auth_provider.dart';
import 'journal_form_screen.dart';

class JournalListScreen extends StatefulWidget {
  const JournalListScreen({super.key});

  @override
  State<JournalListScreen> createState() => _JournalListScreenState();
}

class _JournalListScreenState extends State<JournalListScreen> {
  final ApiClient _apiClient = ApiClient();
  List<Journal> _journals = [];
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
    _fetchJournals();
  }

  Future<void> _fetchJournals() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    final authProvider = Provider.of<AuthProvider>(context, listen: false);

    // Demo mode: use hardcoded data
    if (authProvider.isDemoMode) {
      final allDemo = DemoData.journalList;
      setState(() {
        _journals = allDemo.where((j) {
          final date = DateTime.parse(j['date']);
          return date.month == _selectedMonth && date.year == _selectedYear;
        }).map((j) => Journal.fromJson(j)).toList();
        _isLoading = false;
      });
      return;
    }

    try {
      final response = await _apiClient.dio.get('/journals', queryParameters: {
        'month': _selectedMonth,
        'year': _selectedYear,
      });
      if (response.data['success']) {
        final List data = response.data['data']['data'];
        setState(() {
          _journals = data.map((j) => Journal.fromJson(j)).toList();
        });
      }
    } on DioException catch (e) {
      setState(() {
        _error = e.response?.data['message'] ?? 'Gagal mengambil data jurnal';
      });
    } catch (e) {
      setState(() {
        _error = 'Terjadi kesalahan sistem';
      });
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  void _showJournalDetail(Journal journal) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(journal.date),
        content: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(journal.kegiatan, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
              const SizedBox(height: 12),
              Text(journal.deskripsi),
              if (journal.photos != null && journal.photos!.isNotEmpty) ...[
                const SizedBox(height: 16),
                const Text('Lampiran:', style: TextStyle(fontWeight: FontWeight.bold)),
                const SizedBox(height: 8),
                ...journal.photos!.map((photo) => Padding(
                  padding: const EdgeInsets.only(bottom: 8.0),
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: Image.network(
                      '${ApiClient.baseUrl.replaceAll('/api/v1', '')}/storage/app/public/$photo',
                      fit: BoxFit.cover,
                      errorBuilder: (_, __, ___) => const Icon(Icons.broken_image, size: 50),
                    ),
                  ),
                )),
              ]
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Tutup')),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Jurnal Harian PKL'),
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _fetchJournals),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () async {
          final result = await Navigator.of(context).push(
            MaterialPageRoute(builder: (_) => const JournalFormScreen()),
          );
          if (result == true) _fetchJournals();
        },
        backgroundColor: AppTheme.primary,
        icon: const Icon(Icons.add, color: Colors.white),
        label: const Text('Isi Jurnal', style: TextStyle(color: Colors.white)),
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
                      _fetchJournals();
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
                      _fetchJournals();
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
                    : _journals.isEmpty
                        ? Center(child: Text('Belum ada jurnal bulan ${_months[_selectedMonth - 1]}.', style: const TextStyle(color: AppTheme.textMuted)))
                        : ListView.separated(
                            padding: const EdgeInsets.all(16),
                            itemCount: _journals.length,
                            separatorBuilder: (_, __) => const SizedBox(height: 12),
                            itemBuilder: (context, index) {
                              final journal = _journals[index];
                              return Card(
                                child: InkWell(
                                  borderRadius: BorderRadius.circular(16),
                                  onTap: () => _showJournalDetail(journal),
                                  child: Padding(
                                    padding: const EdgeInsets.all(16.0),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                          children: [
                                            Text(journal.date, style: const TextStyle(fontWeight: FontWeight.bold, color: AppTheme.primary)),
                                            Row(children: [
                                              Icon(
                                                journal.reviewedGuru ? Icons.check_circle : Icons.pending,
                                                size: 16,
                                                color: journal.reviewedGuru ? AppTheme.success : AppTheme.warning,
                                              ),
                                              const SizedBox(width: 4),
                                              Text(
                                                journal.reviewedGuru ? 'Diperiksa' : 'Pending',
                                                style: TextStyle(fontSize: 12, color: journal.reviewedGuru ? AppTheme.success : AppTheme.warning),
                                              ),
                                            ]),
                                          ],
                                        ),
                                        const SizedBox(height: 8),
                                        Text(journal.kegiatan, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
                                        const SizedBox(height: 4),
                                        Text(journal.deskripsi, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(color: AppTheme.textSecondary)),
                                        if (journal.photos != null && journal.photos!.isNotEmpty) ...[
                                          const SizedBox(height: 12),
                                          const Row(children: [
                                            Icon(Icons.photo_library, size: 16, color: AppTheme.textMuted),
                                            SizedBox(width: 4),
                                            Text('Ada Lampiran Foto', style: TextStyle(fontSize: 12, color: AppTheme.textMuted)),
                                          ]),
                                        ]
                                      ],
                                    ),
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
