<?php

namespace App\Http\Controllers\Imports;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerImportController extends Controller
{
    public function create(Request $request): View
    {
        abort_unless(
            in_array($request->user()?->role, ['manager', 'employee'], true),
            403
        );

        return view('employee.customers.import');
    }

    public function store(Request $request): View|RedirectResponse
    {
        abort_unless(
            in_array($request->user()?->role, ['manager', 'employee'], true),
            403
        );

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $handle = fopen($validated['file']->getRealPath(), 'r');

        if ($handle === false) {
            return back()->withErrors([
                'file' => 'The uploaded CSV file could not be opened.',
            ]);
        }

        try {
            $headers = fgetcsv($handle, 0, ',', '"', '\\');

            if ($headers === false) {
                return back()->withErrors([
                    'file' => 'The CSV file is empty.',
                ]);
            }

            $headers = array_map(
                fn ($header) => mb_strtolower(trim((string) $header)),
                $headers
            );

            // Remove a UTF-8 BOM if the CSV was saved by Excel.
            if (isset($headers[0])) {
                $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
            }

            $requiredHeaders = ['name', 'contact_number', 'email'];

            if ($headers !== $requiredHeaders) {
                return back()->withErrors([
                    'file' => 'The CSV header must be exactly: name, contact_number, email.',
                ]);
            }

            $imported = 0;
            $skipped = 0;
            $errors = [];
            $seenEmails = [];
            $seenPhones = [];
            $rowNumber = 1;

            while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                $rowNumber++;

                // Ignore completely blank rows.
                if (count($row) === 1 && trim((string) $row[0]) === '') {
                    continue;
                }

                if ($rowNumber > 1001) {
                    $errors[] = 'Import stopped: the file cannot contain more than 1,000 customer rows.';
                    break;
                }

                if (count($row) !== 3) {
                    $skipped++;
                    $errors[] = "Row {$rowNumber}: expected 3 columns.";
                    continue;
                }

                $name = trim((string) $row[0]);
                $contactNumber = preg_replace('/\D+/', '', trim((string) $row[1]));
                $email = mb_strtolower(trim((string) $row[2]));

                $rowErrors = [];

                if ($name === '') {
                    $rowErrors[] = 'Name is required.';
                } elseif (mb_strlen($name) > 255) {
                    $rowErrors[] = 'Name must not exceed 255 characters.';
                }

                if (! preg_match('/^09\d{9}$/', $contactNumber)) {
                    $rowErrors[] = 'Contact number must use the format 09XXXXXXXXX.';
                }

                if ($email !== '') {
                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $rowErrors[] = 'Email address is invalid.';
                    } elseif (mb_strlen($email) > 255) {
                        $rowErrors[] = 'Email must not exceed 255 characters.';
                    }
                }

                if ($contactNumber !== '') {
                    if (isset($seenPhones[$contactNumber])) {
                        $rowErrors[] = 'Contact number is duplicated in this CSV file.';
                    } elseif (Customer::query()->where('contact_number', $contactNumber)->exists()) {
                        $rowErrors[] = 'Contact number already exists in the database.';
                    }
                }

                if ($email !== '') {
                    if (isset($seenEmails[$email])) {
                        $rowErrors[] = 'Email address is duplicated in this CSV file.';
                    } elseif (Customer::query()
                        ->whereRaw('LOWER(email) = ?', [$email])
                        ->exists()) {
                        $rowErrors[] = 'Email address already exists in the database.';
                    }
                }

                if ($rowErrors !== []) {
                    $skipped++;
                    $errors[] = "Row {$rowNumber}: ".implode(' ', $rowErrors);
                    continue;
                }

                DB::transaction(function () use ($name, $contactNumber, $email): void {
                    Customer::query()->create([
                        'name' => $name,
                        'contact_number' => $contactNumber,
                        'email' => $email !== '' ? $email : null,
                        'password' => Customer::defaultPasswordFor($name),
                    ]);
                });

                $seenPhones[$contactNumber] = true;

                if ($email !== '') {
                    $seenEmails[$email] = true;
                }

                $imported++;
            }

            return view('employee.customers.import', [
                'imported' => $imported,
                'skipped' => $skipped,
                'rowErrors' => $errors,
            ]);
        } finally {
            fclose($handle);
        }
    }

    public function template(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless(
            in_array(request()->user()?->role, ['manager', 'employee'], true),
            403
        );

        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');

            fputcsv($output, ['name', 'contact_number', 'email']);

            fputcsv($output, ['Juan Dela Cruz', '09123456789', 'juan@example.com']);
            fputcsv($output, ['Maria Santos', '09987654321', 'maria@example.com']);

            fclose($output);
        }, 'customer-import-template.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}