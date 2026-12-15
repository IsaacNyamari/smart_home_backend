<p>Hello {{ $userName }},</p>

<p>Use this link to set a new password (it works once and expires in 60 minutes):<br>
<a href="{{ $resetUrl }}">{{ $resetUrl }}</a></p>

<p>If you did not ask for this, ignore this email. Your password stays the same.</p>
