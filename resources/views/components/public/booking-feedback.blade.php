@if (session('status'))
    <p class="booking-feedback" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <ul class="booking-feedback" role="alert">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
