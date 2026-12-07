@extends('layouts.staff')

@section('heading', 'Staff access')

@section('subtitle', 'Manage Manager access and local staff accounts.')

@section('booking-content')

    <div class="staff-overview">
        <x-staff.card>
            <h2>Grant Manager access</h2>
            <p>The staff member must first sign in with their own Google account.</p>
            <form class="booking-form" method="post" action="{{ route('staff.managers.store') }}" data-staff-action>
                @csrf
                <x-staff.field for-id="manager-email" label="Staff member’s Google email">
                    <input id="manager-email" type="email" name="email" value="{{ is_string(old('email')) ? old('email') : '' }}" required>
                </x-staff.field>
                <x-staff.button type="submit">Grant Manager access</x-staff.button>
            </form>
        </x-staff.card>
        @if (config('app.env') === 'local')
            <x-staff.card>
                <h2>Create a local Manager</h2>
                <form class="booking-form" method="post" action="{{ route('staff.managers.local.store') }}" data-staff-action>
                    @csrf
                    <x-staff.field for-id="local-manager-name" label="Name">
                        <input id="local-manager-name" name="name" value="{{ is_string(old('name')) ? old('name') : '' }}" required>
                    </x-staff.field>
                    <x-staff.field for-id="local-manager-email" label="Email">
                        <input id="local-manager-email" name="email" type="email" value="{{ is_string(old('email')) ? old('email') : '' }}" required>
                    </x-staff.field>
                    <x-staff.field for-id="local-manager-password" label="Password">
                        <input id="local-manager-password" name="password" type="password" minlength="12" autocomplete="new-password" required>
                    </x-staff.field>
                    <x-staff.field for-id="local-manager-confirmation" label="Confirm password">
                        <input id="local-manager-confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
                    </x-staff.field>
                    <x-staff.button type="submit">Create Manager</x-staff.button>
                </form>
            </x-staff.card>
        @endif
    </div>

    <x-staff.card class="booking-action" aria-labelledby="current-managers">
        <h2 id="current-managers">Current Managers</h2>
        @if ($managers->isNotEmpty())
            <p>Revoking access changes the account to Guest and retains its staff activity.</p>
            <ul class="staff-preview">
                @foreach ($managers as $manager)
                    <x-staff.row as="li">
                        <strong>{{ $manager->name }}</strong>
                        <span>{{ $manager->email }}</span>
                        <form method="post" action="{{ route('staff.managers.revoke', $manager) }}" data-staff-action>
                            @csrf
                            <x-staff.button type="submit" variant="ghost" :aria-label="'Revoke Manager access for '.$manager->email">Revoke access</x-staff.button>
                        </form>
                    </x-staff.row>
                @endforeach
            </ul>
        @else
            <p>No Managers currently have access.</p>
        @endif
    </x-staff.card>
@endsection
