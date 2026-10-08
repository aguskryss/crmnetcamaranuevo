<?php
require __DIR__ . '/vendor/autoload.php';

$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Contact;

$contacts = Contact::whereNull('contact_status_changed_at')
    ->whereNotNull('state_age')
    ->limit(10)
    ->get();

if ($contacts->isEmpty()) {
    echo "none\n";
    exit(0);
}

foreach ($contacts as $c) {
    echo 'id=' . $c->id . "\n";
    echo 'contact_status_id=' . $c->contact_status_id . "\n";
    echo 'created_at=' . $c->created_at . "\n";
    echo 'lead_entered_at=' . ($c->lead_entered_at ? $c->lead_entered_at : 'null') . "\n";
    echo 'contact_status_changed_at=' . ($c->contact_status_changed_at ? $c->contact_status_changed_at : 'null') . "\n";
    echo 'state_age=' . $c->state_age . "\n";
    echo 'status_age=' . var_export($c->status_age, true) . "\n";
    echo "----\n";
}
