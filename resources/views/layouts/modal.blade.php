<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Test Details')</title>

    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="{{ asset('admin/css/custom-admin.css') }}?v={{ filemtime(public_path('admin/css/custom-admin.css')) }}">
    <style>
        html, body {
            background-color: #f4f6f9 !important;
            min-height: 100%;
        }
        .modal-embedded-shell {
            padding: 1rem 1rem 1.5rem;
        }
        @media (max-width: 575.98px) {
            .modal-embedded-shell {
                padding: 0.75rem 0.5rem 1.25rem;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="bg-light">
<div class="modal-embedded-shell">
    @yield('content')
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    $(function() {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3500,
            timerProgressBar: true,
        });

        window.alert = function(message) {
            if (!message) return;
            let icon = 'info';
            const lowerMessage = message.toString().toLowerCase();
            if (lowerMessage.includes('error') || lowerMessage.includes('fail') || lowerMessage.includes('cannot') || lowerMessage.includes('must be') || lowerMessage.includes('invalid') || lowerMessage.includes('restrict')) {
                icon = 'error';
            } else if (lowerMessage.includes('success') || lowerMessage.includes('copied') || lowerMessage.includes('saved')) {
                icon = 'success';
            } else if (lowerMessage.includes('warning') || lowerMessage.includes('sure')) {
                icon = 'warning';
            }
            Toast.fire({ icon: icon, title: message });
        };

        @if(session('success'))
            Toast.fire({ icon: 'success', title: @json(session('success')) });
            if (window.parent && window.parent !== window) {
                window.parent.postMessage({ type: 'testMasterUpdated', message: @json(session('success')) }, window.location.origin);
            }
        @endif
        @if(session('error'))
            Swal.fire({ icon: 'error', title: 'Error', text: @json(session('error')), confirmButtonColor: '#dc3545' });
        @endif

        // Notify parent Test Master page when any mutating AJAX call succeeds inside the modal
        $(document).ajaxSuccess(function(event, xhr, settings) {
            const method = (settings.type || 'GET').toUpperCase();
            if (method !== 'GET' && window.parent && window.parent !== window) {
                window.parent.postMessage({ type: 'testMasterUpdated' }, window.location.origin);
            }
        });

        // Forward Escape to parent modal only when no nested modal, SweetAlert, or dropdown is open
        document.addEventListener('keydown', function(e) {
            if (e.key !== 'Escape') return;
            if (document.querySelector('.modal.show') || document.querySelector('.swal2-container') || document.querySelector('.dropdown-menu.show')) {
                return;
            }
            if (window.parent && window.parent !== window) {
                e.preventDefault();
                window.parent.postMessage({ type: 'testMasterModalEscape' }, window.location.origin);
            }
        });

        // Notify parent of loaded test title and status so the modal header stays in sync
        if (window.parent && window.parent !== window) {
            const titleEl = document.querySelector('[data-test-modal-heading]');
            if (titleEl) {
                window.parent.postMessage({
                    type: 'testMasterTitle',
                    title: titleEl.getAttribute('data-test-modal-heading'),
                    isActive: titleEl.getAttribute('data-test-modal-active') === '1',
                    testUrl: window.location.pathname
                }, window.location.origin);
            }
        }
    });
</script>
<script src="{{ asset('admin/js/pwa-accessibility.js') }}"></script>
@stack('scripts')
</body>
</html>
