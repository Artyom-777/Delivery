@if(session('success'))
    <div class="notification notification-success">
        <i class="fa-solid fa-circle-check notification-icon"></i>
        <span>{{ session('success') }}</span>
        <button type="button" class="notification-close">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
@endif

@if(session('error'))
    <div class="notification notification-error">
        <i class="fa-solid fa-circle-exclamation notification-icon"></i>
        <span>{{ session('error') }}</span>
        <button type="button" class="notification-close">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
@endif

@if(session('warning'))
    <div class="notification notification-warning">
        <i class="fa-solid fa-triangle-exclamation notification-icon"></i>
        <span>{{ session('warning') }}</span>
        <button type="button" class="notification-close">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
@endif