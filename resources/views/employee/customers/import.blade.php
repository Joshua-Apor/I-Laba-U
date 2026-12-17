<x-layout>
    <div class="mx-auto max-w-4xl space-y-5 p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Import Customers</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Upload a CSV file to add multiple customer records.
                </p>
            </div>

            <a href="{{ route('customers.index') }}"
               class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                Back to Customers
            </a>
        </div>

        <section class="rounded-2xl border border-pink-100 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-base font-bold text-slate-900">CSV File Requirements</h2>

            <p class="mt-2 text-sm leading-6 text-slate-600">
                Your CSV file must contain these columns in this exact order:
            </p>

            <div class="mt-3 overflow-x-auto rounded-xl bg-slate-50 p-4">
                <code class="text-sm font-semibold text-slate-700">
                    name,contact_number,email
                </code>
            </div>

            <ul class="mt-4 list-inside list-disc space-y-2 text-sm text-slate-600">
                <li>Name is required and must not exceed 255 characters.</li>
                <li>Contact number is required and must use 09XXXXXXXXX format.</li>
                <li>Email is optional, but must be valid when provided.</li>
                <li>Duplicate phone numbers and email addresses are rejected.</li>
                <li>Maximum file size is 2 MB.</li>
                <li>Rows with errors are skipped while valid rows are imported.</li>
            </ul>

            <a href="{{ route('customers.import.template') }}"
               class="mt-5 inline-flex items-center gap-2 rounded-xl border border-pink-200 bg-pink-50 px-4 py-2.5 text-sm font-semibold text-[#d92d7d] transition hover:bg-pink-100">
                <i class="fa-solid fa-download" aria-hidden="true"></i>
                Download CSV Template
            </a>
        </section>

        @if ($errors->any())
            <section class="rounded-xl border border-red-200 bg-red-50 p-4">
                <h2 class="text-sm font-bold text-red-800">Please check the following:</h2>

                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        @isset($imported)
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-bold text-slate-900">Import Results</h2>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                        <p class="text-sm font-medium text-emerald-700">Successfully imported</p>
                        <p class="mt-1 text-3xl font-bold text-emerald-800">
                            {{ number_format($imported) }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-red-200 bg-red-50 p-4">
                        <p class="text-sm font-medium text-red-700">Skipped rows</p>
                        <p class="mt-1 text-3xl font-bold text-red-800">
                            {{ number_format($skipped) }}
                        </p>
                    </div>
                </div>

                @if (count($rowErrors ?? []) > 0)
                    <div class="mt-5">
                        <h3 class="text-sm font-bold text-slate-800">Row Errors</h3>

                        <div class="mt-2 max-h-72 space-y-2 overflow-y-auto rounded-xl border border-red-100 bg-red-50 p-3">
                            @foreach ($rowErrors as $error)
                                <p class="text-sm text-red-700">{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                @elseif ($imported > 0)
                    <p class="mt-4 text-sm text-emerald-700">
                        All customer rows were imported successfully.
                    </p>
                @endif
            </section>
        @endisset

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-base font-bold text-slate-900">Upload Customer CSV</h2>

            <form method="POST"
                  action="{{ route('customers.import.store') }}"
                  enctype="multipart/form-data"
                  class="mt-4 space-y-4">
                @csrf

                <div>
                    <label for="customer-csv"
                           class="mb-2 block text-sm font-semibold text-slate-700">
                        Select CSV file
                    </label>

                    <input id="customer-csv"
                           type="file"
                           name="file"
                           accept=".csv,.txt,text/csv"
                           required
                           class="block w-full rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-pink-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-[#d92d7d] hover:file:bg-pink-200">

                    <p class="mt-2 text-xs text-slate-500">
                        Accepted formats: CSV or TXT. Maximum size: 2 MB.
                    </p>
                </div>

                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#d92d7d] px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-pink-600">
                    <i class="fa-solid fa-file-import" aria-hidden="true"></i>
                    Import Customers
                </button>
            </form>
        </section>
    </div>
</x-layout>