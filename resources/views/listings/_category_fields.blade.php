{{-- منطق حقول القسم المشترك بين إضافة الإعلان وتعديله. المتغير: $categories --}}
@php
    $english = app()->getLocale() === 'en';
    $fieldData = $categories->map(function ($c) use ($english) {
        $prepare = fn ($fields) => $fields === null ? null : array_map(fn ($f) => [
            'key' => $f['key'],
            'label' => \App\Support\CategoryFields::label($f),
            'type' => $f['type'] ?? 'text',
            'hint' => __($f['hint'] ?? ''),
            'options' => array_map(fn ($o) => ['value' => $o, 'label' => __($o)], $f['options'] ?? []),
            'required' => !empty($f['required']),
        ], $fields);
        $row = fn ($r) => [
            'id' => $r->id,
            'name' => $r->local_name,
            'has_condition' => $r->has_condition,
            'fields' => $prepare($r->fields),
            'title_hint' => $r->title_hint,
            'desc_hint' => $r->desc_hint,
        ];

        return $row($c) + ['subcategories' => $c->subcategories->where('is_active', true)->values()->map($row)->all()];
    })->values();
@endphp
<script>
    window.SafqahFields = (() => {
        const categories = @json($fieldData);
        const chooseText = @json(__('— اختر —'));
        const find = (list, id) => (list || []).find(row => String(row.id) === String(id));

        // حقول وأمثلة القسم الفرعي تحل محل الرئيسي
        function resolve(categoryId, subcategoryId) {
            const category = find(categories, categoryId);
            const sub = find(category?.subcategories, subcategoryId);
            return {
                category, sub,
                subcategories: category?.subcategories || [],
                fields: sub?.fields ?? category?.fields ?? [],
                hasCondition: sub?.has_condition ?? category?.has_condition ?? true,
                titleHint: sub?.title_hint || category?.title_hint || '',
                descHint: sub?.desc_hint || category?.desc_hint || '',
            };
        }

        function fillSubcategories(select, categoryId, placeholder, selected) {
            select.innerHTML = '';
            select.appendChild(new Option(placeholder, ''));
            (find(categories, categoryId)?.subcategories || []).forEach(sub =>
                select.appendChild(new Option(sub.name, sub.id, false, String(sub.id) === String(selected))));
        }

        function render(grid, fields, values = {}, enforce = false) {
            // نحتفظ بما كتبه المستخدم عند إعادة الرسم
            grid.querySelectorAll('[data-spec-key]').forEach(el => { if (el.value) values[el.dataset.specKey] = el.value; });
            grid.innerHTML = '';
            fields.forEach(field => {
                const wrapper = document.createElement('div');
                const label = document.createElement('label');
                label.className = 'block text-xs font-bold text-slate-700 mb-1';
                label.textContent = field.label + (enforce && field.required ? ' *' : '');

                let input;
                if (field.type === 'select') {
                    input = document.createElement('select');
                    input.appendChild(new Option(chooseText, ''));
                    field.options.forEach(o => input.appendChild(new Option(o.label, o.value)));
                    // قيمة قديمة حُذفت من الخيارات لا تضيع عند التعديل
                    const old = values[field.key];
                    if (old && !field.options.some(o => o.value === old)) input.appendChild(new Option(old, old));
                } else {
                    input = document.createElement('input');
                    input.type = 'text';
                    if (field.type === 'number') input.inputMode = 'decimal';
                    input.placeholder = field.hint;
                }
                input.name = `dynamic_specs[${field.key}]`;
                input.dataset.specKey = field.key;
                if (enforce && field.required) input.dataset.required = '1';
                input.value = values[field.key] ?? '';
                input.className = 'w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs';

                wrapper.append(label, input);
                grid.appendChild(wrapper);
            });
        }

        function addSpecRow(container, keyLabel, valueLabel, key = '', value = '') {
            const row = document.createElement('div');
            row.className = 'flex gap-2 spec-row';
            const make = (name, placeholder, text) => {
                const input = document.createElement('input');
                Object.assign(input, { type: 'text', name, placeholder, value: text });
                input.className = 'flex-1 min-w-0 bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs';
                return input;
            };
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = '×';
            remove.className = 'px-3 rounded-xl border border-slate-200 text-slate-500 hover:text-red-600';
            remove.addEventListener('click', () => row.remove());
            row.append(make('specs_keys[]', keyLabel, key), make('specs_values[]', valueLabel, value), remove);
            container.appendChild(row);
        }

        const firstMissing = grid => [...grid.querySelectorAll('[data-required]')].find(el => !el.value.trim());

        return { resolve, fillSubcategories, render, addSpecRow, firstMissing };
    })();
</script>
