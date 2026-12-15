<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Set a new password</title>
</head>
<body style="font-family: sans-serif; max-width: 360px; margin: 3rem auto;">
    <h1>Set a new password</h1>

    @if ($errors->any())
        <ul style="color: #b00020;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('password.reset.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <p>
            <label>Email<br>
                <input type="email" name="email" value="{{ old('email') }}" required style="width: 100%;">
            </label>
        </p>
        <p>
            <label>New password (at least 8 characters)<br>
                <input type="password" name="password" required minlength="8" style="width: 100%;">
            </label>
        </p>
        <p>
            <label>Confirm new password<br>
                <input type="password" name="password_confirmation" required minlength="8" style="width: 100%;">
            </label>
        </p>
        <p><button type="submit">Save password</button></p>
    </form>
</body>
</html>
