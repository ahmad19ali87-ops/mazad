import 'package:flutter/material.dart';
import '../i18n/l10n.dart';
import 'support_tickets.dart';

const Color _maroon = Color(0xFF8B1D30);

/// Saves the current search so the server notifies the user of new matches.
Future<void> saveSearchAlert(BuildContext context, SupportApi api, Map<String, dynamic> criteria) async {
  final messenger = ScaffoldMessenger.of(context);
  if (!api.headers.containsKey('Authorization')) {
    messenger.showSnackBar(SnackBar(content: Text(tr('سجّل الدخول لتصلك تنبيهات هذا البحث'))));
    return;
  }
  final res = await api.post('/saved-searches', criteria);
  messenger.showSnackBar(SnackBar(
    content: Text(res['success'] == true
        ? tr('سننبهك عند نشر إعلان جديد يطابق هذا البحث.')
        : (res['message']?.toString() ?? tr('تعذر تنفيذ الطلب.'))),
  ));
}

class SavedSearchesScreen extends StatefulWidget {
  final SupportApi api;

  const SavedSearchesScreen({super.key, required this.api});

  @override
  State<SavedSearchesScreen> createState() => _SavedSearchesScreenState();
}

class _SavedSearchesScreenState extends State<SavedSearchesScreen> {
  List<dynamic> _items = [];
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final res = await widget.api.get('/saved-searches');
    if (!mounted) return;
    setState(() {
      _loading = false;
      _error = res['success'] == true ? null : res['message']?.toString();
      if (res['success'] == true) _items = res['data'] as List<dynamic>? ?? [];
    });
  }

  Future<void> _delete(dynamic id) async {
    final res = await widget.api.post('/saved-searches/$id/delete');
    if (res['success'] == true) await _load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(tr('تنبيهات البحث'), style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w900)),
        foregroundColor: _maroon,
        backgroundColor: Colors.white,
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator(color: _maroon))
          : RefreshIndicator(
              onRefresh: _load,
              color: _maroon,
              child: ListView(
                padding: const EdgeInsets.all(14),
                children: [
                  if (_error != null || _items.isEmpty)
                    Padding(
                      padding: const EdgeInsets.only(top: 60),
                      child: Text(
                        _error ?? tr('لا توجد تنبيهات بعد. ابحث أو افتح قسماً ثم اضغط «نبّهني».'),
                        textAlign: TextAlign.center,
                        style: const TextStyle(color: Colors.grey, fontSize: 13),
                      ),
                    ),
                  for (final item in _items)
                    Card(
                      color: Colors.white,
                      child: ListTile(
                        leading: const Icon(Icons.notifications_active_outlined, color: _maroon),
                        title: Text(item['label']?.toString() ?? '', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
                        trailing: IconButton(
                          icon: const Icon(Icons.delete_outline_rounded),
                          tooltip: tr('حذف'),
                          onPressed: () => _delete(item['id']),
                        ),
                      ),
                    ),
                ],
              ),
            ),
    );
  }
}
