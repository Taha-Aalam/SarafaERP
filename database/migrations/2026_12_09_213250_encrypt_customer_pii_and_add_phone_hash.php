<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Customer PII columns switched to `encrypted` casts on the model
     * (phone, pan_number, email, dob, anniversary) plus staff phone.
     * Ciphertext needs text columns; phone_hash is a sha256 blind index
     * over the normalised phone so exact phone lookups keep working
     * without storing the number in queryable plaintext.
     *
     * @var array<int, string>
     */
    private array $customerEncryptedColumns = ['phone', 'pan_number', 'email', 'dob', 'anniversary'];

    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // The old plaintext-unique index cannot exist on a TEXT column;
            // uniqueness moves to the phone_hash blind index below.
            $table->dropUnique(['phone']);
            $table->text('phone')->change();
            $table->text('pan_number')->nullable()->change();
            $table->text('email')->nullable()->change();
            $table->text('dob')->nullable()->change();
            $table->text('anniversary')->nullable()->change();
            $table->char('phone_hash', 64)->nullable()->unique();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('phone')->nullable()->change();
        });

        DB::table('customers')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                $update = [];

                foreach ($this->customerEncryptedColumns as $column) {
                    $value = $row->{$column};
                    if ($value !== null && $value !== '' && ! $this->isCiphertext((string) $value)) {
                        $update[$column] = Crypt::encryptString((string) $value);
                    }
                }

                $update['phone_hash'] = $this->phoneHash($row->phone !== null ? $this->maybeDecrypt((string) $row->phone) : null);

                DB::table('customers')->where('id', $row->id)->update($update);
            }
        });

        DB::table('users')->whereNotNull('phone')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                if ($row->phone !== null && $row->phone !== '' && ! $this->isCiphertext((string) $row->phone)) {
                    DB::table('users')->where('id', $row->id)->update([
                        'phone' => Crypt::encryptString((string) $row->phone),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        DB::table('customers')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                $update = [];
                foreach ($this->customerEncryptedColumns as $column) {
                    $value = $row->{$column};
                    if ($value !== null && $value !== '') {
                        $update[$column] = $this->maybeDecrypt((string) $value);
                    }
                }
                DB::table('customers')->where('id', $row->id)->update($update);
            }
        });

        DB::table('users')->whereNotNull('phone')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                if ($row->phone !== null && $row->phone !== '') {
                    DB::table('users')->where('id', $row->id)->update([
                        'phone' => $this->maybeDecrypt((string) $row->phone),
                    ]);
                }
            }
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['phone_hash']);
            $table->dropColumn('phone_hash');
            $table->string('phone', 30)->unique()->change();
            $table->string('pan_number', 20)->nullable()->change();
            $table->string('email', 255)->nullable()->change();
            $table->date('dob')->nullable()->change();
            $table->date('anniversary')->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->change();
        });
    }

    private function isCiphertext(string $value): bool
    {
        try {
            Crypt::decryptString($value);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function maybeDecrypt(string $value): string
    {
        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            return $value;
        }
    }

    /**
     * Must stay in sync with Customer::normalizePhone().
     */
    private function phoneHash(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return $digits === '' ? null : hash('sha256', $digits);
    }
};
