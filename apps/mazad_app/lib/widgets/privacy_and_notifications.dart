import '../i18n/l10n.dart';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:url_launcher/url_launcher.dart';
import '../services/resilient_api.dart';
import 'shimmer_cards.dart';

/// Shared Privacy Policy, Terms & Developer Attribution Page
class PrivacyPolicyView extends StatelessWidget {
  final String privacyText;
  final String termsText;
  final String developerName;
  final String developerUrl;
  final String appVersion;
  final VoidCallback onBack;

  const PrivacyPolicyView({
    super.key,
    required this.privacyText,
    required this.termsText,
    required this.developerName,
    required this.developerUrl,
    this.appVersion = '1.0.0+1',
    required this.onBack,
  });

  Future<void> _openDevSite() async {
    final uri = Uri.tryParse(developerUrl);
    if (uri != null) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  @override
  Widget build(BuildContext context) {
    const maroon = Color(0xFF8B1D30);
    const amber = Color(0xFFF59E0B);

    return Column(
      children: [
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
          decoration: BoxDecoration(
            color: Colors.white,
            border: Border(bottom: BorderSide(color: Colors.grey.shade200)),
          ),
          child: Row(
            children: [
              InkWell(
                onTap: onBack,
                borderRadius: BorderRadius.circular(8),
                child: Container(
                  padding: const EdgeInsets.all(6),
                  decoration: BoxDecoration(color: Colors.grey.shade100, borderRadius: BorderRadius.circular(8)),
                  child: Icon(Icons.arrow_back_rounded, size: 18, color: maroon),
                ),
              ),
              const SizedBox(width: 10),
              Text(
                tr('سياسة الخصوصية ومعلومات المطور'),
                style: TextStyle(fontWeight: FontWeight.w900, fontSize: 14),
              ),
            ],
          ),
        ),
        Expanded(
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Container(
                padding: const EdgeInsets.all(18),
                decoration: BoxDecoration(
                  gradient: const LinearGradient(
                    colors: [maroon, Color(0xFF5E0F1C)],
                    begin: Alignment.topRight,
                    end: Alignment.bottomLeft,
                  ),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Column(
                  children: [
                    Icon(Icons.shield_rounded, color: amber, size: 38),
                    SizedBox(height: 8),
                    Text(
                      tr('سياسة الخصوصية وحماية البيانات'),
                      style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 16),
                    ),
                    SizedBox(height: 4),
                    Text(
                      tr('نلتزم بأعلى معايير الأمان والشفافية لحماية بيانات مستخدمي صفقه Safqah'),
                      textAlign: TextAlign.center,
                      style: TextStyle(color: Colors.white70, fontSize: 11),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 14),
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(18),
                  border: Border.all(color: Colors.grey.shade200),
                ),
                child: Text(
                  privacyText,
                  style: const TextStyle(fontSize: 12.5, height: 1.75, color: Colors.black87),
                ),
              ),
              const SizedBox(height: 14),
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(18),
                  border: Border.all(color: Colors.grey.shade200),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Icon(Icons.gavel_rounded, color: maroon, size: 18),
                        SizedBox(width: 6),
                        Text(tr('تعليمات وشروط الاستخدام'), style: TextStyle(fontWeight: FontWeight.w900, fontSize: 13)),
                      ],
                    ),
                    const Divider(),
                    Text(
                      termsText,
                      style: const TextStyle(fontSize: 12, height: 1.7, color: Colors.black87),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              // Developer Attribution Card
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: const Color(0xFF0F172A),
                  borderRadius: BorderRadius.circular(18),
                ),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: amber.withValues(alpha: 0.18),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Icon(Icons.code_rounded, color: amber, size: 24),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(tr('تطوير وهندسة البرمجيات'), style: TextStyle(color: Colors.white54, fontSize: 10)),
                          Text(
                            tr('المطور: {0} • الإصدار v{1}', [developerName, appVersion]),
                            style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w900, fontSize: 12.5),
                          ),
                          InkWell(
                            onTap: _openDevSite,
                            child: Text(
                              developerUrl.replaceAll('https://', '').replaceAll('http://', ''),
                              style: const TextStyle(
                                color: amber,
                                fontSize: 12,
                                fontWeight: FontWeight.bold,
                                decoration: TextDecoration.underline,
                                decorationColor: amber,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    ElevatedButton(
                      onPressed: _openDevSite,
                      style: ElevatedButton.styleFrom(
                        backgroundColor: maroon,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                      child: Text(tr('الموقع'), style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

/// Notifications & Admin Broadcasts Feed View inside Persistent Shell
class NotificationsView extends StatefulWidget {
  final String baseUrl;
  final String? authToken;
  final VoidCallback onBack;
  final void Function(int ticketId) onOpenTicket;
  final void Function(String actionUrl) onOpenListing;

  const NotificationsView({
    super.key,
    required this.baseUrl,
    required this.authToken,
    required this.onBack,
    required this.onOpenTicket,
    required this.onOpenListing,
  });

  @override
  State<NotificationsView> createState() => _NotificationsViewState();
}

class _NotificationsViewState extends State<NotificationsView> {
  List<dynamic> _items = [];
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _loadNotifications();
  }

  Future<void> _loadNotifications() async {
    setState(() => _loading = true);
    //جديد الاشعارات
    try {
    await http.get(
      Uri.parse('${widget.baseUrl}/notifications'),
      headers: {
        'Accept': 'application/json',
        if (widget.authToken != null)
          'Authorization': 'Bearer ${widget.authToken}',
      },
    );
  } catch (_) {}
    final data = await AppNotificationService.checkFeedNow(
      baseUrl: widget.baseUrl,
      token: widget.authToken,
      suppressOsBanner: true,
    );
    if (mounted) {
      setState(() {
        _items = data;
        _loading = false;
      });
      //تصفير الاشعــــــارات
        AppNotificationService.unreadCount.value = 0;
    }
  }

  @override
  Widget build(BuildContext context) {
    const maroon = Color(0xFF8B1D30);
    return Column(
      children: [
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
          decoration: BoxDecoration(
            color: Colors.white,
            border: Border(bottom: BorderSide(color: Colors.grey.shade200)),
          ),
          child: Row(
            children: [
              InkWell(
                onTap: widget.onBack,
                borderRadius: BorderRadius.circular(8),
                child: Container(
                  padding: const EdgeInsets.all(6),
                  decoration: BoxDecoration(color: Colors.grey.shade100, borderRadius: BorderRadius.circular(8)),
                  child: Icon(Icons.arrow_back_rounded, size: 18, color: maroon),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  tr('الإشعارات والتنبيهات الرسمية'),
                  style: TextStyle(fontWeight: FontWeight.w900, fontSize: 14),
                ),
              ),
              IconButton(
                icon: const Icon(Icons.refresh_rounded, size: 20, color: maroon),
                onPressed: _loadNotifications,
              ),
            ],
          ),
        ),
        Expanded(
          child: _loading
              ? const ListingsFeedShimmer(itemCount: 4)
              : RefreshIndicator(
                  onRefresh: _loadNotifications,
                  color: maroon,
                  child: _items.isEmpty
                      ? ListView(
                          children: [
                            SizedBox(height: 80),
                            Icon(Icons.notifications_none_rounded, size: 54, color: Colors.grey),
                            SizedBox(height: 10),
                            Text(
                              tr('لا توجد إشعارات جديدة حالياً'),
                              textAlign: TextAlign.center,
                              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                            ),
                            SizedBox(height: 4),
                            Text(
                              tr('ستصلك إشعارات الإدارة والتنبيهات هنا وعلى هاتفك مباشرة حتى خارج التطبيق'),
                              textAlign: TextAlign.center,
                              style: TextStyle(fontSize: 11, color: Colors.grey),
                            ),
                          ],
                        )
                      : ListView.builder(
                          padding: const EdgeInsets.all(14),
                          itemCount: _items.length,
                          itemBuilder: (context, idx) {
                            final item = _items[idx];
                            final isBroadcast = item['type'] == 'admin_broadcast';
                            // admin links (/admin/...) stay on the website
                            final ticketId = int.tryParse(
                              RegExp(r'^/support/(\d+)$').firstMatch(item['action_url']?.toString() ?? '')?.group(1) ?? '',
                            );
                            final card = Container(
                              margin: const EdgeInsets.only(bottom: 10),
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(14),
                                border: Border.all(
                                  color: isBroadcast ? maroon.withValues(alpha: 0.25) : Colors.grey.shade200,
                                ),
                              ),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  CircleAvatar(
                                    radius: 20,
                                    backgroundColor: isBroadcast
                                        ? maroon.withValues(alpha: 0.1)
                                        : Colors.amber.withValues(alpha: 0.15),
                                    child: Icon(
                                      isBroadcast
                                          ? Icons.campaign_rounded
                                          : switch (item['type']) {
                                              'new_follower' => Icons.person_add_alt_1_rounded,
                                              'welcome' => Icons.celebration_rounded,
                                              _ => Icons.notifications_active_rounded,
                                            },
                                      color: isBroadcast ? maroon : Colors.amber.shade800,
                                      size: 20,
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          item['title']?.toString() ?? tr('تنبيه'),
                                          style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 13),
                                        ),
                                        const SizedBox(height: 4),
                                        Text(
                                          item['message']?.toString() ?? '',
                                          style: const TextStyle(fontSize: 12, color: Colors.black87, height: 1.4),
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                            );
                            final actionUrl = item['action_url']?.toString() ?? '';
                            final isListing = RegExp(r'/listings/[^/]+$|^/my-listings$|^/sellers/\d+$').hasMatch(actionUrl);
                            if (ticketId == null && !isListing) return card;
                            return GestureDetector(
                              onTap: () => ticketId != null
                                  ? widget.onOpenTicket(ticketId)
                                  : widget.onOpenListing(actionUrl),
                              child: card,
                            );
                          },
                        ),
                ),
        ),
      ],
    );
  }
}
