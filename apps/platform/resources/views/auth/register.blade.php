<x-layouts.app title="ركوبة — إنشاء حساب">
    <section class="mx-auto min-h-[75vh] max-w-7xl px-4 py-12 sm:px-6 lg:px-8" x-data="{ type: '{{ old('account_type', 'customer') }}' }">
        <div class="mx-auto max-w-2xl rounded-3xl border border-slate-200 bg-white p-6 shadow-xl sm:p-10 dark:border-slate-800 dark:bg-slate-900">
            <a href="{{ route('home') }}" class="text-sm font-bold text-orange-600">← ركوبة</a>
            <h1 class="mt-5 text-3xl font-black">أنشئ حسابك</h1>
            <p class="mt-2 text-slate-500">حساب مكتب التأجير ينشئ شركة وفرعًا رئيسيًا معزولين تلقائيًا.</p>
            <form class="mt-8 space-y-5" method="POST" action="{{ route('register.store') }}">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <label class="cursor-pointer rounded-2xl border p-4" :class="type === 'customer' ? 'border-orange-500 bg-orange-50 dark:bg-orange-950/30' : 'border-slate-200 dark:border-slate-700'"><input class="sr-only" type="radio" name="account_type" value="customer" x-model="type"><span class="font-bold">مستأجر</span><small class="mt-1 block text-slate-500">لحجز السيارات ومتابعة حجوزاتك</small></label>
                    <label class="cursor-pointer rounded-2xl border p-4" :class="type === 'company' ? 'border-orange-500 bg-orange-50 dark:bg-orange-950/30' : 'border-slate-200 dark:border-slate-700'"><input class="sr-only" type="radio" name="account_type" value="company" x-model="type"><span class="font-bold">صاحب مكتب</span><small class="mt-1 block text-slate-500">لإدارة الأسطول والحجوزات والحسابات</small></label>
                </div>
                @error('account_type')<p class="text-sm text-rose-600">{{ $message }}</p>@enderror
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="block"><span class="text-sm font-semibold">الاسم الكامل</span><input name="name" value="{{ old('name') }}" required autocomplete="name" class="mt-2 w-full rounded-xl border-slate-300 bg-white px-3 py-3 dark:border-slate-700 dark:bg-slate-950">@error('name')<span class="text-sm text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="block"><span class="text-sm font-semibold">رقم الهاتف</span><input name="phone" value="{{ old('phone') }}" required autocomplete="tel" class="mt-2 w-full rounded-xl border-slate-300 bg-white px-3 py-3 dark:border-slate-700 dark:bg-slate-950">@error('phone')<span class="text-sm text-rose-600">{{ $message }}</span>@enderror</label>
                </div>
                <label class="block"><span class="text-sm font-semibold">البريد الإلكتروني</span><input name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="mt-2 w-full rounded-xl border-slate-300 bg-white px-3 py-3 dark:border-slate-700 dark:bg-slate-950">@error('email')<span class="text-sm text-rose-600">{{ $message }}</span>@enderror</label>
                <div x-show="type === 'company'" x-cloak class="grid gap-5 rounded-2xl bg-slate-50 p-5 sm:grid-cols-2 dark:bg-slate-950">
                    <label class="block sm:col-span-2"><span class="text-sm font-semibold">اسم مكتب التأجير</span><input name="company_name" value="{{ old('company_name') }}" :required="type === 'company'" class="mt-2 w-full rounded-xl border-slate-300 bg-white px-3 py-3 dark:border-slate-700 dark:bg-slate-900">@error('company_name')<span class="text-sm text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="block"><span class="text-sm font-semibold">المدينة / المحافظة</span><input name="city" value="{{ old('city') }}" :required="type === 'company'" class="mt-2 w-full rounded-xl border-slate-300 bg-white px-3 py-3 dark:border-slate-700 dark:bg-slate-900">@error('city')<span class="text-sm text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="block"><span class="text-sm font-semibold">الدولة</span><select name="country_code" :required="type === 'company'" class="mt-2 w-full rounded-xl border-slate-300 bg-white px-3 py-3 dark:border-slate-700 dark:bg-slate-900"><option value="EG">مصر</option><option value="SA">السعودية</option><option value="AE">الإمارات</option><option value="KW">الكويت</option><option value="QA">قطر</option><option value="BH">البحرين</option><option value="OM">عُمان</option><option value="JO">الأردن</option><option value="MA">المغرب</option><option value="TN">تونس</option></select></label>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <label class="block"><span class="text-sm font-semibold">كلمة المرور</span><input name="password" type="password" required autocomplete="new-password" class="mt-2 w-full rounded-xl border-slate-300 bg-white px-3 py-3 dark:border-slate-700 dark:bg-slate-950"><small class="text-slate-500">12 حرفًا مع أرقام ورموز.</small>@error('password')<span class="block text-sm text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="block"><span class="text-sm font-semibold">تأكيد كلمة المرور</span><input name="password_confirmation" type="password" required autocomplete="new-password" class="mt-2 w-full rounded-xl border-slate-300 bg-white px-3 py-3 dark:border-slate-700 dark:bg-slate-950"></label>
                </div>
                <input type="hidden" name="locale" value="{{ app()->getLocale() }}">
                <button class="w-full rounded-xl bg-slate-950 px-4 py-3 font-bold text-white hover:bg-orange-600 dark:bg-orange-500 dark:text-slate-950" type="submit">إنشاء الحساب</button>
            </form>
            <p class="mt-6 text-center text-sm text-slate-500">لديك حساب؟ <a class="font-bold text-orange-600" href="{{ route('login') }}">سجل الدخول</a></p>
        </div>
    </section>
</x-layouts.app>
