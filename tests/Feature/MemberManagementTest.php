<?php

use App\Enums\MemberStatus;
use App\Models\AuditLog;
use App\Models\Billing;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

describe('store', function () {
    it('creates a member with an automatically assigned member number', function () {
        Storage::fake('public');
        $chapter = Chapter::factory()->create();

        $response = $this->actingAs(clubOfficer(User::ROLE_SECRETARY, $chapter))->post(route('members.store'), [
            'chapter_id' => $chapter->id,
            'first_name' => 'Jose',
            'last_name' => 'Rizal',
            'status' => MemberStatus::Active->value,
            'photo' => UploadedFile::fake()->image('photo.jpg'),
        ]);

        $member = Member::query()->sole();
        $response->assertRedirect(route('members.show', $member));
        expect($member->member_no)->toBe('MEM-'.now()->format('Y').'-0001')
            ->and($member->photo_path)->not->toBeNull();
        Storage::disk('public')->assertExists($member->photo_path);
    });

    it('increments member numbers', function () {
        $chapter = Chapter::factory()->create();
        $admin = staff();

        foreach (['Andres', 'Emilio'] as $name) {
            $this->actingAs($admin)->post(route('members.store'), [
                'chapter_id' => $chapter->id, 'first_name' => $name, 'last_name' => 'Test', 'status' => 'active',
            ]);
        }

        expect(Member::query()->orderBy('id')->pluck('member_no')->all())
            ->toBe(['MEM-'.now()->format('Y').'-0001', 'MEM-'.now()->format('Y').'-0002']);
    });

    it('requires a name, chapter, and status', function () {
        $this->actingAs(staff())->post(route('members.store'), [])
            ->assertSessionHasErrors(['first_name', 'last_name', 'chapter_id', 'status']);
    });

    it('forbids roles without member management', function () {
        $this->actingAs(staff(User::ROLE_TREASURER))
            ->post(route('members.store'), [])
            ->assertForbidden();
    });
});

describe('update', function () {
    it('records the changed fields in the audit trail', function () {
        $admin = staff();
        $member = Member::factory()->create(['last_name' => 'Old']);

        $this->actingAs($admin)->put(route('members.update', $member), [
            ...$member->only(['chapter_id', 'first_name']),
            'last_name' => 'New',
            'status' => $member->status->value,
        ])->assertRedirect(route('members.show', $member));

        $log = AuditLog::query()->where('event', 'updated')->where('auditable_id', $member->id)->sole();
        expect($log->user_id)->toBe($admin->id)
            ->and($log->old_values)->toBe(['last_name' => 'Old'])
            ->and($log->new_values)->toBe(['last_name' => 'New']);
    });
});

describe('destroy', function () {
    it('refuses to archive a member with outstanding billings', function () {
        $member = Member::factory()->create();
        Billing::factory()->for($member)->create();

        $this->actingAs(staff())->delete(route('members.destroy', $member));

        expect($member->fresh()->trashed())->toBeFalse();
    });

    it('archives a member without outstanding billings', function () {
        $member = Member::factory()->create();

        $this->actingAs(staff())->delete(route('members.destroy', $member))->assertRedirect(route('members.index'));

        expect($member->fresh()->trashed())->toBeTrue();
    });
});

describe('portal invitation', function () {
    it('creates a member account and emails a set-password link', function () {
        Notification::fake();
        $member = Member::factory()->create(['email' => 'brod@example.com']);

        $this->actingAs(staff())->post(route('members.account.store', $member))->assertSessionHasNoErrors();

        $user = $member->fresh()->user;
        expect($user->email)->toBe('brod@example.com')
            ->and($user->hasRole(User::ROLE_MEMBER))->toBeTrue();
        Notification::assertSentTo($user, ResetPasswordNotification::class);
    });

    it('queues the set-password email so it is retried instead of failing the request', function () {
        Queue::fake();
        $member = Member::factory()->create(['email' => 'queued@example.com']);

        $this->actingAs(staff())->post(route('members.account.store', $member))->assertSessionHasNoErrors();

        Queue::assertPushed(
            SendQueuedNotifications::class,
            fn (SendQueuedNotifications $job): bool => $job->notification instanceof ResetPasswordNotification,
        );
    });

    it('requires the member to have an email address', function () {
        $member = Member::factory()->create(['email' => null]);

        $this->actingAs(staff())->post(route('members.account.store', $member))
            ->assertSessionHasErrors(['email' => 'Add an email address to the member before inviting them.']);
    });
});
