<?php

use App\Enums\TeamPermission;
use App\Enums\TeamRole;

test('owners hold every permission', function () {
    expect(TeamRole::Owner->permissions())->toBe(TeamPermission::cases());
});

test('admins run projects and money but not the studio itself', function (TeamPermission $permission, bool $allowed) {
    expect(TeamRole::Admin->hasPermission($permission))->toBe($allowed);
})->with([
    [TeamPermission::UpdateTeam, true],
    [TeamPermission::CreateInvitation, true],
    [TeamPermission::CancelInvitation, true],
    [TeamPermission::ManageTemplates, true],
    [TeamPermission::CreateProject, true],
    [TeamPermission::UpdateProject, true],
    [TeamPermission::ManageRevisions, true],
    [TeamPermission::ManagePayments, true],
    [TeamPermission::ManageCosts, true],
    [TeamPermission::ModerateSiteUpdates, true],
    [TeamPermission::DeleteTeam, false],
    [TeamPermission::AddMember, false],
    [TeamPermission::UpdateMember, false],
    [TeamPermission::RemoveMember, false],
    [TeamPermission::PublishProfile, false],
    [TeamPermission::CancelProject, false],
]);

test('members hold no restricted permission', function () {
    expect(TeamRole::Member->permissions())->toBe([]);
});

test('roles are labelled in Indonesian', function () {
    expect(array_map(fn (TeamRole $role) => $role->label(), TeamRole::cases()))
        ->toBe(['Pemilik', 'Admin', 'Anggota']);
});
