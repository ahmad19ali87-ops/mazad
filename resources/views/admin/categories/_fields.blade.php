{{-- محرر حقول القسم. المتغير: $fields --}}
@php
    $rows = old('fields', array_map(fn ($f) => [...$f, 'options' => implode('، ', $f['options'] ?? [])], $fields));
    $input = 'w-full bg-slate-900 border border-slate-700 rounded-lg p-2 text-white';
@endphp

<div id="fieldRows" class="space-y-3"></div>
<button type="button" id="addFieldRow" class="mt-3 bg-slate-700 hover:bg-slate-600 text-white text-xs font-bold px-4 py-2 rounded-xl">
    <i class="fa-solid fa-plus ml-1"></i>إضافة حقل
</button>

<template id="fieldRowTemplate">
    <div class="field-row bg-slate-900/60 border border-slate-700 rounded-xl p-3 text-xs space-y-2">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            <label class="text-slate-400">اسم الحقل<input type="text" data-name="key" maxlength="60" class="{{ $input }}" placeholder="مثال: الوزن / الكمية"></label>
            <label class="text-slate-400">الاسم بالإنجليزية (اختياري)<input type="text" data-name="label_en" maxlength="60" class="{{ $input }}" dir="ltr"></label>
            <label class="text-slate-400">نوعه
                <select data-name="type" class="{{ $input }}">
                    <option value="text">كتابة حرة</option>
                    <option value="number">رقم</option>
                    <option value="select">اختيار من قائمة</option>
                </select>
            </label>
        </div>
        <label class="block text-slate-400 options-box">الخيارات (افصل بينها بفاصلة)<input type="text" data-name="options" maxlength="1000" class="{{ $input }}" placeholder="مثال: طازج، مجمد، معلب"></label>
        <label class="block text-slate-400 hint-box">المثال الظاهر داخل الحقل قبل الكتابة<input type="text" data-name="hint" maxlength="120" class="{{ $input }}" placeholder="مثال: 5 كغ"></label>
        <div class="flex items-center justify-between gap-2">
            <label class="flex items-center gap-2 text-slate-300"><input type="checkbox" data-name="required" value="1"><span>حقل إلزامي</span></label>
            <div class="flex gap-1">
                <button type="button" data-move="up" class="px-2 py-1 rounded bg-slate-700 text-white" title="لأعلى">↑</button>
                <button type="button" data-move="down" class="px-2 py-1 rounded bg-slate-700 text-white" title="لأسفل">↓</button>
                <button type="button" data-remove class="px-2 py-1 rounded bg-red-900/60 text-red-200">حذف الحقل</button>
            </div>
        </div>
    </div>
</template>

@push('scripts')
<script>
(() => {
    const rows = document.getElementById('fieldRows');
    const template = document.getElementById('fieldRowTemplate');

    // الأسماء تتبع ترتيب الصفوف على الشاشة
    const rename = () => [...rows.children].forEach((row, i) =>
        row.querySelectorAll('[data-name]').forEach(el => el.name = `fields[${i}][${el.dataset.name}]`));

    const toggle = row => {
        const type = row.querySelector('[data-name="type"]').value;
        row.querySelector('.options-box').style.display = type === 'select' ? '' : 'none';
        row.querySelector('.hint-box').style.display = type === 'select' ? 'none' : '';
    };

    const add = (field = {}) => {
        const row = template.content.firstElementChild.cloneNode(true);
        row.querySelectorAll('[data-name]').forEach(el => {
            const value = field[el.dataset.name];
            if (el.type === 'checkbox') el.checked = !!Number(value);
            else if (value !== undefined && value !== null) el.value = value;
        });
        row.querySelector('[data-name="type"]').addEventListener('change', () => toggle(row));
        row.querySelector('[data-remove]').addEventListener('click', () => { row.remove(); rename(); });
        row.querySelectorAll('[data-move]').forEach(btn => btn.addEventListener('click', () => {
            if (btn.dataset.move === 'up' && row.previousElementSibling) rows.insertBefore(row, row.previousElementSibling);
            if (btn.dataset.move === 'down' && row.nextElementSibling) rows.insertBefore(row.nextElementSibling, row);
            rename();
        }));
        rows.appendChild(row);
        toggle(row);
        rename();
    };

    Object.values(@json($rows)).forEach(add);
    document.getElementById('addFieldRow').addEventListener('click', () => add());
})();
</script>
@endpush
