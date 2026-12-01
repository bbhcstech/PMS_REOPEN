<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\User;
use App\Models\ProjectUser;
use Illuminate\Http\Request;

class ProjectUserController extends Controller
{
    // Show all members of a project
    public function index($projectId)
    {
        \App\Services\ClientPortalSchema::ensure();
        $project = Project::with(['users', 'projectManager'])->findOrFail($projectId);
        $this->authorizeProjectAccess($project);

        $members = $project->users()->withPivot('hourly_rate', 'role', 'created_at')->get();

        return view('admin.projects.members.index', compact('project', 'members'));
    }

    private function canManageProjectMembers(?Project $project = null): bool
    {
        $user = auth()->user();
        if (! $user || ! $user->company_id) {
            return false;
        }
        if (in_array(strtolower((string) $user->role), ['admin', 'hr', 'manager'], true)) {
            return true;
        }
        return $project
            && (int) $project->project_manager_id === (int) $user->id
            && $user->isWorkforceActive();
    }

    // Add new member form
    public function create($projectId)
    {
        \App\Services\ClientPortalSchema::ensure();
        $project = Project::findOrFail($projectId);
        abort_unless($this->canManageProjectMembers($project), 403);
        \App\Services\TenantScope::authorizeCompany($project->company_id);

        $users = User::with('employeeDetail')
            ->where('company_id', auth()->user()->company_id)
            ->whereRaw('LOWER(role) <> ?', ['client'])
            ->whereNull('archived_at')
            ->orderBy('name')
            ->get()
            ->filter->isWorkforceActive()
            ->values();

        return view('admin.projects.members.create', compact('project', 'users'));
    }

    // Store new member
    public function store(Request $request, $projectId)
    {
        \App\Services\ClientPortalSchema::ensure();
        $project = Project::findOrFail($projectId);
        abort_unless($this->canManageProjectMembers($project), 403);
        \App\Services\TenantScope::authorizeCompany($project->company_id);

        $request->validate([
            'user_id' => ['required', \Illuminate\Validation\Rule::exists('tenant.users', 'id')->where('company_id', auth()->user()->company_id)],
            'hourly_rate' => 'nullable|numeric',
            'role' => 'required|string|max:255',
        ]);

        $memberUser = User::where('company_id', auth()->user()->company_id)->findOrFail($request->user_id);
        if (strtolower((string) $memberUser->role) === 'client') {
            return redirect()->back()->withInput()->with('error', 'Client accounts cannot be added as internal project developers.');
        }
        if (! $memberUser->isWorkforceActive()) {
            return redirect()->back()->withInput()->with('error', 'Inactive or resigned employees cannot be newly assigned to projects.');
        }

        if ($project->users()->where('users.id', $memberUser->id)->exists()) {
            return redirect()->route('project-members.index', $projectId)->with('error', $memberUser->name . ' is already a member of this project.');
        }

        $project->users()->attach($memberUser->id, [
            'hourly_rate' => $request->hourly_rate ?? 0,
            'role' => $request->role,
            'assigned_by' => auth()->id(),
            'assigned_at' => now(),
        ]);

        return redirect()->route('project-members.index', $projectId)->with('success', 'Member added.');
    }

    // Remove member
    public function destroy($projectId, $userId)
    {
        \App\Services\ClientPortalSchema::ensure();
        $project = Project::findOrFail($projectId);
        abort_unless($this->canManageProjectMembers($project), 403);
        \App\Services\TenantScope::authorizeCompany($project->company_id);

        $project->users()->detach($userId);

        return redirect()->route('project-members.index', $projectId)->with('success', 'Member removed.');
    }

    private function authorizeProjectAccess(Project $project): void
    {
        $user = auth()->user();

        if (! $user || ! $user->company_id) {
            abort(403);
        }

        \App\Services\TenantScope::authorizeCompany($project->company_id);

        if ($this->canManageProjectMembers($project)) {
            return;
        }

        if (in_array(strtolower((string) $user->role), ['employee', 'developer', 'dev'], true)) {
            abort_unless($project->users->contains('id', $user->id), 403);
            return;
        }

        abort(403);
    }
}
