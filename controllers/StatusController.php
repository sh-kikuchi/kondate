<?php

namespace app\controllers;

use app\aura\Controller;
use app\aura\https\Response;
use app\aura\utils\Session;
use app\services\StatusService;

/**
 * Class StatusController
 *
 * Returns what the frontend needs before its first request.
 */
class StatusController extends Controller {
    /**
     * @param Session $session Injected to start the session used by the CSRF token.
     * @param StatusService $statusService
     */
    public function __construct(
        Session $session,
        private StatusService $statusService
    ) {
        parent::__construct();
    }

    /**
     * GET api/status
     */
    public function show(): void {
        (new Response())->status(200, 'OK')->json([
            ...$this->statusService->aiStatus(),
            'csrf_token' => $this->setToken('api'),
        ])->send();
    }
}
