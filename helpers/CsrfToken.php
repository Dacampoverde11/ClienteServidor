<?php

/**
 * Protección CSRF (SERVIDOR)
 *
 * El SERVIDOR emite un token aleatorio por sesión, lo incrusta en los
 * formularios que envía al CLIENTE y lo exige de vuelta en cada petición POST
 * que modifica datos. Así una página maliciosa no puede forzar al navegador
 * del usuario a ejecutar acciones (crear, asignar, liberar, eliminar).
 */
final class CsrfToken
{
    public const FIELD_NAME = 'csrf_token';
    private const STORE_KEY = '_csrf_token';
    private const TOKEN_BYTES = 32;

    /** @var array<string, mixed> */
    private array $store;

    /**
     * @param array<string, mixed> $store Almacenamiento de sesión (normalmente $_SESSION)
     */
    public function __construct(array &$store)
    {
        $this->store = &$store;
    }

    public function getToken(): string
    {
        $current = $this->store[self::STORE_KEY] ?? null;
        if (!is_string($current) || $current === '') {
            $current = bin2hex(random_bytes(self::TOKEN_BYTES));
            $this->store[self::STORE_KEY] = $current;
        }
        return $current;
    }

    /**
     * @param mixed $token Valor recibido del CLIENTE
     */
    public function isValid($token): bool
    {
        $expected = $this->store[self::STORE_KEY] ?? null;
        if (!is_string($expected) || $expected === '' || !is_string($token)) {
            return false;
        }
        return hash_equals($expected, $token);
    }
}
