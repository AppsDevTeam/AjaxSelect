<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

Tester\Environment::setup();
Tester\Environment::setupFunctions();


function createSession(): Nette\Http\Session
{
	if (session_status() !== PHP_SESSION_ACTIVE) {
		session_save_path(sys_get_temp_dir());
	}

	return new Nette\Http\Session(
		new Nette\Http\Request(new Nette\Http\UrlScript('http://localhost/')),
		new Nette\Http\Response,
	);
}
