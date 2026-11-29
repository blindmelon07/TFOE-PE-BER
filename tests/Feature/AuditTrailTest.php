<?php

use App\Models\AuditLog;
use App\Models\Chapter;
use App\Models\District;
use App\Models\User;

it('records who created a record and from which IP address', function () {
    $admin = staff();

    $this->actingAs($admin)->post(route('chapters.store'), ['district_id' => District::factory()->create()->id, 'name' => 'Gamma', 'code' => 'GAMMA', 'is_active' => '1']);

    $log = AuditLog::query()->where('event', 'created')->where('auditable_type', (new Chapter)->getMorphClass())->sole();
    expect($log->user_id)->toBe($admin->id)
        ->and($log->ip_address)->toBe('127.0.0.1')
        ->and($log->new_values)->toMatchArray(['name' => 'Gamma', 'code' => 'GAMMA']);
});

it('never stores passwords in the audit trail', function () {
    $user = staff();

    $user->update(['password' => 'a-brand-new-password']);

    $log = AuditLog::query()->where('event', 'updated')->where('auditable_id', $user->id)->latest('id')->first();
    expect($log->new_values['password'])->toBe('********')
        ->and($log->old_values['password'])->toBe('********');
});

it('does not allow audit entries to be changed or deleted', function () {
    $log = AuditLog::factory()->create();

    expect(fn () => $log->update(['event' => 'tampered']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);
});

it('records role changes made by an administrator', function () {
    $admin = staff();
    $user = staff(User::ROLE_SECRETARY);

    $this->actingAs($admin)->put(route('users.update', $user), [
        'name' => $user->name, 'email' => $user->email, 'role' => User::ROLE_TREASURER, 'level' => 'region', 'is_active' => '1',
    ])->assertSessionHasNoErrors();

    expect($user->fresh()->hasRole(User::ROLE_TREASURER))->toBeTrue();
    $this->assertDatabaseHas('audit_logs', ['event' => 'role_changed', 'auditable_id' => $user->id]);
});

it('prevents an administrator from removing their own admin role', function () {
    $admin = staff();

    $this->actingAs($admin)->put(route('users.update', $admin), [
        'name' => $admin->name, 'email' => $admin->email, 'role' => User::ROLE_MEMBER, 'is_active' => '1',
    ]);

    expect($admin->fresh()->hasRole(User::ROLE_ADMIN))->toBeTrue();
});

it('filters the audit trail by event', function () {
    AuditLog::factory()->create(['event' => 'login']);
    AuditLog::factory()->create(['event' => 'payment_voided']);

    $this->actingAs(staff())
        ->get(route('audit-logs.index', ['event' => 'payment_voided']))
        ->assertInertia(fn ($page) => $page->has('logs.data', 1)->where('logs.data.0.event', 'payment_voided'));
});
