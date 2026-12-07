<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasTable('project_task_tags')) {
            return;
        }
        if (! Schema::hasColumn('project_task_tags', 'id')
            || ! Schema::hasColumn('project_task_tags', 'business_id')
            || ! Schema::hasColumn('project_task_tags', 'color')) {
            return;
        }

        $palette = [
            '#3c8dbc', '#00a65a', '#f39c12', '#dd4b39', '#605ca8', '#001f3f',
            '#39cccc', '#d81b60', '#ff851b', '#00c0ef', '#2ecc71', '#9b59b6',
            '#34495e', '#16a085', '#27ae60', '#2980b9', '#8e44ad', '#2c3e50',
            '#f1c40f', '#e67e22', '#e74c3c', '#1abc9c', '#7f8c8d', '#c0392b',
            '#2c82c9', '#f3722c', '#577590', '#4d908e', '#43aa8b', '#f9844a',
        ];

        $business_ids = DB::table('project_task_tags')
            ->select('business_id')
            ->distinct()
            ->pluck('business_id');

        foreach ($business_ids as $business_id) {
            $tags = DB::table('project_task_tags')
                ->select('id', 'color')
                ->where('business_id', $business_id)
                ->orderBy('id')
                ->get();

            $used_colors = [];
            foreach ($tags as $tag) {
                $normalized_color = $this->normalizeHexColor((string) ($tag->color ?? ''));
                if (! empty($normalized_color) && ! in_array($normalized_color, $used_colors, true)) {
                    $used_colors[] = $normalized_color;
                    // Normalize stored value format too.
                    if (strtolower((string) $tag->color) !== $normalized_color) {
                        DB::table('project_task_tags')
                            ->where('id', $tag->id)
                            ->update(['color' => $normalized_color]);
                    }
                    continue;
                }

                $new_color = $this->pickUniqueColorForTag((int) $tag->id, $palette, $used_colors);
                $used_colors[] = strtolower($new_color);

                DB::table('project_task_tags')
                    ->where('id', $tag->id)
                    ->update(['color' => $new_color]);
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Intentionally no-op: previous duplicate color states are not recoverable.
    }

    /**
     * Normalize hex color to #rrggbb; return empty string if invalid.
     *
     * @param  string  $value
     * @return string
     */
    private function normalizeHexColor(string $value): string
    {
        $value = trim(strtolower($value));
        if ($value === '') {
            return '';
        }
        if ($value[0] !== '#') {
            $value = '#'.$value;
        }
        if (preg_match('/^#([0-9a-f]{3})$/', $value, $matches)) {
            $hex = $matches[1];
            return '#'.$hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (preg_match('/^#[0-9a-f]{6}$/', $value)) {
            return $value;
        }

        return '';
    }

    /**
     * Pick a business-unique color for a tag.
     *
     * @param  int  $tag_id
     * @param  array  $palette
     * @param  array  $used_colors
     * @return string
     */
    private function pickUniqueColorForTag(int $tag_id, array $palette, array $used_colors): string
    {
        foreach ($palette as $color) {
            if (! in_array(strtolower($color), $used_colors, true)) {
                return $color;
            }
        }

        $salt = 0;
        while ($salt < 1024) {
            $candidate = $this->buildHexFromId($tag_id, $salt);
            if (! in_array(strtolower($candidate), $used_colors, true)) {
                return $candidate;
            }
            $salt++;
        }

        return '#3c8dbc';
    }

    /**
     * Deterministic fallback color generator.
     *
     * @param  int  $tag_id
     * @param  int  $salt
     * @return string
     */
    private function buildHexFromId(int $tag_id, int $salt): string
    {
        $hash = md5($tag_id.'-'.$salt);
        return '#'.substr($hash, 0, 6);
    }
};
