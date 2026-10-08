<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\ContactActivity;
use App\Models\EmailCampaign;
use App\Models\IndividualEmail;
use App\Models\ProspectContact;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationService
{
    private const COLOR_PRIMARY = '#0f766e';

    private const COLOR_PRIMARY_DARK = '#134e4a';

    private const BADGE_INFO = ['bg' => '#e0f2f1', 'text' => '#0f766e'];

    private const BADGE_WARNING = ['bg' => '#fef3c7', 'text' => '#b45309'];

    private const BADGE_TASK = ['bg' => '#e0e7ff', 'text' => '#4338ca'];

    private const BADGE_QUOTE = ['bg' => '#dbeafe', 'text' => '#1d4ed8'];

    private const BADGE_SUCCESS = ['bg' => '#dcfce7', 'text' => '#15803d'];

    private const BADGE_DANGER = ['bg' => '#fee2e2', 'text' => '#b91c1c'];

    public function __construct(private ResendMailer $mailer)
    {
    }

    /**
     * Asegura que un prospecto nuevo (webhook o alta manual) tenga responsable.
     * Si no tiene, intenta auto-asignarlo al usuario marcado "recibe leads".
     * Siempre termina notificando: a todos los admins, y a la persona asignada si no es admin.
     */
    public function handleNewProspect(Contact $contact, ?User $actor = null): void
    {
        if (! $contact->user_id) {
            $receivingUser = User::receivingLeadsUser();

            if ($receivingUser) {
                $contact->update(['user_id' => $receivingUser->id]);
            }
        }

        if ($contact->user_id) {
            $assignee = $contact->assignedUser ?? User::find($contact->user_id);
            if ($assignee) {
                $this->prospectAssigned($contact, $assignee, $actor);
            }

            return;
        }

        $this->prospectUnassignedArrived($contact, $actor);
    }

    public function prospectAssigned(Contact $contact, User $assignee, ?User $actor): void
    {
        $recipients = $this->adminsPlus($assignee, $actor);

        foreach ($recipients as $recipient) {
            $isAssignee = (int) $recipient->id === (int) $assignee->id;

            $intro = $isAssignee
                ? 'Hola '.e($recipient->name).', se te asigno el siguiente prospecto'.($actor ? ' ('.e($actor->name).')' : '').'.'
                : 'Hola '.e($recipient->name).', se le asigno el siguiente prospecto a <strong>'.e($assignee->name).'</strong>'.($actor ? ' ('.e($actor->name).')' : '').'.';

            $html = $this->layout(
                badge: 'Prospecto asignado',
                badgeColor: self::BADGE_INFO,
                heading: 'Prospecto asignado',
                intro: $intro,
                rows: [
                    'Prospecto' => $this->contactLabel($contact),
                    'Contacto' => $contact->email ?: $contact->phone ?: '-',
                    'Asignado a' => $assignee->name,
                ],
                ctaUrl: route('contacts.show', $contact),
                ctaLabel: 'Ver prospecto',
            );

            $subject = 'Prospecto asignado'.($isAssignee ? '' : ' a '.$assignee->name).': '.$this->contactLabel($contact);

            $this->send($recipient, $subject, $html);
        }
    }

    public function prospectUnassignedArrived(Contact $contact, ?User $actor = null): void
    {
        $this->sendToAdmins(
            $actor,
            'Nuevo prospecto sin asignar: '.$this->contactLabel($contact),
            fn (User $admin) => $this->layout(
                badge: 'Sin asignar',
                badgeColor: self::BADGE_WARNING,
                heading: 'Nuevo prospecto sin asignar',
                intro: 'Hola '.e($admin->name).', llego un nuevo prospecto y todavia no tiene un usuario asignado.',
                rows: [
                    'Prospecto' => $this->contactLabel($contact),
                    'Contacto' => $contact->email ?: $contact->phone ?: '-',
                ],
                ctaUrl: route('contacts.show', $contact),
                ctaLabel: 'Asignar prospecto',
            )
        );
    }

    public function taskCreated(ContactActivity $activity, ?User $actor): void
    {
        $contact = $activity->contact;
        $assignedName = $activity->assignedUser?->name ?? 'Sin asignar';
        $when = $activity->activity_at?->format('d/m/Y H:i') ?? '-';

        $this->sendToAdmins(
            $actor,
            'Nueva tarea creada: '.$activity->subject,
            fn (User $admin) => $this->layout(
                badge: 'Tarea',
                badgeColor: self::BADGE_TASK,
                heading: 'Nueva tarea creada',
                intro: 'Hola '.e($admin->name).', se creo una nueva tarea'.($actor ? ' ('.e($actor->name).')' : '').'.',
                rows: array_filter([
                    'Tarea' => $activity->subject,
                    'Prospecto' => $contact ? $this->contactLabel($contact) : 'N/A',
                    'Asignada a' => $assignedName,
                    'Fecha' => $when,
                ]),
                ctaUrl: $contact ? route('contacts.show', $contact) : null,
                ctaLabel: 'Ver prospecto',
            )
        );
    }

    public function activityCreated(ContactActivity $activity, ?User $actor): void
    {
        if ($activity->type === 'task') {
            $this->taskCreated($activity, $actor);

            return;
        }

        $contact = $activity->contact;
        $typeLabel = ContactActivity::TYPES[$activity->type] ?? ucfirst((string) $activity->type);
        $when = $activity->activity_at?->format('d/m/Y H:i') ?? '-';

        $this->sendToAdmins(
            $actor,
            'Nueva actividad creada: '.$activity->subject,
            fn (User $admin) => $this->layout(
                badge: $typeLabel,
                badgeColor: self::BADGE_TASK,
                heading: 'Nueva actividad creada',
                intro: 'Hola '.e($admin->name).', se creo una nueva actividad'.($actor ? ' ('.e($actor->name).')' : '').'.',
                rows: [
                    'Tipo' => $typeLabel,
                    'Asunto' => $activity->subject,
                    'Prospecto' => $contact ? $this->contactLabel($contact) : 'N/A',
                    'Fecha' => $when,
                ],
                ctaUrl: $contact ? route('contacts.show', $contact) : null,
                ctaLabel: 'Ver prospecto',
            )
        );
    }

    public function prospectContactCreated(ProspectContact $person, ?User $actor): void
    {
        $contact = $person->prospect;
        $personLabel = $person->full_name ?: $person->email ?: $person->phone ?: 'Sin nombre';

        $this->sendToAdmins(
            $actor,
            'Nuevo contacto agregado al prospecto: '.$this->contactLabel($contact),
            fn (User $admin) => $this->layout(
                badge: 'Contacto',
                badgeColor: self::BADGE_INFO,
                heading: 'Nuevo contacto agregado',
                intro: 'Hola '.e($admin->name).', se agrego un contacto a un prospecto'.($actor ? ' ('.e($actor->name).')' : '').'.',
                rows: [
                    'Prospecto' => $this->contactLabel($contact),
                    'Contacto' => $personLabel,
                    'Email' => $person->email ?: '-',
                    'Telefono' => $person->phone ?: '-',
                ],
                ctaUrl: route('contacts.show', $contact),
                ctaLabel: 'Ver prospecto',
            )
        );
    }

    public function individualEmailSent(IndividualEmail $email, ?User $actor): void
    {
        $contact = $email->contact;

        $this->sendToAdmins(
            $actor,
            'Email enviado: '.$email->subject,
            fn (User $admin) => $this->layout(
                badge: 'Email',
                badgeColor: self::BADGE_QUOTE,
                heading: 'Email enviado',
                intro: 'Hola '.e($admin->name).', se envio un email desde el CRM'.($actor ? ' ('.e($actor->name).')' : '').'.',
                rows: [
                    'Asunto' => $email->subject,
                    'Prospecto' => $contact ? $this->contactLabel($contact) : 'N/A',
                    'Destinatarios' => implode(', ', $email->recipients ?? []),
                    'Enviado por' => $email->user?->name ?: $email->from_name,
                ],
                ctaUrl: $contact ? route('contacts.show', $contact) : null,
                ctaLabel: 'Ver prospecto',
            )
        );
    }

    /**
     * One summary notification for a bulk email send, instead of one per recipient.
     */
    public function bulkContactEmailSent(EmailCampaign $campaign, ?User $actor, int $recipientCount, int $sent, int $failed): void
    {
        $this->sendToAdmins(
            $actor,
            'Campana de mail enviada: '.$campaign->subject,
            fn (User $admin) => $this->layout(
                badge: 'Campana',
                badgeColor: self::BADGE_QUOTE,
                heading: 'Campana de mail enviada',
                intro: 'Hola '.e($admin->name).', se envio una campana de mail masivo desde el CRM'.($actor ? ' ('.e($actor->name).')' : '').'.',
                rows: [
                    'Asunto' => $campaign->subject,
                    'Destinatarios' => (string) $recipientCount,
                    'Enviados' => (string) $sent,
                    'Fallidos' => (string) $failed,
                    'Enviado por' => $actor?->name ?: 'CRM',
                ],
                ctaUrl: route('email-campaigns.show', $campaign),
                ctaLabel: 'Ver campana',
            )
        );
    }

    public function quoteCreated(Quote $quote, ?User $actor): void
    {
        $isSale = $quote->status === 'approved';
        $subject = ($isSale ? 'Nueva venta cargada: ' : 'Nuevo presupuesto creado: ').$quote->title;
        $contact = $quote->contact;

        $this->sendToAdmins(
            $actor,
            $subject,
            fn (User $admin) => $this->layout(
                badge: $isSale ? 'Venta' : 'Presupuesto',
                badgeColor: $isSale ? self::BADGE_SUCCESS : self::BADGE_QUOTE,
                heading: $isSale ? 'Nueva venta cargada' : 'Nuevo presupuesto creado',
                intro: 'Hola '.e($admin->name).', se '.($isSale ? 'cargo una nueva venta' : 'creo un nuevo presupuesto').($actor ? ' ('.e($actor->name).')' : '').'.',
                rows: [
                    'Titulo' => $quote->title,
                    'Prospecto' => $contact ? $this->contactLabel($contact) : 'N/A',
                    'Monto' => $quote->amount_label,
                    'Estado' => $quote->status_label,
                ],
                ctaUrl: route('quotes.show', $quote),
                ctaLabel: 'Ver presupuesto',
            )
        );
    }

    public function quoteClosed(Quote $quote, string $result, ?User $actor): void
    {
        $won = $result === 'approved';
        $subject = ($won ? 'Venta cerrada (ganada): ' : 'Presupuesto rechazado: ').$quote->title;
        $contact = $quote->contact;

        $this->sendToAdmins(
            $actor,
            $subject,
            fn (User $admin) => $this->layout(
                badge: $won ? 'Vendido' : 'Rechazado',
                badgeColor: $won ? self::BADGE_SUCCESS : self::BADGE_DANGER,
                heading: $won ? 'Venta cerrada' : 'Presupuesto rechazado',
                intro: 'Hola '.e($admin->name).', el presupuesto <strong>'.e($quote->title).'</strong> se marco como <strong>'.($won ? 'Vendido' : 'Rechazado').'</strong>'.($actor ? ' ('.e($actor->name).')' : '').'.',
                rows: [
                    'Prospecto' => $contact ? $this->contactLabel($contact) : 'N/A',
                    'Monto' => $quote->amount_label,
                ],
                ctaUrl: route('quotes.show', $quote),
                ctaLabel: 'Ver presupuesto',
            )
        );
    }

    private function contactLabel(Contact $contact): string
    {
        return $contact->company ?: $contact->full_name;
    }

    /**
     * @param  array<string, string|null>  $rows
     * @param  array{bg: string, text: string}  $badgeColor
     */
    private function layout(string $badge, array $badgeColor, string $heading, string $intro, array $rows, ?string $ctaUrl, ?string $ctaLabel): string
    {
        $rowsHtml = '';
        foreach ($rows as $label => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $rowsHtml .= '
                <tr>
                    <td style="padding:10px 16px;border-bottom:1px solid #e2e8f0;color:#64748b;font-size:13px;font-family:Arial,Helvetica,sans-serif;white-space:nowrap;">'.e((string) $label).'</td>
                    <td style="padding:10px 16px;border-bottom:1px solid #e2e8f0;color:#1e293b;font-size:14px;font-family:Arial,Helvetica,sans-serif;font-weight:600;">'.e((string) $value).'</td>
                </tr>';
        }

        $rowsTable = $rowsHtml
            ? '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e2e8f0;border-radius:8px;overflow:hidden;margin:20px 0;">'.$rowsHtml.'</table>'
            : '';

        $cta = $ctaUrl
            ? '<table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:8px;">
                <tr>
                    <td style="border-radius:6px;background-color:'.self::COLOR_PRIMARY.';">
                        <a href="'.e($ctaUrl).'" style="display:inline-block;padding:11px 22px;font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:600;color:#ffffff;text-decoration:none;border-radius:6px;">'.e($ctaLabel ?? 'Ver mas').'</a>
                    </td>
                </tr>
            </table>'
            : '';

        $primary = self::COLOR_PRIMARY;
        $primaryDark = self::COLOR_PRIMARY_DARK;

        return <<<HTML
<!doctype html>
<html lang="es">
<body style="margin:0;padding:0;background-color:#f1f5f9;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f5f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background-color:#ffffff;border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(15,23,42,0.08);">
                    <tr>
                        <td style="background-color:{$primary};background:linear-gradient(135deg,{$primary},{$primaryDark});padding:20px 24px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="width:36px;">
                                        <table role="presentation" cellpadding="0" cellspacing="0" style="width:32px;height:32px;background-color:rgba(255,255,255,0.18);border-radius:8px;">
                                            <tr><td align="center" style="font-family:Arial,Helvetica,sans-serif;color:#ffffff;font-size:16px;font-weight:700;">N</td></tr>
                                        </table>
                                    </td>
                                    <td style="font-family:Arial,Helvetica,sans-serif;color:#ffffff;font-size:15px;font-weight:700;padding-left:10px;">CRM Netcamara</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 24px 8px 24px;">
                            <span style="display:inline-block;background-color:{$badgeColor['bg']};color:{$badgeColor['text']};font-family:Arial,Helvetica,sans-serif;font-size:12px;font-weight:700;letter-spacing:0.02em;text-transform:uppercase;padding:4px 10px;border-radius:999px;">{$badge}</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:10px 24px 0 24px;font-family:Arial,Helvetica,sans-serif;font-size:19px;font-weight:700;color:#0f172a;">{$heading}</td>
                    </tr>
                    <tr>
                        <td style="padding:10px 24px 0 24px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.6;color:#475569;">{$intro}</td>
                    </tr>
                    <tr>
                        <td style="padding:0 24px;">{$rowsTable}</td>
                    </tr>
                    <tr>
                        <td style="padding:4px 24px 28px 24px;">{$cta}</td>
                    </tr>
                    <tr>
                        <td style="padding:16px 24px;background-color:#f8fafc;border-top:1px solid #e2e8f0;font-family:Arial,Helvetica,sans-serif;font-size:12px;color:#94a3b8;">
                            Notificacion automatica del CRM Netcamara.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

    /**
     * @param  callable(User): string  $htmlFor
     */
    private function sendToAdmins(?User $actor, string $subject, callable $htmlFor): void
    {
        foreach ($this->admins() as $admin) {
            $this->send($admin, $subject, $htmlFor($admin));
        }
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function admins(): \Illuminate\Support\Collection
    {
        return User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->whereNotNull('email')
            ->where('email', '<>', '')
            ->get();
    }

    /**
     * Todos los admins activos, mas un usuario extra (ej. el asignado) si no esta ya incluido,
     * sin duplicar destinatarios.
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function adminsPlus(User $extra, ?User $actor = null): \Illuminate\Support\Collection
    {
        return $this->admins()
            ->push($extra)
            ->unique('id')
            ->values();
    }

    private function send(User $user, string $subject, string $html): void
    {
        if (! $user->email) {
            return;
        }

        $fromEmail = config('services.resend.from_email');
        $fromName = config('services.resend.from_name', config('app.name'));

        if (! $fromEmail) {
            Log::warning('No se pudo enviar notificacion: falta RESEND_FROM_EMAIL.', [
                'user_id' => $user->id,
                'subject' => $subject,
            ]);

            return;
        }

        try {
            $this->mailer->send(
                "{$fromName} <{$fromEmail}>",
                $user->email,
                $subject,
                $html,
                null,
                [['name' => 'notification', 'value' => '1']]
            );
        } catch (Throwable $exception) {
            Log::error('No se pudo enviar notificacion.', [
                'user_id' => $user->id,
                'email' => $user->email,
                'subject' => $subject,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
