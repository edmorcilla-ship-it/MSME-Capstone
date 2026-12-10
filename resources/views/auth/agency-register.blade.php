@extends('layouts.app', ['title' => 'Agency representative registration'])

@section('content')
    <section class="card narrow">
        <h1>Request an agency account</h1>
        <p>Register as a representative of an active agency. An administrator must approve your account before you can log in.</p>

        @if ($agencies->isEmpty())
            <p role="status">There are no active agencies available for registration. Please contact the portal administrator.</p>
        @else
            <form method="POST" action="{{ route('agency.register.store') }}">
                @csrf
                <label for="name">Your name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="255" required autofocus>

                <label for="agency_id">Agency</label>
                <select id="agency_id" name="agency_id" required>
                    <option value="">Select your agency</option>
                    @foreach ($agencies as $agency)
                        <option value="{{ $agency->id }}" @selected((string) old('agency_id') === (string) $agency->id)>{{ $agency->name }}</option>
                    @endforeach
                </select>

                <label for="email">Work email address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>

                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>

                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>

                <div class="actions"><button type="submit">Submit account request</button></div>
            </form>
        @endif

        <p>Already have an account? <a href="{{ route('login') }}">Log in</a></p>
    </section>
@endsection
