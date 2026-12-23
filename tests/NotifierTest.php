<?php

use OzanKurt\Notify3\Facades\Notify3;
use OzanKurt\Notify3\Notifier;

it('flashes toasts through the facade, in order, with title and options', function () {
    Notify3::success('Saved', 'Profile')->error('Failed', null, ['duration' => 0]);
    Notify3::toast(['type' => 'loading', 'message' => 'Working', 'id' => 'job']);

    expect(session('notify3'))->toBe([
        ['type' => 'success', 'message' => 'Saved', 'title' => 'Profile'],
        ['type' => 'error', 'message' => 'Failed', 'duration' => 0],
        ['type' => 'loading', 'message' => 'Working', 'id' => 'job'],
    ]);
    // Flashed, so it survives the redirect to the next request.
    expect(session()->get('_flash.new'))->toContain('notify3');
});

it('has warning and info shortcuts', function () {
    Notify3::warning('Careful')->info('FYI', 'Note');
    expect(array_column(session('notify3'), 'type'))->toBe(['warning', 'info']);
});

it('offers a notify3() helper that returns the notifier or flashes a toast', function () {
    expect(notify3())->toBeInstanceOf(Notifier::class);
    notify3('Saved');
    notify3('Nope', 'error', ['title' => 'Upload']);
    expect(session('notify3'))->toBe([
        ['type' => 'success', 'message' => 'Saved'],
        ['type' => 'error', 'message' => 'Nope', 'title' => 'Upload'],
    ]);
});

it('pull() empties the session so a toast shows once', function () {
    Notify3::success('Once');
    expect(app(Notifier::class)->pull())->toHaveCount(1);
    expect(session()->has('notify3'))->toBeFalse();
    expect(app(Notifier::class)->pending())->toBe([]);
});
