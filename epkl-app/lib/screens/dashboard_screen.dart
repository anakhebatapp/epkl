import 'dart:math';
import 'dart:ui';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:share_plus/share_plus.dart';
import '../core/api/api_client.dart';
import '../providers/auth_provider.dart';
import 'login_screen.dart';
import 'attendance_screen.dart';
import 'attendance_history_screen.dart';
import 'journal_list_screen.dart';
import 'profile_settings_screen.dart';
import '../core/theme/app_theme.dart';
import '../core/demo/demo_data.dart';
import '../widgets/banner_ad_widget.dart';

class DashboardScreen extends StatefulWidget {
  final Function(int)? onSwitchTab;
  const DashboardScreen({super.key, this.onSwitchTab});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  final ApiClient _apiClient = ApiClient();
  Map<String, dynamic>? _stats;
  bool _isLoading = true;

  // Colors based on Tailwind config
  static const Color background = Color(0xFFf8f9ff);
  static const Color onBackground = Color(0xFF0b1c30);
  static const Color primary = Color(0xFF4648d4);
  static const Color onSurfaceVariant = Color(0xFF464554);
  static const Color errorContainer = Color(0xFFffdad6);
  static const Color onErrorContainer = Color(0xFF93000a);
  static const Color errorColor = Color(0xFFba1a1a);
  static const Color onError = Color(0xFFffffff);
  static const Color surfaceContainerLow = Color(0xFFeff4ff);
  static const Color surfaceContainer = Color(0xFFe5eeff);
  static const Color secondary = Color(0xFF6b38d4);
  static const Color tertiary = Color(0xFF006577);
  static const Color primaryFixed = Color(0xFFe1e0ff);
  static const Color secondaryFixed = Color(0xFFe9ddff);
  static const Color tertiaryFixed = Color(0xFFacedff);
  static const Color surfaceContainerLowest = Color(0xFFffffff);
  static const Color surfaceVariant = Color(0xFFd3e4fe);

  static const _fallbackQuotes = [
    {'text': 'Success is the sum of small efforts, repeated day in and day out. Keep pushing forward!', 'author': 'Daily Insight'},
    {'text': 'Setiap langkah kecil mendekatkanmu pada tujuan besar.', 'author': 'Daily Insight'},
    {'text': 'Jangan berhenti ketika lelah, berhentilah ketika selesai.', 'author': 'Daily Insight'},
  ];

  @override
  void initState() {
    super.initState();
    _fetchDashboard();
  }

  Future<void> _fetchDashboard() async {
    setState(() => _isLoading = true);

    final authProvider = Provider.of<AuthProvider>(context, listen: false);

    // Demo mode: use hardcoded data
    if (authProvider.isDemoMode) {
      setState(() {
        _stats = DemoData.dashboardStats;
        _isLoading = false;
      });
      return;
    }

    try {
      final res = await _apiClient.dio.get('/dashboard/student');
      if (res.data['success']) {
        setState(() {
          _stats = res.data['data'];
          _isLoading = false;
        });
      }
    } on DioException {
      setState(() => _isLoading = false);
    } catch (_) {
      setState(() => _isLoading = false);
    }
  }

  Map<String, dynamic> get _quote {
    if (_stats != null && _stats!['quote'] != null) {
      return _stats!['quote'];
    }
    return _fallbackQuotes[Random().nextInt(_fallbackQuotes.length)];
  }

  int _safeInt(dynamic val) => val is int ? val : int.tryParse(val.toString()) ?? 0;

  int get _activityPoints {
    if (_stats == null) return 0;
    return _safeInt(_stats!['total_points'] ?? 0);
  }

  String get _levelTitle {
    final pts = _activityPoints;
    if (pts >= 500) return 'Legend';
    if (pts >= 300) return 'Expert';
    if (pts >= 150) return 'Pro';
    if (pts >= 50) return 'Active';
    return 'Starter';
  }

  double get _levelProgress {
    final pts = _activityPoints;
    if (pts >= 500) return 1.0;
    if (pts >= 300) return (pts - 300) / 200;
    if (pts >= 150) return (pts - 150) / 150;
    if (pts >= 50) return (pts - 50) / 100;
    return pts / 50;
  }
  
  void _onNavTapped(int index) {
    if (widget.onSwitchTab != null) {
      widget.onSwitchTab!(index);
    } else {
      // Fallback
      if (index == 1) {
        Navigator.push(context, MaterialPageRoute(builder: (_) => const AttendanceScreen())).then((result) {
          _fetchDashboard();
          if (result is Map<String, dynamic>) {
            Future.delayed(const Duration(milliseconds: 800), () {
              final photoPath = result['photoPath'] as String?;
              final shareText = result['shareText'] as String? ?? '';
              try {
                if (photoPath != null) {
                  Share.shareXFiles([XFile(photoPath)], text: shareText, subject: 'Presensi PKL');
                } else {
                  // ignore: deprecated_member_use
                  Share.share(shareText, subject: 'Presensi PKL');
                }
              } catch (_) {
                // ignore: deprecated_member_use
                Share.share(shareText, subject: 'Presensi PKL');
              }
            });
          }
        });
      } else if (index == 2) {
        Navigator.push(context, MaterialPageRoute(builder: (_) => const JournalListScreen())).then((_) => _fetchDashboard());
      } else if (index == 3) {
        Navigator.push(context, MaterialPageRoute(builder: (_) => const AttendanceHistoryScreen()));
      }
    }
  }

  Widget _buildGlassCard({required Widget child, EdgeInsetsGeometry? padding}) {
    return Container(
      padding: padding ?? const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: surfaceContainerLowest, // Solid white background for performance instead of blur
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppTheme.border.withValues(alpha: 0.5)),
        boxShadow: [
          BoxShadow(
            color: primary.withValues(alpha: 0.05),
            blurRadius: 16,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: child,
    );
  }

  @override
  Widget build(BuildContext context) {
    final authProvider = Provider.of<AuthProvider>(context);
    final user = authProvider.user;

    return Scaffold(
      backgroundColor: background,
      body: SafeArea(
        child: RefreshIndicator(
              onRefresh: _fetchDashboard,
              child: SingleChildScrollView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.only(left: 20, right: 20, top: 16, bottom: 24), // Reduced padding
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    // TopAppBar
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Row(
                          children: [
                            CircleAvatar(
                              radius: 16,
                              backgroundColor: surfaceContainer,
                              child: Text(user?.name.substring(0, 1).toUpperCase() ?? 'S', style: const TextStyle(fontSize: 14, color: primary)),
                            ),
                            const SizedBox(width: 12),
                            Text('ePKL', style: GoogleFonts.plusJakartaSans(fontSize: 20, fontWeight: FontWeight.w800, color: primary, letterSpacing: -0.5)),
                          ],
                        ),
                        Row(
                          children: [
                            IconButton(
                              icon: const Icon(Icons.settings, color: primary),
                              onPressed: () {
                                Navigator.push(context, MaterialPageRoute(builder: (_) => const ProfileSettingsScreen())).then((_) => _fetchDashboard());
                              },
                            ),
                            IconButton(
                              icon: const Icon(Icons.logout, color: errorColor),
                              onPressed: () async {
                                final confirm = await showDialog<bool>(
                                  context: context,
                                  builder: (context) => AlertDialog(
                                    title: const Text('Logout'),
                                    content: const Text('Apakah Anda yakin ingin keluar?'),
                                    actions: [
                                      TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Batal')),
                                      TextButton(onPressed: () => Navigator.pop(context, true), child: const Text('Keluar', style: TextStyle(color: Colors.red))),
                                    ],
                                  ),
                                );
                                if (confirm == true) {
                                  await authProvider.logout();
                                  if (!mounted) return;
                                  Navigator.pushAndRemoveUntil(
                                    context,
                                    MaterialPageRoute(builder: (_) => const LoginScreen()),
                                    (route) => false,
                                  );
                                }
                              },
                            ),
                          ],
                        )
                      ],
                    ),
                    const SizedBox(height: 24),

                    if (_isLoading)
                      const Center(child: Padding(padding: EdgeInsets.all(32), child: CircularProgressIndicator()))
                    else ...[
                      // Greeting
                      Text('Welcome back,', style: GoogleFonts.plusJakartaSans(fontSize: 24, fontWeight: FontWeight.bold, color: onBackground, height: 1.2)),
                      Text(user?.name ?? 'Siswa', style: GoogleFonts.plusJakartaSans(fontSize: 24, fontWeight: FontWeight.bold, color: primary, height: 1.2)),
                      const SizedBox(height: 4),
                      Row(
                        children: [
                          const Icon(Icons.code, size: 16, color: onSurfaceVariant),
                          const SizedBox(width: 4),
                          Text(user?.jurusan ?? 'Jurusan', style: GoogleFonts.plusJakartaSans(fontSize: 14, color: onSurfaceVariant)),
                        ],
                      ),
                      const SizedBox(height: 16),

                      // Google AdMob Banner
                      const BannerAdWidget(),
                      const SizedBox(height: 16),

                      // Alerts
                      ..._buildAlertsUI(),
                      const SizedBox(height: 16),



                      // Gamification Progress
                      _buildGamificationCardUI(),
                      const SizedBox(height: 16),

                      // Stats Bento Grid
                      _buildBentoGrid(),
                      const SizedBox(height: 16),

                      // Motivational Quote
                      _buildQuoteCardUI(),
                    ]
                  ],
                ),
              ),
            ),
      ),
    );
  }


  List<Widget> _buildAlertsUI() {
    List<Widget> alerts = [];
    if (_stats != null) {
      final status = _stats!['today_status'];
      final hasJournal = _stats!['has_journal_today'] == true;

      if (status == 'belum_absen') {
        alerts.add(_buildActionAlert('Action Required', 'Belum absen hari ini', Icons.error, errorColor, errorContainer, onErrorContainer, 'Absen', () => _onNavTapped(1)));
      } else if (status == 'sudah_masuk') {
        alerts.add(_buildActionAlert('Reminder', 'Jangan lupa absen pulang', Icons.info, primary, surfaceContainer, primary, 'Absen', () => _onNavTapped(1)));
      }

      if (!hasJournal && status != 'belum_absen') {
        alerts.add(_buildActionAlert('Task Pending', 'Jurnal hari ini belum diisi', Icons.edit_note, secondary, secondaryFixed, secondary, 'Isi Jurnal', () => _onNavTapped(2)));
      }
    }
    return alerts;
  }

  Widget _buildActionAlert(String title, String subtitle, IconData icon, Color mainColor, Color bgColor, Color textColor, String btnText, VoidCallback onTap) {
    return _buildGlassCard(
      padding: EdgeInsets.zero,
      child: Container(
        color: bgColor.withValues(alpha: 0.4),
        child: Stack(
          children: [
            Positioned.fill(
              child: Container(
                decoration: BoxDecoration(
                  gradient: LinearGradient(colors: [bgColor.withValues(alpha: 0.5), Colors.transparent]),
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(16),
              child: Row(
                children: [
                  Icon(icon, color: mainColor, size: 24),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(title, style: GoogleFonts.plusJakartaSans(fontSize: 12, fontWeight: FontWeight.w600, color: textColor)),
                        Text(subtitle, style: GoogleFonts.plusJakartaSans(fontSize: 14, fontWeight: FontWeight.w500, color: onBackground)),
                      ],
                    ),
                  ),
                  ElevatedButton(
                    onPressed: onTap,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: mainColor,
                      foregroundColor: Colors.white,
                      elevation: 0,
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                      minimumSize: Size.zero,
                    ),
                    child: Text(btnText, style: GoogleFonts.plusJakartaSans(fontSize: 12, fontWeight: FontWeight.w600)),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }


  Widget _buildGamificationCardUI() {
    return _buildGlassCard(
      padding: const EdgeInsets.all(20),
      child: Stack(
        children: [

          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('CURRENT LEVEL', style: GoogleFonts.plusJakartaSans(fontSize: 12, fontWeight: FontWeight.w600, color: primary, letterSpacing: 1.2)),
                      Row(
                        children: [
                          Text(_levelTitle, style: GoogleFonts.plusJakartaSans(fontSize: 20, fontWeight: FontWeight.bold, color: onBackground)),
                          const SizedBox(width: 4),
                          const Icon(Icons.workspace_premium, color: secondary, size: 20),
                        ],
                      ),
                    ],
                  ),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      Text('$_activityPoints', style: GoogleFonts.plusJakartaSans(fontSize: 24, fontWeight: FontWeight.bold, color: primary, height: 1)),
                      Text('pts', style: GoogleFonts.plusJakartaSans(fontSize: 12, fontWeight: FontWeight.w600, color: onSurfaceVariant)),
                    ],
                  ),
                ],
              ),
              const SizedBox(height: 16),
              ClipRRect(
                borderRadius: BorderRadius.circular(8),
                child: LinearProgressIndicator(
                  value: _levelProgress.clamp(0.0, 1.0),
                  minHeight: 8,
                  backgroundColor: surfaceVariant,
                  valueColor: const AlwaysStoppedAnimation<Color>(secondary),
                ),
              ),
              const SizedBox(height: 8),
              Align(
                alignment: Alignment.centerRight,
                child: Text('Tingkatkan rank dengan presensi & jurnal', style: GoogleFonts.plusJakartaSans(fontSize: 10, color: onSurfaceVariant)),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildBentoGrid() {
    final totalJp = _safeInt(_stats?['total_jp'] ?? 0);
    final totalHadir = _safeInt(_stats?['total_hadir'] ?? 0);
    final totalJurnal = _safeInt(_stats?['total_jurnal'] ?? 0);

    return Column(
      children: [
        _buildGlassCard(
          padding: EdgeInsets.zero,
          child: Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: [surfaceContainerLowest, surfaceContainerLow.withValues(alpha: 0.5)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('JP Diperoleh', style: GoogleFonts.plusJakartaSans(fontSize: 12, fontWeight: FontWeight.w600, color: onSurfaceVariant)),
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.baseline,
                      textBaseline: TextBaseline.alphabetic,
                      children: [
                        Text('$totalJp', style: GoogleFonts.plusJakartaSans(fontSize: 30, fontWeight: FontWeight.w800, color: onBackground)),
                        const SizedBox(width: 4),
                        Text('/ 792 Jam', style: GoogleFonts.plusJakartaSans(fontSize: 14, color: onSurfaceVariant)),
                      ],
                    ),
                  ],
                ),
                Container(
                  width: 48,
                  height: 48,
                  decoration: const BoxDecoration(color: primaryFixed, shape: BoxShape.circle),
                  child: const Icon(Icons.timer, color: primary),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 16),
        Row(
          children: [
            Expanded(
              child: _buildGlassCard(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      width: 32, height: 32,
                      decoration: const BoxDecoration(color: tertiaryFixed, shape: BoxShape.circle),
                      child: const Icon(Icons.calendar_today, color: tertiary, size: 18),
                    ),
                    const SizedBox(height: 8),
                    Text('$totalHadir', style: GoogleFonts.plusJakartaSans(fontSize: 24, fontWeight: FontWeight.bold, color: onBackground)),
                    Text('Hari Hadir', style: GoogleFonts.plusJakartaSans(fontSize: 12, fontWeight: FontWeight.w600, color: onSurfaceVariant)),
                  ],
                ),
              ),
            ),
            const SizedBox(width: 16),
            Expanded(
              child: _buildGlassCard(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      width: 32, height: 32,
                      decoration: const BoxDecoration(color: secondaryFixed, shape: BoxShape.circle),
                      child: const Icon(Icons.menu_book, color: secondary, size: 18),
                    ),
                    const SizedBox(height: 8),
                    Text('$totalJurnal', style: GoogleFonts.plusJakartaSans(fontSize: 24, fontWeight: FontWeight.bold, color: onBackground)),
                    Text('Total Jurnal', style: GoogleFonts.plusJakartaSans(fontSize: 12, fontWeight: FontWeight.w600, color: onSurfaceVariant)),
                  ],
                ),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildQuoteCardUI() {
    final q = _quote;
    return _buildGlassCard(
      padding: EdgeInsets.zero,
      child: Container(
        padding: const EdgeInsets.all(20),
        decoration: BoxDecoration(
          gradient: LinearGradient(colors: [primaryFixed.withValues(alpha: 0.3), Colors.transparent]),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: 40, height: 40,
              decoration: const BoxDecoration(color: primaryFixed, shape: BoxShape.circle),
              child: const Icon(Icons.lightbulb, color: primary, size: 20),
            ),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Daily Insight', style: GoogleFonts.plusJakartaSans(fontSize: 16, fontWeight: FontWeight.w600, color: onBackground)),
                  const SizedBox(height: 4),
                  Text('"${q['text']}"', style: GoogleFonts.plusJakartaSans(fontSize: 14, fontStyle: FontStyle.italic, color: onSurfaceVariant)),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
