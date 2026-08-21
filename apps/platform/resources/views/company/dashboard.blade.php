<x-layouts.company :company="$company" title="لوحة التحكم">
    <div class="flex items-end justify-between"><div><p class="text-sm font-bold text-orange-600">مرحبًا بك في ركوبة</p><h1 class="mt-1 text-3xl font-black">ملخص التشغيل</h1></div><span class="rounded-full bg-emerald-100 px-3 py-1 text-sm font-bold text-emerald-700">الحساب نشط</span></div>
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ([['إجمالي السيارات',$vehicleCount],['السيارات المتاحة',$availableVehicleCount],['الحجوزات النشطة',$activeReservations],['صيانات مستحقة',$maintenanceDueCount],['صافي الشهر',number_format(($monthlyRevenue-$monthlyExpenses)/100,2).' '.$company->currency]] as [$label,$value])
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-2 text-2xl font-black">{{ $value }}</p></article>
        @endforeach
    </div>
    @if ($maintenanceDueCount > 0)
        <a href="{{ route('company.maintenance', $company) }}" class="mt-5 flex items-center justify-between rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900">
            <span class="font-bold">يوجد {{ $maintenanceDueCount }} موعد صيانة قريب أو متأخر يحتاج المتابعة.</span>
            <span class="text-sm font-black">فتح التذكيرات ←</span>
        </a>
    @endif
    <div class="mt-7 overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center justify-between border-b border-slate-200 p-5 dark:border-slate-800"><h2 class="font-black">أحدث الحجوزات</h2><a class="text-sm font-bold text-orange-600" href="{{ route('company.reservations',$company) }}">عرض الكل</a></div>
        <div class="overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-50 text-slate-500 dark:bg-slate-950"><tr><th class="p-4 text-start">المرجع</th><th class="p-4 text-start">المستأجر</th><th class="p-4 text-start">السيارة</th><th class="p-4 text-start">الحالة</th></tr></thead><tbody>@forelse($latestReservations as $reservation)<tr class="border-t border-slate-100 dark:border-slate-800"><td class="p-4 font-bold">{{ $reservation->reference }}</td><td class="p-4">{{ $reservation->customer->name }}</td><td class="p-4">{{ $reservation->vehicleGroup->name }}</td><td class="p-4">{{ $reservation->status->value }}</td></tr>@empty<tr><td colspan="4" class="p-8 text-center text-slate-500">لا توجد حجوزات بعد.</td></tr>@endforelse</tbody></table></div>
    </div>
</x-layouts.company>
