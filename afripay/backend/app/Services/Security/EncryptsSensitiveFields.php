<?php

namespace App\Services\Security;

/**
 * EncryptsSensitiveFields
 *
 * Eloquent model trait backed by EncryptionService.
 * Automatically encrypts attributes listed in `$encryptedFields` before saving
 * and transparently decrypts them when accessed.
 *
 * Usage on a Model:
 *   use App\Services\Security\EncryptsSensitiveFields;
 *   protected array $encryptedFields = ['bvn', 'nin', 'account_number'];
 */
trait EncryptsSensitiveFields
{
    /**
     * Boot the trait and hook into Eloquent saving events.
     */
    public static function bootEncryptsSensitiveFields(): void
    {
        static::saving(function ($model): void {
            $service = app(EncryptionService::class);

            foreach ($model->getEncryptedFields() as $field) {
                if (array_key_exists($field, $model->attributes) && is_string($model->attributes[$field]) && $model->attributes[$field] !== '') {
                    $model->attributes[$field] = $service->encrypt($model->attributes[$field]);
                }
            }
        });
    }

    /**
     * Intercept attribute reads to decrypt encrypted fields transparently.
     */
    public function getAttribute($key)
    {
        $value = parent::getAttribute($key);

        if (is_string($value) && in_array($key, $this->getEncryptedFields(), true)) {
            return app(EncryptionService::class)->decrypt($value);
        }

        return $value;
    }

    /**
     * Intercept attribute writes to encrypt on assignment.
     */
    public function setAttribute($key, $value)
    {
        if (is_string($value) && $value !== '' && in_array($key, $this->getEncryptedFields(), true)) {
            $value = app(EncryptionService::class)->encrypt($value);
        }

        return parent::setAttribute($key, $value);
    }

    /**
     * Return the list of fields to encrypt on this model.
     *
     * @return array<int, string>
     */
    public function getEncryptedFields(): array
    {
        return property_exists($this, 'encryptedFields')
            ? $this->encryptedFields
            : [];
    }
}
