<x-layouts.app heading="Base de datos sin conexion" subheading="No se pudo abrir el socket contra MySQL">
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-lg-5">
            <div class="d-flex gap-3 align-items-start">
                <div class="brand-mark flex-shrink-0">
                    <i class="bi bi-database-x"></i>
                </div>
                <div>
                    <h2 class="h4 mb-2">MySQL no esta accesible desde este servidor local</h2>
                    <p class="text-secondary mb-4">
                        La app esta bien configurada, pero Windows o la red estan bloqueando la salida hacia
                        <strong>{{ config('database.connections.mysql.host') }}:{{ config('database.connections.mysql.port') }}</strong>.
                    </p>
                </div>
            </div>

            <div class="alert alert-warning">
                <div class="fw-semibold mb-1">Detalle tecnico</div>
                <div class="small">{{ $message }}</div>
            </div>

            <div class="row g-3 mt-2">
                <div class="col-lg-4">
                    <div class="border rounded-3 p-3 h-100 bg-light">
                        <div class="fw-semibold mb-2">1. Cerrar servidores viejos</div>
                        <div class="small text-secondary">Cierra cualquier ventana de <code>php artisan serve</code> anterior para que no quede un proceso sin red en el puerto 8000.</div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="border rounded-3 p-3 h-100 bg-light">
                        <div class="fw-semibold mb-2">2. Usar start-crm.bat</div>
                        <div class="small text-secondary">Ejecuta <code>start-crm.bat</code> desde la carpeta del proyecto. Ese archivo prueba MySQL antes de levantar Laravel.</div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="border rounded-3 p-3 h-100 bg-light">
                        <div class="fw-semibold mb-2">3. Revisar firewall/hosting</div>
                        <div class="small text-secondary">Si la prueba falla, el bloqueo esta en firewall, antivirus, red o permisos remotos de MySQL.</div>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex flex-wrap gap-2">
                <a class="btn btn-primary" href="{{ route('db-check') }}"><i class="bi bi-plug me-1"></i>Probar conexion</a>
                <button class="btn btn-outline-secondary" onclick="location.reload()"><i class="bi bi-arrow-clockwise me-1"></i>Reintentar</button>
            </div>
        </div>
    </div>
</x-layouts.app>
