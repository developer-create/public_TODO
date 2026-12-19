<?php

namespace App\Console\Commands;

use App\Http\Controllers\ProjectChecklistController;
use App\ProjectChecklist;
use App\ProjectTask;
use Illuminate\Console\Command;

class SendProjectUpdateEmail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'project:send-update-email {payload : Base64-encoded JSON payload}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send project update notification email in the background';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $raw = base64_decode((string) $this->argument('payload'), true);
        if ($raw === false) {
            return 1;
        }

        $data = json_decode($raw, true);
        if (! is_array($data) || empty($data['project_id']) || empty($data['template_for'])) {
            return 1;
        }

        $project = ProjectChecklist::find((int) $data['project_id']);
        if (! $project) {
            return 0;
        }

        $task = ! empty($data['task_id']) ? ProjectTask::find((int) $data['task_id']) : null;
        $templateData = is_array($data['template_data'] ?? null) ? $data['template_data'] : [];

        app(ProjectChecklistController::class)->sendProjectUpdateEmailToAssignedUsers(
            $project,
            (string) $data['template_for'],
            $templateData,
            $task
        );

        return 0;
    }
}
