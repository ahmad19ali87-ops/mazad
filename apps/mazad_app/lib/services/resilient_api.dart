import '../i18n/l10n.dart';
import 'dart:async';
import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

/// Resilient HTTP & Caching Layer designed to withstand hosting congestion
/// and brief network drops without ever crashing the mobile client.
class ResilientApi {
  static const Duration defaultTimeout = Duration(seconds: 12);

  static Future<http.Response?> getWithRetry(
    Uri uri, {
    Map<String, String>? headers,
    int maxRetries = 2,
  }) async {
    int attempt = 0;
    while (attempt <= maxRetries) {
      try {
        final res = await http
            .get(uri, headers: headers)
            .timeout(defaultTimeout);

        // Retry only on transient gateway/rate-limit errors
        if (res.statusCode == 502 ||
            res.statusCode == 503 ||
            res.statusCode == 504 ||
            res.statusCode == 429) {
          if (attempt < maxRetries) {
            attempt++;
            await Future.delayed(Duration(milliseconds: 500 * attempt));
            continue;
          }
        }
        return res;
      } catch (e) {
        if (attempt < maxRetries) {
          attempt++;
          await Future.delayed(Duration(milliseconds: 450 * attempt));
          continue;
        }
        debugPrint('ResilientApi GET failed ($uri): $e');
        return null;
      }
    }
    return null;
  }

  static Future<void> saveCache(String key, dynamic jsonValue) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString('cache_$key', jsonEncode(jsonValue));
    } catch (_) {}
  }

  static Future<dynamic> readCache(String key) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final raw = prefs.getString('cache_$key');
      if (raw != null && raw.isNotEmpty) {
        return jsonDecode(raw);
      }
    } catch (_) {}
    return null;
  }
}

/// Manages real-time foreground/background notification polling + local OS alerts
/// so notifications arrive even when the user is outside the app.
class AppNotificationService {
  static final FlutterLocalNotificationsPlugin _plugin =
      FlutterLocalNotificationsPlugin();
  static bool _initialized = false;
  static Timer? _pollTimer;
  static final ValueNotifier<int> unreadCount = ValueNotifier<int>(0);

  static const String _channelId = 'mazad_syria_alerts';
  static const String _channelName = 'إشعارات صفقه Safqah';

  static VoidCallback? _onTap;

  static Future<void> init({VoidCallback? onNotificationTap}) async {
    _onTap = onNotificationTap;
    if (_initialized) return;
    _initialized = true;

    try {
      const androidInit = AndroidInitializationSettings('@mipmap/ic_launcher');
      // iOS permission is requested below, after the first frame
      const iosInit = DarwinInitializationSettings(
        requestAlertPermission: false,
        requestBadgePermission: false,
        requestSoundPermission: false,
      );
      const initSettings = InitializationSettings(android: androidInit, iOS: iosInit);
      await _plugin.initialize(
        settings: initSettings,
        onDidReceiveNotificationResponse: (_) {
          _onTap?.call();
        },
      );

      final androidImpl = _plugin
          .resolvePlatformSpecificImplementation<
              AndroidFlutterLocalNotificationsPlugin>();

      final channel = AndroidNotificationChannel(
        _channelId,
        _channelName,
        description: tr('إشعارات العروض والمتابعات ورسائل الإدارة'),
        importance: Importance.high,
        playSound: true,
        enableVibration: true,
      );
      await androidImpl?.createNotificationChannel(channel);

      // Request Android 13+ permission slightly after first frame so startup never stalls
      Future.delayed(const Duration(milliseconds: 1200), () async {
        try {
          await androidImpl?.requestNotificationsPermission();
          await _plugin
              .resolvePlatformSpecificImplementation<
                  IOSFlutterLocalNotificationsPlugin>()
              ?.requestPermissions(alert: true, badge: true, sound: true);
        } catch (_) {}
      });
    } catch (e) {
      debugPrint('Notification init error: $e');
    }
  }

  static void startPolling({required String baseUrl, required String? Function() tokenGetter}) {
    _pollTimer?.cancel();
    checkFeedNow(baseUrl: baseUrl, token: tokenGetter());
    _pollTimer = Timer.periodic(const Duration(seconds: 40), (_) {
      checkFeedNow(baseUrl: baseUrl, token: tokenGetter());
    });
  }

  static void stopPolling() {
    _pollTimer?.cancel();
    _pollTimer = null;
  }

  static Future<List<dynamic>> checkFeedNow({
    required String baseUrl,
    String? token,
    bool suppressOsBanner = false,
  }) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final lastSeenBroadcastId = prefs.getInt('last_seen_broadcast_id') ?? 0;
      final lastSeenUserNotifId = prefs.getInt('last_seen_user_notif_id') ?? 0;
      // Set by PushService once the server delivers banners through Firebase
      final pushActive = prefs.getBool('push_active') ?? false;

      final uri = Uri.parse('$baseUrl/notifications/feed')
          .replace(queryParameters: {'since_broadcast_id': '0'});

      final headers = <String, String>{
        'Accept': 'application/json',
        if (token != null && token.isNotEmpty) 'Authorization': 'Bearer $token',
      };

      final res = await ResilientApi.getWithRetry(uri, headers: headers, maxRetries: 1);
      if (res == null || res.statusCode != 200) {
        final cached = await ResilientApi.readCache('notifications_feed');
        return cached is List ? cached : [];
      }

      final decoded = jsonDecode(res.body);
      if (decoded is! Map || decoded['success'] != true) return [];

      final items = decoded['data'] as List<dynamic>? ?? [];
      final latestBroadcastId = (decoded['latest_broadcast_id'] as num?)?.toInt() ?? lastSeenBroadcastId;
      final unread = (decoded['unread_count'] as num?)?.toInt() ?? 0;
      unreadCount.value = unread;

      await ResilientApi.saveCache('notifications_feed', items);

      int maxUserNotifId = lastSeenUserNotifId;
      int alertsTriggered = 0;

      for (final raw in items) {
        if (raw is! Map) continue;
        final feedKey = raw['feed_key']?.toString() ?? '';
        final itemId = (raw['id'] as num?)?.toInt() ?? 0;
        final isRead = raw['is_read'] == true;
        final title = raw['title']?.toString() ?? tr('إشعار جديد من صفقه Safqah');
        final message = raw['message']?.toString() ?? '';

        final isNewPersonal = feedKey.startsWith('user_') && !isRead && itemId > lastSeenUserNotifId;
        final isNewBroadcast = !feedKey.startsWith('user_') && itemId > lastSeenBroadcastId;

        if (!suppressOsBanner && !pushActive && (isNewPersonal || isNewBroadcast) && alertsTriggered < 2) {
          await showLocalAlert(
            id: (DateTime.now().millisecondsSinceEpoch % 100000) + alertsTriggered,
            title: title,
            body: message,
          );
          alertsTriggered++;
        }

        if (feedKey.startsWith('user_') && itemId > maxUserNotifId) {
          maxUserNotifId = itemId;
        }
      }

      if (latestBroadcastId > lastSeenBroadcastId) {
        await prefs.setInt('last_seen_broadcast_id', latestBroadcastId);
      }
      if (maxUserNotifId > lastSeenUserNotifId) {
        await prefs.setInt('last_seen_user_notif_id', maxUserNotifId);
      }

      return items;
    } catch (e) {
      debugPrint('Notification feed poll error: $e');
      return [];
    }
  }

  static Future<void> showLocalAlert({
    required int id,
    required String title,
    required String body,
  }) async {
    try {
      final androidDetails = AndroidNotificationDetails(
        _channelId,
        _channelName,
        channelDescription: tr('إشعارات العروض والمتابعات ورسائل الإدارة'),
        importance: Importance.high,
        priority: Priority.high,
        playSound: true,
        enableVibration: true,
      );
      await _plugin.show(
        id: id,
        title: title,
        body: body,
        notificationDetails: NotificationDetails(
          android: androidDetails,
          iOS: DarwinNotificationDetails(),
        ),
      );
    } catch (e) {
      debugPrint('Show local notification error: $e');
    }
  }
}
