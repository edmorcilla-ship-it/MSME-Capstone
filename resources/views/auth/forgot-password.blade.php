@extends('layouts.app', ['title' => 'Forgot password'])

@section('content')
    <section class="card narrow">
        <h1>Reset your password</h1>
        <p>Enter your account email and we’ll send a link to choose a new password.</p>
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            <div class="actions"><button type="submit">Send reset link</button></div>
        </form>
        <p><a href="{{ route('login') }}">Return to log in</a></p>
    </section>
@endsection
