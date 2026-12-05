@extends('layouts.app')

@section('title', 'SMS Announcements - Ohaiyo Japan Surplus')

@section('content')
    <div class="container-fluid px-0">
        <div class="mb-4">
            <div>
                <h1 class="h4 fw-bold mb-1">SMS Announcements</h1>
                <p class="text-muted mb-0">Send updates to customers and review recent SMS activity.</p>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if(session('warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                {{ session('warning') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <div class="fw-semibold mb-1">Please check the form:</div>
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($smsMode === 'live' && blank(config('services.philsms.api_token')))
            <div class="alert alert-warning" role="alert">
                Live mode is selected, but <code>PHILSMS_API_TOKEN</code> is not configured. Messages will be recorded as failed until a token is added.
            </div>
        @endif

        <form id="sms-announcement-form" method="POST" action="{{ route('admin.sms.send') }}">
            @csrf
            <div class="row g-4 mb-4">
                <div class="col-lg-7">
                    <section class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <h2 class="h6 fw-bold mb-1">Choose customers</h2>
                                <p class="small text-muted mb-0">
                                    <span id="selected-customer-count" aria-live="polite">{{ count(old('customer_ids', [])) }}</span>
                                    selected of {{ $customers->count() }}
                                </p>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <div class="input-group input-group-sm" style="width: min(100%, 240px);">
                                    <span class="input-group-text bg-white">
                                        <i class="fa-solid fa-magnifying-glass text-muted" aria-hidden="true"></i>
                                    </span>
                                    <input
                                        type="search"
                                        class="form-control"
                                        id="customer-search"
                                        placeholder="Search name, phone, branch"
                                        aria-label="Filter customer list"
                                    >
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="selectAllCustomers">
                                    <label class="form-check-label small fw-semibold" for="selectAllCustomers">Select visible</label>
                                </div>
                            </div>
                        </div>
                        <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light position-sticky top-0">
                                    <tr>
                                        <th scope="col" class="ps-3" style="width: 48px;">Select</th>
                                        <th scope="col">Customer</th>
                                        <th scope="col">Phone</th>
                                        <th scope="col">Branch</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($customers as $customer)
                                        <tr
                                            class="customer-row"
                                            data-customer-search="{{ \Illuminate\Support\Str::lower($customer->name . ' ' . $customer->phone . ' ' . ($customer->branch?->branch_name ?? '')) }}"
                                        >
                                            <td class="ps-3">
                                                <input
                                                    class="form-check-input customer-recipient"
                                                    type="checkbox"
                                                    name="customer_ids[]"
                                                    value="{{ $customer->id }}"
                                                    @checked(in_array($customer->id, old('customer_ids', [])))
                                                    aria-label="Select {{ $customer->name }}"
                                                >
                                            </td>
                                            <td class="fw-semibold">{{ $customer->name }}</td>
                                            <td>{{ $customer->phone }}</td>
                                            <td class="text-muted">{{ $customer->branch?->branch_name ?? 'Unassigned' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-5">
                                                No customer contacts with phone numbers found.
                                            </td>
                                        </tr>
                                    @endforelse
                                    <tr id="customer-no-results" class="d-none">
                                        <td colspan="4" class="text-center text-muted py-4">No matching customers.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <div class="col-lg-5">
                    <section class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h2 class="h6 fw-bold mb-3">Compose announcement</h2>

                            <label for="sms-message" class="form-label fw-semibold">Message</label>
                            <textarea
                                id="sms-message"
                                name="message"
                                class="form-control @error('message') is-invalid @enderror"
                                rows="5"
                                maxlength="160"
                                required
                                placeholder="Write an announcement (up to 160 characters)..."
                            >{{ old('message') }}</textarea>
                            <div class="d-flex justify-content-between mt-1">
                                <span class="small text-muted">Maximum 160 characters</span>
                                <span class="small text-muted" aria-live="polite"><span id="sms-character-count">0</span>/160</span>
                            </div>
                            <div
                                class="progress mt-2"
                                style="height: 6px;"
                                role="progressbar"
                                aria-label="SMS message character limit"
                                aria-valuemin="0"
                                aria-valuemax="160"
                                aria-valuenow="0"
                                id="sms-character-progress"
                            >
                                <div class="progress-bar bg-secondary" id="sms-character-progress-bar" style="width: 0%; transition: width 0.2s ease;"></div>
                            </div>

                            <div class="mt-3">
                                <span class="form-label fw-semibold d-block mb-2">Quick templates</span>
                                <div class="d-flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary sms-template"
                                        data-template="New container arrival! Fresh Japanese surplus items are now available at Ohaiyo Japan Surplus. Visit your branch today."
                                    >New Container Arrival</button>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary sms-template"
                                        data-template="Branch promo! Visit Ohaiyo Japan Surplus this week and check out our latest special offers on selected items."
                                    >Branch Promo</button>
                                </div>
                            </div>

                            <hr class="my-4">

                            <label for="manual-phone" class="form-label fw-semibold">Or enter a phone number</label>
                            <input
                                id="manual-phone"
                                type="tel"
                                name="phone_number"
                                value="{{ old('phone_number') }}"
                                class="form-control @error('phone_number') is-invalid @enderror"
                                placeholder="09XXXXXXXXX"
                                autocomplete="tel"
                            >
                            <div class="form-text">For a one-off test or additional recipient. Numbers starting with 09 are normalized automatically.</div>

                            <p class="small text-muted mt-3 mb-0">
                                Send announcements only to customers who have agreed to receive SMS updates.
                            </p>
                            <button type="submit" class="btn btn-danger btn-lg w-100 mt-3" id="send-sms-button">
                                <span class="spinner-border spinner-border-sm me-2 d-none" id="send-sms-spinner" aria-hidden="true"></span>
                                <i class="fa-solid fa-paper-plane me-2" id="send-sms-icon" aria-hidden="true"></i>
                                <span id="send-sms-label">Send SMS</span>
                            </button>
                        </div>
                    </section>
                </div>
            </div>
        </form>

        <section class="card border-0 shadow-sm overflow-hidden">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">SMS Broadcast History / Logs</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-3">Date / Time</th>
                            <th scope="col">Recipient</th>
                            <th scope="col">Phone Number</th>
                            <th scope="col">Message</th>
                            <th scope="col" class="pe-3">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($smsLogs as $smsLog)
                            @php
                                $statusClass = match ($smsLog->status) {
                                    'Sent' => 'text-bg-success',
                                    'Simulated' => 'text-bg-secondary',
                                    'Failed' => 'text-bg-danger',
                                    default => 'text-bg-light',
                                };
                            @endphp
                            <tr>
                                <td class="ps-3 text-nowrap">{{ $smsLog->created_at?->format('M d, Y g:i A') }}</td>
                                <td>{{ $smsLog->recipient_name ?: 'Manual recipient' }}</td>
                                <td class="text-nowrap">{{ $smsLog->phone_number }}</td>
                                <td style="min-width: 240px;">{{ $smsLog->message }}</td>
                                <td class="pe-3"><span class="badge {{ $statusClass }}">{{ $smsLog->status }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">No SMS announcements have been recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const selectAll = document.getElementById('selectAllCustomers');
            const recipients = Array.from(document.querySelectorAll('.customer-recipient'));
            const customerRows = Array.from(document.querySelectorAll('.customer-row'));
            const customerSearch = document.getElementById('customer-search');
            const noCustomerResults = document.getElementById('customer-no-results');
            const selectedCustomerCount = document.getElementById('selected-customer-count');
            const message = document.getElementById('sms-message');
            const characterCount = document.getElementById('sms-character-count');
            const characterProgress = document.getElementById('sms-character-progress');
            const characterProgressBar = document.getElementById('sms-character-progress-bar');

            if (selectAll) {
                selectAll.addEventListener('change', function () {
                    customerRows.forEach(function (row) {
                        if (!row.classList.contains('d-none')) {
                            row.querySelector('.customer-recipient').checked = selectAll.checked;
                        }
                    });
                    updateSelectionState();
                });
            }

            function updateSelectionState() {
                const visibleRecipients = customerRows
                    .filter(function (row) {
                        return !row.classList.contains('d-none');
                    })
                    .map(function (row) {
                        return row.querySelector('.customer-recipient');
                    });
                const visibleSelected = visibleRecipients.filter(function (recipient) {
                    return recipient.checked;
                }).length;

                if (selectAll) {
                    selectAll.checked = visibleRecipients.length > 0 && visibleSelected === visibleRecipients.length;
                    selectAll.indeterminate = visibleSelected > 0 && visibleSelected < visibleRecipients.length;
                    selectAll.disabled = visibleRecipients.length === 0;
                }

                if (selectedCustomerCount) {
                    selectedCustomerCount.textContent = recipients.filter(function (recipient) {
                        return recipient.checked;
                    }).length;
                }
            }

            recipients.forEach(function (recipient) {
                recipient.addEventListener('change', updateSelectionState);
            });

            if (customerSearch) {
                customerSearch.addEventListener('input', function () {
                    const searchTerm = customerSearch.value.trim().toLocaleLowerCase();

                    customerRows.forEach(function (row) {
                        const matches = row.dataset.customerSearch.includes(searchTerm);
                        row.classList.toggle('d-none', !matches);
                    });

                    if (noCustomerResults) {
                        noCustomerResults.classList.toggle('d-none', customerRows.some(function (row) {
                            return !row.classList.contains('d-none');
                        }));
                    }

                    updateSelectionState();
                });
            }

            if (message && characterCount && characterProgress && characterProgressBar) {
                const updateCharacterCount = function () {
                    const length = Array.from(message.value).length;
                    const percentage = Math.min((length / 160) * 100, 100);

                    characterCount.textContent = length;
                    characterProgress.setAttribute('aria-valuenow', length);
                    characterProgressBar.style.width = percentage + '%';
                    characterProgressBar.classList.toggle('bg-warning', length >= 130 && length < 160);
                    characterProgressBar.classList.toggle('bg-danger', length >= 160);
                    characterProgressBar.classList.toggle('bg-secondary', length < 130);
                };
                message.addEventListener('input', updateCharacterCount);
                updateCharacterCount();
            }

            document.querySelectorAll('.sms-template').forEach(function (button) {
                button.addEventListener('click', function () {
                    if (!message) return;
                    message.value = button.dataset.template;
                    message.dispatchEvent(new Event('input'));
                    message.focus();
                });
            });

            const sendForm = document.getElementById('sms-announcement-form');
            const sendButton = document.getElementById('send-sms-button');
            const sendSpinner = document.getElementById('send-sms-spinner');
            const sendIcon = document.getElementById('send-sms-icon');
            const sendLabel = document.getElementById('send-sms-label');

            if (sendForm && sendButton) {
                sendForm.addEventListener('submit', function () {
                    sendButton.disabled = true;
                    if (sendSpinner) sendSpinner.classList.remove('d-none');
                    if (sendIcon) sendIcon.classList.add('d-none');
                    if (sendLabel) sendLabel.textContent = 'Sending...';
                });
            }

            updateSelectionState();
        });
    </script>
@endsection
