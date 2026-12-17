@extends('legal.layout')

@section('title', 'Privacy Policy')

@section('content')
<h1>Privacy Policy</h1>
<p class="meta">Effective date: 17 December 2026</p>

<p>This Privacy Policy explains how SolutionBowl ("we", "us", "our") collects, uses and protects information when you use the <strong>WorkMate</strong> mobile application (the "App") and its related services. WorkMate is a workplace assistance app. It lets employees of an organisation send service requests (for example tea, water or help at their desk) to an office assistant, and talk with them by text and voice.</p>
<p>The App is for staff of organisations that use WorkMate (each one an "Organisation"). Your Organisation creates your account. By using the App, you agree to this Policy.</p>

<h2>1. Information we collect</h2>
<p><strong>Account information (provided by your Organisation or by you):</strong></p>
<ul>
    <li>Name and mobile phone number (used to sign in with a one-time password, OTP).</li>
    <li>Work details such as employee role (employee or office assistant), department, designation, and desk, cabin or room number.</li>
    <li>Preferred app language (for example English, Hindi or Bengali).</li>
</ul>
<p><strong>Content you create in the App:</strong></p>
<ul>
    <li>Service requests: their category, instructions, status and timestamps.</li>
    <li>Text messages and quick replies sent within a request.</li>
    <li><strong>Voice recordings</strong>: only when you press the record button to send a voice message. We transcribe these recordings to text and translate them so the other person can understand them.</li>
    <li>Audio messages we generate from request text (text-to-speech) so the office assistant can hear them.</li>
</ul>
<p><strong>Device and technical information:</strong></p>
<ul>
    <li>A push-notification token and basic device information (platform), used to deliver notifications and request alerts.</li>
    <li>Server logs such as IP address, request times and error information, used for security and troubleshooting.</li>
</ul>
<p><strong>What we do not collect:</strong> we do not collect your location, contacts, photos, files or advertising identifiers. The App contains no advertising and does not track you across other apps or websites.</p>

<h2>2. How we use information</h2>
<ul>
    <li>To create and manage your account and verify your identity at sign-in.</li>
    <li>To deliver service requests and messages between employees and office assistants.</li>
    <li>To turn text into speech, voice into text, and translate messages into the recipient's language.</li>
    <li>To send notifications and incoming-request alerts.</li>
    <li>To keep the service secure, prevent misuse, fix problems and improve the App.</li>
    <li>To comply with legal obligations.</li>
</ul>
<p>We do <strong>not</strong> sell your personal information. We do not use it for advertising.</p>

<h2>3. App permissions</h2>
<ul>
    <li><strong>Microphone</strong>: to record voice messages, only when you choose to record.</li>
    <li><strong>Notifications</strong>: to tell you about new requests, replies and status changes.</li>
    <li><strong>Full-screen alerts, display over other apps, run in background, start at boot, ignore battery optimisation</strong> (Android, office assistants): so an incoming request can ring and show on screen promptly, even when the App is closed.</li>
    <li><strong>Internet / network state</strong>: to connect to our servers.</li>
</ul>
<p>You can turn off any permission in your device settings. Some features may then stop working.</p>

<h2>4. How information is shared</h2>
<p>We share information only as described below:</p>
<ul>
    <li><strong>Within your Organisation:</strong> the other people on a request can see its content. For example, an office assistant sees the employee's name, cabin and request. Your Organisation's administrators can view and manage accounts and request records.</li>
    <li><strong>Service providers</strong> who process data on our behalf, under confidentiality obligations:
        <ul>
            <li>Google Cloud (Speech-to-Text, Text-to-Speech and Translation APIs), to process voice and text content.</li>
            <li>Google Firebase Cloud Messaging, to deliver push notifications.</li>
            <li>Our cloud hosting provider, which stores the App's data.</li>
            <li>An SMS provider, if used, to deliver sign-in OTP codes.</li>
        </ul>
    </li>
    <li><strong>Legal reasons:</strong> when required by law, or to protect the rights, safety and property of users, the public or us.</li>
</ul>

<h2>5. Data retention</h2>
<p>We keep account information while your account is active, or for as long as your Organisation uses WorkMate. We keep request records, messages and audio as long as needed to provide the service and keep work records for your Organisation. We then delete or anonymise them. Server logs are kept for a limited period for security purposes.</p>

<h2>6. Account and data deletion</h2>
<p>You can ask us to delete your account and the personal data linked to it. Email us at <a href="mailto:admin@solutionbowl.com">admin@solutionbowl.com</a> from your registered contact, or ask your Organisation's administrator. Include your name and registered mobile number. We will confirm the request and delete your data within 30 days. We may keep some data where the law requires it.</p>

<h2>7. Security</h2>
<p>All data is sent over encrypted connections (HTTPS). Sign-in tokens are kept in your device's secure storage, and access to our servers is restricted. No method of transmission or storage is completely secure, but we work to protect your information.</p>

<h2>8. Your rights</h2>
<p>Depending on where you live, you may have the right to access, correct, delete or restrict use of your personal data, and to withdraw consent. This includes rights under India's Digital Personal Data Protection Act, 2023. To use these rights, contact us at the address below.</p>

<h2>9. Children</h2>
<p>WorkMate is a workplace tool and is not meant for anyone under 18. We do not knowingly collect data from children.</p>

<h2>10. Changes to this Policy</h2>
<p>We may update this Policy from time to time. We will post the new version on this page and update the effective date. If the changes are significant, we will also notify you in the App.</p>

<h2>11. Contact us</h2>
<p>SolutionBowl<br>Email: <a href="mailto:admin@solutionbowl.com">admin@solutionbowl.com</a></p>
@endsection
