<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SupportsDataTables;
use App\Jobs\SendEmailCampaignJob;
use App\Models\Contact;
use App\Models\AcquisitionChannel;
use App\Models\ContactCategory;
use App\Models\EmailCampaign;
use App\Models\EmailEvent;
use App\Models\ContactStatus;
use App\Models\ContactTag;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EmailCampaignController extends Controller
{
    use SupportsDataTables;
    public function index()
    {
        return view('email-campaigns.index', [
            'campaigns' => $this->campaignReportQuery()->latest()->get(),
            'countries' => Contact::COUNTRIES,
            ...$this->segmentOptions(),
            'newCampaign' => new EmailCampaign([
                'from_name' => config('services.resend.from_name'),
                'from_email' => config('services.resend.from_email'),
            ]),
        ]);
    }

    public function create()
    {
        return view('email-campaigns.create', [
            'campaign' => new EmailCampaign([
                'from_name' => config('services.resend.from_name'),
                'from_email' => config('services.resend.from_email'),
            ]),
            'countries' => Contact::COUNTRIES,
            ...$this->segmentOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $campaign = EmailCampaign::create($this->validatedData($request));

        return redirect()->route('email-campaigns.show', $campaign)->with('success', 'Campana creada.');
    }

    public function show(EmailCampaign $emailCampaign)
    {
        $emailCampaign->load([
            'recipients' => fn ($query) => $query->with('contact')->latest(),
            'targetStatus',
            'targetCategory',
            'targetChannel',
        ]);
        $emailCampaign->loadCount($this->campaignReportCounts());
        $emailCampaign->loadSum('recipients as total_open_count', 'open_count');
        $emailCampaign->loadSum('recipients as total_click_count', 'click_count');

        $recipients = $emailCampaign->recipients;

        return view('email-campaigns.show', [
            'campaign' => $emailCampaign,
            'countries' => Contact::COUNTRIES,
            ...$this->segmentOptions(),
            'targetCount' => $recipients->count() ?: $this->targetContacts($emailCampaign)->count(),
            'tracking' => [
                'sent' => $recipients->whereNotNull('sent_at')->count(),
                'delivered' => $recipients->where('delivered_count', '>', 0)->count(),
                'unique_opens' => $recipients->where('open_count', '>', 0)->count(),
                'total_opens' => $recipients->sum('open_count'),
                'unique_clicks' => $recipients->where('click_count', '>', 0)->count(),
                'total_clicks' => $recipients->sum('click_count'),
                'bounced' => $recipients->where('bounce_count', '>', 0)->count(),
                'complained' => $recipients->where('complaint_count', '>', 0)->count(),
                'unsubscribed' => $recipients->whereNotNull('unsubscribed_at')->count(),
                'open_rate' => $emailCampaign->report_open_rate,
                'click_rate' => $emailCampaign->report_click_rate,
                'delivery_rate' => $emailCampaign->report_delivery_rate,
                'risk_rate' => $emailCampaign->report_risk_rate,
                'health' => $emailCampaign->report_health,
            ],
        ]);
    }

    public function edit(EmailCampaign $emailCampaign)
    {
        return view('email-campaigns.edit', [
            'campaign' => $emailCampaign,
            'countries' => Contact::COUNTRIES,
            ...$this->segmentOptions(),
        ]);
    }

    public function update(Request $request, EmailCampaign $emailCampaign)
    {
        $emailCampaign->update($this->validatedData($request));

        return redirect()->route('email-campaigns.show', $emailCampaign)->with('success', 'Campana actualizada.');
    }

    public function destroy(EmailCampaign $emailCampaign)
    {
        $emailCampaign->delete();

        return redirect()->route('email-campaigns.index')->with('success', 'Campana eliminada.');
    }

    public function send(EmailCampaign $emailCampaign)
    {
        if ($emailCampaign->status !== 'draft' || $emailCampaign->recipients()->exists()) {
            return back()->with('error', 'Esta campana ya tiene destinatarios procesados y no se puede reenviar desde aca. Crea una campana nueva para otro envio.');
        }

        $contactIds = $this->targetContacts($emailCampaign)->pluck('id')->all();

        if (empty($contactIds)) {
            return back()->with('error', 'No hay contactos suscriptos con email para esta campana.');
        }

        $emailCampaign->update(['status' => 'sending']);

        SendEmailCampaignJob::dispatch($emailCampaign, $contactIds);

        return back()->with('success', 'El envio se puso en cola y se esta procesando en segundo plano. Actualiza esta pagina en un minuto para ver el progreso.');
    }

    public function export(EmailCampaign $emailCampaign)
    {
        $emailCampaign->load(['targetStatus', 'targetChannel']);
        $filename = 'reporte-mailing-'.$emailCampaign->id.'-'.Str::slug($emailCampaign->name).'.xls';

        return response()->streamDownload(function () use ($emailCampaign) {
            echo '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL;
            echo '<?mso-application progid="Excel.Sheet"?>'.PHP_EOL;
            echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" '
                .'xmlns:o="urn:schemas-microsoft-com:office:office" '
                .'xmlns:x="urn:schemas-microsoft-com:office:excel" '
                .'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" '
                .'xmlns:html="http://www.w3.org/TR/REC-html40">'.PHP_EOL;
            echo '<Styles>'
                .'<Style ss:ID="header"><Font ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#0F766E" ss:Pattern="Solid"/><Alignment ss:Vertical="Center" ss:WrapText="1"/></Style>'
                .'<Style ss:ID="text"><Alignment ss:Vertical="Top" ss:WrapText="1"/></Style>'
                .'<Style ss:ID="number"><Alignment ss:Vertical="Top"/></Style>'
                .'</Styles>'.PHP_EOL;
            echo '<Worksheet ss:Name="Reporte mailing"><Table>'.PHP_EOL;

            foreach ([160, 220, 130, 220, 80, 180, 140, 140, 220, 120, 110, 150, 160, 120, 260, 130, 130, 80, 140, 140, 90, 80, 130, 130, 80, 80, 130, 150, 260, 340, 340, 180, 340, 280] as $width) {
                echo '<Column ss:Width="'.$width.'"/>'.PHP_EOL;
            }

            $this->excelRow([
                'Campana',
                'Asunto',
                'Fecha envio campana',
                'Audiencia',
                'Contacto ID',
                'Empresa',
                'Nombre',
                'Apellido',
                'Email',
                'Telefono',
                'Pais',
                'Estado contacto',
                'Canal adquisicion',
                'Estado envio',
                'Resend ID',
                'Enviado',
                'Entregado',
                'Abierto',
                'Primera apertura',
                'Ultima apertura',
                'Aperturas total',
                'Clicks total',
                'Primer click',
                'Ultimo click',
                'Rebotes total',
                'Spam total',
                'Baja',
                'Ultimo evento',
                'URLs clickeadas',
                'Historial aperturas',
                'Historial clicks',
                'IPs detectadas',
                'User agents',
                'Error',
            ], header: true);

            $emailCampaign->recipients()
                ->with([
                    'contact.status',
                    'contact.acquisitionChannel',
                    'events' => fn ($query) => $query->orderBy('event_created_at')->orderBy('created_at'),
                ])
                ->orderBy('email')
                ->chunk(200, function ($recipients) use ($emailCampaign) {
                    foreach ($recipients as $recipient) {
                        $events = $recipient->events;
                        $openEvents = $events->where('event_type', 'email.opened');
                        $clickEvents = $events->where('event_type', 'email.clicked');
                        $contact = $recipient->contact;

                        $this->excelRow([
                            $emailCampaign->name,
                            $emailCampaign->subject,
                            $this->formatDate($emailCampaign->sent_at),
                            $emailCampaign->audience_label,
                            $contact?->id,
                            $contact?->company,
                            $contact?->name ?: $recipient->name,
                            $contact?->last_name,
                            $recipient->email,
                            $contact?->phone,
                            $contact?->country,
                            $contact?->status?->name,
                            $contact?->acquisitionChannel?->name,
                            $recipient->status,
                            $recipient->resend_id,
                            $this->formatDate($recipient->sent_at),
                            $this->formatDate($recipient->delivered_at, fromUtc: true),
                            $recipient->open_count > 0 ? 'Si' : 'No',
                            $this->formatDate($recipient->first_opened_at, fromUtc: true),
                            $this->formatDate($recipient->last_opened_at, fromUtc: true),
                            $recipient->open_count,
                            $recipient->click_count,
                            $this->formatDate($recipient->first_clicked_at, fromUtc: true),
                            $this->formatDate($recipient->last_clicked_at, fromUtc: true),
                            $recipient->bounce_count,
                            $recipient->complaint_count,
                            $this->formatDate($recipient->unsubscribed_at),
                            $recipient->last_event,
                            $clickEvents->pluck('url')->filter()->unique()->implode(' | '),
                            $this->eventTimeline($openEvents),
                            $this->eventTimeline($clickEvents, includeUrl: true),
                            $events->pluck('ip')->filter()->unique()->implode(' | '),
                            $events->pluck('user_agent')->filter()->unique()->implode(' | '),
                            $recipient->error_message,
                        ]);
                    }
                });

            echo '</Table></Worksheet></Workbook>';
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    private function validatedData(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
            'from_email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'html_body' => ['required', 'string'],
            'text_body' => ['nullable', 'string'],
            'target_contact_category_id' => ['nullable', 'exists:contact_categories,id'],
            'target_country' => ['nullable', 'string', 'max:255'],
            'target_contact_status_id' => ['nullable', 'exists:contact_statuses,id'],
            'target_acquisition_channel_id' => ['nullable', 'exists:acquisition_channels,id'],
            'target_tag_ids' => ['nullable', 'array'],
            'target_tag_ids.*' => ['integer', 'exists:contact_tags,id'],
        ]);

        // The edit form hides (and doesn't submit) the whole audience section once a campaign
        // already has recipients, since it can never be resent - target_audience_locked marks
        // that, so we don't wipe an existing campaign's target_tag_ids to empty in that case.
        if (! $request->boolean('target_audience_locked')) {
            $data['target_tag_ids'] = array_values(array_filter($data['target_tag_ids'] ?? []));
        }

        return $data;
    }

    private function targetContacts(EmailCampaign $campaign)
    {
        return Contact::query()
            ->subscribedToMailings()
            ->whereNotNull('email')
            ->where('email', '<>', '')
            ->when($campaign->target_contact_category_id, fn ($query) => $query->where('contact_category_id', $campaign->target_contact_category_id))
            ->when($campaign->target_country, fn ($query) => $query->where('country', $campaign->target_country))
            ->when($campaign->target_contact_status_id, fn ($query) => $query->where('contact_status_id', $campaign->target_contact_status_id))
            ->when($campaign->target_acquisition_channel_id, fn ($query) => $query->where('acquisition_channel_id', $campaign->target_acquisition_channel_id))
            ->when($campaign->target_tag_ids, function ($query) use ($campaign) {
                $query->whereHas('contactTags', fn ($tags) => $tags->whereIn('contact_tags.id', $campaign->target_tag_ids));
            });
    }

    private function segmentOptions(): array
    {
        return [
            'categories' => ContactCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'statuses' => ContactStatus::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'channels' => AcquisitionChannel::where('is_active', true)->orderBy('name')->get(),
            'tags' => ContactTag::where('is_active', true)->with('category')->orderBy('name')->get(),
        ];
    }

    private function campaignReportQuery()
    {
        return EmailCampaign::with(['targetStatus', 'targetCategory', 'targetChannel'])
            ->withCount($this->campaignReportCounts())
            ->withSum('recipients as total_open_count', 'open_count')
            ->withSum('recipients as total_click_count', 'click_count');
    }

    private function campaignReportCounts(): array
    {
        return [
            'recipients',
            'recipients as delivered_recipients_count' => fn ($query) => $query->where('delivered_count', '>', 0),
            'recipients as opened_recipients_count' => fn ($query) => $query->where('open_count', '>', 0),
            'recipients as clicked_recipients_count' => fn ($query) => $query->where('click_count', '>', 0),
            'recipients as bounced_recipients_count' => fn ($query) => $query->where('bounce_count', '>', 0),
            'recipients as complained_recipients_count' => fn ($query) => $query->where('complaint_count', '>', 0),
            'recipients as unsubscribed_recipients_count' => fn ($query) => $query->whereNotNull('unsubscribed_at'),
        ];
    }

    private function formatDate($date, bool $fromUtc = false): string
    {
        if (! $date) {
            return '';
        }

        if (! $fromUtc) {
            return $date->format('Y-m-d H:i:s');
        }

        return \Illuminate\Support\Carbon::parse($date->format('Y-m-d H:i:s'), 'UTC')
            ->setTimezone(config('app.timezone', 'America/Argentina/Buenos_Aires'))
            ->format('Y-m-d H:i:s');
    }

    private function eventTimeline($events, bool $includeUrl = false): string
    {
        return $events
            ->map(function ($event) use ($includeUrl) {
                $date = $this->formatDate($event->event_created_at ?: $event->created_at, fromUtc: true);
                $parts = array_filter([
                    $date,
                    $includeUrl ? $event->url : null,
                    $event->ip ? 'IP '.$event->ip : null,
                ]);

                return implode(' - ', $parts);
            })
            ->implode(' | ');
    }

    private function excelRow(array $values, bool $header = false): void
    {
        echo '<Row>';

        foreach ($values as $value) {
            $isNumeric = is_int($value) || is_float($value);
            $style = $header ? 'header' : ($isNumeric ? 'number' : 'text');
            $type = $isNumeric ? 'Number' : 'String';

            echo '<Cell ss:StyleID="'.$style.'"><Data ss:Type="'.$type.'">'
                .$this->excelValue($value)
                .'</Data></Cell>';
        }

        echo '</Row>'.PHP_EOL;
    }

    private function excelValue($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }

}
