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
    /** Reasons OnManagerLoginFailed reports. */
    public const FAILED_CAPTCHA = 'captcha';
    public const FAILED_INVALID = 'invalid';
    public const FAILED_REFUSED = 'refused';
    public const FAILED_TWO_FACTOR = 'two_factor';
    public const FAILED_RECOVERY_LINK = 'recovery_link';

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
                static::reportFailure(self::FAILED_CAPTCHA, $_POST['username'] ?? '');
                jsAlert(\Lang::get('global.login_processor_captcha_config'));
                exit();
            } elseif ($_SESSION['veriword'] != $_POST['captcha_code']) {
                static::reportFailure(self::FAILED_CAPTCHA, $_POST['username'] ?? '');
                jsAlert(\Lang::get('global.login_processor_bad_code'));
                exit();
            }
        }
        try {
            $user = \UserManager::login($_POST);
        } catch (ServiceActionException $exception) {
            $this->goToSecondFactor($exception);
            if ($exception->getCode() !== SecondFactor::PENDING) {
                static::reportFailure(self::FAILED_REFUSED, $_POST['username'] ?? '');
            }
            jsAlert($exception->getMessage());
            exit();
        } catch (ServiceValidationException $exception) {
            static::reportFailure(self::FAILED_INVALID, $_POST['username'] ?? '');
            foreach ($exception->getValidationErrors() as $error){
                jsAlert($error[0]);
                exit();
            }
        }
        $this->redirectAfterLogin($this->finishLogin($user));
    }

    /**
     * Tells OnManagerLoginFailed listeners (an address blocker, an audit log) that a manager login
     * was refused. Never the password, the captcha or a code, only what is safe to keep.
     *
     * @param string $reason one of the FAILED_* constants
     * @param mixed $username the login name as posted
     */
    public static function reportFailure(string $reason, $username): void
    {
        evo()->invokeEvent('OnManagerLoginFailed', static::failureParameters($reason, $username));
    }

    /**
     * @param mixed $username
     * @return array{username: string, reason: string, ip: string}
     */
    public static function failureParameters(string $reason, $username): array
    {
        return [
            // posted by anyone: a scalar, cut to the length of the users.username column
            'username' => is_scalar($username) ? mb_substr(trim((string) $username), 0, 255) : '',
            'reason' => $reason,
            // the address the login throttle counts, not a forwarded header
            'ip' => is_string($_SERVER['REMOTE_ADDR'] ?? null) ? $_SERVER['REMOTE_ADDR'] : '',
        ];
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
            static::reportFailure(self::FAILED_RECOVERY_LINK, '');
            jsAlert(\Lang::get('global.login_processor_hash_expired'));
            exit();
        }

        try {
            \UserManager::hashLogin($_GET);
        } catch (ServiceActionException $exception) {
            $this->goToSecondFactor($exception);
            if ($exception->getCode() !== SecondFactor::PENDING) {
                static::reportFailure(self::FAILED_RECOVERY_LINK, $user->username);
            }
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
