@extends('layouts.app', ['title' => 'Log in'])

@section('content')
    <section class="card narrow">
        <h1>Welcome back</h1>
        <p>Log in to continue to your account.</p>
        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>

            <label for="password">Password</label>
            <div class="password-field">
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <button class="password-toggle" type="button" aria-label="Show password" aria-controls="password" aria-pressed="false">
                    <svg class="password-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                    <svg class="password-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 6.1A10.8 10.8 0 0 1 12 6c6 0 9.5 6 9.5 6a16 16 0 0 1-2.1 2.8M6.2 6.2C3.8 8 2.5 12 2.5 12s3.5 6 9.5 6c1.2 0 2.3-.2 3.3-.6M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>

            <label>
                <input type="checkbox" name="remember" value="1" style="width:auto; margin-right:6px">
                Remember me
            </label>

            <div class="actions"><button type="submit">Log in</button></div>
        </form>
        <p>New here? <a href="{{ route('register') }}">Create an account</a></p>
        <p>Represent an agency? <a href="{{ route('agency.register') }}">Request an agency account</a></p>
        <p><a href="{{ route('password.request') }}">Forgot your password?</a></p>
    </section>
@endsection
