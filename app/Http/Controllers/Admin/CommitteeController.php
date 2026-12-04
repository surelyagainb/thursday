<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Committee;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class CommitteeController extends Controller
{
    public function store(Request $request)
    {
        $memberId = filter_var($request->input('return_member_id'), FILTER_VALIDATE_INT);
        if ($memberId === false) {
            abort(404);
        }
        $member = User::query()->where('role', 'sb_member')->findOrFail($memberId);

        $validator = Validator::make($request->all(), [
            'committee_name' => ['required', 'string', 'max:190', 'unique:committees,name'],
        ]);
        if ($validator->fails()) {
            return redirect()
                ->route('admin.members.index', ['edit_member' => $member->id])
                ->withErrors($validator, 'createCommittee')
                ->withInput();
        }
        $data = $validator->validated();
        $baseKey = Str::slug($data['committee_name'], '_');
        if ($baseKey === '') {
            return redirect()
                ->route('admin.members.index', ['edit_member' => $member->id])
                ->withErrors(['committee_name' => 'Enter a committee name containing letters or numbers.'], 'createCommittee')
                ->withInput();
        }

        $key = substr($baseKey, 0, 64);
        $suffix = 2;
        while (Committee::query()->where('key', $key)->exists()) {
            $suffixText = '_'.$suffix++;
            $key = substr($baseKey, 0, 64 - strlen($suffixText)).$suffixText;
        }

        DB::transaction(function () use ($key, $data, $member) {
            $committee = Committee::create([
                'key' => $key,
                'name' => $data['committee_name'],
            ]);

            $previousCommittees = $member->committeeAssignments()
                ->orderBy('committees.key')
                ->pluck('committees.key')
                ->all();
            $previousNames = Committee::query()
                ->whereIn('key', $previousCommittees)
                ->pluck('name', 'key');
            $previousLabel = $previousCommittees
                ? collect($previousCommittees)->map(fn ($committeeKey) => $previousNames[$committeeKey] ?? $committeeKey)->implode(', ')
                : 'Unassigned';
            $member->committeeAssignments()->syncWithoutDetaching([$committee->key]);
            $assignmentKeys = array_values(array_unique([...$previousCommittees, $committee->key]));
            $assignmentNames = $previousNames->all();
            $assignmentNames[$committee->key] = $committee->name;
            $assignmentLabel = collect($assignmentKeys)
                ->map(fn ($committeeKey) => $assignmentNames[$committeeKey] ?? $committeeKey)
                ->implode(', ');
            $member->forceFill([
                'committees' => $assignmentKeys,
            ])->save();

            AuditLogger::security('Committee added', $committee->name);
            AuditLogger::security(
                'SB committee assignment updated',
                $member->username.' · '.$previousLabel.' → '.$assignmentLabel
            );
        });

        return redirect()
            ->route('admin.members.index', ['edit_member' => $member->id])
            ->with('status', 'Committee added and assigned to '.$member->name.'.');
    }
}
