{{-- Keep app font locked after Bootstrap reboot (prevents text blink while theme CSS loads) --}}
<style>
    body,
    body.sehat-app,
    .sehat-app {
        font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif !important;
    }
</style>
{{-- Select2 + Flatpickr (loaded after Bootstrap, before sehat-theme so theme can override) --}}
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css" rel="stylesheet">
