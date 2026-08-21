@props(['company', 'title'])
<x-layouts.app :title="$title.' — ركوبة'">
    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 lg:grid-cols-[240px_1fr] sm:px-6 lg:px-8">
        <aside class="h-fit rounded-2xl bg-slate-950 p-4 text-white shadow-xl">
            <div class="border-b border-white/10 px-3 pb-4"><p class="text-xs text-orange-300">لوحة مكتب التأجير</p><h2 class="mt-1 font-black">{{ $company->display_name }}</h2></div>
            <nav class="mt-4 grid gap-1 text-sm font-semibold">
                @foreach ([['company.dashboard','نظرة عامة'],['company.vehicles','السيارات'],['company.maintenance','الصيانة والتذكيرات'],['company.reservations','الحجوزات'],['company.customers','المستأجرون'],['company.finance','المالية']] as [$routeName, $label])
                    <a href="{{ route($routeName, $company) }}" class="rounded-xl px-3 py-3 {{ request()->routeIs($routeName) ? 'bg-orange-500 text-slate-950' : 'text-slate-300 hover:bg-white/10' }}">{{ $label }}</a>
                @endforeach
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="mt-5 border-t border-white/10 pt-4">@csrf<button class="w-full rounded-xl px-3 py-2 text-start text-sm text-slate-300 hover:bg-white/10">تسجيل الخروج</button></form>
        </aside>
        <section class="min-w-0">
            @if (session('success'))<div class="mb-5 rounded-xl bg-emerald-100 px-4 py-3 font-semibold text-emerald-800">{{ session('success') }}</div>@endif
            @if ($errors->any())<div class="mb-5 rounded-xl bg-rose-100 px-4 py-3 text-rose-800"><ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            {{ $slot }}
        </section>
    </div>
</x-layouts.app>
