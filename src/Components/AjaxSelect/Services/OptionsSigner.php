<?php

declare(strict_types=1);

namespace ADT\Components\AjaxSelect\Services;

use Nette\Application\BadRequestException;
use Nette\Http\IResponse;
use Nette\Http\Session;

/**
 * Entity options travel through the client (the data attribute of the select, then the
 * parameters of the items request), so without a signature the client could change them -
 * including the options the entity filters its query object by. The key is random per session:
 * a signature is valid only in the session the select was rendered in.
 */
class OptionsSigner
{
	public function __construct(
		private readonly Session $session,
	) {
	}

	public function sign(string $entityName, array $options): string
	{
		$payload = self::base64UrlEncode(json_encode([$entityName, $options], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));

		return $payload . '.' . $this->hmac($payload);
	}

	/**
	 * @throws BadRequestException the signature is missing, invalid or belongs to another entity
	 */
	public function verify(string $entityName, mixed $token): array
	{
		if (!is_string($token) || substr_count($token, '.') !== 1) {
			throw new BadRequestException('Ajax select options are not signed.', IResponse::S403_Forbidden);
		}

		[$payload, $signature] = explode('.', $token);
		if (!hash_equals($this->hmac($payload), $signature)) {
			throw new BadRequestException('Ajax select options have an invalid signature.', IResponse::S403_Forbidden);
		}

		[$signedEntityName, $options] = json_decode(self::base64UrlDecode($payload), true, flags: JSON_THROW_ON_ERROR);
		if ($signedEntityName !== $entityName) {
			throw new BadRequestException('Ajax select options were signed for another entity.', IResponse::S403_Forbidden);
		}

		return $options;
	}

	private function hmac(string $payload): string
	{
		return self::base64UrlEncode(hash_hmac('sha256', $payload, $this->getKey(), true));
	}

	private function getKey(): string
	{
		$section = $this->session->getSection(self::class);

		// hex, not raw bytes - a session handler storing into a text column would corrupt them
		if (!is_string($key = $section->get('key'))) {
			$section->set('key', $key = bin2hex(random_bytes(32)));
		}

		return $key;
	}

	private static function base64UrlEncode(string $data): string
	{
		return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
	}

	private static function base64UrlDecode(string $data): string
	{
		return base64_decode(strtr($data, '-_', '+/'), true) ?: '';
	}
}
