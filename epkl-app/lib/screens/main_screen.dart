import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:share_plus/share_plus.dart';

import '../core/theme/app_theme.dart';
import 'dashboard_screen.dart';
import 'attendance_screen.dart';
import 'journal_list_screen.dart';
import 'attendance_history_screen.dart';

class MainScreen extends StatefulWidget {
  final int initialIndex;
  
  const MainScreen({super.key, this.initialIndex = 0});

  @override
  State<MainScreen> createState() => _MainScreenState();
}

class _MainScreenState extends State<MainScreen> {
  late int _currentIndex;

  @override
  void initState() {
    super.initState();
    _currentIndex = widget.initialIndex;
  }

  void _onNavTapped(int index) {
    if (index == 1) {
      // Push AttendanceScreen as a separate route so camera lifecycle is clean
      Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => const AttendanceScreen()),
      ).then((result) {
        // After camera screen is fully disposed, handle share
        if (result is Map<String, dynamic>) {
          Future.delayed(const Duration(milliseconds: 800), () {
            final photoPath = result['photoPath'] as String?;
            final shareText = result['shareText'] as String? ?? '';
            try {
              if (photoPath != null) {
                Share.shareXFiles(
                  [XFile(photoPath)],
                  text: shareText,
                  subject: 'Presensi PKL',
                );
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
      return;
    }
    if (_currentIndex == index) return;
    setState(() {
      _currentIndex = index;
    });
  }

  Widget get _currentScreen {
    switch (_currentIndex) {
      case 0:
        return DashboardScreen(onSwitchTab: _onNavTapped);
      case 2:
        return const JournalListScreen();
      case 3:
        return const AttendanceHistoryScreen();
      default:
        return DashboardScreen(onSwitchTab: _onNavTapped);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: _currentScreen,
      bottomNavigationBar: Container(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        decoration: BoxDecoration(
          color: Colors.white,
          border: Border(top: BorderSide(color: AppTheme.border.withValues(alpha: 0.5))),
          boxShadow: [
            BoxShadow(color: AppTheme.primary.withValues(alpha: 0.05), blurRadius: 10, offset: const Offset(0, -4)),
          ],
        ),
        child: SafeArea(
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceAround,
            children: [
              _buildNavItem(0, Icons.dashboard, 'Dashboard'),
              _buildNavItem(1, Icons.fingerprint, 'Presensi'),
              _buildNavItem(2, Icons.edit_note, 'Jurnal'),
              _buildNavItem(3, Icons.history, 'Riwayat'),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildNavItem(int index, IconData icon, String label) {
    final isSelected = _currentIndex == index;
    return GestureDetector(
      onTap: () => _onNavTapped(index),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
        decoration: BoxDecoration(
          color: isSelected ? AppTheme.primary.withValues(alpha: 0.1) : Colors.transparent,
          borderRadius: BorderRadius.circular(16),
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, color: isSelected ? AppTheme.primary : Colors.grey.shade400, size: 24),
            const SizedBox(height: 4),
            Text(
              label,
              style: GoogleFonts.plusJakartaSans(
                fontSize: 10,
                fontWeight: FontWeight.w600,
                color: isSelected ? AppTheme.primary : Colors.grey.shade500,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
