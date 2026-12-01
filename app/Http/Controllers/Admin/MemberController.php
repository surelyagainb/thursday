<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Committee;
use App\Models\User;
use App\Models\AuditLog;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Support\PasswordPolicy;
use App\Support\PsnFormatter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Admin page for checking and removing accounts. */
class MemberController extends Controller
{
    public function citizenCsvTemplate()
    {
        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['first_name', 'last_name', 'email', 'psn'], ',', '"', '');
            fputcsv($output, ['Maria', 'Santos', 'maria.santos@example.com', '1234-5678-9012'], ',', '"', '');
            fclose($output);
        }, 'citizen-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importCitizens(Request $request)
    {
        $request->validate([
            'citizens_csv' => ['required', 'file', 'extensions:csv,txt', 'max:2048'],
        ]);

        $handle = fopen($request->file('citizens_csv')->getRealPath(), 'rb');
        if ($handle === false) {
            return back()->withErrors(['citizen_import' => 'The uploaded CSV could not be read.']);
        }

        $rows = [];
        try {
            $headers = fgetcsv($handle, null, ',', '"', '');
            if (! is_array($headers) || $headers === []) {
                return back()->withErrors(['citizen_import' => 'The CSV file is empty or has no header row.']);
            }

            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
            $headers = array_map(fn ($header) => strtolower(trim((string) $header)), $headers);

            if (count(array_unique($headers)) !== count($headers)) {
                return back()->withErrors(['citizen_import' => 'The CSV contains duplicate column names.']);
            }

            $missingHeaders = array_diff(['first_name', 'last_name', 'email', 'psn'], $headers);
            if ($missingHeaders !== []) {
                return back()->withErrors([
                    'citizen_import' => 'The CSV must include these columns: first_name, last_name, email, psn.',
                ]);
            }

            $line = 1;
            while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
                $line++;
                if (count($values) === 1 && trim((string) $values[0]) === '') {
                    continue;
                }
                if (count($values) > count($headers)) {
                    return back()->withErrors(['citizen_import' => "CSV row {$line} has more values than the header."]);
                }

                $values = array_pad($values, count($headers), '');
                $row = array_combine($headers, $values);
                if (! is_array($row) || collect($row)->every(fn ($value) => trim((string) $value) === '')) {
                    continue;
                }

                $rows[] = ['line' => $line, 'data' => $row];
                if (count($rows) > 20) {
                    return back()->withErrors(['citizen_import' => 'A CSV import can contain at most 20 citizen rows.']);
                }
            }
        } finally {
            fclose($handle);
        }

        if ($rows === []) {
            return back()->withErrors(['citizen_import' => 'The CSV contains no citizen rows to import.']);
        }

        $prepared = [];
        $seenEmails = [];
        $seenPsns = [];
        $seenUsernames = [];

        foreach ($rows as $item) {
            $row = $item['data'];
            $line = $item['line'];
            $email = strtolower(trim((string) ($row['email'] ?? '')));
            $firstName = trim((string) ($row['first_name'] ?? ''));
            $lastName = trim((string) ($row['last_name'] ?? ''));
            $name = trim($firstName.' '.$lastName);
            $psn = PsnFormatter::normalize((string) ($row['psn'] ?? ''));
            $username = '';

            if ($psn === null) {
                return back()->withErrors(['citizen_import' => "CSV row {$line}: PSN must contain exactly 12 digits."]);
            }

            $validationData = [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'name' => $name,
                'email' => $email,
            ];
            $validator = Validator::make($validationData, [
                'first_name' => ['required', 'string', 'max:80'],
                'last_name' => ['required', 'string', 'max:80'],
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:190'],
            ]);

            if ($validator->fails()) {
                return back()->withErrors([
                    'citizen_import' => "CSV row {$line}: ".implode(' ', $validator->errors()->all()),
                ]);
            }

            if (isset($seenEmails[$email])) {
                return back()->withErrors(['citizen_import' => "CSV row {$line}: the email address is already in use."]);
            }

            if (isset($seenPsns[$psn])) {
                return back()->withErrors(['citizen_import' => "CSV row {$line}: the PSN is duplicated in this file."]);
            }

            $seenEmails[$email] = true;
            $seenPsns[$psn] = true;

            $existingPsnUser = User::withTrashed()->where('psn', $psn)->first();
            if ($existingPsnUser && $existingPsnUser->role !== 'citizen') {
                return back()->withErrors(['citizen_import' => "CSV row {$line}: the PSN belongs to a non-citizen account."]);
            }
            if ($existingPsnUser && $existingPsnUser->trashed()) {
                return back()->withErrors(['citizen_import' => "CSV row {$line}: the PSN belongs to a deleted account and cannot be reused."]);
            }

            $existingEmailUser = User::withTrashed()->whereRaw('LOWER(email) = ?', [$email])->first();
            if ($existingEmailUser && (! $existingPsnUser || $existingEmailUser->id !== $existingPsnUser->id)) {
                $message = $existingEmailUser->role === 'citizen'
                    ? 'the email address is already assigned to another citizen account.'
                    : 'the email address belongs to a non-citizen account.';

                return back()->withErrors(['citizen_import' => "CSV row {$line}: {$message}"]);
            }

            if ($existingPsnUser) {
                $prepared[] = [
                    'line' => $line,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'name' => $name,
                    'username' => $existingPsnUser->username,
                    'email' => $email,
                    'psn' => $psn,
                    'existing_user_id' => $existingPsnUser->id,
                ];
                continue;
            }

            if ($username === '') {
                $localPart = Str::before($email, '@');
                $base = Str::of($localPart)->lower()->replaceMatches('/[^a-z0-9_-]+/', '_')->trim('_')->substr(0, 60)->toString();
                $base = $base !== '' ? $base : 'citizen';
                $username = $base;
                $suffix = 1;

                while (isset($seenUsernames[strtolower($username)])
                    || User::withTrashed()->whereRaw('LOWER(username) = ?', [strtolower($username)])->exists()) {
                    $suffixText = '_'.$suffix++;
                    $username = substr($base, 0, 60 - strlen($suffixText)).$suffixText;
                }
            } elseif (isset($seenUsernames[strtolower($username)])
                || User::withTrashed()->whereRaw('LOWER(username) = ?', [strtolower($username)])->exists()) {
                return back()->withErrors(['citizen_import' => "CSV row {$line}: the username is already in use."]);
            }

            $seenUsernames[strtolower($username)] = true;
            $prepared[] = [
                'line' => $line,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'psn' => $psn,
                'existing_user_id' => null,
            ];
        }

        $addedToMasterlist = DB::transaction(function () use ($prepared) {
            $added = 0;

            foreach ($prepared as $citizen) {
                if ($citizen['existing_user_id'] !== null) {
                    $existingUser = User::query()
                        ->whereKey($citizen['existing_user_id'])
                        ->where('role', 'citizen')
                        ->first();

                    if (! $existingUser) {
                        throw ValidationException::withMessages([
                            'citizen_import' => "CSV row {$citizen['line']}: the existing account changed during import. Please upload the CSV again.",
                        ]);
                    }

                    $wasOnMasterlist = $existingUser->is_victoria_masterlist;
                    $existingUser->forceFill([
                        'first_name' => $citizen['first_name'],
                        'last_name' => $citizen['last_name'],
                        'name' => $citizen['name'],
                        'email' => $citizen['email'],
                        'psn' => $citizen['psn'],
                        'is_victoria_masterlist' => true,
                    ])->save();

                    AuditLogger::security(
                        $wasOnMasterlist ? 'Citizen masterlist record updated' : 'Citizen added to Victoria masterlist',
                        $existingUser->username
                    );

                    if (! $wasOnMasterlist) {
                        $added++;
                    }

                    continue;
                }

                $user = new User([
                    'name' => $citizen['name'],
                    'first_name' => $citizen['first_name'],
                    'last_name' => $citizen['last_name'],
                    'username' => $citizen['username'],
                    'email' => $citizen['email'],
                    'psn' => $citizen['psn'],
                    'password' => Str::random(64),
                    'must_change_password' => true,
                    'is_victoria_masterlist' => true,
                    'is_active' => false,
                    'status' => 'pending',
                    'password_changed_at' => null,
                    'role' => 'citizen',
                ]);
                $user->save();

                AuditLogger::security('Citizen account imported', $citizen['username']);
                $added++;
            }

            return $added;
        });

        return back()->with('status', count($prepared).' citizen row(s) processed; '.$addedToMasterlist.' citizen account(s) newly added to Victoria masterlist. Newly created accounts must be activated by email before signing in.');
    }

    public function update(Request $request, User $member)
    {
        if ($member->role === 'citizen') {
            $rawPsn = (string) $request->input('psn', '');
            $request->merge(['psn' => PsnFormatter::normalize($rawPsn) ?? $rawPsn]);
        }

        $rules = [
            'name' => ['required','string','max:120'],
            'username' => ['required','string','alpha_dash','max:60','unique:users,username,'.$member->id],
            'email' => ['required','email','max:190','unique:users,email,'.$member->id],
            'mobile' => ['nullable','string','max:32','unique:users,mobile,'.$member->id],
        ];
        if ($member->role === 'citizen') {
            $rules['psn'] = [
                'required',
                'string',
                'regex:/^\d{4}-\d{4}-\d{4}$/',
                Rule::unique('users', 'psn')->ignore($member->id),
            ];
        }
        if ($member->isSbMember()) {
            $rules['committee'] = ['nullable', 'string', Rule::exists('committees', 'key')];
        }

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return redirect()
                ->route('admin.members.index', ['edit_member' => $member->id])
                ->withErrors($validator, 'editMember')
                ->withInput();
        }
        $data = $validator->validated();
        $member->forceFill([
            'name'=>$data['name'],'username'=>$data['username'],'email'=>$data['email'] ?? null,
            'mobile'=>$data['mobile'] ?? null,
            ...($member->role === 'citizen' ? ['psn' => $data['psn']] : []),
        ])->save();
        if ($member->isSbMember() && array_key_exists('committee', $data)) {
            $this->assignCommittee($member, $data['committee'] ?: null);
        }
        AuditLogger::security('Account edited',$member->username.' · '.$member->roleLabel());

        return back()->with('status','Account updated.');
    }

    private function assignCommittee(User $member, ?string $committee): void
    {
        $previousCommittees = $member->committees ?? [];
        $committees = $committee ? [$committee] : [];
        if ($previousCommittees === $committees) {
            return;
        }

        $committeeNames = Committee::query()
            ->whereIn('key', $previousCommittees)
            ->pluck('name', 'key');
        $previousNames = array_map(
            fn ($key) => $committeeNames[$key] ?? config('admin.committees.'.$key.'.name', $key),
            $previousCommittees
        );
        $committeeName = $committee
            ? Committee::query()->where('key', $committee)->value('name')
            : 'Unassigned';

        $member->forceFill(['committees' => $committee ? $committees : null])->save();
        AuditLogger::security(
            'SB committee assignment updated',
            $member->username.' · '.($previousNames ? implode(', ', $previousNames) : 'Unassigned').' → '.$committeeName
        );
    }

    public function toggle(Request $request, User $member)
    {
        if ($member->isAdmin() && $member->id === $request->user()->id) {
            return back()->withErrors(['members'=>'You cannot deactivate or reactivate your own administrator account.']);
        }
        if ($member->role === 'citizen' && $member->status === 'pending') {
            return back()->withErrors(['members'=>'Citizen accounts must complete email activation before they can be toggled.']);
        }
        if (in_array($member->status, ['pending', 'declined'], true)) {
            return back()->withErrors(['members'=>'Pending or declined municipal staff accounts cannot be toggled.']);
        }
        $deactivate = $member->is_active;
        $member->forceFill([
            'is_active' => ! $deactivate,
            'status' => $deactivate ? 'deactivated' : 'active',
        ])->save();
        AuditLogger::security($deactivate?'Account deactivated':'Account reactivated',$member->username);

        return back()->with('status',$deactivate?'Account deactivated.':'Account reactivated.');
    }

    public function approve(User $member)
    {
        if (! $member->isSbMember() || $member->status !== 'pending') {
            return back()->withErrors(['members'=>'Only pending municipal staff accounts can be approved.']);
        }

        $member->forceFill([
            'is_active' => true,
            'status' => 'active',
        ])->save();
        AuditLogger::security('Municipal staff approved', $member->username);

        return back()->with('status','Municipal staff account approved.');
    }

    public function decline(User $member)
    {
        if (! $member->isSbMember() || $member->status !== 'pending') {
            return back()->withErrors(['members'=>'Only pending municipal staff accounts can be declined.']);
        }

        $member->forceFill([
            'is_active' => false,
            'status' => 'declined',
        ])->save();
        AuditLogger::security('Municipal staff declined', $member->username);

        return back()->with('status','Municipal staff account declined.');
    }

    public function changePassword(Request $request, User $member)
    {
        $data = $request->validateWithBag('changePassword', [
            'change_password_member_id' => ['required', 'in:'.$member->id],
            'password' => ['required', 'confirmed', PasswordPolicy::rule()],
        ], [
            'change_password_member_id.in' => 'The account selection is invalid. Please try again.',
            'password.confirmed' => 'The two passwords do not match.',
            'password.min' => 'Use at least 8 characters.',
        ]);

        $member->forceFill([
            'password' => Hash::make($data['password']),
            'password_changed_at' => now(),
            'must_change_password' => false,
        ])->save();
        AuditLogger::security('Account password changed', $member->username);

        return back()->with('status', 'Password changed for '.$member->username.'.');
    }

    /** Check accounts (read-only: no role changes, no new accounts). */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $role = $request->query('role');
        $status = $request->query('status');
        $members = User::query()
            ->when($q !== '', fn ($query) => $query->where(function ($where) use ($q) {
                $like = '%'.$q.'%';
                $where->where('name','like',$like)
                    ->orWhere('username','like',$like)
                    ->orWhere('email','like',$like)
                    ->orWhere('psn','like',$like);

                $psnDigits = PsnFormatter::digits($q);
                if ($psnDigits !== '') {
                    $where->orWhereRaw("REPLACE(psn, '-', '') LIKE ?", ['%'.$psnDigits.'%']);
                }
            }))
            ->when($role && in_array($role,['citizen','sb_member','admin'],true), fn ($query) => $query->where('role',$role))
            ->when($status && in_array($status,['active','pending','declined','deactivated'],true), fn ($query) => $query->where('status',$status))
            ->orderByDesc('is_active')->orderBy('name')->get();
        return view('admin.members', [
            'members' => $members,
            'committees' => Committee::query()->orderBy('name')->get(),
            'filters' => ['q'=>$q,'role'=>$role,'status'=>$status],
            'activity' => AuditLog::latest()->limit(10)->get(),
        ]);
    }

    /** Remove an account. Administrator accounts (including your own) cannot be removed here. */
    public function destroy(Request $request, User $member)
    {
        if ($member->isAdmin()) {
            return back()->withErrors(['members' => 'Administrator accounts cannot be deleted.']);
        }
        if ($member->is_active) {
            return back()->withErrors(['members'=>'Deactivate this account before it can be permanently deleted.']);
        }
        $request->validateWithBag('remove', [
            'username_confirm' => ['required','in:'.$member->username],
        ], ['username_confirm.in'=>'The username you typed does not match.']);

        $label = $member->name.' · '.$member->email.' · '.$member->roleLabel();
        $member->delete();

        AuditLogger::security('Account removed', $label);

        return back()->with('status', 'The account was removed. Its history was kept.');
    }
}
