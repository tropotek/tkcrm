{{-- The first login of a new site. Gone (404) once there is one. --}}
<x-layouts.guest title="Set up tkcrm">
    <p class="text-muted mb-4">This site has no login yet. Make yours to begin.</p>

    <form method="POST" action="{{ route('setup') }}">
        @csrf

        <x-field name="name" label="Name" required autofocus autocomplete="name" />
        <x-field name="email" label="Email address" type="email" required autocomplete="username" />

        <div class="mb-3">
            <label for="timezone" class="form-label">Timezone</label>
            <select id="timezone" name="timezone" required @class(['form-select', 'is-invalid' => $errors->has('timezone')])>
                @foreach ($timezones as $timezone)
                    <option value="{{ $timezone }}"{{ $timezone === old('timezone', App\Models\User::DEFAULT_TIMEZONE) ? ' selected' : '' }}>{{ $timezone }}</option>
                @endforeach
            </select>
            @error('timezone')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" id="password" name="password" required autocomplete="new-password"
                @class(['form-control', 'is-invalid' => $errors->has('password')])>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="form-label">Password again</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" class="form-control">
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-primary">Make the login</button>
        </div>
    </form>
</x-layouts.guest>
