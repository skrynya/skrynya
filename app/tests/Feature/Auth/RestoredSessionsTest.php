<?php

use App\Models\User;
use App\Services\Backups\BackupRestoreEpoch;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

it('allows an existing authenticated session before any restore', function (): void {
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk();
    $this->assertAuthenticated();
});

it('invalidates stale web sessions without revoking credentials of newly authenticated devices', function (): void {
    BackupRestoreEpoch::rotate();
    $oldEpoch = BackupRestoreEpoch::current();
    $user = User::factory()->create(['remember_token' => 'current-device-token']);
    BackupRestoreEpoch::rotate();

    $this->actingAs($user)->withSession([
        BackupRestoreEpoch::SESSION_KEY => $oldEpoch,
        '_token' => 'stale-csrf',
        'stale_data' => 'old workspace',
    ])->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionMissing('stale_data')
        ->assertSessionMissing(BackupRestoreEpoch::SESSION_KEY);

    $this->assertGuest();
    expect(session()->token())->not->toBe('stale-csrf')
        ->and($user->fresh()->remember_token)->toBe('current-device-token');
});

it('rejects a session without an epoch after a restore but stamps a fresh login', function (): void {
    BackupRestoreEpoch::rotate();
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();

    Auth::forgetGuards();
    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false))
        ->assertSessionHas(BackupRestoreEpoch::SESSION_KEY, BackupRestoreEpoch::current());

    $this->get(route('dashboard'))->assertOk();
    $this->assertAuthenticatedAs($user);
});

it('does not query the restore state for a guest request', function (): void {
    BackupRestoreEpoch::rotate();
    DB::enableQueryLog();
    $this->get(route('login'))->assertOk();
    $queries = DB::getQueryLog();
    DB::disableQueryLog();
    expect(collect($queries)->contains(fn ($query) => str_contains($query['query'], BackupRestoreEpoch::TABLE)))->toBeFalse();
});
