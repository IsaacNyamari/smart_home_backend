<p>Hello {{ $userName }},</p>

<p>An account has been created for you on the Smart Home server.</p>

<p>Your temporary password is: <strong>{{ $temporaryPassword }}</strong></p>

<p>Set your own password here (the link works once and expires in 60 minutes):<br>
<a href="{{ $setPasswordUrl }}">{{ $setPasswordUrl }}</a></p>

<p>If you did not expect this email, ignore it.</p>
