<?php

use App\Models\BookingRequest;
use App\Models\User;
use App\Support\ReservationWorkflow;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing') || ! preg_match('/^sakabudoy_booking_test_[a-z0-9_]+$/', DB::connection()->getDatabaseName())) {
    exit(1);
}

[, $action, $bookingId, $actorId] = $argv;
$booking = BookingRequest::findOrFail($bookingId);
$actor = User::findOrFail($actorId);
echo 'connection:'.DB::selectOne('SELECT CONNECTION_ID() AS id')->id.PHP_EOL;
flush();

try {
    $workflow = $app->make(ReservationWorkflow::class);
    if ($action === 'block') {
        $workflow->blockTime([
            'bookable_space_id' => $booking->bookable_space_id,
            'starts_at' => $booking->starts_at,
            'ends_at' => $booking->ends_at,
            'reason' => 'maintenance',
        ], $actor);
        echo 'result:blocked'.PHP_EOL;
    } elseif ($action === 'deactivate') {
        $workflow->setSpaceActive($booking->space, false);
        echo 'result:deactivated'.PHP_EOL;
    } else {
        $workflow->confirm($booking, $actor);
        echo 'result:confirmed'.PHP_EOL;
    }
} catch (ValidationException $exception) {
    $errors = $exception->errors();
    if (! str_contains($errors['booking'][0] ?? '', 'overlaps the requested time')
        && ! str_contains($errors['space'][0] ?? '', 'confirmed booking #')
        && ! str_contains($errors['bookable_space_id'][0] ?? '', 'open for bookings')) {
        throw $exception;
    }
    echo 'result:conflict'.PHP_EOL;
}
