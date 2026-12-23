@php $contact = str_ends_with(config('mail.from.address'), 'example.com') ? null : config('mail.from.address'); @endphp
<x-legal.layout title="Privacy" updated="23 December 2026">
    <p>TripLedger keeps a shared record of what a group spends on a trip. This page says what we store, who can see it and how to remove it. In short: we keep only what the app needs, show it only to the people on your trips, never sell it and never show ads.</p>

    <h2>What we store</h2>
    <ul>
        <li><strong>Your account:</strong> name, email address and a scrambled form of your password. If you turn on two-step sign-in, an encrypted key for your authenticator app.</li>
        <li><strong>Details you choose to add:</strong> phone number, UPI ID, city, food preference and an emergency contact.</li>
        <li><strong>Trips:</strong> names, dates, plans, the people on them, expenses, how they were split, payments, comments and receipts you attach.</li>
        <li><strong>People without an account:</strong> organisers can add travel companions by name, with details they know. Those details are visible only to that organiser and the organisers of trips the person is on.</li>
        <li><strong>Security records:</strong> the browser and network address of signed-in sessions, so you can see and end them, and a log of changes on each trip.</li>
    </ul>

    <h2>Who can see it</h2>
    <ul>
        <li>People on a trip see that trip’s expenses, balances, payments, comments and receipts. Personal expenses are visible only to whoever added them and the organiser.</li>
        <li>Phone numbers, UPI IDs and emergency contacts are shown only to the person themselves, whoever added them, and the organisers of their trips. Your UPI ID is also shown to people who owe you, so they can pay you, and an organiser can include it when sending the group a list of who pays whom.</li>
        <li>We do not sell, rent or share your data with advertisers. There is no advertising and no third-party tracking on TripLedger.</li>
    </ul>

    <h2>Cookies</h2>
    <p>We use only the cookies needed to keep you signed in and to protect forms against forgery. There are no analytics or advertising cookies.</p>

    <h2>Photos of receipts</h2>
    <p>Receipts are stored privately, outside the public part of the site, and are only sent to people who can see the expense. Before a photo is uploaded, the app makes it smaller, which also removes hidden details such as where it was taken.</p>
    <p>A receipt or comment you remove is no longer shown to anyone. We keep a copy in our records so that nothing is lost by mistake; ask us if you want it erased for good.</p>

    <h2>Where your data is kept</h2>
    <p>On our servers with our hosting provider, Hostinger. Emails about invites, approvals and reminders are sent through our email provider. The database is backed up regularly, and always before an update, and backups are kept for about a month. Something you delete can therefore stay in a backup for that long.</p>

    <h2>Your choices</h2>
    <ul>
        <li>Change or remove your details at any time in Account settings.</li>
        <li>Download your statement for any trip, or for everything about a person, as a PDF or spreadsheet.</li>
        <li>Delete your account in Account settings. Your email, phone number and UPI ID are erased. Expenses you shared stay on those trips under your name, because other people’s balances depend on them.</li>
    </ul>

    <h2>Security</h2>
    <p>Connections are encrypted, passwords are never stored in readable form, and you can turn on two-step sign-in and sign out other devices from Account settings. If something goes wrong that affects your data, we will tell you.</p>

    <h2>Contact</h2>
    <p>@if($contact)Questions about your data, or a request to see or delete it: write to <a class="link" href="mailto:{{ $contact }}">{{ $contact }}</a>.@else Questions about your data, or a request to see or delete it: reply to any email TripLedger sent you.@endif</p>
</x-legal.layout>
