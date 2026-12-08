<x-layouts.app title="ប្តូរពាក្យសម្ងាត់">
    <div class="mx-auto max-w-xl">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-bold text-slate-900">សុវត្ថិភាពគណនី</h2>
            <p class="mt-1 text-sm text-slate-500">
                បន្ទាប់ពីប្តូរពាក្យសម្ងាត់ដោយជោគជ័យ ឧបករណ៍ផ្សេងៗដែលបានចូលប្រើប្រាស់គណនីនេះនឹងត្រូវចាកចេញដោយស្វ័យប្រវត្តិ។
            </p>

            <form method="POST" action="{{ route('account.password.update') }}" class="mt-5 space-y-4">
                @csrf

                <div>
                    <label for="current_password" class="mb-1 block text-sm font-medium text-slate-700">
                        ពាក្យសម្ងាត់បច្ចុប្បន្ន *
                    </label>
                    <input
                        id="current_password"
                        name="current_password"
                        type="password"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                    >
                    @error('current_password')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="new_password" class="mb-1 block text-sm font-medium text-slate-700">
                        ពាក្យសម្ងាត់ថ្មី (យ៉ាងតិច ៨ តួអក្សរ) *
                    </label>
                    <input
                        id="new_password"
                        name="new_password"
                        type="password"
                        required
                        minlength="8"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                    >
                    @error('new_password')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="new_password_confirmation" class="mb-1 block text-sm font-medium text-slate-700">
                        បញ្ជាក់ពាក្យសម្ងាត់ថ្មី *
                    </label>
                    <input
                        id="new_password_confirmation"
                        name="new_password_confirmation"
                        type="password"
                        required
                        minlength="8"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                    >
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700"
                    >
                        រក្សាទុកពាក្យសម្ងាត់ថ្មី
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
