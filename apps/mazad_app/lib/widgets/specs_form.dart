import 'package:flutter/material.dart';
import '../category_fields.dart';
import '../i18n/l10n.dart';

/// ما كتبه المستخدم: قيم حقول القسم، وصفوف المواصفات التي أضافها بنفسه.
class SpecsController {
  final Map<String, TextEditingController> _values = {};
  final List<(TextEditingController, TextEditingController)> custom = [];

  TextEditingController valueFor(String key) => _values.putIfAbsent(key, TextEditingController.new);

  void addRow([String key = '', String value = '']) {
    custom.add((TextEditingController(text: key), TextEditingController(text: value)));
  }

  void removeRow(int index) {
    // يبقى المتحكم حتى يزول حقله من الشاشة
    final row = custom.removeAt(index);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      row.$1.dispose();
      row.$2.dispose();
    });
  }

  /// مواصفات إعلان موجود: ما يخص حقول القسم في خاناته، والباقي صفوف قابلة للتعديل.
  void load(Map<dynamic, dynamic> specs, List<Map<String, dynamic>> fields) {
    final own = fields.map((f) => f['key'].toString()).toSet();
    specs.forEach((key, value) {
      if (own.contains(key.toString())) {
        valueFor(key.toString()).text = value.toString();
      } else {
        addRow(key.toString(), value.toString());
      }
    });
  }

  Map<String, String> collect(List<Map<String, dynamic>> fields) {
    final specs = <String, String>{};
    for (final f in fields) {
      final key = f['key'].toString();
      final value = _values[key]?.text.trim() ?? '';
      if (value.isNotEmpty) specs[key] = value;
    }
    for (final (keyCtrl, valueCtrl) in custom) {
      final key = keyCtrl.text.trim();
      final value = valueCtrl.text.trim();
      if (key.isNotEmpty && value.isNotEmpty) specs[key] = value;
    }
    return specs;
  }

  /// اسم أول حقل إلزامي تُرك فارغاً.
  String? firstMissing(List<Map<String, dynamic>> fields) {
    for (final f in fields) {
      if (f['required'] == true && (_values[f['key'].toString()]?.text.trim() ?? '').isEmpty) {
        return fieldLabel(f);
      }
    }
    return null;
  }

  void dispose() {
    for (final c in _values.values) {
      c.dispose();
    }
    for (final (k, v) in custom) {
      k.dispose();
      v.dispose();
    }
  }
}

/// حقول القسم ثم «إضافة حقل» خاص بالمستخدم.
class SpecsForm extends StatefulWidget {
  final SpecsController controller;
  final List<Map<String, dynamic>> fields;
  final bool enforceRequired;

  const SpecsForm({super.key, required this.controller, required this.fields, this.enforceRequired = false});

  @override
  State<SpecsForm> createState() => _SpecsFormState();
}

class _SpecsFormState extends State<SpecsForm> {
  InputDecoration _decoration(String label, [String? hint]) => InputDecoration(
        labelText: label,
        hintText: hint,
        filled: true,
        fillColor: Colors.white,
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
        contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      );

  Widget _field(Map<String, dynamic> f) {
    final key = f['key'].toString();
    final controller = widget.controller.valueFor(key);
    final label = fieldLabel(f) + (widget.enforceRequired && f['required'] == true ? ' *' : '');

    if (f['type'] == 'select') {
      final options = (f['options'] as List<dynamic>? ?? []).map((o) => o.toString()).toList();
      // قيمة قديمة حُذفت من الخيارات لا تضيع عند التعديل
      if (controller.text.isNotEmpty && !options.contains(controller.text)) options.add(controller.text);
      return DropdownButtonFormField<String>(
        key: ValueKey('spec-$key-${options.join('|')}'),
        initialValue: controller.text,
        decoration: _decoration(label),
        items: [
          DropdownMenuItem(value: '', child: Text(tr('— اختر —'), style: const TextStyle(fontSize: 12))),
          ...options.map((o) => DropdownMenuItem(value: o, child: Text(tr(o), style: const TextStyle(fontSize: 12)))),
        ],
        onChanged: (v) => controller.text = v ?? '',
      );
    }

    final hint = f['hint']?.toString() ?? '';
    return TextField(
      key: ValueKey('spec-$key'),
      controller: controller,
      keyboardType: f['type'] == 'number' ? const TextInputType.numberWithOptions(decimal: true) : TextInputType.text,
      decoration: _decoration(label, hint.isEmpty ? null : tr(hint)),
    );
  }

  @override
  Widget build(BuildContext context) {
    final custom = widget.controller.custom;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (widget.fields.isNotEmpty) ...[
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: const Color(0xFFFFFBEB),
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: Colors.amber.shade200),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  tr('مواصفات وتفاصيل مخصصة لاختيارك:'),
                  style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 12, color: Colors.brown),
                ),
                const SizedBox(height: 10),
                ...widget.fields.map((f) => Padding(padding: const EdgeInsets.only(bottom: 10), child: _field(f))),
              ],
            ),
          ),
          const SizedBox(height: 10),
        ],
        for (var i = 0; i < custom.length; i++)
          Padding(
            key: ObjectKey(custom[i].$1),
            padding: const EdgeInsets.only(bottom: 8),
            child: Row(
              children: [
                Expanded(child: TextField(controller: custom[i].$1, maxLength: 60, decoration: _decoration(tr('اسم الحقل')).copyWith(counterText: ''))),
                const SizedBox(width: 8),
                Expanded(child: TextField(controller: custom[i].$2, maxLength: 255, decoration: _decoration(tr('المعلومة')).copyWith(counterText: ''))),
                IconButton(
                  icon: const Icon(Icons.delete_outline_rounded, color: Colors.redAccent),
                  onPressed: () => setState(() => widget.controller.removeRow(i)),
                ),
              ],
            ),
          ),
        Align(
          alignment: AlignmentDirectional.centerStart,
          child: TextButton.icon(
            onPressed: custom.length >= 10 ? null : () => setState(widget.controller.addRow),
            icon: const Icon(Icons.add_circle_outline_rounded, size: 18),
            label: Text(tr('إضافة حقل خاص'), style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
          ),
        ),
      ],
    );
  }
}
