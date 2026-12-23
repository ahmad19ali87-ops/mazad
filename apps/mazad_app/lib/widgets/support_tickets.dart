import '../i18n/l10n.dart';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

const Color _maroon = Color(0xFF8B1D30);

/// Small client for the /support endpoints
class SupportApi {
  final String baseUrl;
  final Map<String, String> headers;

  const SupportApi({required this.baseUrl, required this.headers});

  Future<Map<String, dynamic>> get(String path) =>
      _send(() => http.get(Uri.parse('$baseUrl$path'), headers: headers));

  Future<Map<String, dynamic>> post(String path, [Map<String, dynamic>? body]) =>
      _send(() => http.post(
            Uri.parse('$baseUrl$path'),
            headers: headers,
            body: jsonEncode(body ?? <String, dynamic>{}),
          ));

  // Always returns a map with `success`, and an Arabic `message` on failure
  Future<Map<String, dynamic>> _send(Future<http.Response> Function() request) async {
    try {
      final res = await request().timeout(const Duration(seconds: 15));
      if (res.statusCode == 401) {
        return {'success': false, 'message': tr('انتهت الجلسة، سجل الدخول من جديد.')};
      }
      if (res.statusCode == 429) {
        return {'success': false, 'message': tr('محاولات كثيرة، انتظر دقيقة ثم أعد المحاولة.')};
      }
      final decoded = jsonDecode(res.body);
      if (decoded is Map<String, dynamic>) {
        if (res.statusCode >= 200 && res.statusCode < 300) return decoded;
        return {'success': false, 'message': serverText(decoded['message']) ?? tr('تعذر تنفيذ الطلب.')};
      }
    } catch (e) {
      debugPrint('Support request error: $e');
    }
    return {'success': false, 'message': tr('تعذر الاتصال بالخادم، تحقق من الإنترنت.')};
  }
}

void _showMessage(BuildContext context, String text) {
  ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(text)));
}

String _formatDate(dynamic iso) {
  final date = DateTime.tryParse(iso?.toString() ?? '')?.toLocal();
  if (date == null) return '';
  String two(int v) => v.toString().padLeft(2, '0');
  return '${date.year}-${two(date.month)}-${two(date.day)} ${two(date.hour)}:${two(date.minute)}';
}

Widget _statusChip(Map<String, dynamic> ticket) {
  final status = ticket['status']?.toString();
  final color = status == 'open'
      ? Colors.amber.shade800
      : status == 'answered'
          ? Colors.green.shade700
          : Colors.blueGrey;
  return Container(
    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
    decoration: BoxDecoration(
      color: color.withValues(alpha: 0.12),
      borderRadius: BorderRadius.circular(20),
    ),
    child: Text(
      tr(ticket['status_label']?.toString() ?? ''),
      style: TextStyle(color: color, fontSize: 10, fontWeight: FontWeight.bold),
    ),
  );
}

Widget _header(BuildContext context, String title, {List<Widget> actions = const []}) {
  return Container(
    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
    decoration: BoxDecoration(
      color: Colors.white,
      border: Border(bottom: BorderSide(color: Colors.grey.shade200)),
    ),
    child: Row(
      children: [
        IconButton(
          icon: Icon((L10n.en ? Icons.arrow_back_rounded : Icons.arrow_forward_rounded), size: 20, color: _maroon),
          onPressed: () => Navigator.of(context).maybePop(),
        ),
        Expanded(
          child: Text(
            title,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 14),
          ),
        ),
        ...actions,
      ],
    ),
  );
}

InputDecoration _inputDecoration(String hint) => InputDecoration(
      hintText: hint,
      hintStyle: const TextStyle(fontSize: 12, color: Colors.grey),
      filled: true,
      fillColor: Colors.white,
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
    );

/// List of the user's tickets
class SupportTicketsScreen extends StatefulWidget {
  final SupportApi api;

  const SupportTicketsScreen({super.key, required this.api});

  @override
  State<SupportTicketsScreen> createState() => _SupportTicketsScreenState();
}

class _SupportTicketsScreenState extends State<SupportTicketsScreen> {
  List<dynamic> _tickets = [];
  Map<String, dynamic> _categories = {};
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final res = await widget.api.get('/support');
    if (!mounted) return;
    setState(() {
      _loading = false;
      if (res['success'] == true) {
        _error = null;
        _tickets = res['data'] as List<dynamic>? ?? [];
        _categories = res['categories'] as Map<String, dynamic>? ?? {};
      } else {
        _error = res['message']?.toString();
      }
    });
  }

  Future<void> _open(Widget page) async {
    await Navigator.of(context).push(MaterialPageRoute(builder: (_) => page));
    if (mounted) _load();
  }

  Widget _buildList() {
    if (_loading) return const Center(child: CircularProgressIndicator(color: _maroon));

    return RefreshIndicator(
      onRefresh: _load,
      color: _maroon,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(14, 14, 14, 90),
        children: [
          if (_error != null)
            Padding(
              padding: const EdgeInsets.only(top: 60),
              child: Text(_error!, textAlign: TextAlign.center, style: const TextStyle(color: Colors.red)),
            )
          else if (_tickets.isEmpty)
            Padding(
              padding: EdgeInsets.only(top: 70),
              child: Column(
                children: [
                  Icon(Icons.support_agent_rounded, size: 60, color: Colors.grey),
                  SizedBox(height: 10),
                  Text(tr('لا توجد تذاكر بعد'), style: TextStyle(fontWeight: FontWeight.bold)),
                  SizedBox(height: 4),
                  Text(tr('افتح تذكرة وسنرد عليك هنا'), style: TextStyle(fontSize: 12, color: Colors.grey)),
                ],
              ),
            ),
          for (final raw in _tickets)
            _buildTicket(raw as Map<String, dynamic>),
        ],
      ),
    );
  }

  Widget _buildTicket(Map<String, dynamic> ticket) {
    return Card(
      color: Colors.white,
      elevation: 0,
      margin: const EdgeInsets.only(bottom: 10),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(color: Colors.grey.shade200),
      ),
      child: ListTile(
        title: Text(
          ticket['subject']?.toString() ?? '',
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 13),
        ),
        subtitle: Text(
          '${ticket['number']} • ${tr(ticket['category']?.toString() ?? '')}',
          style: const TextStyle(fontSize: 11, color: Colors.grey),
        ),
        trailing: _statusChip(ticket),
        onTap: () => _open(SupportTicketScreen(api: widget.api, ticketId: (ticket['id'] as num).toInt())),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      floatingActionButton: _categories.isEmpty
          ? null
          : FloatingActionButton.extended(
              heroTag: 'new_support_ticket',
              backgroundColor: _maroon,
              foregroundColor: Colors.white,
              icon: const Icon(Icons.add_rounded),
              label: Text(tr('تذكرة جديدة')),
              onPressed: () => _open(NewSupportTicketScreen(api: widget.api, categories: _categories)),
            ),
      body: Column(
        children: [
          _header(context, tr('تذاكر الدعم الفني')),
          Expanded(child: _buildList()),
        ],
      ),
    );
  }
}

/// New ticket form
class NewSupportTicketScreen extends StatefulWidget {
  final SupportApi api;
  final Map<String, dynamic> categories;

  const NewSupportTicketScreen({super.key, required this.api, required this.categories});

  @override
  State<NewSupportTicketScreen> createState() => _NewSupportTicketScreenState();
}

class _NewSupportTicketScreenState extends State<NewSupportTicketScreen> {
  final _subject = TextEditingController();
  final _body = TextEditingController();
  late String _category = widget.categories.keys.first;
  bool _sending = false;

  @override
  void dispose() {
    _subject.dispose();
    _body.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_subject.text.trim().length < 5 || _body.text.trim().length < 10) {
      _showMessage(context, tr('اكتب عنواناً (5 أحرف) وتفاصيل (10 أحرف) على الأقل'));
      return;
    }
    setState(() => _sending = true);
    final res = await widget.api.post('/support', {
      'subject': _subject.text.trim(),
      'category': _category,
      'body': _body.text.trim(),
    });
    if (!mounted) return;
    setState(() => _sending = false);
    if (res['success'] == true) {
      _showMessage(context, tr('تم فتح تذكرتك، وسيصلك إشعار عند الرد'));
      Navigator.of(context).pop();
    } else {
      _showMessage(context, serverText(res['message']) ?? tr('تعذر الإرسال'));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Column(
        children: [
          _header(context, tr('تذكرة جديدة')),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Text(tr('نوع الطلب'), style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
                const SizedBox(height: 6),
                Wrap(
                  spacing: 8,
                  children: [
                    for (final entry in widget.categories.entries)
                      ChoiceChip(
                        label: Text(tr(entry.value.toString()), style: const TextStyle(fontSize: 11)),
                        selected: _category == entry.key,
                        onSelected: (_) => setState(() => _category = entry.key),
                      ),
                  ],
                ),
                const SizedBox(height: 14),
                TextField(controller: _subject, maxLength: 150, decoration: _inputDecoration(tr('عنوان التذكرة'))),
                const SizedBox(height: 8),
                TextField(
                  controller: _body,
                  maxLength: 3000,
                  minLines: 5,
                  maxLines: 10,
                  decoration: _inputDecoration(tr('اشرح طلبك أو المشكلة...')),
                ),
                const SizedBox(height: 12),
                ElevatedButton.icon(
                  onPressed: _sending ? null : _submit,
                  icon: const Icon(Icons.send_rounded),
                  label: Text(_sending ? tr('جاري الإرسال...') : tr('إرسال التذكرة')),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: _maroon,
                    foregroundColor: Colors.white,
                    minimumSize: const Size.fromHeight(46),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Conversation view of one ticket
class SupportTicketScreen extends StatefulWidget {
  final SupportApi api;
  final int ticketId;

  const SupportTicketScreen({super.key, required this.api, required this.ticketId});

  @override
  State<SupportTicketScreen> createState() => _SupportTicketScreenState();
}

class _SupportTicketScreenState extends State<SupportTicketScreen> {
  final _reply = TextEditingController();
  Map<String, dynamic>? _ticket;
  String? _error;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _run(() => widget.api.get('/support/${widget.ticketId}'));
  }

  @override
  void dispose() {
    _reply.dispose();
    super.dispose();
  }

  // Runs a request that returns the updated ticket
  Future<bool> _run(Future<Map<String, dynamic>> Function() request) async {
    setState(() => _busy = true);
    final res = await request();
    if (!mounted) return false;
    final ok = res['success'] == true;
    setState(() {
      _busy = false;
      if (ok) {
        _ticket = res['data'] as Map<String, dynamic>;
        _error = null;
      } else {
        _error = res['message']?.toString();
      }
    });
    if (!ok && _ticket != null) _showMessage(context, _error ?? tr('تعذر تنفيذ الطلب'));
    return ok;
  }

  Future<void> _send() async {
    final text = _reply.text.trim();
    if (text.length < 2) return;
    if (await _run(() => widget.api.post('/support/${widget.ticketId}/reply', {'body': text}))) {
      _reply.clear();
    }
  }

  Future<void> _close() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(tr('إغلاق التذكرة؟'), style: TextStyle(fontSize: 15)),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(tr('إلغاء'))),
          TextButton(onPressed: () => Navigator.pop(ctx, true), child: Text(tr('إغلاق'))),
        ],
      ),
    );
    if (confirmed == true && mounted) {
      await _run(() => widget.api.post('/support/${widget.ticketId}/close'));
    }
  }

  Widget _buildBubble(Map<String, dynamic> message) {
    final isAdmin = message['is_admin'] == true;
    return Align(
      alignment: isAdmin ? AlignmentDirectional.centerEnd : AlignmentDirectional.centerStart,
      child: Container(
        constraints: BoxConstraints(maxWidth: MediaQuery.of(context).size.width * 0.82),
        margin: const EdgeInsets.only(bottom: 10),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: isAdmin ? _maroon : Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: isAdmin ? _maroon : Colors.grey.shade300),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              tr('{0}  {1}', [isAdmin ? tr('إدارة صفقه') : tr('أنت'), _formatDate(message['created_at'])]),
              style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: isAdmin ? Colors.amber : _maroon),
            ),
            const SizedBox(height: 5),
            SelectableText(
              message['body']?.toString() ?? '',
              style: TextStyle(fontSize: 13, height: 1.5, color: isAdmin ? Colors.white : Colors.black87),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildBody() {
    final ticket = _ticket;
    if (ticket == null) {
      return Center(
        child: _busy
            ? const CircularProgressIndicator(color: _maroon)
            : Text(_error ?? tr('تعذر تحميل التذكرة')),
      );
    }

    final messages = ticket['messages'] as List<dynamic>? ?? [];
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(14, 10, 14, 0),
          child: Row(
            children: [
              Expanded(
                child: Text(
                  '${ticket['number']} • ${tr(ticket['category']?.toString() ?? '')}',
                  style: const TextStyle(fontSize: 11, color: Colors.grey),
                ),
              ),
              _statusChip(ticket),
            ],
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: () => _run(() => widget.api.get('/support/${widget.ticketId}')),
            color: _maroon,
            child: ListView(
              padding: const EdgeInsets.all(14),
              children: [for (final m in messages) _buildBubble(m as Map<String, dynamic>)],
            ),
          ),
        ),
        if (ticket['status'] == 'closed')
          Padding(
            padding: EdgeInsets.all(16),
            child: Text(tr('هذه التذكرة مغلقة'), style: TextStyle(color: Colors.grey)),
          )
        else
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 0, 12, 12),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _reply,
                    minLines: 1,
                    maxLines: 4,
                    decoration: _inputDecoration(tr('اكتب ردك...')),
                  ),
                ),
                const SizedBox(width: 8),
                IconButton.filled(
                  style: IconButton.styleFrom(backgroundColor: _maroon, foregroundColor: Colors.white),
                  onPressed: _busy ? null : _send,
                  icon: const Icon(Icons.send_rounded),
                ),
              ],
            ),
          ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final ticket = _ticket;
    return Scaffold(
      body: Column(
        children: [
          _header(
            context,
            ticket?['subject']?.toString() ?? tr('التذكرة'),
            actions: [
              if (ticket != null && ticket['status'] != 'closed')
                TextButton(onPressed: _busy ? null : _close, child: Text(tr('إغلاق'))),
            ],
          ),
          Expanded(child: _buildBody()),
        ],
      ),
    );
  }
}
