<?php

declare(strict_types=1);

use ADT\Components\AjaxSelect\Entities\AbstractEntity;
use ADT\Components\AjaxSelect\Services\AjaxService;
use ADT\Components\AjaxSelect\Services\EntityPoolService;
use ADT\Components\AjaxSelect\Services\OptionsSigner;
use ADT\DoctrineComponents\QueryObject\QueryObject;
use Nette\Application\BadRequestException;
use Tester\Assert;

require __DIR__ . '/bootstrap.php';


class ProductEntity extends AbstractEntity
{
	public function formatValues($values): array
	{
		return [];
	}

	public function hydrateValues($values, array $formValues = []): array
	{
		return [];
	}

	protected function createQueryObject(): QueryObject
	{
		throw new LogicException('Not needed.');
	}
}


$signer = new OptionsSigner(createSession());
$ajaxService = new AjaxService(new EntityPoolService, $signer);
$ajaxService->setConfig([]);

function createEntity(AjaxService $ajaxService): AbstractEntity
{
	return $ajaxService->createEntity(new ProductEntity()->setName('product'));
}

$rendered = createEntity($ajaxService)
	->set('queryCallbacks', [['method' => 'byType', 'args' => [['product']]]])
	->set('active', true);
$token = $signer->sign('product', $rendered->getOptions());


test('pozadavek prevezme podepsane volby a hledany text', function () use ($ajaxService, $token) {
	$entity = createEntity($ajaxService)->parseOptions([
		AbstractEntity::OPTION_SIGNED => $token,
		AbstractEntity::OPTION_QUERY => 'pivo',
		'minimumInputLength' => '2',
	]);

	Assert::same([
		'queryCallbacks' => [['method' => 'byType', 'args' => [['product']]]],
		'active' => true,
		AbstractEntity::OPTION_QUERY => 'pivo',
	], $entity->getOptions());
});


test('volby poslane klientem mimo podpis se ignoruji', function () use ($ajaxService, $token) {
	$entity = createEntity($ajaxService)->parseOptions([
		AbstractEntity::OPTION_SIGNED => $token,
		'queryCallbacks' => [['method' => 'disableSecurityFilter']],
		'active' => 'false',
	]);

	Assert::same([['method' => 'byType', 'args' => [['product']]]], $entity->get('queryCallbacks'));
	Assert::true($entity->get('active'));
});


test('pozadavek bez podepsanych voleb skonci 403', function () use ($ajaxService) {
	$e = Assert::exception(
		fn() => createEntity($ajaxService)->parseOptions(['queryCallbacks' => [['method' => 'disableSecurityFilter']]]),
		BadRequestException::class,
	);
	Assert::same(403, $e->getCode());
});


test('entita mimo AjaxService podpis nema', function () {
	Assert::exception(
		fn() => new ProductEntity()->setName('product')->parseOptions([]),
		Nette\InvalidStateException::class,
	);
});
