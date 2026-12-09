<?php namespace EvolutionCMS\Controllers\Users;

use EvolutionCMS\Auth\LoginPipeline;
use EvolutionCMS\Auth\TwoFactor as SecondFactor;
use EvolutionCMS\Controllers\AbstractController;
use EvolutionCMS\Exceptions\ServiceActionException;
use EvolutionCMS\Exceptions\ServiceValidationException;
use EvolutionCMS\Models;
use EvolutionCMS\Interfaces\ManagerTheme;

class LogInOut extends AbstractController implements ManagerTheme\PageControllerInterface
{
    protected $view = '';

    /**
     * {@inheritdoc}
     */
    public function checkLocked(): ?string
    {
        return null;
    }

    /**
     * {@inheritdoc}
     */
    public function canView(): bool
    {
        return true;
    }

    public function process(): bool
    {
        switch ($this->getIndex()) {
            case 8:
                $this->logout();
                break;
            case 0:
                $this->login();
                break;
        }

        return true;
    }

    public function logout()
    {
        \UserManager::logout();
        // Destroy the session entirely so the old SID cannot be reused when the next user logs in
        // on the same browser, which would cause a duplicate PRIMARY KEY violation in active_users.

        $sessionName = session()->driver()->getName() ?? 'evo_session';
        setcookie($sessionName, '', time() - 3600, '/');

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_unset();
            session_destroy();
        }
        // show login screen
        header('Location: ' . EVO_MANAGER_URL);
        exit();
    }

    public function login()
    {
        if (isset($_POST['two_factor'])) {
            TwoFactor::answerLogin(fn ($user, $stage) => $this->finishLogin($user, $stage));
            evo_exit();
        }
        if (!isset($_GET['hash'])) {
            $this->simpleLogin();
        } else {
            $this->loginFromHash();
        }

    }

    public function simpleLogin()
    {
        if (EvolutionCMS()->getConfig('use_captcha') == 1) {
            if (!isset ($_SESSION['veriword'])) {
                jsAlert(\Lang::get('global.login_processor_captcha_config'));
                exit();
            } elseif ($_SESSION['veriword'] != $_POST['captcha_code']) {
                jsAlert(\Lang::get('global.login_processor_bad_code'));
                exit();
            }
        }
        try {
            $user = \UserManager::login($_POST);
        } catch (ServiceActionException $exception) {
            $this->goToSecondFactor($exception);
            jsAlert($exception->getMessage());
            exit();
        } catch (ServiceValidationException $exception) {
            foreach ($exception->getValidationErrors() as $error){
                jsAlert($error[0]);
                exit();
            }
        }
        $this->redirectAfterLogin($this->finishLogin($user));
    }

    /**
     * Log the login and tell where it leads.
     *
     * @param \EvolutionCMS\Models\User $user
     * @param string $stage LoginPipeline::STAGE_*
     * @return string
     */
    protected function finishLogin($user, string $stage = LoginPipeline::STAGE_LOGIN): string
    {
        \EvolutionCMS\Services\AuthServices::syncRememberCookies();

        if ($stage === LoginPipeline::STAGE_HASH_LOGIN) {
            return EVO_MANAGER_URL . '#?a=28';
        }

        $log = new \EvolutionCMS\Legacy\LogHandler();
        $log->initAndWriteLog('Logged in', $user->id, $user->username, '58', '-', 'EVO');

        $id = 0;
// check if we should redirect user to a web page
        $setting = \EvolutionCMS\Models\UserSetting::where('user', $user->getKey())
            ->where('setting_name', 'manager_login_startup')->first();
        if (!is_null($setting)) {
            $id = (int)$setting->setting_value;
        }

        return $id > 0 ? \UrlProcessor::makeUrl($id, '', '', 'full') : EVO_MANAGER_URL;
    }

    /**
     * @param string $url
     * @return never
     */
    protected function redirectAfterLogin(string $url)
    {
        // the login form posts in the background and follows this answer itself
        if ((int)get_by_key($_POST, 'ajax', 0, 'is_scalar') === 1) {
            echo 'Location: ' . $url;
        } else {
            header('Location: ' . $url);
        }
        exit();
    }

    /**
     * The login page asks for the second factor while a login waits for it.
     *
     * @param ServiceActionException $exception
     */
    protected function goToSecondFactor(ServiceActionException $exception): void
    {
        if ($exception->getCode() === SecondFactor::PENDING && isset($_SESSION[SecondFactor::SESSION]['pending']['mgr'])) {
            $this->redirectAfterLogin(EVO_MANAGER_URL);
        }
    }

    public function loginFromHash()
    {
        $hash = trim((string)($_GET['hash'] ?? ''));

        if ($hash === '') {
            jsAlert(\Lang::get('global.login_processor_unknown_user'));
            exit();
        }

        $_GET['hash'] = $hash;

        // Recovery links are one-time and time limited. hashLogin() only matches the
        // token itself, so the expiry is enforced here, before the login happens.
        $recovery = new \EvolutionCMS\Services\PasswordRecoveryService();
        $user = $recovery->findByToken($hash);

        if (is_null($user)) {
            jsAlert(\Lang::get('global.login_processor_hash_expired'));
            exit();
        }

        try {
            \UserManager::hashLogin($_GET);
        } catch (ServiceActionException $exception) {
            $this->goToSecondFactor($exception);
            jsAlert($exception->getMessage());
            exit();
        }

        \EvolutionCMS\Services\AuthServices::syncRememberCookies();

        // hashLogin() clears the token; drop the expiry with it so no stale deadline
        // is left behind on the row.
        $recovery->clearToken($user->refresh());

        header('Location: ' . EVO_MANAGER_URL . '#?a=28');
        exit();
    }


}
