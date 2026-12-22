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
        title: const Text('إبلاغ عن محتوى', style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Wrap(
                spacing: 8,
                children: [
                  for (final entry in _reportReasons.entries)
                    ChoiceChip(
                      label: Text(entry.value, style: const TextStyle(fontSize: 11)),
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
                decoration: const InputDecoration(hintText: 'تفاصيل (اختياري)', border: OutlineInputBorder()),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('إلغاء')),
          TextButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('إرسال البلاغ')),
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
  if (context.mounted) _notify(context, res['message']?.toString() ?? 'تعذر إرسال البلاغ');
}

/// Asks for confirmation, then blocks the user. Returns true on success.
Future<bool> confirmAndBlock(BuildContext context, SupportApi api, int userId) async {
  final confirmed = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      title: const Text('حظر هذا المستخدم؟', style: TextStyle(fontSize: 15)),
      content: const Text('لن تظهر لك إعلاناته ولا تعليقاته.'),
      actions: [
        TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('إلغاء')),
        TextButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('حظر')),
      ],
    ),
  );
  if (confirmed != true) return false;

  final res = await api.post('/users/$userId/block');
  if (context.mounted) _notify(context, res['message']?.toString() ?? 'تعذر الحظر');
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
    _notify(context, res['message']?.toString() ?? 'تعذر إلغاء الحظر');
    _load();
  }

  Widget _buildBody() {
    if (_loading) return const Center(child: CircularProgressIndicator(color: _maroon));
    if (_error != null) return Center(child: Text(_error!));
    if (_users.isEmpty) return const Center(child: Text('لم تحظر أحداً'));

    return ListView(
      children: [
        for (final user in _users)
          ListTile(
            title: Text(user['name']?.toString() ?? 'مستخدم'),
            trailing: TextButton(
              onPressed: () => _unblock((user['id'] as num).toInt()),
              child: const Text('إلغاء الحظر'),
            ),
          ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('المستخدمون المحظورون', style: TextStyle(fontSize: 15)),
        backgroundColor: Colors.white,
        foregroundColor: _maroon,
      ),
      body: _buildBody(),
    );
  }
}
