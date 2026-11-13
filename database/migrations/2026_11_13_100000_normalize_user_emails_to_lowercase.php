<?php

use App\Support\EmailAddress;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->normalizeTable('users', 'email', true);
        $this->normalizeTable('screening_submissions', 'email', false);
    }

    public function down(): void
    {
        // Irreversible: original casing is not retained.
    }

    private function normalizeTable(string $table, string $column, bool $mustStayUnique): void
    {
        if (! DB::getSchemaBuilder()->hasTable($table) || ! DB::getSchemaBuilder()->hasColumn($table, $column)) {
            return;
        }

        $rows = DB::table($table)->select('id', $column)->orderBy('id')->get();
        $seen = [];

        foreach ($rows as $row) {
            $original = $row->{$column};
            $normalized = EmailAddress::normalize(is_string($original) ? $original : null);
            if ($normalized === null) {
                continue;
            }

            if ($mustStayUnique) {
                if (isset($seen[$normalized]) && $seen[$normalized] !== (int) $row->id) {
                    throw new \RuntimeException(
                        "Cannot lowercase {$table}.{$column}: '{$normalized}' collides for ids {$seen[$normalized]} and {$row->id}. Merge those accounts, then re-run migrate."
                    );
                }
                $seen[$normalized] = (int) $row->id;
            }

            if ($original !== $normalized) {
                DB::table($table)->where('id', $row->id)->update([$column => $normalized]);
            }
        }
    }
};