<?php

use Carbon\Carbon;
use EvolutionCMS\Console\SystemTasks\TaskWorkerCommand;
use EvolutionCMS\Interfaces\SystemTaskHandlerInterface;
use EvolutionCMS\Models\SystemCliTask;
use EvolutionCMS\Services\Store\CatalogService;
use EvolutionCMS\Services\SystemTasks\SchedulerHealthService;
use EvolutionCMS\Services\SystemTasks\SystemTaskService;
use EvolutionCMS\Services\SystemTasks\SystemTaskRegistry;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Symfony\Component\Console\Tester\CommandTester;

final class SystemTaskWorkerTestContainer extends Container
{
    public function runningUnitTests(): bool
    {
        return true;
    }
}

beforeAll(function () {
    $capsule = new Capsule();
    $capsule->addConnection([
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
    ]);
    $capsule->setAsGlobal();
    $capsule->bootEloquent();
    Model::setConnectionResolver($capsule->getDatabaseManager());

    $schema = $capsule->schema();

    $schema->create('system_cli_tasks', function (Blueprint $table) {
        $table->increments('id');
        $table->string('uuid', 36)->unique();
        $table->string('type', 64)->default('');
        $table->string('target', 191)->default('');
        $table->string('requested_version', 191)->default('');
        $table->string('status', 32)->default('queued');
        $table->string('step', 64)->default('');
        $table->unsignedSmallInteger('progress')->default(0);
        $table->string('message', 255)->default('');
        $table->text('payload_json')->nullable();
        $table->text('result_json')->nullable();
        $table->unsignedInteger('created_by')->nullable();
        $table->string('locked_by', 191)->default('');
        $table->unsignedInteger('attempt_count')->default(0);
        $table->dateTime('lease_expires_at')->nullable();
        $table->string('worker_host', 191)->default('');
        $table->integer('worker_pid')->nullable();
        $table->string('error_code', 64)->default('');
        $table->string('catalog_snapshot_hash', 64)->default('');
        $table->text('requested_by_snapshot')->nullable();
        $table->dateTime('started_at')->nullable();
        $table->dateTime('heartbeat_at')->nullable();
        $table->dateTime('cancellation_requested_at')->nullable();
        $table->dateTime('finished_at')->nullable();
        $table->dateTime('created_at')->nullable();
        $table->dateTime('updated_at')->nullable();
    });

    $schema->create('system_cli_task_logs', function (Blueprint $table) {
        $table->increments('id');
        $table->unsignedInteger('task_id');
        $table->unsignedInteger('seq')->default(0);
        $table->string('level', 16)->default('info');
        $table->string('step', 64)->default('');
        $table->text('message');
        $table->text('context_json')->nullable();
        $table->dateTime('created_at')->nullable();
    });

    $schema->create('system_scheduler_health', function (Blueprint $table) {
        $table->unsignedTinyInteger('id')->primary();
        $table->dateTime('last_heartbeat_at')->nullable();
        $table->string('last_heartbeat_host', 191)->default('');
        $table->string('last_heartbeat_mode', 32)->default('');
        $table->dateTime('updated_at')->nullable();
    });

    $schema->create('system_worker_health', function (Blueprint $table) {
        $table->unsignedTinyInteger('id')->primary();
        $table->dateTime('last_worker_run_at')->nullable();
        $table->dateTime('last_worker_pick_at')->nullable();
        $table->dateTime('last_worker_success_at')->nullable();
        $table->dateTime('last_worker_failed_at')->nullable();
        $table->string('last_worker_error_code', 64)->default('');
        $table->string('last_worker_host', 191)->default('');
        $table->integer('last_worker_pid')->nullable();
        $table->dateTime('updated_at')->nullable();
    });
});

beforeEach(function () {
    SystemCliTask::query()->delete();
    \EvolutionCMS\Models\SystemCliTaskLog::query()->delete();
    \EvolutionCMS\Models\SystemSchedulerHealth::query()->delete();
    \EvolutionCMS\Models\SystemWorkerHealth::query()->delete();
    SystemTaskRegistry::forget('custom.worker_test');
});

afterEach(function () {
    SystemTaskRegistry::forget('custom.worker_test');
});

function invokeSystemTaskServiceMethod(SystemTaskService $service, string $method, array $args = [])
{
    $reflection = new ReflectionClass($service);
    $instanceMethod = $reflection->getMethod($method);

    return $instanceMethod->invokeArgs($service, $args);
}

test('console install snapshot normalizes default branch version for composer execution', function () {
    $service = new SystemTaskService();
    $snapshot = invokeSystemTaskServiceMethod($service, 'buildConsoleInstallSnapshot', [[
        'install_method' => 'console-extra',
        'name' => 'eCodeMirror',
        'composer_name' => 'evolution-cms/ecodemirror',
        'repo_full_name' => 'evolution-cms/ecodemirror',
        'source_url' => 'https://github.com/evolution-cms/ecodemirror',
        'readme_branch' => 'main',
    ], 'main']);

    expect($snapshot['task_type'])->toBe('console_install')
        ->and($snapshot['resolved_version'])->toBe('main')
        ->and($snapshot['composer_version'])->toBe('dev-main')
        ->and($snapshot['composer_name'])->toBe('evolution-cms/ecodemirror')
        ->and($snapshot['source_kind'])->toBe('console')
        ->and($snapshot['source_label'])->toBe('')
        ->and($snapshot['source_url'])->toBe('https://github.com/evolution-cms/ecodemirror')
        ->and($snapshot['capabilities'])->toBe([
            'discover' => true,
            'publish' => true,
            'migrate' => true,
        ]);
});

test('console install snapshot keeps explicit dev versions unchanged', function () {
    $service = new SystemTaskService();
    $snapshot = invokeSystemTaskServiceMethod($service, 'buildConsoleInstallSnapshot', [[
        'name' => 'eCodeMirror',
        'composer_name' => 'evolution-cms/ecodemirror',
        'readme_branch' => 'main',
    ], 'dev-main']);

    expect($snapshot['composer_version'])->toBe('dev-main')
        ->and($snapshot['resolved_version'])->toBe('dev-main');
});

test('task status payload exposes refresh only for finished like states', function () {
    $service = new SystemTaskService();

    $queuedTask = new SystemCliTask();
    $queuedTask->setRawAttributes([
        'id' => 10,
        'uuid' => 'queued-task',
        'type' => 'console_install',
        'target' => 'evolution-cms/ecodemirror',
        'requested_version' => 'main',
        'status' => 'queued',
        'step' => 'queued',
        'progress' => 0,
        'message' => 'Queued',
        'error_code' => '',
        'payload_json' => json_encode([
            'package_name' => 'eCodeMirror',
        ]),
        'created_at' => '2026-04-12 10:00:00',
    ], true);

    $succeededTask = new SystemCliTask();
    $succeededTask->setRawAttributes([
        'id' => 11,
        'uuid' => 'succeeded-task',
        'type' => 'console_install',
        'target' => 'evolution-cms/ecodemirror',
        'requested_version' => 'main',
        'status' => 'succeeded',
        'step' => 'completed',
        'progress' => 100,
        'message' => 'Done',
        'error_code' => '',
        'created_at' => '2026-04-12 10:00:00',
        'finished_at' => '2026-04-12 10:01:00',
    ], true);

    $queuedPayload = invokeSystemTaskServiceMethod($service, 'buildTaskStatusPayload', [$queuedTask]);
    $succeededPayload = invokeSystemTaskServiceMethod($service, 'buildTaskStatusPayload', [$succeededTask]);

    expect($queuedPayload['can_refresh_state'])->toBeFalse()
        ->and($queuedPayload['status'])->toBe('queued')
        ->and($queuedPayload['display_title'])->toBe('eCodeMirror')
        ->and($queuedPayload['source_kind'])->toBe('')
        ->and($queuedPayload['source_label'])->toBe('')
        ->and($succeededPayload['can_refresh_state'])->toBeTrue()
        ->and($succeededPayload['status'])->toBe('succeeded')
        ->and($succeededPayload['progress'])->toBe(100);
});

test('task status payload prefers display title over package name', function () {
    $service = new SystemTaskService();

    $task = new SystemCliTask();
    $task->setRawAttributes([
        'id' => 12,
        'uuid' => 'display-title-task',
        'type' => 'console_uninstall',
        'target' => 'evolution-cms-extras/doclister',
        'requested_version' => '2.7.9',
        'status' => 'queued',
        'step' => 'queued',
        'progress' => 10,
        'message' => 'Queued',
        'error_code' => '',
        'payload_json' => json_encode([
            'package_name' => 'evolution-cms-extras/doclister',
            'display_title' => 'DocLister',
            'source_kind' => 'console',
            'source_label' => 'Console',
        ]),
        'created_at' => '2026-04-12 10:00:00',
    ], true);

    $payload = invokeSystemTaskServiceMethod($service, 'buildTaskStatusPayload', [$task]);

    expect($payload['display_title'])->toBe('DocLister')
        ->and($payload['source_kind'])->toBe('console')
        ->and($payload['source_label'])->toBe('Console');
});

test('task creation is denied without module execution permission', function () {
    $catalog = new class extends CatalogService {
        public function getConsoleCatalog()
        {
            return [[
                'id' => 'console-ecodemirror',
                'name' => 'eCodeMirror',
                'composer_name' => 'evolution-cms/ecodemirror',
                'version' => 'main',
                'readme_branch' => 'main',
                'url' => [
                    'fieldValue' => [
                        ['file' => 'main'],
                    ],
                ],
            ]];
        }
    };

    $service = new SystemTaskService($catalog);
    $response = $service->createTaskFromStoreRequest('console_install', [
        'catalog_item_id' => 'console-ecodemirror',
        'version' => 'main',
    ], [
        'user_id' => 7,
        'permissions' => [
            'exec_module' => false,
            'system_tasks.view' => 0,
            'system_tasks.manage_packages' => 0,
            'system_tasks.site_update' => 0,
        ],
    ], false);

    expect($response['ok'])->toBeFalse()
        ->and($response['error_code'])->toBe('ACL_DENIED');
});

test('console install task creation is denied without system task package permission', function () {
    (new SchedulerHealthService())->recordHeartbeat('tests', 'manual');

    $catalog = new class extends CatalogService {
        public function getConsoleCatalog()
        {
            return [[
                'id' => 'console-ecodemirror',
                'name' => 'eCodeMirror',
                'composer_name' => 'evolution-cms/ecodemirror',
                'version' => 'main',
                'readme_branch' => 'main',
                'url' => [
                    'fieldValue' => [
                        ['file' => 'main'],
                    ],
                ],
            ]];
        }
    };

    $service = new SystemTaskService($catalog);
    $response = $service->createTaskFromStoreRequest('console_install', [
        'catalog_item_id' => 'console-ecodemirror',
        'version' => 'main',
    ], [
        'user_id' => 7,
        'permissions' => [
            'exec_module' => true,
            'system_tasks.view' => 0,
            'system_tasks.manage_packages' => 0,
            'system_tasks.site_update' => 0,
        ],
    ], false);

    expect($response['ok'])->toBeFalse()
        ->and($response['error_code'])->toBe('ACL_DENIED');
});

test('console uninstall task creation requires system task package permission', function () {
    (new SchedulerHealthService())->recordHeartbeat('tests', 'manual');

    $catalog = new class extends CatalogService {
        public function getConsoleCatalog()
        {
            return [[
                'id' => 'console-esettings',
                'name' => 'sSettings',
                'composer_name' => 'evolution-cms/esettings',
                'version' => 'main',
                'current_version' => 'main',
                'readme_branch' => 'main',
                'url' => [
                    'fieldValue' => [
                        ['file' => 'main'],
                    ],
                ],
            ]];
        }
    };

    $service = new SystemTaskService($catalog);
    $response = $service->createTaskFromStoreRequest('console_uninstall', [
        'catalog_item_id' => 'console-esettings',
        'version' => 'main',
    ], [
        'user_id' => 7,
        'permissions' => [
            'exec_module' => true,
            'system_tasks.view' => 0,
            'system_tasks.manage_packages' => 0,
            'system_tasks.site_update' => 0,
        ],
    ], false);

    expect($response['ok'])->toBeFalse()
        ->and($response['error_code'])->toBe('ACL_DENIED');
});

test('console uninstall task creation persists composer remove snapshot', function () {
    (new SchedulerHealthService())->recordHeartbeat('tests', 'manual');

    $catalog = new class extends CatalogService {
        public function getConsoleCatalog()
        {
            return [[
                'id' => 'console-esettings',
                'name' => 'sSettings',
                'composer_name' => 'evolution-cms/esettings',
                'version' => 'main',
                'current_version' => 'main',
                'readme_branch' => 'main',
                'source_url' => 'https://github.com/evolution-cms/esettings',
                'url' => [
                    'fieldValue' => [
                        ['file' => 'main'],
                    ],
                ],
            ]];
        }
    };

    $service = new SystemTaskService($catalog);
    $response = $service->createTaskFromStoreRequest('console_uninstall', [
        'catalog_item_id' => 'console-esettings',
        'version' => 'main',
    ], [
        'user_id' => 7,
        'permissions' => [
            'exec_module' => true,
            'system_tasks.view' => 1,
            'system_tasks.manage_packages' => 1,
            'system_tasks.site_update' => 0,
        ],
    ], false);

    expect($response['ok'])->toBeTrue()
        ->and($response['task']['type'])->toBe('console_uninstall')
        ->and($response['task']['target'])->toBe('evolution-cms/esettings');

    $task = SystemCliTask::query()->find($response['task']['id']);
    expect($task)->not->toBeNull()
        ->and($task->payload_json['task_type'])->toBe('console_uninstall')
        ->and($task->payload_json['composer_name'])->toBe('evolution-cms/esettings')
        ->and($task->payload_json['capabilities'])->toBe([
            'composer_remove_only' => true,
            'artifact_cleanup' => false,
        ]);
});

test('task creation is blocked when scheduler health is unhealthy', function () {
    $catalog = new class extends CatalogService {
        public function getConsoleCatalog()
        {
            return [[
                'id' => 'console-ecodemirror',
                'name' => 'eCodeMirror',
                'composer_name' => 'evolution-cms/ecodemirror',
                'version' => 'main',
                'readme_branch' => 'main',
                'url' => [
                    'fieldValue' => [
                        ['file' => 'main'],
                    ],
                ],
            ]];
        }
    };

    $service = new SystemTaskService($catalog);
    $response = $service->createTaskFromStoreRequest('console_install', [
        'catalog_item_id' => 'console-ecodemirror',
        'version' => 'main',
    ], [
        'user_id' => 7,
        'permissions' => [
            'exec_module' => true,
            'system_tasks.view' => 1,
            'system_tasks.manage_packages' => 1,
            'system_tasks.site_update' => 0,
        ],
    ], false);

    expect($response['ok'])->toBeFalse()
        ->and($response['error_code'])->toBe('SCHEDULER_UNHEALTHY');
});

test('task creation is blocked while another mutating task is already active', function () {
    (new SchedulerHealthService())->recordHeartbeat('tests', 'manual');

    SystemCliTask::query()->create([
        'uuid' => 'active-task',
        'type' => 'console_install',
        'target' => 'evolution-cms/ecodemirror',
        'requested_version' => 'main',
        'status' => 'queued',
        'step' => 'queued',
        'progress' => 0,
        'message' => 'Queued',
        'payload_json' => [],
        'result_json' => [],
        'created_by' => 7,
        'locked_by' => '',
        'attempt_count' => 0,
        'worker_host' => '',
        'worker_pid' => null,
        'error_code' => '',
        'catalog_snapshot_hash' => '',
        'requested_by_snapshot' => ['user_id' => 7],
        'created_at' => Carbon::now(),
        'updated_at' => Carbon::now(),
    ]);

    $catalog = new class extends CatalogService {
        public function getConsoleCatalog()
        {
            return [[
                'id' => 'console-ecodemirror',
                'name' => 'eCodeMirror',
                'composer_name' => 'evolution-cms/ecodemirror',
                'version' => 'main',
                'readme_branch' => 'main',
                'url' => [
                    'fieldValue' => [
                        ['file' => 'main'],
                    ],
                ],
            ]];
        }
    };

    $service = new SystemTaskService($catalog);
    $response = $service->createTaskFromStoreRequest('console_install', [
        'catalog_item_id' => 'console-ecodemirror',
        'version' => 'main',
    ], [
        'user_id' => 7,
        'permissions' => [
            'exec_module' => true,
            'system_tasks.view' => 1,
            'system_tasks.manage_packages' => 1,
            'system_tasks.site_update' => 0,
        ],
    ], false);

    expect($response['ok'])->toBeFalse()
        ->and($response['error_code'])->toBe('GLOBAL_LOCK_ACTIVE')
        ->and($response['active_task']['status'])->toBe('queued');
});

test('console install task creation returns warnings when worker health is not fully healthy', function () {
    (new SchedulerHealthService())->recordHeartbeat('tests', 'manual');

    $catalog = new class extends CatalogService {
        public function getConsoleCatalog()
        {
            return [[
                'id' => 'console-ecodemirror',
                'name' => 'eCodeMirror',
                'composer_name' => 'evolution-cms/ecodemirror',
                'version' => 'main',
                'readme_branch' => 'main',
                'url' => [
                    'fieldValue' => [
                        ['file' => 'main'],
                    ],
                ],
            ]];
        }
    };

    $service = new SystemTaskService($catalog);
    $response = $service->createTaskFromStoreRequest('console_install', [
        'catalog_item_id' => 'console-ecodemirror',
        'version' => 'main',
    ], [
        'user_id' => 7,
        'permissions' => [
            'exec_module' => true,
            'system_tasks.view' => 1,
            'system_tasks.manage_packages' => 1,
            'system_tasks.site_update' => 0,
        ],
        'session_hash' => 'owner-session',
    ], false);

    expect($response['ok'])->toBeTrue()
        ->and($response['warnings'])->toHaveCount(1)
        ->and($response['warnings'][0]['code'])->toBe('WORKER_STATUS_WARNING')
        ->and($response['task']['status'])->toBe('queued')
        ->and($response['task']['progress'])->toBe(10)
        ->and($response['task']['logs'])->toHaveCount(1)
        ->and($response['task']['logs'][0]['step'])->toBe('queued');
});

test('site update task creation requires dedicated site update permission', function () {
    (new SchedulerHealthService())->recordHeartbeat('tests', 'manual');

    $service = new SystemTaskService();
    $response = $service->createTaskFromStoreRequest('site_update', [
        'target_ref' => '3.5.x',
    ], [
        'user_id' => 7,
        'permissions' => [
            'exec_module' => true,
            'system_tasks.view' => 1,
            'system_tasks.manage_packages' => 0,
            'system_tasks.site_update' => 0,
        ],
        'session_hash' => 'owner-session',
    ], true);

    expect($response['ok'])->toBeFalse()
        ->and($response['error_code'])->toBe('ACL_DENIED');
});

test('site update task creation remains limited to super administrators', function () {
    (new SchedulerHealthService())->recordHeartbeat('tests', 'manual');

    $service = new SystemTaskService();
    $response = $service->createTaskFromStoreRequest('site_update', [
        'target_ref' => '3.5.x',
    ], [
        'user_id' => 7,
        'permissions' => [
            'exec_module' => true,
            'system_tasks.view' => 1,
            'system_tasks.manage_packages' => 0,
            'system_tasks.site_update' => 1,
        ],
        'session_hash' => 'owner-session',
    ], false);

    expect($response['ok'])->toBeFalse()
        ->and($response['error_code'])->toBe('ACL_DENIED');
});

test('site update task creation is blocked when worker health is unhealthy', function () {
    (new SchedulerHealthService())->recordHeartbeat('tests', 'manual');

    $service = new SystemTaskService();
    $response = $service->createTaskFromStoreRequest('site_update', [
        'target_ref' => '3.5.x',
    ], [
        'user_id' => 7,
        'permissions' => [
            'exec_module' => true,
            'system_tasks.view' => 1,
            'system_tasks.manage_packages' => 0,
            'system_tasks.site_update' => 1,
        ],
        'session_hash' => 'owner-session',
    ], true);

    expect($response['ok'])->toBeFalse()
        ->and($response['error_code'])->toBe('SITE_UPDATE_BLOCKED');
});

test('site update task snapshot keeps custom update repository', function () {
    $service = new SystemTaskService();
    $response = $service->createSiteUpdateTask('middleDuck/evo-updater-manager-flow', [
        'user_id' => 1,
    ], true, 'middleDuckAi/evolution');
    $task = SystemCliTask::query()->latest('id')->first();

    expect($response['ok'])->toBeTrue()
        ->and($response['task']['requested_version'])->toBe('middleDuck/evo-updater-manager-flow')
        ->and($task->payload_json['target_ref'])->toBe('middleDuck/evo-updater-manager-flow')
        ->and($task->payload_json['update_repository'])->toBe('middleDuckAi/evolution');
});

test('site update task snapshot keeps database backup choice', function () {
    $service = new SystemTaskService();
    $response = $service->createSiteUpdateTask('3.5.x', [
        'user_id' => 1,
    ], true, '', false);
    $task = SystemCliTask::query()->latest('id')->first();

    expect($response['ok'])->toBeTrue()
        ->and($task->payload_json['backup_database'])->toBeFalse()
        ->and($task->payload_json['capabilities']['database_backup'])->toBeFalse();
});

test('site update task rejects invalid custom update repository', function () {
    $service = new SystemTaskService();
    $response = $service->createSiteUpdateTask('3.5.x', [
        'user_id' => 1,
    ], true, 'https://github.com/middleDuckAi/evolution');

    expect($response['ok'])->toBeFalse()
        ->and($response['error_code'])->toBe('SNAPSHOT_INVALID');
});

test('task status payload denies access to another manager user', function () {
    $service = new SystemTaskService();
    $task = SystemCliTask::query()->create([
        'uuid' => 'owned-task',
        'type' => 'console_install',
        'target' => 'evolution-cms/ecodemirror',
        'requested_version' => 'main',
        'status' => 'queued',
        'step' => 'queued',
        'progress' => 0,
        'message' => 'Queued',
        'payload_json' => [],
        'result_json' => [],
        'created_by' => 7,
        'locked_by' => '',
        'attempt_count' => 0,
        'worker_host' => '',
        'worker_pid' => null,
        'error_code' => '',
        'catalog_snapshot_hash' => '',
        'requested_by_snapshot' => ['user_id' => 7, 'session_hash' => 'owner-session'],
        'created_at' => Carbon::now(),
        'updated_at' => Carbon::now(),
    ]);

    $response = $service->getTaskStatusPayload((int) $task->id, '', [
        'user_id' => 99,
        'permissions' => [
            'exec_module' => true,
            'system_tasks.view' => 1,
            'system_tasks.manage_packages' => 0,
            'system_tasks.site_update' => 0,
        ],
        'session_hash' => 'another-session',
    ], false);

    expect($response['ok'])->toBeFalse()
        ->and($response['error_code'])->toBe('ACL_DENIED');
});

test('task status payload allows owner session with system task view permission', function () {
    $service = new SystemTaskService();
    $task = SystemCliTask::query()->create([
        'uuid' => 'owned-task-view',
        'type' => 'console_install',
        'target' => 'evolution-cms/ecodemirror',
        'requested_version' => 'main',
        'status' => 'queued',
        'step' => 'queued',
        'progress' => 0,
        'message' => 'Queued',
        'payload_json' => [],
        'result_json' => [],
        'created_by' => 7,
        'locked_by' => '',
        'attempt_count' => 0,
        'worker_host' => '',
        'worker_pid' => null,
        'error_code' => '',
        'catalog_snapshot_hash' => '',
        'requested_by_snapshot' => ['user_id' => 7, 'session_hash' => 'owner-session'],
        'created_at' => Carbon::now(),
        'updated_at' => Carbon::now(),
    ]);

    $response = $service->getTaskStatusPayload((int) $task->id, '', [
        'user_id' => 7,
        'permissions' => [
            'exec_module' => true,
            'system_tasks.view' => 1,
            'system_tasks.manage_packages' => 0,
            'system_tasks.site_update' => 0,
        ],
        'session_hash' => 'owner-session',
    ], false);

    expect($response['ok'])->toBeTrue()
        ->and($response['task']['uuid'])->toBe('owned-task-view')
        ->and($response['task']['status'])->toBe('queued');
});

test('task status payload requires system task view permission even for owner session', function () {
    $service = new SystemTaskService();
    $task = SystemCliTask::query()->create([
        'uuid' => 'owned-task-no-view',
        'type' => 'console_install',
        'target' => 'evolution-cms/ecodemirror',
        'requested_version' => 'main',
        'status' => 'queued',
        'step' => 'queued',
        'progress' => 0,
        'message' => 'Queued',
        'payload_json' => [],
        'result_json' => [],
        'created_by' => 7,
        'locked_by' => '',
        'attempt_count' => 0,
        'worker_host' => '',
        'worker_pid' => null,
        'error_code' => '',
        'catalog_snapshot_hash' => '',
        'requested_by_snapshot' => ['user_id' => 7, 'session_hash' => 'owner-session'],
        'created_at' => Carbon::now(),
        'updated_at' => Carbon::now(),
    ]);

    $response = $service->getTaskStatusPayload((int) $task->id, '', [
        'user_id' => 7,
        'permissions' => [
            'exec_module' => true,
            'system_tasks.view' => 0,
            'system_tasks.manage_packages' => 0,
            'system_tasks.site_update' => 0,
        ],
        'session_hash' => 'owner-session',
    ], false);

    expect($response['ok'])->toBeFalse()
        ->and($response['error_code'])->toBe('ACL_DENIED');
});

test('task worker executes registered extension task handlers', function () {
    $handler = new class implements SystemTaskHandlerInterface {
        public function execute(SystemCliTask $task, ?callable $report = null)
        {
            if ($report !== null) {
                $report('extension_step', 40, 'Extension task is running.', 'info', [
                    'target' => (string) $task->target,
                ]);
            }

            return [
                'message' => 'Extension task completed.',
                'result' => [
                    'handled_by' => 'extension',
                    'target' => (string) $task->target,
                ],
            ];
        }
    };

    SystemTaskRegistry::register('custom.worker_test', $handler, [
        'label' => 'Custom worker test',
    ]);

    $task = SystemCliTask::query()->create([
        'uuid' => 'custom-worker-task',
        'type' => 'custom.worker_test',
        'target' => 'custom-target',
        'requested_version' => '',
        'status' => 'queued',
        'step' => 'queued',
        'progress' => 0,
        'message' => 'Queued',
        'payload_json' => ['display_title' => 'Custom worker task'],
        'result_json' => [],
        'created_by' => 7,
        'locked_by' => '',
        'attempt_count' => 0,
        'worker_host' => '',
        'worker_pid' => null,
        'error_code' => '',
        'catalog_snapshot_hash' => '',
        'requested_by_snapshot' => ['user_id' => 7],
        'created_at' => Carbon::now(),
        'updated_at' => Carbon::now(),
    ]);

    $command = new TaskWorkerCommand();
    $command->setLaravel(new SystemTaskWorkerTestContainer());

    $tester = new CommandTester($command);
    $exitCode = $tester->execute(['--once' => true]);

    $task->refresh();

    expect($exitCode)->toBe(0)
        ->and($task->status)->toBe('succeeded')
        ->and($task->progress)->toBe(100)
        ->and($task->message)->toBe('Extension task completed.')
        ->and($task->result_json)->toBe([
            'handled_by' => 'extension',
            'target' => 'custom-target',
        ])
        ->and($tester->getDisplay())->toContain('[system:task-worker] custom.worker_test task completed');
});

test('artifact install task pins the uploaded package and version', function () {
    (new SchedulerHealthService())->recordHeartbeat('tests', 'manual');

    $service = new SystemTaskService();
    $response = $service->createArtifactInstallTask('seiger/sgallery', '1.5.2', 'sgallery-1.5.2.zip', [
        'user_id' => 7,
        'permissions' => [
            'exec_module' => true,
            'system_tasks.view' => 1,
            'system_tasks.manage_packages' => 1,
        ],
    ], false);

    expect($response['ok'])->toBeTrue()
        ->and($response['task']['type'])->toBe('console_install')
        ->and($response['task']['target'])->toBe('seiger/sgallery')
        ->and($response['task']['source_kind'])->toBe('artifact')
        ->and($response['task']['source_label'])->toBe('sgallery-1.5.2.zip');

    $task = SystemCliTask::query()->find($response['task']['id']);
    expect($task->payload_json['composer_name'])->toBe('seiger/sgallery')
        ->and($task->payload_json['composer_version'])->toBe('1.5.2')
        ->and($task->payload_json['resolved_version'])->toBe('1.5.2')
        ->and($task->payload_json['catalog_source'])->toBe('upload');
});

test('artifact install task passes the same preflight as a catalog install', function () {
    (new SchedulerHealthService())->recordHeartbeat('tests', 'manual');

    $service = new SystemTaskService();
    $response = $service->createArtifactInstallTask('seiger/sgallery', '1.5.2', 'sgallery-1.5.2.zip', [
        'user_id' => 7,
        'permissions' => [
            'exec_module' => true,
            'system_tasks.manage_packages' => 0,
        ],
    ], false);

    expect($response['ok'])->toBeFalse()
        ->and($response['error_code'])->toBe('ACL_DENIED')
        ->and(SystemCliTask::query()->count())->toBe(0);
});

function seedSiteUpdateTask(array $overrides = []): SystemCliTask
{
    return SystemCliTask::query()->create(array_merge([
        'uuid' => (string) \Illuminate\Support\Str::uuid(),
        'type' => 'site_update',
        'target' => 'core',
        'requested_version' => '3.5.x',
        'status' => 'running',
        'step' => 'site_update',
        'progress' => 40,
        'message' => 'Running Evolution CMS update to 3.5.x.',
        'payload_json' => [],
        'result_json' => [],
        'created_by' => 1,
        'locked_by' => 'worker',
        'attempt_count' => 1,
        'lease_expires_at' => Carbon::now()->addMinutes(10),
        'worker_host' => '',
        'worker_pid' => null,
        'error_code' => '',
        'catalog_snapshot_hash' => '',
        'requested_by_snapshot' => ['user_id' => 1],
        'created_at' => Carbon::now(),
        'updated_at' => Carbon::now(),
    ], $overrides));
}

test('the running site update is found again for a page reloaded during the update', function () {
    seedSiteUpdateTask(['status' => 'succeeded', 'step' => 'completed', 'lease_expires_at' => null]);
    seedSiteUpdateTask(['type' => 'console_install', 'target' => 'vendor/package']);
    $running = seedSiteUpdateTask();
    (new SystemTaskService())->appendLog($running, 'info', 'site_update', 'Start unpacking Evolution CMS');

    $payload = (new SystemTaskService())->getActiveTaskPayload('site_update', ['user_id' => 1], true);

    expect($payload['id'])->toBe((int) $running->id)
        ->and($payload['status'])->toBe('running')
        ->and(array_column($payload['logs'], 'message'))->toContain('Start unpacking Evolution CMS');
});

test('a queued site update counts as active, a finished or abandoned one does not', function () {
    $service = new SystemTaskService();

    seedSiteUpdateTask(['status' => 'failed', 'lease_expires_at' => null]);
    // the worker died: its lease ran out, so nothing follows that task any more
    seedSiteUpdateTask(['lease_expires_at' => Carbon::now()->subMinute()]);
    expect($service->getActiveTaskPayload('site_update', ['user_id' => 1], true))->toBeNull();

    $queued = seedSiteUpdateTask(['status' => 'queued', 'step' => 'queued', 'lease_expires_at' => null]);
    expect($service->getActiveTaskPayload('site_update', ['user_id' => 1], true)['id'])->toBe((int) $queued->id);
});

test('another manager does not get a site update task it may not see', function () {
    seedSiteUpdateTask(['created_by' => 1]);
    $service = new SystemTaskService();

    expect($service->getActiveTaskPayload('site_update', [
        'user_id' => 2,
        'permissions' => ['exec_module' => 1, 'system_tasks.view' => 1],
    ], false))->toBeNull()
        ->and($service->getActiveTaskPayload('site_update', [
            'user_id' => 1,
            'permissions' => ['exec_module' => 1, 'system_tasks.view' => 1],
        ], false))->not->toBeNull();
});

test('a heartbeat renews the task lease and message but adds no log line', function () {
    $task = seedSiteUpdateTask(['lease_expires_at' => Carbon::now()->addSeconds(5)]);
    $service = new SystemTaskService();

    $task = $service->updateTaskProgress($task, 'running', 62, 'site_update', 'Install Composer dependencies (0:15)', null);

    expect($task->message)->toBe('Install Composer dependencies (0:15)')
        ->and($task->lease_expires_at->greaterThan(Carbon::now()->addSeconds(SystemTaskService::DEFAULT_LEASE_SECONDS - 5)))->toBeTrue()
        ->and(\EvolutionCMS\Models\SystemCliTaskLog::query()->where('task_id', $task->id)->count())->toBe(0)
        ->and($service->getActiveTaskPayload('site_update', ['user_id' => 1], true)['server_time'])->toBeString();
});

test('task worker passes a heartbeat of a handler on without a log line', function () {
    $handler = new class implements SystemTaskHandlerInterface {
        public function execute(SystemCliTask $task, ?callable $report = null)
        {
            $report('site_update', 62, 'Install Composer dependencies', 'info');
            $report('site_update', 62, 'Install Composer dependencies (0:15)', null);

            return ['message' => 'Done.', 'result' => []];
        }
    };
    SystemTaskRegistry::register('custom.worker_test', $handler, ['label' => 'Custom worker test']);
    seedSiteUpdateTask(['type' => 'custom.worker_test', 'status' => 'queued', 'lease_expires_at' => null]);

    $command = new TaskWorkerCommand();
    $command->setLaravel(new SystemTaskWorkerTestContainer());
    (new CommandTester($command))->execute(['--once' => true]);

    $messages = \EvolutionCMS\Models\SystemCliTaskLog::query()->orderBy('seq')->pluck('message')->all();

    expect($messages)->toContain('Install Composer dependencies')
        ->and($messages)->not->toContain('Install Composer dependencies (0:15)')
        ->and($messages)->not->toContain('');
});

test('task progress keeps the message within its column and the whole text in the log', function () {
    $task = seedSiteUpdateTask();
    $long = str_repeat('x', 300);

    $task = (new SystemTaskService())->updateTaskProgress($task, 'running', 50, 'site_update', $long, 'info');

    expect(mb_strlen($task->message))->toBe(SystemTaskService::MESSAGE_LENGTH)
        ->and(\EvolutionCMS\Models\SystemCliTaskLog::query()->where('task_id', $task->id)->value('message'))->toBe($long);
});

test('a failed task keeps its message within the column and the whole text in the log', function () {
    $task = seedSiteUpdateTask();
    $long = str_repeat('y', 400);

    $task = (new SystemTaskService())->markTaskFailed($task, 'TASK_EXECUTION_FAILED', $long);

    expect(mb_strlen($task->message))->toBe(SystemTaskService::MESSAGE_LENGTH)
        ->and(\EvolutionCMS\Models\SystemCliTaskLog::query()->where('task_id', $task->id)->where('step', 'failed')->value('message'))->toBe($long);
});

/**
 * Run one queued worker task with this redactor registered, capturing what reaches the Manager
 * event log, the Laravel log and the console.
 *
 * @return array{task: SystemCliTask, exit: int, stored: string, events: array, log: string, display: string}
 */
function runRedactedWorkerTask(SystemTaskHandlerInterface $handler, callable $redactor): array
{
    SystemTaskRegistry::register('custom.worker_test', $handler, ['label' => 'Custom worker test']);
    $task = seedSiteUpdateTask(['type' => 'custom.worker_test', 'status' => 'queued', 'step' => 'queued', 'locked_by' => '', 'lease_expires_at' => null]);

    $events = new class extends \EvolutionCMS\Core {
        public array $messages = [];

        public function __construct()
        {
        }

        public function logEvent($evtid, $type, $msg, $source = 'Parser')
        {
            $this->messages[] = $msg;
        }
    };
    $laravelLog = new class {
        public array $records = [];

        public function __call($method, $arguments)
        {
            $this->records[] = $arguments;
        }
    };
    // evo() reads these; the failure path reaches the event log through it
    foreach (['EVO_CLASS' => \EvolutionCMS\Core::class, 'IN_MANAGER_MODE' => false, 'IN_INSTALL_MODE' => false, 'EVO_API_MODE' => true] as $constant => $value) {
        defined($constant) || define($constant, $value);
    }
    $previousEvo = $GLOBALS['evo'] ?? null;
    $GLOBALS['evo'] = $events;
    \Illuminate\Support\Facades\Log::swap($laravelLog);
    SystemTaskService::addDiagnosticsRedactor($redactor);
    $command = new TaskWorkerCommand();
    $command->setLaravel(new SystemTaskWorkerTestContainer());
    $tester = new CommandTester($command);
    try {
        $exit = $tester->execute(['--once' => true]);
    } finally {
        $GLOBALS['evo'] = $previousEvo;
        \Illuminate\Support\Facades\Log::clearResolvedInstance('log');
        (new ReflectionProperty(SystemTaskService::class, 'diagnosticsRedactors'))->setValue(null, []);
    }

    $stored = json_encode([
        \Illuminate\Database\Capsule\Manager::table('system_cli_tasks')->where('id', $task->id)->first(),
        \Illuminate\Database\Capsule\Manager::table('system_cli_task_logs')->where('task_id', $task->id)->get(),
    ], JSON_UNESCAPED_SLASHES);

    return [
        'task' => $task->refresh(),
        'exit' => $exit,
        'stored' => $stored,
        'events' => $events->messages,
        'log' => json_encode($laravelLog->records, JSON_UNESCAPED_SLASHES),
        'display' => $tester->getDisplay(),
    ];
}

/** A task that reports the secret while running, then fails or succeeds with it in the message and result. */
function secretReportingHandler(string $secret, string $prefix, bool $fail): SystemTaskHandlerInterface
{
    return new class($secret, $prefix, $fail) implements SystemTaskHandlerInterface {
        public function __construct(private string $secret, private string $prefix, private bool $fail)
        {
        }

        public function execute(SystemCliTask $task, ?callable $report = null)
        {
            $report('install_require', 40, $this->prefix . $this->secret, 'info', ['env' => ['TOKEN' => $this->secret]]);
            $result = ['output' => ['stderr' => 'auth ' . $this->secret], $this->secret => 'as a key'];

            if ($this->fail) {
                throw new \EvolutionCMS\Services\SystemTasks\TaskFailedException('INSTALL_FAILED', $this->prefix . $this->secret . ' rejected', $result);
            }

            return ['message' => 'Installed with ' . $this->secret, 'result' => $result];
        }
    };
}

test('a registered redactor masks a secret in the task record, its log, the event log and the worker log', function () {
    // dummy value; placed so that the message column cut falls inside it
    $secret = 'dummy-credential-0123456789abcdef';
    $prefix = str_repeat('p', SystemTaskService::MESSAGE_LENGTH - 10);

    $run = runRedactedWorkerTask(
        secretReportingHandler($secret, $prefix, true),
        fn(string $text): string => str_replace($secret, '[redacted]', $text)
    );

    expect($run['task']->status)->toBe('failed')
        ->and($run['task']->message)->toBe(mb_substr($prefix . '[redacted] rejected', 0, SystemTaskService::MESSAGE_LENGTH))
        ->and($run['task']->result_json['output']['stderr'])->toBe('auth [redacted]')
        ->and($run['stored'])->toContain('[redacted]')
        ->and($run['events'])->toHaveCount(1)
        ->and($run['events'][0])->toContain('auth [redacted]')
        ->and($run['log'])->not->toBe('[]')
        ->and($run['display'])->toContain('[redacted] rejected');
    // no prefix of the secret long enough to identify it survives anywhere
    foreach ([$run['stored'], $run['events'][0], $run['log'], $run['display']] as $written) {
        expect($written)->not->toContain(substr($secret, 0, 8));
    }
});

test('a failing redactor withholds the diagnostics and the task still records its outcome', function (bool $fail, callable $redactor) {
    $secret = 'dummy-credential-0123456789abcdef';
    $prefix = str_repeat('p', SystemTaskService::MESSAGE_LENGTH - 10);

    $run = runRedactedWorkerTask(secretReportingHandler($secret, $prefix, $fail), $redactor);
    $task = $run['task'];
    $placeholder = SystemTaskService::DIAGNOSTICS_REDACTION_FAILED;

    // the outcome is the task's own, and the worker let go of it
    expect($task->status)->toBe($fail ? 'failed' : 'succeeded')
        ->and($task->error_code)->toBe($fail ? 'INSTALL_FAILED' : '')
        ->and($task->progress)->toBe($fail ? 40 : 100)
        ->and($task->locked_by)->toBe('')
        ->and($task->lease_expires_at)->toBeNull()
        ->and($task->finished_at)->not->toBeNull()
        ->and($run['exit'])->toBe($fail ? 1 : 0)
        ->and($task->message)->toBe($placeholder);
    // keys are withheld too, so entries whose keys could not be masked share one key
    $withheld = static function (array $value) use (&$withheld, $placeholder): bool {
        foreach ($value as $key => $entry) {
            if ((is_string($key) && $key !== $placeholder) || (is_array($entry) ? !$withheld($entry) : $entry !== $placeholder)) {
                return false;
            }
        }

        return true;
    };
    expect($task->result_json)->not->toBe([])
        ->and($withheld($task->result_json))->toBeTrue();

    $messages = \EvolutionCMS\Models\SystemCliTaskLog::query()->where('task_id', $task->id)->orderBy('seq')->pluck('message')->all();
    expect($messages)->toContain($placeholder);

    if ($fail) {
        expect($run['events'])->toHaveCount(1)
            ->and($run['events'][0])->toContain('Message: ' . $placeholder)
            // what identifies the task is not a diagnostic and stays
            ->and($run['events'][0])->toContain('Task ID: ' . $task->id)
            ->and($run['events'][0])->toContain('Error code: INSTALL_FAILED')
            ->and($run['log'])->toContain($placeholder)
            ->and($run['display'])->toContain($placeholder);
    } else {
        expect($run['events'])->toBe([]);
    }

    foreach ([$run['stored'], implode("\n", $run['events']), $run['log'], $run['display']] as $written) {
        expect($written)->not->toContain(substr($secret, 0, 8));
    }
})->with([
    'failed task, redactor throws' => [true, fn(string $text): string => throw new \RuntimeException('cannot mask ' . $text)],
    'failed task, redactor returns no string' => [true, fn(string $text) => null],
    'succeeded task, redactor throws' => [false, fn(string $text): string => throw new \RuntimeException('cannot mask ' . $text)],
]);

test('a worker task that Composer refuses for a vulnerable PHP fails as PHP_VULNERABLE with the versions', function () {
    $handler = new class implements SystemTaskHandlerInterface {
        use \EvolutionCMS\Services\SystemTasks\ReportsProcessFailure;

        public function execute(SystemCliTask $task, ?callable $report = null)
        {
            $output = "Your requirements could not be resolved to an installable set of packages.\n\n  Problem 1\n"
                . "    - php is present at version 8.4.27 and cannot be modified by Composer\n"
                . "    - roave/security-advisories is locked to version dev-master and an update of this package was not requested.\n"
                . "    - roave/security-advisories dev-master conflicts with php <8.2.36|>=8.3,<8.3.37|>=8.4,<8.4.28|>=8.5,<8.5.13.\n";

            throw $this->processFailureException('package:installrequire failed with exit code 2.', $output, 'Nothing to install');
        }
    };
    SystemTaskRegistry::register('custom.worker_test', $handler, ['label' => 'Custom worker test']);
    $task = seedSiteUpdateTask(['type' => 'custom.worker_test', 'status' => 'queued', 'step' => 'queued', 'locked_by' => '', 'lease_expires_at' => null]);

    // the failure branch writes to the Laravel log, which this container lacks
    \Illuminate\Support\Facades\Log::swap(new class {
        public function __call($method, $arguments)
        {
        }
    });
    $command = new TaskWorkerCommand();
    $command->setLaravel(new SystemTaskWorkerTestContainer());
    try {
        (new CommandTester($command))->execute(['--once' => true]);
    } finally {
        \Illuminate\Support\Facades\Log::clearResolvedInstance('log');
    }
    $task->refresh();

    $log =(string) \EvolutionCMS\Models\SystemCliTaskLog::query()->where('task_id', $task->id)->where('step', 'failed')->value('message');
    $payload = invokeSystemTaskServiceMethod(new SystemTaskService(), 'buildTaskStatusPayload', [$task]);

    expect($task->status)->toBe('failed')
        ->and($task->error_code)->toBe('PHP_VULNERABLE')
        ->and($task->result_json['php_version'])->toBe('8.4.27')
        ->and($task->result_json['php_fixed_version'])->toBe('8.4.28')
        ->and(mb_strlen($task->message))->toBeLessThanOrEqual(SystemTaskService::MESSAGE_LENGTH)
        // the log keeps the notice and the technical reason
        ->and($log)->toContain('effective PHP version (8.4.27)')
        ->and($log)->toContain('package:installrequire failed with exit code 2.')
        // the manager shows the whole notice, not the cut column
        ->and($payload['error_code'])->toBe('PHP_VULNERABLE')
        ->and($payload['message'])->toBe(\EvolutionCMS\Support\VulnerablePhp::message(['version' => '8.4.27', 'fixed' => '8.4.28']))
        ->and($payload['message'])->toContain('8.4.28 or newer');
});

test('a failed child process that is not the roave refusal stays a plain task failure', function () {
    $handler = new class {
        use \EvolutionCMS\Services\SystemTasks\ReportsProcessFailure;

        public function fail(string $output): \RuntimeException
        {
            return $this->processFailureException('migrate failed with exit code 1.', $output, 'SQLSTATE[HY000]');
        }
    };

    $exception = $handler->fail("SQLSTATE[HY000]: General error\n");

    expect($exception)->not->toBeInstanceOf(\EvolutionCMS\Services\SystemTasks\TaskFailedException::class)
        ->and($exception->getMessage())->toBe('migrate failed with exit code 1. SQLSTATE[HY000]');
});

function seedRefusedInstallTask(array $overrides = []): SystemCliTask
{
    return seedSiteUpdateTask(array_merge([
        'type' => 'console_install',
        'target' => 'evolution-cms/eoauth2server',
        'requested_version' => '0.2.1',
        'status' => 'failed',
        'step' => 'failed',
        'locked_by' => '',
        'lease_expires_at' => null,
        'created_by' => 7,
        'error_code' => 'COMPOSER_CONSENT_REQUIRED',
        'payload_json' => [
            'composer_name' => 'evolution-cms/eoauth2server',
            'resolved_version' => '0.2.1',
            'composer_version' => '0.2.1',
            'display_title' => 'eOAuth2Server',
            'source_kind' => 'console',
        ],
        'result_json' => ['remedy' => [
            'replace' => ['evolution-cms/eopenauthserver'],
            'all_dependencies' => true,
            'changes' => [['name' => 'evolution-cms/eopenauthserver', 'op' => 'remove', 'from' => '0.1.0', 'to' => '']],
        ]],
    ], $overrides));
}

function requestInstallRetry(SystemCliTask $task, array $request = [], int $userId = 7, bool $mayManage = true): array
{
    (new SchedulerHealthService())->recordHeartbeat('tests', 'manual');

    return (new SystemTaskService())->createTaskFromStoreRequest('console_install', ['retry_task_id' => (string) $task->id] + $request, [
        'user_id' => $userId,
        'permissions' => ['exec_module' => true, 'system_tasks.view' => true, 'system_tasks.manage_packages' => $mayManage],
    ], false);
}

test('a refused install offers its remedy and is queued again with it', function () {
    $failed = seedRefusedInstallTask();
    $payload = invokeSystemTaskServiceMethod(new SystemTaskService(), 'buildTaskStatusPayload', [$failed]);
    expect($payload['can_retry'])->toBeTrue()
        ->and($payload['remedy']['replace'])->toBe(['evolution-cms/eopenauthserver']);

    // what the request claims to allow is ignored
    $response = requestInstallRetry($failed, ['composer_replace' => ['seiger/stask'], 'replace' => ['seiger/stask']]);
    $task = SystemCliTask::query()->orderByDesc('id')->first();

    expect($response['ok'])->toBeTrue()
        ->and($response['task']['can_retry'])->toBeFalse()
        ->and($response['task']['display_title'])->toBe('eOAuth2Server')
        ->and($task->id)->not->toBe($failed->id)
        ->and($task->type)->toBe('console_install')
        ->and($task->status)->toBe('queued')
        ->and($task->payload_json['composer_version'])->toBe('0.2.1')
        ->and($task->payload_json['composer_replace'])->toBe(['evolution-cms/eopenauthserver'])
        ->and($task->payload_json['composer_all_dependencies'])->toBeTrue();
});

test('an install is not queued again without an offer, access or permission', function (array $overrides, int $userId, bool $mayManage, string $error) {
    $failed = seedRefusedInstallTask($overrides);
    $response = requestInstallRetry($failed, [], $userId, $mayManage);

    expect($response['ok'])->toBeFalse()
        ->and($response['error_code'])->toBe($error)
        ->and(SystemCliTask::query()->count())->toBe(1);
})->with([
    'another failure' => [['error_code' => 'TASK_EXECUTION_FAILED'], 7, true, 'TASK_RETRY_NOT_ALLOWED'],
    'another task type' => [['type' => 'console_uninstall'], 7, true, 'TASK_RETRY_NOT_ALLOWED'],
    'a task that did not fail' => [['status' => 'succeeded'], 7, true, 'TASK_RETRY_NOT_ALLOWED'],
    'a masked package name' => [['result_json' => ['remedy' => ['replace' => ['[masked]'], 'all_dependencies' => true]]], 7, true, 'TASK_RETRY_NOT_ALLOWED'],
    'a task of another manager' => [[], 8, true, 'ACL_DENIED'],
    'no permission to manage packages' => [[], 7, false, 'ACL_DENIED'],
]);

function seedRefusedSiteUpdate(array $overrides = []): SystemCliTask
{
    return seedRefusedInstallTask(array_merge([
        'type' => 'site_update',
        'target' => 'core',
        'requested_version' => '3.6.x',
        'payload_json' => ['task_type' => 'site_update', 'target_ref' => '3.6.x', 'update_repository' => 'acme/evolution', 'backup_database' => false],
        'result_json' => ['remedy' => \EvolutionCMS\Support\ComposerRemedy::forSiteUpdate(['brick/math 1.0.0 => 0.20.0'])],
    ], $overrides));
}

function requestSiteUpdateRetry(SystemCliTask $task, bool $isSuperAdmin = true): array
{
    (new SchedulerHealthService())->recordHeartbeat('tests', 'manual');
    // the worker that ran the refused update: its failure must not block the retry
    $worker = new \EvolutionCMS\Services\SystemTasks\WorkerHealthService();
    $worker->markRun();
    $worker->markFailure('COMPOSER_CONSENT_REQUIRED');

    // everything but the task id is ignored
    return (new SystemTaskService())->createTaskFromStoreRequest('site_update', [
        'retry_task_id' => (string) $task->id,
        'target_ref' => '3.5.0',
        'accepted_package_changes' => str_repeat('b', 64),
    ], [
        'user_id' => 7,
        'permissions' => ['exec_module' => true, 'system_tasks.view' => true, 'system_tasks.site_update' => true],
    ], $isSuperAdmin);
}

test('a refused site update offers its changes and is queued again with exactly those', function () {
    $failed = seedRefusedSiteUpdate();
    $payload = invokeSystemTaskServiceMethod(new SystemTaskService(), 'buildTaskStatusPayload', [$failed]);
    expect($payload['can_retry'])->toBeTrue()
        ->and($payload['remedy']['changes'])->toBe(['brick/math 1.0.0 => 0.20.0']);

    $response = requestSiteUpdateRetry($failed);
    $task = SystemCliTask::query()->orderByDesc('id')->first();

    expect($response['ok'])->toBeTrue()
        ->and($response['task']['can_retry'])->toBeFalse()
        ->and($task->id)->not->toBe($failed->id)
        ->and($task->type)->toBe('site_update')
        ->and($task->requested_version)->toBe('3.6.x')
        ->and($task->payload_json['target_ref'])->toBe('3.6.x')
        ->and($task->payload_json['update_repository'])->toBe('acme/evolution')
        ->and($task->payload_json['backup_database'])->toBeFalse()
        ->and($task->payload_json['accepted_package_changes'])->toBe(\EvolutionCMS\Services\CustomComposerPackages::changesKey(['brick/math 1.0.0 => 0.20.0']));
});

test('a site update is not queued again without an offer or by anyone but a super administrator', function (array $overrides, bool $isSuperAdmin, string $error) {
    $response = requestSiteUpdateRetry(seedRefusedSiteUpdate($overrides), $isSuperAdmin);

    expect($response['ok'])->toBeFalse()
        ->and($response['error_code'])->toBe($error)
        ->and(SystemCliTask::query()->count())->toBe(1);
})->with([
    'another failure' => [['error_code' => 'TASK_EXECUTION_FAILED'], true, 'TASK_RETRY_NOT_ALLOWED'],
    'a refused install' => [['type' => 'console_install'], true, 'TASK_RETRY_NOT_ALLOWED'],
    'a damaged key' => [['result_json' => ['remedy' => ['changes' => ['a/b 1 => 2'], 'changes_key' => '[masked]']]], true, 'TASK_RETRY_NOT_ALLOWED'],
    'a masked change' => [['result_json' => ['remedy' => ['changes' => ['[masked] 1.0.0 => 0.20.0']] + \EvolutionCMS\Support\ComposerRemedy::forSiteUpdate(['brick/math 1.0.0 => 0.20.0'])]], true, 'TASK_RETRY_NOT_ALLOWED'],
    'not a super administrator' => [[], false, 'ACL_DENIED'],
]);

test('a refused site update cannot be retried as an install', function () {
    expect(requestInstallRetry(seedRefusedSiteUpdate())['error_code'])->toBe('TASK_RETRY_NOT_ALLOWED');
});
