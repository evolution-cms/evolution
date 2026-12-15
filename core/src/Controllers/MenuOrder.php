<?php namespace EvolutionCMS\Controllers;

use EvolutionCMS\Interfaces\ManagerTheme;
use EvolutionCMS\Support\ManagerMenuOrder;

/**
 * Stores the order of the manager menu, see manager/media/script/menu-order.js.
 *
 * The middleware verifies the CSRF token of every POST, and nothing happens on GET.
 */
class MenuOrder extends AbstractController implements ManagerTheme\PageControllerInterface
{
    /** @var array<string, mixed> */
    private array $response = ['success' => false];

    /**
     * {@inheritdoc}
     */
    public function canView(): bool
    {
        return true; // a manager's own order needs no permission; process() guards the order of the site
    }

    /**
     * {@inheritdoc}
     */
    public function checkLocked(): ?string
    {
        return null;
    }

    public function process(): bool
    {
        $userId = (int) ($_SESSION['mgrInternalKey'] ?? 0);
        $operation = $_POST['operation'] ?? '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $userId === 0 || !is_string($operation)) {
            return true;
        }

        if (in_array($operation, ['publish', 'reset-site'], true)
            && !$this->managerTheme->getCore()->hasPermission('settings')
        ) {
            $this->response['message'] = $this->managerTheme->getLexicon('error_no_privileges');

            return true;
        }

        $done = match ($operation) {
            'save' => $this->save($userId),
            'reset' => $this->store(fn () => ManagerMenuOrder::storePersonal($userId, [])),
            'publish' => $this->store(function () use ($userId) {
                ManagerMenuOrder::storeSite(
                    ManagerMenuOrder::effective(ManagerMenuOrder::site(), ManagerMenuOrder::personal($userId))
                );
                // from here on this manager follows the order of the site as well
                ManagerMenuOrder::storePersonal($userId, []);
            }),
            'reset-site' => $this->store(fn () => ManagerMenuOrder::storeSite([])),
            default => false,
        };

        if ($done) {
            $this->response = [
                'success' => true,
                'personal' => ManagerMenuOrder::personal($userId) !== [],
                'site' => ManagerMenuOrder::site() !== [],
            ];
        }

        return true;
    }

    /**
     * {@inheritdoc}
     */
    public function render(array $params = []): string
    {
        return json_encode($this->response, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    private function save(int $userId): bool
    {
        $parent = $_POST['parent'] ?? null;
        $keys = ManagerMenuOrder::submittedKeys($_POST['entries'] ?? null, $this->managerTheme->getCore()->modulesFromFile);
        if ($keys === null || !ManagerMenuOrder::isRowId($parent)) {
            return false;
        }

        $personal = ManagerMenuOrder::personal($userId);
        $stored = ManagerMenuOrder::effective(ManagerMenuOrder::site(), $personal)[$parent] ?? [];
        $personal[$parent] = ManagerMenuOrder::merge($stored, $keys);
        ManagerMenuOrder::storePersonal($userId, $personal);

        return true;
    }

    private function store(callable $change): bool
    {
        $change();

        return true;
    }
}
