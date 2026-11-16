<div class="container-fluid">
    @if(session('hrms_success'))
        <div class="alert alert-success alert-dismissible fade show mt-2">{{ session('hrms_success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button></div>
    @endif
    @if(session('hrms_error'))
        <div class="alert alert-danger alert-dismissible fade show mt-2">{{ session('hrms_error') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button></div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger mt-2"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
</div>
