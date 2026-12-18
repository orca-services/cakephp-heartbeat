<?php
declare(strict_types=1);

namespace OrcaServices\Heartbeat\Controller;

use Cake\Core\Configure;
use Cake\Event\EventInterface;
use Cake\View\JsonView;
use OrcaServices\Heartbeat\Heartbeat\Heartbeat;
use OrcaServices\Heartbeat\Middleware\IpAllowlistMiddleware;

/**
 * Heartbeat Controller
 */
class HeartbeatController extends AppController
{
    /** @inheritDoc */
    public function viewClasses(): array
    {
        return [JsonView::class];
    }

    /**
     * @inheritDoc
     */
    public function initialize(): void
    {
        parent::initialize();

        $this->middleware(new IpAllowlistMiddleware());
    }

    /**
     * Before render callback.
     *
     * @param EventInterface $event The beforeRender event.
     * @return void
     */
    public function beforeRender(EventInterface $event): void
    {
        parent::beforeRender($event);
        $layout = Configure::read('App.Heartbeat.layout');
        if (!empty($layout)) {
            $this->viewBuilder()->setLayout($layout);
        }
    }

    /**
     * Heartbeat Status Page
     *
     * Resets the Heartbeat sensor cache if the query parameter
     * ``reset-cache`` was given with a true-ish value.
     *
     * @return void
     * @todo Cover layout overriding.
     * @todo Cover cache-resetting.
     */
    public function index(): void
    {
        $heartbeat = new Heartbeat();

        if ($this->request->getQuery('reset-cache')) {
            $heartbeat->setCached(false);
        }

        $sensorStatuses = $heartbeat->check()->getSensorStatuses();
        $systemStatus = $heartbeat->getSystemStatus();

        $this->set(compact('systemStatus', 'sensorStatuses'));
    }
}
