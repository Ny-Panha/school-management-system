<x-layouts.guest title="ចូលប្រើប្រាស់ប្រព័ន្ធ">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <div class="mb-6 text-center">
            <div class="mx-auto mb-3 inline-flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-600 text-base font-bold text-white">
                SMS
            </div>
            <h1 class="text-xl font-bold text-slate-900">ប្រព័ន្ធគ្រប់គ្រងសាលារៀន</h1>
            <p class="mt-1 text-sm text-slate-500">សម្រាប់អ្នកគ្រប់គ្រង និងគ្រូបង្រៀន (Web Portal)</p>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf

            <div>
                <label for="identifier" class="mb-1.5 block text-sm font-medium text-slate-700">
                    អ៊ីមែល ឬឈ្មោះអ្នកប្រើប្រាស់
                </label>
                <input
                    id="identifier"
                    name="identifier"
                    type="text"
                    value="{{ old('identifier') }}"
                    required
                    autofocus
                    placeholder="admin@sms.local"
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                >
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">
                    ពាក្យសម្ងាត់
                </label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    placeholder="••••••••"
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                >
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>ចងចាំការចូលប្រើប្រាស់</span>
            </label>

            <button
                type="submit"
                :disabled="submitting"
                class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <span x-show="!submitting">ចូលប្រើប្រាស់</span>
                <span x-show="submitting" x-cloak>កំពុងផ្ទៀងផ្ទាត់...</span>
            </button>
        </form>
    </div>
</x-layouts.guest>
