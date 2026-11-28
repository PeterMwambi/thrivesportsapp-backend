<x-mail::message>
    # Welcome to Thrive Sports Kenya!

    Hello {{ $coachName }},

    An administrator has created a coach account for you on the Thrive Sports Kenya platform.

    To activate your account, please set your password using the secure link below.

    <x-mail::button :url="$setupUrl" color="success">
        Set Up My Password
    </x-mail::button>

    **Important security information**

    - This link is valid for a limited time.
    - The link can only be used once.
    - Do not share this link with anyone.
    - If the link expires, contact your programme administrator to request another one.

    Once your password has been set, you can log in and access your coach account.

    Welcome aboard!

    Regards,

    **Thrive Sports Kenya Team**
</x-mail::message>
