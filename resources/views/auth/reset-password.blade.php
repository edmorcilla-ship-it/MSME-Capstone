@extends('layouts.app', ['title' => 'Choose a new password'])

@section('content')
    <section class="card narrow">
        <h1>Choose a new password</h1>
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required>

            <label for="password">New password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required>

            <label for="password_confirmation">Confirm new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

            <div class="actions"><button type="submit">Save new password</button></div>
        </form>
    </section>
@endsection
