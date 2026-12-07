<x-layouts.guest title="គ្មានសិទ្ធិចូលប្រើប្រាស់">
    <div class="w-full max-w-md rounded-2xl border border-rose-200 bg-white p-8 text-center shadow-sm">
        <div class="mx-auto mb-3 inline-flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-lg font-bold text-rose-700">
            403
        </div>
        <h1 class="text-lg font-bold text-slate-900">អ្នកមិនមានសិទ្ធិចូលប្រើប្រាស់ទំព័រនេះទេ</h1>
        <p class="mt-2 text-sm text-slate-600">
            {{ $exception->getMessage() ?: 'គណនីរបស់អ្នកមិនត្រូវបានអនុញ្ញាតឱ្យចូលប្រើប្រាស់ Web Portal នេះទេ។' }}
        </p>
        <div class="mt-6 flex justify-center gap-3">
            <a href="{{ route('login') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                ត្រឡប់ទៅទំព័រចូលប្រើ
            </a>
        </div>
    </div>
</x-layouts.guest>
