<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPartnerFieldsToUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasColumn('users', 'phone') || Schema::hasColumn('users', 'location') || Schema::hasColumn('users', 'about_me')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'phone')) {
                    $table->dropColumn('phone');
                }
                if (Schema::hasColumn('users', 'location')) {
                    $table->dropColumn('location');
                }
                if (Schema::hasColumn('users', 'about_me')) {
                    $table->dropColumn('about_me');
                }
            });
        }

        Schema::table('users', function (Blueprint $table) {
            // Partner identifier (PID) coming from external provider
            if (!Schema::hasColumn('users', 'pid')) {
                $table->string('pid')->nullable()->after('id')->index();
            }

            // Partner-provided profile fields
            if (!Schema::hasColumn('users', 'first_name')) {
                $table->string('first_name')->nullable()->after('name');
            }
            if (!Schema::hasColumn('users', 'last_name')) {
                $table->string('last_name')->nullable()->after('first_name');
            }
            if (!Schema::hasColumn('users', 'company_name')) {
                $table->string('company_name')->nullable()->after('last_name');
            }
            if (!Schema::hasColumn('users', 'title')) {
                $table->string('title')->nullable()->after('company_name');
            }

            // Track last login time from partner/session validation
            if (!Schema::hasColumn('users', 'last_login_time')) {
                $table->timestamp('last_login_time')->nullable()->after('remember_token');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Revert partner fields and restore legacy fields if needed
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'pid')) {
                $table->dropIndex(['pid']);
                $table->dropColumn('pid');
            }
            if (Schema::hasColumn('users', 'first_name')) {
                $table->dropColumn('first_name');
            }
            if (Schema::hasColumn('users', 'last_name')) {
                $table->dropColumn('last_name');
            }
            if (Schema::hasColumn('users', 'company_name')) {
                $table->dropColumn('company_name');
            }
            if (Schema::hasColumn('users', 'title')) {
                $table->dropColumn('title');
            }
            if (Schema::hasColumn('users', 'last_login_time')) {
                $table->dropColumn('last_login_time');
            }

            if (!Schema::hasColumn('users', 'phone')) {
                $table->bigInteger('phone')->nullable();
            }
            if (!Schema::hasColumn('users', 'location')) {
                $table->string('location')->nullable();
            }
            if (!Schema::hasColumn('users', 'about_me')) {
                $table->string('about_me')->nullable();
            }
        });
    }
}

