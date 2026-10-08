<x-layouts.app heading="Firma de email" subheading="Imagen que se agrega a tus emails individuales">
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('users.signature.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="row g-4">
                    <div class="col-lg-7">
                        <label class="form-label">Subir firma de email</label>
                        <input type="file" name="email_signature" class="form-control" accept="image/*">
                        <div class="form-text">Usa una imagen horizontal liviana, idealmente PNG o JPG.</div>

                        <div class="form-check form-switch mt-3">
                            <input type="hidden" name="email_signature_enabled" value="0">
                            <input class="form-check-input" type="checkbox" name="email_signature_enabled" value="1" id="signatureEnabled" @checked($user->email_signature_enabled)>
                            <label class="form-check-label" for="signatureEnabled">Agregar mi firma al enviar emails</label>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="border rounded-3 p-3 bg-light h-100">
                            <div class="small text-secondary mb-2">Vista previa</div>
                            @if ($user->email_signature_path && \Illuminate\Support\Facades\Storage::exists($user->email_signature_path))
                                @php
                                    $mime = \Illuminate\Support\Facades\Storage::mimeType($user->email_signature_path) ?: 'image/png';
                                    $src = 'data:'.$mime.';base64,'.base64_encode(\Illuminate\Support\Facades\Storage::get($user->email_signature_path));
                                @endphp
                                <img src="{{ $src }}" alt="Firma de email" class="img-fluid">
                            @else
                                <div class="text-secondary">Todavia no cargaste una firma.</div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button class="btn btn-primary">Guardar firma</button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
