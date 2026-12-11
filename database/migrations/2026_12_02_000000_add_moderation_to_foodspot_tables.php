<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_accounts', function (Blueprint $table): void {
            if (! Schema::hasColumn('user_accounts', 'account_status')) {
                $table->string('account_status', 20)->default('active')->index();
            }
            if (! Schema::hasColumn('user_accounts', 'account_status_reason')) {
                $table->string('account_status_reason', 1000)->nullable();
            }
            if (! Schema::hasColumn('user_accounts', 'suspended_until')) {
                $table->dateTime('suspended_until')->nullable();
            }
            if (! Schema::hasColumn('user_accounts', 'suspended_from')) {
                $table->dateTime('suspended_from')->nullable();
            }
            if (! Schema::hasColumn('user_accounts', 'deleted_at')) {
                $table->timestamp('deleted_at')->nullable()->index();
            }
        });

        Schema::table('vendors', function (Blueprint $table): void {
            if (! Schema::hasColumn('vendors', 'account_status')) {
                $table->string('account_status', 20)->default('active')->index();
            }
            if (! Schema::hasColumn('vendors', 'account_status_reason')) {
                $table->string('account_status_reason', 1000)->nullable();
            }
            if (! Schema::hasColumn('vendors', 'suspended_until')) {
                $table->dateTime('suspended_until')->nullable();
            }
            if (! Schema::hasColumn('vendors', 'suspended_from')) {
                $table->dateTime('suspended_from')->nullable();
            }
            if (! Schema::hasColumn('vendors', 'store_disabled_at')) {
                $table->timestamp('store_disabled_at')->nullable();
            }
            if (! Schema::hasColumn('vendors', 'store_disabled_reason')) {
                $table->string('store_disabled_reason', 1000)->nullable();
            }
            if (! Schema::hasColumn('vendors', 'store_deleted_at')) {
                $table->timestamp('store_deleted_at')->nullable()->index();
            }
            if (! Schema::hasColumn('vendors', 'rejection_reason')) {
                $table->string('rejection_reason', 1000)->nullable();
            }
            if (! Schema::hasColumn('vendors', 'deleted_at')) {
                $table->timestamp('deleted_at')->nullable()->index();
            }
        });

        Schema::table('community_reports', function (Blueprint $table): void {
            if (! Schema::hasColumn('community_reports', 'moderation_status')) {
                $table->string('moderation_status', 32)->default('pending')->index();
            }
            if (! Schema::hasColumn('community_reports', 'reported_user_id')) {
                $table->unsignedBigInteger('reported_user_id')->nullable()->index();
            }
            if (! Schema::hasColumn('community_reports', 'reporter_user_id')) {
                $table->unsignedBigInteger('reporter_user_id')->nullable()->index();
            }
            if (! Schema::hasColumn('community_reports', 'reporter_vendor_id')) {
                $table->unsignedBigInteger('reporter_vendor_id')->nullable()->index();
            }
            if (! Schema::hasColumn('community_reports', 'evidence_path')) {
                $table->string('evidence_path', 500)->nullable();
            }
        });

        $this->makeReportVendorIdNullable();

        if (! Schema::hasTable('admin_report_notes')) {
            $reportIdType = DB::connection()->getDriverName() === 'mysql'
                ? $this->integerColumnType('community_reports', 'id')
                : null;
            $adminIdType = DB::connection()->getDriverName() === 'mysql'
                ? $this->integerColumnType('admins', 'id')
                : null;
            Schema::create('admin_report_notes', function (Blueprint $table) use ($reportIdType, $adminIdType): void {
                $table->id();
                $this->addUnsignedIntegerColumn($table, 'report_id', $reportIdType);
                $this->addUnsignedIntegerColumn($table, 'admin_id', $adminIdType);
                $table->index('report_id');
                $table->index('admin_id');
                $table->string('note', 2000);
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('report_id')->references('id')->on('community_reports')->cascadeOnDelete();
                $table->foreign('admin_id')->references('id')->on('admins');
            });
        }

        if (! Schema::hasTable('account_notifications')) {
            Schema::create('account_notifications', function (Blueprint $table): void {
                $table->id();
                $table->string('recipient_type', 16)->index();
                $table->unsignedBigInteger('recipient_id')->index();
                $table->string('title', 120);
                $table->string('message', 1000);
                $table->timestamp('read_at')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        DB::table('community_reports')->where('status', 'reviewed')
            ->where('moderation_status', 'pending')->update(['moderation_status' => 'under_investigation']);
        DB::table('community_reports')->where('status', 'resolved')
            ->where('moderation_status', 'pending')->update(['moderation_status' => 'resolved']);
    }

    public function down(): void
    {
        // Keep moderation records and account history when rolling back application code.
    }

    private function makeReportVendorIdNullable(): void
    {
        if (! Schema::hasColumn('community_reports', 'vendor_id')) {
            return;
        }

        if (DB::connection()->getDriverName() !== 'mysql') {
            Schema::table('community_reports', function (Blueprint $table): void {
                $table->unsignedBigInteger('vendor_id')->nullable()->change();
            });

            return;
        }

        $column = DB::selectOne(
            'SELECT IS_NULLABLE FROM information_schema.COLUMNS '.
            'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['community_reports', 'vendor_id'],
        );
        if (! $column) {
            throw new \RuntimeException('The community_reports.vendor_id column could not be inspected.');
        }

        $foreignKeys = DB::select(
            'SELECT k.CONSTRAINT_NAME, k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME, '.
            'r.DELETE_RULE, r.UPDATE_RULE '.
            'FROM information_schema.KEY_COLUMN_USAGE k '.
            'JOIN information_schema.REFERENTIAL_CONSTRAINTS r '.
            'ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.TABLE_NAME = k.TABLE_NAME '.
            'AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME '.
            'WHERE k.CONSTRAINT_SCHEMA = DATABASE() AND k.TABLE_NAME = ? '.
            'AND k.COLUMN_NAME = ? AND k.REFERENCED_TABLE_NAME IS NOT NULL',
            ['community_reports', 'vendor_id'],
        );

        if ($column->IS_NULLABLE !== 'YES') {
            foreach ($foreignKeys as $foreignKey) {
                DB::statement(
                    'ALTER TABLE `community_reports` DROP FOREIGN KEY '.$this->quoteIdentifier($foreignKey->CONSTRAINT_NAME),
                );
            }

            $vendorIdType = $this->integerColumnType('vendors', 'id');
            DB::statement("ALTER TABLE `community_reports` MODIFY `vendor_id` {$vendorIdType} NULL");
        }

        if ($foreignKeys === []) {
            DB::statement(
                'ALTER TABLE `community_reports` ADD CONSTRAINT `fk_reports_vendor` '.
                'FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE CASCADE',
            );

            return;
        }

        foreach ($foreignKeys as $foreignKey) {
            $deleteRule = $this->foreignKeyRule($foreignKey->DELETE_RULE);
            $updateRule = $this->foreignKeyRule($foreignKey->UPDATE_RULE);
            DB::statement(
                'ALTER TABLE `community_reports` ADD CONSTRAINT '.$this->quoteIdentifier($foreignKey->CONSTRAINT_NAME).
                ' FOREIGN KEY (`vendor_id`) REFERENCES '.$this->quoteIdentifier($foreignKey->REFERENCED_TABLE_NAME).
                ' ('.$this->quoteIdentifier($foreignKey->REFERENCED_COLUMN_NAME).') '.
                'ON DELETE '.$deleteRule.' ON UPDATE '.$updateRule,
            );
        }
    }

    private function integerColumnType(string $table, string $column): string
    {
        $definition = DB::selectOne(
            'SELECT COLUMN_TYPE FROM information_schema.COLUMNS '.
            'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column],
        );
        $type = strtolower((string) ($definition->COLUMN_TYPE ?? ''));
        if (! preg_match('/^(?:tinyint|smallint|mediumint|int|bigint)(?:\(\d+\))?(?: unsigned)?$/', $type)) {
            throw new \RuntimeException("The {$table}.{$column} integer type could not be safely identified.");
        }

        return $type;
    }

    private function addUnsignedIntegerColumn(Blueprint $table, string $column, ?string $type): void
    {
        $type = strtolower((string) $type);
        if (str_starts_with($type, 'tinyint')) {
            $table->unsignedTinyInteger($column);
        } elseif (str_starts_with($type, 'smallint')) {
            $table->unsignedSmallInteger($column);
        } elseif (str_starts_with($type, 'mediumint')) {
            $table->unsignedMediumInteger($column);
        } elseif (str_starts_with($type, 'int(') || $type === 'int unsigned') {
            $table->unsignedInteger($column);
        } else {
            $table->unsignedBigInteger($column);
        }
    }

    private function foreignKeyRule(string $rule): string
    {
        return in_array($rule, ['CASCADE', 'SET NULL', 'RESTRICT', 'NO ACTION'], true)
            ? $rule
            : 'CASCADE';
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }
};
