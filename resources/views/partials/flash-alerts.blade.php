<div class="space-y-3">
    @if(session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    @if(session('sukses'))
        <x-alert type="success">{{ session('sukses') }}</x-alert>
    @endif

    @if(session('error'))
        <x-alert type="error">{{ session('error') }}</x-alert>
    @endif

    @if(session('warning'))
        <x-alert type="warning">{{ session('warning') }}</x-alert>
    @endif

    @if(session('info'))
        <x-alert type="info">{{ session('info') }}</x-alert>
    @endif

    @if($errors->any())
        <x-alert type="error" title="Periksa kembali data yang dimasukkan:">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif
</div>