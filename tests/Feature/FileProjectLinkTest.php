<?php

use App\Models\FileManagement\File;
use App\Models\Organization\EmployeeProfile;
use App\Models\Projects\Project;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->admin = User::factory()->create(['is_active' => true]);
    $this->admin->assignRole('Super Admin');
    $this->admin->employeeProfile()->create(['employee_code' => 'LK-'.strtoupper(uniqid()), 'employment_status' => 'active']);
    $this->emp = User::factory()->create(['is_active' => true]);
    $this->emp->assignRole('Employee');
    $this->emp->employeeProfile()->create(['employee_code' => 'LE-'.strtoupper(uniqid()), 'employment_status' => 'active']);
    Storage::fake('local');
});

it('lets superadmin link a file to a project and unlink it', function () {
    $project = Project::create(['name' => 'P1', 'code' => 'P1', 'status' => 'Planning', 'created_by' => $this->admin->id]);
    $file = File::create(['name' => 'a.txt', 'disk' => 'local', 'path' => 'files/a.txt', 'visibility' => 'private']);

    $this->actingAs($this->admin)->post("/files/{$file->id}/project", ['project_id' => $project->id])
        ->assertRedirect();
    expect($file->fresh()->project_id)->toBe($project->id);

    $this->actingAs($this->admin)->post("/files/{$file->id}/project", ['project_id' => null])->assertRedirect();
    expect($file->fresh()->project_id)->toBeNull();
});

it('forbids non-superadmin from linking files to projects', function () {
    $project = Project::create(['name' => 'P2', 'code' => 'P2', 'status' => 'Planning', 'created_by' => $this->admin->id]);
    $file = File::create(['name' => 'b.txt', 'disk' => 'local', 'path' => 'files/b.txt', 'visibility' => 'private']);

    $this->actingAs($this->emp)->post("/files/{$file->id}/project", ['project_id' => $project->id])
        ->assertForbidden();
});

it('deletes a file via the route', function () {
    $file = File::create(['name' => 'c.txt', 'disk' => 'local', 'path' => 'files/c.txt', 'visibility' => 'private', 'uploaded_by' => $this->admin->employeeProfile->id]);
    Storage::disk('local')->put('files/c.txt', 'x');

    $this->actingAs($this->admin)->delete("/files/{$file->id}")->assertRedirect('/files');
    expect(File::find($file->id))->toBeNull();
});
