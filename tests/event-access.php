<?php

use App\Http\Controllers\Admin\Controller;
use App\Models\Banner;
use App\Models\Events;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);

foreach (['events', 'banners'] as $table) {
    DB::connection()->getSchemaBuilder()->create($table, function (Blueprint $schema) use ($table) {
        $schema->id();
        if ($table === 'banners') $schema->integer('event_id');
    });
}
DB::table('events')->insert([['id' => 1], ['id' => 2]]);
DB::table('banners')->insert([['event_id' => 1], ['event_id' => 2]]);

$controller = new class extends Controller {
    public function ids(string $model): array
    {
        return $this->eventRecords($model)->orderBy('id')->pluck('id')->all();
    }
};
foreach (['admin' => [1, 2], 'sub_admin' => [2]] as $role => $expected) {
    auth('admin')->setUser(new User(['type' => $role, 'event_id' => 2]));
    foreach ([Events::class, Banner::class] as $model) {
        if ($controller->ids($model) !== $expected) {
            throw new RuntimeException("Unexpected $role scope for $model");
        }
    }
}
echo "Event access checks passed.\n";
