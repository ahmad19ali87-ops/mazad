import '../i18n/l10n.dart';
import 'package:flutter/material.dart';
import 'support_tickets.dart';

const Color _maroon = Color(0xFF8B1D30);

const Map<String, String> _reportReasons = {
  'fraud': 'احتيال أو إعلان وهمي',
  'offensive': 'محتوى مسيء',
  'prohibited': 'سلعة أو خدمة ممنوعة',
  'spam': 'تكرار أو إزعاج',
  'other': 'سبب آخر',
};

void _notify(BuildContext context, String text) {
  ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(text)));
}

/// Report a listing, or one of its comments when [commentId] is given
Future<void> showReportDialog(
  BuildContext context,
  SupportApi api, {
  required int listingId,
  int? commentId,
}) async {
  var reason = _reportReasons.keys.first;
  var details = '';

  final send = await showDialog<bool>(
    context: context,
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setDialogState) => AlertDialog(
        title: Text(tr('إبلاغ عن محتوى'), style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Wrap(
                spacing: 8,
                children: [
                  for (final entry in _reportReasons.entries)
                    ChoiceChip(
                      label: Text(tr(entry.value), style: const TextStyle(fontSize: 11)),
                      selected: reason == entry.key,
                      onSelected: (_) => setDialogState(() => reason = entry.key),
                    ),
                ],
              ),
              const SizedBox(height: 10),
              TextField(
                maxLength: 1000,
                maxLines: 3,
                onChanged: (value) => details = value,
                decoration: InputDecoration(hintText: tr('تفاصيل (اختياري)'), border: OutlineInputBorder()),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(tr('إلغاء'))),
          TextButton(onPressed: () => Navigator.pop(ctx, true), child: Text(tr('إرسال البلاغ'))),
        ],
      ),
    ),
  );
  if (send != true) return;

  final res = await api.post('/reports', {
    'listing_id': listingId,
    'comment_id': ?commentId,
    'reason': reason,
    'details': details.trim(),
  });
  if (context.mounted) _notify(context, serverText(res['message']) ?? tr('تعذر إرسال البلاغ'));
}

/// Asks for confirmation, then blocks the user. Returns true on success.
Future<bool> confirmAndBlock(BuildContext context, SupportApi api, int userId) async {
  final confirmed = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      title: Text(tr('حظر هذا المستخدم؟'), style: TextStyle(fontSize: 15)),
      content: Text(tr('لن تظهر لك إعلاناته ولا تعليقاته.')),
      actions: [
        TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(tr('إلغاء'))),
        TextButton(onPressed: () => Navigator.pop(ctx, true), child: Text(tr('حظر'))),
      ],
    ),
  );
  if (confirmed != true) return false;

  final res = await api.post('/users/$userId/block');
  if (context.mounted) _notify(context, serverText(res['message']) ?? tr('تعذر الحظر'));
  return res['success'] == true;
}

/// List of blocked users with an unblock button
class BlockedUsersScreen extends StatefulWidget {
  final SupportApi api;

  const BlockedUsersScreen({super.key, required this.api});

  @override
  State<BlockedUsersScreen> createState() => _BlockedUsersScreenState();
}

class _BlockedUsersScreenState extends State<BlockedUsersScreen> {
  List<dynamic> _users = [];
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final res = await widget.api.get('/blocks');
    if (!mounted) return;
    setState(() {
      _loading = false;
      if (res['success'] == true) {
        _users = res['data'] as List<dynamic>? ?? [];
        _error = null;
      } else {
        _error = res['message']?.toString();
      }
    });
  }

  Future<void> _unblock(int userId) async {
    final res = await widget.api.post('/users/$userId/unblock');
    if (!mounted) return;
    _notify(context, serverText(res['message']) ?? tr('تعذر إلغاء الحظر'));
    _load();
  }

  Widget _buildBody() {
    if (_loading) return const Center(child: CircularProgressIndicator(color: _maroon));
    if (_error != null) return Center(child: Text(_error!));
    if (_users.isEmpty) return Center(child: Text(tr('لم تحظر أحداً')));

    return ListView(
      children: [
        for (final user in _users)
          ListTile(
            title: Text(user['name']?.toString() ?? tr('مستخدم')),
            trailing: TextButton(
              onPressed: () => _unblock((user['id'] as num).toInt()),
              child: Text(tr('إلغاء الحظر')),
            ),
          ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(tr('المستخدمون المحظورون'), style: TextStyle(fontSize: 15)),
        backgroundColor: Colors.white,
        foregroundColor: _maroon,
      ),
      body: _buildBody(),
    );
  }
}
