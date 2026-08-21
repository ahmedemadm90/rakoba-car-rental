<x-layouts.company :company="$company" title="الصيانة والتذكيرات">
    @php
        $typeLabels = ['oil'=>'تغيير الزيت','filters'=>'الفلاتر','tires'=>'الكاوتش','brakes'=>'الفرامل','battery'=>'البطارية','fluids'=>'السوائل','belt'=>'السيور','inspection'=>'فحص دوري','other'=>'أخرى'];
        $statusStyles = ['overdue'=>'bg-rose-100 text-rose-700','due'=>'bg-amber-100 text-amber-700','upcoming'=>'bg-emerald-100 text-emerald-700'];
        $statusLabels = ['overdue'=>'متأخرة','due'=>'قريبة','upcoming'=>'قادمة'];
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm font-bold text-orange-600">إدارة الأسطول</p><h1 class="mt-1 text-3xl font-black">الصيانة والتذكيرات الدورية</h1><p class="mt-2 text-slate-500">تابع الزيت والكاوتش والقطع الاستهلاكية بالتاريخ أو قراءة العداد.</p></div>
        <div class="flex gap-2"><span class="rounded-full bg-amber-100 px-4 py-2 text-sm font-bold text-amber-700">قريب: {{ $dueCount }}</span><span class="rounded-full bg-rose-100 px-4 py-2 text-sm font-bold text-rose-700">متأخر: {{ $overdueCount }}</span></div>
    </div>

    <details class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900" {{ $errors->any() ? 'open' : '' }}>
        <summary class="cursor-pointer font-black text-orange-600">+ إضافة خطة صيانة دورية</summary>
        <form method="POST" action="{{ route('company.maintenance.store', $company) }}" class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@csrf
            <label class="grid gap-1 text-sm font-bold">السيارة<select name="vehicle_id" required class="rounded-xl border-slate-300 dark:bg-slate-950"><option value="">اختر السيارة</option>@foreach($vehicles as $vehicle)<option value="{{ $vehicle->id }}" @selected(old('vehicle_id')==$vehicle->id)>{{ $vehicle->registration_number }} — {{ $vehicle->vehicleGroup->name }}</option>@endforeach</select></label>
            <label class="grid gap-1 text-sm font-bold">نوع الصيانة<select name="type" required class="rounded-xl border-slate-300 dark:bg-slate-950">@foreach($typeLabels as $value=>$label)<option value="{{ $value }}" @selected(old('type')===$value)>{{ $label }}</option>@endforeach</select></label>
            <label class="grid gap-1 text-sm font-bold">عنوان التذكير<input name="title" value="{{ old('title') }}" required placeholder="مثال: تغيير زيت المحرك" class="rounded-xl border-slate-300 dark:bg-slate-950"></label>
            <label class="grid gap-1 text-sm font-bold">التكرار بالأيام<input name="interval_days" value="{{ old('interval_days') }}" type="number" min="1" placeholder="مثال: 180" class="rounded-xl border-slate-300 dark:bg-slate-950"></label>
            <label class="grid gap-1 text-sm font-bold">التكرار بالكيلومترات<input name="interval_km" value="{{ old('interval_km') }}" type="number" min="1" placeholder="مثال: 5000" class="rounded-xl border-slate-300 dark:bg-slate-950"></label>
            <label class="grid gap-1 text-sm font-bold">موعد الاستحقاق القادم<input name="next_due_on" value="{{ old('next_due_on') }}" type="date" class="rounded-xl border-slate-300 dark:bg-slate-950"></label>
            <label class="grid gap-1 text-sm font-bold">عداد الاستحقاق القادم<input name="next_due_odometer_km" value="{{ old('next_due_odometer_km') }}" type="number" min="0" placeholder="مثال: 65000" class="rounded-xl border-slate-300 dark:bg-slate-950"></label>
            <label class="grid gap-1 text-sm font-bold">تنبيه قبل الموعد بأيام<input name="warning_days" value="{{ old('warning_days',7) }}" type="number" min="0" required class="rounded-xl border-slate-300 dark:bg-slate-950"></label>
            <label class="grid gap-1 text-sm font-bold">تنبيه قبل العداد بكيلومترات<input name="warning_km" value="{{ old('warning_km',500) }}" type="number" min="0" required class="rounded-xl border-slate-300 dark:bg-slate-950"></label>
            <label class="grid gap-1 text-sm font-bold lg:col-span-2">ملاحظات<textarea name="notes" rows="2" class="rounded-xl border-slate-300 dark:bg-slate-950">{{ old('notes') }}</textarea></label>
            <button class="self-end rounded-xl bg-orange-500 px-4 py-3 font-black text-slate-950">حفظ الخطة</button>
        </form>
    </details>

    <div class="mt-6 grid gap-4">
        @forelse($schedules as $schedule)
            @php($status = $schedule->dueStatus())
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div><div class="flex items-center gap-2"><h2 class="text-lg font-black">{{ $schedule->title }}</h2><span class="rounded-full px-3 py-1 text-xs font-bold {{ $statusStyles[$status] }}">{{ $statusLabels[$status] }}</span></div><p class="mt-1 text-sm text-slate-500">{{ $schedule->vehicle->registration_number }} — {{ $schedule->vehicle->vehicleGroup->name }} · {{ $typeLabels[$schedule->type] ?? $schedule->type }}</p></div>
                    <div class="grid grid-cols-2 gap-2 text-center text-sm"><div class="rounded-xl bg-slate-50 px-4 py-2 dark:bg-slate-950"><span class="block text-xs text-slate-500">التاريخ</span><b>{{ $schedule->next_due_on?->format('Y-m-d') ?? '—' }}</b></div><div class="rounded-xl bg-slate-50 px-4 py-2 dark:bg-slate-950"><span class="block text-xs text-slate-500">العداد</span><b>{{ $schedule->next_due_odometer_km ? number_format($schedule->next_due_odometer_km).' كم' : '—' }}</b></div></div>
                </div>
                <details class="mt-4 border-t border-slate-100 pt-4 dark:border-slate-800"><summary class="cursor-pointer text-sm font-black text-emerald-600">تسجيل تنفيذ الصيانة</summary>
                    <form method="POST" action="{{ route('company.maintenance.complete', [$company,$schedule]) }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">@csrf
                        <input name="serviced_on" type="date" value="{{ now()->toDateString() }}" required class="rounded-xl border-slate-300 dark:bg-slate-950"><input name="odometer_km" type="number" min="0" value="{{ $schedule->vehicle->odometer_km }}" required placeholder="قراءة العداد" class="rounded-xl border-slate-300 dark:bg-slate-950"><input name="vendor_name" placeholder="مركز الصيانة" class="rounded-xl border-slate-300 dark:bg-slate-950"><input name="cost" type="number" min="0" step="0.01" placeholder="التكلفة" class="rounded-xl border-slate-300 dark:bg-slate-950"><button class="rounded-xl bg-emerald-600 px-4 py-3 font-black text-white">تمت الصيانة</button>
                    </form>
                </details>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 p-10 text-center text-slate-500">لا توجد خطط صيانة بعد. ابدأ بإضافة الزيت أو الكاوتش أو أي قطعة استهلاكية.</div>
        @endforelse
    </div>
    <div class="mt-5">{{ $schedules->links() }}</div>
</x-layouts.company>
