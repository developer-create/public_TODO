<?php

namespace Modules\Essentials\Console;

use App\Business;
use App\Media;
use App\ProjectTask;
use App\Utils\Util;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Essentials\Entities\EssentialsTodoComment;
use Modules\Essentials\Entities\ToDo;

class DuplicateTodosForUser extends Command
{
    protected $signature = 'essentials:duplicate-todos
                            {--source=91 : User id whose todos are copied}
                            {--target=61 : User id to assign on new todos}
                            {--from=2026-04-23 : Filter start (Y-m-d)}
                            {--to=2026-06-03 : Filter end (Y-m-d)}
                            {--filter=updated_at : updated_at|created_at|date|all}
                            {--dry-run : Preview only, no inserts}
                            {--force : Copy even if a matching todo for target already exists}';

    protected $description = 'Duplicate todos for another user (new ids); source user todos stay unchanged';

    public function handle(): int
    {
        $sourceUserId = (int) $this->option('source');
        $targetUserId = (int) $this->option('target');
        $from = $this->option('from').' 00:00:00';
        $to = $this->option('to').' 23:59:59';
        $filter = $this->option('filter');
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');

        if ($sourceUserId === $targetUserId) {
            $this->error('Source and target user must differ.');

            return 1;
        }

        $query = ToDo::query()
            ->select('essentials_to_dos.*')
            ->join('essentials_todos_users as etu', 'etu.todo_id', '=', 'essentials_to_dos.id')
            ->where('etu.user_id', $sourceUserId)
            ->with(['users', 'comments', 'media', 'projectTask']);

        if ($filter !== 'all') {
            $column = in_array($filter, ['updated_at', 'created_at', 'date'], true) ? $filter : 'updated_at';
            $query->whereBetween('essentials_to_dos.'.$column, [$from, $to]);
        }

        $sourceTodos = $query->orderBy('essentials_to_dos.id')->get();

        if ($sourceTodos->isEmpty()) {
            $this->warn("No todos found for user {$sourceUserId} with filter={$filter} between {$from} and {$to}.");
            $this->line('Tip: DB shows user 91 last updated todos on 2026-04-22 — try --from=2026-04-01 or --filter=all');

            return 0;
        }

        $this->info('Candidates: '.$sourceTodos->count().($dryRun ? ' (dry-run)' : ''));

        $util = new Util();
        $created = 0;
        $skipped = 0;
        $map = [];

        foreach ($sourceTodos as $source) {
            if (! $force && $this->duplicateExistsForTarget($source, $targetUserId)) {
                $skipped++;
                $this->line("Skip #{$source->id} — matching copy already exists for user {$targetUserId}");

                continue;
            }

            if ($dryRun) {
                $this->line("Would copy todo #{$source->id} ({$source->task_id}) → user {$targetUserId}");
                $created++;

                continue;
            }

            DB::transaction(function () use ($source, $targetUserId, $util, &$created, &$map) {
                $newTodo = $this->copyTodo($source, $targetUserId, $util);
                $map[$source->id] = $newTodo->id;
                $created++;
                $this->line("Copied #{$source->id} → #{$newTodo->id} (task_id {$newTodo->task_id})");
            });
        }

        $this->newLine();
        $this->info("Done. Created: {$created}, Skipped: {$skipped}");

        if (! $dryRun && ! empty($map)) {
            $path = storage_path('logs/todo_copy_91_to_61_'.date('Y-m-d_His').'.json');
            file_put_contents($path, json_encode($map, JSON_PRETTY_PRINT));
            $this->info("Mapping saved: {$path}");
        }

        return 0;
    }

    protected function duplicateExistsForTarget(ToDo $source, int $targetUserId): bool
    {
        $q = DB::table('essentials_to_dos as etd')
            ->join('essentials_todos_users as etu', 'etu.todo_id', '=', 'etd.id')
            ->where('etu.user_id', $targetUserId)
            ->where('etd.id', '!=', $source->id)
            ->where('etd.business_id', $source->business_id)
            ->where('etd.task', $source->task)
            ->where('etd.status', $source->status);

        if ($source->date === null) {
            $q->whereNull('etd.date');
        } else {
            $q->where('etd.date', $source->date);
        }

        if ($source->end_date === null) {
            $q->whereNull('etd.end_date');
        } else {
            $q->where('etd.end_date', $source->end_date);
        }

        if ($source->description === null) {
            $q->whereNull('etd.description');
        } else {
            $q->where('etd.description', $source->description);
        }

        return $q->exists();
    }

    protected function copyTodo(ToDo $source, int $targetUserId, Util $util): ToDo
    {
        $businessId = (int) $source->business_id;
        $business = Business::find($businessId);
        $settings = [];
        if ($business && ! empty($business->essentials_settings)) {
            $settings = json_decode($business->essentials_settings, true) ?: [];
        }
        $prefix = $settings['essentials_todos_prefix'] ?? '';
        $refCount = $util->setAndGetReferenceCount('essentials_todos', $businessId);
        $taskId = $util->generateReferenceNumber('essentials_todos', $refCount, $businessId, $prefix);

        $attrs = $source->only([
            'business_id',
            'task',
            'date',
            'end_date',
            'description',
            'status',
            'estimated_hours',
            'priority',
            'is_read',
            'created_by',
            'project_checklist_id',
        ]);
        $attrs['task_id'] = $taskId;
        $attrs['user_id'] = $targetUserId;
        $attrs['created_at'] = $source->created_at;
        $attrs['updated_at'] = $source->updated_at;

        $newTodo = ToDo::withoutEvents(function () use ($attrs) {
            return ToDo::create($attrs);
        });

        $newTodo->users()->sync([$targetUserId]);

        foreach ($source->comments as $comment) {
            EssentialsTodoComment::create([
                'comment' => $comment->comment,
                'task_id' => $newTodo->id,
                'comment_by' => $comment->comment_by,
                'created_at' => $comment->created_at,
                'updated_at' => $comment->updated_at,
            ]);
        }

        foreach ($source->media as $medium) {
            Media::create([
                'business_id' => $medium->business_id,
                'file_name' => $medium->file_name,
                'description' => $medium->description,
                'uploaded_by' => $medium->uploaded_by,
                'model_type' => $medium->model_type,
                'model_id' => $newTodo->id,
                'created_at' => $medium->created_at,
                'updated_at' => $medium->updated_at,
            ]);
        }

        if ($source->projectTask) {
            $this->copyProjectTask($source->projectTask, $newTodo, $targetUserId);
        }

        return $newTodo->fresh(['users', 'projectTask']);
    }

    protected function copyProjectTask(ProjectTask $sourcePt, ToDo $newTodo, int $targetUserId): void
    {
        $ptAttrs = $sourcePt->getAttributes();
        unset($ptAttrs['id'], $ptAttrs['task_code']);
        $ptAttrs['todo_id'] = $newTodo->id;
        $ptAttrs['user_id'] = $targetUserId;
        $ptAttrs['created_at'] = $sourcePt->created_at;
        $ptAttrs['updated_at'] = $sourcePt->updated_at;

        $newPt = ProjectTask::withoutEvents(function () use ($ptAttrs) {
            return ProjectTask::create($ptAttrs);
        });

        if (Schema::hasTable('project_task_user')) {
            $sourceUserId = (int) $this->option('source');
            $userIds = DB::table('project_task_user')
                ->where('project_task_id', $sourcePt->id)
                ->pluck('user_id')
                ->map(function ($id) use ($sourceUserId, $targetUserId) {
                    return (int) $id === $sourceUserId ? $targetUserId : (int) $id;
                })
                ->unique()
                ->values()
                ->all();

            if (empty($userIds)) {
                $userIds = [$targetUserId];
            }

            $newPt->users()->sync($userIds);
        }

        if (Schema::hasTable('project_task_status_logs')) {
            $logs = DB::table('project_task_status_logs')
                ->where('project_task_id', $sourcePt->id)
                ->get();

            foreach ($logs as $log) {
                DB::table('project_task_status_logs')->insert([
                    'project_task_id' => $newPt->id,
                    'from_status' => $log->from_status,
                    'to_status' => $log->to_status,
                    'changed_at' => $log->changed_at,
                    'changed_by' => $log->changed_by,
                    'created_at' => $log->created_at,
                    'updated_at' => $log->updated_at,
                ]);
            }
        }

        if (Schema::hasTable('project_task_tag_pivot')) {
            $tagIds = DB::table('project_task_tag_pivot')
                ->where('project_task_id', $sourcePt->id)
                ->pluck('project_task_tag_id');

            foreach ($tagIds as $tagId) {
                DB::table('project_task_tag_pivot')->insert([
                    'project_task_id' => $newPt->id,
                    'project_task_tag_id' => $tagId,
                ]);
            }
        }
    }
}
