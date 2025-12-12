@extends('adminlte::page')

@section('title', 'Profile')

@section('content_header')
    <h1 class="font-weight-bold">Profile</h1>
    <p class="text-muted">Manage your profile and view login history</p>
@stop

@section('content')

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true" class="text-light">&times;</span>
        </button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true" class="text-light">&times;</span>
        </button>
    </div>
@endif
<div class="row">
    <div class="col-md-8">
        <div class="card p-3">
            <div class="d-flex align-items-start">
                <div class="me-3 text-center" style="width:120px;">
                    @if($user->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar))
                        <img src="{{ asset('storage/'.$user->avatar) }}" alt="avatar" class="img-fluid rounded-circle" style="width:90px;height:90px;object-fit:cover;">
                    @else
                        <div class="bg-secondary rounded-circle" style="width:90px;height:90px;display:flex;align-items:center;justify-content:center;color:white;">
                            <i class="fas fa-user"></i>
                        </div>
                    @endif

                    <div class="mt-2">
                        <button class="btn btn-sm btn-outline-secondary" data-toggle="modal" data-target="#editProfileModal">Edit Profile</button>
                    </div>
                </div>

                <div class="flex-grow-1">
                    <h6 class="mb-1">Profile Details</h6>

                    <div class="mb-2">
                        <label class="small text-muted">Full Name</label>
                        <div class="form-control" readonly>{{ $user->name }}</div>
                    </div>

                    <div class="mb-2">
                        <label class="small text-muted">Contact Number</label>
                        <div class="form-control" readonly>{{ $user->contact ?? '-' }}</div>
                    </div>

                    <div class="mb-2">
                        <label class="small text-muted">Email</label>
                        <div class="form-control" readonly>{{ $user->email }}</div>
                    </div>

                    <div class="mb-2">
                        <label class="small text-muted">Hire Date</label>
                        <div class="form-control" readonly>{{ $user->hire_date ? $user->hire_date->format('Y-m-d') : '-' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card p-3">
            <h6 class="mb-2">Current Session</h6>

            <div class="p-2 mb-2 rounded" style="background:#eaffef;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <strong class="text-success">Active</strong>
                        <div class="small text-muted">
                            Duration: <span id="sessionDuration">{{ $activeDuration ?? '00:00:00' }}</span>
                        </div>
                    </div>
                    <div>
                        <i class="fas fa-check-circle text-success fa-2x"></i>
                    </div>
                </div>
            </div>

            <div class="small text-muted">
                <i class="far fa-calendar"></i> Login Date<br>
                <strong>{{ now()->format('Y-m-d') }}</strong>
            </div>
        </div>

        <div class="mt-3">
            <button class="btn btn-outline-secondary btn-block w-100 mb-1"  data-toggle="modal" data-target="#changePasswordModal" >Change Password</button>
        </div>
    </div>
</div>

{{-- Login history area --}}
<div class="card mt-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="m-0 font-weight-bold">Login History</h6>
        <button class="btn btn-dark btn-sm" data-toggle="modal" data-target="#attendanceSummaryModal">
            View Summary
        </button>
    </div>

        <div class="table-responsive">
            <table id="LoginHistoryTable" class="table table-bordered">
                <thead class="table-light text-center">
                    <tr>
                        <th>Log In Time</th>
                        <th>Log Out Time</th>
                        <th>Duration</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($loginHistories as $h)
                        <tr class="text-center">
                            <td>{{ $h->login_at ? $h->login_at->format('Y-m-d g:i A') : '-' }}</td>
                            <td>{{ $h->logout_at ? $h->logout_at->format('Y-m-d g:i A') : '-' }}</td>
                            <td>
                                @if($h->duration_seconds) {{ gmdate('H:i:s', $h->duration_seconds) }} @else - @endif
                            </td>
                        </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted">No login history yet.</td>
                            </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- EDIT PROFILE MODAL --}}
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title">Edit Profile</h5>
                <button type="button" class="btn-close btn-close-white" data-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Contact</label>
                    <input type="text" name="contact" value="{{ old('contact', $user->contact) }}" class="form-control" maxlength="11" oninput="this.value = this.value.replace(/[^0-9]/g, '')" placeholder="Enter Contact Number">
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Hire Date</label>
                    <input type="date" name="hire_date" value="{{ old('hire_date', optional($user->hire_date)->format('Y-m-d')) }}" class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Avatar (optional)</label>
                    <input type="file" name="avatar" accept="image/*" class="form-control" onchange="previewAvatar(event)">
                    <div class="mt-2">
                        <img id="avatarPreview" src="#" alt="preview" style="display:none;max-width:120px;border-radius:8px;">
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

{{-- CHANGE PASSWORD MODAL --}}
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('profile.password') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title ">Change Password</h5>
                <button type="button" class="btn-close btn-close-white" data-dismiss="modal"></button>
            </div>
            <div class="mb-2 mt-2 pl-3 pr-3">
                <small class="text-muted">Password Requirements:</small>
                <ul id="passwordRules" class="small pl-3">
                    <li id="rule-length" class="text-danger">Minimum 8 characters</li>
                    <li id="rule-lower" class="text-danger">At least 1 lowercase letter</li>
                    <li id="rule-upper" class="text-danger">At least 1 uppercase letter</li>
                    <li id="rule-number" class="text-danger">At least 1 number</li>
                    <li id="rule-special" class="text-danger">At least 1 special character (@$!%*#?&)</li>
                </ul>
            </div>
            <div class="mb-2 pl-3 pr-3">
                <label class="form-label">Password Strength</label>
                <div class="progress">
                    <div id="passwordStrengthBar" class="progress-bar bg-danger" style="width: 0%"></div>
                </div>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Current Password</label>
                    <input type="password" name="current_password" class="form-control" placeholder="Enter Current Password" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">New Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Enter New Password" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="password_confirmation" class="form-control" placeholder="Enter Confirm Password" required>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Change Password</button>
            </div>
        </form>



    </div>
</div>

<!-- ATTENDANCE SUMMARY MODAL -->
<div class="modal fade" id="attendanceSummaryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header border-0 bg-dark">
                <h4 class="modal-title fw-bold font-white">Attendance Summary</h4>
                <button type="button" class="btn-close" data-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <p>Your presence counts! Please don't forget to check in.</p>

                <h6 class="mt-3 font-weight-bold ">Weekly Attendance</h6>
                <div class="d-flex justify-content-between">
                    <span>Hours worked:</span>
                    <strong>{{ number_format($weeklyHours, 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span>Days attended:</span>
                    <strong>{{ $weeklyDays }}</strong>
                </div>

                <h6 class="mt-3 font-weight-bold ">Monthly Attendance</h6>
                <div class="d-flex justify-content-between">
                    <span>Hours worked:</span>
                    <strong>{{ number_format($monthlyHours, 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span>Days attended:</span>
                    <strong>{{ $monthlyDays }}</strong>
                </div>

                <h6 class="mt-3 font-weight-bold ">Yearly Attendance</h6>
                <div class="d-flex justify-content-between">
                    <span>Hours worked:</span>
                    <strong>{{ number_format($yearlyHours, 2) }}</strong>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span>Days attended:</span>
                    <strong>{{ $yearlyDays }}</strong>
                </div>

            </div>

            <div class="modal-footer border-0">
                <button class="btn btn-dark w-100" data-dismiss="modal">Close</button>
            </div>

        </div>
    </div>
</div>


@endsection

@section('css')
<style>
/* small UI adjustments to match screenshot layout */
.card { border-radius: 8px; }
.form-control[readonly] { background: #f5f5f5; border: 1px solid #eee; }
</style>


@stop

@section('js')
{{-- <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script> --}}
<script>
function previewAvatar(e){
    const img = document.getElementById('avatarPreview');
    const file = e.target.files[0];
    if (!file) { img.style.display='none'; return; }
    img.style.display = 'block';
    img.src = URL.createObjectURL(file);



}
</script>
<script>

    // REAL-TIME PASSWORD VALIDATION
document.addEventListener("DOMContentLoaded", function () {
    const passwordInput = document.querySelector("input[name='password']");
    const confirmInput = document.querySelector("input[name='password_confirmation']");
    const submitBtn = document.querySelector("#changePasswordModal button[type='submit']");

    // rule elements (must match IDs in your modal)
    const rules = {
        length: document.getElementById("rule-length"),
        lower: document.getElementById("rule-lower"),
        upper: document.getElementById("rule-upper"),
        number: document.getElementById("rule-number"),
        special: document.getElementById("rule-special"),
    };

    const strengthBar = document.getElementById("passwordStrengthBar");
    const totalRules = Object.keys(rules).length;

    // Validate once on load in case modal reopened and fields retained
    function initialValidate() {
        if (passwordInput) {
            validatePassword();
        }
    }

    // Main validation worker
    function validatePassword() {
        const val = passwordInput.value || "";

        const checks = {
            length: val.length >= 8,
            lower: /[a-z]/.test(val),
            upper: /[A-Z]/.test(val),
            number: /[0-9]/.test(val),
            // broader special chars: any non-alphanumeric char
            special: /[^A-Za-z0-9]/.test(val)
        };

        // Update each rule UI
        Object.keys(checks).forEach(key => {
            updateRule(rules[key], checks[key]);
        });

        // Count passed rules
        const passedRules = Object.values(checks).reduce((sum, v) => sum + (v ? 1 : 0), 0);

        // Ensure 100% when all pass
        let percent = Math.round((passedRules / totalRules) * 100);
        if (passedRules === totalRules) percent = 100;

        // Set width (use percent + '%')
        strengthBar.style.width = percent + "%";

        // Color logic (full green only when all pass)
        if (passedRules === totalRules) {
            strengthBar.className = "progress-bar bg-success";
        } else if (passedRules >= Math.ceil(totalRules * 0.6)) {
            // medium threshold (>=60%)
            strengthBar.className = "progress-bar bg-warning";
        } else {
            strengthBar.className = "progress-bar bg-danger";
        }

        checkSubmitEligibility();
    }

    function updateRule(element, passed) {
        if (!element) return;
        element.classList.toggle("text-success", passed);
        element.classList.toggle("text-danger", !passed);
    }

    function checkSubmitEligibility() {
        const allPassed = [...document.querySelectorAll("#passwordRules li")]
            .every(li => li.classList.contains("text-success"));

        const confirmMatch =
            passwordInput.value !== "" &&
            passwordInput.value === confirmInput.value;

        submitBtn.disabled = !(allPassed && confirmMatch);
    }

    // Event listeners
    passwordInput.addEventListener("input", validatePassword);
    confirmInput.addEventListener("input", checkSubmitEligibility);

    // Also validate when modal opens (handles when user typed, closed, reopened)
    $('#changePasswordModal').on('shown.bs.modal', function () {
        // re-run validation when modal shown (Bootstrap)
        initialValidate();
    });

    // run initial validation in case fields have values
    initialValidate();
});

    // FULL NAME — allow letters and spaces only
    $(document).on("input", "input[name='name']", function () {
        this.value = this.value.replace(/[^A-Za-z\s]/g, "");
    });

    @if($activeSession)
        const loginAt = new Date("{{ $activeSession->login_at }}");

        function updateDuration() {
            const now = new Date();
            let diffMs = now - loginAt;

            let hours = String(Math.floor(diffMs / 1000 / 3600)).padStart(2, '0');
            let minutes = String(Math.floor((diffMs / 1000 % 3600) / 60)).padStart(2, '0');
            let seconds = String(Math.floor(diffMs / 1000 % 60)).padStart(2, '0');

            document.getElementById('sessionDuration').textContent =
                `${hours}:${minutes}:${seconds}`;
        }

        setInterval(updateDuration, 1000);
    @endif

$(function () {
        $('#LoginHistoryTable').DataTable({
            responsive: true,
            autoWidth: true,
            pageLength: 10,
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
            }
        });
    });
</script>

@stop


