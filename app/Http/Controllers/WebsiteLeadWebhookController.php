<?php

namespace App\Http\Controllers;

use App\Models\AcquisitionChannel;
use App\Models\Contact;
use App\Models\ContactCategory;
use App\Models\ContactStatus;
use App\Models\ProspectContact;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class WebsiteLeadWebhookController extends Controller
{
    private const CHANNEL_NAME = 'Web Netcamara';

    public function __invoke(Request $request, NotificationService $notifications)
    {
        /*
        |--------------------------------------------------------------------------
        | LOG DEL REQUEST
        |--------------------------------------------------------------------------
        */

        Log::channel('single')->info('WEBSITE WEBHOOK REQUEST', [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'content_type' => $request->header('Content-Type'),
            'user_agent' => $request->userAgent(),
            'x_hook_test' => $request->header('X-Hook-Test'),
            'query' => $request->query(),
            'input' => $request->all(),
            'raw_body' => $request->getContent(),
        ]);

        /*
        |--------------------------------------------------------------------------
        | AUTENTICACIÓN
        |--------------------------------------------------------------------------
        */

        $this->authenticate($request);

        /*
        |--------------------------------------------------------------------------
        | TEST DE FORMINATOR
        |--------------------------------------------------------------------------
        */

        if (
            strtolower((string) $request->header('X-Hook-Test')) === 'true'
        ) {
            return response()->json([
                'ok' => true,
                'message' => 'Webhook validado correctamente',
            ], 200);
        }

        /*
        |--------------------------------------------------------------------------
        | GET DE PRUEBA
        |--------------------------------------------------------------------------
        */

        if ($request->isMethod('get')) {
            return response()->json([
                'ok' => true,
                'message' => 'Webhook activo',
            ], 200);
        }

        /*
        |--------------------------------------------------------------------------
        | MAPEO FORMINATOR -> CRM
        |--------------------------------------------------------------------------
        |
        | name_1     -> name
        | name_2     -> last_name
        | email_1    -> email
        | phone_1    -> phone
        | text_1     -> company
        | url_1      -> url
        | textarea_1 -> message
        |
        */

        $payload = [
            'nombre' => $request->input('name_1')
                ?? $request->input('nombre'),

            'apellido' => $request->input('name_2')
                ?? $request->input('apellido'),

            'correo' => $request->input('email_1')
                ?? $request->input('correo'),

            'telefono' => $request->input('phone_1')
                ?? $request->input('telefono'),

            'empresa' => $request->input('text_1')
                ?? $request->input('empresa'),

            'web' => $request->input('url_1')
                ?? $request->input('web'),

            'mensaje' => $request->input('textarea_1')
                ?? $request->input('mensaje'),
        ];

        Log::channel('single')->info(
            'WEBSITE WEBHOOK MAPPED PAYLOAD',
            [
                'payload' => $payload,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | VALIDACIÓN
        |--------------------------------------------------------------------------
        */

        $validator = Validator::make($payload, [
            'nombre' => [
                'required',
                'string',
                'max:255',
            ],

            'apellido' => [
                'nullable',
                'string',
                'max:255',
            ],

            'correo' => [
                'nullable',
                'required_without:telefono',
                'email',
                'max:255',
            ],

            'telefono' => [
                'nullable',
                'required_without:correo',
                'string',
                'max:50',
            ],

            'empresa' => [
                'nullable',
                'string',
                'max:255',
            ],

            'web' => [
                'nullable',
                'string',
                'max:255',
            ],

            'mensaje' => [
                'nullable',
                'string',
            ],
        ]);

        if ($validator->fails()) {
            Log::channel('single')->warning(
                'WEBSITE WEBHOOK VALIDATION ERROR',
                [
                    'payload' => $payload,
                    'errors' => $validator
                        ->errors()
                        ->toArray(),
                ]
            );

            return response()->json([
                'ok' => false,
                'message' => 'Datos inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        /*
        |--------------------------------------------------------------------------
        | NORMALIZACIÓN
        |--------------------------------------------------------------------------
        */

        $name = trim($data['nombre']);

        $lastName = isset($data['apellido'])
            && trim($data['apellido']) !== ''
                ? trim($data['apellido'])
                : null;

        $email = isset($data['correo'])
            && trim($data['correo']) !== ''
                ? mb_strtolower(trim($data['correo']))
                : null;

        $phone = isset($data['telefono'])
            && trim($data['telefono']) !== ''
                ? trim($data['telefono'])
                : null;

        $phoneDigits = $phone
            ? preg_replace('/\D+/', '', $phone)
            : null;

        $company = isset($data['empresa'])
            && trim($data['empresa']) !== ''
                ? trim($data['empresa'])
                : null;

        $website = isset($data['web'])
            && trim($data['web']) !== ''
                ? trim($data['web'])
                : null;

        $message = isset($data['mensaje'])
            && trim($data['mensaje']) !== ''
                ? trim($data['mensaje'])
                : null;

        Log::channel('single')->info(
            'WEBSITE WEBHOOK NORMALIZED',
            [
                'name' => $name,
                'last_name' => $lastName,
                'email' => $email,
                'phone' => $phone,
                'company' => $company,
                'url' => $website,
                'message' => $message,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | BUSCAR CONTACTO EXISTENTE
        |--------------------------------------------------------------------------
        */

        [$contact, $existingPerson] = $this->findExisting(
            $company,
            $email,
            $phoneDigits
        );

        /*
        |--------------------------------------------------------------------------
        | CONTACTO NUEVO
        |--------------------------------------------------------------------------
        */

        if (! $contact) {
            $contact = $this->createContact(
                $name,
                $lastName,
                $email,
                $phone,
                $company,
                $website,
                $message
            );

            Log::channel('single')->info(
                'WEBSITE WEBHOOK CONTACT CREATED',
                [
                    'contact_id' => $contact->id,
                    'user_id' => $contact->user_id,
                    'name' => $name,
                    'last_name' => $lastName,
                    'url' => $website,
                ]
            );

            Log::channel('single')->info(
                'WEBSITE WEBHOOK NOTIFICATION START',
                [
                    'contact_id' => $contact->id,
                    'user_id' => $contact->user_id,
                ]
            );

            $notifications->handleNewProspect($contact);

            Log::channel('single')->info(
                'WEBSITE WEBHOOK NOTIFICATION FINISHED',
                [
                    'contact_id' => $contact->id,
                    'user_id' => $contact->fresh()?->user_id,
                ]
            );

            return response()->json([
                'ok' => true,
                'created' => true,
                'duplicate' => false,
                'contact_id' => $contact->id,
            ], 201);
        }

        /*
        |--------------------------------------------------------------------------
        | PERSONA YA EXISTENTE
        |--------------------------------------------------------------------------
        */

        if ($existingPerson) {
            /*
             * Si encontramos el contacto pero le faltaba apellido,
             * podemos completar ese dato.
             */

            if ($lastName) {
                if (
                    $existingPerson instanceof ProspectContact
                    && ! $existingPerson->last_name
                ) {
                    $existingPerson->update([
                        'last_name' => $lastName,
                    ]);
                }

                if (
                    $existingPerson instanceof Contact
                    && ! $existingPerson->last_name
                ) {
                    $existingPerson->update([
                        'last_name' => $lastName,
                    ]);
                }
            }

            /*
             * Si el contacto principal no tiene web,
             * completamos el campo url.
             */

            if ($website && ! $contact->url) {
                $contact->update([
                    'url' => $website,
                ]);
            }

            $this->logActivity(
                $contact,
                $existingPerson instanceof ProspectContact
                    ? $existingPerson
                    : null,
                'Nuevo mensaje del formulario web (contacto existente)',
                $this->buildExistingContactIntro(
                    $name,
                    $lastName,
                    $website
                ),
                $message
            );

            Log::channel('single')->info(
                'WEBSITE WEBHOOK DUPLICATE CONTACT',
                [
                    'contact_id' => $contact->id,
                    'name' => $name,
                    'last_name' => $lastName,
                    'url' => $website,
                ]
            );

            $notifications->handleNewProspect($contact);

            return response()->json([
                'ok' => true,
                'created' => false,
                'duplicate' => true,
                'contact_id' => $contact->id,
            ], 200);
        }

        /*
        |--------------------------------------------------------------------------
        | EMPRESA EXISTENTE - PERSONA NUEVA
        |--------------------------------------------------------------------------
        */

        $person = $this->addProspectContact(
            $contact,
            $name,
            $lastName,
            $email,
            $phone
        );

        /*
         * La URL pertenece al Contact principal.
         * ProspectContact no tiene columna url.
         */

        if ($website && ! $contact->url) {
            $contact->update([
                'url' => $website,
            ]);
        }

        $intro = 'Nuevo contacto desde el formulario web';

        if ($company) {
            $intro .= " para {$company}";
        }

        $intro .= '.';

        if ($website) {
            $intro .= " Web: {$website}.";
        }

        $this->logActivity(
            $contact,
            $person,
            'Nuevo mensaje del formulario web',
            $intro,
            $message
        );

        $notifications->handleNewProspect($contact);

        Log::channel('single')->info(
            'WEBSITE WEBHOOK PROSPECT CREATED',
            [
                'contact_id' => $contact->id,
                'prospect_contact_id' => $person->id,
                'name' => $name,
                'last_name' => $lastName,
                'url' => $website,
            ]
        );

        return response()->json([
            'ok' => true,
            'created' => false,
            'duplicate' => false,
            'contact_id' => $contact->id,
            'prospect_contact_id' => $person->id,
        ], 200);
    }

    /*
    |--------------------------------------------------------------------------
    | AUTENTICACIÓN
    |--------------------------------------------------------------------------
    */

    private function authenticate(Request $request): void
    {
        $expected = config(
            'services.website_lead.token'
        );

        if (! $expected) {
            return;
        }

        $provided =
            $request->header('X-Webhook-Token')
            ?? $request->query('token');

        abort_unless(
            is_string($provided)
            && hash_equals(
                $expected,
                $provided
            ),
            401,
            'Invalid webhook token.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | BUSCAR CONTACTO EXISTENTE
    |--------------------------------------------------------------------------
    */

    /**
     * @return array{0: ?Contact, 1: Contact|ProspectContact|null}
     */
    private function findExisting(
        ?string $company,
        ?string $email,
        ?string $phoneDigits
    ): array {
        /*
         * Primero buscamos por empresa.
         */

        if ($company) {
            $companyContact = Contact::query()
                ->with('prospectContacts')
                ->whereRaw(
                    'LOWER(TRIM(company)) = ?',
                    [
                        mb_strtolower($company),
                    ]
                )
                ->first();

            if ($companyContact) {
                return [
                    $companyContact,
                    $this->matchPerson(
                        $companyContact,
                        $email,
                        $phoneDigits
                    ),
                ];
            }
        }

        /*
         * Sin email ni teléfono no podemos
         * identificar una persona.
         */

        if (! $email && ! $phoneDigits) {
            return [
                null,
                null,
            ];
        }

        $contact = $this->findGlobalMatch(
            $email,
            $phoneDigits
        );

        if (! $contact) {
            return [
                null,
                null,
            ];
        }

        return [
            $contact,
            $this->matchPerson(
                $contact,
                $email,
                $phoneDigits
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | BÚSQUEDA GLOBAL
    |--------------------------------------------------------------------------
    */

    private function findGlobalMatch(
        ?string $email,
        ?string $phoneDigits
    ): ?Contact {
        /*
         * Buscar por email.
         */

        if ($email) {
            $contact = Contact::query()
                ->with('prospectContacts')
                ->where(function ($query) use ($email) {
                    $query
                        ->whereRaw(
                            'LOWER(email) = ?',
                            [$email]
                        )
                        ->orWhereRaw(
                            'LOWER(email_2) = ?',
                            [$email]
                        );
                })
                ->orWhereHas(
                    'prospectContacts',
                    fn ($query) =>
                        $query->whereRaw(
                            'LOWER(email) = ?',
                            [$email]
                        )
                )
                ->first();

            if ($contact) {
                return $contact;
            }
        }

        /*
         * Buscar por teléfono.
         */

        if ($phoneDigits) {
            $phoneExpr =
                $this->normalizedPhoneSql(
                    'phone'
                );

            $phone2Expr =
                $this->normalizedPhoneSql(
                    'phone_2'
                );

            $whatsappExpr =
                $this->normalizedPhoneSql(
                    'whatsapp'
                );

            $prospectPhoneExpr =
                $this->normalizedPhoneSql(
                    'phone'
                );

            $contact = Contact::query()
                ->with('prospectContacts')
                ->where(function ($query) use (
                    $phoneExpr,
                    $phone2Expr,
                    $whatsappExpr,
                    $phoneDigits
                ) {
                    $query
                        ->whereRaw(
                            "{$phoneExpr} = ?",
                            [$phoneDigits]
                        )
                        ->orWhereRaw(
                            "{$phone2Expr} = ?",
                            [$phoneDigits]
                        )
                        ->orWhereRaw(
                            "{$whatsappExpr} = ?",
                            [$phoneDigits]
                        );
                })
                ->orWhereHas(
                    'prospectContacts',
                    fn ($query) =>
                        $query->whereRaw(
                            "{$prospectPhoneExpr} = ?",
                            [$phoneDigits]
                        )
                )
                ->first();

            if ($contact) {
                return $contact;
            }
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | NORMALIZAR TELÉFONO SQL
    |--------------------------------------------------------------------------
    */

    private function normalizedPhoneSql(
        string $column
    ): string {
        return "
            REPLACE(
                REPLACE(
                    REPLACE(
                        REPLACE(
                            REPLACE(
                                {$column},
                                ' ',
                                ''
                            ),
                            '-',
                            ''
                        ),
                        '(',
                        ''
                    ),
                    ')',
                    ''
                ),
                '+',
                ''
            )
        ";
    }

    /*
    |--------------------------------------------------------------------------
    | BUSCAR PERSONA
    |--------------------------------------------------------------------------
    */

    /**
     * @return Contact|ProspectContact|null
     */
    private function matchPerson(
        Contact $contact,
        ?string $email,
        ?string $phoneDigits
    ) {
        /*
         * EMAIL
         */

        if ($email) {
            if (
                $contact->email
                && mb_strtolower(
                    trim($contact->email)
                ) === $email
            ) {
                return $contact;
            }

            if (
                $contact->email_2
                && mb_strtolower(
                    trim($contact->email_2)
                ) === $email
            ) {
                return $contact;
            }

            $match = $contact
                ->prospectContacts
                ->first(
                    fn ($person) =>
                        $person->email
                        && mb_strtolower(
                            trim($person->email)
                        ) === $email
                );

            if ($match) {
                return $match;
            }
        }

        /*
         * TELÉFONO
         */

        if ($phoneDigits) {
            foreach (
                array_filter([
                    $contact->phone,
                    $contact->phone_2,
                    $contact->whatsapp,
                ]) as $candidate
            ) {
                if (
                    preg_replace(
                        '/\D+/',
                        '',
                        $candidate
                    ) === $phoneDigits
                ) {
                    return $contact;
                }
            }

            $match = $contact
                ->prospectContacts
                ->first(
                    fn ($person) =>
                        $person->phone
                        && preg_replace(
                            '/\D+/',
                            '',
                            $person->phone
                        ) === $phoneDigits
                );

            if ($match) {
                return $match;
            }
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | CREAR CONTACTO PRINCIPAL
    |--------------------------------------------------------------------------
    */

    private function createContact(
        string $name,
        ?string $lastName,
        ?string $email,
        ?string $phone,
        ?string $company,
        ?string $website,
        ?string $message
    ): Contact {
        $channel =
            AcquisitionChannel::firstOrCreate(
                [
                    'name' => self::CHANNEL_NAME,
                ],
                [
                    'is_active' => true,
                ]
            );

        $status = ContactStatus::where(
            'name',
            'Nuevo'
        )->first();

        $category = ContactCategory::firstOrCreate(
            ['name' => 'Cliente final'],
            ['is_active' => true]
        );

        return Contact::create([
            'contact_category_id' => $category->id,

            'contact_status_id' =>
                $status?->id,

            'acquisition_channel_id' =>
                $channel->id,

            /*
             * Empresa nueva -> se asigna automáticamente al usuario
             * marcado como "recibe los leads" (si hay alguno configurado).
             */
            'user_id' =>
                User::receivingLeadsUser()?->id,

            'company' => $company,

            /*
             * IMPORTANTE:
             * Nombre y apellido separados.
             */

            'name' => $name,
            'last_name' => $lastName,

            'email' => $email,

            'phone' => $phone,

            'whatsapp' => $phone,

            /*
             * Web de la empresa.
             */

            'url' => $website,

            'message' => $message,

            'source' => $channel->name,

            'is_subscribed' => true,

            'lead_entered_at' => now(),

            'contact_status_changed_at' =>
                $status
                    ? now()
                    : null,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | AGREGAR PERSONA A CONTACTO EXISTENTE
    |--------------------------------------------------------------------------
    */

    private function addProspectContact(
        Contact $contact,
        string $name,
        ?string $lastName,
        ?string $email,
        ?string $phone
    ): ProspectContact {
        $hasPrimary = $contact
            ->prospectContacts
            ->contains(
                'is_primary',
                true
            );

        return $contact
            ->prospectContacts()
            ->create([
                /*
                 * También separados.
                 */

                'name' => $name,

                'last_name' => $lastName,

                'email' => $email,

                'phone' => $phone,

                'is_primary' =>
                    ! $hasPrimary,
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | TEXTO PARA CONTACTO EXISTENTE
    |--------------------------------------------------------------------------
    */

    private function buildExistingContactIntro(
        string $name,
        ?string $lastName,
        ?string $website
    ): string {
        $fullName = trim(
            $name
            . ' '
            . ($lastName ?? '')
        );

        $intro =
            "{$fullName} volvio a escribir desde el formulario web.";

        if ($website) {
            $intro .= " Web: {$website}.";
        }

        return $intro;
    }

    /*
    |--------------------------------------------------------------------------
    | REGISTRAR ACTIVIDAD
    |--------------------------------------------------------------------------
    */

    private function logActivity(
        Contact $contact,
        ?ProspectContact $person,
        string $subject,
        string $intro,
        ?string $message
    ): void {
        $body = $intro;

        if ($message) {
            $body .=
                "\n\n"
                . $message;
        }

        $contact
            ->activities()
            ->create([
                'prospect_contact_id' =>
                    $person?->id,

                'assigned_user_id' =>
                    $contact->user_id,

                'type' => 'note',

                'subject' => $subject,

                'body' => $body,

                'activity_at' => now(),

                'is_important' => true,
            ]);
    }

}
