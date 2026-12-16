<x-guest-layout>
    <x-slot name="title">Privacy Notice — QFlow</x-slot>

    <div class="w-full max-w-4xl mx-auto py-4 sm:py-8">
        <div class="mb-5 flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="text-sm font-semibold text-blue-700 hover:underline">← Back to QFlow</a>
            <span class="text-xs text-slate-500">Updated 16 December 2026</span>
        </div>

        <article class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-10 shadow-xl shadow-slate-200/40">
            <header class="border-b border-slate-200 pb-6">
                <p class="text-xs font-bold uppercase tracking-wider text-blue-700">QFlow · Records &amp; Transactions Queue Management System</p>
                <h1 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">Privacy Notice</h1>
                <p class="mt-3 text-sm leading-6 text-slate-600">
                    This notice explains what information the QFlow prototype collects, why it is used, who may access it,
                    and how requests about personal information may be raised. It is written for the supervised project
                    demonstration and pilot context.
                </p>
            </header>

            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950">
                <strong>Deployment notice:</strong> QFlow is a project prototype. Before real institutional deployment,
                the school or institution operating it must confirm its official Personal Information Controller (PIC),
                Data Protection Officer (DPO) contact details, and approved records-retention schedule. The default
                contact information below is a prompt to use the institution's official channels, not a substitute for
                publishing its actual DPO details.
            </div>

            <section class="mt-8 space-y-3">
                <h2 class="text-lg font-bold text-slate-900">1. Who is responsible for the information?</h2>
                <p class="text-sm leading-6 text-slate-700">
                    <strong>Institution responsible for this deployment:</strong>
                    {{ config('qflow.privacy_controller') }}.
                </p>
                <p class="text-sm leading-6 text-slate-700">
                    <strong>Privacy contact:</strong> {{ config('qflow.privacy_contact') }}.
                    The institution operating QFlow must replace the generic defaults in its server environment with
                    its official name and DPO/privacy contact before using the system with real institutional records.
                </p>
            </section>

            <section class="mt-8 space-y-3">
                <h2 class="text-lg font-bold text-slate-900">2. Information QFlow collects</h2>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50">
                                <th class="px-3 py-2 font-semibold text-slate-800">Information</th>
                                <th class="px-3 py-2 font-semibold text-slate-800">Examples in QFlow</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            <tr>
                                <td class="px-3 py-3 align-top font-medium">Account information</td>
                                <td class="px-3 py-3">Full name, email address, optional contact number, account role, station assignment for staff, and password credentials. Passwords are stored as hashes, not as readable password text.</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-3 align-top font-medium">Ticket and transaction information</td>
                                <td class="px-3 py-3">Ticket number, selected transaction purpose, optional request notes, status and timestamps, serving window, fee amount, payment status and method, and an optional payment reference entered for verification.</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-3 align-top font-medium">Operational and audit records</td>
                                <td class="px-3 py-3">Ticket movements, action and time, responsible station, staff account associated with an action, and operational notes.</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-3 align-top font-medium">Chatbot information</td>
                                <td class="px-3 py-3">Questions typed into the chatbot, its replies, a session identifier, and FAQ matching/review information. Questions may be reviewed by administrators to identify unanswered or unclear FAQs.</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-3 align-top font-medium">Technical session information</td>
                                <td class="px-3 py-3">Session identifiers and session-management data. With the configured database session driver, the framework session table can also store the user's IP address, browser/device user-agent, and last-activity time.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="text-sm leading-6 text-slate-700">
                    The registration contact number is optional. Ticket notes are limited to 500 characters and are intended
                    only for details needed to process the selected request. Do not enter passwords, government ID numbers,
                    bank/card details, health information, or unrelated sensitive information in ticket notes or chatbot messages.
                </p>
            </section>

            <section class="mt-8 space-y-3">
                <h2 class="text-lg font-bold text-slate-900">3. Why the information is used</h2>
                <p class="text-sm leading-6 text-slate-700">
                    The institution responsible for the deployment must determine and document the appropriate lawful basis
                    for each processing activity under Section 12 of the Data Privacy Act of 2012. This project prototype
                    does not decide that basis on behalf of the school. Reading this notice is not, by itself, a statement
                    that consent is the legal basis for every use of information.
                </p>
                <ul class="list-disc space-y-2 pl-5 text-sm leading-6 text-slate-700">
                    <li>Create and manage requester and staff accounts, authenticate users, and enforce role-based access.</li>
                    <li>Create and route tickets through Records, Accounting, Cashier, and Records Release.</li>
                    <li>Show ticket status, queue position, serving window, and payment status to the requester and authorized staff.</li>
                    <li>Record transaction movements for operational monitoring, dispute review, and administrative reports.</li>
                    <li>Review chatbot questions and improve the approved FAQ content and fallback responses.</li>
                    <li>Maintain application sessions and protect authenticated pages and actions.</li>
                </ul>
                <p class="text-sm leading-6 text-slate-700">
                    QFlow records payment status and an optional payment reference for staff verification. It does not process
                    or collect card/bank payment credentials and does not connect to a payment gateway in this project iteration.
                </p>
            </section>

            <section class="mt-8 space-y-3">
                <h2 class="text-lg font-bold text-slate-900">4. Who can access the information?</h2>
                <p class="text-sm leading-6 text-slate-700">
                    Access is limited by the application's authenticated roles and permissions. Requesters may view their own
                    ticket and status. Records, Accounting, and Cashier personnel access information needed for their station
                    work. Administrators have broader access for account, station, report, and FAQ administration.
                </p>
                <p class="text-sm leading-6 text-slate-700">
                    The public Now Serving display shows ticket numbers, serving-window numbers, and a refresh timestamp; the
                    current display endpoint does not send requester names, email addresses, or contact numbers to that page.
                    Information may also be handled by the institution's authorized server, hosting, network, or email operators
                    when those services are configured. The guest and authenticated layouts also request the Figtree web font
                    from fonts.bunny.net; that external font host may receive technical connection information such as an IP
                    address and browser request. The institution should review this external font request and may choose to
                    self-host the font before live deployment. The institution must identify any other service providers it uses.
                </p>
            </section>

            <section class="mt-8 space-y-3">
                <h2 class="text-lg font-bold text-slate-900">5. Retention and deletion</h2>
                <p class="text-sm leading-6 text-slate-700">
                    Personal information should be kept only for as long as it is needed for the stated service, accountability,
                    applicable school recordkeeping requirements, or the establishment, exercise, or defense of legal claims.
                    When the approved retention period ends and no lawful reason to keep the information remains, the responsible
                    institution should securely delete or irreversibly anonymize it.
                </p>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50">
                                <th class="px-3 py-2 font-semibold text-slate-800">Record type</th>
                                <th class="px-3 py-2 font-semibold text-slate-800">Retention condition</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            <tr>
                                <td class="px-3 py-3 align-top font-medium">Account information</td>
                                <td class="px-3 py-3">While the account is active or otherwise needed for account administration and linked transactions. Deactivation disables access but does not itself erase the account record.</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-3 align-top font-medium">Tickets and payment references</td>
                                <td class="px-3 py-3">While the transaction is being processed and for the approved school recordkeeping, audit, or legal-claim period after completion or cancellation.</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-3 align-top font-medium">Ticket movement logs</td>
                                <td class="px-3 py-3">Together with the related transaction for audit and dispute purposes, subject to the institution's approved retention schedule.</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-3 align-top font-medium">Chatbot logs</td>
                                <td class="px-3 py-3">Only while needed to review unanswered/unclear questions and maintain FAQ quality; review and securely remove or de-identify when no longer needed.</td>
                            </tr>
                            <tr>
                                <td class="px-3 py-3 align-top font-medium">Session records</td>
                                <td class="px-3 py-3">The default configured idle session lifetime is 120 minutes unless changed in the server environment. Session cleanup is governed by the application/server configuration.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950">
                    <strong>Current prototype limitation:</strong> This version does not provide an administrator-configurable
                    retention schedule or an automatic purge job for account, ticket, audit, or chatbot records. The exact
                    retention durations and disposal procedure must be approved by the institution and applied by an authorized
                    administrator until a tested retention-management feature is added. Do not treat the conditions above as
                    a configured automatic deletion timer.
                </div>
            </section>

            <section class="mt-8 space-y-3">
                <h2 class="text-lg font-bold text-slate-900">6. How information is protected</h2>
                <p class="text-sm leading-6 text-slate-700">
                    The prototype uses password hashing, authenticated sessions, role-based route checks, and active-account
                    checks. Staff functions and administrative pages require the appropriate role. These controls reduce
                    unauthorized access but do not eliminate every security risk; the institution must also maintain secure
                    server configuration, access management, backups, and incident-response procedures.
                </p>
            </section>

            <section class="mt-8 space-y-3">
                <h2 class="text-lg font-bold text-slate-900">7. Your privacy rights and requests</h2>
                <p class="text-sm leading-6 text-slate-700">
                    Subject to the Data Privacy Act of 2012 and applicable conditions, data subjects may ask to be informed
                    about processing, request access to or correction of personal data, object to certain processing, request
                    erasure or blocking where legally available, seek data portability where applicable, or file a complaint
                    with the National Privacy Commission. Requests should be sent to the institution's designated DPO or
                    authorized QFlow administrator using the official contact channel stated above. The institution may need
                    to verify the requester and may retain records where required or permitted by law.
                </p>
                <p class="text-sm leading-6 text-slate-700">
                    See the <a href="https://privacy.gov.ph/data-subject-rights/" target="_blank" rel="noopener noreferrer" class="font-semibold text-blue-700 underline underline-offset-2">National Privacy Commission's summary of data subject rights</a>
                    and the <a href="https://privacy.gov.ph/DATA-PRIVACY-ACT/" target="_blank" rel="noopener noreferrer" class="font-semibold text-blue-700 underline underline-offset-2">Data Privacy Act of 2012</a>.
                </p>
            </section>

            <section class="mt-8 border-t border-slate-200 pt-6">
                <h2 class="text-lg font-bold text-slate-900">8. Updates to this notice</h2>
                <p class="mt-2 text-sm leading-6 text-slate-700">
                    This notice should be reviewed whenever QFlow's data collection, purposes, users, service providers, or
                    approved retention schedule changes. The institution responsible for the deployment should approve the
                    final notice before the system is used with live student or institutional data.
                </p>
                <p class="mt-4 text-xs text-slate-500">QFlow Privacy Notice · Prototype version · Last updated 16 December 2026</p>
            </section>
        </article>
    </div>
</x-guest-layout>
