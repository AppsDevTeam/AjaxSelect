<?php

declare(strict_types=1);

use ADT\Components\AjaxSelect\Services\OptionsSigner;
use Nette\Application\BadRequestException;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


$signer = new OptionsSigner(createSession());
$options = ['queryCallbacks' => [['method' => 'byType', 'args' => [['product', 'ingredient']]]], 'active' => true, 'id' => 5, 'empty' => null];


test('podepsane volby se vrati beze zmeny i s typy', function () use ($signer, $options) {
	Assert::same($options, $signer->verify('product', $signer->sign('product', $options)));
});


test('zmenene volby podpis neprojdou', function () use ($signer, $options) {
	[$payload, $signature] = explode('.', $signer->sign('product', $options));
	$tampered = rtrim(strtr(base64_encode(json_encode(['product', ['queryCallbacks' => [['method' => 'disableSecurityFilter']]]])), '+/', '-_'), '=');

	Assert::exception(fn() => $signer->verify('product', $tampered . '.' . $signature), BadRequestException::class, 'Ajax select options have an invalid signature.');
});


test('volby podepsane pro jinou entitu neplati', function () use ($signer, $options) {
	Assert::exception(fn() => $signer->verify('identity', $signer->sign('product', $options)), BadRequestException::class, 'Ajax select options were signed for another entity.');
});


test('chybejici nebo poskozeny podpis', function () use ($signer) {
	foreach ([null, '', 'abc', ['x'], 'a.b.c'] as $token) {
		$e = Assert::exception(fn() => $signer->verify('product', $token), BadRequestException::class);
		Assert::same(403, $e->getCode());
	}
});


test('podpis plati jen v session, ve ktere vznikl', function () use ($signer, $options) {
	$token = $signer->sign('product', $options);
	$_SESSION = [];

	Assert::exception(fn() => new OptionsSigner(createSession())->verify('product', $token), BadRequestException::class, 'Ajax select options have an invalid signature.');
});
