<?php

use App\Models\FileManagement\File;
use App\Models\FileManagement\Folder;
use App\Models\Organization\EmployeeProfile;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->admin = User::factory()->create(['is_active' => true]);
    $this->admin->assignRole('Super Admin');
    $this->admin->employeeProfile()->create(['employee_code' => 'ADM-'.strtoupper(uniqid()), 'employment_status' => 'active']);
});

it('uploads multiple files at once', function () {
    Storage::fake('local');
    $files = [UploadedFile::fake()->create('a.txt', 10), UploadedFile::fake()->create('b.pdf', 20)];
    $this->actingAs($this->admin)->post('/files', ['documents' => $files, 'visibility' => 'private'])
        ->assertRedirect('/files');
    expect(File::count())->toBe(2);
});

it('creates a secure folder with hashed PIN via route', function () {
    $this->actingAs($this->admin)->post('/files/folders', [
        'name' => 'Secrets', 'is_secure' => '1', 'pin' => '4321', 'pin_confirm' => '4321',
    ])->assertRedirect();
    $f = Folder::where('name', 'Secrets')->first();
    expect($f->is_secure)->toBeTrue()
        ->and($f->vault_signature)->not->toBeNull()
        ->and(Hash::check('4321', $f->vault_signature))->toBeTrue()
        ->and($f->toArray())->not->toHaveKey('vault_signature');
});

it('rejects secure folder without matching PIN confirmation', function () {
    $this->actingAs($this->admin)->post('/files/folders', [
        'name' => 'Bad', 'is_secure' => '1', 'pin' => '4321', 'pin_confirm' => '9999',
    ])->assertSessionHasErrors();
});

it('renames and deletes a folder', function () {
    $folder = Folder::create(['name' => 'Old', 'owner_id' => $this->admin->employeeProfile->id, 'visibility' => 'private']);
    $this->actingAs($this->admin)->put("/files/folders/{$folder->id}", ['name' => 'New'])->assertRedirect();
    expect($folder->fresh()->name)->toBe('New');
    $this->actingAs($this->admin)->delete("/files/folders/{$folder->id}")->assertRedirect('/files');
    expect(Folder::find($folder->id))->toBeNull();
});
