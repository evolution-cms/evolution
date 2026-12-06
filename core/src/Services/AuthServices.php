<?php namespace EvolutionCMS\Services;

use EvolutionCMS\Exceptions\ServiceActionException;
use \EvolutionCMS\Models\User;


class AuthServices
{
    /**
     * Cookies that keep the remembered manager login name, preferred first. The user-manager
     * package still writes the pre-3.x "modx_" name.
     */
    public const REMEMBER_COOKIES = ['evo_remember_manager', 'modx_remember_manager'];

    /** @var User */
    public $user;

    /**
     * The login name remembered by "Remember me", or null.
     */
    public static function rememberedUsername(): ?string
    {
        foreach (self::REMEMBER_COOKIES as $name) {
            if (isset($_COOKIE[$name]) && is_string($_COOKIE[$name])) {
                return $_COOKIE[$name];
            }
        }

        return null;
    }

    /**
     * After a login: the login service sets or removes the remember cookie under one name, so a
     * cookie left under the other name would go on filling in the form (with an old login name,
     * or after "Remember me" was unticked). That one is removed.
     */
    public static function syncRememberCookies(): void
    {
        foreach (self::staleRememberCookies(headers_list(), $_COOKIE) as $name) {
            setcookie($name, '', time() - 3600, MODX_BASE_URL);
            unset($_COOKIE[$name]);
        }
    }

    /**
     * Remember cookies the browser sent that the response's own remember cookie leaves stale.
     *
     * @param string[] $headers headers of the response so far
     * @param array $cookies cookies of the request
     * @return string[]
     */
    public static function staleRememberCookies(array $headers, array $cookies): array
    {
        $written = null;
        foreach ($headers as $header) {
            if (preg_match('/^Set-Cookie:\s*(' . implode('|', self::REMEMBER_COOKIES) . ')=/i', $header, $match)) {
                $written = strtolower($match[1]);
            }
        }
        if ($written === null) {
            return [];
        }

        return array_values(array_filter(
            self::REMEMBER_COOKIES,
            static fn (string $name) => $name !== $written && isset($cookies[$name])
        ));
    }

    public function __construct()
    {
        $this->user = User::find(EvolutionCMS()->getLoginUserID());
        if (!is_null($this->user)) {
            $this->user->email = $this->user->attributes->email;
            $this->user->phone = $this->user->attributes->phone;
            $this->user->name = $this->user->attributes->first_name;
            $this->user->full_name = $this->user->attributes->full_name;
        }
    }

    /**
     * Determine if the current user is authenticated.
     *
     * @return bool
     */
    public function check()
    {
        return !is_null($this->user);
    }

    /**
     * Determine if the guard has a user instance.
     *
     * @return bool
     */
    public function hasUser()
    {
        return !is_null($this->user);
    }

    /**
     * Determine if the current user is a guest.
     *
     * @return bool
     */
    public function guest()
    {
        return !$this->check();
    }

    /**
     * Determine if the current user is a guest.
     */
    public function id()
    {
        if ($this->user) {
            return $this->user->getKey();
        }
    }

    /**
     * Get User
     *
     * @return User
     */
    public function user()
    {
        return $this->user;
    }

    /**
     * Logout User
     *
     * @return void
     */
    public function logout()
    {
        \UserManager::logout();
    }

    /**
     * If you are "remembering" users
     *
     * @return bool
     */
    public function viaRemember()
    {
        return self::rememberedUsername() !== null;
    }

    public function attempt($checked = [])
    {
        foreach ($checked as $key => $value) {
            // The password is never compared as a plain attribute: a row still holding
            // a plaintext password would otherwise authenticate on an equality match.
            if ($key !== 'password') {
                if (isset($this->user->{$key})) {
                    if ($this->user->{$key} == $value) {
                        unset($checked[$key]);
                    }
                }
                if (isset($this->user->attributes->{$key})) {
                    if ($this->user->attributes->{$key} == $value) {
                        unset($checked[$key]);
                    }
                }

                continue;
            }

            // check user password - local authentication
            $hashType = evo()->getManagerApi()->getHashType($this->user->password);

            try {
                if ($hashType == 'md5') {
                    $matchPassword = loginMD5($this->user->getKey(), $value, $this->user->password, $this->user->username);
                } elseif ($hashType == 'v1') {
                    $matchPassword = loginV1($this->user->getKey(), $value, $this->user->password, $this->user->username);
                } else {
                    $matchPassword = login($this->user->username, $value, $this->user->password);
                }
            } catch (\EvolutionCMS\Exceptions\PasswordRecoveryRequiredException $exception) {
                // Recovery has been started for an unusable hash. This entry point has
                // no way to show the message, so it just refuses the login.
                $matchPassword = false;
            }

            if ($matchPassword) {
                unset($checked[$key]);
            }
        }
        if (count($checked) > 0) return false;
        else return true;
    }

    public function login($user, $remember = false)
    {
        return $this->loginUsingId($user->getKey(), $remember);
    }

    public function loginUsingId($userId, $remember = false)
    {
        return \UserManager::loginById(['id' => $userId, 'rememberme' => $remember]);
    }

}
