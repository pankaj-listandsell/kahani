<?php

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Purane plaintext platform tokens (IG / FB / YT) ko encrypt karo — ab Setting::putFor/getFor
 * inhe khud encrypt/decrypt karte hain. Jo pehle se encrypted hain unhe nahi chheda jaata.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->each(function (object $row) {
            try {
                Crypt::decryptString($row->value);

                return null; // pehle se encrypted
            } catch (DecryptException) {
                return Crypt::encryptString($row->value);
            }
        });
    }

    public function down(): void
    {
        $this->each(function (object $row) {
            try {
                return Crypt::decryptString($row->value);
            } catch (DecryptException) {
                return null; // already plaintext
            }
        });
    }

    /** @param callable(object): ?string $transform  naya value, ya null = mat badlo */
    private function each(callable $transform): void
    {
        DB::table('settings')
            ->whereIn('key', Setting::ENCRYPTED_KEYS)
            ->whereNotNull('value')->where('value', '!=', '')
            ->orderBy('id')
            ->each(function (object $row) use ($transform) {
                $new = $transform($row);
                if ($new !== null) {
                    DB::table('settings')->where('id', $row->id)->update(['value' => $new]);
                }
                Cache::forget("setting.v2.{$row->user_id}.{$row->key}");
            });
    }
};
