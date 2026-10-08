<x-layouts.app heading="Mailing" subheading="Campanas enviadas con Resend">
    <x-slot:actions>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#campaignCreateModal"><i class="bi bi-plus-lg me-1"></i>Nueva campana</button>
    </x-slot:actions>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Campanas</strong>
            <span class="badge rounded-pill text-bg-light">{{ $campaigns->count() }} campanas</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover datatable mb-0" data-dt-columns='["name","status","health","audience_label","sent_count","open_rate","click_rate","actions"]'>
                <thead class="table-light">
                    <tr>
                        <th>Campana</th>
                        <th>Estado</th>
                        <th>Semaforo</th>
                        <th>Filtro</th>
                        <th>Enviados</th>
                        <th>Apertura</th>
                        <th>Clicks</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($campaigns as $campaign)
                        @php($health = $campaign->report_health)
                        <tr>
                            <td>
                                <a class="fw-semibold text-decoration-none" href="{{ route('email-campaigns.show', $campaign) }}">{{ $campaign->name }}</a>
                                <div class="small text-secondary">{{ $campaign->subject }}</div>
                            </td>
                            <td><span class="badge badge-stage rounded-pill">{{ $campaign->status_label }}</span></td>
                            <td>
                                <span class="badge rounded-pill {{ $health['class'] }}">
                                    <i class="bi {{ $health['icon'] }} me-1"></i>{{ $health['label'] }}
                                </span>
                                <div class="small text-secondary">Riesgo {{ $campaign->report_risk_rate }}%</div>
                            </td>
                            <td>{{ $campaign->audience_label }}</td>
                            <td>
                                {{ $campaign->report_sent_count }}
                                @if ($campaign->failed_count)
                                    <div class="small text-danger">{{ $campaign->failed_count }} errores</div>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $campaign->report_open_rate }}%</strong>
                                <div class="small text-secondary">{{ $campaign->report_opened_count }} unicas / {{ $campaign->report_total_opens }} total</div>
                            </td>
                            <td>
                                <strong>{{ $campaign->report_click_rate }}%</strong>
                                <div class="small text-secondary">{{ $campaign->report_clicked_count }} unicos / {{ $campaign->report_total_clicks }} total</div>
                            </td>
                            <td class="text-end">
                                <div class="table-actions">
                                    <a class="table-action-btn view" title="Ver reporte" href="{{ route('email-campaigns.show', $campaign) }}"><i class="bi bi-eye"></i></a>
                                    <a class="table-action-btn view" title="Descargar Excel" href="{{ route('email-campaigns.export', $campaign) }}"><i class="bi bi-download"></i></a>
                                    <button class="table-action-btn edit" title="Editar" data-bs-toggle="modal" data-bs-target="#campaignEditModal{{ $campaign->id }}"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" action="{{ route('email-campaigns.destroy', $campaign) }}" class="js-delete-form d-inline" data-confirm-text="Se eliminara la campana {{ $campaign->name }} y su historial de destinatarios.">
                                        @csrf
                                        @method('DELETE')
                                        <button class="table-action-btn delete" title="Eliminar"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-secondary py-4">No hay campanas creadas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="campaignCreateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><div><h5 class="modal-title">Nueva campana</h5><div class="small text-secondary">Segmenta contactos y redacta el email</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body"><form method="POST" action="{{ route('email-campaigns.store') }}">@include('email-campaigns._form', ['campaign' => $newCampaign, 'categories' => $categories, 'modal' => true])</form></div>
        </div></div>
    </div>

    @foreach ($campaigns as $campaign)
        <div class="modal fade" id="campaignEditModal{{ $campaign->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
                <div class="modal-header"><div><h5 class="modal-title">Editar campana</h5><div class="small text-secondary">{{ $campaign->name }}</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
                <div class="modal-body"><form method="POST" action="{{ route('email-campaigns.update', $campaign) }}">@method('PUT') @include('email-campaigns._form', ['campaign' => $campaign, 'categories' => $categories, 'modal' => true])</form></div>
            </div></div>
        </div>
    @endforeach
</x-layouts.app>
