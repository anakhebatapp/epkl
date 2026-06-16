import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:timezone/timezone.dart' as tz;
import 'package:timezone/data/latest_all.dart' as tzdata;

class NotificationService {
  static final NotificationService _instance = NotificationService._();
  factory NotificationService() => _instance;
  NotificationService._();

  final FlutterLocalNotificationsPlugin _plugin = FlutterLocalNotificationsPlugin();

  Future<void> init() async {
    tzdata.initializeTimeZones();

    const androidSettings = AndroidInitializationSettings('@mipmap/ic_launcher');
    const initSettings = InitializationSettings(android: androidSettings);

    await _plugin.initialize(settings: initSettings);

    // Request notification permission (Android 13+)
    final androidPlugin = _plugin.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();
    await androidPlugin?.requestNotificationsPermission();
  }

  Future<void> scheduleDailyReminders() async {
    await _plugin.cancelAll();

    // Reminder jam 07:00 — Presensi Masuk
    await _scheduleDailyNotification(
      id: 1,
      hour: 7,
      minute: 0,
      title: '⏰ Waktunya Presensi!',
      body: 'Jangan lupa absen masuk PKL hari ini ya. Semangat! 💪',
    );

    // Reminder jam 15:30 — Presensi Pulang
    await _scheduleDailyNotification(
      id: 2,
      hour: 15,
      minute: 30,
      title: '🏠 Sudah Waktunya Pulang!',
      body: 'Jangan lupa absen pulang dan isi jurnal harian kamu ya.',
    );

    // Reminder jam 19:00 — Jurnal
    await _scheduleDailyNotification(
      id: 3,
      hour: 19,
      minute: 0,
      title: '📝 Jurnal Belum Diisi!',
      body: 'Yuk isi jurnal harian PKL sebelum tidur. Dokumentasikan aktivitasmu!',
    );
  }

  Future<void> _scheduleDailyNotification({
    required int id,
    required int hour,
    required int minute,
    required String title,
    required String body,
  }) async {
    final jakarta = tz.getLocation('Asia/Jakarta');
    final now = tz.TZDateTime.now(jakarta);
    var scheduled = tz.TZDateTime(jakarta, now.year, now.month, now.day, hour, minute);

    if (scheduled.isBefore(now)) {
      scheduled = scheduled.add(const Duration(days: 1));
    }

    await _plugin.zonedSchedule(
      id: id,
      scheduledDate: scheduled,
      notificationDetails: const NotificationDetails(
        android: AndroidNotificationDetails(
          'epkl_reminders',
          'Pengingat PKL',
          channelDescription: 'Pengingat harian presensi & jurnal PKL',
          importance: Importance.high,
          priority: Priority.high,
          playSound: true,
          enableVibration: true,
        ),
      ),
      title: title,
      body: body,
      androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle,
      matchDateTimeComponents: DateTimeComponents.time,
    );
  }

  Future<void> cancelAll() async {
    await _plugin.cancelAll();
  }
}
