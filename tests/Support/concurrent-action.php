<?php

use App\Models\User;
use App\Services\CourtAssignmentService;
use App\Services\MatchService;
use App\Services\OpenPlaySessionService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;

$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';
if (! in_array(getenv('DB_CONNECTION'), ['mysql', 'pgsql'], true) || ! str_ends_with(getenv('DB_DATABASE') ?: '', '_test')) {
    exit(3);
}
$input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
require_once $root.'/tools/database-isolation.php';
pickleRequireIsolatedDatabase($app, getenv('DB_CONNECTION'), getenv('DB_DATABASE') ?: '', getenv('DB_HOST') ?: '127.0.0.1', (int) (getenv('DB_PORT') ?: (getenv('DB_CONNECTION') === 'pgsql' ? 55432 : 33076)));
touch($input['ready']);
$deadline = microtime(true) + 20;
while (! file_exists($input['go'])) {
    if (microtime(true) > $deadline) {
        exit(4);
    } usleep(1000);
    clearstatcache();
}
try {
    $actor = User::findOrFail($input['actor']);
    match ($input['action']) {
        'activate' => app(OpenPlaySessionService::class)->activate($input['id'], $actor),
        'assign' => app(CourtAssignmentService::class)->assign($input['id'], $actor),
        'complete' => app(MatchService::class)->complete($input['id'], 11, 7, $actor),
        'start' => app(MatchService::class)->start($input['id'], $actor),
        'swap' => app(CourtAssignmentService::class)->swap($input['id'], $input['other'], $actor),
        'correct' => app(MatchService::class)->correct($input['id'], 7, 11, 'Concurrent snapshot correction', $actor),
    };
    echo 'accepted';
} catch (ValidationException) {
    echo 'rejected';
}
if (isset($input['done'])) {
    touch($input['done']);
}
