import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import 'resilient_api.dart';

/// Firebase push notifications (Android only for now: iOS waits for the
/// Apple developer account). The polling in [AppNotificationService] stays as
/// the fallback whenever the device could not be registered.
class PushService {
  static String? _baseUrl;
  static String? Function()? _tokenGetter;
  static bool _listening = false;

  static Future<void> init({
    required String baseUrl,
    required String? Function() tokenGetter,
    required void Function(String? actionUrl) onOpen,
  }) async {
    if (!Platform.isAndroid) return;
    _baseUrl = baseUrl;
    _tokenGetter = tokenGetter;

    try {
      await Firebase.initializeApp();

      if (!_listening) {
        _listening = true;
        // App in front: Android shows nothing by itself, so show it locally
        FirebaseMessaging.onMessage.listen((message) async {
          final notification = message.notification;
          if (notification == null) return;
          await AppNotificationService.showLocalAlert(
            id: DateTime.now().millisecondsSinceEpoch % 100000,
            title: notification.title ?? '',
            body: notification.body ?? '',
            actionUrl: message.data['action_url']?.toString(),
          );
          await AppNotificationService.checkFeedNow(
            baseUrl: baseUrl,
            token: tokenGetter(),
            suppressOsBanner: true,
          );
        });
        FirebaseMessaging.onMessageOpenedApp.listen((message) => onOpen(message.data['action_url']?.toString()));
        // ignore: deprecated_member_use
        FirebaseMessaging.instance.onTokenRefresh.listen((_) => sync());

        final opened = await FirebaseMessaging.instance.getInitialMessage();
        if (opened != null) {
          onOpen(opened.data['action_url']?.toString());
        }
      }

      await sync();
    } catch (e) {
      debugPrint('Push init error: $e');
    }
  }

  /// Tells the server who this phone belongs to now (a user, or a guest).
  static Future<void> sync() async {
    final baseUrl = _baseUrl;
    if (!Platform.isAndroid || baseUrl == null) return;

    try {
      // ignore: deprecated_member_use
      final device = await FirebaseMessaging.instance.getToken().timeout(const Duration(seconds: 30));
      if (device == null) return;

      final session = _tokenGetter?.call();
      final res = await http
          .post(
            Uri.parse('$baseUrl/devices'),
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
              if (session != null && session.isNotEmpty) 'Authorization': 'Bearer $session',
            },
            body: jsonEncode({'token': device, 'platform': 'android'}),
          )
          .timeout(const Duration(seconds: 15));

      if (res.statusCode == 200) {
        // While the server pushes, polling must not show the same banner twice
        final prefs = await SharedPreferences.getInstance();
        await prefs.setBool('push_active', jsonDecode(res.body)['push_enabled'] == true);
      }
    } catch (e) {
      debugPrint('Push registration error: $e');
    }
  }
}
