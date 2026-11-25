@if(session('success'))
    <div class="alert alert-success" role="status">
        <i class="ri-checkbox-circle-fill"></i>
        <div>{{ session('success') }}</div>
        <button type="button" class="close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-error" role="alert">
        <i class="ri-error-warning-fill"></i>
        <div>{{ session('error') }}</div>
        <button type="button" class="close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
    </div>
@endif
@if(session('warning'))
    <div class="alert alert-warn" role="alert">
        <i class="ri-alert-fill"></i>
        <div>{{ session('warning') }}</div>
        <button type="button" class="close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
    </div>
@endif
@if(session('import_errors'))
    <div class="alert alert-warn" role="alert">
        <i class="ri-file-warning-fill"></i>
        <div>
            <strong>Baris yang dilewati:</strong>
            <ul>@foreach(session('import_errors') as $err)<li>{{ $err }}</li>@endforeach</ul>
        </div>
        <button type="button" class="close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
    </div>
@endif
@if($errors->any())
    <div class="alert alert-error" role="alert">
        <i class="ri-error-warning-fill"></i>
        <div>
            <strong>Terdapat beberapa kesalahan:</strong>
            <ul>@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
        </div>
        <button type="button" class="close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>
    </div>
@endif

