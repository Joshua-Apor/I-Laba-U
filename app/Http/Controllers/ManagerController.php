<?php

namespace App\Http\Controllers;

use App\Mail\EmployeeWelcome;

use App\Models\User;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ManagerController extends Controller
{
    public function employees(Request $request): View
    {
        abort_unless($request->user()?->role === 'manager', 403);

        $search = trim((string) $request->query('search', ''));

        $employees = User::query()
            ->where('role', 'employee')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get();

        $employeeIdsWithOrders = DB::table('laundry_orders')
            ->whereIn('user_id', $employees->modelKeys())
            ->distinct()
            ->pluck('user_id');

        $activeEmployeeIds = DB::table(config('session.table', 'sessions'))
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', now()->subMinutes(config('session.lifetime'))->timestamp)
            ->pluck('user_id')
            ->unique();

        $employees->each(function (User $employee) use ($activeEmployeeIds, $employeeIdsWithOrders): void {
            $employee->setAttribute('is_logged_in', $activeEmployeeIds->contains($employee->getKey()));
            $employee->setAttribute('has_orders', $employeeIdsWithOrders->contains($employee->getKey()));
        });

        return view('manager.employees', [
            'employees' => $employees,
            'search' => $search,
        ]);
    }



    public function storeEmployee(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->role === 'manager', 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ]);

        $password = Str::random(8);
        $employee = User::query()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => $password,
            'role' => 'employee',
            'must_change_password' => true,
        ]);

        try {
            Mail::to($employee->email)->send(new EmployeeWelcome(
                $employee->name,
                $employee->username,
                $password,
            ));
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->withErrors([
                'email' => 'The employee account was created, but the welcome email could not be sent. Check the mail configuration and application logs.',
            ]);
        }

        $successMessage = config('mail.default') === 'log'
            ? 'Employee account created. The welcome email was written to the application log.'
            : 'Employee account created and welcome email sent.';

        return redirect()->route('manager.employees')->with('success', $successMessage);
    }



    public function destroyEmployee(Request $request, User $employee): RedirectResponse
    {
        abort_unless($request->user()?->role === 'manager', 403);
        abort_unless($employee->role === 'employee', 404);

        if (DB::table('laundry_orders')->where('user_id', $employee->getKey())->exists()) {
            return redirect()->route('manager.employees')->withErrors([
                'employee' => 'This employee cannot be deleted because they have order records.',
            ]);
        }

        $request->merge(['confirmation_name' => $request->string('confirmation_name')->trim()->toString()]);
        $request->validate([
            'confirmation_name' => ['required', 'string', Rule::in([trim($employee->name)])],
        ]);

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $employee->getKey())
            ->delete();

        $employee->forceDelete();

        return redirect()->route('manager.employees')->with('success', 'Employee deleted.');
    }



    public function updateEmployeeAccess(Request $request, User $employee): RedirectResponse
    {
        abort_unless($request->user()?->role === 'manager', 403);
        abort_unless($employee->role === 'employee', 404);

        $validated = $request->validate([
            'account_status' => ['required', 'boolean'],
        ]);

        $employee->account_status = (bool) $validated['account_status'];
        $employee->save();

        if (! $employee->account_status) {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $employee->getKey())
                ->delete();
        }

        $message = $employee->account_status
            ? 'Employee access restored.'
            : 'Employee access revoked and active sessions signed out.';

        return redirect()->route('manager.employees')->with('success', $message);
    }
}
