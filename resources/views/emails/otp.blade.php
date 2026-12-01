<x-mail::message>
# Verify your email

Hello, **{{ $firstName }}**!

Enter this code to finish creating your HRIS account:

<x-mail::panel>
# {{ $otp }}
</x-mail::panel>

The code works for **10 minutes**.

@if ($verifyUrl)
Or verify with one click:

<x-mail::button :url="$verifyUrl">
Verify my email
</x-mail::button>

The button works for **60 minutes**.

@endif
Never share this code. The HR office will not ask you for it.

If you did not sign up, ignore this email and do not press the button.

Thank you,<br>
DA RFO 5 - HRIS
</x-mail::message>
