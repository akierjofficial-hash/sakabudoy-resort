<?php

use App\Models\BookableSpace;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('resort:bootstrap-owner {email} {--local : Create a password account for local development} {--password : Create a staff password account}', function (): int {
    $email = Str::lower(trim($this->argument('email')));
    $password = null;
    if ($this->option('local') || $this->option('password')) {
        if (config('app.env') !== 'local' && ! ($this->option('password') && config('resort.staff_password_login'))) {
            $this->error('Password accounts require local mode or --password with STAFF_PASSWORD_LOGIN enabled.');

            return 1;
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $this->error('Enter a valid email address.');

            return 1;
        }
        if (User::where('role', User::OWNER)->exists()) {
            $this->error('An Owner already exists.');

            return 1;
        }
        $password = $this->secret('Choose a password (at least 12 characters, at most 72 bytes)', fallback: false);
        if (! is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72
            || $password !== $this->secret('Confirm the password', fallback: false)) {
            $this->error('The passwords must match and meet the length requirements.');

            return 1;
        }
    }

    $lock = Cache::lock('resort:bootstrap-owner', 30);
    if (! $lock->get()) {
        $this->error('Another owner setup is in progress.');

        return 1;
    }

    try {
        if (User::where('role', User::OWNER)->exists()) {
            $this->error('An Owner already exists.');

            return 1;
        }

        if ($password !== null) {
            try {
                User::forceCreate(['name' => 'Resort Owner', 'email' => $email, 'password' => $password, 'role' => User::OWNER]);
            } catch (UniqueConstraintViolationException) {
                $this->error('An account already uses that email address.');

                return 1;
            }
        } else {
            $updated = User::where('email', $email)
                ->whereNotNull('google_id')->whereNotNull('email_verified_at')
                ->where('role', User::GUEST)->update(['role' => User::OWNER]);

            if (! $updated) {
                $this->error('Sign in once as a Guest with that verified Google email, then rerun this command.');

                return 1;
            }
        }

        $this->info('First Owner configured.');

        return 0;
    } finally {
        $lock->release();
    }
})->purpose('Set up the first Owner account');

Artisan::command('resort:add-space {name} {type} {capacity}', function (): int {
    $validator = Validator::make([
        'name' => trim($this->argument('name')),
        'type' => $this->argument('type'),
        'capacity' => $this->argument('capacity'),
    ], BookableSpace::DETAIL_RULES + [
        'type' => ['required', Rule::in(BookableSpace::TYPES)],
    ]);

    if ($validator->fails()) {
        $this->error(implode(' ', $validator->errors()->all()));

        return 1;
    }

    $data = $validator->validated();
    $space = BookableSpace::firstOrCreate(['name' => $data['name']], $data);
    if (! $space->wasRecentlyCreated) {
        $this->error('A space with that name already exists.');

        return 1;
    }

    $this->info("Added {$space->name}.");

    return 0;
})->purpose('Add a room, cottage, or event venue with its approved capacity');
